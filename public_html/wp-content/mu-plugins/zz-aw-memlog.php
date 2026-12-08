<?php
/* zz-aw-memlog.php - debug memory/query logger. OFF by default.
   Does nothing at all unless the constant AW_MEM_LOG is defined as true
   (the admin sets it briefly in wp-config.php on the server, then removes it).
   When on, it writes ONE line to error_log on shutdown:
     URL, peak PHP memory (MB), DB query count, and the 5 slowest action hooks.
   Undo: delete this file (public_html/wp-content/mu-plugins/zz-aw-memlog.php).
   Phase 1, 9 Dec 2026. Not a shared file. */

if ( ! defined( 'ABSPATH' ) ) { exit; }
if ( ! defined( 'AW_MEM_LOG' ) || ! AW_MEM_LOG ) { return; } // inert unless switched on.

// Record the first time each action/filter hook is seen (via the core 'all' hook).
$GLOBALS['aw_memlog_hooks'] = array();
add_action( 'all', function ( $hook_name ) {
	if ( 'all' === $hook_name ) { return; } // never recurse.
	if ( ! isset( $GLOBALS['aw_memlog_hooks'][ $hook_name ] ) ) {
		$GLOBALS['aw_memlog_hooks'][ $hook_name ] = array( 't' => microtime( true ), 'n' => 0 );
	}
	$GLOBALS['aw_memlog_hooks'][ $hook_name ]['n']++;
}, 0 );

add_action( 'shutdown', function () {
	global $wpdb;

	$peak_mb = function_exists( 'memory_get_peak_usage' ) ? round( memory_get_peak_usage( true ) / 1048576, 1 ) : -1;
	$queries = isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : -1;

	// Cheap profiler: attribute the gap between one hook starting and the next
	// hook starting to the earlier hook. Last hook is closed at shutdown time.
	$rows = $GLOBALS['aw_memlog_hooks'];
	uasort( $rows, function ( $a, $b ) { return $a['t'] <=> $b['t']; } );
	$durations = array();
	$prev_name = null; $prev_t = null;
	foreach ( $rows as $name => $info ) {
		if ( null !== $prev_t ) { $durations[ $prev_name ] = $info['t'] - $prev_t; }
		$prev_name = $name; $prev_t = $info['t'];
	}
	if ( null !== $prev_t ) { $durations[ $prev_name ] = microtime( true ) - $prev_t; }
	arsort( $durations );
	$slow = array();
	foreach ( array_slice( $durations, 0, 5, true ) as $name => $secs ) {
		$slow[] = $name . '=' . round( $secs * 1000 ) . 'ms';
	}

	// Log path only (drop query string, in case it holds anything sensitive).
	$path = strtok( $_SERVER['REQUEST_URI'] ?? '-', '?' );
	error_log( sprintf( 'AW_MEM_LOG path=%s peak=%sMB queries=%d slowest=%s', $path, $peak_mb, $queries, $slow ? implode( ',', $slow ) : '-' ) );
}, PHP_INT_MAX );
