<?php
namespace VideoWhisper\Recorder;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

trait H5Videochat {
	// Use only the paired WordPress build. Ignore files left behind by older versions.
	private static function enqueue_legacy_recorder( $handle ) {
		$root     = dirname( __DIR__ ) . '/';
		$url      = dirname( plugin_dir_url( __FILE__ ) ) . '/';
		$file     = $root . 'static/legacy-asset-manifest.json';
		$manifest = is_readable( $file ) ? wp_json_file_decode( $file, array( 'associative' => true ) ) : null;
		if ( 'classic-iife' !== ( $manifest['format'] ?? '' ) || ! is_array( $manifest['files'] ?? null ) ) {
			return false;
		}

		$entries = array();
		foreach ( $manifest['files'] as $relative => $digest ) {
			if ( ! preg_match( '~\Astatic/(css|js)/main\.[A-Za-z0-9_-]+\.chunk\.\1\z~', $relative, $match ) ) {
				continue;
			}
			$type = $match[1];
			if ( isset( $entries[ $type ] ) || ! is_string( $digest ) || ! preg_match( '/^[a-f0-9]{64}$/D', $digest )
				|| ! is_readable( $root . $relative ) || ! hash_equals( $digest, hash_file( 'sha256', $root . $relative ) ) ) {
				return false;
			}
			$entries[ $type ] = $relative;
		}
		if ( empty( $entries['js'] ) || empty( $entries['css'] ) ) {
			return false;
		}

		wp_enqueue_style( $handle, $url . $entries['css'], array(), null );
		wp_enqueue_script( $handle, $url . $entries['js'], array( 'react', 'react-dom', 'wp-element' ), null, true );
		return true;
	}


	static function inList( $keys, $data ) {
		if ( ! $keys ) {
			return 0;
		}
		if ( ! $data ) {
			return 0;
		}
		if ( strtolower( trim( $data ) ) == 'all' ) {
			return 1;
		}
		if ( strtolower( trim( $data ) ) == 'guest' ) {
			return 1;
		}
		if ( strtolower( trim( $data ) ) == 'none' ) {
			return 0;
		}

		$list = explode( ',', strtolower( trim( $data ) ) );
		if ( in_array( 'all', $list ) ) {
			return 1;
		}

		foreach ( $keys as $key ) {
			foreach ( $list as $listing ) {
				if ( strtolower( trim( $key ) ) == trim( $listing ) ) {
					return 1;
				}
			}
		}

			return 0;
	}

	static function enqueueUI() {
		wp_enqueue_script( 'jquery' );

		$base_url  = dirname( plugin_dir_url( __FILE__ ) );
		$base_path = dirname( __DIR__ );
		wp_enqueue_style( 'fomantic-ui', $base_url . '/scripts/semantic/semantic.min.css', array(), (string) filemtime( $base_path . '/scripts/semantic/semantic.min.css' ) );
		wp_enqueue_script( 'fomantic-ui', $base_url . '/scripts/semantic/semantic.min.js', array( 'jquery' ), (string) filemtime( $base_path . '/scripts/semantic/semantic.min.js' ), true );
	}


	static function videowhisper_recorder_inline( $atts ) {

			$atts = shortcode_atts(
				array(
					'exiturl' => '',
				),
				$atts,
				'videowhisper_recorder_inline'
			);

	}

