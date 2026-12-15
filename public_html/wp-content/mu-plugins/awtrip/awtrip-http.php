<?php
/* AW Trip Planner - data + free-service layer.
   Tables (dbDelta), cached OSRM / Nominatim / Overpass calls with gentle
   throttling, trip storage and the server-side plan builder.
   Ported from the old Anything build (routing.ts, overpass.ts, places.ts,
   planner.ts). Free services only: OpenStreetMap tiles, OSRM, Nominatim,
   Overpass. No keys, no AI. Delete the awtrip/ folder to undo. */
if (!defined('ABSPATH')) exit;

/* ---------------------------------------------------------------------------
   Options (names mirror the old .env; sensible defaults, no secrets)
--------------------------------------------------------------------------- */
function awtrip_opt($name, $default = '') {
	$v = get_option('awtrip_' . $name, null);
	return ($v === null || $v === '') ? $default : $v;
}
function awtrip_osrm_base()     { return untrailingslashit(awtrip_opt('osrm_base', 'https://router.project-osrm.org')); }
function awtrip_nominatim_base(){ return untrailingslashit(awtrip_opt('nominatim_base', 'https://nominatim.openstreetmap.org')); }
function awtrip_overpass_base() { return awtrip_opt('overpass_base', 'https://overpass-api.de/api/interpreter'); }
function awtrip_ua()            { return awtrip_opt('user_agent', 'AW-TripPlanner/1.0 (+https://australiaweb.net/trip-planner/)'); }
function awtrip_default_country(){ return awtrip_opt('default_country', 'au'); }
function awtrip_default_drive() { return (int) awtrip_opt('default_max_drive', 4); }
function awtrip_cache_ttl_days(){ return max(1, (int) awtrip_opt('cache_ttl_days', 14)); }
/* How wide the local search corridor is around each day's route (km). */
function awtrip_corridor_km()  { return max(1, min(50, (int) awtrip_opt('corridor_km', 15))); }
/* How long a good Overpass reply is kept before it is asked again (days). */
function awtrip_overpass_cache_days() { return max(1, (int) awtrip_opt('overpass_cache_days', 60)); }
/* Off by default; when on, a low-priority WP-Cron job pre-caches a few routes. */
function awtrip_warmup_on()    { return (bool) awtrip_opt('warmup_on', 0); }

/* ---------------------------------------------------------------------------
   Tables: created once with dbDelta, then left alone.
--------------------------------------------------------------------------- */
function awtrip_tables() {
	global $wpdb;
	$c = $wpdb->get_charset_collate();
	$p = $wpdb->prefix;
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$sql = array();

	$sql[] = "CREATE TABLE {$p}awtrip_trips (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		share_code VARCHAR(32) NOT NULL,
		edit_token VARCHAR(64) NOT NULL,
		title TEXT NOT NULL,
		start_place LONGTEXT NULL,
		days INT NOT NULL DEFAULT 1,
		pace VARCHAR(16) NOT NULL DEFAULT 'normal',
		interests LONGTEXT NULL,
		max_drive_hours INT DEFAULT 4,
		plan_json LONGTEXT NOT NULL,
		hidden TINYINT(1) NOT NULL DEFAULT 0,
		created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY idx_code (share_code),
		KEY idx_created (created_at),
		KEY idx_hidden (hidden, created_at)
	) {$c};";

	$sql[] = "CREATE TABLE {$p}awtrip_places_cache (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		name TEXT NOT NULL,
		kind VARCHAR(24) NOT NULL DEFAULT 'other',
		latitude DOUBLE PRECISION NOT NULL,
		longitude DOUBLE PRECISION NOT NULL,
		state_region TEXT NULL,
		country TEXT NULL,
		osm_id VARCHAR(64) NULL,
		tags LONGTEXT NULL,
		fetched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_kind_name (kind, name(64)),
		KEY idx_kind_fetched (kind, fetched_at),
		KEY idx_ll (latitude, longitude)
	) {$c};";

	$sql[] = "CREATE TABLE {$p}awtrip_routes_cache (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		from_lat DOUBLE PRECISION NOT NULL,
		from_lng DOUBLE PRECISION NOT NULL,
		to_lat DOUBLE PRECISION NOT NULL,
		to_lng DOUBLE PRECISION NOT NULL,
		distance_m DOUBLE PRECISION NULL,
		duration_s DOUBLE PRECISION NULL,
		geometry LONGTEXT NULL,
		fetched_at DATETIME DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		UNIQUE KEY idx_pair (from_lat, from_lng, to_lat, to_lng)
	) {$c};";

	$sql[] = "CREATE TABLE {$p}awtrip_feedback (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		type VARCHAR(16) NOT NULL DEFAULT 'feedback',
		message TEXT NOT NULL,
		email VARCHAR(200) NULL,
		page_url VARCHAR(500) NULL,
		status VARCHAR(16) DEFAULT 'new',
		created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
		PRIMARY KEY (id),
		KEY idx_created (created_at),
		KEY idx_status (status, created_at)
	) {$c};";

	foreach ($sql as $q) dbDelta($q);
	update_option('awtrip_db_version', '1', false);
}
add_action('init', function () {
	if (get_option('awtrip_db_version') !== '1') awtrip_tables();
}, 6);

/* ---------------------------------------------------------------------------
   Object cache / Redis must never break a plan. Transients ride on the site's
   object cache (Redis here), so every read and write goes through these, which
   fall back softly if the cache blips.
--------------------------------------------------------------------------- */
function awtrip_tget($key) {
	try { return get_transient($key); }
	catch (\Throwable $e) { return false; }
}

function awtrip_tset($key, $value, $ttl) {
	try { return set_transient($key, $value, $ttl); }
	catch (\Throwable $e) { return false; }
}

/* ---------------------------------------------------------------------------
   Gentle throttle shared across requests: at most one call per interval.
--------------------------------------------------------------------------- */
function awtrip_throttle($key, $min_seconds) {
	$now = microtime(true);
	$last = (float) awtrip_tget('awtrip_thr_' . $key);
	$wait = $min_seconds - ($now - $last);
	if ($wait > 0 && $wait < 5) { usleep((int) round($wait * 1000000)); $now = microtime(true); }
	awtrip_tset('awtrip_thr_' . $key, $now, 60);
}

/* ---------------------------------------------------------------------------
   OSRM leg (routing.ts). Cache every pair; never re-request a cached pair.
--------------------------------------------------------------------------- */
function awtrip_round4($n) { return round((float) $n, 4); }

