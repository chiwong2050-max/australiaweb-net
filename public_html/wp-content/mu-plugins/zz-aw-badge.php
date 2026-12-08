<?php
/* Plugin Name: awbd Find-us badge + UGC links (mu). Optional badge only; never required for listing. */
defined( 'ABSPATH' ) || exit;
const awbd_BRAND = 'Discover Australia';
const awbd_TYPES = array( 'tbiz' );
function awbd_es() { return (bool) preg_match( '#^/es(/|$)#', parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ?: '' ); }
function awbd_label( $es = false ) { return $es ? 'Encuéntranos en ' . awbd_BRAND : 'Listed on Discover Australia'; }
function awbd_svg( $es ) {
	$t = htmlspecialchars( awbd_label( $es ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	return '<svg xmlns="http://www.w3.org/2000/svg" width="220" height="56" viewBox="0 0 220 56" role="img" aria-label="' . $t . '"><rect width="220" height="56" rx="10" fill="#006B32"/><rect width="7" height="56" rx="3" fill="#FFCD00"/><path transform="translate(18,10)" d="M12 0C5.4 0 0 5.2 0 11.7 0 20.6 12 36 12 36s12-15.4 12-24.3C24 5.2 18.6 0 12 0z" fill="#FFCD00"/><circle cx="30" cy="21.5" r="4.6" fill="#006B32"/><text x="52" y="34" font-family="Arial,Helvetica,sans-serif" font-size="' . ( $es ? 12 : 14 ) . '" font-weight="700" fill="#fff" textLength="158" lengthAdjust="spacingAndGlyphs">' . $t . '</text></svg>';
}
add_action( 'init', function () {
	if ( isset( $_GET['awbd_badge'] ) ) { // static generic badge
		header( 'Content-Type: image/svg+xml' ); header( 'Cache-Control: public, max-age=2592000' ); header( 'Access-Control-Allow-Origin: *' );
		echo awbd_svg( 'es' === $_GET['awbd_badge'] ); exit; // phpcs:ignore
	}
	if ( isset( $_GET['awbd_qr'] ) && function_exists( 'none_fn' ) ) {
		$id = (int) $_GET['awbd_qr'];
		if ( in_array( get_post_type( $id ), awbd_TYPES, true ) && 'publish' === get_post_status( $id ) ) {
			header( 'Content-Type: image/png' ); header( 'Cache-Control: public, max-age=604800' );
			if ( isset( $_GET['download'] ) ) { header( 'Content-Disposition: attachment; filename="qr-' . $id . '.png"' ); }
			echo none_fn( get_permalink( $id ), 10, 4 ); exit; // phpcs:ignore
		}
	}
}, 1 );
function awbd_badge_url( $es ) { return add_query_arg( 'awbd_badge', $es ? 'es' : 'en', home_url( '/' ) ); }
function awbd_snippet( $id, $es ) {
	$l = awbd_label( $es );
	return '<a href="' . esc_url( get_permalink( $id ) ) . '" title="' . esc_attr( get_the_title( $id ) . ' – ' . $l ) . '"><img src="' . esc_url( awbd_badge_url( $es ) ) . '" width="220" height="56" alt="' . esc_attr( $l ) . '" style="border:0"></a>';
}
function awbd_box( $id ) {
	$es = awbd_es();
	$h  = '<div class="lubdg" style="border:1px solid #dde3e1;border-radius:10px;padding:14px;margin:1em 0;background:#fafcfb">';
	if ( false && function_exists( 'none_fn' ) ) {
		$q = add_query_arg( 'awbd_qr', $id, home_url( '/' ) );
		$h .= '<strong>' . ( $es ? 'Comparte esta página' : 'Share this page' ) . '</strong><p>' . ( $es ? 'Enlace gratis:' : 'Free link:' ) . ' <input type="text" readonly value="' . esc_attr( get_permalink( $id ) ) . '" onclick="this.select()" style="width:100%;font-size:13px"></p>'
			. '<p><img src="' . esc_url( $q ) . '" width="160" height="160" loading="lazy" alt="' . esc_attr( ( $es ? 'Código QR: ' : 'QR code: ' ) . get_the_title( $id ) ) . '"><br><a rel="nofollow" href="' . esc_url( add_query_arg( 'download', 1, $q ) ) . '">' . ( $es ? 'Descargar código QR (PNG)' : 'Download QR code (PNG)' ) . '</a></p>';
	}
	$h .= '<details><summary style="cursor:pointer;font-weight:600">' . ( $es ? 'Obtén tu insignia (opcional)' : 'Get your badge (optional)' ) . '</summary>'
		. '<p><img src="' . esc_url( awbd_badge_url( $es ) ) . '" width="220" height="56" alt="' . esc_attr( awbd_label( $es ) ) . '" loading="lazy"></p>'
		. '<p>' . ( $es ? 'Copia este código en tu sitio web. Es opcional: tu anuncio es gratis y no exige ningún enlace.' : 'Copy this code onto your website. Optional: your listing is free and never requires a link back.' ) . '</p>'
		. '<textarea readonly rows="3" onclick="this.select()" style="width:100%;font-size:13px">' . esc_textarea( awbd_snippet( $id, $es ) ) . '</textarea></details></div>';
	return $h;
}
add_action( 'get_footer', function () {
	if ( ! is_singular( awbd_TYPES ) || ! in_array( get_post_type(), array( 'tbiz' ), true ) ) { return; }
	echo '<div style="max-width:1200px;margin:0 auto;padding:0 15px">' . awbd_box( get_queried_object_id() ) . '</div>'; // phpcs:ignore
}, 2 );
/* Rename paid-sounding "Featured on" badge text in existing share kit; add rel="ugc nofollow" to outgoing links (sponsored if Featured). */
add_action( 'template_redirect', function () {
	$single = is_singular( awbd_TYPES ); $id = $single ? get_queried_object_id() : 0;
	ob_start( function ( $html ) use ( $single, $id ) {
		$html = str_replace( array( '"Featured on Discover Australia" badge for your website', 'Featured on Discover Australia' ), array( 'Get your badge (optional): "Find us on Discover Australia"', 'Find us on Discover Australia' ), $html );
		if ( ! $single || false === stripos( $html, '<html' ) ) { return $html; }
		$feat = get_post_meta( $id, '_featured', true ) || get_post_meta( $id, 'aw_featured', true );
		$host = wp_parse_url( home_url(), PHP_URL_HOST );
		return preg_replace_callback( '#<a\s[^>]*href=["\'](https?://[^"\']+)["\'][^>]*>#i', function ( $m ) use ( $host, $feat ) {
			$h = wp_parse_url( $m[1], PHP_URL_HOST );
			if ( ! $h || $h === $host || substr( $h, -strlen( '.' . $host ) ) === '.' . $host ) { return $m[0]; }
			$tag = $m[0]; $need = $feat ? array( 'sponsored' ) : array( 'ugc', 'nofollow' );
			if ( preg_match( '#\srel=(["\'])(.*?)\1#i', $tag, $r ) ) {
				$rels = preg_split( '/\s+/', trim( $r[2] ) );
				if ( in_array( 'sponsored', $rels, true ) || in_array( 'license', $rels, true ) ) { return $tag; }
				$rels = array_unique( array_merge( $rels, $need ) );
				return str_replace( $r[0], ' rel="' . implode( ' ', $rels ) . '"', $tag );
			}
			return substr( $tag, 0, -1 ) . ' rel="' . implode( ' ', $need ) . '">';
		}, $html );
	} );
}, 0 );