	static function videowhisper_html5recorder( $atts ) {

			$atts = shortcode_atts(
				array(
					'exiturl' => '',
				),
				$atts,
				'videowhisper_html5recorder'
			);

		$exitURL = sanitize_url( $atts['exiturl'] );

		self::enqueueUI();

		$options = self::getOptions();
		$exitURL = self::recorder_exit_url( $options, $exitURL );

		$current_user = wp_get_current_user();
		$userID = 0;
		$userkeys = array();

		if ( $current_user->exists() ) {
			if ( $current_user->user_nicename ) {
				$username = urlencode( $current_user->user_nicename );
			} else {
				$visitor = 1;
			}
		}

		$username = sanitize_file_name( $username ?? '' );

		// access keys
		if ( $current_user->exists() ) {
			$userkeys   = $current_user->roles;
			$userkeys[] = $current_user->user_login;
			$userkeys[] = $current_user->ID;
			$userkeys[] = $current_user->user_email;
			$userID     = $current_user->ID;
		}

		$msg      = '';
		$loggedin = 0;

		switch ( $options['canRecord'] ) {
			case 'all':
				$loggedin = 1;

				if ( ! $username ) {
					$timeZone = get_option( 'gmt_offset' ) * 3600;
					$username = 'VW-' . str_replace( '.', '_', self::get_ip_address() ) . '-' . gmdate( 'd_m_Y-H_i', time() + $timeZone );
				}
				break;

			case 'members':
				if ( $username ) {
					$loggedin = 1;
				} else {
					$msg = '<a href="' . wp_login_url() . '">Please login first or register an account! Click here to return to website.</a>';
				}
				break;

		case 'list':
				if ( $username ) {
					if ( self::inList( $userkeys, $options['recordList'] ) ) {
						$loggedin = 1;
					} else {
						$msg = '<a href="' . wp_login_url() . '">' . $username . ', you are not in the allowed recorder list.</a>';
					}
				} else {
					$msg = '<a href="' . wp_login_url() . '">Please login first or register an account!</a>';
				}
		break;
		}

		if ( ! $loggedin ) {
			return '<div class="ui segment red">' . $msg . '</div>';
		}

		$sessionKey = 'VideoWhisper';
		$instanceToken = uniqid( 'vwPostsRecorder_', false );
		$configName = 'VideoWhisperPostsRecorder_' . $instanceToken;
		$appContainerId = 'vwPostsRecorderAppContainer_' . $instanceToken;
		$appRootId = 'vwPostsRecorderVideochat_' . $instanceToken;
		$instanceId = 'vw-posts-recorder-' . $instanceToken;
		
		$ajaxurl = self::recorder_ajax_url();
		$dataCode = sprintf(
			'window.%1$s = %2$s;' . "\n" .
			'window.VideoWhisperInstances = window.VideoWhisperInstances || [];' . "\n" .
			'window.VideoWhisperInstances.push(%3$s);' . "\n" .
			'if (window.VideoWhisperMountAll) window.VideoWhisperMountAll();',
			esc_js( $configName ),
			wp_json_encode(
				array(
					'userID'     => (int) $userID,
					'sessionID'  => 1,
					'sessionKey' => $sessionKey,
					'roomID'     => 1,
					'performer'  => 1,
					'userName'   => $username,
					'exitURL'    => $exitURL,
					'roomName'   => $username,
					'serverURL'  => $ajaxurl,
					'checkWait'  => ! empty( $options['whitelabel'] ),
					'whitelabel' => ! empty( $options['whitelabel'] ),
				)
			),
			wp_json_encode(
				array(
					'instanceId' => $instanceId,
					'rootId'     => $appRootId,
					'configName' => $configName,
				)
			)
		);

		//
		// wp_enqueue_style( 'semantic-app', '//cdn.jsdelivr.net/npm/semantic-ui@2.4.2/dist/semantic.min.css');
		wp_enqueue_script( 'fomantic-ui', dirname( plugin_dir_url( __FILE__ ) ) . '/scripts/semantic/semantic.min.js', array( 'jquery' ), (string) filemtime( dirname( __DIR__ ) . '/scripts/semantic/semantic.min.js' ), true );

		if ( ! self::enqueue_legacy_recorder( 'vw-posts-recorder-app' ) ) {
			return esc_html__( 'The recorder files are missing or incomplete. Please reinstall the plugin.', 'video-posts-webcam-recorder' );
		}

		/*
				$title = $room;
				if ($atts['title']) $title = $atts['title'];
				$htmlCode .='<div id="videowhisperHeader" class="ui ' . $options['interfaceClass'] .' segment header attached">' . $title . '</div>';
			*/

		$cssCode = html_entity_decode( stripslashes( $options['appCSS'] ) );

		$htmlCode  = '';
		$htmlCode .= '<!--VideoWhisper.com - HTML5 Videochat web app - uid:' . (int) $userID . ' u:' . esc_html( $username ) . '-->' . "\n";
		$htmlCode .= '<noscript>You need to enable JavaScript to run this app. For more details see <a href="https://paidvideochat.com/html5-videochat/">HTML5 Videochat</a> or <a href="https://videowhisper.com/">contact HTML5 Videochat developers</a>.</noscript>' . "\n";
		$htmlCode .= '<div class="vw-recorder-consent" id="' . esc_attr( $appRootId . '_notice' ) . '"><p>' .
			esc_html__( 'Opening the legacy recorder lets VideoWhisper check the app license. Your browser shares the site origin, app version and IP address with videowhisper.com, videowhispers.com and ateom.com.', 'video-posts-webcam-recorder' ) .
			'</p><button type="button" class="button" id="' . esc_attr( $appRootId . '_open' ) . '">' .
			esc_html__( 'Open legacy recorder', 'video-posts-webcam-recorder' ) . '</button></div>';
		$htmlCode .= '<script>document.getElementById(' . wp_json_encode( $appRootId . '_open' ) . ').addEventListener("click",function(){' .
			'var box=document.getElementById(' . wp_json_encode( $appContainerId ) . ');box.hidden=false;this.parentElement.hidden=true;' .
			$dataCode . '},{once:true});</script>';
		$htmlCode .= '<div hidden id="' . esc_attr( $appContainerId ) . '"><div id="' . esc_attr( $appRootId ) . '"></div></div>' . "\n";
		
		$htmlCode .= '<style>' . "\n";
		$htmlCode .= '#' . esc_attr( $appContainerId ) . "\n{\ndisplay: block;\nmin-height: 50px;\nheight: inherit;\nbackground-color: #eee;\nposition: relative;\nz-index: 102 !important;\n}\n";
		$htmlCode .= '#' . esc_attr( $appRootId ) . "\n{\ndisplay: block;\nwidth: 100%;\nheight: 100%;\nposition: absolute;\nz-index: 102 !important;\n}\n";
		$htmlCode .= $cssCode . "\n</style>";

		return $htmlCode;

	}


