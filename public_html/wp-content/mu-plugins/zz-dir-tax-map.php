<?php
/**
 * Plugin Name: Directory form tax map + publish cache purge (submitfix-20261123)
 * Description: Saves Directorist categories posted as admin_category_select[], and purges nginx + Cloudflare + local page cache when a listing is published so /directory/<slug>/ is not stuck on a cached 404.
 * Undo: /root/bk/submitfix-20261123/UNDO.sh
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function zz_dtm_map_tax_input() {
	$pairs = array(
		'admin_category_select' => 'at_biz_dir-category',
		'admin_location_select' => 'at_biz_dir-location',
	);
	if ( ! isset( $_POST['tax_input'] ) || ! is_array( $_POST['tax_input'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$_POST['tax_input'] = array(); // phpcs:ignore
	}
	foreach ( $pairs as $src => $tax ) {
		if ( ! empty( $_POST['tax_input'][ $tax ] ) ) { // phpcs:ignore
			continue;
		}
		if ( empty( $_POST[ $src ] ) ) { // phpcs:ignore
			continue;
		}
		$vals = array_values( array_filter( array_map( 'sanitize_text_field', (array) wp_unslash( $_POST[ $src ] ) ) ) ); // phpcs:ignore
		if ( $vals ) {
			$_POST['tax_input'][ $tax ] = $vals; // phpcs:ignore
		}
	}
}
add_action( 'wp_ajax_add_listing_action', 'zz_dtm_map_tax_input', 0 );
add_action( 'wp_ajax_nopriv_add_listing_action', 'zz_dtm_map_tax_input', 0 );

add_action( 'save_post_at_biz_dir', function ( $id ) {
	if ( wp_is_post_revision( $id ) ) { return; }
	$cats = wp_get_post_terms( $id, 'at_biz_dir-category', array( 'fields' => 'ids' ) );
	if ( $cats && ! is_wp_error( $cats ) ) { return; }
	$raw = array();
	if ( ! empty( $_POST['admin_category_select'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$raw = (array) wp_unslash( $_POST['admin_category_select'] ); // phpcs:ignore
	} elseif ( ! empty( $_POST['tax_input']['at_biz_dir-category'] ) ) { // phpcs:ignore
		$raw = (array) wp_unslash( $_POST['tax_input']['at_biz_dir-category'] ); // phpcs:ignore
	}
	$ids = array_values( array_filter( array_map( 'intval', $raw ) ) );
	if ( $ids ) { wp_set_object_terms( $id, $ids, 'at_biz_dir-category' ); }
}, 20 );

function zz_dtm_purge_urls( $urls ) {
	$urls = array_values( array_unique( array_filter( $urls ) ) );
	if ( ! $urls ) { return; }
	if ( function_exists( 'lupc_purge_url' ) ) {
		foreach ( $urls as $u ) { lupc_purge_url( $u ); }
	}
	$ng = '/usr/local/sbin/ausweb-nginx-purge.sh';
	$cf = '/usr/local/sbin/ausweb-cf-purge.sh';
	$q = array_map( 'escapeshellarg', $urls );
	if ( is_executable( $ng ) ) { @exec( $ng . ' ' . implode( ' ', $q ) . ' >/dev/null 2>&1 &' ); }
	if ( is_executable( $cf ) ) { @exec( $cf . ' ' . implode( ' ', $q ) . ' >/dev/null 2>&1 &' ); }
}

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! $post || $new === $old ) { return; }
	if ( ! in_array( $post->post_type, array( 'at_biz_dir', 'lu_event', 'la_event' ), true ) ) { return; }
	$tmp = clone $post;
	if ( 'publish' !== $tmp->post_status ) {
		$tmp->post_status = 'publish';
		$tmp->post_name = $tmp->post_name ? preg_replace( '/__trashed$/', '', $tmp->post_name ) : sanitize_title( $tmp->post_title );
	}
	$link = get_permalink( $tmp );
	$urls = $link ? array( $link ) : array();
	foreach ( array( 'at_biz_dir-location', 'at_biz_dir-category' ) as $tx ) {
		if ( ! taxonomy_exists( $tx ) ) { continue; }
		$slugs = wp_get_post_terms( $post->ID, $tx, array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $slugs ) ) { continue; }
		$base = ( 'at_biz_dir-location' === $tx ) ? array( 'places', 'single-location' ) : array( 'single-category' );
		foreach ( array_slice( $slugs, 0, 10 ) as $sl ) {
			foreach ( $base as $b ) { $urls[] = home_url( "/$b/$sl/" ); }
		}
	}
	if ( in_array( $post->post_type, array( 'lu_event', 'la_event' ), true ) ) {
		$urls[] = home_url( '/whats-on/' );
		$urls[] = home_url( '/things-to-do/' );
	}
	$urls[] = home_url( '/search-result/' );
	zz_dtm_purge_urls( $urls );
}, 30, 3 );
