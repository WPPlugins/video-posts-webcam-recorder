<?php
/** Versioned, local asset-selection contract for optional recorder extensions. */
namespace VideoWhisper\Recorder;
if ( ! defined( 'ABSPATH' ) ) { exit; }

final class App_Assets {
 public static function select() {
  $base = plugin_dir_url( dirname( __FILE__ ) ) . 'recorder/';
  $folder = dirname( __DIR__ ) . '/recorder/';
  $defaults = array( 'script_url' => $base . 'videowhisper-recorder.browser.js', 'style_url' => $base . 'videowhisper-recorder.css', 'version' => (string) filemtime( $folder . 'videowhisper-recorder.browser.js' ) );
  $context = array( 'schema' => 1, 'app' => 'web-recorder', 'plugin' => 'video-posts-webcam-recorder', 'config_contract' => 1, 'script_runtime_contract' => 1 );
  /**
   * Select an installed, self-hosted compatible recorder app. No browser input selects assets.
   *
   * @param array $assets script_url, style_url and version. A replacement can opt into script_runtime=wordpress. Invalid replacements use the bundled app.
   * @param array $context Versioned app and owning-plugin identity; never credentials or user data.
   */
  $selected = apply_filters( 'videowhisper_recorder_app_assets_v1', $defaults, $context );
  if ( ! is_array( $selected ) || ! is_string( $selected['version'] ?? null ) || ! preg_match( '/\A[A-Za-z0-9._-]{1,100}\z/', $selected['version'] ) || ! self::local_url( $selected['script_url'] ?? null, $base ) || ! self::local_url( $selected['style_url'] ?? null, $base ) ) { $selected = $defaults; }
  $uses_wordpress = explode( '?', $selected['script_url'], 2 )[0] === $defaults['script_url'] || 'wordpress' === ( $selected['script_runtime'] ?? '' );
  return array(
   'assets' => array_intersect_key( $selected, $defaults ),
   'context' => $context,
   'script_dependencies' => $uses_wordpress ? array( 'wp-element', 'react-jsx-runtime' ) : array(),
  );
 }
 private static function local_url( $url, $base ) {
  if ( ! is_string( $url ) || strlen( $url ) > 4096 || str_contains( $url, chr( 0 ) ) ) { return false; }
  $p = wp_parse_url( $url );
  if ( ! is_array( $p ) || ! in_array( $p['scheme'] ?? '', array( 'https', 'http' ), true ) || empty( $p['host'] ) || isset( $p['user'] ) || isset( $p['pass'] ) || isset( $p['fragment'] ) ) { return false; }
  foreach ( array( $base, plugins_url(), content_url(), home_url(), site_url() ) as $origin ) {
   $o = wp_parse_url( $origin );
   if ( is_array( $o ) && strtolower( $p['scheme'] ) === strtolower( $o['scheme'] ?? '' ) && strtolower( $p['host'] ) === strtolower( $o['host'] ?? '' ) && (int) ( $p['port'] ?? ( 'https' === $p['scheme'] ? 443 : 80 ) ) === (int) ( $o['port'] ?? ( 'https' === ( $o['scheme'] ?? '' ) ? 443 : 80 ) ) ) { return true; }
  }
  return false;
 }
 public static function enqueued( $selection ) {
  /** Fires after the selected app has been enqueued; data follows the selection filter contract. */
  do_action( 'videowhisper_recorder_app_enqueued_v1', $selection['assets'], $selection['context'] );
 }
}