function awtrip_get_leg($a, $b, $timeout_s = 8) {
	global $wpdb;
	$fl = awtrip_round4($a['latitude']);  $fg = awtrip_round4($a['longitude']);
	$tl = awtrip_round4($b['latitude']);  $tg = awtrip_round4($b['longitude']);
	$t  = $wpdb->prefix . 'awtrip_routes_cache';

	/* 1. Cache first. */
	$row = $wpdb->get_row($wpdb->prepare(
		"SELECT distance_m, duration_s, geometry FROM {$t} WHERE from_lat=%f AND from_lng=%f AND to_lat=%f AND to_lng=%f LIMIT 1",
		$fl, $fg, $tl, $tg
	), ARRAY_A);
	if ($row && $row['distance_m'] !== null) {
		return array(
			'distance_m' => (int) $row['distance_m'],
			'duration_s' => (int) $row['duration_s'],
			'geometry'   => $row['geometry'] ?: null,
			'source'     => 'osrm',
		);
	}

	/* 2. Ask OSRM (1 req/second). The timeout is capped by the caller so a slow
	   service cannot eat the request's whole time budget on one leg. */
	$raw = awtrip_osrm_fetch($a, $b, $timeout_s);
	if ($raw) {
		$wpdb->replace($t, array(
			'from_lat' => $fl, 'from_lng' => $fg, 'to_lat' => $tl, 'to_lng' => $tg,
			'distance_m' => $raw['distance_m'], 'duration_s' => $raw['duration_s'],
			'geometry' => $raw['geometry'], 'fetched_at' => current_time('mysql'),
		), array('%f','%f','%f','%f','%f','%f','%s','%s'));
		$raw['source'] = 'osrm';
		return $raw;
	}

	/* 3. Clear fallback: straight-line estimate, labelled "estimate". */
	return awtrip_estimate_leg($a, $b);
}

function awtrip_osrm_fetch($a, $b, $timeout_s = 8) {
	awtrip_throttle('osrm', 1.0);
	$url = awtrip_osrm_base() . '/route/v1/driving/' . $a['longitude'] . ',' . $a['latitude'] . ';' . $b['longitude'] . ',' . $b['latitude'] . '?overview=full&geometries=polyline';
	$res = wp_remote_get($url, array('timeout' => max(2, min(8, (int) $timeout_s)), 'headers' => array('User-Agent' => awtrip_ua())));
	if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return null;
	$data = json_decode(wp_remote_retrieve_body($res), true);
	if (!isset($data['routes'][0]) || !isset($data['routes'][0]['distance'])) return null;
	$r = $data['routes'][0];
	return array(
		'distance_m' => (int) round($r['distance']),
		'duration_s' => (int) round(isset($r['duration']) ? $r['duration'] : 0),
		'geometry'   => isset($r['geometry']) ? $r['geometry'] : null,
	);
}

/* ---------------------------------------------------------------------------
   places_cache writes (best effort).
--------------------------------------------------------------------------- */
function awtrip_cache_place($name, $kind, $lat, $lng, $state_region = null, $country = null, $osm_id = null, $tags = null) {
	global $wpdb;
	$wpdb->insert($wpdb->prefix . 'awtrip_places_cache', array(
		'name' => awtrip_clean_text($name, 200),
		'kind' => awtrip_clean_text($kind, 24),
		'latitude' => $lat, 'longitude' => $lng,
		'state_region' => $state_region, 'country' => $country, 'osm_id' => $osm_id,
		'tags' => $tags === null ? null : wp_json_encode($tags),
		'fetched_at' => current_time('mysql'),
	), array('%s','%s','%f','%f','%s','%s','%s','%s','%s'));
}

/* ---------------------------------------------------------------------------
   Nominatim: forward + reverse geocode (places.ts). Cached; 1 req/second.
--------------------------------------------------------------------------- */
function awtrip_geocode($query, $near = '') {
	global $wpdb;
	$q = trim((string) $query);
	if ($q === '') return array();
	$t = $wpdb->prefix . 'awtrip_places_cache';

	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, state_region, country, osm_id, tags FROM {$t} WHERE LOWER(name)=LOWER(%s) ORDER BY fetched_at DESC LIMIT 6",
		$q
	), ARRAY_A);
	if ($rows) return array_map('awtrip_place_row', $rows);

	awtrip_throttle('nominatim', 1.1);
	$url = awtrip_nominatim_base() . '/search?' . http_build_query(array(
		'q' => $near ? $q . ' ' . $near : $q,
		'format' => 'jsonv2', 'addressdetails' => 1, 'limit' => 8,
	));
	$res = wp_remote_get($url, array('timeout' => 8, 'headers' => array('User-Agent' => awtrip_ua(), 'Accept-Language' => 'en')));
	if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return array();
	$data = json_decode(wp_remote_retrieve_body($res), true);
	if (!is_array($data)) return array();

	$out = array();
	foreach ($data as $el) {
		$parts = explode(',', isset($el['display_name']) ? $el['display_name'] : '');
		$cat = isset($el['category']) ? $el['category'] : (isset($el['class']) ? $el['class'] : '');
		$p = array(
			'name' => isset($el['name']) && $el['name'] !== '' ? $el['name'] : trim($parts[0]),
			'kind' => in_array($cat, array('boundary', 'place'), true) ? 'town' : 'other',
			'latitude' => (float) $el['lat'],
			'longitude' => (float) $el['lon'],
			'state_region' => isset($el['address']['state']) ? $el['address']['state'] : (isset($el['address']['region']) ? $el['address']['region'] : null),
			'country' => isset($el['address']['country']) ? $el['address']['country'] : null,
			'osm_id' => (isset($el['osm_type'], $el['osm_id'])) ? $el['osm_type'] . '/' . $el['osm_id'] : null,
			'tags' => array('nominatim_type' => isset($el['type']) ? (string) $el['type'] : '', 'category' => (string) $cat),
		);
		$out[] = $p;
	}
	foreach (array_slice($out, 0, 8) as $p) {
		awtrip_cache_place($p['name'], $p['kind'], $p['latitude'], $p['longitude'], $p['state_region'], $p['country'], $p['osm_id'], $p['tags']);
	}
	return $out;
}

function awtrip_reverse_geocode($lat, $lng, $timeout_s = 8) {
	global $wpdb;
	$t = $wpdb->prefix . 'awtrip_places_cache';
	$box = 0.25;
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, state_region, country, osm_id FROM {$t}
		 WHERE kind IN ('town','suburb') AND latitude BETWEEN %f AND %f AND longitude BETWEEN %f AND %f LIMIT 40",
		$lat - $box, $lat + $box, $lng - $box, $lng + $box
	), ARRAY_A);
	if ($rows) {
		$best = null; $best_d = INF;
		foreach ($rows as $r) {
			$d = hypot((float) $r['latitude'] - $lat, (float) $r['longitude'] - $lng);
			if ($d < $best_d) { $best_d = $d; $best = $r; }
		}
		if ($best) return array(
			'name' => $best['name'], 'kind' => $best['kind'],
			'latitude' => (float) $best['latitude'], 'longitude' => (float) $best['longitude'],
			'state_region' => $best['state_region'], 'country' => $best['country'], 'osm_id' => $best['osm_id'],
		);
	}

	awtrip_throttle('nominatim', 1.1);
	$url = awtrip_nominatim_base() . '/reverse?' . http_build_query(array(
		'lat' => $lat, 'lon' => $lng, 'format' => 'jsonv2', 'zoom' => 10, 'addressdetails' => 1,
	));
	$res = wp_remote_get($url, array('timeout' => max(2, min(8, (int) $timeout_s)), 'headers' => array('User-Agent' => awtrip_ua(), 'Accept-Language' => 'en')));
	if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return null;
	$el = json_decode(wp_remote_retrieve_body($res), true);
	if (!is_array($el)) return null;
	$a = isset($el['address']) ? $el['address'] : array();
	$name = '';
	foreach (array('town', 'city', 'village', 'suburb', 'county') as $k) if (!empty($a[$k])) { $name = $a[$k]; break; }
	if ($name === '') return null;
	$kind = (!empty($a['suburb']) && empty($a['town']) && empty($a['city']) && empty($a['village'])) ? 'suburb' : 'town';
	$place = array(
		'name' => $name, 'kind' => $kind,
		'latitude' => (float) $el['lat'], 'longitude' => (float) $el['lon'],
		'state_region' => isset($a['state']) ? $a['state'] : (isset($a['region']) ? $a['region'] : null),
		'country' => isset($a['country']) ? $a['country'] : null,
		'osm_id' => (isset($el['osm_type'], $el['osm_id'])) ? $el['osm_type'] . '/' . $el['osm_id'] : null,
	);
	awtrip_cache_place($place['name'], $place['kind'], $place['latitude'], $place['longitude'], $place['state_region'], $place['country'], $place['osm_id'], null);
	return $place;
}

