<?php
/**
 * Plugin Name: Local Aus Hardening
 * Description: Safe security wins: headers, no XML-RPC, no user enumeration, no version leaks. Kill switch: define('LAHD_OFF', true) in wp-config.php.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) || ( defined( 'LAHD_OFF' ) && LAHD_OFF ) ) { return; }
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter( 'xmlrpc_methods', '__return_empty_array' );
add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );
add_action( 'send_headers', function () {
	if ( headers_sent() ) { return; }
	header( 'X-Content-Type-Options: nosniff' );
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(self), payment=(), usb=(), geolocation=(self)' );
	if ( is_ssl() ) { header( 'Strict-Transport-Security: max-age=31536000' ); }
	header( "Content-Security-Policy-Report-Only: frame-ancestors 'self'; object-src 'none'; base-uri 'self'" );
} );
add_filter( 'rest_endpoints', function ( $e ) {
	if ( is_user_logged_in() ) { return $e; }
	foreach ( array_keys( $e ) as $r ) { if ( 0 === strpos( $r, '/wp/v2/users' ) ) { unset( $e[ $r ] ); } }
	return $e;
} );
add_action( 'template_redirect', function () {
	if ( ! is_user_logged_in() && ( isset( $_GET['author'] ) || is_author() ) ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; }
}, 1 );
add_filter( 'wp_sitemaps_add_provider', function ( $p, $n ) { return 'users' === $n ? false : $p; }, 10, 2 );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'style_loader_src', 'lahd_strip_ver', 99 );
add_filter( 'script_loader_src', 'lahd_strip_ver', 99 );
function lahd_strip_ver( $src ) {
	global $wp_version;
	if ( $src && false !== strpos( $src, 'ver=' . $wp_version ) ) { $src = remove_query_arg( 'ver', $src ); }
	return $src;
}
add_filter( 'login_errors', function () { return 'Login details are incorrect.'; } );
/* File editing: add define('DISALLOW_FILE_EDIT', true); to wp-config.php (cannot be set reliably from a plugin). */
add_action( 'admin_notices', function () {
	if ( current_user_can( 'manage_options' ) && ! defined( 'DISALLOW_FILE_EDIT' ) ) { echo '<div class="notice notice-warning"><p>Local Aus Hardening: add <code>define( \'DISALLOW_FILE_EDIT\', true );</code> to wp-config.php.</p></div>'; }
} );
