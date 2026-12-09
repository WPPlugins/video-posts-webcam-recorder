<?php
namespace VideoWhisper\Recorder;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Local WordPress adapter for the bundled Webcam, Microphone & Screen
 * Recorder. It deliberately uses WordPress uploads and REST routes instead of
 * a remote executable so the plugin remains self-contained.
 */
trait BrowserRecorder {
	private static function browser_recorder_guest_proof( $name ) {
		if ( ! isset( $_COOKIE[ $name ] ) || ! is_string( $_COOKIE[ $name ] ) ) {
			return '';
		}
		return filter_var( wp_unslash( $_COOKIE[ $name ] ), FILTER_VALIDATE_REGEXP, array( 'options' => array( 'regexp' => '/^[a-f0-9]{64}$/D' ) ) ) ?: '';
	}

	/** Establish an independent, browser-held proof before page output starts. */
	static function browser_recorder_guest_cookie_init() {
		if ( is_user_logged_in() || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		$name = 'vwpostsrec_guest_' . COOKIEHASH;
		if ( '' !== self::browser_recorder_guest_proof( $name ) ) {
			return;
		}
		if ( headers_sent() ) {
			return;
		}
		try {
			$value = bin2hex( random_bytes( 32 ) );
		} catch ( \Exception $exception ) {
			return;
		}
		nocache_headers();
		if ( setcookie( $name, $value, array( 'expires' => 0, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax' ) ) ) {
			$_COOKIE[ $name ] = $value;
		}
	}


	static function browser_recorder_guest_digest() {
		$name = 'vwpostsrec_guest_' . COOKIEHASH;
		$proof = self::browser_recorder_guest_proof( $name );
		return '' !== $proof ? hash( 'sha256', $proof ) : '';
	}

	static function register_browser_recorder_routes() {
		register_rest_route(
			'videowhisper-recorder/v1',
			'/posts-upload',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'VWvideoPosts', 'browser_recorder_upload' ),
				'permission_callback' => '__return_true',
			)
		);
		register_rest_route(
			'videowhisper-recorder/v1',
			'/posts-delete',
			array(
				'methods'             => 'POST',
				'callback'            => array( 'VWvideoPosts', 'browser_recorder_delete' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	static function browser_recorder_shortcode( $atts ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) define( 'DONOTCACHEPAGE', true );
		nocache_headers();
		$atts = shortcode_atts(
			array(
				'mode'         => '',
				'modes'        => '',
				'direct_preview' => '',
				'default_name' => '',
				'category'     => '',
				'exiturl'      => '',
			),
			$atts,
			'videowhisper_recorder'
		);

		if ( ! self::browser_recorder_access_allowed() ) {
			return '<p>' . wp_kses_post( self::browser_recorder_access_message() ) . '</p>';
		}

		$options = self::getOptions();
		$modes = self::browser_recorder_requested_modes( $atts, $options );
		if ( ! $modes ) return '<p>' . esc_html__( 'No recorder item types are enabled in Recorder settings.', 'video-posts-webcam-recorder' ) . '</p>';
		self::enqueue_browser_recorder_assets();
		$direct_preview = self::browser_recorder_direct_preview( $atts['direct_preview'], $options );
		$exit_url = self::recorder_exit_url( $options, $atts['exiturl'] );
		$html = '<div class="vw-browser-recorder-list">';
		foreach ( $modes as $mode ) {
			$instance_id = 'vw-browser-posts-' . wp_generate_uuid4();
			$owner_token = self::browser_recorder_owner_token();
			$config = array(
				'target'     => '#' . $instance_id,
				'mode'       => $mode,
				'renderMode' => 'button',
				'limits' => array( 'maxBytes' => min( 104857600, wp_max_upload_size() ) ),
				'ui'         => array( 'launchLabel' => self::browser_recorder_launch_label( $mode ), 'skipPreparation' => $direct_preview ),
				'upload'     => array(
					'enabled'    => true,
					'endpoint'   => esc_url_raw( rest_url( 'videowhisper-recorder/v1/posts-upload' ) ),
					'deleteEndpoint' => esc_url_raw( rest_url( 'videowhisper-recorder/v1/posts-delete' ) ),
					'fieldName'  => 'media',
					'csrfToken'  => wp_create_nonce( 'wp_rest' ),
					'ownerToken' => $owner_token,
					'headers'    => array( 'X-WP-Nonce' => wp_create_nonce( 'wp_rest' ) ),
					'metadata'   => array(
						'integration'  => 'video-posts-webcam-recorder',
						'default_name' => sanitize_text_field( $atts['default_name'] ),
						'category'     => sanitize_text_field( $atts['category'] ),
					),
				),
				'completion' => $exit_url ? array(
					'mode'        => 'redirect',
					'redirectUrl' => $exit_url,
				) : array( 'mode' => 'close-and-return' ),
			);
			$html .= '<div id="' . esc_attr( $instance_id ) . '" class="vw-browser-recorder"></div>' . self::browser_recorder_mount_script( $instance_id, $config );
		}
		return $html . '</div>';
	}

	static function browser_recorder_enabled_modes( $options ) {
		$modes = array();
		if ( ! empty( $options['browserVideo'] ) ) $modes[] = 'video';
		if ( ! empty( $options['browserAudio'] ) ) $modes[] = 'audio';
		if ( ! empty( $options['browserScreen'] ) ) $modes[] = ! empty( $options['browserScreenMicrophone'] ) ? 'screen-microphone' : 'screen';
		if ( ! empty( $options['browserPhoto'] ) ) $modes[] = 'photo';
		if ( ! empty( $options['browserScreenshot'] ) ) $modes[] = 'screenshot';
		return $modes;
	}

	static function browser_recorder_requested_modes( $atts, $options ) {
		$enabled = self::browser_recorder_enabled_modes( $options );
		$requested = trim( (string) $atts['mode'] ) ? array( $atts['mode'] ) : ( trim( (string) $atts['modes'] ) ? explode( ',', $atts['modes'] ) : $enabled );
		$modes = array();
		foreach ( $requested as $requested_mode ) {
			$requested_mode = sanitize_key( trim( $requested_mode ) );
			if ( 'screen' === $requested_mode || 'screen-microphone' === $requested_mode ) $requested_mode = ! empty( $options['browserScreenMicrophone'] ) ? 'screen-microphone' : 'screen';
			if ( in_array( $requested_mode, $enabled, true ) && ! in_array( $requested_mode, $modes, true ) ) $modes[] = $requested_mode;
		}
		return $modes;
	}

	static function browser_recorder_direct_preview( $value, $options ) {
		if ( '' === (string) $value ) return ! empty( $options['browserDirectPreview'] );
		return in_array( strtolower( (string) $value ), array( '1', 'true', 'yes', 'on' ), true );
	}

	static function browser_recorder_launch_label( $mode ) {
		$labels = array(
			'video'             => __( 'Add Webcam Recording', 'video-posts-webcam-recorder' ),
			'audio'             => __( 'Add Microphone Recording', 'video-posts-webcam-recorder' ),
			'screen'            => __( 'Add Screen Recording', 'video-posts-webcam-recorder' ),
			'screen-microphone' => __( 'Add Screen Recording', 'video-posts-webcam-recorder' ),
			'photo'             => __( 'Add Webcam Photo', 'video-posts-webcam-recorder' ),
			'screenshot'        => __( 'Add Screen Screenshot', 'video-posts-webcam-recorder' ),
		);
		return $labels[ $mode ] ?? __( 'Add recording', 'video-posts-webcam-recorder' );
	}

	static function enqueue_browser_recorder_assets() {
		$selection = App_Assets::select();
		$app = $selection['assets'];
		wp_enqueue_style( 'vw-browser-recorder', $app['style_url'], array(), $app['version'] );
		wp_enqueue_script( 'vw-browser-recorder', $app['script_url'], $selection['script_dependencies'], $app['version'], true );
		App_Assets::enqueued( $selection );
	}

	static function browser_recorder_mount_script( $instance_id, $config ) {
		$script = '(function(){var config=' . wp_json_encode( $config ) . ';config.callbacks=config.callbacks||{};function mount(){if(window.VideoWhisperRecorder){window.VideoWhisperRecorder.mount(config);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",mount);}else{mount();}})();';
		return '<script>' . $script . '</script>';
	}

	static function browser_recorder_upload( $request ) {
		// Only the new explicit authenticated workflow bypasses legacy VOD import.
		$raw = $request->get_param( 'metadata' );
		$metadata = is_string( $raw ) && strlen( $raw ) <= 65536 ? json_decode( $raw, true ) : null;
		if ( is_array( $metadata ) && is_array( $metadata['uploadMetadata'] ?? null ) && array_key_exists( 'creatorWorkflow', $metadata['uploadMetadata'] ) ) {
			return \VideoWhisper\Recorder\Creator_Media::recording_upload( $request );
		}
		if ( ! self::browser_recorder_access_allowed() ) {
			return new \WP_Error( 'vw_recorder_forbidden', __( 'You are not allowed to record here.', 'video-posts-webcam-recorder' ), array( 'status' => 403 ) );
		}

		$owner_token = sanitize_text_field( (string) $request->get_param( 'ownerToken' ) );
		if ( ! self::browser_recorder_owner_token_matches( $owner_token ) ) {
			return new \WP_Error( 'vw_recorder_owner', __( 'The recording session has expired. Reload the page and try again.', 'video-posts-webcam-recorder' ), array( 'status' => 403 ) );
		}

		$files = $request->get_file_params();
		$file = $files['media'] ?? null;
		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new \WP_Error( 'vw_recorder_file', __( 'No valid recording was uploaded.', 'video-posts-webcam-recorder' ), array( 'status' => 400 ) );
		}
		if ( (int) $file['size'] > 100 * 1024 * 1024 ) {
			return new \WP_Error( 'vw_recorder_size', __( 'The uploaded file is too large.', 'video-posts-webcam-recorder' ), array( 'status' => 413 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$upload = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => self::browser_recorder_mimes(),
			)
		);
		if ( ! empty( $upload['error'] ) ) {
			return new \WP_Error( 'vw_recorder_upload', sanitize_text_field( $upload['error'] ), array( 'status' => 400 ) );
		}

		$metadata = json_decode( (string) $request->get_param( 'metadata' ), true );
		$metadata = is_array( $metadata ) ? $metadata : array();
		$upload_metadata = is_array( $metadata['uploadMetadata'] ?? null ) ? $metadata['uploadMetadata'] : array();
		$post_id = absint( $upload_metadata['postId'] ?? 0 );
		if ( $post_id && ! current_user_can( 'edit_post', $post_id ) ) {
			$post_id = 0;
		}
		$options = self::getOptions();
		$attachment_id = 0;
		if ( ! empty( $options['mediaLibrary'] ) ) {
			$filetype = wp_check_filetype( $upload['file'], self::browser_recorder_mimes() );
			$mime_type = $filetype['type'] ?: ( $file['type'] ?? '' );
			// Audio and video share the WebM extension. Use the actual track type when WordPress can read it.
			if ( 'webm' === $filetype['ext'] ) {
				$webm     = wp_read_video_metadata( $upload['file'] );
				$detected = $webm['mime_type'] ?? '';
				if ( in_array( $detected, array( 'audio/webm', 'video/webm' ), true ) ) {
					$mime_type = $detected;
				}
			}
			$attachment_id = wp_insert_attachment(
				array(
					'guid'           => esc_url_raw( $upload['url'] ),
					'post_mime_type' => sanitize_mime_type( $mime_type ),
					'post_parent'    => $post_id,
					'post_title'     => sanitize_file_name( pathinfo( $upload['file'], PATHINFO_FILENAME ) ),
					'post_status'    => 'inherit',
				),
				$upload['file']
			);
			if ( is_wp_error( $attachment_id ) ) {
				return new \WP_Error( 'vw_recorder_attachment', __( 'The recording could not be added to WordPress.', 'video-posts-webcam-recorder' ), array( 'status' => 500 ) );
			}
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $upload['file'] ) );
			update_post_meta( $attachment_id, '_vw_recorder_media_info', self::browser_recorder_sanitize_metadata( $metadata ) );
			update_post_meta( $attachment_id, '_vw_recorder_owner', self::browser_recorder_owner_data( $owner_token ) );
			update_post_meta( $attachment_id, '_vw_recorder_integration', 'video-posts-webcam-recorder' );
		}
		$vsv_output = self::browser_recorder_import_vsv( $upload['file'], $metadata, $options );

		return rest_ensure_response(
			array(
				'uploadId'      => $attachment_id ? (string) $attachment_id : wp_generate_uuid4(),
				'serverMediaId' => $attachment_id ? self::browser_recorder_media_id( $attachment_id, $owner_token ) : '',
				'remoteUrl'     => esc_url_raw( $upload['url'] ),
				'playbackUrl'   => esc_url_raw( $upload['url'] ),
				'status'        => 'ready',
				'metadata'      => array_filter(
					array(
						'attachmentId'    => $attachment_id ?: null,
						'mediaLibraryUrl' => $attachment_id ? admin_url( 'upload.php?item=' . $attachment_id ) : null,
						'attachment'      => $attachment_id ? array(
							'id'       => $attachment_id,
							'title'    => get_the_title( $attachment_id ),
							'mimeType' => get_post_mime_type( $attachment_id ),
							'url'      => esc_url_raw( $upload['url'] ),
						) : null,
						'mediaInfo'       => self::browser_recorder_sanitize_metadata( $metadata ),
						'videoShareVOD'   => $vsv_output,
					)
				),
			)
		);
	}

	static function browser_recorder_delete( $request ) {
		$owner_token = sanitize_text_field( (string) $request->get_param( 'ownerToken' ) );
		if ( ! self::browser_recorder_owner_token_matches( $owner_token ) ) {
			return new \WP_Error( 'vw_recorder_owner', __( 'The recording session has expired. Reload the page and try again.', 'video-posts-webcam-recorder' ), array( 'status' => 403 ) );
		}

		$attachment_id = self::browser_recorder_attachment_id_from_media_id( sanitize_text_field( (string) $request->get_param( 'serverMediaId' ) ), $owner_token );
		if ( ! $attachment_id || 'attachment' !== get_post_type( $attachment_id ) || 'video-posts-webcam-recorder' !== get_post_meta( $attachment_id, '_vw_recorder_integration', true ) ) {
			return new \WP_Error( 'vw_recorder_media', __( 'The requested Media Library item was not found.', 'video-posts-webcam-recorder' ), array( 'status' => 404 ) );
		}

		$deleted = wp_delete_attachment( $attachment_id, true );
		if ( ! $deleted ) {
			return new \WP_Error( 'vw_recorder_delete', __( 'The Media Library item could not be removed.', 'video-posts-webcam-recorder' ), array( 'status' => 500 ) );
		}

		return rest_ensure_response( array( 'deleted' => true, 'attachmentId' => $attachment_id ) );
	}

	static function browser_recorder_import_vsv( $path, $metadata, $options ) {
		$type = sanitize_key( (string) ( $metadata['type'] ?? '' ) );
		if ( empty( $options['videosharevod'] ) || ! in_array( $type, array( 'video', 'screen', 'screen-camera' ), true ) || ! class_exists( 'VWvideoShare' ) ) return null;
		$upload_metadata = is_array( $metadata['uploadMetadata'] ?? null ) ? $metadata['uploadMetadata'] : array();
		$category = sanitize_text_field( (string) ( $upload_metadata['category'] ?? '' ) );
		$category_id = $category ? get_cat_ID( $category ) : 0;
		$user = wp_get_current_user();
		$playlists = $user && $user->exists() ? sanitize_file_name( $user->user_login ) : 'guest';
		$title = sanitize_text_field( (string) ( $upload_metadata['default_name'] ?? '' ) );
			return \VWvideoShare::importFile( $path, basename( $path ), get_current_user_id(), $playlists, $category_id, 'recorder', $title ?: __( 'Browser recording', 'video-posts-webcam-recorder' ) );
	}

	static function browser_recorder_mimes() {
		// Core maps M4A to audio/mpeg and validates its real audio MIME aliases.
		$mimes = array(
			'webm' => 'video/webm', 'mp4' => 'video/mp4', 'm4a' => 'audio/mpeg', 'ogg' => 'audio/ogg',
			'opus' => 'audio/ogg', 'mp3' => 'audio/mpeg', 'jpg|jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
		);
		// The core MP3/M4A MIME group alone does not enforce each network extension.
		if ( is_multisite() ) {
			$types = get_site_option( 'upload_filetypes', 'jpg jpeg png gif' );
			if ( ! is_string( $types ) || ! in_array( 'm4a', preg_split( '/\s+/', strtolower( trim( $types ) ) ), true ) ) { unset( $mimes['m4a'] ); }
		}
		return $mimes;
	}

	static function browser_recorder_sanitize_metadata( $metadata ) {
		$allowed = array( 'id', 'sessionId', 'type', 'fileName', 'mimeType', 'sizeBytes', 'durationSeconds', 'width', 'height', 'frameRate', 'audioPresent', 'createdAt', 'mediaInfo', 'uploadMetadata' );
		return array_intersect_key( $metadata, array_flip( $allowed ) );
	}

	static function browser_recorder_media_info_summary( $metadata ) {
		$details = array();
		$type = isset( $metadata['type'] ) ? sanitize_text_field( $metadata['type'] ) : '';
		if ( $type ) {
			$details[] = ucfirst( $type );
		}
		$width = isset( $metadata['width'] ) ? absint( $metadata['width'] ) : 0;
		$height = isset( $metadata['height'] ) ? absint( $metadata['height'] ) : 0;
		if ( $width && $height ) {
			$details[] = $width . ' × ' . $height;
		}
		if ( isset( $metadata['durationSeconds'] ) && is_numeric( $metadata['durationSeconds'] ) ) {
			$details[] = number_format_i18n( (float) $metadata['durationSeconds'], 1 ) . ' s';
		}
		if ( isset( $metadata['mimeType'] ) ) {
			$details[] = sanitize_mime_type( $metadata['mimeType'] );
		}
		return $details ? implode( ' · ', $details ) : __( 'Browser-reported information is not available.', 'video-posts-webcam-recorder' );
	}

	static function browser_recorder_access_allowed() {
		$options = self::getOptions();
		$current_user = wp_get_current_user();
		if ( 'all' === ( $options['canRecord'] ?? 'members' ) ) return true;
		if ( ! $current_user || ! $current_user->exists() ) return false;
		if ( 'members' === ( $options['canRecord'] ?? 'members' ) ) return true;
		$keys = array_merge( $current_user->roles, array( $current_user->user_login, (string) $current_user->ID, $current_user->user_email ) );
		return self::inList( $keys, $options['recordList'] ?? '' );
	}

	static function browser_recorder_access_message() {
		return '<a href="' . esc_url( wp_login_url() ) . '">' . esc_html__( 'Please log in to record.', 'video-posts-webcam-recorder' ) . '</a>';
	}

	static function browser_recorder_owner_token() {
		$uid = get_current_user_id();
		$digest = $uid ? '' : self::browser_recorder_guest_digest();
		if ( ! $uid && ! $digest ) return '';
		$token = wp_generate_password( 40, false, false );
		set_transient( 'vw_posts_recorder_owner_' . hash( 'sha256', $token ), array( 'user_id' => $uid, 'guest_digest' => $digest ), HOUR_IN_SECONDS );
		return $token;
	}

	static function browser_recorder_owner_token_matches( $token ) {
		$owner = get_transient( 'vw_posts_recorder_owner_' . hash( 'sha256', $token ) );
		if ( ! is_array( $owner ) || (int) ( $owner['user_id'] ?? 0 ) !== get_current_user_id() ) return false;
		if ( get_current_user_id() ) return true;
		$digest = self::browser_recorder_guest_digest();
		return '' !== $digest && is_string( $owner['guest_digest'] ?? null ) && hash_equals( $owner['guest_digest'], $digest );
	}

	static function browser_recorder_attachment_id_from_media_id( $media_id, $token ) {
		$parts = explode( '.', $media_id, 2 );
		$attachment_id = isset( $parts[0] ) ? absint( $parts[0] ) : 0;
		$signature = isset( $parts[1] ) ? $parts[1] : '';
		$expected = hash_hmac( 'sha256', $attachment_id . '|' . $token, wp_salt( 'auth' ) );
		return $attachment_id && hash_equals( $expected, $signature ) ? $attachment_id : 0;
	}
	static function browser_recorder_owner_data( $token ) { return array( 'user_id' => get_current_user_id(), 'token_hash' => wp_hash( $token ), 'created_at' => time() ); }
	static function browser_recorder_media_id( $id, $token ) { return $id . '.' . hash_hmac( 'sha256', $id . '|' . $token, wp_salt( 'auth' ) ); }
}
