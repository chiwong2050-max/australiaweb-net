<?php
/* Plugin Name: Free MT listing translations (free-mt-20261120)
 * Serves /<lang>/<listing-path> from private/i18n-mt/<lang>/<sha1(path)>.html.gz, built by /root/free-mt/fmt.py
 * (local Argos/OPUS-MT models on our own server, no paid API, no AI credit). Only rich listings (rx_score thin=0).
 * When no MT file exists it does nothing, so the existing translation systems (zz-awi18n etc.) work exactly as before.
 * English listing pages get reciprocal hreflang from postmeta _fmt_langs. Per-language sitemaps: /mt-sitemap.xml
 * Undo: /root/bk/free-mt-20261120/UNDO.sh (or delete this file). */
if ( ! defined( 'ABSPATH' ) ) exit;
function fmt_dir() { return dirname( ABSPATH ) . '/private/i18n-mt'; }
function fmt_cfg() { static $c = null; if ( null === $c ) { $f = fmt_dir() . '/config.json'; $c = is_readable( $f ) ? json_decode( file_get_contents( $f ), true ) : array(); if ( ! is_array( $c ) ) $c = array(); } return $c; }
function fmt_names() { return array( 'fr' => 'Français', 'de' => 'Deutsch', 'es' => 'Español', 'ja' => '日本語', 'zh' => '中文(简体)', 'zh-hant' => '中文(繁體)', 'ko' => '한국어', 'it' => 'Italiano', 'pt' => 'Português', 'nl' => 'Nederlands', 'ru' => 'Русский', 'ar' => 'العربية', 'vi' => 'Tiếng Việt', 'id' => 'Bahasa Indonesia', 'hi' => 'हिन्दी', 'th' => 'ไทย', 'ms' => 'Bahasa Melayu', 'tl' => 'Tagalog', 'el' => 'Ελληνικά', 'tr' => 'Türkçe', 'pl' => 'Polski' ); }
function fmt_hl( $l ) { $x = array( 'zh' => 'zh-Hans', 'zh-hant' => 'zh-Hant' ); return $x[ $l ] ?? $l; }
( function () {
	$m = $_SERVER['REQUEST_METHOD'] ?? 'GET'; if ( 'GET' !== $m && 'HEAD' !== $m ) return;
	$c = fmt_cfg(); if ( empty( $c['langs'] ) ) return;
	$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ); $host = 'https://' . preg_replace( '#[^a-z0-9.-]#', '', strtolower( $_SERVER['HTTP_HOST'] ?? '' ) );
	if ( preg_match( '#^/mt-sitemap(?:-([a-z-]+)-(\d+))?\.xml$#', $path, $sm ) ) {
		$per = 10000; header( 'Content-Type: application/xml; charset=UTF-8' ); header( 'Cache-Control: public, max-age=3600' ); header( 'X-Robots-Tag: noindex' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		if ( empty( $sm[1] ) ) {
			echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			foreach ( $c['langs'] as $l ) { $f = fmt_dir() . "/$l/index.txt"; if ( ! is_readable( $f ) ) continue; $n = count( array_unique( file( $f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) ) );
				for ( $i = 1; $i <= (int) ceil( $n / $per ); $i++ ) echo '<sitemap><loc>' . htmlspecialchars( "$host/mt-sitemap-$l-$i.xml" ) . "</loc></sitemap>\n"; }
			echo '</sitemapindex>'; exit;
		}
		$l = $sm[1]; $pg = max( 1, (int) $sm[2] ); if ( ! in_array( $l, $c['langs'], true ) ) { status_header( 404 ); exit; }
		$f = fmt_dir() . "/$l/index.txt"; $ps = is_readable( $f ) ? array_values( array_unique( file( $f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES ) ) ) : array();
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( array_slice( $ps, ( $pg - 1 ) * $per, $per ) as $p ) {
			$h = sha1( rawurldecode( $p ) ); if ( ! is_readable( fmt_dir() . "/$l/$h.html.gz" ) ) continue;
			$alt = '<xhtml:link rel="alternate" hreflang="' . htmlspecialchars( $c['hl_en'] ?? 'en' ) . '" href="' . htmlspecialchars( $host . $p ) . '"/>';
			foreach ( $c['langs'] as $l2 ) if ( is_readable( fmt_dir() . "/$l2/$h.html.gz" ) ) $alt .= '<xhtml:link rel="alternate" hreflang="' . fmt_hl( $l2 ) . '" href="' . htmlspecialchars( "$host/$l2$p" ) . '"/>';
			$alt .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . htmlspecialchars( $host . $p ) . '"/>';
			echo '<url><loc>' . htmlspecialchars( "$host/$l$p" ) . "</loc>$alt</url>\n";
		}
		echo '</urlset>'; exit;
	}
	if ( ! preg_match( '#^/([a-z]{2}(?:-hant)?)(/.+)$#', $path, $x ) ) return;
	$l = $x[1]; $p = $x[2]; if ( ! in_array( $l, $c['langs'], true ) ) return;
	$f = fmt_dir() . "/$l/" . sha1( rawurldecode( $p ) ) . '.html.gz';
	if ( ! is_readable( $f ) ) { if ( ! empty( $c['fallback302'] ) ) { header( 'Location: ' . $host . $p, true, 302 ); exit; } return; }
	$h = gzdecode( (string) file_get_contents( $f ) ); if ( false === $h || '' === $h ) return;
	status_header( 200 ); header( 'Content-Type: text/html; charset=UTF-8' ); header( 'Content-Language: ' . fmt_hl( $l ) ); header( 'Cache-Control: public, max-age=3600' ); header( 'X-FMT: 1' );
	if ( 'HEAD' !== $m ) echo $h; exit;
} )();
function fmt_langs_for( $id ) {
	$v = (string) get_post_meta( $id, '_fmt_langs', true ); if ( '' === $v ) return array();
	$ls = array_filter( explode( ',', explode( '|', $v )[0] ) ); $c = fmt_cfg(); $p = wp_make_link_relative( get_permalink( $id ) ); $ok = array();
	$chk = is_dir( fmt_dir() );  /* on the worker (no MT files) trust the meta */
	foreach ( $ls as $l ) if ( in_array( $l, $c['langs'] ?? array(), true ) && ( ! $chk || is_readable( fmt_dir() . "/$l/" . sha1( rawurldecode( $p ) ) . '.html.gz' ) ) ) $ok[] = $l;
	return $ok;
}
add_action( 'wp_head', function () {
	$c = fmt_cfg(); if ( empty( $c['pt'] ) || ! is_singular( $c['pt'] ) ) return;
	$id = get_queried_object_id(); $ls = fmt_langs_for( $id ); if ( ! $ls ) return;
	$u = get_permalink( $id ); $p = wp_make_link_relative( $u ); $base = home_url();
	printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n", esc_attr( $c['hl_en'] ?? 'en' ), esc_url( $u ) );
	foreach ( $ls as $l ) printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n", esc_attr( fmt_hl( $l ) ), esc_url( $base . '/' . $l . $p ) );
	printf( "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n", esc_url( $u ) );
}, 3 );
add_action( 'wp_footer', function () {
	$c = fmt_cfg(); if ( empty( $c['pt'] ) || ! is_singular( $c['pt'] ) ) return;
	$id = get_queried_object_id(); $ls = fmt_langs_for( $id ); if ( ! $ls ) return; $p = wp_make_link_relative( get_permalink( $id ) ); $n = fmt_names(); $a = array();
	foreach ( $ls as $l ) $a[] = '<a href="' . esc_url( home_url( '/' . $l . $p ) ) . '" hreflang="' . esc_attr( fmt_hl( $l ) ) . '" lang="' . esc_attr( fmt_hl( $l ) ) . '">' . esc_html( $n[ $l ] ?? $l ) . '</a>';
	echo '<div class="fmt-langs" translate="no" style="text-align:center;font:13px/1.6 system-ui,sans-serif;padding:8px 12px;opacity:.85">🌐 ' . implode( ' · ', $a ) . ' <small>(machine translated)</small></div>';
}, 50 );
add_filter( 'robots_txt', function ( $o ) { $c = fmt_cfg(); if ( empty( $c['langs'] ) ) return $o; $has = false; foreach ( $c['langs'] as $l ) { $f = fmt_dir() . "/$l/index.txt"; if ( is_readable( $f ) && filesize( $f ) > 0 ) { $has = true; break; } } return $has ? $o . "\nSitemap: " . home_url( '/mt-sitemap.xml' ) . "\n" : $o; }, 100 );
