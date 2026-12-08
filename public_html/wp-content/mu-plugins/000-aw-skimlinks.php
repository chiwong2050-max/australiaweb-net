<?php
/**
 * Plugin Name: Skimlinks (australiaweb.net only)
 * Description: Sitewide Skimlinks snippet once, just before </body>. Does not change AdSense.
 * Added: 2026-11-15. Undo: /root/bk/skimlinks-aw-20261115/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function zz_aw_skimlinks_host_ok() {
	$host = strtolower( (string) ( $_SERVER['HTTP_HOST'] ?? '' ) );
	$host = preg_replace( '/:\d+$/', '', $host );
	$host = preg_replace( '/^www\./', '', $host );
	return 'australiaweb.net' === $host;
}

function zz_aw_skimlinks_tag() {
	return '<script type="text/javascript" src="https://s.skimresources.com/js/312962X1801610.skimlinks.js"></script>';
}

function zz_aw_skimlinks_skip() {
	if ( ! zz_aw_skimlinks_host_ok() ) {
		return true;
	}
	if ( PHP_SAPI === 'cli' || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return true;
	}
	if ( defined( 'WP_ADMIN' ) && WP_ADMIN ) {
		return true;
	}
	$uri = (string) ( $_SERVER['REQUEST_URI'] ?? '' );
	if ( preg_match( '#^/wp-admin(/|$)#', (string) parse_url( $uri, PHP_URL_PATH ) ) ) {
		return true;
	}
	if ( false !== strpos( $uri, 'admin-ajax.php' ) || false !== strpos( $uri, '/wp-json/' ) || false !== strpos( $uri, '/wp-cron.php' ) ) {
		return true;
	}
	if ( ! empty( $_SERVER['HTTP_X_REQUESTED_WITH'] ) ) {
		return true;
	}
	return false;
}

function zz_aw_skimlinks_inject( $html ) {
	if ( ! is_string( $html ) || $html === '' ) {
		return $html;
	}
	if ( ! empty( $GLOBALS['zz_aw_skimlinks_done'] ) || strpos( $html, '312962X1801610.skimlinks.js' ) !== false ) {
		return $html;
	}
	foreach ( headers_list() as $h ) {
		if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'text/html' ) ) {
			return $html;
		}
	}
	// Avoid injecting into JSON/XML/partials that still mention </body> rarely; require an HTML document.
	$head = substr( $html, 0, 800 );
	if ( false === stripos( $head, '<html' ) && false === stripos( $html, '<html' ) ) {
		return $html;
	}
	$pos = strripos( $html, '</body>' );
	if ( false === $pos ) {
		return $html;
	}
	$GLOBALS['zz_aw_skimlinks_done'] = 1;
	return substr( $html, 0, $pos ) . zz_aw_skimlinks_tag() . "\n" . substr( $html, $pos );
}

if ( ! zz_aw_skimlinks_skip() ) {
	// Start immediately so custom early-exit pages (i18n static HTML, hubcache HIT) still get one tag.
	ob_start( 'zz_aw_skimlinks_inject' );
}

add_action(
	'wp_footer',
	function () {
		if ( zz_aw_skimlinks_skip() || is_admin() ) {
			return;
		}
		if ( ! empty( $GLOBALS['zz_aw_skimlinks_done'] ) ) {
			return;
		}
		$GLOBALS['zz_aw_skimlinks_done'] = 1;
		echo zz_aw_skimlinks_tag() . "\n";
	},
	99
);
