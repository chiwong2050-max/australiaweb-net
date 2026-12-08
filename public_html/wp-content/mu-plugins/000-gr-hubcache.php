<?php
/* Plugin Name: Growth hub page cache (t2586u, 11 Nov 2026) - gzip file cache for anonymous GETs of hub landing pages only
 * (same pattern as LocalUSA 000-lu-pagecache.php). Per-site path pattern + lifetime below.
 * Off switch: create wp-content/cache/grhub/OFF, or delete this file. Undo: /root/bk/growth-recipe-20261111/UNDO.sh */
if ( PHP_SAPI === 'cli' || ( defined( 'WP_ADMIN' ) && WP_ADMIN ) || defined( 'DOING_CRON' ) ) return;
function grhc_cfg() {
	$h = preg_replace( '/^www\./', '', strtolower( $_SERVER['HTTP_HOST'] ?? '' ) );
	$c = array(
		'findacarer.app'   => array( '~^/find/[a-z-]+/([a-z0-9-]+/){0,2}$~', 21600 ),
		'eatzap.app'       => array( '~^/eat/[a-z]{2}/([a-z0-9-]+/){0,2}$~', 900 ),
		'australiaweb.net' => array( '~^/places/[a-z0-9-]+/in/[a-z0-9-]+/$~', 21600 ),
		'beautytherapy.app' => array( '~^/(in/[a-z0-9-]+/([a-z0-9-]+/)?|service/[a-z0-9-]+/in/[a-z0-9-]+/)$~', 21600 ),
		'massagetherapy.place' => array( '~^/(in/[a-z0-9-]+/([a-z0-9-]+/)?|service/[a-z0-9-]+/in/[a-z0-9-]+/)$~', 21600 ),
		'therapies.place' => array( '~^/(in/[a-z0-9-]+/([a-z0-9-]+/)?|service/[a-z0-9-]+/in/[a-z0-9-]+/)$~', 21600 ),
		'openchildcare.org' => array( '~^/childcare/([a-z]{2}/([a-z0-9-]+/){0,2})?$~', 21600 ),
		'ausstay.app' => array( '~^/(in/[a-z0-9-]+/([a-z0-9-]+/)?|type/[a-z0-9-]+/in/[a-z0-9-]+/)$~', 21600 ),
	);
	return $c[ $h ] ?? null;
}
function grhc_key() {
	static $k = null; if ( null !== $k ) return $k; $k = false;
	if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== 'GET' || ! empty( $_GET ) ) return false;
	$cfg = grhc_cfg(); if ( ! $cfg ) return false;
	$p = strtok( $_SERVER['REQUEST_URI'] ?? '', '?' );
	if ( strlen( $p ) > 200 || ! preg_match( $cfg[0], $p ) || preg_match( '~/[0-9]+-~', $p ) || preg_match( '~/page/~', $p ) ) return false;
	foreach ( array_keys( $_COOKIE ) as $c ) if ( preg_match( '~^(wordpress_|wp-postpass|comment_author|wp_lang|ez_claim)~', $c ) ) return false;
	if ( is_file( WP_CONTENT_DIR . '/cache/grhub/OFF' ) ) return false;
	$m = preg_match( '/Mobile|Android|Silk\/|Kindle|BlackBerry|Opera Mini|Opera Mobi/', $_SERVER['HTTP_USER_AGENT'] ?? '' ) ? 'm' : 'd';
	$h = md5( strtolower( $_SERVER['HTTP_HOST'] ?? '' ) . $p . $m );
	return $k = WP_CONTENT_DIR . '/cache/grhub/' . substr( $h, 0, 2 ) . '/' . $h . '.html.gz';
}
$grhc_f = grhc_key();
if ( $grhc_f && is_file( $grhc_f ) && time() - filemtime( $grhc_f ) < grhc_cfg()[1] ) {
	$gz = file_get_contents( $grhc_f );
	if ( $gz !== false && strlen( $gz ) > 500 ) {
		@ini_set( 'zlib.output_compression', '0' );
		header( 'Content-Type: text/html; charset=UTF-8' ); header( 'X-GR-HCache: HIT' ); header( 'Vary: Accept-Encoding' );
		header( 'Cache-Control: public, max-age=300, s-maxage=' . (int) grhc_cfg()[1] );
		if ( false !== stripos( $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip' ) ) { header( 'Content-Encoding: gzip' ); header( 'Content-Length: ' . strlen( $gz ) ); echo $gz; }
		else echo gzdecode( $gz );
		exit;
	}
}
if ( $grhc_f ) add_action( 'template_redirect', function () use ( $grhc_f ) {
	if ( is_user_logged_in() || is_404() || is_preview() ) return;
	header( 'X-GR-HCache: MISS' );
	ob_start( function ( $h ) use ( $grhc_f ) {
		if ( http_response_code() !== 200 || strlen( $h ) < 5000 || stripos( $h, '</html>' ) === false || stripos( $h, 'critical error' ) !== false ) return $h;
		foreach ( headers_list() as $x ) { if ( stripos( $x, 'Set-Cookie:' ) === 0 ) return $h; if ( stripos( $x, 'Content-Type:' ) === 0 && stripos( $x, 'text/html' ) === false ) return $h; if ( stripos( $x, 'Cache-Control:' ) === 0 && preg_match( '~no-store|private~i', $x ) ) return $h; }
		$d = dirname( $grhc_f ); if ( ! is_dir( $d ) ) @mkdir( $d, 0755, true );
		$t = $grhc_f . '.' . getmypid() . '.tmp'; if ( @file_put_contents( $t, gzencode( $h, 6 ) ) ) @rename( $t, $grhc_f );
		return $h;
	} );
}, 0 );
add_action( 'grhc_sweep', function () { $lim = time() - 86400; foreach ( (array) glob( WP_CONTENT_DIR . '/cache/grhub/*/*.gz' ) as $f ) if ( @filemtime( $f ) < $lim ) @unlink( $f ); } );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'grhc_sweep' ) ) wp_schedule_event( time() + 900, 'daily', 'grhc_sweep' ); } );
