<?php
/** Authenticated creator intake, destination review and durable one-source handoff. */
namespace VideoWhisper\Recorder;
use VideoWhisper\Media\Private_Origin_V1 as Private_Origin;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class Creator_Media {
	const SOURCE = '_vw_creator_media_source';
	private static $booted = false;
	public static function boot() { self::register(); }
	const MAX_BYTES = 104857600;

	public static function register() {
		if ( self::$booted ) { return; } self::$booted = true;
        add_action( 'init', array( __CLASS__, 'approval' ), 99 );
		add_filter( 'the_content', array( __CLASS__, 'protect_wordpress_description' ), -1 );
        \VideoWhisper\Media\Jobs_V1::register( 'intake', array( __CLASS__, 'work' ) );
		add_shortcode( 'videowhisper_creator_media', array( __CLASS__, 'render' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

    public static function mode() { $o = \VWvideoPosts::getOptions(); return \VideoWhisper\Media\Approval_V1::mode( get_current_user_id(), 'direct' === ( $o['creatorPublishMode'] ?? '' ) ? 'direct' : 'review' ); }
    public static function approval() { \VideoWhisper\Media\Approval_V1::register( 'wordpress-media', 'post', static function( $post ) { return self::wordpress_allowed(); }, static function( $post ) { return 'accepted' === ( get_post_meta( $post->ID, '_vwcm_wordpress_v1', true )['state'] ?? '' ); }, static function( $post ) { return metadata_exists( 'post', $post->ID, '_vwcm_wordpress_v1' ); }, array( __CLASS__, 'mode' ) ); }

	public static function routes() {
		foreach ( array( 'creator-upload' => 'upload', 'creator-readiness' => 'readiness', 'creator-prepare' => 'prepare', 'creator-finalize' => 'finalize', 'creator-job' => 'job_status', 'creator-job-retry' => 'job_retry' ) as $route => $method ) {
			register_rest_route( 'videowhisper-recorder/v1', '/' . $route, array( 'methods' => 'POST', 'callback' => array( __CLASS__, $method ), 'permission_callback' => array( __CLASS__, 'permission' ) ) );
		}
	}

	public static function allowed() {
		$o = \VWvideoPosts::getOptions();
		return get_current_user_id() && current_user_can( 'upload_files' ) && ! empty( $o['mediaLibrary'] ) && \VWvideoPosts::browser_recorder_access_allowed();
	}

	public static function permission( $request ) {
		$nonce = $request instanceof \WP_REST_Request ? $request->get_header( 'X-WP-Nonce' ) : '';
		return $request instanceof \WP_REST_Request && 'POST' === $request->get_method() && self::allowed() && is_string( $nonce ) && wp_verify_nonce( $nonce, 'wp_rest' ) ? true : self::error( 'permission', 403 );
	}

	private static function error( $code = 'review', $status = 400 ) {
		return new \WP_Error( 'vw_creator_' . $code, __( 'This media needs review. Check your Media Library or saved item before sending another copy.', 'video-posts-webcam-recorder' ), array( 'status' => $status ) );
	}

	private static function id( $value ) {
		return ( is_int( $value ) || is_string( $value ) ) && preg_match( '/\A[1-9][0-9]*\z/', (string) $value ) && (string) (int) $value === (string) $value ? (int) $value : 0;
	}

	private static function canonical( $path ) {
		if ( ! is_string( $path ) || strlen( $path ) > 4096 || str_contains( $path, chr( 0 ) ) ) { return false; }
		$real = realpath( $path ); return $real && is_file( $real ) ? wp_normalize_path( $real ) : false;
	}

	private static function upload_root() {
		$up = wp_get_upload_dir(); $path = $up['basedir'] ?? '';
		$root = is_string( $path ) && ! str_contains( $path, chr( 0 ) ) ? realpath( $path ) : false;
		$url = isset( $up['baseurl'] ) && is_string( $up['baseurl'] ) ? wp_parse_url( $up['baseurl'] ) : false;
		return $root && is_array( $url ) && in_array( $url['scheme'] ?? '', array( 'http', 'https' ), true ) && ! isset( $url['user'] ) && ! isset( $url['pass'] ) && ! isset( $url['query'] ) && ! isset( $url['fragment'] ) && empty( $up['error'] ) ? array( 'root' => untrailingslashit( wp_normalize_path( $root ) ), 'url' => $up['baseurl'] ) : false;
	}

	/** Fixed media families beneath the site's actual allowed extension/major-type policy. */
	public static function inspect( $path, $filename ) {
		if ( ! is_file( $path ) || ! is_readable( $path ) || filesize( $path ) < 1 || filesize( $path ) > min( self::MAX_BYTES, wp_max_upload_size() ) || ! is_string( $filename ) ) { return false; }
		$ext = strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) );
		$extensions = array( 'webm', 'mp4', 'm4a', 'ogg', 'ogv', 'opus', 'mp3', 'wav', 'flac', 'jpg', 'jpeg', 'png', 'webp', 'avif' );
		if ( ! in_array( $ext, $extensions, true ) ) { return false; }
		$allowed = get_allowed_mime_types(); $native = wp_check_filetype( $filename, $allowed );
		if ( empty( $native['type'] ) ) { return false; }
		if ( is_multisite() ) {
			$types = get_site_option( 'upload_filetypes', '' );
			if ( ! is_string( $types ) || ! in_array( $ext, preg_split( '/\s+/', strtolower( trim( $types ) ) ), true ) ) { return false; }
		}
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$mime = wp_get_image_mime( $path ); $kind = ''; $data = false;
		if ( $mime && in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp', 'image/avif' ), true ) ) {
			$size = wp_getimagesize( $path );
			if ( ! $size || min( $size[0], $size[1] ) < 1 || max( $size[0], $size[1] ) > 8192 || $size[0] * $size[1] > 20000000 ) { return false; }
			$kind = 'image'; $data = array( 'width' => $size[0], 'height' => $size[1] );
		} elseif ( in_array( $ext, array( 'webm', 'mp4', 'm4a', 'ogg', 'ogv', 'opus', 'mp3', 'wav', 'flac' ), true ) ) {
			$video = wp_read_video_metadata( $path );
			if ( is_array( $video ) && ! empty( $video['width'] ) && ! empty( $video['height'] ) && min( (int) $video['width'], (int) $video['height'] ) > 0 && max( (int) $video['width'], (int) $video['height'] ) <= 16384 && str_starts_with( (string) ( $video['mime_type'] ?? '' ), 'video/' ) ) { $kind = 'video'; $data = $video; }
			else {
				$audio = wp_read_audio_metadata( $path );
				if ( is_array( $audio ) && ! empty( $audio['dataformat'] ) && ( ! empty( $audio['channels'] ) || ! empty( $audio['sample_rate'] ) ) && in_array( $audio['mime_type'] ?? '', array( 'audio/mpeg', 'audio/mp4', 'audio/x-m4a', 'audio/ogg', 'audio/webm', 'video/webm', 'audio/wav', 'audio/x-wav', 'audio/flac', 'audio/x-flac' ), true ) ) { $kind = 'audio'; $data = $audio; }
			}
			$mime = is_array( $data ) ? $data['mime_type'] ?? '' : '';
			if ( 'audio' === $kind && 'video/webm' === $mime ) { $mime = 'audio/webm'; }
		}
		if ( ! $kind || ! $data ) { return false; }
		$major = 'image' === $kind ? 'image/' : $kind . '/';
		if ( ! array_filter( $allowed, static function( $value ) use ( $major ) { return is_string( $value ) && str_starts_with( $value, $major ); } ) ) { return false; }
		// Core's extension policy remains decisive. The aliases handle real audio
		// WebM/MP4, whose native extension maps may otherwise name the video family.
		$upload_mime = $mime;
		$checked = wp_check_filetype_and_ext( $path, $filename, array( $ext => $upload_mime ) );
		// Fileinfo names an audio-only WebM/MP4 container as video on some hosts.
		// Real audio metadata above and native extension/audio policy still apply.
		if ( empty( $checked['type'] ) && 'audio' === $kind && ( 'webm' === $ext && 'audio/webm' === $mime || 'mp4' === $ext && 'audio/mp4' === $mime ) ) {
			$upload_mime = 'webm' === $ext ? 'video/webm' : 'video/mp4';
			$checked = wp_check_filetype_and_ext( $path, $filename, array( $ext => $upload_mime ) );
		}
		if ( empty( $checked['type'] ) || empty( $checked['ext'] ) ) { return false; }
		return array( 'kind' => $kind, 'mime' => $mime, 'upload_mime' => $upload_mime, 'ext' => $ext, 'data' => $data );
	}

	public static function recording_upload( $request ) {
		$metadata = $request->get_param( 'metadata' ); $metadata = is_string( $metadata ) ? json_decode( $metadata, true ) : null;
		$workflow = is_array( $metadata ) && is_array( $metadata['uploadMetadata'] ?? null ) ? $metadata['uploadMetadata'] : array();
		$nonce = $workflow['creatorNonce'] ?? null;
		if ( '1' !== ( $workflow['creatorWorkflow'] ?? null ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'vw_creator_capture_' . get_current_blog_id() . '_' . get_current_user_id() ) ) { return self::error( 'capture', 403 ); }
		if ( isset( $workflow['storage'] ) ) { $request->set_param( 'storage', $workflow['storage'] ); $request->set_param( 'private_provider', $workflow['provider'] ?? '' ); }
		return self::accept_upload( $request, 'recording' );
	}

	public static function upload( $request ) { return self::accept_upload( $request, 'upload' ); }

	private static function accept_upload( $request, $source ) {
		$permission = self::permission( $request ); if ( true !== $permission ) { return $permission; }
		$file = $request->get_file_params()['media'] ?? null;
		if ( ! is_array( $file ) || ! is_string( $file['tmp_name'] ?? null ) || ! is_string( $file['name'] ?? null ) || ! empty( $file['error'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) { return self::error( 'upload' ); }
		$media = self::inspect( $file['tmp_name'], $file['name'] );
		if ( ! $media || is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < filesize( $file['tmp_name'] ) ) { return self::error( 'media' ); }
		$storage = $request->get_param( 'storage' ) ?? 'standard';
		if ( ! is_string( $storage ) || ! in_array( $storage, array( 'standard', 'private' ), true ) ) { return self::error(); }
		if ( 'private' === $storage ) { return self::private_upload( $request, $file, $media, $source ); }
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$upload = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => array( $media['ext'] => $media['upload_mime'] ) ) );
		if ( ! is_array( $upload ) || ! empty( $upload['error'] ) ) { return self::error( 'upload' ); }
		$id = wp_insert_attachment( array( 'post_author' => get_current_user_id(), 'post_parent' => 0, 'post_mime_type' => $media['mime'], 'post_title' => sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) ), 'post_status' => 'inherit' ), $upload['file'], 0, true );
		if ( is_wp_error( $id ) || ! $id ) { return self::error( 'attachment', 500 ); }
		try { $metadata = wp_generate_attachment_metadata( $id, $upload['file'] ); wp_update_attachment_metadata( $id, $metadata ); }
		catch ( \Throwable $error ) { return self::error( 'metadata', 500 ); }
		$root = self::upload_root(); $path = self::canonical( get_attached_file( $id, true ) );
		if ( ! $root || ! $path || ! str_starts_with( $path, $root['root'] . '/' ) ) { return self::error( 'attachment', 500 ); }
		$marker = array( 'schema' => 1, 'owner_id' => get_current_user_id(), 'blog_id' => get_current_blog_id(), 'attachment_id' => (int) $id, 'kind' => $media['kind'], 'source' => $source, 'root_id' => hash( 'sha256', $root['root'] ), 'file' => substr( $path, strlen( $root['root'] ) + 1 ), 'size' => filesize( $path ), 'sha256' => hash_file( 'sha256', $path ) );
		if ( false === update_post_meta( $id, self::SOURCE, $marker ) ) { return self::error( 'marker', 500 ); }
		update_post_meta( $id, '_vw_recorder_integration', 'video-posts-webcam-recorder' );
		if ( false === update_post_meta( $id, '_vw_recorder_owner', array( 'user_id' => get_current_user_id(), 'created' => time() ) ) ) { return self::error( 'owner', 500 ); }
		return rest_ensure_response( array( 'attachment_id' => (int) $id, 'kind' => $media['kind'], 'source' => $source, 'uploadId' => (string) $id, 'status' => 'ready', 'metadata' => array( 'attachmentId' => (int) $id, 'creatorKind' => $media['kind'], 'previewUrl' => wp_get_attachment_url( $id ) ) ) );
	}

	/** A private request never falls back to public Media Library storage. */
	private static function private_upload( $request, $file, $media, $source ) {
		$provider = $request->get_param( 'private_provider' ); $registry = self::registry();
        // Browser MIME hints can call audio WebM video. Upload review follows verified media,
        // never changes private storage to public, and never auto-publishes an upload.
        if ( Private_Origin::actor() && 'upload' === $source && is_string( $provider ) && in_array( $provider, array( 'paid-membership', 'video-share-vod' ), true ) && isset( $registry[ $provider ] ) && ! empty( $registry[ $provider ]['private_origin'] ) && $registry[ $provider ]['kind'] !== $media['kind'] ) {
            $detected = 'audio' === $media['kind'] ? 'paid-membership' : ( 'video' === $media['kind'] ? 'video-share-vod' : '' );
            if ( isset( $registry[ $detected ] ) && ! empty( $registry[ $detected ]['private_origin'] ) && $registry[ $detected ]['kind'] === $media['kind'] ) { $provider = $detected; }
        }

		if ( ! Private_Origin::actor() || ! is_string( $provider ) || ! isset( $registry[ $provider ] ) || empty( $registry[ $provider ]['private_origin'] ) || $registry[ $provider ]['kind'] !== $media['kind'] || ! in_array( $media['kind'], array( 'audio', 'video' ), true ) || ! Private_Origin::root() ) { return self::error( 'private', 400 ); }
		$result = Private_Origin::locked( static function() use ( $file, $media, $source, $provider ) {
			$directory = Private_Origin::scope( get_current_user_id(), true ); $need = filesize( $file['tmp_name'] ) * ( 'webm' === $media['ext'] ? 2 : 1 ) + 1048576;
			if ( ! $directory || ! wp_is_writable( $directory ) || ! Private_Origin::capacity( $need ) ) { return false; }
			$directory .= '/capture-' . wp_generate_uuid4(); if ( ! wp_mkdir_p( $directory ) || wp_normalize_path( (string) realpath( $directory ) ) !== $directory ) { return false; }
			require_once ABSPATH . 'wp-admin/includes/file.php';
			$filter = static function( $value ) use ( $directory ) { return array( 'path' => $directory, 'basedir' => $directory, 'url' => '', 'baseurl' => '', 'subdir' => '', 'error' => false ); };
			add_filter( 'upload_dir', $filter, PHP_INT_MAX );
			try { $upload = wp_handle_upload( $file, array( 'test_form' => false, 'mimes' => array( $media['ext'] => $media['upload_mime'] ) ) ); }
			finally { remove_filter( 'upload_dir', $filter, PHP_INT_MAX ); }
			if ( ! is_array( $upload ) || ! empty( $upload['error'] ) || ! Private_Origin::file( $upload['file'] ?? '', get_current_user_id() ) ) { return false; }
			$original = $upload['file']; $path = $original;
            // Retain intake bytes unchanged; the durable worker prepares seekable copies.
			$id = wp_insert_attachment( array( 'post_author' => get_current_user_id(), 'post_parent' => 0, 'post_status' => 'private', 'post_mime_type' => $media['mime'], 'post_title' => sanitize_file_name( pathinfo( $file['name'], PATHINFO_FILENAME ) ) ), $path, 0, true );
			if ( is_wp_error( $id ) || ! $id || ! Private_Origin::bind( $id, $path, $media['kind'], $media['mime'], $provider, $original ) ) { return false; }
			$root = Private_Origin::root();
			$marker = array( 'schema' => 1, 'owner_id' => get_current_user_id(), 'blog_id' => get_current_blog_id(), 'attachment_id' => (int) $id, 'kind' => $media['kind'], 'source' => $source, 'storage' => 'private', 'provider' => $provider, 'root_id' => hash( 'sha256', $root ), 'file' => substr( $path, strlen( $root ) + 1 ), 'size' => filesize( $path ), 'sha256' => hash_file( 'sha256', $path ) );
			if ( false === update_post_meta( $id, self::SOURCE, $marker ) ) { return false; }
			update_post_meta( $id, '_vw_recorder_integration', 'video-posts-webcam-recorder' ); update_post_meta( $id, '_vw_recorder_owner', array( 'user_id' => get_current_user_id(), 'created' => time() ) );
			wp_update_attachment_metadata( $id, array( 'filesize' => filesize( $path ) ) );
			return array( 'attachment_id' => (int) $id, 'kind' => $media['kind'], 'source' => $source, 'storage' => 'private', 'provider' => $provider, 'preview_url' => wp_get_attachment_url( $id ), 'uploadId' => (string) $id, 'status' => 'ready', 'metadata' => array( 'attachmentId' => (int) $id, 'creatorKind' => $media['kind'], 'creatorStorage' => 'private', 'previewUrl' => wp_get_attachment_url( $id ) ) );
		} );
		return is_array( $result ) ? rest_ensure_response( $result ) : self::error( 'private', 409 );
	}

	public static function registry() {
		$base = array(); $o = \VWvideoPosts::getOptions();
		foreach ( array( 'video', 'audio', 'image' ) as $kind ) {
			$base[ 'wordpress-' . $kind ] = array( 'label' => __( 'WordPress post', 'video-posts-webcam-recorder' ), 'kind' => $kind, 'post_type' => 'post', 'publish_mode' => self::mode(), 'allowed' => array( __CLASS__, 'wordpress_allowed' ), 'create' => array( __CLASS__, 'wordpress_create' ), 'resolve' => array( __CLASS__, 'wordpress_resolve' ), 'publish' => array( __CLASS__, 'wordpress_publish' ), 'settings_url' => admin_url( 'admin.php?page=recorder' ), 'upload_url' => '' );
		}
		$raw = apply_filters( 'videowhisper_creator_media_providers_v1', $base ); $result = array();
		foreach ( is_array( $raw ) ? $raw : array() as $id => $provider ) {
			if ( ! is_string( $id ) || ! preg_match( '/\A[a-z][a-z0-9-]{1,60}\z/', $id ) || ! is_array( $provider ) || ! is_string( $provider['label'] ?? null ) || strlen( $provider['label'] ) > 250 || ! in_array( $provider['kind'] ?? null, array( 'image', 'video', 'audio' ), true ) || ! is_string( $provider['post_type'] ?? null ) || ! get_post_type_object( $provider['post_type'] ) || ! in_array( $provider['publish_mode'] ?? null, array( 'review', 'direct' ), true ) ) { continue; }
			if ( array_key_exists( 'preflight_v1', $provider ) && ! is_callable( $provider['preflight_v1'] ) ) { continue; }
			foreach ( array( 'allowed', 'create', 'resolve', 'publish' ) as $callback ) { if ( ! is_callable( $provider[ $callback ] ?? null ) ) { continue 2; } }
			try { if ( true !== (bool) call_user_func( $provider['allowed'] ) ) { continue; } }
			catch ( \Throwable $error ) { continue; }
			$result[ $id ] = $provider;
		}
		return $result;
	}

	public static function wordpress_allowed() {
		$type = get_post_type_object( 'post' ); $o = \VWvideoPosts::getOptions();
		return ! empty( $o['creatorWordPress'] ) && self::allowed() && $type && is_string( $type->cap->create_posts ?? null ) && current_user_can( $type->cap->create_posts );
	}

	private static function source( $id ) {
		if ( Private_Origin::marked( $id ) ) {
			$s = Private_Origin::attachment( $id ); $r = get_post_meta( $id, self::SOURCE, true );
			if ( ! $s || ! is_array( $r ) || 'private' !== ( $r['storage'] ?? '' ) || get_current_user_id() !== ( $r['owner_id'] ?? null ) || get_current_blog_id() !== ( $r['blog_id'] ?? null ) || (int) $id !== ( $r['attachment_id'] ?? null ) || $s['marker']['provider'] !== ( $r['provider'] ?? null ) || $s['marker']['kind'] !== ( $r['kind'] ?? null ) || ! is_string( $r['sha256'] ?? null ) || ! hash_equals( $r['sha256'], hash_file( 'sha256', $s['path'] ) ) ) { return false; }
			return array( 'path' => $s['path'], 'marker' => $r );
		}
		$post = get_post( $id ); $record = get_post_meta( $id, self::SOURCE, true ); $root = self::upload_root();
		if ( ! $post || 'attachment' !== $post->post_type || 'inherit' !== $post->post_status || $post->post_parent || (int) $post->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $id ) || ! is_array( $record ) || 1 !== ( $record['schema'] ?? null ) || get_current_user_id() !== ( $record['owner_id'] ?? null ) || get_current_blog_id() !== ( $record['blog_id'] ?? null ) || $id !== ( $record['attachment_id'] ?? null ) || ! in_array( $record['kind'] ?? null, array( 'video', 'audio', 'image' ), true ) || ! in_array( $record['source'] ?? null, array( 'upload', 'recording' ), true ) || ! $root || ! is_string( $record['file'] ?? null ) || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $root['root'] ), $record['root_id'] ) ) { return false; }
		$path = self::canonical( get_attached_file( $id, true ) );
		if ( ! $path || $path !== $root['root'] . '/' . $record['file'] || ! is_int( $record['size'] ?? null ) || filesize( $path ) !== $record['size'] || filesize( $path ) > self::MAX_BYTES || ! is_string( $record['sha256'] ?? null ) || ! hash_equals( $record['sha256'], hash_file( 'sha256', $path ) ) ) { return false; }
		return array( 'path' => $path, 'marker' => $record );
	}

	private static function input( $request ) {
		$id = self::id( $request->get_param( 'attachment_id' ) ); $provider_id = $request->get_param( 'provider' );
		$title = $request->get_param( 'title' ); $description = $request->get_param( 'description' );
		foreach ( array( array( $title, 200 ), array( $description, 4000 ) ) as $field ) {
			if ( ! is_string( $field[0] ) || str_contains( $field[0], chr( 0 ) ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $field[0] ) : strlen( $field[0] ) ) > $field[1] || wp_strip_all_tags( $field[0] ) !== $field[0] ) { return false; }
		}
		$providers = self::registry(); $source = $id ? self::source( $id ) : false;
		if ( ! $source || ! is_string( $provider_id ) || ! isset( $providers[ $provider_id ] ) || $providers[ $provider_id ]['kind'] !== $source['marker']['kind'] ) { return false; }
		if ( 'private' === ( $source['marker']['storage'] ?? '' ) && $provider_id !== ( $source['marker']['provider'] ?? '' ) ) { return false; }
		return array( 'source' => $source, 'provider_id' => $provider_id, 'provider' => $providers[ $provider_id ], 'context' => array( 'schema' => 1, 'owner_id' => get_current_user_id(), 'blog_id' => get_current_blog_id(), 'attachment_id' => $id, 'provider' => $provider_id, 'kind' => $source['marker']['kind'], 'source' => $source['marker']['source'], 'title' => sanitize_text_field( $title ), 'description' => sanitize_textarea_field( $description ) ) );
	}

    /** No claims or jobs are written by this explicit, authenticated check. */
    public static function readiness( $request ) {
        $permission = self::permission( $request ); if ( true !== $permission ) { return $permission; }
        $input = self::input( $request ); if ( ! $input ) { return self::error(); }
        $context = $input['context']; $context['token'] = wp_generate_uuid4(); $context['publish_mode'] = $input['provider']['publish_mode'];
        $result = self::preflight( $input, $context, 'intake' );
        return is_wp_error( $result ) ? $result : rest_ensure_response( array( 'ready' => true, 'requirements' => self::requirements( $input['provider'] ), 'privateToolsReady' => Private_Origin::tools(), 'message' => __( 'Current destination checks passed. Native permissions and source checks still apply when you save.', 'video-posts-webcam-recorder' ) ) );
    }
    private static function requirements( $provider ) { return is_string( $provider['requirements_v1'] ?? null ) ? substr( wp_strip_all_tags( $provider['requirements_v1'] ), 0, 1000 ) : ''; }
    private static function preflight( $input, $context, $phase ) {
        $reason = '';
        if ( Private_Origin::marked( $context['attachment_id'] ) && ( ! Private_Origin::root() || ! Private_Origin::tools() ) ) {
            $reason = __( 'Private preparation needs configured private storage and FFmpeg/FFprobe on this host.', 'video-posts-webcam-recorder' );
        } elseif ( isset( $input['provider']['preflight_v1'] ) ) {
            try { $result = call_user_func( $input['provider']['preflight_v1'], $context['attachment_id'], $context, $phase ); }
            catch ( \Throwable $error ) { $result = false; }
            if ( true !== $result ) { $reason = is_wp_error( $result ) ? substr( sanitize_text_field( $result->get_error_message() ), 0, 400 ) : ''; if ( ! $reason ) { $reason = __( 'The selected destination could not confirm its current requirements.', 'video-posts-webcam-recorder' ); } }
        }
        if ( ! $reason ) { return true; }
        /* translators: %1$s: Destination requirement that needs attention. */
        return new \WP_Error( 'vw_creator_destination_not_ready', sprintf( __( '%1$s Your original is retained. Review the destination settings and try saving again.', 'video-posts-webcam-recorder' ), $reason ), array( 'status' => 409, 'retryable' => true, 'requirements' => self::requirements( $input['provider'] ), 'privateToolsReady' => Private_Origin::tools() ) );
    }

	public static function prepare( $request ) {
		$permission = self::permission( $request ); if ( true !== $permission ) { return $permission; }
		$title = $request->get_param( 'title' ); if ( ! is_string( $title ) || '' === trim( $title ) ) { return new \WP_Error( 'vw_creator_title', __( 'Enter a title before saving this media.', 'video-posts-webcam-recorder' ), array( 'status' => 400 ) ); }
		$id = self::id( $request->get_param( 'attachment_id' ) );

		$input = self::input( $request ); if ( ! $input ) { return self::error(); }
		$context = $input['context']; $context['token'] = wp_generate_uuid4(); $context['publish_mode'] = $input['provider']['publish_mode'];
        if ( false === get_option( self::claim_key( $context['attachment_id'] ) . '_started', false ) ) { $check = self::preflight( $input, $context, 'intake' ); if ( is_wp_error( $check ) ) { return $check; } }
		$claim = array( 'schema' => 1, 'context' => $context, 'provider' => $input['provider_id'], 'post_type' => $input['provider']['post_type'], 'state' => 'prepared', 'created_at' => time() );
		$key = self::claim_key( $context['attachment_id'] ); $new = add_option( $key, $claim, '', false );
		if ( ! $new ) { $claim = get_option( $key ); }
		if ( ! self::claim_matches( $claim, $input ) ) { return self::error( 'claim', 409 ); }
		return rest_ensure_response( array( 'attachment_id' => $context['attachment_id'], 'kind' => $context['kind'], 'provider' => $claim['provider'], 'label' => wp_strip_all_tags( $input['provider']['label'] ), 'publish_mode' => $claim['context']['publish_mode'], 'title' => $claim['context']['title'], 'description' => $claim['context']['description'], 'claimed' => ! $new, 'requirements' => self::requirements( $input['provider'] ), 'privateToolsReady' => Private_Origin::tools() ) );
	}

	private static function claim_matches( $claim, $input ) {
        if ( ! empty( $claim['privacy_erased'] ) || ! empty( $claim['details_minimized'] ) ) { return false; }
		foreach ( array( 'title' => 200, 'description' => 4000 ) as $key => $limit ) {
			$value = is_array( $claim['context'] ?? null ) ? $claim['context'][ $key ] ?? null : null;
			if ( ! is_string( $value ) || str_contains( $value, chr( 0 ) ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value ) ) > $limit || wp_strip_all_tags( $value ) !== $value ) { return false; }
		}
		return is_array( $claim ) && 1 === ( $claim['schema'] ?? null ) && ( $claim['provider'] ?? null ) === $input['provider_id'] && ( $claim['post_type'] ?? null ) === $input['provider']['post_type'] && ( $claim['context']['provider'] ?? null ) === $input['provider_id'] && is_array( $claim['context'] ?? null ) && 1 === ( $claim['context']['schema'] ?? null ) && get_current_user_id() === ( $claim['context']['owner_id'] ?? null ) && get_current_blog_id() === ( $claim['context']['blog_id'] ?? null ) && $input['context']['attachment_id'] === ( $claim['context']['attachment_id'] ?? null ) && $input['context']['source'] === ( $claim['context']['source'] ?? null ) && $input['context']['kind'] === ( $claim['context']['kind'] ?? null ) && is_string( $claim['context']['token'] ?? null ) && preg_match( '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $claim['context']['token'] ) && in_array( $claim['context']['publish_mode'] ?? null, array( 'review', 'direct' ), true );
	}

	private static function claim_key( $id ) { return '_vw_creator_media_claim_' . (int) $id; }

	private static function native_result( $result, $claim ) {
		$id = is_array( $result ) ? self::id( $result['post_id'] ?? null ) : 0; $post = $id ? get_post( $id ) : null;
		if ( ! $post || (int) $post->post_author !== get_current_user_id() || ! current_user_can( 'edit_post', $id ) || $post->post_type !== $claim['post_type'] || ! in_array( $post->post_status, array( 'draft', 'pending', 'private', 'publish' ), true ) || get_post_meta( $id, '_vw_creator_media_token', true ) !== $claim['context']['token'] || self::id( get_post_meta( $id, '_vw_creator_media_attachment', true ) ) !== $claim['context']['attachment_id'] ) { return false; }
		return array( 'post_id' => $id, 'post_type' => $post->post_type, 'status' => $post->post_status, 'edit_url' => self::link( $result['edit_url'] ?? '' ) ?: self::link( get_edit_post_link( $id, 'raw' ) ), 'view_url' => self::link( 'publish' === $post->post_status ? get_permalink( $post ) : get_preview_post_link( $post ) ), 'ready' => true === ( $result['ready'] ?? false ), 'storage' => ( Private_Origin::marked( $claim['context']['attachment_id'] ) && ( Private_Origin::file( get_post_meta( $id, 'video-source-file', true ), (int) $post->post_author ) || Private_Origin::file( get_post_meta( $id, 'download-source-file', true ), (int) $post->post_author ) ) ) ? 'private' : 'standard' );
	}

	private static function link( $url ) {
		$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
		if ( ! is_array( $parts ) || ! in_array( $parts['scheme'] ?? '', array( 'https', 'http' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) { return ''; }
		foreach ( array( wp_parse_url( home_url() ), wp_parse_url( site_url() ) ) as $origin ) {
			if ( is_array( $origin ) && strtolower( $parts['scheme'] ) === strtolower( $origin['scheme'] ?? '' ) && strtolower( $parts['host'] ?? '' ) === strtolower( $origin['host'] ?? '' ) && (int) ( $parts['port'] ?? 0 ) === (int) ( $origin['port'] ?? 0 ) ) { return esc_url_raw( $url ); }
		}
		return '';
	}

	private static function review_result( $value, $claim ) {
		if ( is_wp_error( $value ) ) { $data = $value->get_error_data(); $value = is_array( $data ) ? $data['result'] ?? null : null; }
		return self::native_result( $value, $claim );
	}

	private static function response( $result, $replayed, $manual = false ) {
		return rest_ensure_response( array( 'result' => $result ?: null, 'replayed' => (bool) $replayed, 'manual_review' => (bool) $manual, 'message' => $manual ? __( 'Check the saved item or Media Library. This handoff will not be created or published again automatically.', 'video-posts-webcam-recorder' ) : __( 'Saved. Open the destination editor to review the item.', 'video-posts-webcam-recorder' ) ) );
	}

	public static function finalize( $request ) {
		$permission = self::permission( $request ); if ( true !== $permission ) { return $permission; }
		$input = self::input( $request ); if ( ! $input ) { return self::error(); }
		$key = self::claim_key( $input['context']['attachment_id'] ); $claim = get_option( $key );
		if ( ! self::claim_matches( $claim, $input ) ) { return self::error( 'claim', 409 ); }
        if ( false === get_option( $key . '_started', false ) ) { $check = self::preflight( $input, $claim['context'], 'intake' ); if ( is_wp_error( $check ) ) { return $check; } }
        if ( Private_Origin::marked( $input['context']['attachment_id'] ) ) {
            $fingerprint = self::fingerprint( $input['context']['attachment_id'] ); if ( ! $fingerprint ) { return self::error( 'source', 409 ); }
            $job = \VideoWhisper\Media\Jobs_V1::enqueue( 'intake', array( 'attachment_id' => $input['context']['attachment_id'], 'claim_token' => $claim['context']['token'], 'fingerprint' => $fingerprint ), get_current_user_id(), 0, $claim['context']['token'] );
            return is_wp_error( $job ) ? self::error( 'job', 409 ) : rest_ensure_response( array( 'job' => self::safe_job( $job ), 'message' => __( 'Saved for background preparation. Your original is retained privately. Check the preparation status before sending another copy.', 'video-posts-webcam-recorder' ) ) );
        }
        return self::dispatch( $input, $claim );
    }
    private static function save_claim( $key, $before, $after ) {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Compare the exact durable claim; a concurrent privacy request must not be overwritten or resurrected.
        $saved = 1 === $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND BINARY option_value=BINARY %s", maybe_serialize( $after ), $key, maybe_serialize( $before ) ) );
        wp_cache_delete( $key, 'options' ); wp_cache_delete( 'alloptions', 'options' ); return $saved;
    }
    private static function dispatch( $input, $claim, $job = null ) {
        $key = self::claim_key( $input['context']['attachment_id'] );
        $context = $claim['context'];
		// Irreversible first-dispatch gate: retry only resolves, with no expiry,
		// automatic takeover, second create or repeated publication callback.
        if ( false === get_option( $key . '_started', false ) ) { $check = self::preflight( $input, $context, 'dispatch' ); if ( is_wp_error( $check ) ) { return $check; } }
		$first = add_option( $key . '_started', array( 'token' => $context['token'], 'started_at' => time() ), '', false );
		if ( ! $first ) {
			try { $resolved = call_user_func( $input['provider']['resolve'], $context['attachment_id'], $context ); }
			catch ( \Throwable $error ) { $resolved = null; }
			$result = self::review_result( $resolved, $claim );
			return self::response( $result, true, ! $result || is_wp_error( $resolved ) || ! $result['ready'] );
		}
		$before_claim = $claim; $claim['state'] = 'creating'; if ( ! self::save_claim( $key, $before_claim, $claim ) ) { return self::response( null, true, true ); }
		try { $created = call_user_func( $input['provider']['create'], $context['attachment_id'], $context ); }
		catch ( \Throwable $error ) { $created = null; }
		$result = self::review_result( $created, $claim ); $manual = ! $result || is_wp_error( $created ) || ! $result['ready'];
		if ( $result && ! $manual && $result['ready'] && 'draft' === $result['status'] && 'direct' === $context['publish_mode'] ) {
            if ( $job && ! \VideoWhisper\Media\Jobs_V1::checkpoint( $job, array( $context['attachment_id'], $result['post_id'] ) ) ) { return self::response( $result, false, true ); }
            $latest_claim = get_option( $key ); if ( ! is_array( $latest_claim ) || ! empty( $latest_claim['privacy_erased'] ) || ! empty( $latest_claim['details_minimized'] ) ) { return self::response( $result, false, true ); }
			$current = self::registry(); $type = get_post_type_object( $result['post_type'] );
			if ( isset( $current[ $claim['provider'] ] ) && 'direct' === $current[ $claim['provider'] ]['publish_mode'] && $type && is_string( $type->cap->publish_posts ?? null ) && current_user_can( $type->cap->publish_posts ) ) {
				$before_claim = $claim; $claim['publish_attempted'] = true; if ( ! self::save_claim( $key, $before_claim, $claim ) ) { return self::response( $result, true, true ); }
				try { $published = call_user_func( $current[ $claim['provider'] ]['publish'], $result['post_id'], $context ); }
				catch ( \Throwable $error ) { $published = null; }
				$result = self::review_result( $published, $claim ) ?: self::native_result( $result, $claim );
				$manual = is_wp_error( $published ) || ! $result;
			}
		}
		$before_claim = $claim; $claim['state'] = $manual ? 'manual' : 'saved'; $claim['post_id'] = $result['post_id'] ?? 0; $claim['finished_at'] = time(); if ( ! self::save_claim( $key, $before_claim, $claim ) ) { $manual = true; }
		return self::response( $result, false, $manual );
	}

    private static function fingerprint( $id ) {
        $source = self::source( $id ); $s = Private_Origin::attachment( $id ); if ( ! $source || ! $s ) { return false; }
        $path = isset( $s['marker']['retained_original'] ) ? Private_Origin::file( Private_Origin::root() . '/' . $s['marker']['retained_original'], get_current_user_id() ) : $s['path'];
        return $path ? hash( 'sha256', wp_json_encode( array( get_current_blog_id(), get_current_user_id(), $id, $s['marker']['kind'], $s['marker']['provider'], $path, filesize( $path ), hash_file( 'sha256', $path ) ) ) ) : false;
    }
    public static function work( $job ) {
        $payload = $job['payload']; $id = $payload['attachment_id'] ?? 0; $claim = get_option( self::claim_key( $id ) );
        $source = self::source( $id ); $providers = self::registry(); $provider = is_array( $claim ) ? $providers[ $claim['provider'] ?? '' ] ?? null : null;
        if ( ! self::allowed() || get_current_user_id() !== $job['owner_id'] || ! $provider || ! $source || ! is_string( $payload['fingerprint'] ?? null ) || ! hash_equals( $payload['fingerprint'], (string) self::fingerprint( $id ) ) || ( $payload['claim_token'] ?? null ) !== ( $claim['context']['token'] ?? null ) ) { return new \WP_Error( 'source_or_permission' ); }
        if ( ! Private_Origin::prepare_attachment( $id ) ) { return new \WP_Error( 'preparation' ); }
        if ( ! \VideoWhisper\Media\Jobs_V1::checkpoint( $job, array( $id ) ) || ! self::allowed() ) { return new \WP_Error( 'permission' ); }
        $claim = get_option( self::claim_key( $id ) );
        if ( ! is_array( $claim ) || ! empty( $claim['privacy_erased'] ) || ! empty( $claim['details_minimized'] ) ) { return new \WP_Error( 'privacy' ); }
        $providers = self::registry(); $provider = $providers[ $claim['provider'] ] ?? null; if ( ! $provider ) { return new \WP_Error( 'permission' ); }
        $source = self::source( $id ); if ( ! $source || ! hash_equals( $payload['fingerprint'], (string) self::fingerprint( $id ) ) ) { return new \WP_Error( 'changed_source' ); }
        $input = array( 'source' => $source, 'provider_id' => $claim['provider'], 'provider' => $provider, 'context' => $claim['context'] );
        if ( ! self::claim_matches( $claim, $input ) ) { return new \WP_Error( 'claim' ); }
        $response = self::dispatch( $input, $claim, $job ); if ( is_wp_error( $response ) && 'vw_creator_destination_not_ready' === $response->get_error_code() ) { return new \WP_Error( 'destination_not_ready' ); } $data = $response instanceof \WP_REST_Response ? $response->get_data() : null;
        if ( ! is_array( $data ) || ! is_array( $data['result'] ?? null ) || ! empty( $data['manual_review'] ) || empty( $data['result']['ready'] ) ) { return new \WP_Error( 'native_review', '', array( 'post_id' => (int) ( $data['result']['post_id'] ?? 0 ) ) ); }
        return array( 'post_id' => $data['result']['post_id'], 'response' => $data );
    }
    private static function safe_job( $job ) {
        $claim_title = get_option( self::claim_key( $job['payload']['attachment_id'] ?? 0 ) );
        $safe = array( 'title' => is_array( $claim_title ) && is_string( $claim_title['context']['title'] ?? null ) ? wp_strip_all_tags( $claim_title['context']['title'] ) : '', 'id' => $job['id'], 'state' => $job['state'], 'revision' => $job['revision'], 'retryable' => 'failed' === $job['state'] && get_current_user_id() === $job['actor_id'] );
        if ( 'complete' === $job['state'] && ! empty( $job['result']['response'] ) ) {
            $claim = get_option( self::claim_key( $job['payload']['attachment_id'] ?? 0 ) ); $providers = self::registry();
            if ( is_array( $claim ) && isset( $providers[ $claim['provider'] ?? '' ] ) ) { $result = self::native_result( $job['result']['response']['result'] ?? null, $claim ); if ( $result ) { $safe['response'] = array( 'result' => $result, 'manual_review' => false ); } }
        }
        if ( 'failed' === $job['state'] && $job['post_id'] && is_array( $claim_title ) ) { $result = self::native_result( array( 'post_id' => $job['post_id'], 'ready' => false ), $claim_title ); if ( $result ) { $safe['response'] = array( 'result' => $result, 'manual_review' => true ); } }
        if ( 'retained' === $job['state'] && $job['post_id'] && current_user_can( 'read_post', $job['post_id'] ) && current_user_can( 'edit_post', $job['post_id'] ) ) { $safe['item_url'] = self::link( get_edit_post_link( $job['post_id'], 'raw' ) ); $safe['title'] = wp_strip_all_tags( get_the_title( $job['post_id'] ) ); }
        return $safe;
    }
    public static function job_status( $request ) {
        $permission = self::permission( $request ); if ( true !== $permission ) { return $permission; }
        $job = \VideoWhisper\Media\Jobs_V1::get( self::id( $request->get_param( 'job_id' ) ) );
        if ( ! $job || 'intake' !== $job['kind'] || get_current_user_id() !== $job['owner_id'] || ! \VideoWhisper\Media\Jobs_V1::can_view( $job ) ) { return self::error( 'permission', 403 ); }
        return rest_ensure_response( array( 'job' => self::safe_job( $job ) ) );
    }
    public static function job_retry( $request ) {
        $status = self::job_status( $request ); if ( is_wp_error( $status ) ) { return $status; }
        $safe = $status->get_data()['job']; $revision = $request->get_param( 'revision' );
        if ( ! is_string( $revision ) || ! hash_equals( $safe['revision'], $revision ) || true !== \VideoWhisper\Media\Jobs_V1::retry( $safe['id'] ) ) { return self::error( 'stale', 409 ); }
        return self::job_status( $request );
    }

	private static function wordpress_context( $id, $context ) {
		if ( ! self::wordpress_allowed() || ! is_array( $context ) || 1 !== ( $context['schema'] ?? null ) || get_current_user_id() !== ( $context['owner_id'] ?? null ) || get_current_blog_id() !== ( $context['blog_id'] ?? null ) || self::id( $id ) !== ( $context['attachment_id'] ?? null ) || ! is_string( $context['token'] ?? null ) || ! preg_match( '/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $context['token'] ) || ! in_array( $context['kind'] ?? null, array( 'video', 'audio', 'image' ), true ) || ! in_array( $context['source'] ?? null, array( 'upload', 'recording' ), true ) || ! in_array( $context['publish_mode'] ?? null, array( 'review', 'direct' ), true ) ) { return false; }
		foreach ( array( 'title' => 200, 'description' => 4000 ) as $key => $limit ) {
			$value = $context[ $key ] ?? null;
			if ( ! is_string( $value ) || str_contains( $value, chr( 0 ) ) || ( function_exists( 'mb_strlen' ) ? mb_strlen( $value ) : strlen( $value ) ) > $limit || wp_strip_all_tags( $value ) !== $value ) { return false; }
		}
		return true;
	}

	public static function wordpress_resolve( $attachment_id, $context ) {
		if ( ! self::wordpress_context( $attachment_id, $context ) ) { return self::error(); }
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Fresh bounded token lookup detects changed or ambiguous native destinations.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT p.ID FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE m.meta_key=%s AND m.meta_value=%s AND p.ID<>%d LIMIT 2", '_vw_creator_media_token', $context['token'], $attachment_id ) );
		if ( $wpdb->last_error || count( $ids ) > 1 ) { return self::error(); }
		if ( ! $ids ) { return null; }
		$claim = array( 'post_type' => 'post', 'context' => $context );
		$result = self::native_result( array( 'post_id' => (int) $ids[0] ), $claim );
		$record = get_post_meta( (int) $ids[0], '_vwcm_wordpress_v1', true ); $source = self::source( $attachment_id ); $root = self::upload_root();
		if ( ! $result || ! $source || ! $root || ! is_array( $record ) || 'accepted' !== ( $record['state'] ?? null ) || ( $record['context'] ?? null ) !== $context || ! is_string( $record['file'] ?? null ) || ! preg_match( '/\Acreator-media-wordpress\/site-[0-9]+\/owner-[0-9]+\/[a-f0-9-]{36}\/media\.(?:webm|mp4|m4a|ogg|ogv|opus|mp3|wav|flac|jpg|jpeg|png|webp|avif)\z/', $record['file'] ) ) { return self::error(); }
		$expected = 'creator-media-wordpress/site-' . get_current_blog_id() . '/owner-' . get_current_user_id() . '/' . $context['token'] . '/media.' . pathinfo( $record['file'], PATHINFO_EXTENSION );
		$path = self::canonical( $root['root'] . '/' . $expected );
		if ( $record['file'] !== $expected || ! $path || $path !== $root['root'] . '/' . $expected || ! is_string( $record['root_id'] ?? null ) || ! hash_equals( hash( 'sha256', $root['root'] ), $record['root_id'] ) || filesize( $path ) !== ( $record['size'] ?? null ) || ! is_string( $record['sha256'] ?? null ) || ! hash_equals( $record['sha256'], hash_file( 'sha256', $path ) ) ) { return self::error(); }
		$result['ready'] = true; return $result;
	}

	private static function wordpress_review( $id, $context ) {
		$result = self::native_result( array( 'post_id' => $id ), array( 'post_type' => 'post', 'context' => $context ) );
		return new \WP_Error( 'vw_creator_native_review', __( 'Open the destination editor to review this draft.', 'video-posts-webcam-recorder' ), array( 'status' => 409, 'result' => $result ?: null ) );
	}

	/** Protect the original description on recorder-created posts while retaining their media. */
	public static function protect_wordpress_description( $content ) {
		if ( ! str_contains( $content, '[' ) ) {
			return $content;
		}
		$record = get_post_meta( get_the_ID(), '_vwcm_wordpress_v1', true );
		$description = $record['context']['description'] ?? null;
		if ( ! is_string( $description ) || '' === $description ) {
			return $content;
		}
		$prefix = esc_html( $description ) . "\n\n";
		if ( str_starts_with( $content, $prefix ) ) {
			return str_replace( '[', '&#91;', $prefix ) . substr( $content, strlen( $prefix ) );
		}
		return $content === $description ? str_replace( '[', '&#91;', $content ) : $content;
	}

	public static function wordpress_create( $attachment_id, $context ) {
		if ( ! self::wordpress_context( $attachment_id, $context ) ) { return self::error(); }
		$existing = self::wordpress_resolve( $attachment_id, $context ); if ( null !== $existing ) { return $existing; }
		$source = self::source( $attachment_id ); $root = self::upload_root();
		$media = $source ? self::inspect( $source['path'], basename( $source['path'] ) ) : false;
		if ( ! $source || ! $root || ! $media || $media['kind'] !== $context['kind'] || $source['marker']['source'] !== $context['source'] || is_multisite() && ! get_site_option( 'upload_space_check_disabled' ) && get_upload_space_available() < filesize( $source['path'] ) ) { return self::error(); }
		$record = array( 'state' => 'creating', 'context' => $context );
		$description = str_replace( '[', '&#91;', esc_html( $context['description'] ) );
		$id = wp_insert_post( wp_slash( array( 'post_type' => 'post', 'post_status' => 'draft', 'post_author' => get_current_user_id(), 'post_title' => $context['title'], 'post_content' => $description, 'meta_input' => array( '_vw_creator_media_token' => $context['token'], '_vw_creator_media_attachment' => $attachment_id, '_vwcm_wordpress_v1' => $record ) ) ), true );
		if ( is_wp_error( $id ) || ! $id ) { return self::error(); }
		$relative = 'creator-media-wordpress/site-' . get_current_blog_id() . '/owner-' . get_current_user_id() . '/' . $context['token'] . '/media.' . $media['ext']; $path = $root['root'] . '/' . $relative;
		if ( ! wp_mkdir_p( dirname( $path ) ) || is_file( $path ) || ! copy( $source['path'], $path ) || ! hash_equals( $source['marker']['sha256'], hash_file( 'sha256', $path ) ) ) { return self::wordpress_review( $id, $context ); }
		$url = trailingslashit( $root['url'] ) . $relative;
		$body = 'image' === $context['kind'] ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $context['title'] ) . '" />' : '[' . $context['kind'] . ' src="' . esc_url( $url ) . '"]';
		$updated = wp_update_post( wp_slash( array( 'ID' => $id, 'post_content' => $description . "\n\n" . $body ) ), true );
		if ( is_wp_error( $updated ) ) { return self::wordpress_review( $id, $context ); }
		$record = array_merge( $record, array( 'state' => 'accepted', 'file' => $relative, 'root_id' => hash( 'sha256', $root['root'] ), 'size' => filesize( $path ), 'sha256' => hash_file( 'sha256', $path ) ) );
		if ( ! update_post_meta( $id, '_vwcm_wordpress_v1', wp_slash( $record ) ) ) { return self::wordpress_review( $id, $context ); }
		return self::wordpress_resolve( $attachment_id, $context );
	}

	public static function wordpress_publish( $post_id, $context ) {
		$attachment = is_array( $context ) ? $context['attachment_id'] ?? 0 : 0;
		$result = self::wordpress_resolve( $attachment, $context ); $o = \VWvideoPosts::getOptions(); $type = get_post_type_object( 'post' );
		if ( ! is_array( $result ) || self::id( $post_id ) !== $result['post_id'] ) { return self::error(); }
		if ( 'direct' !== $context['publish_mode'] || 'direct' !== self::mode() || ! $type || ! current_user_can( $type->cap->publish_posts ) || ! in_array( $result['status'], array( 'draft', 'publish' ), true ) ) { return self::wordpress_review( $result['post_id'], $context ); }
		if ( 'draft' === $result['status'] && is_wp_error( wp_update_post( array( 'ID' => $result['post_id'], 'post_status' => 'publish' ), true ) ) ) { return self::wordpress_review( $result['post_id'], $context ); }
		return self::wordpress_resolve( $attachment, $context );
	}

	/** Existing configured/public shortcode page only; no page creation on GET. */
	public static function url() {
		$o = \VWvideoPosts::getOptions(); $id = self::id( $o['p_videowhisper_creator_media'] ?? null );
		$pages = $id ? array( get_post( $id ) ) : get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 's' => 'videowhisper_creator_media', 'posts_per_page' => 10, 'no_found_rows' => true ) );
		foreach ( $pages as $page ) {
			if ( $page instanceof \WP_Post && 'page' === $page->post_type && 'publish' === $page->post_status && ! $page->post_password && has_shortcode( $page->post_content, 'videowhisper_creator_media' ) ) { return self::link( get_permalink( $page ) ); }
		}
		return '';
	}

	public static function render() {
		if ( ! self::allowed() ) { return '<p>' . esc_html__( 'Sign in with recording and Media Library upload access to add creator media.', 'video-posts-webcam-recorder' ) . '</p>'; }
		if ( ! headers_sent() ) { nocache_headers(); }
		$registry = self::registry(); $providers = array();
		// Native content editors appear before standalone WordPress fallbacks.
		foreach ( array( false, true ) as $fallback ) {
			foreach ( $registry as $id => $provider ) {
				if ( str_starts_with( $id, 'wordpress-' ) !== $fallback ) { continue; }
				$providers[] = array( 'id' => $id, 'label' => wp_strip_all_tags( $provider['label'] ), 'kind' => $provider['kind'], 'publish_mode' => $provider['publish_mode'], 'private_origin' => ! empty( $provider['private_origin'] ) && in_array( $id, array( 'video-share-vod', 'paid-membership' ), true ), 'requirements' => is_string( $provider['requirements_v1'] ?? null ) ? substr( wp_strip_all_tags( $provider['requirements_v1'] ), 0, 1000 ) : '', 'setup_url' => current_user_can( 'manage_options' ) ? self::link( $provider['settings_url'] ?? '' ) : '' );
			}
		}
		usort( $providers, static function( $a, $b ) { $order = array( 'video-share-vod' => 0, 'paid-membership' => 1, 'picture-gallery' => 2 ); return ( $order[ $a['id'] ] ?? 10 ) <=> ( $order[ $b['id'] ] ?? 10 ); } );
		if ( ! $providers ) { return '<p>' . esc_html__( 'No destination is available with your current content permissions.', 'video-posts-webcam-recorder' ) . '</p>'; }
		if ( is_callable( array( '\\VWvideoShare', 'enqueueUI' ) ) ) { \VWvideoShare::enqueueUI(); } elseif ( is_callable( array( '\\VWpaidMembership', 'enqueueUI' ) ) ) { \VWpaidMembership::enqueueUI(); } else { \VWvideoPosts::enqueueUI(); }
		\VWvideoPosts::enqueue_browser_recorder_assets();
		$base = plugin_dir_url( dirname( __FILE__ ) ) . 'scripts/'; $folder = dirname( __DIR__ ) . '/scripts/';
		wp_enqueue_script( 'vw-creator-media', $base . 'creator-media.js', array( 'vw-browser-recorder' ), substr( hash_file( 'sha256', $folder . 'creator-media.js' ), 0, 12 ), true );
		wp_enqueue_style( 'vw-creator-media', $base . 'creator-media.css', array( 'vw-browser-recorder' ), substr( hash_file( 'sha256', $folder . 'creator-media.css' ), 0, 12 ) );
		$labels = array(
            'checkDestination' => __( 'Check destination', 'video-posts-webcam-recorder' ), 'beforeSaving' => __( 'Before saving', 'video-posts-webcam-recorder' ),
            'destinationHint' => __( 'The destination checks its current requirements when you save.', 'video-posts-webcam-recorder' ),
            'destinationSettings' => __( 'Review destination settings', 'video-posts-webcam-recorder' ),
            'privateToolsMissing' => __( 'Private preparation needs configured storage and hosting media tools. Ask the site administrator to review the setup before saving.', 'video-posts-webcam-recorder' ),
			'upload' => __( 'Upload', 'video-posts-webcam-recorder' ),
			'addStep' => __( 'Add media', 'video-posts-webcam-recorder' ), 'reviewMedia' => __( 'Review media', 'video-posts-webcam-recorder' ), 'reviewStep' => __( 'Review', 'video-posts-webcam-recorder' ), 'saveStep' => __( 'Save', 'video-posts-webcam-recorder' ),
			'storage' => __( 'File storage', 'video-posts-webcam-recorder' ), 'standard' => __( 'Standard storage', 'video-posts-webcam-recorder' ), 'private' => __( 'Private originals', 'video-posts-webcam-recorder' ),
			'jobWaiting' => __( 'Saved for background preparation. You can leave this page and return to the preparation list.', 'video-posts-webcam-recorder' ),
            'jobRetained' => __( 'Workflow details minimized. Originals and saved items are retained. Use the item editor for further review.', 'video-posts-webcam-recorder' ),
            'jobQueued' => __( 'Waiting for preparation', 'video-posts-webcam-recorder' ),
            'jobProcessing' => __( 'Preparing', 'video-posts-webcam-recorder' ),
            'jobReady' => __( 'Ready for review', 'video-posts-webcam-recorder' ),
            'jobFailed' => __( 'Preparation needs attention. Your original is retained privately. Review the hosting configuration and permissions, then retry.', 'video-posts-webcam-recorder' ),
            'jobCheck' => __( 'Check preparation', 'video-posts-webcam-recorder' ),
            'jobRetry' => __( 'Retry preparation', 'video-posts-webcam-recorder' ),
            'jobsTitle' => __( 'Preparation', 'video-posts-webcam-recorder' ),
            'privateNotice' => __( 'New video and audio originals stay outside the web root. Playback uses the destination’s current access checks; public samples require separate approval.', 'video-posts-webcam-recorder' ),
			'standardNotice' => __( 'Standard storage can expose an original file by its URL. Paid access on the item page does not make that URL private.', 'video-posts-webcam-recorder' ),
			'privateUnavailable' => __( 'Private originals are not available for this content type or hosting setup. Choose standard storage explicitly or ask an administrator to review private storage.', 'video-posts-webcam-recorder' ),
			'needsProcessing' => __( 'The original is saved. Playback needs processing before publication; open the destination editor for review.', 'video-posts-webcam-recorder' ),
			'file' => __( 'Choose a video, audio file or picture', 'video-posts-webcam-recorder' ),
			'uploadReview' => __( 'Upload for review', 'video-posts-webcam-recorder' ),
			'title' => __( 'Title', 'video-posts-webcam-recorder' ),
			'description' => __( 'Description', 'video-posts-webcam-recorder' ),
			'destination' => __( 'Content type', 'video-posts-webcam-recorder' ),
			'save' => __( 'Save draft', 'video-posts-webcam-recorder' ),
			'directSave' => __( 'Save and publish when permitted', 'video-posts-webcam-recorder' ),
			'check' => __( 'Check the saved item', 'video-posts-webcam-recorder' ),
			'newItem' => __( 'Add another item', 'video-posts-webcam-recorder' ),
			'reviewNotice' => __( 'Review mode: accepting a recording retains it in Media Library. Choose Save draft to send it to the destination editor.', 'video-posts-webcam-recorder' ),
			'directNotice' => __( 'Direct mode: accepting a new recording saves it to this destination and may publish it when your native permissions allow. File uploads still require the save button.', 'video-posts-webcam-recorder' ),
			'waiting' => __( 'Working…', 'video-posts-webcam-recorder' ),
			'accepted' => __( 'Media retained. Review the title and destination, then save.', 'video-posts-webcam-recorder' ),
			'failed' => __( 'This action needs review. Check Media Library or the saved item before sending another copy.', 'video-posts-webcam-recorder' ),
			'changed' => __( 'The destination settings changed. Review the publication notice and choose the save button again.', 'video-posts-webcam-recorder' ),
			'locked' => __( 'This media already has a destination. Its first saved title, description and review mode are retained.', 'video-posts-webcam-recorder' ),
			'edit' => __( 'Edit details and access', 'video-posts-webcam-recorder' ),
			'view' => __( 'Preview item', 'video-posts-webcam-recorder' ),
			'published' => __( 'Published item', 'video-posts-webcam-recorder' ),
			'draft' => __( 'Draft saved for review', 'video-posts-webcam-recorder' ),
			'titleRequired' => __( 'Enter a title before saving this media.', 'video-posts-webcam-recorder' ),
			'missing' => __( 'Choose a file or accept a recording first.', 'video-posts-webcam-recorder' ),
			'format' => __( 'Use a permitted video, audio or image file up to the displayed upload limit.', 'video-posts-webcam-recorder' ),
			'empty' => __( 'No destination is available for this media type.', 'video-posts-webcam-recorder' ),
			'video' => __( 'Record video', 'video-posts-webcam-recorder' ),
			'audio' => __( 'Record audio', 'video-posts-webcam-recorder' ),
			'photo' => __( 'Webcam photo', 'video-posts-webcam-recorder' ),
			'screenshot' => __( 'Screenshot', 'video-posts-webcam-recorder' ),
			'screen' => __( 'Record screen', 'video-posts-webcam-recorder' ),
			'screen-microphone' => __( 'Record screen with microphone', 'video-posts-webcam-recorder' ),
		);
		$config = array( 'jobs' => array_map( array( __CLASS__, 'safe_job' ), array_values( array_filter( \VideoWhisper\Media\Jobs_V1::list_jobs( get_current_user_id() ), static function( $job ) { return 'intake' === $job['kind']; } ) ) ), 'privateReady' => (bool) Private_Origin::root(), 'privateToolsReady' => Private_Origin::tools(), 'readiness' => rest_url( 'videowhisper-recorder/v1/creator-readiness' ), 'providers' => $providers, 'modes' => \VWvideoPosts::browser_recorder_enabled_modes( \VWvideoPosts::getOptions() ), 'nonce' => wp_create_nonce( 'wp_rest' ), 'captureNonce' => wp_create_nonce( 'vw_creator_capture_' . get_current_blog_id() . '_' . get_current_user_id() ), 'upload' => rest_url( 'videowhisper-recorder/v1/creator-upload' ), 'prepare' => rest_url( 'videowhisper-recorder/v1/creator-prepare' ), 'finalize' => rest_url( 'videowhisper-recorder/v1/creator-finalize' ), 'job' => rest_url( 'videowhisper-recorder/v1/creator-job' ), 'jobRetry' => rest_url( 'videowhisper-recorder/v1/creator-job-retry' ), 'capture' => rest_url( 'videowhisper-recorder/v1/posts-upload' ), 'maxBytes' => min( self::MAX_BYTES, wp_max_upload_size() ), 'directPreview' => \VWvideoPosts::browser_recorder_direct_preview( '', \VWvideoPosts::getOptions() ), 'labels' => $labels );
		$html = '<section class="vw-creator-media" data-creator-media="' . esc_attr( wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) ) . '">';
		$html .= '<h3><i class="photo video icon" aria-hidden="true"></i>' . esc_html__( 'Add creator media', 'video-posts-webcam-recorder' ) . '</h3><p>' . esc_html__( 'Upload or record, review the media, then save it. Set its price and audience in the destination editor.', 'video-posts-webcam-recorder' ) . '</p>';
		$html .= '<p>' . esc_html__( 'Choose your file storage before uploading or accepting a recording. Existing files are not moved by this choice.', 'video-posts-webcam-recorder' ) . '</p>';
		/* translators: %1$s: maximum upload size such as 100 MB. */
		$html .= '<p>' . esc_html( sprintf( __( 'Maximum source size: %1$s. Originals are retained in the storage you select.', 'video-posts-webcam-recorder' ), size_format( $config['maxBytes'] ) ) ) . '</p><div class="vwcm-app"></div>';
		$html .= '<p><a href="' . esc_url( admin_url( 'upload.php' ) ) . '">' . esc_html__( 'Open Media Library', 'video-posts-webcam-recorder' ) . '</a></p></section>';
		return $html;
	}
}
