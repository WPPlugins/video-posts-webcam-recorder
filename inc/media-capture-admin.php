<?php
namespace VideoWhisper\Recorder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WordPress editor and Media Library integration for the browser recorder.
 */
trait MediaCaptureAdmin {
	/**
	 * Loads the media-modal integration where WordPress manages media.
	 *
	 * @param string $hook_suffix Current administration page.
	 * @return void
	 */
	public static function media_capture_admin_enqueue( $hook_suffix ) {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		$options = self::getOptions();
		if ( empty( $options['mediaLibrary'] ) || ! self::media_capture_admin_page_enabled( $hook_suffix, $options ) ) {
			return;
		}

		$post_id = self::media_capture_current_post_id( $options );
		if ( 'post.php' === $hook_suffix || 'post-new.php' === $hook_suffix ) {
			$post_id = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only edited-post context.
			wp_enqueue_media( $post_id ? array( 'post' => $post_id ) : array() );
		} else {
			wp_enqueue_media();
		}

		self::enqueue_browser_recorder_assets();
		$base_url  = dirname( plugin_dir_url( __FILE__ ) );
		$base_path = dirname( __DIR__ );
		wp_enqueue_style( 'vw-media-capture-admin', $base_url . '/scripts/media-capture-admin.css', array(), (string) filemtime( $base_path . '/scripts/media-capture-admin.css' ) );
		$dependencies = array( 'jquery', 'media-editor', 'media-views', 'vw-browser-recorder' );
		foreach ( array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-data', 'wp-blocks' ) as $dependency ) {
			if ( wp_script_is( $dependency, 'registered' ) ) {
				$dependencies[] = $dependency;
			}
		}
		wp_enqueue_script( 'vw-media-capture-admin', $base_url . '/scripts/media-capture-admin.js', $dependencies, (string) filemtime( $base_path . '/scripts/media-capture-admin.js' ), true );

		$configs = array();
		foreach ( self::browser_recorder_enabled_modes( $options ) as $mode ) {
			$configs[ $mode ] = self::media_capture_recorder_config( $mode, $post_id );
		}

		wp_localize_script(
			'vw-media-capture-admin',
			'vwMediaCapture',
			array(
				'configs'            => $configs,
				'captureTitle'       => __( 'Capture Media', 'video-posts-webcam-recorder' ),
				'captureButtonLabel' => __( 'Capture Media', 'video-posts-webcam-recorder' ),
				'useCapturedMedia'   => __( 'Use captured media', 'video-posts-webcam-recorder' ),
				'insertMedia'        => __( 'Insert into post', 'video-posts-webcam-recorder' ),
				'chooseFormat'       => __( 'Choose a format to capture', 'video-posts-webcam-recorder' ),
				'capturedMessage'    => __( 'Media was captured. Select it below, then insert it into the content.', 'video-posts-webcam-recorder' ),
				'libraryUrl'         => admin_url( 'upload.php' ),
				'featureProvidedBy'  => __( 'Media capture feature is provided by the VideoWhisper', 'video-posts-webcam-recorder' ),
				'pluginName'         => __( 'Webcam Microphone Screen Recorder', 'video-posts-webcam-recorder' ),
				'pluginUrl'          => admin_url( 'plugin-install.php?tab=plugin-information&plugin=video-posts-webcam-recorder&TB_iframe=true&width=600&height=550' ),
				'assistancePrefix'   => __( 'For assistance,', 'video-posts-webcam-recorder' ),
				'contactText'        => __( 'Contact developers', 'video-posts-webcam-recorder' ),
				'contactUrl'         => 'https://consult.videowhisper.com',
				'modes'              => self::media_capture_mode_labels(),
			)
		);
	}