/* ---------------------------------------------------------------------------
   Towns list by country + state (places.ts listTowns).
--------------------------------------------------------------------------- */
function awtrip_list_towns($country, $state) {
	global $wpdb;
	$t = $wpdb->prefix . 'awtrip_places_cache';
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, state_region, country, osm_id FROM {$t}
		 WHERE kind='town' AND LOWER(state_region)=LOWER(%s) ORDER BY name ASC LIMIT 300",
		$state
	), ARRAY_A);
	if (count($rows) >= 20) return array_map('awtrip_place_row', $rows);

	$iso = awtrip_country_iso($country, $state);
	if ($iso === '') return array();
	$query = '[out:json][timeout:25];area["ISO3166-2"="' . $iso . '"]->.s;node(area.s)[place=town];out center 300;';
	$elements = awtrip_overpass_query($query);
	if ($elements === null) return array();

	$c = awtrip_country($country);
	$seen = array(); $towns = array();
	foreach ($elements as $el) {
		$name = isset($el['tags']['name']) ? $el['tags']['name'] : '';
		$lat = isset($el['lat']) ? (float) $el['lat'] : null;
		$lng = isset($el['lon']) ? (float) $el['lon'] : null;
		if ($name === '' || $lat === null || $lng === null) continue;
		$key = strtolower($name);
		if (isset($seen[$key])) continue;
		$seen[$key] = 1;
		$towns[] = array('name' => $name, 'kind' => 'town', 'latitude' => $lat, 'longitude' => $lng,
			'state_region' => $state, 'country' => $c ? $c['name'] : null,
			'osm_id' => (isset($el['type'], $el['id'])) ? $el['type'] . '/' . $el['id'] : null);
	}
	usort($towns, function ($a, $b) { return strcasecmp($a['name'], $b['name']); });
	foreach (array_slice($towns, 0, 120) as $p) {
		awtrip_cache_place($p['name'], 'town', $p['latitude'], $p['longitude'], $p['state_region'], $p['country'], $p['osm_id'], null);
	}
	return $towns;
}

/* ---------------------------------------------------------------------------
   Local places: search the site's own aw_place posts via the indexed aw_geo
   table. One bounded, limited query per day keeps a busy server happy.
--------------------------------------------------------------------------- */
function awtrip_place_types($ids) {
	$map = array();
	$ids = array_values(array_filter(array_map('intval', (array) $ids)));
	if (empty($ids)) return $map;
	$terms = wp_get_object_terms($ids, 'aw_type', array('fields' => 'all_with_object_id'));
	if (is_wp_error($terms)) return $map;
	foreach ($terms as $t) {
		$oid = (int) $t->object_id;
		if (!isset($map[$oid])) $map[$oid] = $t->slug;
	}
	return $map;
}

/** Published aw_place posts in a corridor around the day's route, ranked in SQL
    (scenic type, then closeness to the route) BEFORE the LIMIT.

    The old version read one big bounding box with an unordered LIMIT, so on a
    dense day the good stops sat past the cut-off and the day came back empty
    once the 40 km start-skip was applied. We now sample the route and read a
    small indexed box around each sample, then let the database order by scenic
    tier and distance-to-route so the best candidates always survive the LIMIT.
    One query per day, each box on the indexed lat/lng columns, so it stays fast. */
function awtrip_corridor_candidates($line, $corridor_m = 15000, $limit = 400) {
	global $wpdb;
	if (!is_array($line) || count($line) < 2) return array();
	$corridor_m = max(1000.0, (float) $corridor_m);
	$limit = max(1, (int) $limit);
	$samples = awtrip_route_samples($line, 25000, 40);
	if (count($samples) === 0) return array();

	$geo = $wpdb->prefix . 'aw_geo';
	$dlat = $corridor_m / 110540.0;

	/* One small box per sample, ORed together, so the database only ever scans
	   the corridor around the route instead of the whole bounding rectangle. */
	$where = array(); $where_args = array();
	$dist_terms = array(); $dist_args = array();
	foreach ($samples as $s) {
		$lat = (float) $s['latitude']; $lng = (float) $s['longitude'];
		$cos = cos($lat * M_PI / 180); if ($cos < 0.05) $cos = 0.05;
		$dlng = $corridor_m / (111320.0 * $cos);
		$where[] = '(g.lat BETWEEN %f AND %f AND g.lng BETWEEN %f AND %f)';
		$where_args[] = $lat - $dlat; $where_args[] = $lat + $dlat;
		$where_args[] = $lng - $dlng; $where_args[] = $lng + $dlng;
		/* Squared distance to this sample, longitude scaled by cos(lat) so both
		   axes are comparable; LEAST of them ranks closeness to the route. */
		$dist_terms[] = '( POW(g.lat - %f, 2) + POW((g.lng - %f) * %f, 2) )';
		$dist_args[] = $lat; $dist_args[] = $lng; $dist_args[] = $cos;
	}
	$dist_sql = 'LEAST(' . implode(', ', $dist_terms) . ')';

	/* Scenic tier expressed in SQL so the ORDER BY can see it. */
	$tier_case = 'CASE'; $tier_args = array();
	foreach (awtrip_scenic_tiers() as $slug => $tier) {
		$tier_case .= ' WHEN t.slug = %s THEN %d';
		$tier_args[] = (string) $slug; $tier_args[] = (int) $tier;
	}
	$tier_case .= ' ELSE 0 END';

	/* Placeholder order follows the SQL text: tier (SELECT), distance (SELECT),
	   corridor boxes (WHERE), then the limit. */
	$sql = "SELECT g.post_id, p.post_title, g.lat, g.lng,
		         MAX({$tier_case}) AS tier, {$dist_sql} AS near_d2
		 FROM {$geo} g
		 INNER JOIN {$wpdb->posts} p ON p.ID = g.post_id
		 LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = g.post_id
		 LEFT JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy='aw_type'
		 LEFT JOIN {$wpdb->terms} t ON t.term_id = tt.term_id
		 WHERE p.post_type='aw_place' AND p.post_status='publish'
		   AND (" . implode(' OR ', $where) . ")
		 GROUP BY g.post_id, p.post_title, g.lat, g.lng
		 ORDER BY tier DESC, near_d2 ASC, g.post_id ASC
		 LIMIT %d";
	$args = array_merge($tier_args, $dist_args, $where_args, array($limit));
	$rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);
	if (empty($rows)) return array();
	$ids = array();
	foreach ($rows as $r) $ids[] = (int) $r['post_id'];
	$types = awtrip_place_types($ids);
	/* Prime the postmeta cache in one query, then read desc/website/wikidata so
	   the ranker can prefer places with real signal over bare name-only stubs. */
	update_meta_cache('post', $ids);
	$out = array();
	foreach ($rows as $r) {
		$id = (int) $r['post_id'];
		$name = (string) $r['post_title'];
		if (trim($name) === '') continue;
		$slug = isset($types[$id]) ? $types[$id] : '';
		$out[] = array(
			'id' => $id, 'name' => $name,
			'latitude' => (float) $r['lat'], 'longitude' => (float) $r['lng'],
			'type_slug' => $slug, 'kind' => awtrip_place_kind($slug),
			'category' => awtrip_type_label($slug), 'reason' => awtrip_place_reason($slug),
			'desc' => (string) get_post_meta($id, '_cxe_desc', true),
			'website' => (string) get_post_meta($id, '_aw_website', true),
			'wikidata' => (string) get_post_meta($id, '_aw_wikidata', true),
		);
	}
	return $out;
}

