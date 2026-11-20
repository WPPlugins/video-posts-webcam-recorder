<?php
namespace VideoWhisper\Recorder;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

// ini_set('display_errors', 1);

trait Options {
	// define and edit settings


	// ! Admin Side

	static function admin_bar_menu( $wp_admin_bar ) {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$options = get_option( 'VWvideoRecorderOptions' );

		if ( current_user_can( 'editor' ) || current_user_can( 'administrator' ) ) {

			// find VideoWhisper menu
			$nodes = $wp_admin_bar->get_nodes();
			if ( ! $nodes ) {
				$nodes = array();
			}
			$found = 0;
			foreach ( $nodes as $node ) {
				if ( $node->title == 'VideoWhisper' ) {
					$found = 1;
				}
			}

			if ( ! $found ) {
				$wp_admin_bar->add_node(
					array(
						'id'    => 'videowhisper',
						'title' => '👁 VideoWhisper',
						'href'  => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);

				// more VideoWhisper menus

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-add',
							'title'  => __( 'Add Plugins', 'video-posts-webcam-recorder' ),
						'href'   => admin_url( 'plugin-install.php?s=videowhisper&tab=search&type=term' ),
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => 'videowhisper-contact',
							'title'  => __( 'Contact', 'video-posts-webcam-recorder' ),
						'href'   => 'https://consult.videowhisper.com/',
					)
				);
			}

				$menu_id = 'videowhisper-recorder';

				$wp_admin_bar->add_node(
					array(
						'parent' => 'videowhisper',
						'id'     => $menu_id,
						'title'  => '📹 ' . __( 'Media Capture', 'video-posts-webcam-recorder' ),
						'href'   => admin_url( 'admin.php?page=recorder' ),
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id,
						'id'     => $menu_id . '-new',
							'title'  => __( 'New Capture', 'video-posts-webcam-recorder' ),
						'href'   => admin_url( 'admin.php?page=recorder-new' ),
					)
				);

				$wp_admin_bar->add_node(
					array(
						'parent' => $menu_id,
						'id'     => $menu_id . '-list',
						'title'  => __( 'List', 'video-posts-webcam-recorder' ),
						'href'   => admin_url( 'admin.php?page=recorder-media' ),
					)
				);

					$wp_admin_bar->add_node(
						array(
							'parent' => $menu_id,
							'id'     => $menu_id . '-settings',
								'title'  => __( 'Settings', 'video-posts-webcam-recorder' ),
							'href'   => admin_url( 'admin.php?page=recorder' ),
						)
					);

			$wp_admin_bar->add_node(
				array(
					'parent' => $menu_id,
					'id'     => $menu_id . '-hosting',
						'title'  => __( 'Streaming Hosting', 'video-posts-webcam-recorder' ),
					'href'   => 'https://webrtchost.com/hosting-plans/',
				)
			);

			$wp_admin_bar->add_node(
				array(
					'parent' => $menu_id,
					'id'     => $menu_id . '-turnkey',
						'title'  => __( 'Turnkey Plans', 'video-posts-webcam-recorder' ),
					'href'   => 'https://paidvideochat.com/order/',
				)
			);
		}

	}


	static function admin_menu() {

		add_menu_page( 'Media Capture', 'Media Capture', 'manage_options', 'recorder', array( 'VWvideoPosts', 'adminOptions' ), 'dashicons-video-alt2', 83 );
		add_submenu_page( 'recorder', 'New Capture', 'New Capture', 'manage_options', 'recorder-new', array( 'VWvideoPosts', 'recorderNew' ) );
		add_submenu_page( 'recorder', 'Media Capture List', 'List', 'upload_files', 'recorder-media', array( 'VWvideoPosts', 'recorderMedia' ) );
		add_submenu_page( 'recorder', 'Settings', 'Settings', 'manage_options', 'recorder-settings', array( 'VWvideoPosts', 'adminOptions' ) );

		$options = self::getOptions();
		if ( ! empty( $options['mediaLibrary'] ) ) {
			add_submenu_page( 'upload.php', 'Add Media Capture', 'Add Media Capture', 'upload_files', 'recorder-new', array( 'VWvideoPosts', 'recorderNew' ) );
		}
	}

	static function settings_link( $links ) {
			$settings_link = '<a href="admin.php?page=recorder">' . __( 'Settings', 'video-posts-webcam-recorder' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}


	static function recorderNew() {
		$options = self::getOptions();
		$show_media_gallery = ! empty( $options['mediaLibrary'] );
		$show_video_posts = ! empty( $options['videosharevod'] ) && class_exists( 'VWvideoShare' );
		?>
		<div class="wrap vw-admin-recorder">
			<div id="icon-options-general" class="icon32"><br></div>
			<h2><?php esc_html_e( 'New Capture', 'video-posts-webcam-recorder' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Choose the type of capture to create. Each accepted item is added to the WordPress Media Library.', 'video-posts-webcam-recorder' ); ?></p>
			<style>
				.vw-admin-recorder .vw-browser-recorder-list{display:flex;flex-wrap:wrap;gap:10px;margin:18px 0}
				.vw-admin-recorder .vwr-launcher{display:block}
				.vw-admin-recorder .vwr-launch-button{align-items:center;background:#2271b1;border:1px solid #2271b1;border-radius:4px;box-shadow:0 1px 0 #135e96;color:#fff;display:inline-flex;font-size:14px;font-weight:600;gap:7px;line-height:1.4;min-height:42px;padding:8px 13px;text-decoration:none}
				.vw-admin-recorder .vwr-launch-button:hover,.vw-admin-recorder .vwr-launch-button:focus{background:#135e96;border-color:#135e96;color:#fff}
				.vw-admin-recorder .vwr-launch-button span{font-size:20px;font-weight:400;line-height:1}
				.vw-admin-recorder-links{align-items:center;border-top:1px solid #dcdcde;display:flex;flex-wrap:wrap;gap:8px;margin-top:22px;padding-top:16px}
				.vw-admin-recorder-links__label{font-weight:600;margin-right:2px}
			</style>
			<?php echo do_shortcode( '[videowhisper_recorder]' ); ?>
			<p class="description"><?php esc_html_e( 'Use Settings to select the legacy HTML5 Videochat recorder only when its legacy configuration or workflow is required.', 'video-posts-webcam-recorder' ); ?></p>
			<div class="vw-admin-recorder-links">
				<span class="vw-admin-recorder-links__label"><?php esc_html_e( 'Recorder:', 'video-posts-webcam-recorder' ); ?></span>
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'video-posts-webcam-recorder' ); ?></a>
				<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-media' ) ); ?>"><?php esc_html_e( 'List', 'video-posts-webcam-recorder' ); ?></a>
				<?php if ( $show_media_gallery || $show_video_posts ) : ?>
					<span class="vw-admin-recorder-links__label"><?php esc_html_e( 'Content integrations:', 'video-posts-webcam-recorder' ); ?></span>
					<?php if ( $show_media_gallery ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Media Gallery', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
					<?php if ( $show_video_posts ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=video' ) ); ?>"><?php esc_html_e( 'Video Posts', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	static function recorderMedia() {
		if ( ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage recorder media.', 'video-posts-webcam-recorder' ) );
		}

		$options = self::getOptions();
		$notice = '';
		if ( isset( $_POST['vw_recorder_delete_attachment'] ) ) {
			$attachment_id = absint( wp_unslash( $_POST['vw_recorder_delete_attachment'] ) );
			$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
			if ( ! wp_verify_nonce( $nonce, 'vw_recorder_delete_attachment_' . $attachment_id ) || ! current_user_can( 'delete_post', $attachment_id ) ) {
				$notice = '<div class="notice notice-error"><p>' . esc_html__( 'The Media Library item could not be removed.', 'video-posts-webcam-recorder' ) . '</p></div>';
			} elseif ( wp_delete_attachment( $attachment_id, true ) ) {
				$notice = '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Recorder media was removed from the Media Library.', 'video-posts-webcam-recorder' ) . '</p></div>';
			}
		}

		$page = isset( $_GET['paged'] ) ? max( 1, absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$query = new \WP_Query(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 20,
				'paged'          => $page,
				'meta_key'       => '_vw_recorder_integration',
				'meta_value'     => 'video-posts-webcam-recorder',
				'orderby'        => 'date',
				'order'          => 'DESC',
			)
		);
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Media Capture List', 'video-posts-webcam-recorder' ); ?></h1>
			<p><?php esc_html_e( 'Media accepted by the recorder. Each item is marked and stores browser-reported media information.', 'video-posts-webcam-recorder' ); ?></p>
			<?php echo wp_kses_post( $notice ); ?>
			<table class="widefat fixed striped">
				<thead><tr><th><?php esc_html_e( 'Media', 'video-posts-webcam-recorder' ); ?></th><th><?php esc_html_e( 'User', 'video-posts-webcam-recorder' ); ?></th><th><?php esc_html_e( 'Age', 'video-posts-webcam-recorder' ); ?></th><th><?php esc_html_e( 'Media information', 'video-posts-webcam-recorder' ); ?></th><th><?php esc_html_e( 'Attached to', 'video-posts-webcam-recorder' ); ?></th><th><?php esc_html_e( 'Actions', 'video-posts-webcam-recorder' ); ?></th></tr></thead>
				<tbody>
				<?php if ( $query->have_posts() ) : ?>
					<?php foreach ( $query->posts as $attachment ) : ?>
						<?php
						$attachment_id = (int) $attachment->ID;
						$info = get_post_meta( $attachment_id, '_vw_recorder_media_info', true );
						$info = is_array( $info ) ? $info : array();
						$captured_at = self::browser_recorder_media_timestamp( $attachment, $info );
						$parent_id = (int) $attachment->post_parent;
						$comment_id = absint( get_post_meta( $attachment_id, '_vw_recorder_comment_id', true ) );
						$preview_url = wp_get_attachment_url( $attachment_id );
						$edit_url = get_edit_post_link( $attachment_id );
						$parent_url = $parent_id ? get_edit_post_link( $parent_id ) : '';
						$owner = get_post_meta( $attachment_id, '_vw_recorder_owner', true );
						$user_id = is_array( $owner ) ? absint( $owner['user_id'] ?? 0 ) : 0;
						$user_id = $user_id ?: (int) $attachment->post_author;
						$user = $user_id ? get_userdata( $user_id ) : false;
						$user_url = $user && current_user_can( 'edit_user', $user_id ) ? get_edit_user_link( $user_id ) : '';
						?>
						<tr>
							<td><strong><?php echo esc_html( get_the_title( $attachment_id ) ); ?></strong><br><code><?php echo esc_html( get_post_mime_type( $attachment_id ) ); ?></code></td>
							<td><?php if ( $user && $user_url ) : ?><a href="<?php echo esc_url( $user_url ); ?>"><?php echo esc_html( $user->display_name ); ?></a><?php elseif ( $user ) : ?><?php echo esc_html( $user->display_name ); ?><?php else : ?>—<?php endif; ?></td>
							<td><?php echo esc_html( self::browser_recorder_media_age( $captured_at ) ); ?></td>
							<td><?php echo esc_html( self::browser_recorder_media_info_summary( $info ) ); ?></td>
							<td>
								<?php if ( $parent_url ) : ?><a href="<?php echo esc_url( $parent_url ); ?>"><?php echo esc_html( get_the_title( $parent_id ) ); ?></a><?php elseif ( $comment_id && get_comment( $comment_id ) ) : ?><a href="<?php echo esc_url( get_comment_link( $comment_id ) ); ?>"><?php esc_html_e( 'Open comment', 'video-posts-webcam-recorder' ); ?></a><?php else : ?><?php esc_html_e( 'Not attached', 'video-posts-webcam-recorder' ); ?><?php endif; ?>
							</td>
							<td>
								<?php if ( $preview_url ) : ?><a class="button" href="<?php echo esc_url( $preview_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open media', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
								<?php if ( $edit_url ) : ?><a class="button" href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Open in Media Library', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
								<form method="post" style="display:inline">
									<?php wp_nonce_field( 'vw_recorder_delete_attachment_' . $attachment_id ); ?>
									<button class="button button-link-delete" type="submit" name="vw_recorder_delete_attachment" value="<?php echo esc_attr( $attachment_id ); ?>"><?php esc_html_e( 'Remove', 'video-posts-webcam-recorder' ); ?></button>
								</form>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php else : ?>
					<tr><td colspan="6"><?php esc_html_e( 'No recorder media has been added yet.', 'video-posts-webcam-recorder' ); ?></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
			<?php
			$pagination = paginate_links(
				array(
					'base'      => add_query_arg( 'paged', '%#%' ),
					'format'    => '',
					'current'   => $page,
					'total'     => max( 1, (int) $query->max_num_pages ),
					'type'      => 'list',
				)
			);
			echo wp_kses_post( (string) $pagination );
			wp_reset_postdata();
			?>
			<div class="vw-admin-recorder-links">
				<span class="vw-admin-recorder-links__label"><?php esc_html_e( 'Recorder:', 'video-posts-webcam-recorder' ); ?></span>
				<?php if ( current_user_can( 'manage_options' ) ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-new' ) ); ?>"><?php esc_html_e( 'New Capture', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
				<?php if ( current_user_can( 'manage_options' ) ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-settings' ) ); ?>"><?php esc_html_e( 'Settings', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
				<?php if ( ! empty( $options['mediaLibrary'] ) ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Media Library', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
				<?php if ( ! empty( $options['videosharevod'] ) && class_exists( 'VWvideoShare' ) ) : ?><a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=video' ) ); ?>"><?php esc_html_e( 'Video Posts', 'video-posts-webcam-recorder' ); ?></a><?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Returns the best available capture timestamp for a recorder attachment.
	 *
	 * @param \WP_Post $attachment Attachment post.
	 * @param array    $metadata   Browser-reported metadata.
	 * @return int
	 */
	static function browser_recorder_media_timestamp( $attachment, $metadata ) {
		$created_at = isset( $metadata['createdAt'] ) ? strtotime( sanitize_text_field( (string) $metadata['createdAt'] ) ) : false;
		if ( $created_at ) {
			return (int) $created_at;
		}

		$file = get_attached_file( $attachment->ID );
		if ( $file && is_file( $file ) ) {
			$file_timestamp = filemtime( $file );
			if ( $file_timestamp ) {
				return (int) $file_timestamp;
			}
		}

		$post_date = get_post_field( 'post_date_gmt', $attachment->ID );
		return $post_date ? (int) strtotime( $post_date ) : 0;
	}

	/**
	 * Formats a capture age for the admin list.
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return string
	 */
	static function browser_recorder_media_age( $timestamp ) {
		if ( $timestamp <= 0 ) {
			return __( 'Unknown', 'video-posts-webcam-recorder' );
		}

		return sprintf(
			/* translators: %s: human-readable elapsed time. */
			__( '%s ago', 'video-posts-webcam-recorder' ),
			human_time_diff( $timestamp, time() )
		);
	}

	/**
	 * Gets the optional destination to open after a capture is completed.
	 *
	 * A shortcode can supply an explicit URL, otherwise the Integration
	 * setting is used. An empty page selection deliberately returns no URL.
	 *
	 * @param array  $options  Recorder options.
	 * @param string $override Optional shortcode URL.
	 * @return string
	 */
	static function recorder_exit_url( $options, $override = '' ) {
		$override = esc_url_raw( (string) $override );
		if ( $override ) {
			return $override;
		}

		$exit_page = absint( $options['exitPage'] ?? 0 );
		if ( ! $exit_page ) {
			return '';
		}

		return esc_url_raw( (string) get_permalink( $exit_page ) );
	}

	static function getOptions() {
		$options = get_option( 'VWvideoRecorderOptions' );
		if ( ! $options ) {
			$options = self::adminOptionsDefault();
		}
		$options = wp_parse_args( $options, self::adminOptionsDefault() );

		return $options;
	}

	static function adminOptionsDefault() {
		 $root_url  = get_bloginfo( 'url' ) . '/';
		$upload_dir = wp_upload_dir();

		return array(
				'recorderApp'        => 'browser',
				'replaceFlash'        => 1,
				'mediaLibrary'        => 1,
				'mediaCaptureAdminPages' => '',
				'mediaCapturePostIdArgs' => 'post,post_id,course_id',
				'browserVideo'        => 1,
				'browserAudio'        => 1,
				'browserScreen'       => 1,
				'browserScreenMicrophone' => 1,
				'browserPhoto'        => 1,
				'browserScreenshot'   => 1,
				'browserDirectPreview' => 1,

			'exitPage'            => 0,
			'videosharevod'       => '1',
			'whitelabel' => 0, 

			'appSetup'            => unserialize( 'a:1:{s:6:"Config";a:6:{s:8:"darkMode";s:0:"";s:16:"resolutionHeight";s:3:"480";s:7:"bitrate";s:3:"750";s:19:"maxResolutionHeight";s:4:"1080";s:10:"maxBitrate";s:4:"3500";s:15:"recorderMaxTime";s:3:"300";}}' ),
			'appSetupConfig'      => '
; This configures HTML5 Videochat application and other apps that use same API.

[Config]						; Application settings
darkMode = false 			 	; true/false : start app in dark mode
resolutionHeight = 480			; streaming resolution
bitrate = 750					; streaming bitrate in kbps
maxResolutionHeight = 1080 		; maximum selectable resolution height
maxBitrate = 3500				; maximum selectable streaming bitrate in kbps, subject to hosting
recorderMaxTime = 300			; recording time in seconds
recorderMode = video			; video/audio mode
recorderModeDisable	= false		; disable user from toggling video/audio mode
timeInterval = 300000			; check web connection to server (rare for recorder)
',

			'appCSS'              => '
.ui.button
{
width: auto !important;
height: inherit !important;
}

.ui .item
{
 margin-top: 0px !important;
}

.ui.modal>.content
{
margin: 0px !important;
}
.ui.header .content
{
background-color: inherit !important;
}

.site-inner
{
max-width: 100%;
}

.panel
{
padding: 0px !important;
margin: 0px !important;
}						
			',

			'uploadsPath'         => $upload_dir['basedir'] . '/vw_vpwr',

			'embedMode'           => 1,
			'autoplay'            => true,
				'rtmp_server'         => '',
			'recordContainer'     => 'flv',
			'selectPlayer'        => 'vwplayer',
			'embedWidth'          => '640px',
			'embedHeight'         => '480px',

			'canRecord'           => 'members',
			'recordList'          => 'Super Admin, Administrator, Editor, Author, Contributor, Subscriber',

			'videoCodec'          => 'H264',
			'codecProfile'        => 'baseline',
			'codecLevel'          => '3.1',

			'soundCodec'          => 'Nellymoser',
			'soundQuality'        => '9',
			'micRate'             => '22',

			'camWidth'            => 640,
			'camHeight'           => 480,
			'camFPS'              => 30,

			'camBandwidth'        => 100000,
			'camMaxBandwidth'     => 250000,

			'showCamSettings'     => 1,
			'advancedCamSettings' => 1,
			'disablePreview'      => 0,
			'layoutCode'          => '',
			'fillWindow'          => 0,
			'recordLimit'         => 600,
			'directory'           => '/home/-youraccount-/public_html/streams/',
			'videos_url'          => 'http://-yoursite.com-/streams/',
			'ffmpegPath'          => '/usr/local/bin/ffmpeg',
			'ffmpegConvert'       => ' -vcodec copy -acodec libfaac -ac 2 -ar 22050 -ab 96k',
			'parameters'          => '&bufferLive=900&bufferFull=900&bufferLivePlayback=0.2&bufferFullPlayback=10',
			'parametersSync'      => '&bufferLive=900&bufferFull=900&bufferLivePlayback=0.2&bufferFullPlayback=10&showButtons=0&showMediaButtons=0&disablePreview=1&disableSave=1&disableExit=1&disableStop=1&disableMirror=0&disableRefresh=1&disableDiscard=1&notifyJS=1&recordingMode=record&recordingModeResume=append&withStamp=0',
			'finishedMessage'     => '',
			'playSyncButton'      => 'PLAY',
			'syncInstructions'    => '1) Enable Flash plugin if not already active.<br>2) Then, approve webcam and microphone access from plugin container and browser: when webcam is available for recording a PLAY button will show below.<br>3) Make sure you show in webcam preview as expected. If necessary, select a different camera, change your position or lighting.<br>4) When you are ready click on PLAY button!',
			'videowhisper'        => 0,
		);

	}

	static function getAdminOptions() {

		$adminOptions = self::adminOptionsDefault();

		$options = get_option( 'VWvideoRecorderOptions' );
		if ( ! empty( $options ) ) {
			foreach ( $options as $key => $option ) {
				$adminOptions[ $key ] = $option;
			}
		}
		update_option( 'VWvideoRecorderOptions', $adminOptions );
		return $adminOptions;
	}

	static function adminOptions() {
			$mod   = isset( $_GET['mod'] ) ? sanitize_text_field( wp_unslash( $_GET['mod'] ) ) : '';
			$model = isset( $_GET['model'] ) ? sanitize_text_field( wp_unslash( $_GET['model'] ) ) : '';
		if ( $mod == '' ) {
			$mod = 'settings';
		}

		if ( $mod == 'settings' ) {
			$options = self::getAdminOptions();
			$settings_updated = false;

			$optionsDefault = self::adminOptionsDefault();

			if ( ! empty( $_POST ) ) {
				$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
				if ( ! wp_verify_nonce( $nonce, 'vwsec' ) ) {
					wp_die( esc_html__( 'Invalid nonce.', 'video-posts-webcam-recorder' ) );
				}

				foreach ( $options as $key => $value ) {
					if ( isset( $_POST[ $key ] ) ) {
						if ( 'recorderApp' === $key ) {
							$recorder_app = sanitize_key( wp_unslash( $_POST[ $key ] ) );
							if ( in_array( $recorder_app, array( 'browser', 'html5videochat' ), true ) ) {
								$options[ $key ] = $recorder_app;
							}
							continue;
						}
						if ( 'exitPage' === $key ) {
							$options[ $key ] = absint( wp_unslash( $_POST[ $key ] ) );
							continue;
						}
						$options[ $key ] = sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) );
					}
				}

				if ( isset( $_POST['appSetupConfig'] ) ) {
					$options['appSetup'] = parse_ini_string( sanitize_textarea_field( wp_unslash( $_POST['appSetupConfig'] ) ), true );
				}

				update_option( 'VWvideoRecorderOptions', $options );
				$settings_updated = true;
			}

			$active_tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'app';
			if ( ! in_array( $active_tab, array( 'app', 'integration', 'legacy', 'connect' ), true ) ) $active_tab = 'app';
			if ( 'legacy' === $active_tab && 'html5videochat' !== $options['recorderApp'] ) $active_tab = 'app';

			?>
<div class="wrap">
<div id="icon-options-general" class="icon32"><br></div>
<h2>VideoWhisper Recorder Settings</h2>
			<?php if ( $settings_updated ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Recorder settings saved.', 'video-posts-webcam-recorder' ); ?></p></div>
			<?php endif; ?>
</div>

<h2 class="nav-tab-wrapper">
	<a href="options-general.php?page=recorder&mod=settings&tab=app" class="nav-tab <?php echo $active_tab == 'app' ? 'nav-tab-active' : ''; ?>">Recorder App</a>
	<a href="options-general.php?page=recorder&mod=settings&tab=integration" class="nav-tab <?php echo $active_tab == 'integration' ? 'nav-tab-active' : ''; ?>">Integrations</a>
	<?php if ( 'html5videochat' === $options['recorderApp'] ) : ?><a href="options-general.php?page=recorder&mod=settings&tab=legacy" class="nav-tab <?php echo $active_tab == 'legacy' ? 'nav-tab-active' : ''; ?>">Legacy HTML5 Videochat</a><?php endif; ?>
	<a href="<?php echo esc_url( admin_url( 'options-general.php?page=recorder&mod=settings&tab=connect' ) ); ?>" class="nav-tab <?php echo 'connect' === $active_tab ? 'nav-tab-active' : ''; ?>"><?php esc_html_e( 'Connect', 'video-posts-webcam-recorder' ); ?></a>
</h2>
<?php
if ( 'connect' === $active_tab ) {
	\VideoWhisper_Connect_Entry_V1::render(
		'video-posts-webcam-recorder',
		__( 'Connect for support with your website and product filled in, access to your previous conversations, and eligible bonus Pro trials.', 'video-posts-webcam-recorder' ),
		__( 'Install and activate the optional VideoWhisper CRM Connection companion to connect this website.', 'video-posts-webcam-recorder' ),
		__( 'Get the CRM Connection companion', 'video-posts-webcam-recorder' )
	);
	
	return;
}
?>




<form method="post" action="">
			<?php wp_nonce_field( 'vwsec' ); ?>

			<?php

			switch ( $active_tab ) {
				case 'app':
					?>
<h2>Recorder application</h2>
<select name="recorderApp" id="recorderApp">
  <option value="browser" <?php selected( $options['recorderApp'], 'browser' ); ?>>Webcam, Microphone &amp; Screen Recorder (default)</option>
  <option value="html5videochat" <?php selected( $options['recorderApp'], 'html5videochat' ); ?>>HTML5 Videochat recorder (legacy)</option>
</select>
<p>The bundled recorder is self-hosted, records webcam video, microphone audio, screen recordings, screenshots and photos, then creates a WordPress attachment with structured browser media information. Select the legacy app only for its existing Videochat configuration and integration workflow, then save to reveal its legacy-only options.</p>
<p>Use <code>[videowhisper_recorder]</code> for the selected app. <code>[videowhisper_html5recorder]</code> remains an explicit legacy shortcode for backwards compatibility.</p>
<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save recorder application', 'video-posts-webcam-recorder' ); ?></button></p>
					<?php
					break;
				case 'integration':
					?>
<h2>Recorder integrations</h2>
<?php if ( 'browser' === $options['recorderApp'] ) : ?>
<p>The browser recorder uses the same Media Library and Video Share VOD choices below. It saves structured browser media information in <code>_vw_recorder_media_info</code> when Media Library is enabled. Legacy resolution, bitrate and streaming controls do not apply to the browser recorder.</p>
<h3>Recorder item types</h3>
<p>Only enabled types are shown by the default <code>[videowhisper_recorder]</code> shortcode and the New Capture screen. Use <code>mode="audio"</code>, <code>mode="screen"</code>, <code>mode="photo"</code> or <code>mode="screenshot"</code> to request one enabled type, or <code>modes="video,audio"</code> for a subset.</p>
<input type="hidden" name="browserVideo" value="0" /><label><input type="checkbox" name="browserVideo" value="1" <?php checked( ! empty( $options['browserVideo'] ) ); ?> /> Add Video</label><br>
<input type="hidden" name="browserAudio" value="0" /><label><input type="checkbox" name="browserAudio" value="1" <?php checked( ! empty( $options['browserAudio'] ) ); ?> /> Add Audio (Microphone)</label><br>
<input type="hidden" name="browserScreen" value="0" /><label><input type="checkbox" name="browserScreen" value="1" <?php checked( ! empty( $options['browserScreen'] ) ); ?> /> Add Screen Capture</label><br>
<input type="hidden" name="browserScreenMicrophone" value="0" /><label><input type="checkbox" name="browserScreenMicrophone" value="1" <?php checked( ! empty( $options['browserScreenMicrophone'] ) ); ?> /> Include microphone with Screen Capture (where supported)</label><br>
<input type="hidden" name="browserPhoto" value="0" /><label><input type="checkbox" name="browserPhoto" value="1" <?php checked( ! empty( $options['browserPhoto'] ) ); ?> /> Add Photo</label><br>
<input type="hidden" name="browserScreenshot" value="0" /><label><input type="checkbox" name="browserScreenshot" value="1" <?php checked( ! empty( $options['browserScreenshot'] ) ); ?> /> Add Screenshot</label><br>
<input type="hidden" name="browserDirectPreview" value="0" /><label><input type="checkbox" name="browserDirectPreview" value="1" <?php checked( ! empty( $options['browserDirectPreview'] ) ); ?> /> Open directly to selected type preview (skip introductory Continue screen)</label>
<p>Camera video and screen recordings can be imported into Video Share VOD when enabled. Audio, photos and screenshots are available as WordPress Media Library items only.</p>
<?php endif; ?>
<h3>After capture</h3>
<h4>Recorder Exit Page</h4>
<select name="exitPage" id="exitPage">
	<option value="" <?php selected( absint( $options['exitPage'] ?? 0 ), 0 ); ?>><?php esc_html_e( 'Do not redirect', 'video-posts-webcam-recorder' ); ?></option>
	<?php
	$sPages = get_posts(
		array(
			'sort_order'   => 'asc',
			'sort_column'  => 'post_title',
			'hierarchical' => 1,
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'numberposts'  => 50,
		)
	);
	foreach ( $sPages as $sPage ) {
		echo '<option value="' . esc_attr( $sPage->ID ) . '" ' . selected( absint( $options['exitPage'] ?? 0 ), (int) $sPage->ID, false ) . '>' . esc_html( $sPage->post_title ) . '</option>' . "\r\n";
	}
	?>
</select>
<br><?php esc_html_e( 'After a capture is accepted, redirect to this page. Select “Do not redirect” to keep the completion result in the recorder.', 'video-posts-webcam-recorder' ); ?>

<h3>Editor integration</h3>
<h4>Additional admin editor pages</h4>
<input type="text" class="regular-text" name="mediaCaptureAdminPages" id="mediaCaptureAdminPages" value="<?php echo esc_attr( $options['mediaCaptureAdminPages'] ?? '' ); ?>" />
<br><?php esc_html_e( 'Optional comma-separated WordPress admin page slugs that use the standard Media Library dialog. For example, enter create-course only when the dedicated VideoWhisper Video for Tutor LMS addon is not active. That addon owns Tutor Course Builder media capture automatically. Standard post and custom-post-type editors are always supported.', 'video-posts-webcam-recorder' ); ?>

<h4>Content ID URL parameters</h4>
<input type="text" class="regular-text" name="mediaCapturePostIdArgs" id="mediaCapturePostIdArgs" value="<?php echo esc_attr( $options['mediaCapturePostIdArgs'] ?? 'post,post_id,course_id' ); ?>" />
<br><?php esc_html_e( 'Optional comma-separated query parameters that identify the edited content, for example: post,post_id,course_id. When a valid editable post ID is present, captures are attached to it.', 'video-posts-webcam-recorder' ); ?>

<h4>Media Library</h4>
<select name="mediaLibrary" id="mediaLibrary">
  <option value="0" <?php echo $options['mediaLibrary'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['mediaLibrary'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>Add recorded files to Media Library.

<h4>Video Share VOD <a target="_plugin" href="https://videosharevod.com/">Plugin</a></h4>
					<?php
					if ( is_plugin_active( 'video-share-vod/video-share-vod.php' ) ) {
						echo 'Detected:  <a href="admin.php?page=video-share">Configure</a> | <a href="https://videosharevod.com/features/quick-start-tutorial/">Tutorial</a>';
					} else {
						echo 'Not detected. Please install and activate <a target="_videosharevod" href="https://wordpress.org/plugins/video-share-vod/">VideoShareVOD Plugin</a> from <a href="plugin-install.php?s=videowhisper&tab=search&type=term">Plugins > Add New</a>!';
					}
					?>
<BR><select name="videosharevod" id="videosharevod">
  <option value="0" <?php echo $options['videosharevod'] ? '' : 'selected'; ?>>No</option>
  <option value="1" <?php echo $options['videosharevod'] ? 'selected' : ''; ?>>Yes</option>
</select>
<br>This feature requires FFmpeg with involved codecs.
<br>Recorder videos are automatically imported into VideoShareVOD when the plugin is active. This applies to the browser recorder and the legacy app.
<br>To also add source recorded files to Media Library, make sure Video Share VOD > Import > Delete Original on Import is disabled.


<h4>MicroPayments <a target="_plugin" href="https://ppvscript.com/micropayments/">Plugin</a></h4>
					<?php
					if ( is_plugin_active( 'paid-membership/paid-membership.php' ) ) {
						echo 'Detected:  <a href="admin.php?page=paid-membership">Configure</a>';
					} else {
						echo 'Not detected. Please install and activate <a target="_videosharevod" href="https://wordpress.org/plugins/paid-membership/">MicroPayments Plugin</a> from <a href="plugin-install.php?s=videowhisper&tab=search&type=term">Plugins > Add New</a>!';
					};
?><br>Recording new video is available from My Assets page.
<?php					
					break;

				case 'legacy':
					?>
<h2>HTML5 Recorder Settings</h2>
Display HTML5 Recorder with shortcode [videowhisper_html5recorder exiturl=""]. This web app implementation is based on <a href="https://demo.videowhisper.com/cam-recorder-html5-video-audio/">HTML5 Videochat / Cam Recoder </a>. The optional <code>exiturl</code> shortcode attribute overrides the Integration exit page for that instance.
<br>Standalone Usage: use <a href="admin.php?page=recorder-new">New Capture</a> from the backend or create a frontend page containing [videowhisper_html5recorder] and recordings will end up in <a href="upload.php">Media library</a>, available to insert in posts.
<br>Recommended Usage: Install <a href="https://videosharevod.com">Video Share VOD - Turnkey Site</a> and/or <a href="https://ppvscript.com/micropayments/">MicroPayments - Paid Content Site</a> plugins that provide advanced turnkey site features and frontend content management. 

<h4>App Configuration</h4>
<textarea name="appSetupConfig" id="appSetupConfig" cols="120" rows="12"><?php echo esc_textarea( $options['appSetupConfig'] ) ; ?></textarea>
<BR>Application setup parameters are delivered to app when connecting to server. Config section refers to application parameters. Room section refers to default room options (configurable from app at runtime). User section refers to default room options configurable from app at runtime and setup on access.

Default:<br><textarea readonly cols="120" rows="6"><?php echo esc_textarea( $optionsDefault['appSetupConfig'] ) ; ?></textarea>

<BR>Parsed configuration (should be an array or arrays):<BR>
					<?php

						echo '<pre>' . esc_html( wp_json_encode( $options['appSetup'], JSON_PRETTY_PRINT ) ) . '</pre>';
					?>
<BR>Serialized:<BR>
					<?php

					echo esc_html( serialize( $options['appSetup'] ) );
					?>

<h4>App CSS</h4>
<textarea name="appCSS" id="appCSS" cols="100" rows="6"><?php echo esc_textarea( $options['appCSS'] ) ; ?></textarea>
<br>
CSS code to adjust or fix application styling if altered by site theme. Multiple interface elements are implemented by <a href="https://fomantic-ui.com">Fomantic UI</a> (a fork of <a href="https://semantic-ui.com">Semantic UI</a>). Editing interface and layout usually involves advanced CSS skills. For reference also see <a href="https://paidvideochat.com/html5-videochat/css/">Layout CSS</a>. Default:<br><textarea readonly cols="100" rows="3"><?php echo esc_textarea( $optionsDefault['appCSS'] ) ; ?></textarea>

<h4><?php esc_html_e( 'Uploads Path', 'video-posts-webcam-recorder' ); ?></h4>
<input name="uploadsPath" type="text" id="uploadsPath" size="100" maxlength="256" value="<?php echo esc_attr( $options['uploadsPath'] ); ?>"/>
<br>Where recordings are originally uploaded. Default: <?php echo esc_html(trim($optionsDefault['uploadsPath']))?>
<?php
if ( ! file_exists( $options['uploadsPath'] ) ) echo '<BR>WARNING! Path does not exist: ' . esc_html( $options['uploadsPath'] );
?>

<h4>Who can record videos</h4>
<select name="canRecord" id="canRecord">
  <option value="all" <?php echo $options['canRecord'] == 'all' ? 'selected' : ''; ?>>Anybody (including visitors)</option>
  <option value="members" <?php echo $options['canRecord'] == 'members' ? 'selected' : ''; ?>>All Members</option>
  <option value="list" <?php echo $options['canRecord'] == 'list' ? 'selected' : ''; ?>>Members in List</option>
</select>
<BR>When using VideoShareVOD, these must match video share settings (because user also needs to be able to share videos to get recording published). To enable recording for site visitors, video sharing should be enabled for "Guest" in VideoShareVOD settings.

<h4>Members allowed to record video (comma separated usernames-logins, roles, IDs)</h4>
<textarea name="recordList" cols="100" rows="3" id="recordList"><?php echo esc_textarea( $options['recordList'] ) ; ?>
</textarea>
<BR>Add "Guest" or "All" to enable site visitors to access video recorder.
<br>Ability to add videos needs to be enabled for the specific users from VideoShareVOD, otherwise videos can only be added to Media Library (if integration is enabled).


<h4>Whitelabel Mode: Remove Author Attribution Notices (Explicit Permission Required)</h4>
<select name="whitelabel" id="whitelabel">
	<option value="0" <?php echo ! $options['whitelabel'] ? 'selected' : ''; ?>>Disabled</option>
	<option value="1" <?php echo $options['whitelabel'] == '1' ? 'selected' : ''; ?>>Enabled</option>
</select>
<br>Embedded HTML5 Videochat application is branded with subtle attribution references to authors, similar to most software solutions in the world. Removing the default author attributions can be permitted by authors with a <a href="https://consult.videowhisper.com/">special agreement</a>.
<br>Warning: Application will not start if whitelabel mode is enabled and explicit agreement from authors is not available, to remove attribution notices.
				
					<?php
					break;
			}
			?>

			<?php if ( 'app' !== $active_tab ) : ?>
				<?php submit_button(); ?>
			<?php endif; ?>


</form>
			<div class="wrap">
				<p class="submit">
					<span><?php esc_html_e( 'Quick links:', 'video-posts-webcam-recorder' ); ?></span>
					<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-new' ) ); ?>"><?php esc_html_e( 'New Capture', 'video-posts-webcam-recorder' ); ?></a>
					<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'admin.php?page=recorder-media' ) ); ?>"><?php esc_html_e( 'List', 'video-posts-webcam-recorder' ); ?></a>
					<?php if ( 'integration' === $active_tab && ! empty( $options['mediaLibrary'] ) ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'upload.php' ) ); ?>"><?php esc_html_e( 'Media Library', 'video-posts-webcam-recorder' ); ?></a>
					<?php endif; ?>
					<?php if ( 'integration' === $active_tab && ! empty( $options['videosharevod'] ) && class_exists( 'VWvideoShare' ) ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( admin_url( 'edit.php?post_type=video' ) ); ?>"><?php esc_html_e( 'Video Posts', 'video-posts-webcam-recorder' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
			<?php
		}

	}


}
