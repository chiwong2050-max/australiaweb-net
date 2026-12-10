<?php
/* Plugin Name: Real-URL translations (t967/t971). aw-i18n404-20261107 serve-orphan+zh-redirect. Undo: /root/bk/aw-i18n404-20261107/UNDO.sh
 * Serves /<lang>/<path> from private/i18n (built by /root/i18n-aw-as/build.py),
 * adds hreflang + language links on English pages, /i18n-sitemap.xml. Undo: delete this file (see /root/bk/aw-as-i18n-20261031/UNDO.sh). */
if ( ! defined( 'ABSPATH' ) ) exit;
function awi18n_man() { static $m = null; if ( null === $m ) { $f = dirname( ABSPATH ) . '/private/i18n/manifest.json'; $m = is_readable( $f ) ? json_decode( file_get_contents( $f ), true ) : array(); if ( ! is_array( $m ) ) $m = array(); } return $m; }
function awi18n_hl( $l ) { $x = array( 'zh' => 'zh-Hans', 'zh-hant' => 'zh-Hant' ); return $x[ $l ] ?? $l; }
( function () {
	$uri = $_SERVER['REQUEST_URI'] ?? '/'; $path = (string) parse_url( $uri, PHP_URL_PATH );
	if ( ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) !== 'GET' && ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'HEAD' ) return;
	$m = awi18n_man(); if ( empty( $m['pages'] ) ) return; $host = 'https://' . preg_replace( '#[^a-z0-9.-]#', '', strtolower( $_SERVER['HTTP_HOST'] ?? '' ) );
	if ( preg_match( '#^/i18n-sitemap(?:-(\d+))?\.xml$#', $path, $smx ) ) { /* aw-places-full-20261107: paged when >20k URLs */
		$smn = isset( $smx[1] ) ? (int) $smx[1] : 0; $tot = 0; foreach ( $m['pages'] as $i ) if ( ! empty( $i['index'] ) ) $tot += count( $i['langs'] ?? array() ); $per = 20000;
		if ( 0 === $smn && $tot > $per ) { header( 'Content-Type: application/xml; charset=UTF-8' ); header( 'Cache-Control: public, max-age=3600' );
			echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
			for ( $n = 1; $n <= (int) ceil( $tot / $per ); $n++ ) echo '<sitemap><loc>' . htmlspecialchars( "$host/i18n-sitemap-$n.xml" ) . "</loc></sitemap>\n";
			echo '</sitemapindex>'; exit; }
		$k = 0; $lo = $smn ? ( $smn - 1 ) * $per : 0; $hi = $smn ? $lo + $per : PHP_INT_MAX;
		header( 'Content-Type: application/xml; charset=UTF-8' ); header( 'Cache-Control: public, max-age=3600' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
		foreach ( $m['pages'] as $p => $i ) { if ( empty( $i['index'] ) || empty( $i['langs'] ) ) continue;
			$alt = '<xhtml:link rel="alternate" hreflang="en-AU" href="' . htmlspecialchars( $host . $p ) . '"/>';
			foreach ( $i['langs'] as $l ) $alt .= '<xhtml:link rel="alternate" hreflang="' . awi18n_hl( $l ) . '" href="' . htmlspecialchars( "$host/$l$p" ) . '"/>';
			$alt .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . htmlspecialchars( $host . $p ) . '"/>';
			foreach ( $i['langs'] as $l ) { $k++; if ( $k <= $lo || $k > $hi ) continue; echo '<url><loc>' . htmlspecialchars( "$host/$l$p" ) . "</loc>$alt</url>\n"; } }
		echo '</urlset>'; exit;
	}
	if ( ! preg_match( '#^/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl|el|pa|ne|ur|fa|tr|ta|pl|ru|uk|sw|bn|mr|te|he|ro|ha|am|yo|my|az|uz|zu|so|km|si|hu|cs|sv|sr|kk|hy|bg|da|fi|no|sk|hr|ka|lt|lv)(/.*)$#', $path, $x ) ) return;
	$l = $x[1]; $p = $x[2]; if ( ! in_array( $l, $m['langs'] ?? array(), true ) ) return;
	/* aw-i18n404-20261107: serve static HTML if present even when nightly manifest dropped the path (builder 429). */
	$f = dirname( ABSPATH ) . "/private/i18n/$l/" . sha1( $p ) . '.html';
	if ( ! is_readable( $f ) ) {
		/* aw-geo-20261111: same 302 as the later is_404 template_redirect, but before the main query. Undo: /root/bk/aw-geo-20261111/UNDO.sh */
		header( 'Location: ' . $host . $p, true, 302 );
		exit;
	}
	status_header( 200 ); header( 'Content-Type: text/html; charset=UTF-8' ); header( 'Content-Language: ' . awi18n_hl( $l ) ); header( 'Cache-Control: public, max-age=600' );
	if ( empty( $m['pages'][ $p ]['index'] ) ) header( 'X-Robots-Tag: noindex, follow' );
	$h = file_get_contents( $f ); $ok = ! empty( $m['pages'][ $p ]['langs'] ) ? $m['pages'][ $p ]['langs'] : array( $l );
	$h = preg_replace_callback( '#<link href="[^"]*" hreflang="([A-Za-z-]+)" rel="alternate"/>\n?#', function ( $x ) use ( $ok ) { $c = strtolower( $x[1] ); $c = 'zh-hans' === $c ? 'zh' : $c; return ( in_array( $c, array( 'en-au', 'x-default' ), true ) || in_array( $c, $ok, true ) ) ? $x[0] : ''; }, $h );
	$h = preg_replace_callback( '#<a href="/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl|el|pa|ne|ur|fa|tr|ta|pl|ru|uk|sw|bn|mr|te|he|ro|ha|am|yo|my|az|uz|zu|so|km|si|hu|cs|sv|sr|kk|hy|bg|da|fi|no|sk|hr|ka|lt|lv)(/[^"]*)" hreflang="[^"]*" lang="[^"]*"( style="[^"]*")?>[^<]*</a>( · )?#', function ( $x ) use ( $ok ) { return in_array( $x[1], $ok, true ) ? $x[0] : ''; }, $h );
	/* 2026-12-10 aw-gsc-i18n-canonical: the static HTML is a copy of the English page, so it shipped with the
	   ENGLISH canonical, which is why Google kept showing our /es/ (Spanish) route pages to English searchers
	   (Stuart Highway: 2,779 impressions, 0 clicks). Rebuild the head for the served language: self-canonical,
	   hreflang en + en-AU + every real translation + x-default -> English, and the language title/meta.
	   Function lives in zz-aw-hreflang-titles-20261204.php (loads earlier). Undo: delete this block. */
	if ( function_exists( 'aw_gsc_fix_i18n_html' ) ) { $h = aw_gsc_fix_i18n_html( $h, $l, $p, $host ); }
	/* awlc multilingual listen inject — Undo: /root/bk/listen-ml-20261107/UNDO.sh
	 * Only shows Listen when a matching-language MP3 exists (skipped langs = no file = no button).
	 * Script marked noptimize so Autoptimize cannot rewrite it. */
	$awlc_btn = '';
	$awlc_idx_f = ABSPATH . 'aw-static/listen/path-index.json';
	if ( is_readable( $awlc_idx_f ) ) {
		$awlc_idx = json_decode( file_get_contents( $awlc_idx_f ), true );
		if ( is_array( $awlc_idx ) && ! empty( $awlc_idx[ $p ] ) ) {
			$aw = $awlc_idx[ $p ];
			$stem = ( ( $aw['kind'] ?? '' ) === 'area' ? 'area-' : 'place-' ) . (int) ( $aw['id'] ?? 0 );
			$stem_l = $stem . '.' . $l;
			$mp3 = ABSPATH . 'aw-static/listen/' . $stem_l . '.mp3';
			$meta = ABSPATH . 'aw-static/listen/' . $stem_l . '.json';
			if ( is_readable( $mp3 ) ) {
				$url = $host . '/aw-static/listen/' . $stem_l . '.mp3';
				$dur = '';
				if ( is_readable( $meta ) ) {
					$j = json_decode( file_get_contents( $meta ), true );
					if ( ! empty( $j['duration_s'] ) ) $dur = ' · ' . htmlspecialchars( gmdate( 'i:s', (int) $j['duration_s'] ) );
				}
				$awlc_btn = '<div class="awlc-listen" data-awlc-listen="1" data-lang="' . htmlspecialchars( $l ) . '" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 12px;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc">'
					. '<button type="button" class="awlc-play" data-src="' . htmlspecialchars( $url ) . '" aria-label="Listen" style="appearance:none;border:0;background:#0f766e;color:#fff;font-weight:600;border-radius:8px;padding:8px 14px;cursor:pointer">Listen</button>'
					. '<span style="font-size:.9em;opacity:.85">Spoken summary' . $dur . '</span>'
					. '<audio preload="none" controls playsinline style="display:none"></audio></div>'
					. '<!--noptimize--><script id="awlc-lazy" data-noptimize="1">(function(){if(window.__awlcListen)return;window.__awlcListen=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".awlc-play");if(!b)return;var wrap=b.closest(".awlc-listen");var a=wrap&&wrap.querySelector("audio");if(!a)return;e.preventDefault();e.stopPropagation();var src=b.getAttribute("data-src");if(!src)return;if(a.getAttribute("src")!==src){a.setAttribute("src",src);a.src=src;}a.style.display="block";a.setAttribute("controls","controls");document.querySelectorAll("audio").forEach(function(x){if(x!==a){try{x.pause()}catch(err){}}});var p=a.play();if(p&&p.catch)p.catch(function(err){console.warn("awlc play failed",err);});},true);})();</script><!--/noptimize-->';
			}
		}
	}
	if ( $awlc_btn !== '' ) {
		if ( preg_match( '/<body[^>]*>/i', $h, $bm, PREG_OFFSET_CAPTURE ) ) {
			$pos = $bm[0][1] + strlen( $bm[0][0] );
			$h = substr( $h, 0, $pos ) . $awlc_btn . substr( $h, $pos );
		} else {
			$h = $awlc_btn . $h;
		}
	}
		echo $h; exit;
} )();
/* Unbuilt /<lang>/ path that would 404: send to the English page. */
add_action( 'template_redirect', function () {
	if ( ! is_404() ) return; $path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	/* aw-i18n404-20261107: include zh so unbuilt Chinese URLs redirect to English instead of WP Oops. */
	if ( preg_match( '#^/(zh|zh-hant|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl|el|pa|ne|ur|fa|tr|ta|pl|ru|uk|sw|bn|mr|te|he|ro|ha|am|yo|my|az|uz|zu|so|km|si|hu|cs|sv|sr|kk|hy|bg|da|fi|no|sk|hr|ka|lt|lv)(/.*)$#', $path, $x ) && in_array( $x[1], awi18n_man()['langs'] ?? array(), true ) ) { wp_safe_redirect( home_url( $x[2] ), 302 ); exit; }
}, 1 );
function awi18n_cur() { $m = awi18n_man(); $p = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ); return ( isset( $m['pages'][ $p ] ) && ! empty( $m['pages'][ $p ]['langs'] ) ) ? array( $p, $m['pages'][ $p ] ) : null; }
add_action( 'wp_head', function () {
	$c = awi18n_cur(); if ( ! $c || empty( $c[1]['index'] ) || is_paged() || ! empty( $_GET ) ) return; list( $p, $i ) = $c;
	printf( "<link rel=\"alternate\" hreflang=\"en-AU\" href=\"%s\" />\n", esc_url( home_url( $p ) ) );
	foreach ( $i['langs'] as $l ) printf( "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n", awi18n_hl( $l ), esc_url( home_url( "/$l$p" ) ) );
	printf( "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n", esc_url( home_url( $p ) ) );
}, 2 );
add_action( 'wp_footer', function () {
	$c = awi18n_cur(); if ( ! $c ) return; list( $p, $i ) = $c;
	$n = array( 'zh' => '中文(简体)', 'zh-hant' => '中文(繁體)', 'ja' => '日本語', 'ko' => '한국어', 'de' => 'Deutsch', 'fr' => 'Français', 'es' => 'Español', 'id' => 'Bahasa Indonesia', 'vi' => 'Tiếng Việt', 'hi' => 'हिन्दी', 'th' => 'ไทย', 'ms' => 'Bahasa Melayu', 'it' => 'Italiano', 'nl' => 'Nederlands', 'pt' => 'Português', 'ar' => 'العربية', 'tl' => 'Filipino', 'el' => 'Ελληνικά', 'pa' => 'ਪੰਜਾਬੀ', 'ne' => 'नेपाली', 'ur' => 'اردو', 'fa' => 'فارسی', 'tr' => 'Türkçe', 'ta' => 'தமிழ்', 'pl' => 'Polski', 'ru' => 'Русский', 'uk' => 'Українська', 'sw' => 'Kiswahili', 'bn' => 'বাংলা', 'mr' => 'मराठी', 'te' => 'తెలుగు', 'he' => 'עברית', 'ro' => 'Română', 'ha' => 'Hausa', 'am' => 'አማርኛ', 'yo' => 'Yorùbá', 'my' => 'မြန်မာ', 'az' => 'Azərbaycan dili', 'uz' => 'Oʻzbekcha', 'zu' => 'isiZulu', 'so' => 'Soomaali', 'km' => 'ខ្មែរ', 'si' => 'සිංහල', 'hu' => 'Magyar', 'cs' => 'Čeština', 'sv' => 'Svenska', 'sr' => 'Српски', 'kk' => 'Қазақ тілі', 'hy' => 'Հայերեն', 'bg' => 'Български', 'da' => 'Dansk', 'fi' => 'Suomi', 'no' => 'Norsk', 'sk' => 'Slovenčina', 'hr' => 'Hrvatski', 'ka' => 'ქართული', 'lt' => 'Lietuvių', 'lv' => 'Latviešu' ); $o = array();
	foreach ( $i['langs'] as $l ) $o[] = '<a href="' . esc_url( home_url( "/$l$p" ) ) . '" hreflang="' . awi18n_hl( $l ) . '" lang="' . awi18n_hl( $l ) . '">' . $n[ $l ] . '</a>';
	echo '<p class="awi18n-foot" translate="no" style="text-align:center;font-size:.9em;margin:10px auto 80px;max-width:900px;padding:0 10px">🌐 ' . implode( ' · ', $o ) . '</p>';
}, 6 );
add_filter( 'robots_txt', function ( $o ) { return $o . "\nSitemap: " . home_url( '/i18n-sitemap.xml' ) . "\n"; }, 99 );