	static function path2url( $file, $Protocol = 'https://' ) {
		if ( is_ssl() && $Protocol == 'http://' ) {
			$Protocol = 'https://';
		}

		$host = isset( $_SERVER['HTTP_HOST'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) : '';
		$url  = $Protocol . $host;

		// on godaddy hosting uploads is in different folder like /var/www/clients/ ..
		$upload_dir = wp_upload_dir();
		if ( strstr( $file, $upload_dir['basedir'] ) ) {
			return $upload_dir['baseurl'] . str_replace( $upload_dir['basedir'], '', $file );
		}

		// folder under WP path
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( strstr( $file, get_home_path() ) ) {
			return site_url() . str_replace( get_home_path(), '', $file );
		}

		// under document root
		$document_root = isset( $_SERVER['DOCUMENT_ROOT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) : '';
		if ( $document_root && strstr( $file, $document_root ) ) {
			return $url . str_replace( $document_root, '', $file );
		}

		return $url . $file;
	}

	/**
	 * Retrieves the best guess of the client's actual IP address.
	 * Takes into account numerous HTTP proxy headers due to variations
	 * in how different ISPs handle IP addresses in headers between hops.
	 */
	static function get_ip_address() {
		$ip_keys = array( 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR' );
		foreach ( $ip_keys as $key ) {
			if ( array_key_exists( $key, $_SERVER ) === true ) {
				foreach ( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) ) as $ip ) {
					// trim for safety measures
					$ip = trim( $ip );
					// attempt to validate IP
					if ( self::validate_ip( $ip ) ) {
						return $ip;
					}
				}
			}
		}

		return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : false;
	}


		/**
		 * Ensures an ip address is both a valid IP and does not fall within
		 * a private network range.
		 */
	static function validate_ip( $ip ) {
		if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) === false ) {
			return false;
		}
		return true;
	}


	static function appSfx() {
		// sound effects sources

		// $base = dirname(plugin_dir_url(__FILE__)) . '/sounds/';

		return array();
	}


	static function appText() {
		 // implement translations

		// returns texts
			return array(
					'Record' => __( 'Record', 'video-posts-webcam-recorder' ),
					'Send'   => __( 'Send', 'video-posts-webcam-recorder' ),
			);
	}

	static function appUserOptions( $userID, $options ) {
		return array(
			'h5v_dark' => self::is_true( $userID ? get_user_meta( $userID, 'h5v_dark', true ) : false ),
		);
	}


