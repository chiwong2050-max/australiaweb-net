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
   Gentle throttle shared across requests: at most one call per interval.
--------------------------------------------------------------------------- */
function awtrip_throttle($key, $min_seconds) {
	$now = microtime(true);
	$last = (float) get_transient('awtrip_thr_' . $key);
	$wait = $min_seconds - ($now - $last);
	if ($wait > 0 && $wait < 5) { usleep((int) round($wait * 1000000)); $now = microtime(true); }
	set_transient('awtrip_thr_' . $key, $now, 60);
}

/* ---------------------------------------------------------------------------
   OSRM leg (routing.ts). Cache every pair; never re-request a cached pair.
--------------------------------------------------------------------------- */
function awtrip_round4($n) { return round((float) $n, 4); }

function awtrip_get_leg($a, $b) {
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

	/* 2. Ask OSRM (1 req/second). */
	$raw = awtrip_osrm_fetch($a, $b);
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

function awtrip_osrm_fetch($a, $b) {
	awtrip_throttle('osrm', 1.0);
	$url = awtrip_osrm_base() . '/route/v1/driving/' . $a['longitude'] . ',' . $a['latitude'] . ';' . $b['longitude'] . ',' . $b['latitude'] . '?overview=full&geometries=polyline';
	$res = wp_remote_get($url, array('timeout' => 8, 'headers' => array('User-Agent' => awtrip_ua())));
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

function awtrip_reverse_geocode($lat, $lng) {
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
	$res = wp_remote_get($url, array('timeout' => 8, 'headers' => array('User-Agent' => awtrip_ua(), 'Accept-Language' => 'en')));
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
   Overpass: points of interest near a point (overpass.ts). 14-day cache.
--------------------------------------------------------------------------- */
function awtrip_find_pois_near($lat, $lng, $radius_m) {
	global $wpdb;
	$t = $wpdb->prefix . 'awtrip_places_cache';
	$df = $radius_m / 111000;
	$days = awtrip_cache_ttl_days();

	$fresh = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, osm_id, tags FROM {$t}
		 WHERE latitude BETWEEN %f AND %f AND longitude BETWEEN %f AND %f
		   AND kind IN ('attraction','park','beach','museum','cafe','lookout','fuel','waterfall','zoo','other')
		   AND fetched_at > DATE_SUB(NOW(), INTERVAL %d DAY) LIMIT 60",
		$lat - $df, $lat + $df, $lng - $df, $lng + $df, $days
	), ARRAY_A);
	if (count($fresh) >= 5) return array('pois' => awtrip_pois_from_rows($fresh, $lat, $lng), 'stale' => false);

	$pois = awtrip_overpass_fetch($lat, $lng, $radius_m);
	if ($pois !== null) {
		foreach (array_slice($pois, 0, 40) as $p) {
			awtrip_cache_place($p['name'], $p['kind'], $p['latitude'], $p['longitude'], null, null, $p['osm_id'], $p['tags']);
		}
		return array('pois' => $pois, 'stale' => false);
	}

	/* Overpass busy: stale cache is better than nothing. */
	$stale = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, osm_id, tags FROM {$t}
		 WHERE latitude BETWEEN %f AND %f AND longitude BETWEEN %f AND %f LIMIT 40",
		$lat - $df, $lat + $df, $lng - $df, $lng + $df
	), ARRAY_A);
	return array('pois' => awtrip_pois_from_rows($stale, $lat, $lng), 'stale' => true);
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

