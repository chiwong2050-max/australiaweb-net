<?php
/* Plugin Name: catx sitemap fix (2026-11-01). Sitemap indexes listed child sitemaps that came out empty (404) because thin/noindex
 * listings are dropped after paging. This makes paging skip them in SQL (Rank Math) and makes the core index page count use the
 * real filtered query, so every listed child sitemap has URLs. Indexable pages are unchanged. Undo: delete this file. */
if ( ! defined( 'ABSPATH' ) ) exit;
function cxsm_pts() { $p = array(); if ( function_exists( 'lutn_cfg' ) ) $p = (array) ( lutn_cfg()['pt'] ?? array() ); if ( function_exists( 'rx_pt' ) ) $p[] = rx_pt(); return array_unique( $p ); }
/* Rank Math (localaus): exclude thin posts in the SQL used for both count and paging */
function cxsm_where( $w, $pt ) {
	global $wpdb; if ( ! is_string( $pt ) || ! in_array( $pt, cxsm_pts(), true ) ) return $w;
	if ( function_exists( 'lutn_cfg' ) ) $w .= " AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} cxt WHERE cxt.post_id=p.ID AND cxt.meta_key='_lu_thin' AND cxt.meta_value='1')";
	if ( function_exists( 'rx_ok' ) && rx_ok() ) $w .= " AND NOT EXISTS (SELECT 1 FROM {$wpdb->prefix}rx_score cxr WHERE cxr.id=p.ID AND cxr.thin=1)";
	if ( function_exists( 'tg_data' ) ) { $x = array_map( 'intval', (array) ( tg_data()['thin_ids'] ?? array() ) ); if ( $x ) $w .= ' AND p.ID NOT IN (' . implode( ',', $x ) . ')'; }
	return $w;
}
add_filter( 'rank_math/sitemap/post_count/where', 'cxsm_where', 50, 2 );
add_filter( 'rank_math/sitemap/get_posts/where', 'cxsm_where', 50, 2 );
/* Rank Math: drop a taxonomy sitemap from the index when none of its terms would be listed */
add_filter( 'rank_math/sitemap/index/entry', function ( $item, $type, $name = '' ) {
	if ( 'term' !== $type || ! $item || ! $name ) return $item;
	$k = 'cxsm_tax_' . $name; $ok = get_transient( $k );
	if ( false === $ok ) { $ok = 'n'; $terms = get_terms( array( 'taxonomy' => $name, 'hide_empty' => true, 'number' => 0 ) );
		if ( is_array( $terms ) ) foreach ( $terms as $t ) { if ( function_exists( 'tg_term_thin' ) && tg_term_thin( $t ) ) continue;
			if ( false !== apply_filters( 'rank_math/sitemap/entry', array( 'loc' => get_term_link( $t ) ), 'term', $t ) ) { $ok = 'y'; break; } }
		set_transient( $k, $ok, 6 * HOUR_IN_SECONDS ); }
	return 'y' === $ok ? $item : false;
}, 50, 3 );
/* Core sitemaps (ourfaith): page count from the real filtered query */
add_filter( 'wp_sitemaps_posts_pre_max_num_pages', function ( $n, $pt ) {
	if ( ! in_array( $pt, cxsm_pts(), true ) ) return $n;
	$k = 'cxsm_n_' . $pt; $c = get_transient( $k );
	if ( false === $c ) { $a = apply_filters( 'wp_sitemaps_posts_query_args', array( 'orderby' => 'ID', 'order' => 'ASC', 'post_type' => $pt, 'posts_per_page' => wp_sitemaps_get_max_urls( 'post' ), 'post_status' => array( 'publish' ), 'no_found_rows' => true, 'update_post_term_cache' => false, 'update_post_meta_cache' => false ), $pt );
		$a['posts_per_page'] = 1; $a['no_found_rows'] = false; $a['fields'] = 'ids'; $q = new WP_Query( $a ); $c = (int) $q->found_posts; set_transient( $k, $c, 6 * HOUR_IN_SECONDS ); }
	return max( 1, (int) ceil( $c / wp_sitemaps_get_max_urls( 'post' ) ) );
}, 50, 2 );