	static function is_true( $val, $return_null = false ) {
		$boolval = ( is_string( $val ) ? filter_var( $val, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) : (bool) $val );
		return $boolval === null && ! $return_null ? false : $boolval;
	}


	static function appFail( $message = 'Request Failed', $response = null ) {
		// bad request: fail

		if ( ! $response ) {
			$response = array();
		}

		$response['error'] = $message;

		$response['VideoWhisper'] = 'https://videowhisper.com';

			echo wp_json_encode( $response );

		die();
	}

	static function appRoom( $userName, $options, $exitURL = '' ) {
		// public room parameters, specific for this user
		// depends on integration

		$room = array();

		$room['ID']   = 1;
		$room['name'] = $userName;

		$room['performer']   = $userName;
		$room['performerID'] = 1;

		$isPerformer = 1;

		// screen

		$room['screen'] = 'RecorderScreen';

		// $room['actionPrivate'] = !$isPerformer;
		$room['privateUID'] = 0;

		$room['actionID'] = 0;

		// custom buttons
		$actionButtons = array();

		// _ will be added to target
		$actionButtons['exitDashboard'] = array(
			'name'    => 'exitDashboard',
			'icon'    => 'close',
			'color'   => 'red',
			'floated' => 'right',
			'target'  => 'top',
			'url'     => self::recorder_exit_url( $options, $exitURL ),
			'text'    => 'Exit',
			'tooltip' => __( 'Exit', 'video-posts-webcam-recorder' ),
		);
		$room['actionButtons']          = $actionButtons;

		return $room;
	}

	private static function recordingDirectory( string $base, string $room ): string|false {
		$base = $base && wp_mkdir_p( $base ) ? wp_normalize_path( (string) realpath( $base ) ) : '';
		return $base ? self::recordingSubdirectory( $base, sanitize_file_name( $room ) ) : false;
	}

	private static function recordingSubdirectory( string $parent, string $segment ): string|false {
		if ( '' === $segment || '.' === $segment || '..' === $segment || basename( $segment ) !== $segment || str_contains( $segment, '\\' ) ) {
			return false;
		}
		$directory = $parent . '/' . $segment;
		return wp_mkdir_p( $directory ) && wp_normalize_path( (string) realpath( $directory ) ) === $directory ? $directory : false;
	}