	/**
	 * Checks whether an administration page has opted into media capture.
	 *
	 * Standard post editors and the Media Library are always supported. Other
	 * plugin-owned pages must explicitly opt in by their `page` URL value.
	 *
	 * @param string $hook_suffix Current administration page.
	 * @param array  $options     Recorder options.
	 * @return bool
	 */
	public static function media_capture_admin_page_enabled( $hook_suffix, $options ) {
		if ( in_array( $hook_suffix, array( 'post.php', 'post-new.php', 'upload.php' ), true ) ) {
			return true;
		}

		if ( self::media_capture_tutor_addon_owns_current_page() ) {
			return false;
		}

		$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only current-page routing.
		$pages = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) ( $options['mediaCaptureAdminPages'] ?? '' ) ) ) ) );
		return $page && in_array( $page, $pages, true );
	}

	/**
	 * Let the dedicated Tutor LMS addon own its Course Builder media frames.
	 *
	 * The generic opt-in remains available on this route when the addon is not
	 * active. This avoids loading two recorder tabs and two recorder assets when
	 * the Tutor-specific integration is installed.
	 *
	 * @return bool
	 */
	public static function media_capture_tutor_addon_owns_current_page() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only current-page routing.
		return 'create-course' === $page && class_exists( 'VideoWhisper\\TutorVideo\\Spike\\Media_Capture_Adapter' );
	}

	/**
	 * Resolves an optional edited-post ID from configured admin URL parameters.
	 *
	 * @param array $options Recorder options.
	 * @return int
	 */
	public static function media_capture_current_post_id( $options ) {
		$arguments = array_filter( array_map( 'sanitize_key', array_map( 'trim', explode( ',', (string) ( $options['mediaCapturePostIdArgs'] ?? 'post,post_id,course_id' ) ) ) ) );
		foreach ( $arguments as $argument ) {
			if ( isset( $_GET[ $argument ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only edited-post context.
				$post_id = absint( wp_unslash( $_GET[ $argument ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only edited-post context.
				if ( $post_id && get_post( $post_id ) && current_user_can( 'edit_post', $post_id ) ) {
					return $post_id;
				}
			}
		}

		return 0;
	}

	/**
	 * Adds a button beside the classic editor's Add Media button.
	 *
	 * @param string $editor_id Editor identifier.
	 * @return void
	 */
	public static function media_capture_editor_button( $editor_id ) {
		if ( self::media_capture_tutor_addon_owns_current_page() ) {
			return;
		}

		$options = self::getOptions();
		if ( ! current_user_can( 'upload_files' ) || empty( $options['mediaLibrary'] ) || ! self::browser_recorder_enabled_modes( $options ) ) {
			return;
		}
		?>
		<button type="button" class="button vw-capture-media-button" data-editor="<?php echo esc_attr( $editor_id ); ?>" aria-haspopup="dialog" aria-controls="wp-media-modal">
			<span class="dashicons dashicons-camera" aria-hidden="true"></span>
			<?php esc_html_e( 'Capture Media', 'video-posts-webcam-recorder' ); ?>
		</button>
		<?php
	}

	/**
	 * Generates a self-contained recorder configuration for a media modal.
	 *
	 * @param string $mode    Capture mode.
	 * @param int    $post_id Current post, if one is being edited.
	 * @return array
	 */
	public static function media_capture_recorder_config( $mode, $post_id = 0 ) {
		$owner_token = self::browser_recorder_owner_token();
		return array(
			'mode'       => $mode,
			'renderMode' => 'container',
			'ui'         => array(
				'launchLabel'     => self::browser_recorder_launch_label( $mode ),
				'skipPreparation' => true,
			),
			'limits' => array( 'maxBytes' => min( 104857600, wp_max_upload_size() ) ),
			'upload'     => array(
				'enabled'        => true,
				'endpoint'       => esc_url_raw( rest_url( 'videowhisper-recorder/v1/posts-upload' ) ),
				'deleteEndpoint' => esc_url_raw( rest_url( 'videowhisper-recorder/v1/posts-delete' ) ),
				'fieldName'      => 'media',
				'csrfToken'      => wp_create_nonce( 'wp_rest' ),
				'ownerToken'     => $owner_token,
				'headers'        => array( 'X-WP-Nonce' => wp_create_nonce( 'wp_rest' ) ),
				'metadata'       => array(
					'integration' => 'video-posts-webcam-recorder',
					'postId'      => absint( $post_id ),
				),
			),
			'completion' => array( 'mode' => 'stay-open' ),
		);
	}

	/**
	 * Labels exposed to the media modal, keyed by recorder mode.
	 *
	 * @return array
	 */
	public static function media_capture_mode_labels() {
		return array(
			'video'             => __( 'Webcam Video', 'video-posts-webcam-recorder' ),
			'audio'             => __( 'Microphone Audio', 'video-posts-webcam-recorder' ),
			'screen'            => __( 'Screen Capture', 'video-posts-webcam-recorder' ),
			'screen-microphone' => __( 'Screen Capture', 'video-posts-webcam-recorder' ),
			'photo'             => __( 'Webcam Photo', 'video-posts-webcam-recorder' ),
			'screenshot'        => __( 'Screenshot', 'video-posts-webcam-recorder' ),
		);
	}
}
