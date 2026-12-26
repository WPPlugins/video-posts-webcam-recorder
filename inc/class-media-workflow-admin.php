<?php
/** Native administration for shared media review; this plugin remains independently usable. */
namespace VideoWhisper\Recorder;
use VideoWhisper\Media\Approval_V1 as Approval;
use VideoWhisper\Media\Jobs_V1 as Jobs;
if ( ! defined( 'ABSPATH' ) ) { exit; }
final class Media_Workflow_Admin {
 public static function boot() {
  if ( ! Approval::ui( 'video-posts-webcam-recorder' ) ) { return; }
  Media_Privacy_Admin::boot();
  add_action( 'admin_menu', static function() {
   $parent = class_exists( 'VWpaidMembership' ) ? 'paid-membership' : ( class_exists( 'VWvideoShare' ) ? 'video-share' : 'recorder' );
   add_submenu_page( $parent, __( 'Media workflow', 'video-posts-webcam-recorder' ), __( 'Media workflow', 'video-posts-webcam-recorder' ), 'manage_options', 'vw-media-workflow', array( __CLASS__, 'page' ) );
  }, 99 );
  add_action( 'add_meta_boxes', array( __CLASS__, 'boxes' ) );
  add_action( 'admin_post_vw_media_approve_v1', array( __CLASS__, 'approve' ) );
  add_action( 'admin_post_vw_media_job_retry_v1', array( __CLASS__, 'retry' ) );
  add_action( 'show_user_profile', array( __CLASS__, 'profile' ) ); add_action( 'edit_user_profile', array( __CLASS__, 'profile' ) );
  add_action( 'personal_options_update', array( __CLASS__, 'save_profile' ) ); add_action( 'edit_user_profile_update', array( __CLASS__, 'save_profile' ) );
 }
 public static function url() { return admin_url( 'admin.php?page=vw-media-workflow' ); }
 private static function destinations() {
  echo '<h2>' . esc_html__( 'Destinations on this site', 'video-posts-webcam-recorder' ) . '</h2><ul>';
  foreach ( Approval::providers() as $id => $provider ) {
   $object = get_post_type_object( $provider['type'] );
   $name = $object ? $object->labels->name : $provider['type'];
   echo '<li><strong>' . esc_html( $name ) . '</strong> <code>' . esc_html( $provider['type'] ) . '</code> · ' . esc_html( $id );
   if ( 'wordpress-media' === $id ) echo ' ' . esc_html__( '(only posts from the creator workspace)', 'video-posts-webcam-recorder' );
   if ( ! $object ) echo ' ' . esc_html__( '(post type currently unavailable)', 'video-posts-webcam-recorder' );
   echo '</li>';
  }
  echo '</ul>';
 }
 private static function labels() { return array( 'native' => __( 'Keep each plugin’s current review setting', 'video-posts-webcam-recorder' ), 'roles' => __( 'Automatically approve selected roles and approved users', 'video-posts-webcam-recorder' ), 'moderated' => __( 'Review everyone except administrators and approved users', 'video-posts-webcam-recorder' ), 'none' => __( 'No moderation: testing or trusted sites', 'video-posts-webcam-recorder' ) ); }
 private static function values( $p ) {
  $labels = self::labels(); echo '<p><strong>' . esc_html( $labels[ $p['mode'] ] ?? __( 'Review required', 'video-posts-webcam-recorder' ) ) . '</strong></p>';
  if ( 'roles' === $p['mode'] ) { echo '<ul>'; foreach ( $p['roles'] as $id ) { $r = get_role( $id ); echo '<li>' . esc_html( $r ? translate_user_role( wp_roles()->roles[ $id ]['name'] ) : $id ) . '</li>'; } echo '</ul>'; }
 }
 public static function page() {
  if ( ! Approval::manages() ) { wp_die( esc_html__( 'You do not have permission to manage media approval.', 'video-posts-webcam-recorder' ), '', array( 'response' => 403 ) ); }
  $ticket = ''; $message = '';
  if ( ! Media_Privacy_Admin::posted() && 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) {
   check_admin_referer( 'vw_media_policy_v1' ); $form = wp_unslash( $_POST );
   if ( isset( $form['apply'], $form['ticket'] ) && is_string( $form['ticket'] ) ) { $result = Approval::apply( $form['ticket'] ); $message = true === $result ? __( 'Approval settings saved.', 'video-posts-webcam-recorder' ) : __( 'Settings changed or the preview expired. Review the current settings and try again.', 'video-posts-webcam-recorder' ); }
   elseif ( isset( $form['preview'] ) ) { $result = Approval::preview( array( 'mode' => $form['mode'] ?? '', 'roles' => $form['roles'] ?? array() ) ); if ( ! is_wp_error( $result ) ) { $ticket = $result; } else { $message = __( 'Choose a valid approval mode and roles.', 'video-posts-webcam-recorder' ); } }
  }
  echo '<div class="wrap"><h1>' . esc_html__( 'Media workflow', 'video-posts-webcam-recorder' ) . '</h1>';
  if ( $message ) { echo '<div class="notice notice-info"><p>' . esc_html( $message ) . '</p></div>'; }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only, allowlisted native administration navigation.
  $section = isset( $_GET['section'] ) && is_string( $_GET['section'] ) ? sanitize_key( wp_unslash( $_GET['section'] ) ) : 'approval';
  if ( ! in_array( $section, array( 'approval', 'jobs', 'privacy' ), true ) ) { $section = 'approval'; }
  if ( Media_Privacy_Admin::posted() ) { $section = 'privacy'; }
  $tabs = array( 'approval' => __( 'Publishing approval', 'video-posts-webcam-recorder' ), 'jobs' => __( 'Preparation jobs', 'video-posts-webcam-recorder' ), 'privacy' => __( 'Privacy and retention', 'video-posts-webcam-recorder' ) );
  echo '<nav class="nav-tab-wrapper">'; foreach ( $tabs as $key => $label ) { echo '<a class="nav-tab' . ( $section === $key ? ' nav-tab-active' : '' ) . '" href="' . esc_url( add_query_arg( 'section', $key, self::url() ) ) . '">' . esc_html( $label ) . '</a>'; } echo '</nav>';
  self::destinations();
  if ( 'privacy' === $section ) { Media_Privacy_Admin::section(); echo '</div>'; return; }
  if ( 'jobs' === $section ) { self::jobs_section(); echo '</div>'; return; }
  echo '<section id="vw-review"><h2>' . esc_html__( 'Publishing approval', 'video-posts-webcam-recorder' ) . '</h2><p>' . esc_html__( 'These settings cover registered video and audio destinations and posts made by the shared creator workspace. Native upload, publishing, ownership and audience permissions still apply. Picture Gallery and other destinations keep their own review settings.', 'video-posts-webcam-recorder' ) . '</p><h3>' . esc_html__( 'Current setting', 'video-posts-webcam-recorder' ) . '</h3>';
  $current = Approval::policy(); self::values( $current );
  if ( $ticket ) {
   echo '<h3>' . esc_html__( 'Proposed setting', 'video-posts-webcam-recorder' ) . '</h3>'; self::values( array( 'mode' => $form['mode'], 'roles' => $form['roles'] ?? array() ) );
   echo '<p>' . esc_html__( 'This changes future publishing. Earlier drafts and published items are retained. Individual approvals remain until revoked from the user’s profile.', 'video-posts-webcam-recorder' ) . '</p><form method="post">'; wp_nonce_field( 'vw_media_policy_v1' ); echo '<input type="hidden" name="ticket" value="' . esc_attr( $ticket ) . '"><button class="button button-primary" name="apply" value="1">' . esc_html__( 'Apply reviewed settings', 'video-posts-webcam-recorder' ) . '</button> <a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Cancel', 'video-posts-webcam-recorder' ) . '</a></form>';
  } else {
   $selected = $current['configured'] ? $current['mode'] : 'roles'; echo '<form method="post">'; wp_nonce_field( 'vw_media_policy_v1' );
   foreach ( self::labels() as $key => $label ) { echo '<p><label><input type="radio" name="mode" value="' . esc_attr( $key ) . '"' . checked( $selected, $key, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
   echo '<fieldset><legend>' . esc_html__( 'Automatically approved roles', 'video-posts-webcam-recorder' ) . '</legend>';
   foreach ( wp_roles()->roles as $key => $role ) { echo '<p><label><input type="checkbox" name="roles[]" value="' . esc_attr( $key ) . '"' . checked( in_array( $key, $current['roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $role['name'] ) ) . '</label></p>'; }
   echo '</fieldset><p>' . esc_html__( 'Administrators and editors are the recommended starting roles. Changing approval never grants a WordPress role or bypasses a plugin’s publishing rules.', 'video-posts-webcam-recorder' ) . '</p><button class="button button-primary" name="preview" value="1">' . esc_html__( 'Review changes', 'video-posts-webcam-recorder' ) . '</button></form>';
  }
  echo '</section></div>';
 }
 public static function jobs_section() {
  echo '<section id="vw-jobs"><h2>' . esc_html__( 'Preparation jobs', 'video-posts-webcam-recorder' ) . '</h2><p>' . esc_html__( 'Originals and private preparation results are retained. A completed job does not approve public posters or trailers.', 'video-posts-webcam-recorder' ) . '</p>';
  if ( defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ) { echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Automatic WordPress cron is disabled on this site. Configure a hosting cron task to run due WordPress events so preparation can continue in the background.', 'video-posts-webcam-recorder' ) . '</p></div>'; }
  echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Item', 'video-posts-webcam-recorder' ) . '</th><th>' . esc_html__( 'Status', 'video-posts-webcam-recorder' ) . '</th><th>' . esc_html__( 'Actions', 'video-posts-webcam-recorder' ) . '</th></tr></thead><tbody>';
  foreach ( Jobs::list_jobs() as $job ) {
   echo '<tr><td>' . esc_html( $job['id'] ) . '</td><td>' . esc_html( self::state( $job['state'] ) ) . '</td><td>';
   if ( $job['post_id'] && current_user_can( 'edit_post', $job['post_id'] ) ) { echo '<a class="button" href="' . esc_url( get_edit_post_link( $job['post_id'], 'raw' ) ) . '">' . esc_html__( 'Review item', 'video-posts-webcam-recorder' ) . '</a> '; }
   if ( 'failed' === $job['state'] ) { echo '<p>' . esc_html__( 'Preparation stopped. Check hosting tools, destination permissions and the retained source before retrying.', 'video-posts-webcam-recorder' ) . '</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vw_media_job_retry_v1"><input type="hidden" name="job_id" value="' . esc_attr( $job['id'] ) . '"><input type="hidden" name="revision" value="' . esc_attr( $job['revision'] ) . '">'; wp_nonce_field( 'vw_media_job_retry_' . $job['id'] ); echo '<button class="button">' . esc_html__( 'Retry preparation', 'video-posts-webcam-recorder' ) . '</button></form>'; }
   echo '</td></tr>';
  }
  echo '</tbody></table></section>';
 }
 public static function state( $key ) { $labels = array( 'queued' => __( 'Waiting for preparation', 'video-posts-webcam-recorder' ), 'processing' => __( 'Preparing', 'video-posts-webcam-recorder' ), 'complete' => __( 'Ready for review', 'video-posts-webcam-recorder' ), 'failed' => __( 'Needs attention', 'video-posts-webcam-recorder' ), 'retained' => __( 'Retained record', 'video-posts-webcam-recorder' ) ); return $labels[ $key ] ?? __( 'Needs attention', 'video-posts-webcam-recorder' ); }
 public static function boxes() { foreach ( Approval::providers() as $provider ) { add_meta_box( 'vw-media-review', __( 'Publishing approval', 'video-posts-webcam-recorder' ), array( __CLASS__, 'box' ), $provider['type'], 'side', 'high' ); } }
 public static function box( $post ) {
  if ( ! Approval::provider( $post ) ) { return; }
  echo '<p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review site approval settings', 'video-posts-webcam-recorder' ) . '</a></p>';
  if ( ! Approval::ready( $post ) ) { echo '<p>' . esc_html__( 'Prepare the retained source before approving publication.', 'video-posts-webcam-recorder' ) . '</p>'; return; }
  if ( ! in_array( $post->post_status, array( 'draft', 'pending', 'private' ), true ) || ! Approval::can_review( $post ) ) { return; }
  foreach ( array( false, true ) as $future ) {
   if ( $future && ( ! Approval::manages() || ! current_user_can( 'edit_user', (int) $post->post_author ) || ! Approval::member( (int) $post->post_author ) ) ) { continue; }
   $url = wp_nonce_url( add_query_arg( array( 'action' => 'vw_media_approve_v1', 'post_id' => $post->ID, 'future' => $future ? '1' : '0' ), admin_url( 'admin-post.php' ) ), 'vw_media_approve_' . $post->ID . '_' . ( $future ? '1' : '0' ), 'vw_media_approve_nonce' );
   echo '<p><button class="button" type="submit" name="action" value="vw_media_approve_v1" formmethod="post" formaction="' . esc_url( $url ) . '">' . esc_html( $future ? __( 'Approve and allow future publishing', 'video-posts-webcam-recorder' ) : __( 'Approve this item', 'video-posts-webcam-recorder' ) ) . '</button></p>';
  }
  echo '<p>' . esc_html__( 'Future approval can be revoked from the creator’s user profile. Earlier drafts are not published automatically.', 'video-posts-webcam-recorder' ) . '</p>';
 }
 public static function approve() {
  if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) : '' ) ) { wp_die( esc_html__( 'Use the media review form to continue.', 'video-posts-webcam-recorder' ), '', array( 'response' => 405 ) ); }
  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verified below, before changing anything.
  $f = wp_unslash( $_GET ); $id = self::id( $f['post_id'] ?? null ); $future = $f['future'] ?? null;
  if ( ! $id || ! in_array( $future, array( '0', '1' ), true ) ) { wp_die( esc_html__( 'Invalid review request.', 'video-posts-webcam-recorder' ), '', array( 'response' => 400 ) ); }
  check_admin_referer( 'vw_media_approve_' . $id . '_' . $future, 'vw_media_approve_nonce' ); $r = Approval::approve( $id, '1' === $future );
  if ( is_wp_error( $r ) ) { wp_die( esc_html__( 'Review the item and creator’s profile before trying again. The item may already be published; no second copy was created.', 'video-posts-webcam-recorder' ), '', array( 'response' => 409 ) ); }
  wp_safe_redirect( get_edit_post_link( $id, 'raw' ) ); exit;
 }
 public static function id( $v ) { return ( is_int( $v ) || is_string( $v ) ) && preg_match( '/^[1-9][0-9]*$/D', (string) $v ) && (string) (int) $v === (string) $v ? (int) $v : 0; }
 public static function retry() {
  $form = wp_unslash( $_POST ); $id = self::id( $form['job_id'] ?? null ); check_admin_referer( 'vw_media_job_retry_' . $id ); $job = Jobs::get( $id ); $rev = isset( $form['revision'] ) && is_string( $form['revision'] ) ? $form['revision'] : '';
  if ( ! $job || ! hash_equals( $job['revision'], $rev ) || true !== Jobs::retry( $id ) ) { wp_die( esc_html__( 'This job changed or cannot be retried by this account. Refresh its status.', 'video-posts-webcam-recorder' ), '', array( 'response' => 409 ) ); }
  wp_safe_redirect( add_query_arg( 'section', 'jobs', self::url() ) ); exit;
 }
 public static function profile( $user ) {
  if ( ! Approval::manages() || ! Approval::member( (int) $user->ID ) || ! current_user_can( 'edit_user', $user->ID ) ) { return; }
  echo '<h2>' . esc_html__( 'Media publishing approval', 'video-posts-webcam-recorder' ) . '</h2><p><label><input type="checkbox" name="vw_media_trusted" value="1"' . checked( Approval::trusted( (int) $user->ID ), true, false ) . '> ' . esc_html__( 'Allow this user’s future media publishing without moderation', 'video-posts-webcam-recorder' ) . '</label></p><p>' . esc_html__( 'Clear this approval to return the user to the site’s approval mode. Publishing and upload permissions still apply. Earlier drafts and published items are retained.', 'video-posts-webcam-recorder' ) . '</p><p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Review site approval settings', 'video-posts-webcam-recorder' ) . '</a></p>';
  wp_nonce_field( 'vw_media_trust_' . $user->ID, 'vw_media_trust_nonce' ); echo '<input type="hidden" name="vw_media_trust_before" value="' . esc_attr( hash( 'sha256', serialize( get_user_meta( $user->ID, 'vw_media_trust_s' . get_current_blog_id(), true ) ) ) ) . '">';
 }
 public static function save_profile( $id ) {
  if ( ! isset( $_POST['vw_media_trust_before'] ) ) { return; }
  $f = wp_unslash( $_POST ); $nonce = $f['vw_media_trust_nonce'] ?? null;
  if ( ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vw_media_trust_' . $id ) || ! is_string( $f['vw_media_trust_before'] ) || ( isset( $f['vw_media_trusted'] ) && '1' !== $f['vw_media_trusted'] ) || true !== Approval::set_trust( (int) $id, isset( $f['vw_media_trusted'] ), $f['vw_media_trust_before'] ) ) { wp_die( esc_html__( 'The approval changed or could not be saved. Reload the user’s profile and review it again.', 'video-posts-webcam-recorder' ), '', array( 'response' => 409 ) ); }
 }
}
Media_Workflow_Admin::boot();
