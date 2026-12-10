<?php
/**
 * seo-title-audit.php — read-only SEO title/meta description auditor (2026-12-10).
 *
 * WHAT IT DOES
 *   Walks published posts of every public post type, and every term of every public taxonomy, and reports, per page type:
 *     - how many have a missing title
 *     - how many have a missing meta description
 *     - duplicate titles (the same normalised title used by 2+ URLs)
 *     - duplicate descriptions (the same normalised description used by 2+ URLs)
 *   It prints a per-type breakdown plus a total, and a short sample of each problem so you can fix them.
 *   Nothing is written or changed — it only reads.
 *
 * BATCHING (the big types do not fit in one run)
 *   A full pass over ~630k places does not finish inside the host's 5-minute limit and times out. So the script works
 *   one type at a time and in batches: pass --type plus --limit/--offset, run it as many times as you need, adding
 *   --limit to --offset each time. Every run prints the next offset to use. With the default --limit=5000 a run reads
 *   only 5000 rows, so it finishes well under 5 minutes.
 *
 * HOW TO RUN (pick one)
 *   1) WP-CLI:      AWSTA_ARGS="--type=place --limit=5000 --offset=0" wp eval-file tools/seo-title-audit.php
 *                   (WP-CLI >= 2.12 rejects unknown options, even after "--", so the options are passed through
 *                   the AWSTA_ARGS environment variable instead of the command line)
 *   2) Plain PHP:   php tools/seo-title-audit.php /path/to/public_html --type=place --limit=5000 --offset=0
 *                   (the folder must contain wp-load.php; it may be omitted to use the current folder)
 *
 * OPTIONS (read from the command line first, then from the AWSTA_ARGS environment variable)
 *   --type=<slug>   only audit this post type or taxonomy (recommended; big types need it together with --limit)
 *   --limit=<n>     how many items to check per type this run (default 5000; 0 = all, which can time out on big types)
 *   --offset=<n>    how many items to skip before the batch starts (default 0; add your --limit for the next batch)
 *   --show=<n>      how many examples to print per problem (default 5)
 *
 * Safe to delete at any time; it is not loaded by WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	$root = getcwd();
	foreach ( (array) ( $GLOBALS['argv'] ?? array() ) as $i => $a ) {
		if ( 0 === $i || '-' === substr( (string) $a, 0, 1 ) ) { continue; }
		if ( is_dir( $a ) ) { $root = $a; break; }
	}
	$load = rtrim( $root, "/\\" ) . '/wp-load.php';
	if ( ! is_readable( $load ) ) {
		fwrite( STDERR, "Cannot find wp-load.php. Run with: php tools/seo-title-audit.php /path/to/public_html --type=place --limit=5000 --offset=0\n" );
		exit( 1 );
	}
	define( 'WP_USE_THEMES', false );
	require $load;
}

/**
 * The options to read: the command line first ($GLOBALS['argv'], which also holds everything after "--" for a
 * plain-PHP run), then the AWSTA_ARGS environment variable. AWSTA_ARGS exists because WP-CLI (>= 2.12) rejects
 * options it does not know, even after "--", so "wp eval-file" cannot take --type/--limit/--offset on the line.
 */
function awsta_args() {
	$args = array();
	foreach ( (array) ( $GLOBALS['argv'] ?? array() ) as $a ) {
		$args[] = (string) $a;
	}
	$env = trim( (string) getenv( 'AWSTA_ARGS' ) );
	if ( '' !== $env ) {
		foreach ( preg_split( '/\s+/', $env ) as $a ) {
			if ( '' !== $a ) {
				$args[] = $a;
			}
		}
	}
	return $args;
}

/**
 * Read a --name=value / name=value option from the command line or AWSTA_ARGS. The leading dashes are optional
 * so "type=place" parses as well as "--type=place".
 */
function awsta_opt( $name, $default = '' ) {
	foreach ( awsta_args() as $a ) {
		$a = ltrim( (string) $a, '-' );
		if ( 0 === strpos( $a, $name . '=' ) ) {
			return substr( $a, strlen( $name ) + 1 );
		}
	}
	return $default;
}

/**
 * Normalise a title/description for duplicate comparison: lowercase, strip tags/entities, collapse spaces,
 * and drop the trailing brand so "X – Australia Web" and "X | Australia Web" compare equal.
 */