/** Permanent link to an aw_place post page (state slug + post name fallback). */
function awtrip_place_link_by_id($id) {
	$id = (int) $id;
	if ($id <= 0) return '';
	$link = get_permalink($id);
	if (is_string($link) && $link !== '') return $link;
	$post = get_post($id);
	if (!$post) return '';
	$state = '';
	$terms = wp_get_post_terms($id, 'aw_state', array('fields' => 'slugs'));
	if (!is_wp_error($terms) && !empty($terms)) $state = $terms[0];
	return awtrip_place_path($state, $post->post_name);
}

/* ---------------------------------------------------------------------------
   Overnight towns: the site's own aw_area taxonomy, with how many places each
   town has. Used to name a day's overnight stop after a real place.
--------------------------------------------------------------------------- */
/** aw_area towns near a point: name, place-weighted centre, count and page. */
function awtrip_towns_near($lat, $lng, $radius_m, $limit = 80) {
	global $wpdb;
	$df_lat = $radius_m / 110540.0;
	$cos = cos(((float) $lat) * M_PI / 180);
	if ($cos < 0.05) $cos = 0.05;
	$df_lng = $radius_m / (111320.0 * $cos);
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT t.term_id, t.name, t.slug, AVG(g.lat) AS lat, AVG(g.lng) AS lng, COUNT(DISTINCT p.ID) AS c
		 FROM {$wpdb->terms} t
		 INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_id = t.term_id AND tt.taxonomy='aw_area'
		 INNER JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id = tt.term_taxonomy_id
		 INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id AND p.post_type='aw_place' AND p.post_status='publish'
		 INNER JOIN {$wpdb->prefix}aw_geo g ON g.post_id = p.ID
		 WHERE g.lat BETWEEN %f AND %f AND g.lng BETWEEN %f AND %f
		 GROUP BY t.term_id, t.name, t.slug ORDER BY c DESC LIMIT %d",
		$lat - $df_lat, $lat + $df_lat, $lng - $df_lng, $lng + $df_lng, $limit
	), ARRAY_A);
	$out = array();
	foreach ((array) $rows as $r) {
		$tid = (int) $r['term_id'];
		$url = get_term_link($tid, 'aw_area');
		$out[] = array(
			'term_id' => $tid, 'name' => (string) $r['name'], 'slug' => (string) $r['slug'],
			'latitude' => (float) $r['lat'], 'longitude' => (float) $r['lng'],
			'count' => (int) $r['c'], 'url' => is_wp_error($url) ? '' : (string) $url,
		);
	}
	return $out;
}

/** Best real town to end a day in: snapped to the route near the split point. */
function awtrip_overnight_town($split_point, $from = null, $to = null, $timeout_s = 8) {
	$near = $split_point;
	if (is_array($from) && is_array($to) && isset($from['latitude'], $from['longitude'], $to['latitude'], $to['longitude'])) {
		$line = awtrip_day_route_line(array(awtrip_get_leg($from, $to, $timeout_s)));
		if (count($line) >= 2) {
			$p = awtrip_project_on_line($split_point, $line);
			if (is_finite($p['pos_m'])) {
				$pt = awtrip_line_point_at($line, $p['pos_m']);
				if ($pt) $near = $pt;
			}
		}
	}
	$towns = awtrip_towns_near((float) $near['latitude'], (float) $near['longitude'], 45000, 80);
	return awtrip_snap_overnight_town($near, $towns, 25, 1);
}

/* ---------------------------------------------------------------------------
   Overpass: points of interest near a point (overpass.ts). Long cache, short
   failure cache, and it is only called as a fallback. Answers with a "busy"
   flag so the caller can say so kindly.
--------------------------------------------------------------------------- */
function awtrip_find_pois_near($lat, $lng, $radius_m, $budget_s = 15.0) {
	global $wpdb;
	$t = $wpdb->prefix . 'awtrip_places_cache';
	$df = $radius_m / 111000;
	$days = awtrip_overpass_cache_days();

	/* 1. Fresh cache from an earlier Overpass reply (kept for a long time). */
	$fresh = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, osm_id, tags FROM {$t}
		 WHERE latitude BETWEEN %f AND %f AND longitude BETWEEN %f AND %f
		   AND kind IN ('attraction','park','beach','museum','cafe','lookout','fuel','waterfall','zoo','other')
		   AND fetched_at > DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT 60",
		$lat - $df, $lat + $df, $lng - $df, $lng + $df, $days
	), ARRAY_A);
	if (count($fresh) >= 5) return array('pois' => awtrip_pois_from_rows($fresh, $lat, $lng), 'stale' => false, 'busy' => false);

	/* 2. A recent failure: do not hammer a busy server. */
	$bkey = 'awtrip_op_busy_' . md5(round($lat, 2) . ',' . round($lng, 2));
	if (awtrip_tget($bkey)) return array('pois' => awtrip_pois_from_rows(awtrip_stale_pois($lat, $lng, $df), $lat, $lng), 'stale' => true, 'busy' => true);

	/* 3. Ask Overpass (with backoff). */
	$pois = awtrip_overpass_fetch($lat, $lng, $radius_m, $budget_s);
	if ($pois !== null) {
		foreach (array_slice($pois, 0, 40) as $p) {
			awtrip_cache_place($p['name'], $p['kind'], $p['latitude'], $p['longitude'], null, null, $p['osm_id'], $p['tags']);
		}
		return array('pois' => $pois, 'stale' => false, 'busy' => false);
	}

	/* 4. Busy: remember briefly, then fall back to what we already have. */
	awtrip_tset($bkey, 1, 10 * MINUTE_IN_SECONDS);
	return array('pois' => awtrip_pois_from_rows(awtrip_stale_pois($lat, $lng, $df), $lat, $lng), 'stale' => true, 'busy' => true);
}

function awtrip_stale_pois($lat, $lng, $df) {
	global $wpdb;
	return $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, osm_id, tags FROM {$wpdb->prefix}awtrip_places_cache
		 WHERE latitude BETWEEN %f AND %f AND longitude BETWEEN %f AND %f LIMIT 40",
		$lat - $df, $lat + $df, $lng - $df, $lng + $df
	), ARRAY_A);
}

function awtrip_pois_from_rows($rows, $lat, $lng) {
	$out = array();
	foreach ($rows as $r) {
		$tags = $r['tags'] ? json_decode($r['tags'], true) : array();
		if (!is_array($tags)) $tags = array();
		$out[] = array(
			'name' => $r['name'], 'kind' => $r['kind'],
			'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'],
			'osm_id' => $r['osm_id'], 'tags' => $tags,
			'detour_s' => awtrip_detour_seconds(array('latitude' => $lat, 'longitude' => $lng), array('latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'])),
		);
	}
	return $out;
}

