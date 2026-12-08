<?php
/**
 * Plugin Name: Past event redirects (2026-11-10)
 * Description: 301 finished or expired event URLs to a live events page (city or category if it has upcoming events, otherwise the state page, otherwise the events hub). Adds a short-lived ?from=past-event banner. Undo: delete this file.
 * Author: australiaweb.net admin
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', 'zzpe_template_redirect', 0 );
add_action( 'template_redirect', 'zzpe_opencare_banner_buffer', 1 );
add_action( 'wp_body_open', 'zzpe_banner', 5 );
add_action( 'wp_head', 'zzpe_banner_css', 30 );
add_filter( 'pre_delete_post', 'zzpe_keep_expired', 10, 3 );

/* Keep expired directory events so old Google URLs can keep redirecting. */
function zzpe_keep_expired( $check, $post, $force_delete ) {
	if ( null !== $check || ! $post ) {
		return $check;
	}
	$keep = array(
		'lu_event' => 'lue_expired',
		'la_event' => 'lae_expired',
	);
	if ( isset( $keep[ $post->post_type ] ) && $keep[ $post->post_type ] === $post->post_status ) {
		return false;
	}
	return $check;
}

function zzpe_path() {
	$path = (string) parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH );
	return trim( rawurldecode( $path ), '/' );
}

function zzpe_redirect( $url ) {
	$url = add_query_arg( 'from', 'past-event', $url );
	$home = untrailingslashit( home_url() );
	$dest = untrailingslashit( preg_replace( '/[?].*$/', '', $url ) );
	if ( ! $url || $dest === $home || $dest === '' || $dest === untrailingslashit( home_url( '/' ) ) ) {
		return;
	}
	if ( ! headers_sent() ) {
		nocache_headers();
		header( 'Cache-Control: no-store, max-age=0', true );
		header( 'CDN-Cache-Control: no-store' );
	}
	wp_safe_redirect( $url, 301 );
	exit;
}

function zzpe_has_posts( $args ) {
	$q = new WP_Query(
		array_merge(
			array(
				'posts_per_page'      => 1,
				'fields'              => 'ids',
				'no_found_rows'       => true,
				'ignore_sticky_posts' => true,
			),
			$args
		)
	);
	return ! empty( $q->posts );
}

function zzpe_find_by_slug( $slug, $pt, $statuses ) {
	$slug = sanitize_title( $slug );
	if ( ! $slug ) {
		return null;
	}
	$posts = get_posts(
		array(
			'name'           => $slug,
			'post_type'      => $pt,
			'post_status'    => $statuses,
			'posts_per_page' => 1,
		)
	);
	return $posts ? $posts[0] : null;
}

function zzpe_template_redirect() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	if ( ! in_array( $_SERVER['REQUEST_METHOD'] ?? 'GET', array( 'GET', 'HEAD' ), true ) ) {
		return;
	}

	if ( function_exists( 'lue_meta_query' ) && post_type_exists( 'lu_event' ) ) {
		zzpe_directory_events(
			array(
				'pt'      => 'lu_event',
				'expired' => 'lue_expired',
				'base'    => 'whats-on',
				'mq'      => 'lue_meta_query',
				'sub'     => '_lae_suburb',
				'st'      => '_lae_state',
				'end'     => '_lae_end',
				'taxes'   => array( 'lu_culture', 'lu_festival' ),
				'hub'     => home_url( '/whats-on/' ),
			)
		);
		return;
	}
	if ( function_exists( 'lae_meta_query' ) && post_type_exists( 'la_event' ) ) {
		zzpe_directory_events(
			array(
				'pt'      => 'la_event',
				'expired' => 'lae_expired',
				'base'    => 'whats-on',
				'mq'      => 'lae_meta_query',
				'sub'     => '_lae_suburb',
				'st'      => '_lae_state',
				'end'     => '_lae_end',
				'taxes'   => array( 'la_culture', 'la_festival' ),
				'hub'     => home_url( '/whats-on/' ),
			)
		);
		return;
	}
	if ( post_type_exists( 'aw_event' ) ) {
		zzpe_aw_events();
		return;
	}
	if ( post_type_exists( 'rk_event' ) ) {
		zzpe_rk_events();
		return;
	}
	if ( function_exists( 'oc_t' ) && function_exists( 'occ_org' ) ) {
		zzpe_opencare();
	}
}

function zzpe_directory_events( $c ) {
	$post = null;
	if ( is_singular( $c['pt'] ) ) {
		$p = get_queried_object();
		if ( $p && ( $c['expired'] === $p->post_status || (int) get_post_meta( $p->ID, $c['end'], true ) < time() ) ) {
			$post = $p;
		}
	}
	if ( ! $post && is_404() ) {
		$path = preg_replace( '#^(es|zh|ru)/#', '', zzpe_path() );
		if ( preg_match( '#^' . preg_quote( $c['base'], '#' ) . '/([^/]+)/?$#', $path, $m ) ) {
			$slug = sanitize_title( $m[1] );
			$skip = array( 'community', 'language', 'festival', 'page', 'feed', 'attachment', 'trackback', 'embed' );
			if ( $slug && ! in_array( $slug, $skip, true ) ) {
				$post = zzpe_find_by_slug( $slug, $c['pt'], array( $c['expired'] ) );
			}
		}
	}
	if ( ! $post ) {
		return;
	}
	zzpe_redirect( zzpe_directory_target( $post, $c ) );
}

