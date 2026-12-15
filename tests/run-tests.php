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
	// Trip planner port (2026-12-15).
	'public_html/wp-content/mu-plugins/zz-aw-trip-planner.php',
	'public_html/wp-content/mu-plugins/awtrip/awtrip-lib.php',
	'public_html/wp-content/mu-plugins/awtrip/awtrip-http.php',
	'public_html/wp-content/mu-plugins/awtrip/awtrip-rest.php',
	'public_html/wp-content/mu-plugins/awtrip/awtrip-pages.php',
	'public_html/wp-content/mu-plugins/awtrip/awtrip.js',
	'public_html/wp-content/mu-plugins/awtrip/awtrip.css',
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

echo "\n5) trip planner port (2026-12-15)\n";
$tp_entry = src( $ROOT, 'public_html/wp-content/mu-plugins/zz-aw-trip-planner.php' );
check( 'trip: entry points at awtrip/ folder', 4 === substr_count( $tp_entry, "require_once __DIR__ . '/awtrip/awtrip-" ), 'expected 4 requires' );

$tp_pages = src( $ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-pages.php' );
check( 'trip: planner + plan are noindex', false !== strpos( $tp_pages, "'noindex' => true" ) && false !== strpos( $tp_pages, 'X-Robots-Tag: noindex, follow' ), 'form/plan noindex missing' );
check( 'trip: robots.txt keeps crawlers out of /trip/', false !== strpos( $tp_pages, 'Disallow: /trip/' ), 'robots disallow missing' );
check( 'trip: sitemap + llms.txt are served', false !== strpos( $tp_pages, '/aw-trip-planner.xml' ) && false !== strpos( $tp_pages, 'llms.txt' ), 'sitemap/llms.txt missing' );
check( 'trip: Leaflet json+css enqueued only on planner/plan', 1 === preg_match( '/\$v === \'planner\' \|\| \$v === \'plan\'/', $tp_pages ), 'script is not limited to the planner pages' );
check( 'trip: FAQ carries FAQPage schema', false !== strpos( $tp_pages, "'@type' => 'FAQPage'" ), 'FAQPage JSON-LD missing' );
check( 'trip: feedback form marks itself for the site antispam', false !== strpos( $tp_pages, 'data-awts-fetch' ), 'form not wired to lazy Turnstile' );

$tp_js = src( $ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip.js' );
check( 'trip: map does not move on accidental touch', false !== strpos( $tp_js, 'scrollWheelZoom: false' ), 'scrollWheelZoom guard missing' );
check( 'trip: Turnstile api is NOT loaded on page load', false === strpos( $tp_js, 'turnstile/v0/api.js' ) && false === strpos( $tp_js, 'challenges.cloudflare.com' ), 'the planner must not load Turnstile itself' );

$tp_all = $tp_entry . src( $ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-lib.php' ) . src( $ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-http.php' ) . src( $ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-rest.php' ) . $tp_pages;
foreach ( array( 'better-auth', 'ANYTHING_', 'NEXT_PUBLIC_CREATE_', '@neondatabase', 'object-storage', 'adsbygoogle', 'api_key', 'SECRET_KEY', 'password' ) as $ban ) {
	check( "trip: left out Anything-only name '$ban'", false === stripos( $tp_all, $ban ), 'the old build name came along' );
}
check( 'trip: no secrets or keys in the alotted files', 0 === preg_match( '/(sk_live|sk_test|Bearer\s+[A-Za-z0-9])/', $tp_all ), 'a key-like string appeared' );

echo "\n6) smarter stop suggestions (corridor, interests, spread, fallback, links)\n";
require_once $ROOT . '/public_html/wp-content/mu-plugins/awtrip/awtrip-lib.php';

/* A straight north-to-south route to measure places against. */
$line = array(
	array('latitude' => -33.0, 'longitude' => 151.0),
	array('latitude' => -34.0, 'longitude' => 151.0),
);
$on_line = array('name' => 'On the line', 'latitude' => -33.05, 'longitude' => 151.00, 'type_slug' => 'lookout');
$near    = array('name' => 'Nearby',      'latitude' => -33.50, 'longitude' => 151.02, 'type_slug' => 'beach');
$far     = array('name' => 'Far away',    'latitude' => -33.50, 'longitude' => 151.50, 'type_slug' => 'beach');

check( 'corridor: a place on the line reads ~zero distance', awtrip_route_distance_m($on_line, $line) < 50, 'got ' . awtrip_route_distance_m($on_line, $line) );
check( 'corridor: a place well off the route reads far', awtrip_route_distance_m($far, $line) > 15000, 'got ' . awtrip_route_distance_m($far, $line) );
$picks = awtrip_corridor_picks(array($on_line, $near, $far), $line, array(), 'normal', 15000);
$pnames = array_map(function ($p) { return $p['name']; }, $picks);
check( 'corridor: only places inside 15 km are kept', in_array('On the line', $pnames, true) && !in_array('Far away', $pnames, true), 'got ' . implode(',', $pnames) );
check( 'corridor: picks are ordered along the route', count($picks) > 1 && $picks[0]['pos_m'] <= $picks[count($picks) - 1]['pos_m'], 'not ordered' );

/* A place near the day's start or finish is preferred (overnight towns). */
$mid  = array('name' => 'Mid',  'latitude' => -33.50, 'longitude' => 151.0, 'type_slug' => 'attraction');
$endz = array('name' => 'End',  'latitude' => -33.95, 'longitude' => 151.0, 'type_slug' => 'attraction');
check( 'corridor: the route length is measured', awtrip_line_length_m($line) > 100000, 'got ' . awtrip_line_length_m($line) );
$end_picks = awtrip_corridor_picks(array($mid, $endz), $line, array(), 'relaxed', 15000);
$scores = array();
foreach ($end_picks as $p) { $scores[$p['name']] = $p['score']; }
check( 'corridor: a place near the finish is preferred', isset($scores['End'], $scores['Mid']) && $scores['End'] > $scores['Mid'], 'scores ' . json_encode($scores) );

/* Visitor interests -> aw_type terms. */
$terms = awtrip_interest_terms();
check( 'interests: Beaches maps to the beach term', array('beach') === $terms['Beaches'], 'wrong map' );
check( 'interests: Nature maps to the four nature terms', array('national-park', 'nature-reserve', 'waterfall', 'mountain-peak') === $terms['Nature'], 'wrong map' );
check( 'interests: a first-interest match scores 2', 2 === awtrip_interest_score('national-park', array('Nature')), 'wrong score' );
check( 'interests: a later-interest match scores 1', 1 === awtrip_interest_score('national-park', array('Beaches', 'Nature')), 'wrong score' );
check( 'interests: no match scores 0', 0 === awtrip_interest_score('national-park', array('Beaches')), 'wrong score' );

/* Spreading: clustered picks are dropped and the result spreads out. */
$spread_in = array(
	array('name' => 'A', 'pos_m' => 0,     'dist_m' => 0, 'score' => 0),
	array('name' => 'B', 'pos_m' => 1000,  'dist_m' => 0, 'score' => 0),
	array('name' => 'C', 'pos_m' => 5000,  'dist_m' => 0, 'score' => 0),
	array('name' => 'D', 'pos_m' => 9000,  'dist_m' => 0, 'score' => 0),
	array('name' => 'E', 'pos_m' => 20000, 'dist_m' => 0, 'score' => 0),
);
$spread = awtrip_spread_picks($spread_in, 3, 4000);
$snames = array_map(function ($p) { return $p['name']; }, $spread);
check( 'spread: picks avoid clusters along the route', array('A', 'C', 'D') === $snames, 'got ' . implode(',', $snames) );

/* Overpass fallback decision. */
check( 'fallback: too few local picks asks Overpass', true === awtrip_needs_places_fallback(1, false, false), 'should be true' );
check( 'fallback: two local picks can stand alone', false === awtrip_needs_places_fallback(2, false, false), 'should be false' );
check( 'fallback: a meal is asked from Overpass', true === awtrip_needs_places_fallback(5, true, false), 'should be true' );
check( 'fallback: fuel is asked from Overpass', true === awtrip_needs_places_fallback(5, false, true), 'should be true' );

/* Backoff timing for a busy public server. */
check( 'backoff: 429/502/503/504 count as busy', awtrip_overpass_is_busy(429) && awtrip_overpass_is_busy(502) && awtrip_overpass_is_busy(503) && awtrip_overpass_is_busy(504) && !awtrip_overpass_is_busy(200), 'wrong busy set' );
check( 'backoff: delays are 1 s then 3 s', array(1, 3) === awtrip_overpass_retry_delays(), 'wrong delays' );
check( 'backoff: first wait is 1 s', 1 === awtrip_backoff_seconds(0), 'wrong wait' );
check( 'backoff: second wait is 3 s', 3 === awtrip_backoff_seconds(1), 'wrong wait' );
check( 'backoff: honours Retry-After', 5 === awtrip_backoff_seconds(0, 5), 'wrong wait' );
check( 'backoff: caps a huge Retry-After at 10 s', 10 === awtrip_backoff_seconds(0, 99), 'wrong cap' );

/* Place-page link building. */
check( 'links: place page path matches the site pattern', '/places/nsw/burragula-lookout-north-harbour/' === awtrip_place_path('nsw', 'burragula-lookout-north-harbour'), 'wrong path' );
check( 'links: a path needs both parts', '' === awtrip_place_path('', 'x'), 'should be empty' );
check( 'links: category label is human readable', 'National park' === awtrip_type_label('national-park'), 'wrong label' );
check( 'links: category maps to a planner kind', 'waterfall' === awtrip_place_kind('waterfall') && 'zoo' === awtrip_place_kind('zoo-wildlife'), 'wrong kind' );

/* Day count: a long drive is split to match the days requested. */
$mel = array('name' => 'Melbourne', 'latitude' => -37.8136, 'longitude' => 144.9631);
$syd = array('name' => 'Sydney', 'latitude' => -33.8688, 'longitude' => 151.2093);
$filled = awtrip_fill_days($mel, array(array($syd)), 2, 4);
check( 'days: a long drive asked as two days gives two days', 2 === count($filled), 'got ' . count($filled) );
check( 'days: the split happens at an overnight point', isset($filled[0][0]['kind']) && 'overnight' === $filled[0][0]['kind'], 'no overnight waypoint' );
$short = array('name' => 'Nearby', 'latitude' => -33.9, 'longitude' => 151.2);
$not_filled = awtrip_fill_days($syd, array(array($short)), 3, 4);
check( 'days: a short drive is not split just to reach the day count', 1 === count($not_filled), 'got ' . count($not_filled) );

echo "\n7) stop spread, overnight towns and the plan budget (2026-12-15)\n";

/* 7a. No stops within 40 km of a day's start, unless the whole leg is short. */
$c_line = array(
	array('latitude' => -30.0, 'longitude' => 150.0),
	array('latitude' => -31.8, 'longitude' => 150.0),
);
$c_in = array(
	array('name' => 'Start Cafe',  'latitude' => -30.20, 'longitude' => 150.00, 'type_slug' => 'attraction'),
	array('name' => 'Mid Lookout', 'latitude' => -30.90, 'longitude' => 150.00, 'type_slug' => 'lookout'),
	array('name' => 'Far Beach',   'latitude' => -31.60, 'longitude' => 150.00, 'type_slug' => 'beach'),
);
$c_picks = awtrip_corridor_picks($c_in, $c_line, array(), 'normal', 15000, 4000, AWTRIP_START_SKIP_M);
$c_names = array_map(function ($p) { return $p['name']; }, $c_picks);
check( 'corridor: nothing within 40 km of the start is kept', ! in_array('Start Cafe', $c_names, true), 'got ' . implode(',', $c_names) );
check( 'corridor: later stops are still kept', in_array('Mid Lookout', $c_names, true) && in_array('Far Beach', $c_names, true), 'got ' . implode(',', $c_names) );

$short_line = array(
	array('latitude' => -30.0, 'longitude' => 150.0),
	array('latitude' => -30.54, 'longitude' => 150.0),
);
$short_in = array( array('name' => 'Near start', 'latitude' => -30.09, 'longitude' => 150.0, 'type_slug' => 'lookout') );
$short_picks = awtrip_corridor_picks($short_in, $short_line, array(), 'relaxed', 15000, 4000, AWTRIP_START_SKIP_M);
$short_names = array_map(function ($p) { return $p['name']; }, $short_picks);
check( 'corridor: a short leg keeps its near-start stop', in_array('Near start', $short_names, true), 'got ' . implode(',', $short_names) );

/* 7b. Even spacing: stops are chosen across equal segments, not clustered. */
$even_in = array(
	array('name' => 'C1', 'pos_m' => 10000,  'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
	array('name' => 'C2', 'pos_m' => 15000,  'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
	array('name' => 'C3', 'pos_m' => 20000,  'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
	array('name' => 'C4', 'pos_m' => 30000,  'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
	array('name' => 'F1', 'pos_m' => 150000, 'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
	array('name' => 'F2', 'pos_m' => 190000, 'dist_m' => 0, 'score' => 0, 'type_slug' => 'lookout'),
);
$even = awtrip_segment_picks($even_in, 200000, 4, 2, 0);
$even_names = array_map(function ($p) { return $p['name']; }, $even);
$far_count = 0; foreach ($even as $p) { if ($p['pos_m'] >= 100000) $far_count++; }
check( 'spacing: at most two picks sit in one half', count($even) - $far_count <= 2, 'got ' . implode(',', $even_names) );
check( 'spacing: some picks reach the second half', $far_count >= 1, 'got ' . implode(',', $even_names) );

/* 7c. Generic names are demoted, scenic types and richer places come first. */
check( 'rank: "Street Art" is a generic name', true === awtrip_is_generic_name('Street Art') );
check( 'rank: "City Skyline Views" is a generic name', true === awtrip_is_generic_name('City Skyline Views') );
check( 'rank: an empty name is generic', true === awtrip_is_generic_name('') );
check( 'rank: a real place name is not generic', false === awtrip_is_generic_name('Bondi Beach') );
check( 'rank: a lookout is a scenic type', 2 === awtrip_scenic_tier('lookout') );
check( 'rank: a museum is second tier', 1 === awtrip_scenic_tier('museum-gallery') );
check( 'rank: an unknown type is not scenic', 0 === awtrip_scenic_tier('') );
check( 'rank: richness counts desc, website and wikidata', 2 === awtrip_place_richness(array('desc' => 'x', 'website' => 'y', 'wikidata' => '')) );

$generic_art = array('name' => 'Street Art', 'type_slug' => 'attraction', 'desc' => '', 'website' => 'w', 'wikidata' => 'q', 'score' => 9, 'dist_m' => 0, 'pos_m' => 0);
$scenic_lk   = array('name' => 'Eagle Lookout', 'type_slug' => 'lookout', 'desc' => '', 'website' => '', 'wikidata' => '', 'score' => 0, 'dist_m' => 0, 'pos_m' => 1000);
check( 'rank: a scenic lookout outranks "Street Art"', awtrip_pick_rank_cmp($scenic_lk, $generic_art) < 0, 'lookout should sort first' );
$gr = awtrip_segment_picks(array($generic_art, $scenic_lk), 200000, 1, 2, 0);
check( 'rank: the checker prefers the scenic stop over a higher-scoring generic one', 'Eagle Lookout' === $gr[0]['name'], 'got ' . $gr[0]['name'] );

$bare_park = array('name' => 'Bare Park', 'type_slug' => 'national-park', 'desc' => '', 'website' => '', 'wikidata' => '', 'score' => 0, 'dist_m' => 0, 'pos_m' => 0);
$rich_park = array('name' => 'Rich Park', 'type_slug' => 'national-park', 'desc' => 'A lovely park', 'website' => '', 'wikidata' => '', 'score' => 0, 'dist_m' => 0, 'pos_m' => 100);
$rp = awtrip_segment_picks(array($bare_park, $rich_park), 200000, 1, 2, 0);
check( 'rank: a described place is chosen over a bare one', 'Rich Park' === $rp[0]['name'], 'got ' . $rp[0]['name'] );

/* 7d. Overnight snapping to a real town (Melbourne to Sydney fixture). */
$town_fixture = array(
	array('name' => 'Albury-Wodonga', 'slug' => 'albury-wodonga', 'latitude' => -36.08, 'longitude' => 146.92, 'count' => 120, 'url' => 'https://australiaweb.net/area/albury-wodonga/'),
	array('name' => 'Wagga Wagga',    'slug' => 'wagga-wagga',    'latitude' => -35.12, 'longitude' => 147.37, 'count' => 90,  'url' => 'https://australiaweb.net/area/wagga-wagga/'),
	array('name' => 'Goulburn',       'slug' => 'goulburn',       'latitude' => -34.75, 'longitude' => 149.72, 'count' => 70,  'url' => 'https://australiaweb.net/area/goulburn/'),
	array('name' => 'Faraway Town',   'slug' => 'faraway',        'latitude' => -30.00, 'longitude' => 140.00, 'count' => 500, 'url' => ''),
);
$split_pt = array('latitude' => -36.05, 'longitude' => 146.95); /* roughly halfway, near Albury */
$town = awtrip_snap_overnight_town($split_pt, $town_fixture, 25, 1);
check( 'overnight: a split point snaps to a real town', is_array($town) && in_array($town['name'], array('Albury-Wodonga', 'Wagga Wagga', 'Goulburn'), true), 'got ' . json_encode($town) );
check( 'overnight: the nearest real town wins', is_array($town) && 'Albury-Wodonga' === $town['name'], 'got ' . (is_array($town) ? $town['name'] : 'null') );
check( 'overnight: the town keeps its area page link', is_array($town) && '' !== $town['url'], 'no url' );
check( 'overnight: a point with no town within 25 km snaps to nothing', null === awtrip_snap_overnight_town(array('latitude' => -25.0, 'longitude' => 130.0), $town_fixture, 25, 1) );

$two_towns = array(
	array('name' => 'Small Town', 'latitude' => -36.05, 'longitude' => 146.95, 'count' => 3,  'url' => ''),
	array('name' => 'Big Town',   'latitude' => -36.06, 'longitude' => 146.96, 'count' => 80, 'url' => ''),
);
$big = awtrip_snap_overnight_town($split_pt, $two_towns, 25, 1);
check( 'overnight: a bigger town is preferred', is_array($big) && 'Big Town' === $big['name'], 'got ' . (is_array($big) ? $big['name'] : 'null') );
check( 'overnight: a generic town name is ignored', null === awtrip_snap_overnight_town($split_pt, array(array('name' => 'Unnamed', 'latitude' => -36.05, 'longitude' => 146.95, 'count' => 50, 'url' => '')), 25, 1) );

/* 7e. The plan request has a hard time budget and degrades, never 5xx. */
check( 'budget: the plan budget is 12 seconds', 12.0 === AWTRIP_PLAN_BUDGET_S, 'got ' . AWTRIP_PLAN_BUDGET_S );
check( 'budget: the start skip is 40 km', 40000 === AWTRIP_START_SKIP_M, 'got ' . AWTRIP_START_SKIP_M );
$now = microtime(true);
check( 'budget: a fresh request still has time', ! awtrip_plan_expired($now) );
check( 'budget: time left counts down from the budget', awtrip_time_left($now) > 0 && awtrip_time_left($now) <= 12.0 );
check( 'budget: a request past 12 s is expired', awtrip_plan_expired($now - 13.0) );
check( 'budget: a custom budget is honoured (expired)', awtrip_plan_expired($now - 2.0, 1.0) );
check( 'budget: a custom budget is honoured (still time)', ! awtrip_plan_expired($now - 2.0, 5.0) );

$http_src = src($ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-http.php');
$rest_src = src($ROOT, 'public_html/wp-content/mu-plugins/awtrip/awtrip-rest.php');
check( 'source: silent cache wrappers are defined', false !== strpos($http_src, 'function awtrip_tget(') && false !== strpos($http_src, 'function awtrip_tset(') );
check( 'source: the rate limiter uses the safe cache wrapper', false !== strpos($rest_src, 'awtrip_tset(') && false === strpos($rest_src, 'set_transient(') );
check( 'source: the plan uses the 40 km start skip', false !== strpos($http_src, 'AWTRIP_START_SKIP_M') );
check( 'source: the REST plan falls back instead of erroring', false !== strpos($rest_src, 'awtrip_plain_plan') && false !== strpos($rest_src, 'catch (') );
check( 'source: overnight towns come from the aw_area taxonomy', false !== strpos($http_src, "'aw_area'") );
check( 'source: an overnight stop reads "Overnight in"', false !== strpos($http_src, "'Overnight in '") );

echo "\n8) corridor candidates, junk names, day split and the hard budget (2026-12-15)\n";

/* 8a. Melbourne to Sydney fixture: the corridor query still finds good stops
   past the old unordered first-400 cut-off, keeps three or more a day, and
   drops anything within 40 km of Melbourne. */
$along = function ($a, $b, $km) {
	$len = awtrip_straight_line_m($a, $b);
	$f = ($len > 0) ? ($km * 1000.0) / $len : 0.0;
	return array(
		'latitude'  => $a['latitude']  + $f * ($b['latitude']  - $a['latitude']),
		'longitude' => $a['longitude'] + $f * ($b['longitude'] - $a['longitude']),
	);
};
$mid = array('name' => 'Halfway', 'latitude' => $mel['latitude'] + ($syd['latitude'] - $mel['latitude']) / 2,
	'longitude' => $mel['longitude'] + ($syd['longitude'] - $mel['longitude']) / 2);
$day1_line = array(
	array('latitude' => $mel['latitude'], 'longitude' => $mel['longitude']),
	array('latitude' => $mid['latitude'], 'longitude' => $mid['longitude']),
);
$day2_line = array(
	array('latitude' => $mid['latitude'], 'longitude' => $mid['longitude']),
	array('latitude' => $syd['latitude'], 'longitude' => $syd['longitude']),
);
$day1_cands = array();
foreach ( array(
	array('Melbourne Museum', 10,  'museum-gallery'),
	array('Mount Fraser',    120,  'mountain-peak'),
	array('Sheoak Hill',     230,  'lookout'),
	array('Mount Barambogie', 330, 'mountain-peak'),
) as $row ) {
	$p = $along( $mel, $mid, $row[1] );
	$day1_cands[] = array('name' => $row[0], 'latitude' => $p['latitude'], 'longitude' => $p['longitude'], 'type_slug' => $row[2]);
}
$day2_cands = array();
foreach ( array(
	array('Gundagai Lookout', 60, 'lookout'),
	array('Mullengandra State Conservation Area', 190, 'nature-reserve'),
	array('Holbrook Lagoon', 320, 'nature-reserve'),
) as $row ) {
	$p = $along( $mid, $syd, $row[1] );
	$day2_cands[] = array('name' => $row[0], 'latitude' => $p['latitude'], 'longitude' => $p['longitude'], 'type_slug' => $row[2]);
}
$day1_picks = awtrip_corridor_picks_graceful( $day1_cands, $day1_line, array(), 'normal', 15000, 4000, AWTRIP_START_SKIP_M );
$day2_picks = awtrip_corridor_picks_graceful( $day2_cands, $day2_line, array(), 'normal', 15000, 4000, AWTRIP_START_SKIP_M );
$day1_names = array_map( function ($p) { return $p['name']; }, $day1_picks );
$day2_names = array_map( function ($p) { return $p['name']; }, $day2_picks );
check( 'corridor: day 1 of Melbourne to Sydney keeps three or more stops', count($day1_picks) >= 3, 'got ' . count($day1_picks) . ' (' . implode(',', $day1_names) . ')' );
check( 'corridor: day 2 of Melbourne to Sydney keeps three or more stops', count($day2_picks) >= 3, 'got ' . count($day2_picks) . ' (' . implode(',', $day2_names) . ')' );
$near_start = 0;
foreach ( $day1_picks as $p ) { if ( awtrip_straight_line_m($mel, $p) < AWTRIP_START_SKIP_M ) $near_start++; }
check( 'corridor: nothing is kept within 40 km of Melbourne', 0 === $near_start, 'got ' . $near_start . ' near-start stops' );
check( 'corridor: the good stop past the old cut-off survives', in_array('Mount Fraser', $day1_names, true), 'got ' . implode(',', $day1_names) );

/* 8b. Unordered-LIMIT regression: the bounding-box query with no ORDER BY is
   gone, and the ranked corridor query orders before it limits. */
check( 'ordered limit: the unordered bounding-box query is gone', false === strpos($http_src, 'function awtrip_local_candidates(') );
check( 'ordered limit: the corridor candidate query exists', false !== strpos($http_src, 'function awtrip_corridor_candidates(') );
$ord_pos = strpos($http_src, 'ORDER BY tier DESC, near_d2 ASC');
$lim_pos = strpos($http_src, 'LIMIT %d');
check( 'ordered limit: candidates are ordered before they are limited', false !== $ord_pos && false !== $lim_pos && $ord_pos < $lim_pos, 'no ORDER BY before LIMIT' );
check( 'ordered limit: the day loop reads the ranked corridor query', false !== strpos($http_src, 'awtrip_corridor_candidates($line, $corridor_m, 400)') );

/* 8c. Junk names (import codes, all-caps tokens, no letters, too few letters)
   are demoted behind real place names. */
check( 'junk: "MNP01" is a code, not a place', true === awtrip_is_junk_name('MNP01') );
check( 'junk: an all-caps alphanumeric is junk', true === awtrip_is_junk_name('NP 12 A') );
check( 'junk: a name with no letters is junk', true === awtrip_is_junk_name('1234') );
check( 'junk: fewer than four letters is junk', true === awtrip_is_junk_name('Mt A') );
check( 'junk: an empty name is junk', true === awtrip_is_junk_name('') );
check( 'junk: a real place name is not junk', false === awtrip_is_junk_name('Mount Fraser') );
$junk_place = array('name' => 'MNP01', 'type_slug' => 'lookout', 'desc' => 'x', 'website' => 'y', 'wikidata' => 'z', 'score' => 9, 'dist_m' => 0, 'pos_m' => 0);
$real_place = array('name' => 'Cape Lookout', 'type_slug' => 'lookout', 'desc' => '', 'website' => '', 'wikidata' => '', 'score' => 0, 'dist_m' => 0, 'pos_m' => 1000);
check( 'junk: a named place outranks a code-like one', awtrip_pick_rank_cmp($real_place, $junk_place) < 0, 'the code sorts first' );
$junk_pick = awtrip_spread_picks(array($junk_place, $real_place), 1, 0);
check( 'junk: the picker prefers a real name over a code', 'Cape Lookout' === $junk_pick[0]['name'], 'got ' . $junk_pick[0]['name'] );

/* 8d. Daily-limit split: a long drive at a low limit needs more than one day,
   a short one still fits in a single day. */
$long_stops = array();
foreach ( array(200, 400, 600) as $km ) {
	$p = $along( $mel, $syd, $km );
	$long_stops[] = array('name' => 'Stop ' . $km, 'latitude' => $p['latitude'], 'longitude' => $p['longitude']);
}
$min_days = awtrip_min_days_for_drive( $mel, $long_stops, 4 );
check( 'split: a long drive at 4 hours a day needs more than one day', $min_days >= 2, 'got ' . $min_days );
$close_stop = array('name' => 'Close by', 'latitude' => -37.9, 'longitude' => 145.0);
check( 'split: a short drive still fits in one day', 1 === awtrip_min_days_for_drive($mel, array($close_stop), 4), 'got ' . awtrip_min_days_for_drive($mel, array($close_stop), 4) );

/* 8e. Hard time budget: the whole request is capped, live legs are capped and
   skipped when the budget is nearly gone, and the partial plan is returned. */
check( 'budget: the builder caps the whole request with set_time_limit', false !== strpos($http_src, '@set_time_limit((int) ceil(AWTRIP_PLAN_BUDGET_S) + 8)') );
check( 'budget: the REST handler also caps the request', false !== strpos($rest_src, '@set_time_limit((int) ceil(AWTRIP_PLAN_BUDGET_S) + 8)') );
check( 'budget: live legs are skipped when the budget is nearly gone', false !== strpos($http_src, 'awtrip_use_estimate($partial, $started)') );
check( 'budget: live route calls get a capped timeout', false !== strpos($http_src, 'awtrip_get_leg($chain[$i], $chain[$i + 1], max(2.0, min(8.0, $left - 0.5)))') );
$budget_now = microtime(true);
check( 'budget: a fresh step does not force an estimate', false === awtrip_use_estimate(false, $budget_now) );
check( 'budget: an expired step forces an estimate', true === awtrip_use_estimate(false, $budget_now - 13.0) );
check( 'budget: a partial plan forces an estimate', true === awtrip_use_estimate(true, $budget_now) );

echo "\n9) daily driving limit and the strict 40 km start/end skip (2026-12-15)\n";

/* 9a. Brisbane to Cairns at three days and a five-hour limit: the limit wins,
   so the trip needs five or more days and every day is inside the limit. */
$bne = array('name' => 'Brisbane', 'latitude' => -27.4698, 'longitude' => 153.0251);
$cns = array('name' => 'Cairns',   'latitude' => -16.9186, 'longitude' => 145.7781);
$bne_cns = array();
foreach ( array(220, 470, 700, 900, 1080) as $km ) {
	$p = $along( $bne, $cns, $km );
	$bne_cns[] = array('name' => 'Stop ' . $km, 'latitude' => $p['latitude'], 'longitude' => $p['longitude']);
}
$need_days = awtrip_min_days_for_drive( $bne, $bne_cns, 5 );
check( 'limit: Brisbane to Cairns at 5 hours a day needs five or more days', $need_days >= 5, 'got ' . $need_days );
$limit_groups = awtrip_split_days_by_drive( $bne, $bne_cns, max(3, $need_days), 5 );
check( 'limit: the split gives five or more days', count($limit_groups) >= 5, 'got ' . count($limit_groups) );

$day_hours = function ($start, $groups) {
	$out = array(); $prev = $start;
	foreach ( $groups as $g ) {
		$s = 0.0;
		foreach ( $g as $st ) { $s += awtrip_estimate_leg($prev, $st)['duration_s']; $prev = $st; }
		$out[] = $s;
	}
	return $out;
};
$over_days = 0;
foreach ( $day_hours( $bne, $limit_groups ) as $s ) { if ( $s > 5 * 3600 + 60 ) $over_days++; }
check( 'limit: no day of the split is over the five-hour limit', 0 === $over_days, 'got ' . $over_days . ' over-limit days' );

/* 9b. A single long leg with no stop to cut at is still split into even days
   (the reported Brisbane to Cairns shape: one over-long first leg). */
$one_leg = awtrip_split_days_by_drive( $bne, array($cns), 6, 5 );
$one_over = 0;
foreach ( $day_hours( $bne, $one_leg ) as $s ) { if ( $s > 5 * 3600 + 60 ) $one_over++; }
check( 'limit: one long leg is cut into six even days', 6 === count($one_leg), 'got ' . count($one_leg) );
check( 'limit: none of those even days is over the limit', 0 === $one_over, 'got ' . $one_over . ' over' );

/* 9c. Strict 40 km start/end skip: a stop 39 km from the start and one 39 km
   from the trip end are dropped; one clear of both is kept. */
$skip_line = array(
	array('latitude' => -30.0, 'longitude' => 150.0),
	array('latitude' => -33.0, 'longitude' => 150.0),
);
$skip_places = array(
	array('name' => 'Too near start',      'latitude' => -30.35, 'longitude' => 150.0, 'type_slug' => 'lookout'), /* ~39 km */
	array('name' => 'Comfortably clear',   'latitude' => -30.60, 'longitude' => 150.0, 'type_slug' => 'lookout'), /* ~67 km */
	array('name' => 'Too near the finish','latitude' => -32.65, 'longitude' => 150.0, 'type_slug' => 'lookout'), /* ~39 km */
);
$skip_picks = awtrip_corridor_picks( $skip_places, $skip_line, array(), 'normal', 15000, 4000, AWTRIP_START_SKIP_M, AWTRIP_START_SKIP_M );
$skip_names = array_map( function ($p) { return $p['name']; }, $skip_picks );
check( 'skip: a stop 39 km from the start is dropped', ! in_array('Too near start', $skip_names, true), 'got ' . implode(',', $skip_names) );
check( 'skip: a stop 39 km from the trip end is dropped', ! in_array('Too near the finish', $skip_names, true), 'got ' . implode(',', $skip_names) );
check( 'skip: a stop clear of both ends is kept', in_array('Comfortably clear', $skip_names, true), 'got ' . implode(',', $skip_names) );

/* 9d. Both plan builders raise the day count from the limit, split evenly by
   drive time, and warn on any day that is still over. */
check( 'source: the live builder raises the days from the drive limit', false !== strpos($http_src, 'awtrip_min_days_for_drive($start, $ordered, $max_hours)') );
check( 'source: the fallback raises the days from the drive limit', false !== strpos($http_src, 'awtrip_min_days_for_drive($start, $ordered, $max_hours)') );
check( 'source: days are re-split evenly by drive time', 2 <= substr_count($http_src, 'awtrip_split_days_by_drive($start, $ordered, $target_days, $max_hours)'), 'both builders must use the drive-time split' );
check( 'source: a day still over the limit is warned about', false !== strpos($http_src, 'over your ') && false !== strpos($http_src, '-hour daily limit') );
check( 'source: a longer trip says so plainly', false !== strpos($http_src, 'so we made this a ') );

/* 9e. Fallback with estimated legs: the estimate-only plan still respects the
   limit and says the trip was made longer. */
if ( ! function_exists('add_action') ) { function add_action() {} }
require_once $ROOT . '/public_html/wp-content/mu-plugins/awtrip/awtrip-http.php';
$fallback = awtrip_plain_plan(array(
	'start' => $bne, 'stops' => array($cns), 'days' => 3, 'max_drive_hours' => 5,
	'pace' => 'normal', 'interests' => array(), 'auto_order' => true,
));
check( 'fallback: the estimate-only plan needs five or more days', count($fallback['days']) >= 5, 'got ' . count($fallback['days']) );
$fb_over = 0; $fb_estimate = true;
foreach ( $fallback['days'] as $d ) {
	if ( $d['total_duration_s'] > 5 * 3600 + 60 ) $fb_over++;
	foreach ( $d['legs'] as $l ) { if ( 'estimate' !== $l['source'] ) $fb_estimate = false; }
}
check( 'fallback: no estimated day is over the limit', 0 === $fb_over, 'got ' . $fb_over . ' over' );
check( 'fallback: every leg is an estimate', $fb_estimate, 'a non-estimate leg appeared' );
check( 'fallback: it says the trip was made longer for the limit', false !== strpos(implode(' ', $fallback['warnings']), 'daily driving limit'), 'no limit warning' );

echo "\n" . str_repeat( '-', 60 ) . "\n";
echo "PASS $pass  FAIL $fail\n";
if ( $fail ) {
	echo "\nFailed:\n";
	foreach ( $fails as $f ) { echo "  - $f\n"; }
	exit( 1 );
}
echo "All tests passed.\n";
exit( 0 );
