<?php
/*
Plugin Name: Webcam Microphone Screen Recorder - Media Capture
Plugin URI: https://consult.videowhisper.com
Description: <strong>Webcam Microphone Screen Recorder - Media Capture</strong> allows WordPress authors to record and insert video/audio recordings or webcam/screen shots in their posts. Integrates with Media Gallery and frontend plugins like VideoShareVOD, MicroPayments for advanced video management, access control including paid access and membership.
Version: 3.8.2
Requires PHP: 8.2
Requires at least: 6.9
Author: VideoWhisper.com
Author URI: https://videowhisper.com/
Contributors: videowhisper
Text Domain: video-posts-webcam-recorder
Domain Path: /languages/
License: GPLv2
License URI: https://www.gnu.org/licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// The optional CRM companion provides the connection. The native entry is local.
require_once __DIR__ . '/inc/class-videowhisper-connect-entry.php';
\VideoWhisper_Connect_Entry_V1::register(
	'video-posts-webcam-recorder',
	'options-general.php?page=recorder&mod=settings&tab=connect',
	__FILE__,
	static function () {
		return array(
			'notice'  => __( 'Video Posts Recorder: Connect for easier support and check for an eligible Pro trial.', 'video-posts-webcam-recorder' ),
			'connect' => __( 'Open Connect', 'video-posts-webcam-recorder' ),
			'day'     => __( 'Remind me tomorrow', 'video-posts-webcam-recorder' ),
			'week'    => __( 'Remind me in a week', 'video-posts-webcam-recorder' ),
			'forever' => __( 'Dismiss permanently', 'video-posts-webcam-recorder' ),
		);
	}
);


require_once plugin_dir_path( __FILE__ ) . '/inc/class-private-origin-v1.php';
require_once __DIR__ . '/inc/class-suite-admin-navigation-v1.php';
require_once __DIR__ . '/inc/class-media-approval-v1.php';
require_once __DIR__ . '/inc/class-media-jobs-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-v1.php';
require_once __DIR__ . '/inc/class-media-privacy-admin.php';
require_once __DIR__ . '/inc/class-media-workflow-admin.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/options.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/h5videochat.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/browser-recorder.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-recorder-assets.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/media-capture-admin.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-media.php';
require_once plugin_dir_path( __FILE__ ) . '/inc/class-creator-onboarding.php';

use VideoWhisper\Recorder;


if ( ! class_exists( 'VWvideoPosts' ) ) {
	class VWvideoPosts {


		use VideoWhisper\Recorder\Options;
		use VideoWhisper\Recorder\H5Videochat;
		use VideoWhisper\Recorder\BrowserRecorder;
		use VideoWhisper\Recorder\MediaCaptureAdmin;

		public function __construct() {         }


		function VWvideoPosts() {
			// constructor
			self::__construct();
		}


		static function shortcode_recorder( $atts ) {
			$options = self::getOptions();

			if ( class_exists( 'VWvideoShare' ) ) {
				$optionsVSV = get_option( 'VWvideoShareOptions' );
				if ( ! VWvideoShare::hasPriviledge( $optionsVSV['shareList'] ) ) {
					return __( 'You do not have permissions to share videos!', 'video-posts-webcam-recorder' );
				}
			}

			if ( 'html5videochat' !== ( $options['recorderApp'] ?? 'browser' ) ) {
				return self::browser_recorder_shortcode( $atts );
			}

			if ( $options['replaceFlash'] ) {
				return do_shortcode( '[videowhisper_html5recorder]' );
			}

			$atts = shortcode_atts(
				array(
					'height'       => '550px',
					'width'        => '100%',
					'youtube_sync' => '',
					'vimeo_sync'   => '',
					'default_name' => '',
					'category'     => '',
				),
				$atts,
				'videowhisper_recorder'
			);

			$base   = plugin_dir_url( __FILE__ ) . 'posts/videowhisper/';
			$swfurl = $base . 'videorecorder.swf';

			$swfurl .= '?ssl=1&room=' . $atts['default_name']; // default recording name passed as room (applies to visitors)

			$height = $atts['height'];

			if ( $category = sanitize_file_name( $atts['category'] ) ) {
				setcookie( 'vw_recording_category', $category, time() + 86400, '/' );

				$categoryID = get_cat_ID( $category );
				if ( ! $categoryID ) {
					require_once ABSPATH . 'wp-admin/includes/taxonomy.php';
					$categoryID = wp_create_category( $category );
				}

				/*
				$sessionPath = $options['uploadsPath'] . $atts['default_name'];
				$sessionInfo = array('category' => $category);
				VWvideoPosts::varSave($sessionPath, $sessionInfo);
				*/
			}

			$videowhisper = $options['videowhisper'];
			$state        = 'block';
			if ( ! $videowhisper ) {
				$state = 'none';
			}

			$poweredby = '<div style=\'display: ' . esc_attr( $state ) . ';\'><i><small>Powered by <a href=\'http://www.videowhisper.com\'  target=\'_blank\'>VideoWhisper</a>,<a href=\'http://www.videowhisper.com/?p=WordPress+Video+Recorder+Posts+Comments\'  target=\'_blank\'>Video Recorder</a>.</small></i></div>';

			$htmlCode = $poweredby;

			return $htmlCode;
		}


		static function ajax_query_attachments_args( $args ) {
			if ( ! check_ajax_referer( 'query-attachments', 'nonce', false ) ) {
				return $args;
			}

			$videos = isset( $_POST['query']['videos'] ) ? sanitize_text_field( wp_unslash( $_POST['query']['videos'] ) ) : '';
			if ( '' !== $videos ) {
				$args['post_mime_type'] = array( 'video/webm', 'video/mp4', 'video/x-m4v', 'video/mpeg', 'video/quicktime' );
			}

			return $args;
		}


		function plugins_loaded() {
			add_action( 'rest_api_init', array( 'VWvideoPosts', 'register_browser_recorder_routes' ) );
			add_action( 'init', array( 'VWvideoPosts', 'browser_recorder_guest_cookie_init' ), 1 );
			add_filter( 'ajax_query_attachments_args', array( 'VWvideoPosts', 'ajax_query_attachments_args' ), 99 );
			add_action( 'admin_enqueue_scripts', array( 'VWvideoPosts', 'media_capture_admin_enqueue' ) );
			add_action( 'media_buttons', array( 'VWvideoPosts', 'media_capture_editor_button' ), 20 );

			add_shortcode( 'videowhisper_html5recorder', array( 'VWvideoPosts', 'videowhisper_html5recorder' ) );

			// web app ajax calls
			add_action( 'wp_ajax_vw_rec_app', array( 'VWvideoPosts', 'vw_rec_app' ) );
			add_action( 'wp_ajax_nopriv_vw_rec_app', array( 'VWvideoPosts', 'vw_rec_app' ) );

			$plugin = plugin_basename( __FILE__ );
			add_filter( "plugin_action_links_$plugin", array( 'VWvideoPosts', 'settings_link' ) );

			add_shortcode( 'videowhisper_recorder', array( 'VWvideoPosts', 'shortcode_recorder' ) );
			
			add_action( 'wp_ajax_vpwr_recorder', array( 'VWvideoPosts', 'vpwr_recorder' ) );
			add_action( 'wp_ajax_nopriv_vpwr_recorder', array( 'VWvideoPosts', 'vpwr_recorder' ) );

		}

		function vpwr_recorder() {
			if ( ! check_ajax_referer( 'vpwr_recorder', '_wpnonce', false ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid request.', 'video-posts-webcam-recorder' ) ), 403 );
			}

			$youtube_sync = isset( $_GET['youtube_sync'] ) ? sanitize_text_field( wp_unslash( $_GET['youtube_sync'] ) ) : '';
			$vimeo_sync   = isset( $_GET['vimeo_sync'] ) ? sanitize_text_field( wp_unslash( $_GET['vimeo_sync'] ) ) : '';

			$name     = isset( $_GET['name'] ) ? sanitize_text_field( wp_unslash( $_GET['name'] ) ) : '';
			$category = isset( $_GET['category'] ) ? sanitize_file_name( wp_unslash( $_GET['category'] ) ) : '';

			ob_clean();
			echo do_shortcode( '[videowhisper_recorder youtube_sync="' . esc_attr( $youtube_sync ) . '" vimeo_sync="' . esc_attr( $vimeo_sync ) . '" default_name="' . esc_attr( $name ) . '" category="' . esc_attr( $category ) . '"]' );
			die;
		}



	}


}
// instantiate
if ( class_exists( 'VWvideoPosts' ) ) {
	$vw_video_posts = new VWvideoPosts();
}

// Actions and Filters
if ( isset( $vw_video_posts ) ) {
	VideoWhisper\Recorder\Creator_Media::boot();
	VideoWhisper\Recorder\Creator_Onboarding::register();
	add_action( 'plugins_loaded', array( $vw_video_posts, 'plugins_loaded' ) );
	add_action( 'admin_menu', array( $vw_video_posts, 'admin_menu' ) );
	add_action( 'admin_bar_menu', array( $vw_video_posts, 'admin_bar_menu' ), 90 );

}