function zzpe_directory_target( $post, $c ) {
	$id  = (int) $post->ID;
	$sub = trim( (string) get_post_meta( $id, $c['sub'], true ) );
	$st  = strtoupper( preg_replace( '/[^A-Za-z]/', '', (string) get_post_meta( $id, $c['st'], true ) ) );
	$mq  = $c['mq'];
	$hub = $c['hub'];
	$pt  = $c['pt'];

	if ( $sub && $st && zzpe_has_posts(
		array(
			'post_type'   => $pt,
			'post_status' => 'publish',
			'meta_query'  => $mq( array( 'suburb' => $sub, 'state' => $st ) ),
		)
	) ) {
		return add_query_arg( array( 'suburb' => $sub, 'state' => $st ), $hub );
	}

	foreach ( (array) $c['taxes'] as $tax ) {
		if ( ! taxonomy_exists( $tax ) ) {
			continue;
		}
		$terms = get_the_terms( $id, $tax );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			continue;
		}
		foreach ( $terms as $t ) {
			if ( ! zzpe_has_posts(
				array(
					'post_type'   => $pt,
					'post_status' => 'publish',
					'meta_query'  => $mq( array() ),
					'tax_query'   => array(
						array(
							'taxonomy' => $tax,
							'field'    => 'term_id',
							'terms'    => (int) $t->term_id,
						),
					),
				)
			) ) {
				continue;
			}
			$link = get_term_link( $t );
			if ( ! is_wp_error( $link ) && $link ) {
				return $link;
			}
		}
	}

	if ( $st && zzpe_has_posts(
		array(
			'post_type'   => $pt,
			'post_status' => 'publish',
			'meta_query'  => $mq( array( 'state' => $st ) ),
		)
	) ) {
		return add_query_arg( array( 'state' => $st ), $hub );
	}

	return $hub;
}

function zzpe_aw_events() {
	$post = null;
	$now  = time();
	if ( is_singular( 'aw_event' ) ) {
		$p = get_queried_object();
		if ( $p && (int) get_post_meta( $p->ID, 'aw_ev_end', true ) < $now ) {
			$post = $p;
		}
	}
	if ( ! $post && is_404() ) {
		$path = zzpe_path();
		if ( preg_match( '#^event/([^/]+)/?$#', $path, $m ) ) {
			$post = zzpe_find_by_slug( $m[1], 'aw_event', array( 'publish', 'trash', 'draft', 'pending', 'private' ) );
			if ( $post && (int) get_post_meta( $post->ID, 'aw_ev_end', true ) >= $now && 'publish' === $post->post_status ) {
				$post = null; // still live; leave the real 404 alone
			}
		}
	}
	if ( ! $post ) {
		return;
	}
	zzpe_redirect( zzpe_aw_target( $post ) );
}

function zzpe_aw_target( $post ) {
	$id  = (int) $post->ID;
	$cat = sanitize_key( (string) get_post_meta( $id, 'aw_ev_cat', true ) );
	$st  = strtolower( preg_replace( '/[^A-Za-z]/', '', (string) get_post_meta( $id, 'aw_ev_state', true ) ) );
	$mq_end = array(
		array(
			'key'     => 'aw_ev_end',
			'value'   => time(),
			'compare' => '>=',
			'type'    => 'NUMERIC',
		),
	);

	$cat_slug = '';
	if ( $cat && defined( 'AW_EV_CATMAP' ) && is_array( AW_EV_CATMAP ) ) {
		foreach ( AW_EV_CATMAP as $slug => $key ) {
			if ( $key === $cat ) {
				$cat_slug = $slug;
				break;
			}
		}
		if ( ! $cat_slug && isset( AW_EV_CATMAP[ $cat ] ) ) {
			$cat_slug = $cat;
		}
	} elseif ( $cat ) {
		$cat_slug = $cat;
	}
	if ( $cat_slug && zzpe_has_posts(
		array(
			'post_type'   => 'aw_event',
			'post_status' => 'publish',
			'meta_query'  => array_merge(
				$mq_end,
				array(
					array(
						'key'   => 'aw_ev_cat',
						'value' => $cat,
					),
				)
			),
		)
	) ) {
		return home_url( '/events/category/' . $cat_slug . '/' );
	}

	if ( $st && ( ! defined( 'AW_EV_STN' ) || isset( AW_EV_STN[ $st ] ) ) && zzpe_has_posts(
		array(
			'post_type'   => 'aw_event',
			'post_status' => 'publish',
			'meta_query'  => array_merge(
				$mq_end,
				array(
					array(
						'key'   => 'aw_ev_state',
						'value' => strtoupper( $st ),
					),
				)
			),
		)
	) ) {
		return home_url( '/events/locations/' . $st . '/' );
	}

	return home_url( '/events/all/' );
}