function awtrip_overpass_fetch($lat, $lng, $radius_m, $budget_s = 15.0) {
	$elements = awtrip_overpass_query(awtrip_build_overpass_query($lat, $lng, $radius_m), $budget_s);
	if ($elements === null) return null;
	$out = array();
	foreach ($elements as $el) {
		$tags = isset($el['tags']) ? $el['tags'] : array();
		$name = isset($tags['name']) ? $tags['name'] : '';
		if ($name === '') continue;
		$la = isset($el['lat']) ? (float) $el['lat'] : (isset($el['center']['lat']) ? (float) $el['center']['lat'] : null);
		$ln = isset($el['lon']) ? (float) $el['lon'] : (isset($el['center']['lon']) ? (float) $el['center']['lon'] : null);
		if ($la === null || $ln === null) continue;
		$out[] = array(
			'name' => $name, 'kind' => awtrip_poi_kind($tags),
			'latitude' => $la, 'longitude' => $ln,
			'osm_id' => (isset($el['type'], $el['id'])) ? $el['type'] . '/' . $el['id'] : null,
			'tags' => $tags,
			'detour_s' => awtrip_detour_seconds(array('latitude' => $lat, 'longitude' => $lng), array('latitude' => $la, 'longitude' => $ln)),
		);
	}
	return $out;
}

/** One Overpass request at a time, 1/second. Returns elements or null.
    Retries a couple of times with exponential backoff when the public server
    says it is busy (429/502/503/504), honouring Retry-After, inside the given
    budget so a visitor is never left waiting. */
function awtrip_overpass_query($query, $budget_s = 15.0) {
	$delays = awtrip_overpass_retry_delays();
	$max_tries = count($delays) + 1;
	$budget_s = max(2.0, (float) $budget_s);
	$started = microtime(true);
	$attempt = 0;
	while ($attempt < $max_tries) {
		$left = $budget_s - (microtime(true) - $started);
		if ($left < 1) break;
		awtrip_throttle('overpass', 1.0);
		$res = wp_remote_post(awtrip_overpass_base(), array(
			'timeout' => (int) max(2, min(8, $left)),
			'headers' => array('Content-Type' => 'application/x-www-form-urlencoded', 'User-Agent' => awtrip_ua()),
			'body' => array('data' => $query),
		));
		$retry_after = 0;
		if (!is_wp_error($res)) {
			$code = (int) wp_remote_retrieve_response_code($res);
			if ($code === 200) {
				$data = json_decode(wp_remote_retrieve_body($res), true);
				return (is_array($data) && isset($data['elements'])) ? $data['elements'] : null;
			}
			if (!awtrip_overpass_is_busy($code)) return null; // hard failure, do not retry
			$retry_after = (int) wp_remote_retrieve_header($res, 'retry-after');
		}
		if ($attempt >= count($delays)) break;
		$wait = awtrip_backoff_seconds($attempt, $retry_after);
		if ((microtime(true) - $started) + $wait > $budget_s) break;
		sleep($wait);
		$attempt++;
	}
	return null;
}

function awtrip_place_row($r) {
	return array(
		'name' => $r['name'], 'kind' => $r['kind'],
		'latitude' => (float) $r['latitude'], 'longitude' => (float) $r['longitude'],
		'state_region' => $r['state_region'], 'country' => $r['country'],
		'osm_id' => $r['osm_id'],
		'tags' => isset($r['tags']) ? (json_decode($r['tags'], true) ?: array()) : array(),
	);
}

