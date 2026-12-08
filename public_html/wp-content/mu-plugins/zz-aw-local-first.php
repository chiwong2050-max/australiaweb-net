<?php
/* Plugin Name: Local-first welcome (t2628u). Client-side only: same HTML for everyone including Googlebot. No cookies, no IP lookup, no redirect. Undo: /root/bk/lang-first-20261111/SITE/UNDO.sh */
if ( ! defined( 'ABSPATH' ) ) exit;

function awlf_tag() {
	$js = ABSPATH . 'aw-local-first.js';
	if ( ! is_readable( $js ) ) return '';
	$v = (string) filemtime( $js );
	$base = untrailingslashit( home_url() );
	return '<link rel="preload" href="' . esc_url( $base . '/local-first/i18n.json' ) . '" as="fetch" crossorigin>' . "\n"
		. '<script id="aw-lf-js" src="' . esc_url( $base . '/aw-local-first.js?v=' . $v ) . '" defer></script>' . "\n";
}

function awlf_should() {
	if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) return false;
	$host = strtolower( preg_replace( '/^www\./', '', $_SERVER['HTTP_HOST'] ?? '' ) );
	$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	if ( $host === 'australiaweb.net' ) {
		return $path === '/' || $path === '' || strpos( $path, '/world/' ) === 0;
	}
	if ( $host === 'mentalhealthmusic.app' ) {
		return $path === '/' || $path === '' || strpos( $path, '/help/' ) === 0 || strpos( $path, '/near/' ) === 0;
	}
	return true;
}

$GLOBALS['awlf_done'] = false;
add_action( 'wp_head', function () {
	if ( ! awlf_should() || $GLOBALS['awlf_done'] ) return;
	$GLOBALS['awlf_done'] = true;
	echo awlf_tag();
}, 20 );

/* Templates that skip wp_head/wp_footer still get the tag (identical for every visitor). */
add_action( 'template_redirect', function () {
	if ( ! awlf_should() ) return;
	ob_start( function ( $h ) {
		if ( ! is_string( $h ) || strpos( $h, 'id="aw-lf-js"' ) !== false ) return $h;
		$tag = awlf_tag();
		if ( $tag === '' ) return $h;
		$p = stripos( $h, '</head>' );
		if ( $p !== false ) return substr( $h, 0, $p ) . $tag . substr( $h, $p );
		$p = strripos( $h, '</body>' );
		return $p !== false ? substr( $h, 0, $p ) . $tag . substr( $h, $p ) : $h;
	} );
}, 2 );
