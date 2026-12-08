<?php
/* aw-durable-20261111: cap australiaweb MariaDB statements; disable Rank Math link-counter
   (rank_math/links/internal_links scanned millions of rows and is due every hour).
   Undo: /root/bk/aw-durable-20261111/UNDO.sh (delete this file). */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'muplugins_loaded', function () {
	if ( isset( $GLOBALS['wpdb'] ) && $GLOBALS['wpdb'] instanceof wpdb ) {
		$GLOBALS['wpdb']->query( 'SET SESSION max_statement_time=8' );
	}
}, 0 );

add_action( 'init', function () {
	if ( isset( $GLOBALS['wpdb'] ) && $GLOBALS['wpdb'] instanceof wpdb ) {
		$GLOBALS['wpdb']->query( 'SET SESSION max_statement_time=8' );
	}
}, 0 );

add_filter( 'option_rank_math_modules', function ( $m ) {
	if ( is_array( $m ) ) {
		$m = array_values( array_diff( $m, array( 'link-counter' ) ) );
	}
	return $m;
} );

add_filter( 'schedule_event', function ( $event ) {
	if ( is_object( $event ) && isset( $event->hook ) && $event->hook === 'rank_math/links/internal_links' ) {
		return false;
	}
	return $event;
} );

add_action( 'init', function () {
	if ( function_exists( 'wp_unschedule_hook' ) ) {
		wp_unschedule_hook( 'rank_math/links/internal_links' );
	}
}, 1 );