	/** Store a native WordPress upload under an exclusively reserved room filename. */
	private static function appStoreRoomUpload( $file, string $directory, array $allowed ): string|\WP_Error {
		$filename = is_array( $file ) && is_string( $file['name'] ?? null ) ? sanitize_file_name( $file['name'] ) : '';
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		if ( ! $filename || stripos( $filename, '.php' ) !== false || ! in_array( $ext, $allowed, true ) ) {
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'video-posts-webcam-recorder' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! is_string( $file['tmp_name'] ?? null ) || ! is_int( $file['error'] ?? null ) || UPLOAD_ERR_OK !== $file['error'] ) {
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'video-posts-webcam-recorder' ) );
		}
		$file['name'] = $filename;
		$upload = wp_handle_upload( $file, array( 'test_form' => false ) );
		if ( isset( $upload['error'] ) ) {
			return new \WP_Error( 'vw_recording_invalid_upload', $upload['error'] );
		}

		$source = $upload['file'];
		$stored_name = basename( $source );
		if ( stripos( $stored_name, '.php' ) !== false || ! in_array( strtolower( pathinfo( $stored_name, PATHINFO_EXTENSION ) ), $allowed, true ) ) {
			wp_delete_file( $source );
			return new \WP_Error( 'vw_recording_invalid_upload', __( 'Invalid file upload.', 'video-posts-webcam-recorder' ) );
		}

		$path = $directory . '/' . wp_unique_filename( $directory, $stored_name );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.PHP.NoSilencedErrors.Discouraged -- A disappearing staged file is reported as an upload failure.
		$input = @fopen( $source, 'rb' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen,WordPress.PHP.NoSilencedErrors.Discouraged -- Exclusive creation prevents concurrent writes from replacing a room file.
		$output = $input ? @fopen( $path, 'xb' ) : false;
		$complete = false;
		if ( $output ) {
			$size = fstat( $input );
			$copied = stream_copy_to_stream( $input, $output );
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the exclusive file before publishing or removing it.
			$closed = fclose( $output );
			$complete = $size && $copied === $size['size'] && $closed;
			if ( ! $complete ) {
				wp_delete_file( $path );
			}
		}
		if ( $input ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Release the temporary upload stream.
			fclose( $input );
		}
		wp_delete_file( $source );

		return $complete ? $path : new \WP_Error( 'vw_recording_room_storage', __( 'The uploaded file could not be saved.', 'video-posts-webcam-recorder' ) );
	}

	static function handle_upload( $file, $destination ) {
		   // ex $_FILE['myfile']

		if ( ! function_exists( 'wp_handle_upload' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		   $movefile = wp_handle_upload( $file, array( 'test_form' => false ) );

		if ( $movefile && ! isset( $movefile['error'] ) ) {
			if ( ! $destination ) {
				return 0;
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			global $wp_filesystem;
			if ( ! WP_Filesystem() || ! $wp_filesystem->move( $movefile['file'], $destination, true ) ) {
				return __( 'Could not move the uploaded file.', 'video-posts-webcam-recorder' );
			}

			return 0;
		} else {
			/*
			 * Error generated by _wp_handle_upload()
			 * @see _wp_handle_upload() in wp-admin/includes/file.php
			 */
			return $movefile['error']; // return error
		}

	}


	/**
	 * Returns the nonce-protected public AJAX endpoint used by the legacy app.
	 *
	 * Passing the endpoint as the explicit admin_url() path preserves the core
	 * admin-ajax.php route when an endpoint guard customizes general admin URLs.
	 *
	 * @return string
	 */
	static function recorder_ajax_url() {
		return add_query_arg(
			array(
				'action'   => 'vw_rec_app',
				'_wpnonce' => wp_create_nonce( 'vw_rec_app' ),
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	// !App Ajax handlers
	static function vw_rec_app() {
		if ( ! check_ajax_referer( 'vw_rec_app', '_wpnonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request.', 'video-posts-webcam-recorder' ) ), 403 );
		}

		$options = self::getOptions();
		ob_clean();

		$http_origin              = get_http_origin();
		$response['http_origin']  = $http_origin;
		$response['VideoWhisper'] = 'https://videowhisper.com';

		$task    = isset( $_POST['task'] ) ? sanitize_file_name( wp_unslash( $_POST['task'] ) ) : '';
		$devMode = isset( $_POST['devMode'] ) ? self::is_true( sanitize_text_field( wp_unslash( $_POST['devMode'] ) ) ) : false; // app in devMode

		$requestUID = isset( $_POST['requestUID'] ) ? absint( wp_unslash( $_POST['requestUID'] ) ) : 0; // directly requested private call

		// originally passed trough window after creating session
		// urlvar user_id > php var $userID
		$userID = 0;
		$sessionID = 0;
		$roomID = 0;
		$sessionKey = 'VideoWhisper';
		$privateUID = 0;
		$roomActionID = 0;
		$exitURL = '';

		$VideoWhisper = isset( $_POST['VideoWhisper'] ) && is_array( $_POST['VideoWhisper'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['VideoWhisper'] ) ) : array();

		// session info received trough VideoWhisper POST var
		if ( count( $VideoWhisper ) ) {
			$userID     = absint( $VideoWhisper['userID'] ?? 0 );
			$sessionID  = absint( $VideoWhisper['sessionID'] ?? 0 );
			$roomID     = absint( $VideoWhisper['roomID'] ?? 0 );
			$sessionKey = sanitize_text_field( $VideoWhisper['sessionKey'] ?? 'VideoWhisper' );

			$privateUID   = absint( $VideoWhisper[ 'privateUID' ] ?? 0 ); // in private call
			$roomActionID = absint( $VideoWhisper['roomActionID'] ?? 0 );

			$exitURL = sanitize_url( $VideoWhisper['exitURL'] ?? '' );
		}

		$user = wp_get_current_user();
		$user_exists = $user && $user->exists();

		if ( $user_exists ) {
			if ( ! $userID ) {
				$userID = intval( $user->ID );
			}
			if ( ! $sessionID ) {
				$sessionID = 1;
			}
			if ( ! $roomID ) {
				$roomID = 1;
			}
			if ( $userID != $user->ID ) {
				self::appFail( "Invalid userID ($userID)!" );
			}
			$userName = sanitize_file_name( $user->user_nicename ? $user->user_nicename : $user->user_login );
			$roomName = $userName;
		} else {
			$userID = 0;
			$digest = self::browser_recorder_guest_digest();
			if ( ! $digest ) self::appFail( __( 'The recording session has expired. Reload the page and try again.', 'video-posts-webcam-recorder' ) );
			$userName = 'guest_' . $digest;
			$roomName = $userName;
		}

		if ( $task == 'login' ) {
			// retrieve wp info
			if ( ! $user_exists ) {
								$isVisitor = 1;
				// self::appFail('User not found: ' . $userID);

					if ( isset( $_COOKIE['htmlchat_username'] ) && sanitize_text_field( wp_unslash( $_COOKIE['htmlchat_username'] ) ) ) {
						$userName = sanitize_text_field( wp_unslash( $_COOKIE['htmlchat_username'] ) );
					} else {
						$userName = 'G_' . base_convert( time() % 36 * wp_rand( 0, 36 * 36 ), 10, 36 );
					setcookie( 'htmlchat_username', $userName );
				}

				$isPerformer = 0;

			}

			// reset user preferences
			if ( $userID ) {
				if ( is_array( $options['appSetup'] ) ) {
					if ( array_key_exists( 'User', $options['appSetup'] ) ) {
						if ( is_array( $options['appSetup']['User'] ) ) {
							foreach ( $options['appSetup']['User'] as $key => $value ) {
								$optionCurrent = get_user_meta( $userID, $key, true );

								if ( empty( $optionCurrent ) || $options['appOptionsReset'] ) {
									update_user_meta( $userID, $key, $value );
								}
							}
						}
					}
				}
			}

					// $balance = floatval(self::balance($userID, false, $options)); //final only, not temp

					// user session parameters and info, updates
					$response['user'] = array(
						'ID'         => intval( $userID ),
						'name'       => $userName,
						'sessionID'  => intval( $sessionID ),
						'sessionKey' => intval( $sessionID ),
						'loggedIn'   => true,
						'balance'    => 0,
						'avatar'     => get_avatar_url( $userID, array( 'default' => dirname( plugin_dir_url( __FILE__ ) ) . '/images/avatar.png' ) ),
					);

					// if ($userID != $rm->owner) $privateUID = $rm->owner; //the other user is room owner

					$response['room'] = self::appRoom( $userName, $options, $exitURL );

					$response['user']['options'] = self::appUserOptions( $userID, $options );

					// config params, const
					$response['config'] = array(
						'wss'              => $options['wsURLWebRTC'] ?? '',
						'application'      => $options['applicationWebRTC'] ?? '',

						'videoCodec'       => $options['webrtcVideoCodec'] ?? '',
						'videoBitrate'     => $options['webrtcVideoBitrate'] ?? 0,
						'audioBitrate'     => $options['webrtcAudioBitrate'] ?? 0,
						'audioCodec'       => $options['webrtcAudioCodec'] ?? '',
						'autoBroadcast'    => false,
						'actionFullscreen' => true,
						'actionFullpage'   => false,

						'serverURL'        => self::recorder_ajax_url(),
					);

					// translations
					$response['config']['text']       = self::appText();
					$response['config']['sfx']        = self::appSfx();
					$response['config']['balanceURL'] = '';

					// pass app setup config parameters
					if ( is_array( $options['appSetup'] ) ) {
						if ( array_key_exists( 'Config', $options['appSetup'] ) ) {
							if ( is_array( $options['appSetup']['Config'] ) ) {
								foreach ( $options['appSetup']['Config'] as $key => $value ) {
									$response['config'][ $key ] = $value;
								}
							}
						}
					}

					// The app must keep using the local, nonce-protected AJAX endpoint.
					$response['config']['serverURL'] = self::recorder_ajax_url();

					$response['config']['exitURL'] = self::recorder_exit_url( $options, $exitURL );

					$response['config']['loaded'] = true;

		}

		$needUpdate = array();

		// process app task (other than login)
		switch ( $task ) {

			case 'login':
				break;

			case 'tick':
				break;

			case 'options':
				break;

			case 'update':
				break;

			case 'recorder_upload':
				if ( ! self::browser_recorder_access_allowed() ) {
					self::appFail( __( 'Please log in to record.', 'video-posts-webcam-recorder' ) );
				}

				if ( ! $roomName ) {
					self::appFail( 'No room for recording.' );
				}
				if ( strstr( $roomName, '.php' ) ) {
					self::appFail( 'Bad uploader!' );
				}

					$mode     = isset( $_POST['mode'] ) ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : '';
					$scenario = isset( $_POST['scenario'] ) ? sanitize_text_field( wp_unslash( $_POST['scenario'] ) ) : '';

				if ( ! $privateUID ) {
					$privateUID = 0; // public room
				}

				$destination = self::recordingDirectory( (string) $options['uploadsPath'], $roomName );
				if ( ! $destination ) {
					self::appFail( __( 'Could not create the recording directory.', 'video-posts-webcam-recorder' ) );
				}
				$allowed = array( 'mp3', 'ogg', 'opus', 'mp4', 'webm' );
				$uploads = 0;
				$filename = '';
				$filepath = '';
				foreach ( $_FILES as $file ) {
					$saved = self::appStoreRoomUpload( $file, $destination, $allowed );
					if ( is_wp_error( $saved ) ) {
						$response['warning'] = $saved->get_error_message();
						continue;
					}
					$filepath = $saved;
					$filename = wp_basename( $filepath );
					$response['uploadRecLastExt'] = strtolower( pathinfo( $filepath, PATHINFO_EXTENSION ) );
					$response['uploadRecLastF'] = $filename;
					$response['uploadRecLast'] = $filepath;
					++$uploads;
					$filetype = wp_check_filetype( $filepath );

					$attachment_args = array(
						'guid'           => self::path2url( $filepath ),
						'post_mime_type' => $filetype['type'],
						'post_title'     => $filename,
						'post_content'   => '',
						'post_status'    => 'publish',
					);

					if ( $options['mediaLibrary'] ) {
						$attach_id = wp_insert_attachment( $attachment_args, $filepath );

						// Make sure that this file is included, as wp_generate_attachment_metadata() depends on it.
						require_once ABSPATH . 'wp-admin/includes/media.php';
						require_once ABSPATH . 'wp-admin/includes/image.php';

						// Generate the metadata for the attachment, and update the database record.
						try {
							$attach_data = wp_generate_attachment_metadata( $attach_id, $filepath );
							if ( ! empty( $attach_data ) ) {
								wp_update_attachment_metadata( $attach_id, $attach_data );
							}
						} catch ( \Exception $e ) {
							// Create a basic metadata array with file information
							$attach_data = array(
								'file' => wp_basename( $filepath ),
								'width' => 0,
								'height' => 0,
							);
							wp_update_attachment_metadata( $attach_id, $attach_data );
						
						// Add a warning to the response
						$response['warning'] = ($response['warning'] ?? '') . 'Error processing video metadata. The file may be incompatible or corrupted.';
					}
					//end $options['mediaLibrary']
					}
				}

				$response['uploadCount'] = $uploads;

					if ( ! $filepath || ! file_exists( $filepath ) ) {
					$response['warning'] = 'Recording upload failed!';
				}

				if ( $filepath && 'video' === $mode ) {
					if ( $options['videosharevod'] ) {
						if ( class_exists( 'VWvideoShare' ) ) {

							$playlists = sanitize_file_name( $userName );

							$categoryID = '';

							if ( $category ) {
								$categoryID = get_cat_ID( $category );
							}

							$output                 = \VWvideoShare::importFile( $filepath, $filename, $userID, $playlists, $categoryID, 'recorder', $roomName . ' Video Recording' );
							$response['vsv_output'] = $output;
						}
					}
				}

				break;

			default:
				$response['warning'] = 'Not implemented in this integration: ' . $task;

		}

		$response['startTime']           = 0;
		$response['messages']            = array(); // messages list
		$response['timestamp']           = time(); // update time
		$response['lastMessageID']       = 0;
		$response['roomUpdate']['users'] = array();

		echo wp_json_encode( $response );
		die();
	}

}
