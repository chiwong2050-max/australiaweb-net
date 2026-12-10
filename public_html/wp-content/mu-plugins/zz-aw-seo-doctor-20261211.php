<?php
/* Plugin Name: AW SEO doctor 2026-12-11
   Purpose: two things, both from the nightly SEO check of 11 Dec 2026.

   1. Win the two near-miss searches (page 1, positions 5-20, so worth a real target):
        - /places/wa/applecross-art-framing-applecross/  "applecross art gallery"  (pos 7.9, 16 impr)
        - /world/ghana/type/mountain-peak/               "20 mountains in ghana and their location map" (pos 7.3, 11 impr)
      Each landing page already exists, so instead of making a new page we give it what the query needs:
      one unique <title>, one unique meta description, a matching H1 and one honest opening paragraph, all
      built from the page's own data (real place type / area / count). No keyword stuffing, no new pages.

   2. Fill in the basic head tags: when Rank Math has no meta description for an indexable singular page
      (place page, page, area or state archive), build one from the page's own data. A final safety net
      only adds a <meta name="description"> tag when the rendered page still has none, so an existing,
      good description is never duplicated or overwritten.

   Design, redirects, robots/noindex rules, sitemaps and ad code are all untouched.
   BreadcrumbList on both pages already comes from zz-aw-breadcrumbs.php (place + type), so nothing is added here.
   Undo: delete this file. Nothing else changes when it is removed. */
if ( ! defined( 'ABSPATH' ) ) exit;

/* Request path, query string stripped. */
function awsd_path() {
	static $p = null; if ( $p !== null ) return $p;
	return $p = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
}

/* The two near-miss targets. title/h1/desc/lead are hand-checked and unique. */
function awsd_targets() {
	return array(
		'/places/wa/applecross-art-framing-applecross/' => array(
			'title' => 'Applecross Art Framing: picture framing and art gallery, Applecross WA – Australia Web',
			'h1'    => 'Applecross Art Framing — framing and art gallery in Applecross, WA',
			'desc'  => 'Applecross Art Framing is a picture framing studio in Applecross, Perth. See art and framing places around Applecross, with a map and directions.',
			'lead'  => '<p class="awsd-lead">Applecross Art Framing is a picture framing studio in Applecross, in the inner southern suburbs of Perth. If you are after an art gallery or picture framing in Applecross, this page shows the art and framing places we list in and around the suburb, with their location, map and directions.</p>',
		),
		'/world/ghana/type/mountain-peak/'              => array(
			'title' => 'Mountains in Ghana and their location map – Australia Web',
			'h1'    => 'Mountains in Ghana and their location map',
			'desc'  => 'Mountains and peaks in Ghana with their location map. Browse the peaks by area, see where each one is and get directions, from open map data.',
			'lead'  => '<p class="awsd-lead">This page lists the mountains and peaks in Ghana with their location on the map, grouped by area, with directions to each one. Tap any peak to open its place page.</p>',
		),
	);
}
function awsd_current() {
	static $t = false; if ( $t !== false ) return $t;
	$m = awsd_targets(); $p = awsd_path();
	return $t = ( $m[ $p ] ?? null );
}

/* A meta description built from the page's own data (used only when nothing better exists). */
function awsd_auto() {
	if ( is_admin() || is_feed() || is_robots() || is_404() || is_search() || is_attachment() ) return '';

	if ( is_singular( 'aw_place' ) ) {
		$id = (int) get_the_ID(); if ( ! $id ) return '';
		$n  = html_entity_decode( get_the_title( $id ), ENT_QUOTES );
		$ty = wp_get_object_terms( $id, 'aw_type', array( 'fields' => 'names' ) );
		$ar = wp_get_object_terms( $id, 'aw_area', array( 'fields' => 'names' ) );
		$so = wp_get_object_terms( $id, 'aw_state' );
		$type  = ( $ty && ! is_wp_error( $ty ) && $ty[0] !== '' ) ? strtolower( html_entity_decode( $ty[0], ENT_QUOTES ) ) : 'place to visit';
		$area  = ( $ar && ! is_wp_error( $ar ) && $ar[0] !== '' ) ? html_entity_decode( $ar[0], ENT_QUOTES ) : '';
		$state = '';
		if ( $so && ! is_wp_error( $so ) ) $state = function_exists( 'awbc_state_name' ) ? awbc_state_name( $so[0] ) : html_entity_decode( $so[0]->name, ENT_QUOTES );
		$where = trim( implode( ', ', array_filter( array( $area, $state ) ) ) );
		return trim( $n . ' is a ' . $type . ( $where !== '' ? ' in ' . $where : '' ) . '. See where it is on the map, get directions and find places to visit nearby.' );
	}

	if ( is_singular( 'page' ) ) {
		$p = get_queried_object(); if ( ! $p ) return '';
		$body = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) get_post_field( 'post_content', $p ) ) ) );
		if ( $body !== '' ) {
			$s = mb_substr( $body, 0, 158 );
			if ( mb_strlen( $body ) > 158 ) { $cut = mb_strrpos( $s, ' ' ); if ( $cut && $cut > 100 ) $s = mb_substr( $s, 0, $cut ); $s = rtrim( $s, ' ,.;' ) . '…'; }
			return $s;
		}
		return html_entity_decode( get_the_title( $p ), ENT_QUOTES ) . ' — Australia Web.';
	}

	if ( is_tax( 'aw_area' ) || is_tax( 'aw_state' ) ) {
		$t = get_queried_object(); if ( ! ( $t instanceof WP_Term ) ) return '';
		$n = (int) $t->count;
		return html_entity_decode( $t->name, ENT_QUOTES ) . ': browse ' . number_format_i18n( $n ) . ' place' . ( 1 === $n ? '' : 's' ) . ' to visit on a map, with directions, on Australia Web.';
	}
	return '';
}