function zzpe_rk_events() {
	$post = null;
	$now  = time();
	if ( is_singular( 'rk_event' ) ) {
		$p = get_queried_object();
		if ( $p && ( 'rk_expired' === $p->post_status || (int) get_post_meta( $p->ID, 'rk_end', true ) < $now ) ) {
			$post = $p;
		}
	}
	if ( ! $post && is_404() ) {
		$path = zzpe_path();
		if ( preg_match( '#^event/([^/]+)/?$#', $path, $m ) ) {
			$post = zzpe_find_by_slug( $m[1], 'rk_event', array( 'rk_expired', 'trash' ) );
		}
	}
	if ( ! $post ) {
		return;
	}
	zzpe_redirect( home_url( '/events/' ) );
}

function zzpe_opencare() {
	$path = zzpe_path();
	if ( ! preg_match( '#^(events|needs|volunteer)/(\d+)/?$#', $path, $m ) ) {
		return;
	}
	$map  = array(
		'events'    => array( 'event', '/events/' ),
		'needs'     => array( 'need', '/needs/' ),
		'volunteer' => array( 'session', '/volunteer/' ),
	);
	$kind = $map[ $m[1] ][0];
	$hub  = home_url( $map[ $m[1] ][1] );
	$id   = (int) $m[2];
	global $wpdb;
	$e = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . oc_t( 'cal' ) . ' WHERE id=%d AND kind=%s', $id, $kind ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	if ( ! $e ) {
		return;
	}
	$o    = occ_org( $e->org_id );
	$gone = ( 'publish' !== $e->status || ! $o || 'active' !== $o->status );
	if ( ! $gone ) {
		return;
	}
	if ( function_exists( 'occ_mod' ) && occ_mod() ) {
		return;
	}
	if ( function_exists( 'occ_myorg' ) ) {
		$mine = occ_myorg();
		if ( $mine && (int) $mine->id === (int) $e->org_id ) {
			return;
		}
	}
	$reg = sanitize_key( (string) $e->region );
	if ( $reg && function_exists( 'oc_regions' ) && isset( oc_regions()[ $reg ] ) ) {
		$live = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . oc_t( 'cal' ) . ' c JOIN ' . oc_t( 'orgs' ) . ' o ON o.id=c.org_id AND o.status=%s WHERE c.kind=%s AND c.status=%s AND c.ends>=%s AND c.region=%s', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				'active',
				$kind,
				'publish',
				current_time( 'mysql' ),
				$reg
			)
		);
		if ( $live > 0 ) {
			zzpe_redirect( add_query_arg( 'r', $reg, $hub ) );
			return;
		}
	}
	zzpe_redirect( $hub );
}

function zzpe_banner_markup() {
	return '<div class="zzpe-banner" role="status">That event has finished; here\'s what\'s on nearby.</div>';
}

function zzpe_on_events_landing() {
	if ( empty( $_GET['from'] ) || 'past-event' !== $_GET['from'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}
	if ( function_exists( 'is_post_type_archive' ) && ( is_post_type_archive( 'lu_event' ) || is_post_type_archive( 'la_event' ) ) ) {
		return true;
	}
	if ( function_exists( 'is_tax' ) && is_tax( array( 'lu_culture', 'lu_festival', 'lu_event_lang', 'la_culture', 'la_festival', 'la_event_lang' ) ) ) {
		return true;
	}
	if ( function_exists( 'aw_ef_on' ) && aw_ef_on() ) {
		return true;
	}
	if ( function_exists( 'is_page' ) && is_page( array( 'events', 'whats-on' ) ) ) {
		return true;
	}
	$path = zzpe_path();
	if ( preg_match( '#^(whats-on|events|needs|volunteer)(/|$)#', $path ) ) {
		return true;
	}
	return false;
}

function zzpe_banner_css() {
	if ( ! zzpe_on_events_landing() ) {
		return;
	}
	echo '<style id="zzpe-banner">.zzpe-banner{background:#eef6f0;border:1px solid #cfe3d5;color:#1c1c1a;border-radius:8px;padding:12px 16px;margin:12px 0 16px;font-size:1rem;line-height:1.4}</style>' . "\n";
}

function zzpe_banner() {
	if ( zzpe_on_events_landing() ) {
		echo zzpe_banner_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}

/* opencare uses a custom renderer that may not call wp_body_open. */
function zzpe_opencare_banner_buffer() {
	if ( ! function_exists( 'oc_head' ) || ! zzpe_on_events_landing() ) {
		return;
	}
	ob_start(
		function ( $html ) {
			$banner = zzpe_banner_markup();
			if ( ! is_string( $html ) || $html === '' ) {
				return $html;
			}
			if ( preg_match( '/<body[^>]*>/i', $html ) ) {
				return preg_replace( '/(<body[^>]*>)/i', '$1' . $banner, $html, 1 );
			}
			return $banner . $html;
		}
	);
}