function awtrip_overpass_fetch($lat, $lng, $radius_m) {
	$elements = awtrip_overpass_query(awtrip_build_overpass_query($lat, $lng, $radius_m));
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

/** One Overpass request at a time, 1/second. Returns elements or null. */
function awtrip_overpass_query($query) {
	awtrip_throttle('overpass', 1.0);
	$res = wp_remote_post(awtrip_overpass_base(), array(
		'timeout' => 12,
		'headers' => array('Content-Type' => 'application/x-www-form-urlencoded', 'User-Agent' => awtrip_ua()),
		'body' => array('data' => $query),
	));
	if (is_wp_error($res) || wp_remote_retrieve_response_code($res) !== 200) return null;
	$data = json_decode(wp_remote_retrieve_body($res), true);
	if (!is_array($data) || !isset($data['elements'])) return null;
	return $data['elements'];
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

	$warnings = array();
	$ordered = $auto ? awtrip_order_stops($start, $stops) : array_values($stops);
	$groups  = awtrip_split_into_days($start, $ordered, $days, $max_hours);

	if (count($ordered) > 0 && count($groups) > $days) {
		$warnings[] = 'With ' . $days . ' day' . ($days > 1 ? 's' : '') . ' and a ' . $max_hours . '-hour driving limit, some stops share a day. Try more days or a higher driving limit.';
	}

	$days_out = array();
	$prev = $start;
	foreach ($groups as $d => $day_stops) {
		$chain = array_merge(array($prev), $day_stops);
		$legs = array();
		$day_distance = 0.0; $day_duration = 0.0;
		for ($i = 0; $i < count($chain) - 1; $i++) {
			$leg = awtrip_get_leg($chain[$i], $chain[$i + 1]);
			$legs[] = array(
				'fromName' => $chain[$i]['name'], 'toName' => $chain[$i + 1]['name'],
				'fromLat' => $chain[$i]['latitude'], 'fromLng' => $chain[$i]['longitude'],
				'toLat' => $chain[$i + 1]['latitude'], 'toLng' => $chain[$i + 1]['longitude'],
				'distance_m' => $leg['distance_m'], 'duration_s' => $leg['duration_s'],
				'geometry' => $leg['geometry'], 'source' => $leg['source'],
			);
			$day_distance += $leg['distance_m'];
			$day_duration += $leg['duration_s'];
			if ($leg['source'] === 'estimate') {
				$warnings[] = 'The drive from ' . $chain[$i]['name'] . ' to ' . $chain[$i + 1]['name'] . ' is an estimate (routing service unavailable).';
			}
		}

		$n = count($day_stops);
		if ($n > 0) {
			$sum_lat = 0.0; $sum_lng = 0.0;
			foreach ($day_stops as $s) { $sum_lat += $s['latitude']; $sum_lng += $s['longitude']; }
			$mid_lat = $sum_lat / $n; $mid_lng = $sum_lng / $n;
		} else { $mid_lat = $prev['latitude']; $mid_lng = $prev['longitude']; }

		$found = awtrip_find_pois_near($mid_lat, $mid_lng, 12000);
		if (!empty($found['stale'])) $warnings[] = 'Some place suggestions may be out of date (the places service was busy).';
		$pois = $found['pois'];

		$attractions = array();
		foreach (awtrip_pick_attractions($pois, $interests, $pace) as $p) {
			$attractions[] = array('name' => $p['name'], 'kind' => $p['kind'], 'latitude' => $p['latitude'],
				'longitude' => $p['longitude'], 'osm_id' => $p['osm_id'], 'reason' => awtrip_reason_for($p['tags']),
				'detour_s' => isset($p['detour_s']) ? $p['detour_s'] : null);
		}

		$meals = array(); $fuel = array();
		$breaks = awtrip_needs_breaks($day_duration);
		if ($breaks['meal']) {
			$cafes = awtrip_rank_pois(array_values(array_filter($pois, function ($p) { return $p['kind'] === 'cafe'; })));
			if (!empty($cafes)) $meals[] = awtrip_plan_item($cafes[0]);
		}
		if ($breaks['fuel']) {
			$fuels = awtrip_rank_pois(array_values(array_filter($pois, function ($p) { return $p['kind'] === 'fuel'; })));
			if (!empty($fuels)) $fuel[] = awtrip_plan_item($fuels[0]);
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

	$groups = awtrip_split_into_days($start, $all, (int) $plan['summary']['days'], (int) $plan['summary']['max_drive_hours']);
	$before = wp_json_encode(array_map(function ($d) { return array_map(function ($s) { return $s['name']; }, $d['stops']); }, $plan['days']));
	$after  = wp_json_encode(array_map(function ($g) { return array_map(function ($s) { return $s['name']; }, $g); }, $groups));
	if ($before === $after) return null;

	foreach ($plan['days'] as $i => $d) {
		$plan['days'][$i]['stops'] = isset($groups[$i]) ? array_values($groups[$i]) : array();
	}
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