function awsta_norm( $s ) {
	$s = wp_strip_all_tags( (string) $s );
	$s = html_entity_decode( $s, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$s = strtolower( $s );
	$s = preg_replace( '/\b(australia web|australiaweb)\b/u', '', $s );
	$s = preg_replace( '/\s+/u', ' ', $s );
	return trim( $s, " \t\n\r\0\x0B|-–—·" );
}

/** Collect a row [url, title, desc] for a post id. */
function awsta_post_row( $id ) {
	$title = (string) get_post_meta( $id, 'rank_math_title', true );
	$desc  = (string) get_post_meta( $id, 'rank_math_description', true );
	if ( $title === '' ) {
		$title = get_the_title( $id );
	}
	if ( $desc === '' ) {
		$desc = (string) get_post_field( 'post_excerpt', $id );
	}
	return array( get_permalink( $id ), $title, $desc );
}

/** Collect a row [url, title, desc] for a term. */
function awsta_term_row( $t ) {
	$title = (string) get_term_meta( $t->term_id, 'rank_math_title', true );
	$desc  = (string) get_term_meta( $t->term_id, 'rank_math_description', true );
	if ( $title === '' ) {
		$title = $t->name;
	}
	if ( $desc === '' ) {
		$desc = (string) $t->description;
	}
	return array( get_term_link( $t ), $title, $desc );
}

/** Audit one labelled group of rows and print its report. */
function awsta_report( $label, $rows, $show ) {
	$n = count( $rows );
	if ( $n === 0 ) {
		printf( "%-22s items=%-6d (nothing in this batch)\n", $label, 0 );
		return array( 'label' => $label, 'n' => 0, 'miss_t' => 0, 'miss_d' => 0, 'dup_t' => 0, 'dup_d' => 0 );
	}
	$miss_t = $miss_d = 0;
	$tmap   = array();
	$dmap   = array();
	$ex_t   = array();
	$ex_d   = array();
	foreach ( $rows as $r ) {
		list( $url, $title, $desc ) = $r;
		$tn = awsta_norm( $title );
		$dn = awsta_norm( $desc );
		if ( $tn === '' ) {
			$miss_t++;
			if ( count( $ex_t ) < $show ) {
				$ex_t[] = $url;
			}
		} else {
			$tmap[ $tn ][] = $url;
		}
		if ( $dn === '' ) {
			$miss_d++;
			if ( count( $ex_d ) < $show ) {
				$ex_d[] = $url;
			}
		} else {
			$dmap[ $dn ][] = $url;
		}
	}
	$dup_t = $dup_d = 0;
	$dup_t_urls = array();
	$dup_d_urls = array();
	foreach ( $tmap as $urls ) {
		if ( count( $urls ) > 1 ) {
			$dup_t++;
			$dup_t_urls = array_merge( $dup_t_urls, array_slice( $urls, 0, 2 ) );
		}
	}
	foreach ( $dmap as $urls ) {
		if ( count( $urls ) > 1 ) {
			$dup_d++;
			$dup_d_urls = array_merge( $dup_d_urls, array_slice( $urls, 0, 2 ) );
		}
	}

	printf( "%-22s items=%-6d missing-title=%-5d missing-desc=%-5d dup-title=%-5d dup-desc=%-5d\n", $label, $n, $miss_t, $miss_d, $dup_t, $dup_d );
	if ( $miss_t && $ex_t ) {
		echo "    e.g. no title:  " . implode( ', ', array_slice( $ex_t, 0, $show ) ) . "\n";
	}
	if ( $miss_d && $ex_d ) {
		echo "    e.g. no desc:   " . implode( ', ', array_slice( $ex_d, 0, $show ) ) . "\n";
	}
	if ( $dup_t && $dup_t_urls ) {
		echo "    e.g. dup title: " . implode( ', ', array_slice( $dup_t_urls, 0, $show ) ) . "\n";
	}
	if ( $dup_d && $dup_d_urls ) {
		echo "    e.g. dup desc:  " . implode( ', ', array_slice( $dup_d_urls, 0, $show ) ) . "\n";
	}

	return array( 'label' => $label, 'n' => $n, 'miss_t' => $miss_t, 'miss_d' => $miss_d, 'dup_t' => $dup_t, 'dup_d' => $dup_d );
}

/* test hook: tests/run-tests.php includes this file with AWSTA_LIB defined to load the helpers without running the audit */
if ( defined( 'AWSTA_LIB' ) ) { return; }

$only   = trim( (string) awsta_opt( 'type', '' ) );
$limit  = max( 0, (int) awsta_opt( 'limit', 5000 ) );
$offset = max( 0, (int) awsta_opt( 'offset', 0 ) );
$show   = max( 1, (int) awsta_opt( 'show', 5 ) );

if ( ! function_exists( 'get_post_meta' ) ) {
	fwrite( STDERR, "WordPress is not loaded.\n" );
	exit( 1 );
}

echo "SEO title/description audit — " . home_url() . "\n";
echo 'type=' . ( $only !== '' ? $only : 'ALL' ) . '  limit=' . ( $limit > 0 ? $limit : 'all' ) . '  offset=' . $offset . "\n";
echo str_repeat( '-', 96 ) . "\n";

$tot  = array( 'n' => 0, 'miss_t' => 0, 'miss_d' => 0, 'dup_t' => 0, 'dup_d' => 0 );
$next = array();

/* Public post types. */
$types = get_post_types( array( 'public' => true ), 'objects' );
foreach ( $types as $pt ) {
	if ( 'attachment' === $pt->name ) {
		continue;
	}
	if ( $only !== '' && $only !== $pt->name ) {
		continue;
	}
	$ids = get_posts( array(
		'post_type'               => $pt->name,
		'post_status'             => 'publish',
		'posts_per_page'          => $limit > 0 ? $limit : -1,
		'offset'                  => $offset,
		'fields'                  => 'ids',
		'no_found_rows'           => true,
		'cache_results'           => true,
		'update_post_meta_cache'  => true,
		'update_post_term_cache'  => false,
	) );
	$rows = array();
	foreach ( $ids as $id ) {
		$rows[] = awsta_post_row( $id );
	}
	$r = awsta_report( 'post:' . $pt->name, $rows, $show );
	foreach ( array( 'n', 'miss_t', 'miss_d', 'dup_t', 'dup_d' ) as $k ) {
		$tot[ $k ] += $r[ $k ];
	}
	if ( $limit > 0 && count( $ids ) >= $limit ) {
		$next[] = 'post:' . $pt->name . ' -> --type=' . $pt->name . ' --limit=' . $limit . ' --offset=' . ( $offset + $limit );
	}
}

/* Public taxonomies. */
$taxes = get_taxonomies( array( 'public' => true ), 'objects' );
foreach ( $taxes as $tx ) {
	if ( $only !== '' && $only !== $tx->name ) {
		continue;
	}
	$terms = get_terms( array(
		'taxonomy'   => $tx->name,
		'hide_empty' => true,
		'number'     => $limit > 0 ? $limit : 0,
		'offset'     => $offset,
	) );
	if ( is_wp_error( $terms ) ) {
		continue;
	}
	$rows = array();
	foreach ( $terms as $t ) {
		$rows[] = awsta_term_row( $t );
	}
	$r = awsta_report( 'tax:' . $tx->name, $rows, $show );
	foreach ( array( 'n', 'miss_t', 'miss_d', 'dup_t', 'dup_d' ) as $k ) {
		$tot[ $k ] += $r[ $k ];
	}
	if ( $limit > 0 && count( $terms ) >= $limit ) {
		$next[] = 'tax:' . $tx->name . ' -> --type=' . $tx->name . ' --limit=' . $limit . ' --offset=' . ( $offset + $limit );
	}
}

echo str_repeat( '-', 96 ) . "\n";
printf( "%-22s items=%-6d missing-title=%-5d missing-desc=%-5d dup-title=%-5d dup-desc=%-5d\n", 'TOTAL (this batch)', $tot['n'], $tot['miss_t'], $tot['miss_d'], $tot['dup_t'], $tot['dup_d'] );
if ( $next ) {
	echo "More to check — run each of these for the next batch:\n";
	foreach ( $next as $n ) {
		echo '    ' . $n . "\n";
	}
}
echo "Done. This was read-only.\n";