/* The description we would use for this request (target first, else the data-built one). */
function awsd_ready_desc() {
	static $d = false; if ( $d !== false ) return $d;
	$x = awsd_current(); if ( $x ) return $d = $x['desc'];
	return $d = awsd_auto();
}

/* ---------- 1. near-miss titles + descriptions ---------- */

foreach ( array( 'pre_get_document_title', 'rank_math/frontend/title' ) as $awsd_f ) {
	add_filter( $awsd_f, function ( $t ) {
		$x = awsd_current();
		return $x ? $x['title'] : $t;
	}, 200 );
}
add_filter( 'rank_math/frontend/description', function ( $d ) {
	$x = awsd_current();
	if ( $x ) return $x['desc'];
	if ( trim( (string) $d ) === '' ) { $a = awsd_auto(); if ( $a !== '' ) return $a; }
	return $d;
}, 200 );

/* ---------- 1. near-miss H1 + opening paragraph ---------- */

/* Type landing page: the archive title is the H1. */
add_filter( 'get_the_archive_title', function ( $t ) {
	$x = awsd_current();
	return ( $x && ! empty( $x['h1'] ) ) ? $x['h1'] : $t;
}, 200 );
/* Type landing page: one intro paragraph at the top of the list. */
add_action( 'loop_start', function ( $q ) {
	$x = awsd_current(); if ( ! $x || empty( $x['lead'] ) ) return;
	if ( ! ( $q instanceof WP_Query ) || ! $q->is_main_query() || ! $q->is_tax( 'aw_type' ) || is_paged() ) return;
	static $done = false; if ( $done ) return; $done = true;
	echo $x['lead'];
}, 20 );

/* Place landing page: the post title is the H1 (and the breadcrumb label, so both agree). */
add_filter( 'the_title', function ( $t, $id = 0 ) {
	$x = awsd_current(); if ( ! $x || empty( $x['h1'] ) || ! is_singular( 'aw_place' ) ) return $t;
	if ( $id && (int) $id !== (int) get_queried_object_id() ) return $t;
	return $x['h1'];
}, 200, 2 );
/* Place landing page: opening paragraph ahead of the quick-facts card, chips and map. */
add_filter( 'the_content', function ( $html ) {
	$x = awsd_current(); if ( ! $x || empty( $x['lead'] ) ) return $html;
	if ( ! is_singular( 'aw_place' ) || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) return $html;
	static $done = false; if ( $done ) return $html; $done = true;
	return $x['lead'] . $html;
}, 99 );

/* ---------- 2. guarantee a meta description tag exists ---------- */
add_action( 'template_redirect', function () {
	if ( is_admin() || is_feed() || is_robots() || is_404() || is_search() || ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'GET' ) return;
	$d = awsd_ready_desc(); if ( $d === '' ) return;
	ob_start( function ( $h ) use ( $d ) {
		if ( stripos( $h, '</head>' ) === false ) return $h;
		if ( preg_match( '#<meta[^>]+name=["\']description["\']#i', $h ) ) return $h; /* Rank Math already printed one */
		return preg_replace( '#</head>#i', '<meta name="description" content="' . esc_attr( $d ) . "\" />\n</head>", $h, 1 );
	} );
}, 5 );

add_action( 'wp_head', function () {
	if ( ! awsd_current() ) return;
	echo '<style id="awsd-css">.awsd-lead{margin:.6em 0 1em;max-width:80ch;font-size:16px;line-height:1.55}</style>' . "\n";
}, 22 );
