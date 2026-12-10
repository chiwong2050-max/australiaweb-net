<?php
/* Plugin Name: AW route pages — "Other road trips" links (2026-12-10)
   Why: the road-trip route pages under /travel-road-trips/routes-2/<route>/ are thin and get no internal links,
   so Google has little reason to rank them (and was showing the /es/ copy instead of the English one).
   This appends a small "Other road trips" list of the real sibling route pages to each route page.
   Only real, published sibling pages are listed and the block is hidden when there are none (never an empty box).
   Server-rendered and cached by the WP object cache; the cheap path check keeps it off every other page.
   Undo: delete this file (the page and its content are untouched). */
if ( ! defined( 'ABSPATH' ) ) exit;

/* Cheap guard: only true on a route page path, so no DB work runs on normal pages. */
function awrt_is_route() {
	static $r = null;
	if ( $r !== null ) return $r;
	$p = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	$r = is_page() && (bool) preg_match( '#^/travel-road-trips/routes-2/[^/]+/#', $p );
	return $r;
}

/* Sibling route pages (children of the routes-2 hub). Static per request; small set. */
function awrt_siblings() {
	static $s = null;
	if ( $s !== null ) return $s;
	$s = array();
	$hub = get_page_by_path( 'travel-road-trips/routes-2' );
	if ( ! $hub ) return $s;
	$ids = get_posts( array(
		'post_type'      => 'page',
		'post_parent'    => $hub->ID,
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'fields'         => 'ids',
		'orderby'        => 'menu_order title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
	foreach ( $ids as $id ) $s[ $id ] = get_the_title( $id );
	return $s;
}

add_filter( 'the_content', function ( $h ) {
	if ( ! awrt_is_route() || ! in_the_loop() || ! is_main_query() || doing_filter( 'get_the_excerpt' ) ) return $h;
	$cur = get_the_ID();
	$sib = awrt_siblings();
	if ( count( $sib ) < 2 ) return $h;
	$o = '<section class="awrt"><h2>Other road trips</h2><ul>';
	foreach ( $sib as $id => $t ) {
		if ( (int) $id === (int) $cur ) continue;
		$o .= '<li><a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( $t ) . '</a></li>';
	}
	$o .= '</ul></section>';
	return $h . $o;
}, 25 );

add_action( 'wp_head', function () {
	if ( ! awrt_is_route() ) return;
	echo '<style id="awrt-css">.awrt{margin:22px 0}.awrt h2{font-size:20px;margin:0 0 8px}.awrt ul{margin:0;padding:0;list-style:none;display:flex;flex-wrap:wrap;gap:8px}.awrt li a{display:inline-block;border:1.5px solid #006B32;color:#006B32;border-radius:999px;padding:6px 12px;text-decoration:none;font-weight:600}</style>';
} );
