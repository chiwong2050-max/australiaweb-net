<?php
/**
 * Plugin Name: GSC sitemap trim 2026-12-04
 * Description: Stop advertising MT, i18n and thin-hub sitemaps. Does not delete or noindex any pages. Does not touch the database.
 * Undo: /root/bk/traffic-fix-20261204/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'AW_GSC_SITEMAP_TRIM' ) ) {
	define( 'AW_GSC_SITEMAP_TRIM', true );
}

/**
 * Paths we no longer advertise: mt / i18n / hubs / landing sitemaps, including paged children
 * and wp-sitemap providers that only list thin hubs (grhubs, occhubs).
 */
function aw_gsc_trim_is_blocked_sitemap( $path ) {
	$path = strtolower( (string) $path );
	return (bool) preg_match(
		'#^/(?:'
		. 'mt-sitemap(?:-[a-z0-9-]+)?|'
		. 'i18n-sitemap(?:-[0-9]+)?|'
		. 'hubs-sitemap(?:-[0-9]+)?|'
		. 'landing-sitemap(?:-[0-9]+)?|'
		. 'wp-sitemap-(?:grhubs|occhubs)-[0-9]+'
		. ')\.xml$#',
		$path
	);
}

$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
if ( aw_gsc_trim_is_blocked_sitemap( $path ) ) {
	if ( function_exists( 'status_header' ) ) {
		status_header( 404 );
	} else {
		header( 'HTTP/1.1 404 Not Found' );
	}
	header( 'Content-Type: text/plain; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=300' );
	echo "This sitemap is no longer advertised.\n";
	exit;
}

/* Strip Sitemap: lines from dynamically generated robots.txt (after other plugins, incl. priority 1000). */
add_filter(
	'robots_txt',
	function ( $o ) {
		$lines = preg_split( "/\r\n|\n|\r/", (string) $o );
		$out   = array();
		foreach ( $lines as $line ) {
			if ( preg_match( '#^\s*Sitemap:\s+\S*(mt-sitemap|i18n-sitemap|hubs-sitemap|landing-sitemap)#i', $line ) ) {
				continue;
			}
			$out[] = $line;
		}
		return implode( "\n", $out );
	},
	1100
);

/* Keep thin hub providers out of the core wp-sitemap index. */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		if ( in_array( $name, array( 'grhubs', 'occhubs' ), true ) ) {
			return false;
		}
		return $provider;
	},
	999,
	2
);

/* Strip leftover hub / i18n / mt links injected into the WP or Rank Math sitemap index. */
$aw_gsc_strip_index = function ( $xml ) {
	if ( ! is_string( $xml ) || $xml === '' ) {
		return $xml;
	}
	return preg_replace(
		'#<sitemap>\s*<loc>[^<]*(?:hubs-sitemap|i18n-sitemap|mt-sitemap|landing-sitemap|wp-sitemap-(?:grhubs|occhubs)-)[^<]*</loc>.*?</sitemap>#s',
		'',
		$xml
	);
};
add_filter( 'rank_math/sitemap/index', $aw_gsc_strip_index, 999 );
add_action(
	'parse_request',
	function ( $wp ) use ( $aw_gsc_strip_index ) {
		if ( ( $wp->query_vars['sitemap'] ?? '' ) !== 'index' ) {
			return;
		}
		ob_start( $aw_gsc_strip_index );
	},
	0
);
