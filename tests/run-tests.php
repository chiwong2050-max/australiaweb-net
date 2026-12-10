<?php
/**
 * tests/run-tests.php — small, dependency-free test runner for the 2026-12-10 fixes.
 *
 *   Run:  php tests/run-tests.php
 *
 * Everything here runs on a plain PHP CLI: no WordPress and no database needed. It does three things:
 *   1. php -l on every file these fixes touch, so a broken edit is caught before it is pushed.
 *   2. Loads the real tools/seo-title-audit.php helpers (through its AWSTA_LIB hook) and checks --type/--limit/--offset
 *      parsing plus the title normalisation the audit relies on.
 *   3. Static regression guards: the security fix (no unlimited aw_ts_lazy skip) and the other requested changes must
 *      still be present in the source, so a later edit cannot silently undo them.
 *
 * Exit code 0 = every test passed, 1 = one or more failed.
 */

$ROOT = dirname( __DIR__ );
$pass = 0;
$fail = 0;
$fails = array();

function ok( $name ) { global $pass; $pass++; echo "  PASS  $name\n"; }
function bad( $name, $why ) { global $fail, $fails; $fail++; $fails[] = $name . ' — ' . $why; echo "  FAIL  $name — $why\n"; }
function check( $name, $cond, $why = '' ) { $cond ? ok( $name ) : bad( $name, $why ?: 'condition false' ); }
function src( $root, $f ) { return (string) file_get_contents( $root . '/' . $f ); }

$files = array(
	'public_html/wp-content/mu-plugins/zz-aw-cls.php',
	'public_html/wp-content/mu-plugins/zz-catx-phone.php',
	'public_html/wp-content/mu-plugins/zz-feedback.php',
	'public_html/wp-content/mu-plugins/catx-lang-btn.js',
	'public_html/wp-content/plugins/listing-claim/listing-claim.php',
	'tools/seo-title-audit.php',
	'public_html/wp-content/mu-plugins/zz-aw-seo-doctor-20261211.php',
);

echo "\n1) php -l\n";
foreach ( $files as $f ) {
	$p = $ROOT . '/' . $f;
	if ( ! is_file( $p ) ) { bad( "lint $f", 'file missing' ); continue; }
	if ( '.php' !== substr( $f, -4 ) ) { echo "  skip  lint $f (not PHP)\n"; continue; }
	$out = array(); $rc = 0;
	exec( escapeshellarg( PHP_BINARY ) . ' -l ' . escapeshellarg( $p ) . ' 2>&1', $out, $rc );
	check( "lint $f", 0 === $rc, implode( ' ', $out ) );
}

echo "\n2) seo-title-audit helpers\n";
define( 'ABSPATH', $ROOT );   // stop the script trying to load WordPress
define( 'AWSTA_LIB', true );  // load the helpers only, do not run the audit
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
$GLOBALS['argv'] = array( 'tools/seo-title-audit.php', '--type=place', '--limit=5000', '--offset=10000' );
require $ROOT . '/tools/seo-title-audit.php';

if ( ! function_exists( 'awsta_opt' ) ) {
	bad( 'awsta_opt defined', 'function not defined (AWSTA_LIB hook missing?)' );
} else {
	check( 'awsta_opt --type',   'place'   === awsta_opt( 'type' ),   'got ' . var_export( awsta_opt( 'type' ), true ) );
	check( 'awsta_opt --limit',  '5000'    === awsta_opt( 'limit' ),  'got ' . var_export( awsta_opt( 'limit' ), true ) );
	check( 'awsta_opt --offset', '10000'   === awsta_opt( 'offset' ), 'got ' . var_export( awsta_opt( 'offset' ), true ) );
	check( 'awsta_opt default',  'D'       === awsta_opt( 'missing', 'D' ), 'default not returned' );
	$GLOBALS['argv'] = array( 'x', 'type=category' );
	check( 'awsta_opt bare name=value', 'category' === awsta_opt( 'type' ), 'got ' . var_export( awsta_opt( 'type' ), true ) );
	putenv( 'AWSTA_ARGS=--type=aw_place --limit=50 --offset=100' );
	$GLOBALS['argv'] = array( 'x' );
	check( 'awsta_opt reads AWSTA_ARGS', 'aw_place' === awsta_opt( 'type' ) && '50' === awsta_opt( 'limit' ) && '100' === awsta_opt( 'offset' ), 'AWSTA_ARGS not read' );
	$GLOBALS['argv'] = array( 'x', '--type=category' );
	check( 'awsta_opt command line wins over AWSTA_ARGS', 'category' === awsta_opt( 'type' ), 'argv should take precedence' );
	putenv( 'AWSTA_ARGS' );
}

