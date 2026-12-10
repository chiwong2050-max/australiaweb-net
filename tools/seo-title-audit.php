<?php
/**
 * seo-title-audit.php — read-only SEO title/meta description auditor (2026-12-10).
 *
 * WHAT IT DOES
 *   Walks every published post of every public post type, and every term of every public taxonomy,
 *   and reports, per page type:
 *     - how many have a missing title
 *     - how many have a missing meta description
 *     - duplicate titles (the same normalised title used by 2+ URLs)
 *     - duplicate descriptions (the same normalised description used by 2+ URLs)
 *   It prints a per-type breakdown plus a total, and a short sample of each problem so you can fix them.
 *   Nothing is written or changed — it only reads.
 *
 * HOW TITLES/DESCRIPTIONS ARE READ
 *   Rank Math stores an explicit per-item override in post meta `rank_math_title` / `rank_math_description`
 *   (terms use the same keys via term meta). Most pages have NO override and use Rank Math's template.
 *   So "missing" here means: no stored override AND no sensible fallback (post title / excerpt / term name).
 *   That is exactly the set of pages whose title/description is most at risk of being generic or duplicated.
 *
 * HOW TO RUN (pick one)
 *   1) WP-CLI:      wp eval-file tools/seo-title-audit.php
 *   2) Plain PHP:   php tools/seo-title-audit.php /path/to/public_html
 *                   (the path must be the folder that contains wp-load.php)
 *
 * OPTIONS
 *   --type=<slug>   only audit this post type or taxonomy
 *   --limit=<n>     only check the first n items of each type (default 0 = all)
 *   --show=<n>      how many examples to print per problem (default 5)
 *
 * Safe to delete at any time; it is not loaded by WordPress.
 */

if ( ! defined( 'ABSPATH' ) ) {
	$root = $argv[1] ?? getcwd();
	$load = rtrim( $root, "/\\" ) . '/wp-load.php';
	if ( ! is_readable( $load ) ) {
		fwrite( STDERR, "Cannot find wp-load.php. Run with: php tools/seo-title-audit.php /path/to/public_html\n" );
		exit( 1 );
	}
	define( 'WP_USE_THEMES', false );
	require $load;
}

function awsta_opt( $name, $default = '' ) {
	foreach ( (array) ( $GLOBALS['argv'] ?? array() ) as $a ) {
		if ( strpos( $a, '--' . $name . '=' ) === 0 ) {
			return substr( $a, strlen( $name ) + 3 );
		}
	}
	return $default;
}

$only  = trim( (string) awsta_opt( 'type', '' ) );
$limit = (int) awsta_opt( 'limit', 0 );
$show  = max( 1, (int) awsta_opt( 'show', 5 ) );

if ( ! function_exists( 'get_post_meta' ) ) {
	fwrite( STDERR, "WordPress is not loaded.\n" );
	exit( 1 );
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

echo "SEO title/description audit — " . home_url() . "\n";
echo str_repeat( '-', 96 ) . "\n";

$tot = array( 'n' => 0, 'miss_t' => 0, 'miss_d' => 0, 'dup_t' => 0, 'dup_d' => 0 );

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
		'post_type'      => $pt->name,
		'post_status'    => 'publish',
		'posts_per_page' => $limit > 0 ? $limit : -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'cache_results'  => false,
	) );
	$rows = array();
	foreach ( $ids as $id ) {
		$rows[] = awsta_post_row( $id );
	}
	$r = awsta_report( 'post:' . $pt->name, $rows, $show );
	foreach ( array( 'n', 'miss_t', 'miss_d', 'dup_t', 'dup_d' ) as $k ) {
		$tot[ $k ] += $r[ $k ];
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
}

echo str_repeat( '-', 96 ) . "\n";
printf( "%-22s items=%-6d missing-title=%-5d missing-desc=%-5d dup-title=%-5d dup-desc=%-5d\n", 'TOTAL', $tot['n'], $tot['miss_t'], $tot['miss_d'], $tot['dup_t'], $tot['dup_d'] );
echo "Done. This was read-only.\n";