/* ---------------------------------------------------------------------------
   Plan builder (planner.ts buildPlan). Same shape, same deterministic code.
--------------------------------------------------------------------------- */
function awtrip_build_plan($input) {
	$start = $input['start'];
	$stops = $input['stops'];
	$days  = (int) $input['days'];
	$pace  = $input['pace'];
	$interests = $input['interests'];
	$max_hours = (int) $input['max_drive_hours'];
	$auto  = !empty($input['auto_order']);

	$started = microtime(true);
	$partial = false;
	$budget_note = 'We returned this plan quickly to keep the page fast — a few extra suggestions may be missing while our free map service catches its breath. Refresh in a moment for the full set.';

	/* Cap the whole request, not just the network calls: a shared host can reset
	   a worker that runs too long and answer with a 503. The builder checks
	   awtrip_time_left() between steps and hands back what it has. */
	@set_time_limit((int) ceil(AWTRIP_PLAN_BUDGET_S) + 8);

	$warnings = array();
	$ordered = $auto ? awtrip_order_stops($start, $stops) : array_values($stops);

	/* Days: at least what the visitor asked for, and enough to keep every day
	   inside the driving limit. Splitting the whole route evenly by drive time
	   (cutting a long leg into even overnight pieces) then means no day is
	   quietly handed back over the limit. */
	$days_for_drive = awtrip_min_days_for_drive($start, $ordered, $max_hours);
	$target_days = max($days, $days_for_drive);
	$groups  = awtrip_split_days_by_drive($start, $ordered, $target_days, $max_hours);

	/* Where each day begins, so an overnight point can be snapped to a real town
	   on the drive it sits on. */
	$group_starts = array();
	$gprev = $start;
	foreach ($groups as $gi => $g) {
		$group_starts[$gi] = $gprev;
		if (count($g) > 0) $gprev = $g[count($g) - 1];
	}
	foreach ($groups as $gi => $g) {
		foreach ($g as $si => $st) {
			if (isset($st['kind']) && $st['kind'] === 'overnight' && trim((string) $st['name']) === '') {
				$from = isset($group_starts[$gi]) ? $group_starts[$gi] : $start;
				$to = (isset($groups[$gi + 1]) && count($groups[$gi + 1]) > 0) ? $groups[$gi + 1][0] : null;
				/* Only name the town while there is time left; otherwise leave it
				   as a plain overnight stop rather than wait on a slow service. */
				$left = awtrip_time_left($started);
				$town = ($left > 2.0) ? awtrip_overnight_town($st, $from, $to, max(2.0, min(8.0, $left - 1.0))) : null;
				if ($town) {
					$groups[$gi][$si]['name'] = 'Overnight in ' . $town['name'];
					$groups[$gi][$si]['town_name'] = $town['name'];
					$groups[$gi][$si]['town_url'] = $town['url'];
					$groups[$gi][$si]['latitude'] = $town['latitude'];
					$groups[$gi][$si]['longitude'] = $town['longitude'];
				} elseif ($left > 2.0) {
					$rg = awtrip_reverse_geocode($st['latitude'], $st['longitude'], max(2.0, min(8.0, $left - 0.5)));
					$groups[$gi][$si]['name'] = ($rg && !empty($rg['name'])) ? 'Overnight in ' . $rg['name'] : 'Overnight stop';
				} else {
					$groups[$gi][$si]['name'] = 'Overnight stop';
				}
			}
		}
	}

	/* More days were needed than asked for: say so plainly instead of silently
	   handing back an over-long day. */
	if ($target_days > $days) {
		$warnings[] = 'Your ' . $max_hours . '-hour daily driving limit needs about ' . count($groups) . ' day' . (count($groups) > 1 ? 's' : '') . ' for this trip, so we made this a ' . count($groups) . '-day trip — no day is over ' . $max_hours . ' h of driving.';
	}

	$days_out = array();
	$prev = $start;
	foreach ($groups as $d => $day_stops) {
		$chain = array_merge(array($prev), $day_stops);
		$legs = array();
		$day_distance = 0.0; $day_duration = 0.0;
		for ($i = 0; $i < count($chain) - 1; $i++) {
			/* Out of time: keep going, but with straight-line estimates so a slow
			   routing service can never hold the request open. Each live call is
			   capped to the time still left, so one slow leg cannot eat the lot. */
			$left = awtrip_time_left($started);
			if (awtrip_use_estimate($partial, $started) || $left < 2.0) {
				$leg = awtrip_estimate_leg($chain[$i], $chain[$i + 1]);
			} else {
				$leg = awtrip_get_leg($chain[$i], $chain[$i + 1], max(2.0, min(8.0, $left - 0.5)));
			}
			if ($leg['source'] === 'estimate') $partial = true;
			$legs[] = array(
				'fromName' => $chain[$i]['name'], 'toName' => $chain[$i + 1]['name'],
				'fromLat' => $chain[$i]['latitude'], 'fromLng' => $chain[$i]['longitude'],
				'toLat' => $chain[$i + 1]['latitude'], 'toLng' => $chain[$i + 1]['longitude'],
				'fromUrl' => isset($chain[$i]['town_url']) ? $chain[$i]['town_url'] : '',
				'toUrl' => isset($chain[$i + 1]['town_url']) ? $chain[$i + 1]['town_url'] : '',
				'distance_m' => $leg['distance_m'], 'duration_s' => $leg['duration_s'],
				'geometry' => $leg['geometry'], 'source' => $leg['source'],
			);
			$day_distance += $leg['distance_m'];
			$day_duration += $leg['duration_s'];
			if ($leg['source'] === 'estimate') {
				$warnings[] = 'The drive from ' . $chain[$i]['name'] . ' to ' . $chain[$i + 1]['name'] . ' is an estimate (routing service unavailable).';
			}
		}

		/* A day still over the limit after the split (for example when a single
		   leg is longer than a day and cannot be cut any further): warn on the
		   day rather than quietly overdriving it. */
		if ($max_hours > 0 && $day_duration > ($max_hours * 3600) + 60) {
			$warnings[] = 'Day ' . ($d + 1) . ' still has about ' . awtrip_format_duration($day_duration) . ' of driving — over your ' . $max_hours . '-hour daily limit. Consider adding a day.';
		}

		$n = count($day_stops);

		/* 1. Local first: the site's own places along the day's route. A ranked
		   corridor query, then a graceful start-skip that relaxes rather than
		   returning an empty day. */
		$line = awtrip_day_route_line($legs);
		$corridor_m = awtrip_corridor_km() * 1000;
		$picks = array();
		if (count($line) >= 2) {
			$candidates = awtrip_corridor_candidates($line, $corridor_m, 400);
			/* Keep stops clear of the day's start, and of the trip end on the last
			   day, so a day never opens back in the town it just left or closes
			   just short of the destination. */
			$last_day = ($d === count($groups) - 1);
			$picks = awtrip_corridor_picks_graceful($candidates, $line, $interests, $pace, $corridor_m, 4000, AWTRIP_START_SKIP_M, $last_day ? AWTRIP_START_SKIP_M : 0);
		}

		$attractions = array();
		foreach ($picks as $p) {
			$attractions[] = array(
				'name' => $p['name'], 'kind' => $p['kind'],
				'latitude' => $p['latitude'], 'longitude' => $p['longitude'],
				'type_slug' => isset($p['type_slug']) ? $p['type_slug'] : '',
				'category' => isset($p['category']) ? $p['category'] : '',
				'url' => awtrip_place_link_by_id(isset($p['id']) ? $p['id'] : 0),
				'osm_id' => null,
				'reason' => isset($p['reason']) ? $p['reason'] : '',
				'detour_s' => isset($p['detour_s']) ? $p['detour_s'] : null,
			);
		}

		/* A representative point on the route, for any Overpass fallback. */
		$mid_lat = $prev['latitude']; $mid_lng = $prev['longitude'];
		if (count($line) >= 2) { $mp = $line[(int) floor(count($line) / 2)]; $mid_lat = $mp['latitude']; $mid_lng = $mp['longitude']; }

		/* 2. Overpass only as a fallback: too few local picks, or food/fuel.
		   Skipped when the time budget is nearly gone, so the page stays fast. */
		$meals = array(); $fuel = array();
		$breaks = awtrip_needs_breaks($day_duration);
		$busy = false;
		if (awtrip_needs_places_fallback(count($picks), $breaks['meal'], $breaks['fuel']) && !$partial) {
			$left_s = awtrip_time_left($started);
			if ($left_s > 2) {
				$found = awtrip_find_pois_near($mid_lat, $mid_lng, 12000, min(15.0, $left_s));
				$pois = $found['pois'];
				$busy = !empty($found['busy']);
				if (!$busy && count($picks) < 2) {
					foreach (awtrip_pick_attractions($pois, $interests, $pace) as $p) {
						$attractions[] = array('name' => $p['name'], 'kind' => $p['kind'],
							'latitude' => $p['latitude'], 'longitude' => $p['longitude'],
							'type_slug' => '', 'category' => '', 'url' => '', 'osm_id' => $p['osm_id'],
							'reason' => awtrip_reason_for($p['tags']),
							'detour_s' => isset($p['detour_s']) ? $p['detour_s'] : null);
					}
				}
				if ($breaks['meal']) {
					$cafes = awtrip_rank_pois(array_values(array_filter($pois, function ($p) { return $p['kind'] === 'cafe'; })));
					if (!empty($cafes)) $meals[] = awtrip_plan_item($cafes[0]);
				}
				if ($breaks['fuel']) {
					$fuels = awtrip_rank_pois(array_values(array_filter($pois, function ($p) { return $p['kind'] === 'fuel'; })));
					if (!empty($fuels)) $fuel[] = awtrip_plan_item($fuels[0]);
				}
			} else {
				$partial = true;
			}
		}

		/* 3. Kind messages only: busy + local picks, or genuinely nothing. */
		if ($busy && count($picks) > 0) {
			$warnings[] = 'The places service is busy, showing local picks from Australia Web.';
		} elseif (count($attractions) === 0 && empty($meals) && empty($fuel)) {
			$warnings[] = 'We could not find stop suggestions for this day yet — please try again shortly.';
		}

		$days_out[] = array(
			'day' => $d + 1, 'title' => 'Day ' . ($d + 1), 'pace' => $pace,
			'stops' => array_values($day_stops), 'legs' => $legs,
			'attractions' => $attractions, 'meals' => $meals, 'fuel' => $fuel,
			'total_distance_m' => (int) round($day_distance), 'total_duration_s' => (int) round($day_duration),
		);

		if ($n > 0) $prev = $day_stops[$n - 1];
	}

	$total_distance = 0; $total_duration = 0;
	foreach ($days_out as $d) { $total_distance += $d['total_distance_m']; $total_duration += $d['total_duration_s']; }

	/* Ran out of the plan's time budget: hand back the route we have with a
	   friendly note, never an error. */
	if ($partial) $warnings[] = $budget_note;

	return array(
		'summary' => array(
			'total_distance_m' => $total_distance, 'total_duration_s' => $total_duration,
			'days' => count($days_out), 'max_drive_hours' => $max_hours, 'pace' => $pace, 'interests' => $interests,
		),
		'days' => $days_out,
		'warnings' => array_values(array_unique($warnings)),
	);
}