if ( function_exists( 'awsta_norm' ) ) {
	check( 'awsta_norm strips brand', 'stuart highway' === awsta_norm( 'Stuart Highway – Australia Web' ), 'got ' . var_export( awsta_norm( 'Stuart Highway – Australia Web' ), true ) );
	check( 'awsta_norm collapses spaces', 'a b' === awsta_norm( "  A \n B  " ), 'got ' . var_export( awsta_norm( "  A \n B  " ), true ) );
	check( 'awsta_norm lowercases', 'great ocean road' === awsta_norm( 'Great Ocean Road' ), 'got ' . var_export( awsta_norm( 'Great Ocean Road' ), true ) );
} else {
	bad( 'awsta_norm defined', 'function not defined' );
}

echo "\n3) regression guards (the requested changes must stay in the source)\n";
$lc = src( $ROOT, 'public_html/wp-content/plugins/listing-claim/listing-claim.php' );
check( 'claim: unlimited aw_ts_lazy skip is gone', 0 === preg_match( '/aw_ts_lazy[\s\S]{0,60}return true/', $lc ), 'the unconditional skip came back' );
check( 'claim: 3-per-IP-per-hour lazy fallback added', false !== strpos( $lc, "lcv_rl( 'lazy' . lcv_iph(), 3, HOUR_IN_SECONDS )" ), 'missing the 3/hour limit' );
check( 'claim: prints the always-on lazy field script', false !== strpos( $lc, "getElementById('claim')" ) && false !== strpos( $lc, "i.name=\"aw_ts_lazy\"" ), 'missing the submit-time aw_ts_lazy script' );
check( 'claim: keeps honeypot + fill-time guard', false !== strpos( $lc, "\$_POST['lcv_hp']" ) && false !== strpos( $lc, "'lcv_t'" ), 'honeypot/fill-time guard missing' );

$ph = src( $ROOT, 'public_html/wp-content/mu-plugins/zz-catx-phone.php' );
check( 'phone: lazy path limited to 2/hour', false !== strpos( $ph, "catx_as_hit('cxp_lazy',2,HOUR_IN_SECONDS)" ), 'missing limit' );

$fb = src( $ROOT, 'public_html/wp-content/mu-plugins/zz-feedback.php' );
check( 'feedback: lazy path limited to 2/hour', false !== strpos( $fb, "catx_as_hit('fb_lazy',2,HOUR_IN_SECONDS)" ), 'missing limit' );
check( 'feedback: lazy flag no longer depends on SK', false === strpos( $fb, "if(!tok&&SK)fd.append('aw_ts_lazy','1');" ), 'the SK-gated lazy flag came back' );
check( 'feedback: always sends aw_ts_lazy when no token', false !== strpos( $fb, "if(!tok&&!fd.get('cf-turnstile-response')&&!fd.get('aw_ts_lazy'))fd.append('aw_ts_lazy','1');" ), 'missing the token-only lazy flag' );

