<?php
/** Reviewed native setup; capture/creator options only, without role or importer changes. */
namespace VideoWhisper\Recorder;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Onboarding {
 const OPTION = 'VWvideoRecorderOptions';
 const PAGE = 'recorder-setup';
 const NONCE = 'vwpr_creator_setup';
 public static function register() {
  add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );

 }
 public static function menu() {
  add_submenu_page( 'recorder', __( 'Recorder quick setup', 'video-posts-webcam-recorder' ), __( 'Quick setup', 'video-posts-webcam-recorder' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
 }
 public static function fields() {
  return array(
   'browserVideo' => __( 'Webcam video', 'video-posts-webcam-recorder' ), 'browserAudio' => __( 'Microphone audio', 'video-posts-webcam-recorder' ),
   'browserScreen' => __( 'Screen capture', 'video-posts-webcam-recorder' ), 'browserPhoto' => __( 'Webcam photos', 'video-posts-webcam-recorder' ),
   'browserScreenshot' => __( 'Screenshots', 'video-posts-webcam-recorder' ), 'browserScreenMicrophone' => __( 'Request microphone audio with screen capture', 'video-posts-webcam-recorder' ),
   'browserDirectPreview' => __( 'Open capture preview directly', 'video-posts-webcam-recorder' ), 'mediaLibrary' => __( 'Add accepted media to the Media Library', 'video-posts-webcam-recorder' ),
   'creatorWordPress' => __( 'Enable creator WordPress posts', 'video-posts-webcam-recorder' ), 'creatorPublishMode' => __( 'Creator publishing', 'video-posts-webcam-recorder' ),
  );
 }
 public static function normalize( $input ) {
  if ( ! is_array( $input ) ) { return self::error(); }
  $preset = $input['preset'] ?? 'custom';
  $presets = array( 'custom' => null, 'all' => array( 1, 1, 1, 1, 1 ), 'video-audio' => array( 1, 1, 0, 0, 0 ), 'audio' => array( 0, 1, 0, 0, 0 ), 'screen' => array( 0, 0, 1, 0, 1 ), 'pictures' => array( 0, 0, 0, 1, 1 ) );
  if ( ! is_string( $preset ) || ! array_key_exists( $preset, $presets ) ) { return self::error(); }
  $values = array();
  foreach ( self::fields() as $key => $label ) {
   $value = $input[ $key ] ?? '0';
   if ( 'creatorPublishMode' === $key ) { $value = $input[ $key ] ?? 'review';if ( ! is_string( $value ) || ! in_array( $value, array( 'review', 'direct' ), true ) ) { return self::error(); }$values[ $key ] = $value;continue; }
   if ( ! in_array( $value, array( 0, 1, '0', '1' ), true ) ) { return self::error(); }
   $values[ $key ] = (int) $value;
  }
  if ( null !== $presets[ $preset ] ) {
   foreach ( array( 'browserVideo', 'browserAudio', 'browserScreen', 'browserPhoto', 'browserScreenshot' ) as $index => $key ) { $values[ $key ] = $presets[ $preset ][ $index ]; }
  }
  if ( ! array_sum( array_intersect_key( $values, array_flip( array( 'browserVideo', 'browserAudio', 'browserScreen', 'browserPhoto', 'browserScreenshot' ) ) ) ) ) { return self::error(); }
  if ( $values['creatorWordPress'] && ! $values['mediaLibrary'] ) { return new \WP_Error( 'vw_recorder_setup_library', __( 'Enable the Media Library before enabling creator WordPress posts.', 'video-posts-webcam-recorder' ) ); }
  return $values;
 }
 private static function error() { return new \WP_Error( 'vw_recorder_setup', __( 'Choose a valid setup with at least one capture type, then preview again.', 'video-posts-webcam-recorder' ) ); }
 private static function request_method() {
  return isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '';
 }
 private static function authorize( $nonce ) {
  return current_user_can( 'manage_options' ) && 'POST' === self::request_method() && is_string( $nonce ) && wp_verify_nonce( $nonce, self::NONCE );
 }
 private static function clear_cache() {
  wp_cache_delete( self::OPTION, 'options' );wp_cache_delete( 'alloptions', 'options' );wp_cache_delete( 'notoptions', 'options' );
 }
 /** Read a fresh native byte witness and reject filtered projections. */
 private static function row() {
  global $wpdb;
  $bytes = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", self::OPTION ) );
  if ( $wpdb->last_error ) { return false; }
  self::clear_cache();$value = get_option( self::OPTION, array() );
  if ( ! is_array( $value ) || ( null !== $bytes && maybe_serialize( $value ) !== $bytes ) || ( null === $bytes && array() !== $value ) ) { return false; }
  return array( 'bytes' => $bytes, 'value' => $value );
 }
 private static function snapshot( $row ) { return hash( 'sha256', ( null === $row['bytes'] ? 'absent:' : 'present:' ) . ( $row['bytes'] ?? '' ) ); }
 /** Native absent-row insert or exact byte CAS, retaining unrelated concurrent saves. */
 private static function persist( $row, $updated ) {
  global $wpdb;
  $guard = static function ( $value ) use ( $updated ) { if ( $value !== $updated ) { throw new \UnexpectedValueException( 'vw_recorder_setup_filter' ); }return $value; };
  add_filter( 'sanitize_option_' . self::OPTION, $guard, PHP_INT_MAX );
  try {
   if ( sanitize_option( self::OPTION, $updated ) !== $updated ) { return false; }
   if ( null === $row['bytes'] ) { return add_option( self::OPTION, $updated, '', false ); }
   $filtered = apply_filters( 'pre_update_option_' . self::OPTION, $updated, $row['value'], self::OPTION );
   $filtered = apply_filters( 'pre_update_option', $filtered, self::OPTION, $row['value'] );
   if ( $filtered !== $updated ) { return false; }
   do_action( 'update_option', self::OPTION, $row['value'], $updated );
   // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Prepared native option bytes are the atomic concurrency witness.
   $written = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value = %s WHERE option_name = %s AND BINARY option_value = BINARY %s", maybe_serialize( $updated ), self::OPTION, $row['bytes'] ) );
   if ( 1 !== $written ) { return false; }
  } catch ( \Throwable $exception ) { return false; }
  finally { remove_filter( 'sanitize_option_' . self::OPTION, $guard, PHP_INT_MAX );self::clear_cache(); }
  do_action( 'update_option_' . self::OPTION, $row['value'], $updated, self::OPTION );
  do_action( 'updated_option', self::OPTION, $row['value'], $updated );
  return true;
 }
 public static function preview( $input, $nonce ) {
  if ( ! self::authorize( $nonce ) ) { return new \WP_Error( 'vw_recorder_setup_permission', __( 'You are not allowed to change recorder setup with this request.', 'video-posts-webcam-recorder' ) ); }
  $values = self::normalize( $input ); $row = self::row();
  if ( is_wp_error( $values ) ) { return $values; }
  if ( false === $row ) { return self::error(); }
  $payload = array( 'option' => self::OPTION, 'actor' => get_current_user_id(), 'site' => get_current_blog_id(), 'expires' => time() + 1800, 'snapshot' => self::snapshot( $row ), 'values' => $values );
  $encoded = rtrim( strtr( base64_encode( wp_json_encode( $payload ) ), '+/', '-_' ), '=' );
  $ticket = $encoded . '.' . hash_hmac( 'sha256', $encoded, wp_salt( 'nonce' ) . self::NONCE );
  return array( 'ticket' => $ticket, 'values' => $values );
 }
 public static function apply( $ticket, $nonce ) {
  if ( ! self::authorize( $nonce ) ) { return new \WP_Error( 'vw_recorder_setup_permission', __( 'You are not allowed to change recorder setup with this request.', 'video-posts-webcam-recorder' ) ); }
  if ( ! is_string( $ticket ) || strlen( $ticket ) > 8192 || ! preg_match( '/^([A-Za-z0-9_-]+)\.([a-f0-9]{64})$/D', $ticket, $parts ) || ! hash_equals( hash_hmac( 'sha256', $parts[1], wp_salt( 'nonce' ) . self::NONCE ), $parts[2] ) ) { return self::error(); }
  $payload = json_decode( base64_decode( strtr( $parts[1], '-_', '+/' ), true ), true, 8 ); $row = self::row();
  if ( false === $row || ! is_array( $payload ) || ( $payload['option'] ?? '' ) !== self::OPTION || ( $payload['actor'] ?? 0 ) !== get_current_user_id() || ( $payload['site'] ?? 0 ) !== get_current_blog_id() || ! is_int( $payload['expires'] ?? null ) || time() >= $payload['expires'] || ! is_string( $payload['snapshot'] ?? null ) || ! hash_equals( self::snapshot( $row ), $payload['snapshot'] ) ) { return new \WP_Error( 'vw_recorder_setup_stale', __( 'This preview is no longer current. Review the settings again before saving.', 'video-posts-webcam-recorder' ) ); }
  $values = self::normalize( $payload['values'] ?? null );
  if ( is_wp_error( $values ) ) { return $values; }
  $updated = $row['value'];
  foreach ( $values as $key => $value ) { $updated[ $key ] = $value; }
  if ( $updated !== $row['value'] && ! self::persist( $row, $updated ) ) { return new \WP_Error( 'vw_recorder_setup_save', __( 'The setup could not be saved. Preview the settings again.', 'video-posts-webcam-recorder' ) ); }
  return true;
 }
 private static function display( $key, $value ) {
  if ( 'creatorPublishMode' === $key ) { return 'direct' === $value ? __( 'Publish directly when permitted', 'video-posts-webcam-recorder' ) : __( 'Review before publishing', 'video-posts-webcam-recorder' ); }
  return empty( $value ) ? __( 'Disabled', 'video-posts-webcam-recorder' ) : __( 'Enabled', 'video-posts-webcam-recorder' );
 }
 public static function page() {
  if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to manage recorder setup.', 'video-posts-webcam-recorder' ) ); }
  $preview = null; $result = null;
  // This native administrator form uses a capability, a POST nonce, and a signed preview.
  if ( 'POST' === self::request_method() ) {
   $nonce = isset( $_POST['vwpr_setup_nonce'] ) && is_string( $_POST['vwpr_setup_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['vwpr_setup_nonce'] ) ) : '';
   if ( ! wp_verify_nonce( $nonce, self::NONCE ) ) {
    $result = new \WP_Error( 'vw_recorder_setup_permission', __( 'You are not allowed to change recorder setup with this request.', 'video-posts-webcam-recorder' ) );
   } else {
    $action = isset( $_POST['vwpr_setup_action'] ) && is_string( $_POST['vwpr_setup_action'] ) ? sanitize_key( wp_unslash( $_POST['vwpr_setup_action'] ) ) : '';
    if ( 'preview' === $action ) {
     // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- preview() validates the supported fields and exact values in normalize().
     $input = isset( $_POST['vwpr_setup'] ) && is_array( $_POST['vwpr_setup'] ) ? wp_unslash( $_POST['vwpr_setup'] ) : null;
     $preview = self::preview( $input, $nonce );
     $result = is_wp_error( $preview ) ? $preview : null;
    } elseif ( 'save' === $action ) {
     $ticket = isset( $_POST['vwpr_setup_ticket'] ) && is_string( $_POST['vwpr_setup_ticket'] ) ? filter_var( wp_unslash( $_POST['vwpr_setup_ticket'] ), FILTER_VALIDATE_REGEXP, array( 'options' => array( 'regexp' => '/\A[A-Za-z0-9_-]+\.[a-f0-9]{64}\z/' ) ) ) : null;
     $result = self::apply( $ticket, $nonce );
    } else {
     $result = self::error();
    }
   }
  }
  $options = \VWvideoPosts::getOptions();
  $form_options = is_array( $preview ) ? array_merge( $options, $preview['values'] ) : $options;
  echo '<div class="wrap"><h1>' . esc_html__( 'Recorder quick setup', 'video-posts-webcam-recorder' ) . '</h1>';
  if ( is_wp_error( $result ) ) { echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>'; }
  elseif ( true === $result ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Recorder setup saved.', 'video-posts-webcam-recorder' ) . '</p></div>'; }
  if ( is_array( $preview ) ) {
   echo '<h2>' . esc_html__( 'Review these changes', 'video-posts-webcam-recorder' ) . '</h2><table class="widefat striped"><thead><tr><th>' . esc_html__( 'Setting', 'video-posts-webcam-recorder' ) . '</th><th>' . esc_html__( 'Current', 'video-posts-webcam-recorder' ) . '</th><th>' . esc_html__( 'After saving', 'video-posts-webcam-recorder' ) . '</th></tr></thead><tbody>';
   foreach ( self::fields() as $key => $label ) { echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>' . esc_html( self::display( $key, $options[ $key ] ?? 0 ) ) . '</td><td>' . esc_html( self::display( $key, $preview['values'][ $key ] ) ) . '</td></tr>'; }
   echo '</tbody></table><form method="post">'; wp_nonce_field( self::NONCE, 'vwpr_setup_nonce' );
   echo '<input type="hidden" name="vwpr_setup_ticket" value="' . esc_attr( $preview['ticket'] ) . '"><input type="hidden" name="vwpr_setup_action" value="save"><p><button type="submit" class="button button-primary">' . esc_html__( 'Save these changes', 'video-posts-webcam-recorder' ) . '</button></p></form>';
  }
  echo '<p>' . esc_html__( 'Choose capture types and the optional creator workflow, then review the exact settings before saving.', 'video-posts-webcam-recorder' ) . '</p>';
  if ( 'browser' !== ( $options['recorderApp'] ?? 'browser' ) ) { echo '<p class="notice notice-info inline">' . esc_html__( 'These choices apply to the browser recorder. Select that app in Advanced settings to use them.', 'video-posts-webcam-recorder' ) . '</p>'; }
  echo '<form method="post"><input type="hidden" name="vwpr_setup_action" value="preview">';wp_nonce_field( self::NONCE, 'vwpr_setup_nonce' );
  echo '<h2>' . esc_html__( 'Capture choices', 'video-posts-webcam-recorder' ) . '</h2><p><label for="vwpr-preset">' . esc_html__( 'Preset', 'video-posts-webcam-recorder' ) . '</label> <select id="vwpr-preset" name="vwpr_setup[preset]">';
  $presets = array( 'custom' => __( 'Keep custom choices', 'video-posts-webcam-recorder' ), 'all' => __( 'All capture types', 'video-posts-webcam-recorder' ), 'video-audio' => __( 'Video and audio', 'video-posts-webcam-recorder' ), 'audio' => __( 'Voice only', 'video-posts-webcam-recorder' ), 'screen' => __( 'Screen tutorials', 'video-posts-webcam-recorder' ), 'pictures' => __( 'Photos and screenshots', 'video-posts-webcam-recorder' ) );
  foreach ( $presets as $key => $label ) { echo '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>'; }
  echo '</select></p><p class="description">' . esc_html__( 'Presets are applied when you preview. Custom choices use the switches below.', 'video-posts-webcam-recorder' ) . '</p>';
  foreach ( self::fields() as $key => $label ) {
   if ( 'creatorPublishMode' === $key ) { echo '<p><label for="vwpr-publish">' . esc_html( $label ) . '</label> <select id="vwpr-publish" name="vwpr_setup[creatorPublishMode]"><option value="review" ' . selected( $form_options[ $key ] ?? 'review', 'review', false ) . '>' . esc_html__( 'Review before publishing', 'video-posts-webcam-recorder' ) . '</option><option value="direct" ' . selected( $form_options[ $key ] ?? 'review', 'direct', false ) . '>' . esc_html__( 'Publish directly when permitted', 'video-posts-webcam-recorder' ) . '</option></select></p>';continue; }
   echo '<p><input type="hidden" name="vwpr_setup[' . esc_attr( $key ) . ']" value="0"><label><input type="checkbox" name="vwpr_setup[' . esc_attr( $key ) . ']" value="1" ' . checked( ! empty( $form_options[ $key ] ), true, false ) . '> ' . esc_html( $label ) . '</label></p>';
  }
  echo '<p class="description">' . esc_html__( 'Creator posts require the Media Library. Direct publishing still requires permission to publish WordPress posts.', 'video-posts-webcam-recorder' ) . '</p>';
  echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Preview changes', 'video-posts-webcam-recorder' ) . '</button></p></form><h2>' . esc_html__( 'Next steps', 'video-posts-webcam-recorder' ) . '</h2><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=recorder-settings&tab=app' ) ) . '">' . esc_html__( 'Advanced settings', 'video-posts-webcam-recorder' ) . '</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=recorder-settings&tab=integration' ) ) . '">' . esc_html__( 'Integrations', 'video-posts-webcam-recorder' ) . '</a></p>';
        echo '<section class="card" style="max-width:900px"><h2>' . esc_html__( 'Private media readiness', 'video-posts-webcam-recorder' ) . '</h2><p>' . esc_html__( 'New audio and video can use private originals outside the web root. Existing files keep their current storage and access settings.', 'video-posts-webcam-recorder' ) . '</p><ul>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::root() ? __( 'Private storage is configured.', 'video-posts-webcam-recorder' ) : __( 'Private storage needs hosting setup before it can be selected.', 'video-posts-webcam-recorder' ) ) . '</li>';
        echo '<li>' . esc_html( \VideoWhisper\Media\Private_Origin_V1::tools() ? __( 'WebM preparation tools are available. Each recording is checked before it is marked ready.', 'video-posts-webcam-recorder' ) : __( 'Recorder WebM needs host-configured FFmpeg and FFprobe before playback preparation can complete.', 'video-posts-webcam-recorder' ) ) . '</li></ul><p>' . esc_html__( 'Use Add media, Review and Save in the creator workspace. Set the price and audience in the destination editor. Samples and posters must be separate files approved for public use.', 'video-posts-webcam-recorder' ) . '</p><details><summary>' . esc_html__( 'Hosting requirements', 'video-posts-webcam-recorder' ) . '</summary><p>' . esc_html__( 'Configure VIDEOWHISPER_PRIVATE_MEDIA_ROOT outside every public web root, with access for the site’s PHP service. For recorder WebM, configure VIDEOWHISPER_FFMPEG_BINARY and VIDEOWHISPER_FFPROBE_BINARY as local executable paths. Confirm that no hosting alias serves the private folder. Failed preparation retains the original privately for review and retry.', 'video-posts-webcam-recorder' ) . '</p><p>' . esc_html__( 'Private delivery currently supports native progressive audio and video. Private HLS, remote storage and automatic migration of older public files need separate qualification.', 'video-posts-webcam-recorder' ) . '</p></details></section>';
  self::integrations();echo '</div>';
 }
 private static function integrations() {
  $plugins = array( 'paid-membership' => array( 'paid-membership/paid-membership.php', 'MicroPayments', 'admin.php?page=paid-membership' ), 'video-share-vod' => array( 'video-share-vod/video-share-vod.php', 'Video Share VOD', 'admin.php?page=video-share' ), 'picture-gallery' => array( 'picture-gallery/picture-gallery.php', 'Picture Gallery', 'admin.php?page=picture-gallery' ) );

  $plugins['video-comments-webcam-recorder'] = array( 'video-comments-webcam-recorder/inlinerecorder.php', 'Video Comments Recorder', 'admin.php?page=irecorder-setup' );
  echo '<details><summary>' . esc_html__( 'Optional content and community plugins', 'video-posts-webcam-recorder' ) . '</summary><p>' . esc_html__( 'These links do not install, activate or change another plugin.', 'video-posts-webcam-recorder' ) . '</p><ul>';
  foreach ( $plugins as $slug => $plugin ) {
   if ( is_plugin_active( $plugin[0] ) || ( 'buddypress' === $slug && function_exists( 'buddypress' ) ) ) { $url = admin_url( $plugin[2] );$label = __( 'Open settings', 'video-posts-webcam-recorder' ); }
   elseif ( current_user_can( 'install_plugins' ) ) { $url = add_query_arg( array( 's' => $slug, 'tab' => 'search', 'type' => 'term' ), admin_url( 'plugin-install.php' ) );$label = __( 'Find in Plugins', 'video-posts-webcam-recorder' ); }
   else { $url = 'https://wordpress.org/plugins/' . $slug . '/';$label = __( 'View plugin directory', 'video-posts-webcam-recorder' ); }
   echo '<li>' . esc_html( $plugin[1] ) . ' — <a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a></li>';
  }
  echo '</ul></details>';
 }
}