function awtrip_plan_item($p) {
	return array('name' => $p['name'], 'kind' => $p['kind'], 'latitude' => $p['latitude'],
		'longitude' => $p['longitude'], 'osm_id' => $p['osm_id'], 'reason' => awtrip_reason_for($p['tags']));
}

/** Last-resort plan: the route itself with straight-line legs and no stop
    picks, so a hiccup in the database or a free service never becomes a 5xx. */
function awtrip_plain_plan($input) {
	$start = $input['start'];
	$ordered = !empty($input['auto_order']) ? awtrip_order_stops($start, $input['stops']) : array_values($input['stops']);
	$days = (int) $input['days'];
	$max_hours = (int) $input['max_drive_hours'];
	$warnings = array();

	/* Same daily-limit guard as the live path, on straight-line estimates: enough
	   days that no day is over the visitor's limit, then even days by drive time. */
	$target_days = max($days, awtrip_min_days_for_drive($start, $ordered, $max_hours));
	$groups = awtrip_split_days_by_drive($start, $ordered, $target_days, $max_hours);
	if ($target_days > $days) {
		$warnings[] = 'Your ' . $max_hours . '-hour daily driving limit needs about ' . count($groups) . ' day' . (count($groups) > 1 ? 's' : '') . ' for this trip, so we made this a ' . count($groups) . '-day trip — no day is over ' . $max_hours . ' h of driving.';
	}

	$days_out = array();
	$prev = $start;
	foreach ($groups as $d => $day_stops) {
		$chain = array_merge(array($prev), $day_stops);
		$legs = array(); $dist = 0.0; $dur = 0.0;
		for ($i = 0; $i < count($chain) - 1; $i++) {
			$leg = awtrip_estimate_leg($chain[$i], $chain[$i + 1]);
			$legs[] = array(
				'fromName' => $chain[$i]['name'], 'toName' => $chain[$i + 1]['name'],
				'fromLat' => $chain[$i]['latitude'], 'fromLng' => $chain[$i]['longitude'],
				'toLat' => $chain[$i + 1]['latitude'], 'toLng' => $chain[$i + 1]['longitude'],
				'fromUrl' => '', 'toUrl' => '',
				'distance_m' => $leg['distance_m'], 'duration_s' => $leg['duration_s'],
				'geometry' => $leg['geometry'], 'source' => $leg['source'],
			);
			$dist += $leg['distance_m']; $dur += $leg['duration_s'];
		}
		if ($max_hours > 0 && $dur > ($max_hours * 3600) + 60) {
			$warnings[] = 'Day ' . ($d + 1) . ' still has about ' . awtrip_format_duration($dur) . ' of driving — over your ' . $max_hours . '-hour daily limit. Consider adding a day.';
		}
		$days_out[] = array(
			'day' => $d + 1, 'title' => 'Day ' . ($d + 1), 'pace' => $input['pace'],
			'stops' => array_values($day_stops), 'legs' => $legs,
			'attractions' => array(), 'meals' => array(), 'fuel' => array(),
			'total_distance_m' => (int) round($dist), 'total_duration_s' => (int) round($dur),
		);
		if (count($day_stops) > 0) $prev = $day_stops[count($day_stops) - 1];
	}
	$td = 0; $tt = 0;
	foreach ($days_out as $d) { $td += $d['total_distance_m']; $tt += $d['total_duration_s']; }
	$warnings[] = 'We kept this plan simple while our free map service is busy. The route is shown, and stop suggestions will be back shortly.';
	return array(
		'summary' => array(
			'total_distance_m' => $td, 'total_duration_s' => $tt, 'days' => count($days_out),
			'max_drive_hours' => $max_hours, 'pace' => $input['pace'], 'interests' => $input['interests'],
		),
		'days' => $days_out,
		'warnings' => array_values(array_unique($warnings)),
	);
}


/** Recalculate legs + totals after an edit (planner.ts recalculatePlan). */
function awtrip_recalculate_plan($plan) {
	$warnings = array();
	$days_out = array();
	foreach ($plan['days'] as $day) {
		$chain = array();
		if (!empty($day['legs'])) {
			$chain[] = array('name' => $day['legs'][0]['fromName'], 'latitude' => $day['legs'][0]['fromLat'], 'longitude' => $day['legs'][0]['fromLng']);
		} elseif (!empty($day['stops'])) {
			$chain[] = $day['stops'][0];
		}
		foreach ($day['stops'] as $s) $chain[] = $s;

		$legs = array(); $day_distance = 0.0; $day_duration = 0.0;
		for ($i = 0; $i < count($chain) - 1; $i++) {
			$leg = awtrip_get_leg($chain[$i], $chain[$i + 1]);
			$legs[] = array(
				'fromName' => $chain[$i]['name'], 'toName' => $chain[$i + 1]['name'],
				'fromLat' => $chain[$i]['latitude'], 'fromLng' => $chain[$i]['longitude'],
				'toLat' => $chain[$i + 1]['latitude'], 'toLng' => $chain[$i + 1]['longitude'],
				'fromUrl' => isset($chain[$i]['town_url']) ? $chain[$i]['town_url'] : '',
				'toUrl' => isset($chain[$i + 1]['town_url']) ? $chain[$i + 1]['town_url'] : '',
				'distance_m' => $leg['distance_m'], 'duration_s' => $leg['duration_s'],
				'geometry' => $leg['geometry'], 'source' => $leg['source'],
			);
			$day_distance += $leg['distance_m'];
			$day_duration += $leg['duration_s'];
			if ($leg['source'] === 'estimate') $warnings[] = 'The drive from ' . $chain[$i]['name'] . ' to ' . $chain[$i + 1]['name'] . ' is an estimate (routing service unavailable).';
		}
		$day['legs'] = $legs;
		$day['total_distance_m'] = (int) round($day_distance);
		$day['total_duration_s'] = (int) round($day_duration);
		$days_out[] = $day;
	}
	$plan['days'] = $days_out;
	$plan['warnings'] = array_values(array_unique($warnings));
	$td = 0; $tt = 0;
	foreach ($days_out as $d) { $td += $d['total_distance_m']; $tt += $d['total_duration_s']; }
	$plan['summary']['total_distance_m'] = $td;
	$plan['summary']['total_duration_s'] = $tt;
	$plan['summary']['days'] = count($days_out);
	return $plan;
}