$cls = src( $ROOT, 'public_html/wp-content/mu-plugins/zz-aw-cls.php' );
check( 'cls: mobile language button forced white', false !== strpos( $cls, "nav#site-navigation #catx-lang-btn{color:#fff!important;border-color:#fff!important}" ), 'missing white force' );
check( 'cls: menu bar uses flex-wrap:wrap', false !== strpos( $cls, "nav#site-navigation .inside-navigation{display:flex;align-items:center;flex-wrap:wrap}" ), 'menu bar is not wrapping' );
check( 'cls: ad-bar row rules present', false !== strpos( $cls, ".google-auto-placed" ) && false !== strpos( $cls, "flex:0 0 100%!important" ) && false !== strpos( $cls, "order:100" ), 'missing the Google ad-bar rules' );

$js = src( $ROOT, 'public_html/wp-content/mu-plugins/catx-lang-btn.js' );
check( 'js: language button re-copies menu colour after load', false !== strpos( $js, "addEventListener('load',paint)" ), 'missing after-load re-copy' );

$au = src( $ROOT, 'tools/seo-title-audit.php' );
check( 'audit: reads --offset', false !== strpos( $au, "awsta_opt( 'offset'" ), 'missing offset option' );
check( 'audit: passes offset to the query', 1 === preg_match( '/[\'"]offset[\'"]\s*=>\s*\$offset/', $au ), 'offset not used in the query' );
check( 'audit: reads AWSTA_ARGS for wp eval-file', false !== strpos( $au, "getenv( 'AWSTA_ARGS' )" ), 'missing AWSTA_ARGS support' );

echo "\n4) SEO doctor 2026-12-11 (near-miss targets + head tags)\n";
$sd = src( $ROOT, 'public_html/wp-content/mu-plugins/zz-aw-seo-doctor-20261211.php' );
check( 'seo: applecross near-miss target present', false !== strpos( $sd, '/places/wa/applecross-art-framing-applecross/' ), 'missing the Applecross landing path' );
check( 'seo: ghana near-miss target present', false !== strpos( $sd, '/world/ghana/type/mountain-peak/' ), 'missing the Ghana mountain-peak landing path' );
check( 'seo: applecross targets "art gallery"', false !== strpos( $sd, 'art gallery in Applecross' ), 'the Applecross H1 does not name an art gallery' );
check( 'seo: ghana targets "Mountains in Ghana" and the map', false !== strpos( $sd, 'Mountains in Ghana and their location map' ), 'the Ghana title/H1 does not carry the query words' );
check( 'seo: an opening paragraph (awsd-lead) is printed on both targets', 2 === substr_count( $sd, 'class="awsd-lead"' ), 'expected the first-paragraph lead on both targets' );
check( 'seo: overrides archive H1 (type page)', false !== strpos( $sd, "add_filter( 'get_the_archive_title'" ) && false !== strpos( $sd, "\$x['h1']" ), 'type-page H1 not overridden' );
check( 'seo: overrides place H1 (the_title)', false !== strpos( $sd, "add_filter( 'the_title'" ), 'place H1 not overridden' );
check( 'seo: fills empty meta description from real data', false !== strpos( $sd, 'function awsd_auto()' ) && false !== strpos( $sd, "rank_math/frontend/description" ), 'missing the data-built description fallback' );
check( 'seo: safety net emits a description tag only when missing', false !== strpos( $sd, '<meta name="description" content="' ), 'missing the head-tag safety net' );
check( 'seo: does not touch robots/noindex', false === strpos( $sd, 'frontend/robots' ) && false === strpos( $sd, "'wp_robots'" ) && false === strpos( $sd, 'X-Robots-Tag' ), 'this file must not change robots rules' );
check( 'seo: does not add ads', false === strpos( $sd, 'adsbygoogle' ), 'this file must not add ad code' );
check( 'seo: does not add redirects', false === strpos( $sd, 'wp_redirect' ) && false === strpos( $sd, 'wp_safe_redirect' ), 'this file must not change redirects' );

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo "PASS $pass  FAIL $fail\n";
if ( $fail ) {
	echo "\nFailed:\n";
	foreach ( $fails as $f ) { echo "  - $f\n"; }
	exit( 1 );
}
echo "All tests passed.\n";
exit( 0 );