/** Rebalance days so each day's estimated driving stays under the limit. */
function awtrip_rebalance_days($plan) {
	$all = array();
	foreach ($plan['days'] as $d) foreach ($d['stops'] as $s) $all[] = $s;
	if (empty($all)) return null;

	if (!empty($plan['days'][0]['legs'][0]['fromLat'])) {
		$l0 = $plan['days'][0]['legs'][0];
		$start = array('name' => $l0['fromName'], 'latitude' => $l0['fromLat'], 'longitude' => $l0['fromLng']);
	} else { $start = $all[0]; }

	$target_days = max((int) $plan['summary']['days'], awtrip_min_days_for_drive($start, $all, (int) $plan['summary']['max_drive_hours']));
	$groups = awtrip_split_days_by_drive($start, $all, $target_days, (int) $plan['summary']['max_drive_hours']);
	$before = wp_json_encode(array_map(function ($d) { return array_map(function ($s) { return $s['name']; }, $d['stops']); }, $plan['days']));
	$after  = wp_json_encode(array_map(function ($g) { return array_map(function ($s) { return $s['name']; }, $g); }, $groups));
	if ($before === $after) return null;

	/* The limit can need more days than the plan started with: extend the day
	   list rather than dropping the extra days. */
	while (count($plan['days']) < count($groups)) {
		$n = count($plan['days']) + 1;
		$plan['days'][] = array('day' => $n, 'title' => 'Day ' . $n, 'pace' => isset($plan['summary']['pace']) ? $plan['summary']['pace'] : 'normal',
			'stops' => array(), 'legs' => array(), 'attractions' => array(), 'meals' => array(), 'fuel' => array(),
			'total_distance_m' => 0, 'total_duration_s' => 0);
	}
	foreach ($plan['days'] as $i => $d) {
		$plan['days'][$i]['stops'] = isset($groups[$i]) ? array_values($groups[$i]) : array();
	}
	$plan['summary']['days'] = count($groups);
	return $plan;
}

/* ---------------------------------------------------------------------------
   Trip storage.
--------------------------------------------------------------------------- */
function awtrip_save_trip($plan, $input) {
	global $wpdb;
	$code = awtrip_make_code();
	$token = awtrip_make_token();
	$title = awtrip_clean_text(awtrip_trip_title($input), 200);
	$wpdb->insert($wpdb->prefix . 'awtrip_trips', array(
		'share_code' => $code, 'edit_token' => $token, 'title' => $title,
		'start_place' => wp_json_encode($input['start']),
		'days' => (int) $input['days'], 'pace' => $input['pace'],
		'interests' => wp_json_encode($input['interests']),
		'max_drive_hours' => (int) $input['max_drive_hours'],
		'plan_json' => wp_json_encode($plan),
		'created_at' => current_time('mysql'),
	), array('%s','%s','%s','%s','%d','%s','%s','%d','%s','%s'));
	return array('share_code' => $code, 'edit_token' => $token, 'title' => $title);
}

function awtrip_trip_title($input) {
	$names = array();
	foreach ($input['stops'] as $s) $names[] = $s['name'];
	$tail = empty($names) ? '' : ' — ' . implode(', ', array_slice($names, 0, 3)) . (count($names) > 3 ? '…' : '');
	$t = 'Trip from ' . $input['start']['name'] . $tail;
	return $t;
}

function awtrip_get_trip($code) {
	global $wpdb;
	$code = preg_replace('/[^a-z0-9]/', '', strtolower((string) $code));
	if ($code === '' || strlen($code) > 32) return null;
	$row = $wpdb->get_row($wpdb->prepare(
		"SELECT share_code, edit_token, title, start_place, days, pace, interests, max_drive_hours, plan_json, created_at
		 FROM {$wpdb->prefix}awtrip_trips WHERE share_code=%s AND hidden=0 LIMIT 1", $code
	), ARRAY_A);
	if (!$row) return null;
	$row['start_place'] = json_decode($row['start_place'], true);
	$row['interests'] = json_decode($row['interests'], true) ?: array();
	$row['plan_json'] = json_decode($row['plan_json'], true);
	return $row;
}

function awtrip_public_trip($row) {
	return array(
		'share_code' => $row['share_code'], 'title' => $row['title'],
		'start_place' => $row['start_place'], 'days' => (int) $row['days'], 'pace' => $row['pace'],
		'interests' => $row['interests'], 'max_drive_hours' => (int) $row['max_drive_hours'],
		'plan_json' => $row['plan_json'], 'created_at' => $row['created_at'],
	);
}

function awtrip_update_trip($code, $token, $plan) {
	global $wpdb;
	$code = preg_replace('/[^a-z0-9]/', '', strtolower((string) $code));
	$row = awtrip_get_trip($code);
	if (!$row || !hash_equals($row['edit_token'], (string) $token)) return false;
	$wpdb->update($wpdb->prefix . 'awtrip_trips', array(
		'plan_json' => wp_json_encode($plan),
		'days' => (int) $plan['summary']['days'],
		'pace' => isset($plan['summary']['pace']) ? $plan['summary']['pace'] : $row['pace'],
	), array('share_code' => $code), array('%s','%d','%s'), array('%s'));
	return true;
}

/* ---------------------------------------------------------------------------
   Town/place helpers for the Towns list (links to the site's own place pages).
--------------------------------------------------------------------------- */
function awtrip_find_place_page($name) {
	static $cache = array();
	$key = strtolower(trim($name));
	if ($key === '') return null;
	if (array_key_exists($key, $cache)) return $cache[$key];
	$posts = get_posts(array(
		'post_type' => 'aw_place', 'post_status' => 'publish',
		'title' => $name, 'numberposts' => 1, 'no_found_rows' => true, 'suppress_filters' => false,
	));
	$cache[$key] = $posts ? $posts[0] : null;
	return $cache[$key];
}

function awtrip_place_link($name) {
	$p = awtrip_find_place_page($name);
	return $p ? get_permalink($p) : '';
}

/* ---------------------------------------------------------------------------
   Optional warm-up (off by default). A low-priority WP-Cron job that
   pre-caches a few popular routes in the OSRM route cache so real visitors
   get a fast plan. $0, load-aware, bounded by a timeout, and only scheduled
   while awtrip_warmup_on is switched on.
--------------------------------------------------------------------------- */
function awtrip_warmup_routes() {
	return array(
		array('Melbourne', 'Victoria', 'Sydney', 'New South Wales'),
		array('Sydney', 'New South Wales', 'Brisbane', 'Queensland'),
		array('Melbourne', 'Victoria', 'Adelaide', 'South Australia'),
	);
}

add_action('init', function () {
	if (!awtrip_warmup_on()) {
		$ts = wp_next_scheduled('awtrip_warmup');
		if ($ts) wp_unschedule_event($ts, 'awtrip_warmup');
		return;
	}
	if (!wp_next_scheduled('awtrip_warmup')) wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', 'awtrip_warmup');
}, 30);

add_action('awtrip_warmup', 'awtrip_warmup_run');

function awtrip_warmup_run() {
	if (!awtrip_warmup_on()) return;
	/* Only when the server is quiet, so visitors never feel it. */
	if (function_exists('sys_getloadavg')) {
		$la = sys_getloadavg();
		if (is_array($la) && isset($la[0]) && $la[0] > 1.5) return;
	}
	$deadline = microtime(true) + 60;
	foreach (awtrip_warmup_routes() as $r) {
		if (microtime(true) > $deadline) break;
		$a = awtrip_warmup_place($r[0], $r[1]);
		$b = awtrip_warmup_place($r[2], $r[3]);
		if (!$a || !$b) continue;
		awtrip_get_leg($a, $b); /* fills the OSRM route cache */
	}
}

function awtrip_warmup_place($name, $region) {
	$found = awtrip_geocode($name, $region); /* cached + throttled */
	if (empty($found)) return null;
	foreach ($found as $p) {
		if (isset($p['kind']) && $p['kind'] === 'town') return awtrip_norm_place($p);
	}
	return awtrip_norm_place($found[0]);
}
