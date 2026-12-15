<?php
/* AW Trip Planner - pure logic library (no WordPress, no network).
   Ported from the old Anything build (apps/web/src/app/api/planner/*.ts, src/lib/safety.ts,
   src/lib/place-picker-data.ts, src/lib/exports.ts). Plain code, no AI, deterministic.
   Loaded by zz-aw-trip-planner.php. Delete the awtrip/ folder to undo. */
if (!defined('ABSPATH')) exit;

/* ---------------------------------------------------------------------------
   Country -> state tree (place-picker-data.ts). ISO 3166-2 codes drive the
   Overpass area lookups; ISO 3166-1 codes bias Nominatim.
--------------------------------------------------------------------------- */
function awtrip_countries() {
	return array(
		array('name' => 'Australia', 'code' => 'au', 'states' => array(
			array('name' => 'New South Wales', 'iso' => 'AU-NSW'),
			array('name' => 'Victoria', 'iso' => 'AU-VIC'),
			array('name' => 'Queensland', 'iso' => 'AU-QLD'),
			array('name' => 'Western Australia', 'iso' => 'AU-WA'),
			array('name' => 'South Australia', 'iso' => 'AU-SA'),
			array('name' => 'Tasmania', 'iso' => 'AU-TAS'),
			array('name' => 'Australian Capital Territory', 'iso' => 'AU-ACT'),
			array('name' => 'Northern Territory', 'iso' => 'AU-NT'),
		)),
		array('name' => 'New Zealand', 'code' => 'nz', 'states' => array(
			array('name' => 'Northland', 'iso' => 'NZ-NZN'),
			array('name' => 'Auckland', 'iso' => 'NZ-AUK'),
			array('name' => 'Waikato', 'iso' => 'NZ-WKO'),
			array('name' => 'Bay of Plenty', 'iso' => 'NZ-BOP'),
			array('name' => 'Gisborne', 'iso' => 'NZ-GIS'),
			array('name' => "Hawke's Bay", 'iso' => 'NZ-HKB'),
			array('name' => 'Manawatu-Whanganui', 'iso' => 'NZ-MWT'),
			array('name' => 'Wellington', 'iso' => 'NZ-WGN'),
			array('name' => 'Nelson', 'iso' => 'NZ-NTL'),
			array('name' => 'Tasman', 'iso' => 'NZ-TAS'),
			array('name' => 'Marlborough', 'iso' => 'NZ-MBU'),
			array('name' => 'West Coast', 'iso' => 'NZ-WTC'),
			array('name' => 'Canterbury', 'iso' => 'NZ-CAN'),
			array('name' => 'Otago', 'iso' => 'NZ-OTA'),
			array('name' => 'Southland', 'iso' => 'NZ-STL'),
		)),
		array('name' => 'United Kingdom', 'code' => 'gb', 'states' => array(
			array('name' => 'England', 'iso' => 'GB-ENG'),
			array('name' => 'Scotland', 'iso' => 'GB-SCT'),
			array('name' => 'Wales', 'iso' => 'GB-WLS'),
			array('name' => 'Northern Ireland', 'iso' => 'GB-NIR'),
		)),
		array('name' => 'United States', 'code' => 'us', 'states' => array(
			array('name' => 'Alabama', 'iso' => 'US-AL'),
			array('name' => 'Alaska', 'iso' => 'US-AK'),
			array('name' => 'Arizona', 'iso' => 'US-AZ'),
			array('name' => 'Arkansas', 'iso' => 'US-AR'),
			array('name' => 'California', 'iso' => 'US-CA'),
			array('name' => 'Colorado', 'iso' => 'US-CO'),
			array('name' => 'Connecticut', 'iso' => 'US-CT'),
			array('name' => 'Delaware', 'iso' => 'US-DE'),
			array('name' => 'Florida', 'iso' => 'US-FL'),
			array('name' => 'Georgia', 'iso' => 'US-GA'),
			array('name' => 'Hawaii', 'iso' => 'US-HI'),
			array('name' => 'Idaho', 'iso' => 'US-ID'),
			array('name' => 'Illinois', 'iso' => 'US-IL'),
			array('name' => 'Indiana', 'iso' => 'US-IN'),
			array('name' => 'Iowa', 'iso' => 'US-IA'),
			array('name' => 'Kansas', 'iso' => 'US-KS'),
			array('name' => 'Kentucky', 'iso' => 'US-KY'),
			array('name' => 'Louisiana', 'iso' => 'US-LA'),
			array('name' => 'Maine', 'iso' => 'US-ME'),
			array('name' => 'Maryland', 'iso' => 'US-MD'),
			array('name' => 'Massachusetts', 'iso' => 'US-MA'),
			array('name' => 'Michigan', 'iso' => 'US-MI'),
			array('name' => 'Minnesota', 'iso' => 'US-MN'),
			array('name' => 'Mississippi', 'iso' => 'US-MS'),
			array('name' => 'Missouri', 'iso' => 'US-MO'),
			array('name' => 'Montana', 'iso' => 'US-MT'),
			array('name' => 'Nebraska', 'iso' => 'US-NE'),
			array('name' => 'Nevada', 'iso' => 'US-NV'),
			array('name' => 'New Hampshire', 'iso' => 'US-NH'),
			array('name' => 'New Jersey', 'iso' => 'US-NJ'),
			array('name' => 'New Mexico', 'iso' => 'US-NM'),
			array('name' => 'New York', 'iso' => 'US-NY'),
			array('name' => 'North Carolina', 'iso' => 'US-NC'),
			array('name' => 'North Dakota', 'iso' => 'US-ND'),
			array('name' => 'Ohio', 'iso' => 'US-OH'),
			array('name' => 'Oklahoma', 'iso' => 'US-OK'),
			array('name' => 'Oregon', 'iso' => 'US-OR'),
			array('name' => 'Pennsylvania', 'iso' => 'US-PA'),
			array('name' => 'Rhode Island', 'iso' => 'US-RI'),
			array('name' => 'South Carolina', 'iso' => 'US-SC'),
			array('name' => 'South Dakota', 'iso' => 'US-SD'),
			array('name' => 'Tennessee', 'iso' => 'US-TN'),
			array('name' => 'Texas', 'iso' => 'US-TX'),
			array('name' => 'Utah', 'iso' => 'US-UT'),
			array('name' => 'Vermont', 'iso' => 'US-VT'),
			array('name' => 'Virginia', 'iso' => 'US-VA'),
			array('name' => 'Washington', 'iso' => 'US-WA'),
			array('name' => 'West Virginia', 'iso' => 'US-WV'),
			array('name' => 'Wisconsin', 'iso' => 'US-WI'),
			array('name' => 'Wyoming', 'iso' => 'US-WY'),
			array('name' => 'District of Columbia', 'iso' => 'US-DC'),
		)),
	);
}

function awtrip_country($name) {
	$name = strtolower(trim((string) $name));
	foreach (awtrip_countries() as $c) {
		if (strtolower($c['name']) === $name || strtolower($c['code']) === $name) return $c;
	}
	return null;
}

function awtrip_country_iso($country, $state) {
	$c = awtrip_country($country);
	if (!$c) return '';
	$state = strtolower(trim((string) $state));
	foreach ($c['states'] as $s) {
		if (strtolower($s['name']) === $state) return $s['iso'];
	}
	return '';
}

/* ---------------------------------------------------------------------------
   Safety: validation, profanity filter (safety.ts). Defence in depth - the
   server never trusts the browser.
--------------------------------------------------------------------------- */
function awtrip_rude_words() {
	return array(
		'fuck', 'fuk', 'shit', 'bitch', 'cunt', 'arsehole', 'asshole', 'bastard', 'dick', 'cock',
		'pussy', 'slut', 'whore', 'wanker', 'bollocks', 'crap', 'pendejo', 'coño', 'mierda', 'puto', 'puta',
	);
}

function awtrip_rude_re() {
	static $re = null;
	if ($re !== null) return $re;
	$p = array();
	foreach (awtrip_rude_words() as $w) $p[] = preg_quote($w, '/');
	$re = '/(?:' . implode('|', $p) . ')/iu';
	return $re;
}

function awtrip_contains_profanity($text) {
	if (!is_string($text) || $text === '') return false;
	return (bool) preg_match(awtrip_rude_re(), $text);
}

/** Replace rude words with ▁ so they never appear on a public page. */
function awtrip_mask_profanity($text) {
	if (!is_string($text) || $text === '') return (string) $text;
	return preg_replace_callback(awtrip_rude_re(), function ($m) {
		$n = min(mb_strlen($m[0]), 6);
		return str_repeat('▁', $n);
	}, $text);
}

function awtrip_clamp_int($v, $min, $max, $fallback) {
	if (!is_numeric($v)) return $fallback;
	$n = (float) $v;
	return (int) min($max, max($min, round($n)));
}

/** Trim control characters and cap length (cleanText). */
function awtrip_clean_text($v, $max_len) {
	$s = (string) $v;
	$s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $s);
	$s = trim($s);
	if (function_exists('mb_substr')) $s = mb_substr($s, 0, $max_len);
	else $s = substr($s, 0, $max_len);
	return $s;
}

function awtrip_valid_email($s) {
	if (!is_string($s) || $s === '') return true; // optional field
	return (bool) preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $s) && strlen($s) <= 200;
}

/** A place from user input: name + sane coordinates. */
function awtrip_valid_place($p) {
	if (!is_array($p)) return false;
	$name = isset($p['name']) ? $p['name'] : '';
	if (!is_string($name) || trim($name) === '' || strlen($name) > 200) return false;
	if (!isset($p['latitude'], $p['longitude']) || !is_numeric($p['latitude']) || !is_numeric($p['longitude'])) return false;
	$la = (float) $p['latitude'];
	$ln = (float) $p['longitude'];
	if (!is_finite($la) || !is_finite($ln)) return false;
	return abs($la) <= 90 && abs($ln) <= 180;
}

/** Normalise a place from user input into the shape the planner uses. */
function awtrip_norm_place($p) {
	return array(
		'name'          => awtrip_clean_text(isset($p['name']) ? $p['name'] : '', 200),
		'kind'          => awtrip_clean_text(isset($p['kind']) ? $p['kind'] : 'town', 24),
		'latitude'      => round((float) $p['latitude'], 6),
		'longitude'     => round((float) $p['longitude'], 6),
		'state_region'  => isset($p['state_region']) ? awtrip_clean_text($p['state_region'], 120) : null,
		'country'       => isset($p['country']) ? awtrip_clean_text($p['country'], 80) : null,
		'osm_id'        => isset($p['osm_id']) ? awtrip_clean_text($p['osm_id'], 64) : null,
	);
}

/* ---------------------------------------------------------------------------
   Geometry + formatting (routing.ts)
--------------------------------------------------------------------------- */
const AWTRIP_EARTH_RADIUS_M = 6371000;
const AWTRIP_FALLBACK_FACTOR = 1.3;   // road distance vs straight line
const AWTRIP_FALLBACK_SPEED_KMH = 70;

/* Stop picking: ignore candidates this close to a day's start, and give the
   whole plan request a hard time budget so a slow free service can never hold
   a visitor (or the site) hostage. */
const AWTRIP_START_SKIP_M = 40000;
const AWTRIP_PLAN_BUDGET_S = 12.0;

function awtrip_straight_line_m($a, $b) {
	$d_lat = (($b['latitude'] - $a['latitude']) * M_PI) / 180;
	$d_lng = (($b['longitude'] - $a['longitude']) * M_PI) / 180;
	$la1 = ($a['latitude'] * M_PI) / 180;
	$la2 = ($b['latitude'] * M_PI) / 180;
	$h = sin($d_lat / 2) * sin($d_lat / 2) + cos($la1) * cos($la2) * sin($d_lng / 2) * sin($d_lng / 2);
	if ($h > 1) $h = 1;
	return 2 * AWTRIP_EARTH_RADIUS_M * asin(sqrt($h));
}

function awtrip_haversine_m($a, $b) {
	return awtrip_straight_line_m($a, $b);
}

/** Fallback leg: straight line x 1.3 at 70 km/h, labelled "estimate". */
function awtrip_estimate_leg($a, $b) {
	$distance_m = awtrip_straight_line_m($a, $b) * AWTRIP_FALLBACK_FACTOR;
	$duration_s = ($distance_m / (AWTRIP_FALLBACK_SPEED_KMH * 1000)) * 3600;
	return array(
		'distance_m' => (int) round($distance_m),
		'duration_s' => (int) round($duration_s),
		'geometry'   => null,
		'source'     => 'estimate',
	);
}

function awtrip_format_km($distance_m) {
	if ($distance_m >= 1000) return round($distance_m / 1000) . ' km';
	return round($distance_m) . ' m';
}

function awtrip_format_duration($duration_s) {
	$total_min = (int) round($duration_s / 60);
	$h = (int) floor($total_min / 60);
	$min = $total_min % 60;
	if ($h <= 0) return $min . ' min';
	return $h . ' h ' . $min . ' min';
}

/* ---------------------------------------------------------------------------
   POI tags -> kind / reason / ranking (overpass.ts)
--------------------------------------------------------------------------- */
function awtrip_poi_kind($tags) {
	if (!is_array($tags)) return 'other';
	if (isset($tags['natural']) && $tags['natural'] === 'beach') return 'beach';
	if (isset($tags['natural']) && $tags['natural'] === 'waterfall') return 'waterfall';
	if (isset($tags['tourism']) && $tags['tourism'] === 'museum') return 'museum';
	if (isset($tags['tourism']) && $tags['tourism'] === 'zoo') return 'zoo';
	if (isset($tags['tourism']) && $tags['tourism'] === 'viewpoint') return 'lookout';
	if (isset($tags['tourism'])) return 'attraction';
	if (isset($tags['historic'])) return 'attraction';
	if (isset($tags['leisure']) && $tags['leisure'] === 'park') return 'park';
	if (isset($tags['amenity']) && ($tags['amenity'] === 'cafe' || $tags['amenity'] === 'restaurant')) return 'cafe';
	if (isset($tags['amenity']) && $tags['amenity'] === 'fuel') return 'fuel';
	return 'other';
}

function awtrip_reason_for($tags) {
	if (!is_array($tags)) return 'Point of interest marked on OpenStreetMap';
	if (isset($tags['natural']) && $tags['natural'] === 'beach') return 'Beach marked on OpenStreetMap';
	if (isset($tags['natural']) && $tags['natural'] === 'waterfall') return 'Waterfall marked on OpenStreetMap';
	if (isset($tags['tourism']) && $tags['tourism'] === 'viewpoint') return 'Lookout with views marked on OpenStreetMap';
	if (isset($tags['tourism']) && $tags['tourism'] === 'museum') return 'Museum marked on OpenStreetMap';
	if (isset($tags['tourism']) && $tags['tourism'] === 'zoo') return 'Zoo or wildlife park marked on OpenStreetMap';
	if (isset($tags['tourism']) && $tags['tourism'] === 'attraction') return 'Visitor attraction marked on OpenStreetMap';
	if (isset($tags['historic']) && ($tags['historic'] === 'memorial' || $tags['historic'] === 'monument')) return 'Memorial or monument marked on OpenStreetMap';
	if (isset($tags['historic'])) return 'Historic site (' . str_replace('_', ' ', $tags['historic']) . ') marked on OpenStreetMap';
	if (isset($tags['leisure']) && $tags['leisure'] === 'park') return 'Park marked on OpenStreetMap';
	if (isset($tags['amenity']) && $tags['amenity'] === 'cafe') return 'Cafe marked on OpenStreetMap';
	if (isset($tags['amenity']) && $tags['amenity'] === 'restaurant') return 'Restaurant marked on OpenStreetMap';
	if (isset($tags['amenity']) && $tags['amenity'] === 'fuel') return 'Fuel station marked on OpenStreetMap';
	return 'Point of interest marked on OpenStreetMap';
}

function awtrip_tag_richness($tags) {
	if (!is_array($tags)) return 0;
	$score = 0;
	if (!empty($tags['website']) || !empty($tags['contact:website'])) $score += 2;
	if (!empty($tags['opening_hours'])) $score += 2;
	if (!empty($tags['wikipedia']) || !empty($tags['wikidata'])) $score += 3;
	if (!empty($tags['description'])) $score += 1;
	if (!empty($tags['phone']) || !empty($tags['contact:phone'])) $score += 1;
	return $score;
}

/** Rough detour time: straight line x 1.3 x 2 at 70 km/h, plus 5 min visit. */
function awtrip_detour_seconds($from, $poi) {
	$straight = awtrip_straight_line_m($from, $poi);
	return (int) round((($straight * AWTRIP_FALLBACK_FACTOR * 2) / ((AWTRIP_FALLBACK_SPEED_KMH * 1000) / 3600)) + 300);
}

/** Ranked by tag richness, then detour, then name. Deterministic. */
function awtrip_rank_pois($pois) {
	usort($pois, function ($a, $b) {
		$r = awtrip_tag_richness(isset($b['tags']) ? $b['tags'] : null) - awtrip_tag_richness(isset($a['tags']) ? $a['tags'] : null);
		if ($r !== 0) return $r;
		$da = isset($a['detour_s']) ? $a['detour_s'] : 0;
		$db = isset($b['detour_s']) ? $b['detour_s'] : 0;
		if ($da !== $db) return $da < $db ? -1 : 1;
		return strcasecmp($a['name'], $b['name']);
	});
	return $pois;
}

/* The exact Overpass filters the planner asks for. */
function awtrip_poi_filters() {
	return array(
		'tourism=attraction', 'tourism=viewpoint', 'tourism=museum', 'tourism=zoo',
		'natural=beach', 'natural=waterfall', 'leisure=park',
		'amenity=cafe', 'amenity=restaurant', 'amenity=fuel', 'historic',
	);
}

function awtrip_build_overpass_query($lat, $lng, $radius_m) {
	$lines = array();
	foreach (awtrip_poi_filters() as $f) {
		$lines[] = 'node(around:' . round($radius_m) . ',' . $lat . ',' . $lng . ')[' . $f . '];';
	}
	return "[out:json][timeout:10];\n" . implode("\n", $lines) . "\nout center 50;";
}

/* ---------------------------------------------------------------------------
   Planner: ordering, day splitting, attraction picking (planner.ts)
--------------------------------------------------------------------------- */
const AWTRIP_MAX_DETOUR_S = 900; // 15 minutes there-and-back budget

function awtrip_pace_counts($pace) {
	$m = array('relaxed' => array(2, 2), 'normal' => array(3, 4), 'packed' => array(5, 5));
	return isset($m[$pace]) ? $m[$pace] : $m['normal'];
}

function awtrip_path_length($start, $order) {
	$total = 0.0;
	$prev = $start;
	foreach ($order as $p) {
		$total += awtrip_haversine_m($prev, $p);
		$prev = $p;
	}
	return $total;
}

/** Nearest-neighbour order, then a 2-opt improvement pass. Deterministic. */
function awtrip_order_stops($start, $stops) {
	if (count($stops) <= 1) return array_values($stops);
	$remaining = array_values($stops);
	$order = array();
	$current = $start;
	while (count($remaining) > 0) {
		$best_idx = 0;
		$best_dist = INF;
		foreach ($remaining as $i => $r) {
			$d = awtrip_haversine_m($current, $r);
			if ($d < $best_dist) { $best_dist = $d; $best_idx = $i; }
		}
		$current = $remaining[$best_idx];
		$order[] = $remaining[$best_idx];
		array_splice($remaining, $best_idx, 1);
	}

	$best = $order;
	$best_len = awtrip_path_length($start, $best);
	$improved = true;
	$guard = 0;
	$n = count($best);
	while ($improved && $guard < 50) {
		$improved = false;
		$guard++;
		for ($i = 0; $i < $n - 1; $i++) {
			for ($j = $i + 1; $j < $n; $j++) {
				$candidate = $best;
				$seg = array_reverse(array_slice($candidate, $i, $j - $i + 1));
				array_splice($candidate, $i, $j - $i + 1, $seg);
				$len = awtrip_path_length($start, $candidate);
				if ($len < $best_len - 1) {
					$best = $candidate;
					$best_len = $len;
					$improved = true;
				}
			}
		}
	}
	return $best;
}

/** Minimum number of days so every day's drive stays inside the visitor's
    daily limit: pack the stops in order, open a new day the moment the next leg
    would break the limit, and split a single over-long leg (a first or only leg
    included) across whole days. Never fewer than one. Pure and testable, so the
    caller can add extra days (and warn) instead of quietly overdriving day one. */
function awtrip_min_days_for_drive($start, $ordered_stops, $max_drive_hours) {
	$max_drive_s = max(1.0, (float) $max_drive_hours * 3600);
	$stops = array_values((array) $ordered_stops);
	$days = 1; $cur_s = 0.0; $prev = $start;
	foreach ($stops as $s) {
		$leg_s = awtrip_estimate_leg($prev, $s)['duration_s'];
		/* Open a new day the moment the next leg would break the limit. */
		if ($cur_s > 0.0 && ($cur_s + $leg_s) > $max_drive_s) { $days++; $cur_s = 0.0; }
		$cur_s += $leg_s;
		/* A single leg longer than a day (a first or only leg included) is split
		   across whole days too, so day one is never left over the limit. */
		while ($cur_s > $max_drive_s) { $days++; $cur_s -= $max_drive_s; }
		$prev = $s;
	}
	return max(1, $days);
}

/** Split ordered stops into $days days by drive time, so each day is roughly
    equal and no day is over the visitor's daily limit. A day boundary that
    falls inside a leg becomes a synthetic overnight waypoint on that leg (a
    single leg longer than several days is cut into even pieces this way). Pure
    and testable; the caller passes at least awtrip_min_days_for_drive() days so
    the even budget never exceeds the limit. */
function awtrip_split_days_by_drive($start, $ordered_stops, $days, $max_drive_hours) {
	$stops = array_values((array) $ordered_stops);
	$days  = max(1, (int) $days);
	if (count($stops) === 0) return array();

	$nodes = array_merge(array($start), $stops);
	$n = count($nodes);
	$leg = array(); $cum = array(0.0);
	for ($i = 1; $i < $n; $i++) {
		$leg[$i] = (float) awtrip_estimate_leg($nodes[$i - 1], $nodes[$i])['duration_s'];
		$cum[$i] = $cum[$i - 1] + $leg[$i];
	}
	$total = $cum[$n - 1];
	if ($total <= 0.0 || $days <= 1) return array($stops);

	/* Even budget per day, never above the daily limit: a day boundary falling
	   inside a leg is cut out as a fresh overnight waypoint on that leg. */
	$limit_s = max(1.0, (float) $max_drive_hours * 3600);
	$budget  = min($total / $days, $limit_s);

	$groups = array(); $current = array(); $used = 0.0;
	for ($i = 1; $i < $n; $i++) {
		$from = $nodes[$i - 1];
		$to   = $nodes[$i];
		$len  = $leg[$i];
		$guard = 0;
		while ($guard++ < 200) {
			$room = $budget - $used;
			if ($len <= $room + 1.0) {                 /* the leg fits */
				$current[] = $to; $used += $len; break;
			}
			if ($room > 1.0) {                         /* room for part of it: cut */
				$wp = awtrip_waypoint_at_fraction($from, $to, $room / $len);
				$current[] = $wp;
				$groups[] = $current; $current = array();
				$from = $wp; $len -= $room; $used = 0.0;
				continue;
			}
			if (count($current) > 0) {                 /* no room: close the day */
				$groups[] = $current; $current = array(); $used = 0.0;
				continue;
			}
			$current[] = $to; $used += $len; break;    /* nothing to cut: keep it */
		}
	}
	if (count($current) > 0) $groups[] = $current;
	return $groups;
}

/** Pick places for a day: pace count, first-interest filter, detour cap. */
function awtrip_pick_attractions($pois, $interests, $pace, $max_detour_s = AWTRIP_MAX_DETOUR_S) {
	list($min_count, $max_count) = awtrip_pace_counts($pace);
	$interest_kinds = array(
		'Nature'              => array('park', 'lookout', 'beach', 'waterfall'),
		'Food and drink'      => array('cafe'),
		'History and culture' => array('museum', 'attraction'),
		'Family fun'          => array('zoo', 'attraction', 'park'),
		'Beaches'             => array('beach'),
		'Scenic drives'       => array('lookout'),
		'Markets'             => array(),
		'Wildlife'            => array('zoo'),
	);
	$first = (is_array($interests) && count($interests) > 0) ? $interests[0] : '';
	$kinds = isset($interest_kinds[$first]) ? $interest_kinds[$first] : null;

	$filtered = array();
	foreach ($pois as $p) {
		if ((isset($p['detour_s']) ? $p['detour_s'] : 0) > $max_detour_s) continue;
		if ($kinds === null) { $filtered[] = $p; continue; }
		if (in_array($p['kind'], $kinds, true)) $filtered[] = $p;
	}
	$ranked = awtrip_rank_pois($filtered);
	$count = min($max_count, max($min_count, count($ranked)));
	return array_slice($ranked, 0, $count);
}

/** Fuel and meal suggestions roughly every 2 hours of driving. */
function awtrip_needs_breaks($duration_s) {
	return array(
		'meal' => $duration_s > 45 * 60,
		'fuel' => $duration_s > 2 * 3600,
	);
}

/* ---------------------------------------------------------------------------
   Local corridor search over the site's own place database.
   The DB read lives in awtrip-http.php; everything here is pure and testable.
--------------------------------------------------------------------------- */

/* Visitor interests -> aw_place categories (taxonomy aw_type term slugs). */
function awtrip_interest_terms() {
	return array(
		'Nature'              => array('national-park', 'nature-reserve', 'waterfall', 'mountain-peak'),
		'Food and drink'      => array(),
		'History and culture' => array('historic-site', 'museum-gallery'),
		'Family fun'          => array('theme-park', 'zoo-wildlife'),
		'Beaches'             => array('beach'),
		'Scenic drives'       => array('lookout', 'mountain-peak'),
		'Markets'             => array(),
		'Wildlife'            => array('zoo-wildlife', 'nature-reserve'),
	);
}

/* Human label for each aw_type term (shown next to a suggested stop). */
function awtrip_type_labels() {
	return array(
		'historic-site'  => 'Historic site',
		'attraction'     => 'Attraction',
		'museum-gallery' => 'Museum or gallery',
		'mountain-peak'  => 'Mountain peak',
		'lookout'        => 'Lookout',
		'beach'          => 'Beach',
		'nature-reserve' => 'Nature reserve',
		'waterfall'      => 'Waterfall',
		'national-park'  => 'National park',
		'zoo-wildlife'   => 'Zoo or wildlife park',
		'theme-park'     => 'Theme park',
	);
}

function awtrip_type_label($slug) {
	$m = awtrip_type_labels();
	return isset($m[$slug]) ? $m[$slug] : '';
}

/* aw_type term -> the planner's internal kind (so ranking/reason still work). */
function awtrip_place_kind($slug) {
	$m = array(
		'national-park'   => 'park',
		'nature-reserve'  => 'park',
		'waterfall'       => 'waterfall',
		'mountain-peak'   => 'lookout',
		'lookout'         => 'lookout',
		'beach'           => 'beach',
		'historic-site'   => 'attraction',
		'museum-gallery'  => 'museum',
		'zoo-wildlife'    => 'zoo',
		'theme-park'      => 'attraction',
		'attraction'      => 'attraction',
	);
	return isset($m[$slug]) ? $m[$slug] : 'other';
}

function awtrip_place_reason($slug) {
	$label = awtrip_type_label($slug);
	if ($label === '') return 'Place of interest near the route';
	return $label . ' near the route';
}

/* ---------------------------------------------------------------------------
   Road-trip ranking: scenic places first, then attractions, museums and
   historic sites; generic or unnamed items are demoted, and a place with a
   description, website or wikidata gets a small nod.
--------------------------------------------------------------------------- */

/* aw_type term -> road-trip tier. 2 = scenic, 1 = culture, 0 = everything else. */
function awtrip_scenic_tiers() {
	return array(
		'lookout'        => 2,
		'waterfall'      => 2,
		'national-park'  => 2,
		'beach'          => 2,
		'nature-reserve' => 2,
		'mountain-peak'  => 2,
		'attraction'     => 1,
		'museum-gallery' => 1,
		'historic-site'  => 1,
	);
}

function awtrip_scenic_tier($slug) {
	$m = awtrip_scenic_tiers();
	return isset($m[$slug]) ? $m[$slug] : 0;
}

/* Names that say nothing about a place: "Street Art", "City Skyline Views", or
   no name at all. */
function awtrip_generic_names() {
	return array(
		'street art', 'city skyline', 'city skyline views', 'skyline', 'skyline views',
		'unnamed', 'unknown', 'n/a', 'none', 'point of interest', 'points of interest',
	);
}

function awtrip_is_generic_name($name) {
	$n = strtolower(trim((string) $name));
	if ($n === '') return true;
	return in_array($n, awtrip_generic_names(), true);
}

/* Names that are really codes rather than places: "MNP01", all-caps tokens,
   anything with no letters, or fewer than four letters. These come out of the
   open data as import artifacts and add nothing to a road trip. */
function awtrip_is_junk_name($name) {
	$n = trim((string) $name);
	if ($n === '') return true;
	$letters = preg_replace('/[^A-Za-z]/', '', $n);
	if (strlen($letters) < 4) return true;
	if (preg_match('/^[A-Z0-9][A-Z0-9 \-\/]*$/', $n)) return true;
	return false;
}

/* A place carries real signal when it has a description, a website or wikidata. */
function awtrip_place_richness($p) {
	if (!is_array($p)) return 0;
	$r = 0;
	if (!empty($p['desc'])) $r++;
	if (!empty($p['website'])) $r++;
	if (!empty($p['wikidata'])) $r++;
	return $r;
}

/* Shared ranking for stop candidates: demote code-like and generic or unnamed
   names, prefer scenic types, then richer places, then the interest score, then
   closeness to the route. Deterministic. */
function awtrip_pick_rank_cmp($a, $b) {
	$ja = awtrip_is_junk_name(isset($a['name']) ? $a['name'] : '') ? 1 : 0;
	$jb = awtrip_is_junk_name(isset($b['name']) ? $b['name'] : '') ? 1 : 0;
	if ($ja !== $jb) return $ja - $jb;
	$ga = awtrip_is_generic_name(isset($a['name']) ? $a['name'] : '') ? 1 : 0;
	$gb = awtrip_is_generic_name(isset($b['name']) ? $b['name'] : '') ? 1 : 0;
	if ($ga !== $gb) return $ga - $gb;
	$ta = awtrip_scenic_tier(isset($a['type_slug']) ? $a['type_slug'] : '');
	$tb = awtrip_scenic_tier(isset($b['type_slug']) ? $b['type_slug'] : '');
	if ($ta !== $tb) return $tb - $ta;
	$ra = awtrip_place_richness($a);
	$rb = awtrip_place_richness($b);
	if ($ra !== $rb) return $rb - $ra;
	$sa = isset($a['score']) ? (int) $a['score'] : 0;
	$sb = isset($b['score']) ? (int) $b['score'] : 0;
	if ($sa !== $sb) return $sb - $sa;
	$da = isset($a['dist_m']) ? $a['dist_m'] : INF;
	$db = isset($b['dist_m']) ? $b['dist_m'] : INF;
	if ($da !== $db) return $da < $db ? -1 : 1;
	$pa = isset($a['pos_m']) ? $a['pos_m'] : 0;
	$pb = isset($b['pos_m']) ? $b['pos_m'] : 0;
	if ($pa !== $pb) return $pa < $pb ? -1 : 1;
	return strcasecmp((string) $a['name'], (string) $b['name']);
}

/* Score a place against the visitor's interests: 2 for the first interest,
   1 for a later one, 0 for no match. Deterministic. */
function awtrip_interest_score($type_slug, $interests) {
	if (!is_array($interests) || count($interests) === 0 || $type_slug === '') return 0;
	$terms = awtrip_interest_terms();
	$score = 0;
	foreach (array_values($interests) as $i => $label) {
		if (!isset($terms[$label])) continue;
		if (in_array($type_slug, $terms[$label], true)) {
			$score = max($score, $i === 0 ? 2 : 1);
		}
	}
	return $score;
}

/* Both place links and the site's /places/<state>/<name>/ pattern. */
function awtrip_place_path($state_slug, $post_name) {
	$s = trim((string) $state_slug, '/');
	$n = trim((string) $post_name, '/');
	if ($s === '' || $n === '') return '';
	return '/places/' . $s . '/' . $n . '/';
}

/* ---------------------------------------------------------------------------
   Geometry along a route: build the day's line, bound it, measure a place's
   distance from the line and its position along it.
--------------------------------------------------------------------------- */

/* Turn a day's legs into a single polyline of {latitude, longitude} points. */
function awtrip_day_route_line($legs) {
	$line = array();
	foreach ((array) $legs as $leg) {
		if (!empty($leg['geometry'])) {
			$pts = awtrip_decode_polyline($leg['geometry']);
			foreach ($pts as $p) $line[] = array('latitude' => $p[0], 'longitude' => $p[1]);
			continue;
		}
		if (isset($leg['fromLat'], $leg['fromLng'])) $line[] = array('latitude' => (float) $leg['fromLat'], 'longitude' => (float) $leg['fromLng']);
		if (isset($leg['toLat'], $leg['toLng'])) $line[] = array('latitude' => (float) $leg['toLat'], 'longitude' => (float) $leg['toLng']);
	}
	return $line;
}

/* Bounding box (min_lat, min_lng, max_lat, max_lng) widened by $pad_m. */
function awtrip_line_bounds($line, $pad_m = 0) {
	if (!is_array($line) || count($line) === 0) return array(0.0, 0.0, 0.0, 0.0);
	$min_lat = 90.0; $max_lat = -90.0; $min_lng = 180.0; $max_lng = -180.0;
	foreach ($line as $p) {
		$la = (float) $p['latitude']; $ln = (float) $p['longitude'];
		if ($la < $min_lat) $min_lat = $la;
		if ($la > $max_lat) $max_lat = $la;
		if ($ln < $min_lng) $min_lng = $ln;
		if ($ln > $max_lng) $max_lng = $ln;
	}
	$pad_lat = $pad_m / 110540.0;
	$mid_lat = ($min_lat + $max_lat) / 2;
	$cos = cos($mid_lat * M_PI / 180);
	if ($cos < 0.05) $cos = 0.05;
	$pad_lng = $pad_m / (111320.0 * $cos);
	return array($min_lat - $pad_lat, $min_lng - $pad_lng, $max_lat + $pad_lat, $max_lng + $pad_lng);
}

/* Nearest projection of a point onto a polyline: distance from the line and
   how far along the line the nearest point sits (metres). Deterministic. */
function awtrip_project_on_line($point, $line) {
	if (!is_array($line) || count($line) < 2) return array('pos_m' => INF, 'dist_m' => INF);
	$best_d = INF; $best_pos = INF; $acc = 0.0;
	$n = count($line);
	for ($i = 0; $i < $n - 1; $i++) {
		$a = $line[$i]; $b = $line[$i + 1];
		$lat0 = (($a['latitude'] + $b['latitude']) / 2) * M_PI / 180;
		$kx = cos($lat0) * 111320.0;
		$ky = 110540.0;
		$ax = $a['longitude'] * $kx; $ay = $a['latitude'] * $ky;
		$bx = $b['longitude'] * $kx; $by = $b['latitude'] * $ky;
		$px = $point['longitude'] * $kx; $py = $point['latitude'] * $ky;
		$dx = $bx - $ax; $dy = $by - $ay;
		$len2 = $dx * $dx + $dy * $dy;
		$seg_len = sqrt($len2);
		if ($len2 <= 0) {
			$t = 0.0;
			$d = sqrt(($px - $ax) * ($px - $ax) + ($py - $ay) * ($py - $ay));
		} else {
			$t = (($px - $ax) * $dx + ($py - $ay) * $dy) / $len2;
			if ($t < 0) $t = 0.0; elseif ($t > 1) $t = 1.0;
			$cx = $ax + $t * $dx; $cy = $ay + $t * $dy;
			$d = sqrt(($px - $cx) * ($px - $cx) + ($py - $cy) * ($py - $cy));
		}
		$pos = $acc + $t * $seg_len;
		if ($d < $best_d) { $best_d = $d; $best_pos = $pos; }
		$acc += $seg_len;
	}
	return array('pos_m' => $best_pos, 'dist_m' => $best_d);
}

function awtrip_route_distance_m($point, $line) {
	$p = awtrip_project_on_line($point, $line);
	return $p['dist_m'];
}

/* Total length of a polyline in metres. */
function awtrip_line_length_m($line) {
	if (!is_array($line) || count($line) < 2) return 0.0;
	$total = 0.0;
	for ($i = 0; $i < count($line) - 1; $i++) $total += awtrip_straight_line_m($line[$i], $line[$i + 1]);
	return $total;
}

/* The point on a polyline $pos_m from its start (clamped to the ends). */
function awtrip_line_point_at($line, $pos_m) {
	if (!is_array($line) || count($line) < 2) return null;
	$want = max(0.0, (float) $pos_m);
	$acc = 0.0;
	for ($i = 0; $i < count($line) - 1; $i++) {
		$a = $line[$i]; $b = $line[$i + 1];
		$seg = awtrip_straight_line_m($a, $b);
		if ($seg <= 0) continue;
		if ($acc + $seg >= $want) {
			$t = ($want - $acc) / $seg;
			return array(
				'latitude'  => (float) $a['latitude'] + $t * ((float) $b['latitude'] - (float) $a['latitude']),
				'longitude' => (float) $a['longitude'] + $t * ((float) $b['longitude'] - (float) $a['longitude']),
			);
		}
		$acc += $seg;
	}
	$last = $line[count($line) - 1];
	return array('latitude' => (float) $last['latitude'], 'longitude' => (float) $last['longitude']);
}

/* Points spaced along a polyline: one every ~$every_m metres, capped at $max.
   Used to query small, indexed boxes along the route instead of one big box. */
function awtrip_route_samples($line, $every_m = 25000, $max = 40) {
	$out = array();
	if (!is_array($line) || count($line) < 2) return $out;
	$len = awtrip_line_length_m($line);
	if ($len <= 0) {
		$out[] = array('latitude' => (float) $line[0]['latitude'], 'longitude' => (float) $line[0]['longitude']);
		return $out;
	}
	$every = max(1000.0, (float) $every_m);
	$n = (int) ceil($len / $every);
	if ($n < 1) $n = 1;
	if ($n > (int) $max) $n = (int) $max;
	$step = $len / $n;
	for ($i = 0; $i <= $n; $i++) {
		$p = awtrip_line_point_at($line, $i * $step);
		if ($p) $out[] = $p;
	}
	return $out;
}

/* Rough there-and-back detour for a place sitting $offset_m off the route. */
function awtrip_offset_detour_s($offset_m) {
	$speed = (AWTRIP_FALLBACK_SPEED_KMH * 1000) / 3600;
	return (int) round((($offset_m * AWTRIP_FALLBACK_FACTOR * 2) / $speed) + 300);
}

/* ---------------------------------------------------------------------------
   Time budget: a free planner has to answer quickly even when a free service
   is slow. These let the builder stop early and hand back a partial plan.
--------------------------------------------------------------------------- */
function awtrip_time_left($started, $budget = AWTRIP_PLAN_BUDGET_S, $now = null) {
	if ($now === null) $now = microtime(true);
	return (float) $budget - ((float) $now - (float) $started);
}

function awtrip_plan_expired($started, $budget = AWTRIP_PLAN_BUDGET_S, $now = null) {
	return awtrip_time_left($started, $budget, $now) <= 0;
}

/* Whether a step should take the fast straight-line estimate instead of a live
   route: the caller already flagged the run partial, or the budget is gone. */
function awtrip_use_estimate($partial, $started, $budget = AWTRIP_PLAN_BUDGET_S, $now = null) {
	return (bool) $partial || awtrip_plan_expired($started, $budget, $now);
}

/* ---------------------------------------------------------------------------
   Overnight towns: snap a day's split point to a real town near the route.
   The caller supplies the candidate towns (from the aw_area taxonomy); this
   picks the best one. Pure and deterministic.
--------------------------------------------------------------------------- */
function awtrip_snap_overnight_town($point, $towns, $max_km = 25, $min_places = 1) {
	if (!is_array($towns) || count($towns) === 0 || !isset($point['latitude'], $point['longitude'])) return null;
	$max_m = $max_km * 1000;
	$cands = array();
	foreach ($towns as $t) {
		if (!is_array($t) || !isset($t['latitude'], $t['longitude'])) continue;
		$name = isset($t['name']) ? trim((string) $t['name']) : '';
		if ($name === '' || awtrip_is_generic_name($name)) continue;
		$d = awtrip_straight_line_m($point, array('latitude' => (float) $t['latitude'], 'longitude' => (float) $t['longitude']));
		if (!is_finite($d) || $d > $max_m) continue;
		$cands[] = array(
			'name'      => $name,
			'slug'      => isset($t['slug']) ? $t['slug'] : '',
			'latitude'  => (float) $t['latitude'],
			'longitude' => (float) $t['longitude'],
			'count'     => isset($t['count']) ? (int) $t['count'] : 0,
			'url'       => isset($t['url']) ? $t['url'] : '',
			'dist_m'    => $d,
		);
	}
	if (count($cands) === 0) return null;

	$enough = array();
	foreach ($cands as $c) { if ($c['count'] >= $min_places) $enough[] = $c; }
	$pool = count($enough) ? $enough : $cands;

	usort($pool, function ($a, $b) {
		if ($a['count'] !== $b['count']) return $b['count'] - $a['count']; /* bigger towns first */
		if ($a['dist_m'] !== $b['dist_m']) return $a['dist_m'] < $b['dist_m'] ? -1 : 1;
		return strcasecmp($a['name'], $b['name']);
	});
	return $pool[0];
}

/* ---------------------------------------------------------------------------
   Spread + pick: rank by interest match then by distance from the route, then
   spread the picks along the route so they are not clustered.
--------------------------------------------------------------------------- */

/* Choose up to $count candidates, spread along the route by $min_gap_m. */
function awtrip_spread_picks($candidates, $count, $min_gap_m = 4000) {
	if (!is_array($candidates) || count($candidates) === 0 || $count <= 0) return array();
	$cands = array_values($candidates);
	usort($cands, 'awtrip_pick_rank_cmp');

	$picked = array();
	foreach ($cands as $c) {
		if (count($picked) >= $count) break;
		$ok = true;
		foreach ($picked as $p) {
			if (abs(((float) $p['pos_m']) - ((float) $c['pos_m'])) < $min_gap_m) { $ok = false; break; }
		}
		if ($ok) $picked[] = $c;
	}
	/* Nothing else within the gap: relax and fill from the remainder. */
	if (count($picked) < $count) {
		foreach ($cands as $c) {
			if (count($picked) >= $count) break;
			$dup = false;
			foreach ($picked as $p) { if ($p['name'] === $c['name']) { $dup = true; break; } }
			if (!$dup) $picked[] = $c;
		}
	}
	usort($picked, function ($a, $b) {
		$pa = isset($a['pos_m']) ? (float) $a['pos_m'] : 0.0;
		$pb = isset($b['pos_m']) ? (float) $b['pos_m'] : 0.0;
		if ($pa !== $pb) return $pa < $pb ? -1 : 1;
		return strcasecmp((string) $a['name'], (string) $b['name']);
	});
	return $picked;
}

/* Divide the route into equal segments and keep at most $per_segment of the
   best-ranked candidates in each, so the day's stops are spread along the drive
   instead of clustering. Leftover slots are filled by rank, $min_gap_m apart.
   Pure and deterministic. */
function awtrip_segment_picks($candidates, $route_len_m, $count, $per_segment = 2, $min_gap_m = 0) {
	if (!is_array($candidates) || count($candidates) === 0 || $count <= 0) return array();
	$cands = array_values($candidates);
	usort($cands, 'awtrip_pick_rank_cmp');
	if ($per_segment < 1) $per_segment = 1;

	$seg_count = max(1, (int) ceil($count / $per_segment));
	$seg_len = ($route_len_m > 0) ? ($route_len_m / $seg_count) : 0.0;

	$buckets = array();
	foreach ($cands as $c) {
		$pos = isset($c['pos_m']) ? (float) $c['pos_m'] : 0.0;
		$seg = ($seg_len > 0) ? (int) floor($pos / $seg_len) : 0;
		if ($seg < 0) $seg = 0;
		if ($seg > $seg_count - 1) $seg = $seg_count - 1;
		if (!isset($buckets[$seg])) $buckets[$seg] = array();
		if (count($buckets[$seg]) < $per_segment) $buckets[$seg][] = $c;
	}

	$picked = array();
	for ($s = 0; $s < $seg_count; $s++) {
		if (!empty($buckets[$s])) foreach ($buckets[$s] as $c) $picked[] = $c;
	}

	/* Room left over: fill from the best remaining, keeping a gap if asked. */
	if (count($picked) < $count) {
		foreach ($cands as $c) {
			if (count($picked) >= $count) break;
			$dup = false;
			foreach ($picked as $p) {
				if ($p['name'] === $c['name']) { $dup = true; break; }
				if ($min_gap_m > 0 && abs(((float) $p['pos_m']) - ((float) $c['pos_m'])) < $min_gap_m) { $dup = true; break; }
			}
			if (!$dup) $picked[] = $c;
		}
	}

	/* A segment can hold two: if that overshoots the target, keep the best. */
	if (count($picked) > $count) {
		usort($picked, 'awtrip_pick_rank_cmp');
		$picked = array_slice($picked, 0, $count);
	}

	usort($picked, function ($a, $b) {
		$pa = isset($a['pos_m']) ? (float) $a['pos_m'] : 0.0;
		$pb = isset($b['pos_m']) ? (float) $b['pos_m'] : 0.0;
		if ($pa !== $pb) return $pa < $pb ? -1 : 1;
		return strcasecmp((string) $a['name'], (string) $b['name']);
	});
	return $picked;
}

/* Full corridor pick: filter to the corridor, score, spread. Pure.
   Places near the day's start or finish get a small nod, so an overnight town
   still gets a nice stop to look at. Anything within $start_skip_m of the day's
   start (and, on the last day, within $end_skip_m of the trip end) is dropped
   unless the whole leg is short, so a day does not begin with stops back in the
   town you just left or end just short of the destination. The skip is measured
   both along the route and as a straight line, so a curving route cannot slip a
   near-start place through. */
function awtrip_corridor_picks($places, $line, $interests, $pace, $corridor_m, $min_gap_m = 4000, $start_skip_m = 0, $end_skip_m = 0) {
	list($min_count, $max_count) = awtrip_pace_counts($pace);
	$total_m = awtrip_line_length_m($line);
	$end_zone_m = 20000;
	$start_pt = (is_array($line) && count($line) > 0) ? $line[0] : null;
	$end_pt   = (is_array($line) && count($line) > 0) ? $line[count($line) - 1] : null;
	$skip     = ($total_m > 0 && $start_skip_m > 0 && $total_m > 2 * $start_skip_m) ? $start_skip_m : 0;
	$end_skip = ($total_m > 0 && $end_skip_m > 0 && $total_m > 2 * $end_skip_m) ? $end_skip_m : 0;
	$cands = array();
	foreach ((array) $places as $pl) {
		if (!is_array($pl) || !isset($pl['latitude'], $pl['longitude'])) continue;
		$proj = awtrip_project_on_line($pl, $line);
		if (!is_finite($proj['dist_m']) || $proj['dist_m'] > $corridor_m) continue;
		if ($skip > 0) {
			if (is_finite($proj['pos_m']) && $proj['pos_m'] < $skip) continue;
			if ($start_pt && awtrip_straight_line_m($pl, $start_pt) < $skip) continue;
		}
		if ($end_skip > 0) {
			if (is_finite($proj['pos_m']) && $proj['pos_m'] > $total_m - $end_skip) continue;
			if ($end_pt && awtrip_straight_line_m($pl, $end_pt) < $end_skip) continue;
		}
		$pl['pos_m'] = $proj['pos_m'];
		$pl['dist_m'] = $proj['dist_m'];
		$pl['detour_s'] = awtrip_offset_detour_s($proj['dist_m']);
		$pl['score'] = awtrip_interest_score(isset($pl['type_slug']) ? $pl['type_slug'] : '', $interests);
		if ($total_m > 0 && ($pl['pos_m'] <= $end_zone_m || $pl['pos_m'] >= $total_m - $end_zone_m)) $pl['score'] += 1;
		$cands[] = $pl;
	}
	if (count($cands) === 0) return array();
	$target = min($max_count, max($min_count, count($cands)));
	return awtrip_segment_picks($cands, $total_m, $target, 2, $min_gap_m);
}

/* Corridor picks that never come back empty because of the start-skip: if the
   day has no stops once the near-start ones are dropped, relax the skip
   (40 km, then 20 km, then none) before giving up. The end skip relaxes in step.
   Pure. */
function awtrip_corridor_picks_graceful($places, $line, $interests, $pace, $corridor_m, $min_gap_m = 4000, $start_skip_m = AWTRIP_START_SKIP_M, $end_skip_m = 0) {
	/* Strictest skip first (40 km), then relax (20 km, then none): only widen
	   the net when the strict pass leaves the day with no stops at all. */
	$levels = array_unique(array((int) $start_skip_m, 20000, 0));
	rsort($levels);
	foreach ($levels as $skip) {
		$end = ($end_skip_m > 0) ? min((int) $end_skip_m, (int) $skip) : 0;
		$picks = awtrip_corridor_picks($places, $line, $interests, $pace, $corridor_m, $min_gap_m, $skip, $end);
		if (count($picks) > 0) return $picks;
	}
	return array();
}

/* Whether Overpass has to be asked at all for a day. Pure. */
function awtrip_needs_places_fallback($local_count, $need_meal, $need_fuel, $min_local = 2) {
	return ($local_count < $min_local) || $need_meal || $need_fuel;
}

/* ---------------------------------------------------------------------------
   Fill requested days: when the visitor asks for more days than the stops
   give, split the longest drive at a sensible overnight point on the route.
--------------------------------------------------------------------------- */
function awtrip_chain_drive_s($from, $group) {
	$s = 0.0; $prev = $from;
	foreach ($group as $stop) { $s += awtrip_estimate_leg($prev, $stop)['duration_s']; $prev = $stop; }
	return $s;
}

function awtrip_midpoint_waypoint($a, $b) {
	return array(
		'name'      => '',
		'kind'      => 'overnight',
		'latitude'  => round(((float) $a['latitude'] + (float) $b['latitude']) / 2, 6),
		'longitude' => round(((float) $a['longitude'] + (float) $b['longitude']) / 2, 6),
	);
}

/* An overnight waypoint a fraction of the way from $a to $b, so a leg longer
   than the daily limit can be cut into even pieces. Pure. */
function awtrip_waypoint_at_fraction($a, $b, $f) {
	$f = max(0.0, min(1.0, (float) $f));
	return array(
		'name'      => '',
		'kind'      => 'overnight',
		'latitude'  => round((float) $a['latitude']  + $f * ((float) $b['latitude']  - (float) $a['latitude']), 6),
		'longitude' => round((float) $a['longitude'] + $f * ((float) $b['longitude'] - (float) $a['longitude']), 6),
	);
}

function awtrip_fill_days($start, $groups, $days, $max_drive_hours) {
	$max_drive_s = $max_drive_hours * 3600;
	$groups = array_values($groups);
	$guard = 0;
	/* Split the longest drive to reach the requested day count, but never split
	   a day that is already inside the limit just to match the count (a short
	   drive must not be padded out). The caller raises $days when the daily limit
	   needs more room, so the limit can add days without this loop overrunning. */
	while (count($groups) < $days && $guard < 40) {
		$guard++;
		$starts = array();
		$prev = $start;
		foreach ($groups as $i => $g) {
			$starts[$i] = $prev;
			if (count($g) > 0) $prev = $g[count($g) - 1];
		}
		$worst = -1; $worst_s = 0.0;
		foreach ($groups as $i => $g) {
			$s = awtrip_chain_drive_s($starts[$i], $g);
			if ($s > $worst_s) { $worst_s = $s; $worst = $i; }
		}
		if ($worst < 0 || $worst_s <= $max_drive_s) break;
		$g = array_values($groups[$worst]);
		if (count($g) > 1) {
			$half = (int) floor(count($g) / 2);
			$left  = array_slice($g, 0, $half);
			$right = array_slice($g, $half);
		} else {
			$wp = awtrip_midpoint_waypoint($starts[$worst], $g[0]);
			$left  = array($wp);
			$right = array($g[0]);
		}
		$groups = array_merge(array_slice($groups, 0, $worst), array($left, $right), array_slice($groups, $worst + 1));
	}
	return $groups;
}

/* ---------------------------------------------------------------------------
   Overpass politeness helpers (pure): which replies mean "busy", and how long
   to wait before a retry.
--------------------------------------------------------------------------- */
function awtrip_overpass_busy_codes() { return array(429, 502, 503, 504); }
function awtrip_overpass_retry_delays() { return array(1, 3); }

function awtrip_overpass_is_busy($code) {
	return in_array((int) $code, awtrip_overpass_busy_codes(), true);
}

/* Wait before retry $attempt (0 = before the second try). Honours Retry-After,
   capped at 10 seconds. */
function awtrip_backoff_seconds($attempt, $retry_after = 0) {
	$d = awtrip_overpass_retry_delays();
	$wait = isset($d[$attempt]) ? $d[$attempt] : end($d);
	if ($retry_after > $wait) $wait = min((int) $retry_after, 10);
	return $wait;
}

/* ---------------------------------------------------------------------------
   Exports: .ics calendar and GPX (exports.ts)
--------------------------------------------------------------------------- */
function awtrip_build_ics($plan) {
	$esc = function ($s) {
		$s = str_replace('\\', '\\\\', (string) $s);
		$s = str_replace(';', '\\;', $s);
		$s = str_replace(',', '\\,', $s);
		return str_replace("\n", '\\n', $s);
	};
	$lines = array('BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Australia Web//TripPlanner//EN', 'CALSCALE:GREGORIAN');
	$today = time();
	$days = isset($plan['days']) ? $plan['days'] : array();
	foreach ($days as $i => $d) {
		$ymd = gmdate('Ymd', $today + ($i * 86400));
		$names = array();
		foreach ((isset($d['stops']) ? $d['stops'] : array()) as $s) $names[] = $s['name'];
		$stops_list = count($names) ? implode(' -> ', $names) : 'Free day';
		$desc = 'Stops: ' . $stops_list . '. Drive ' . awtrip_format_km(isset($d['total_distance_m']) ? $d['total_distance_m'] : 0) . ', about ' . awtrip_format_duration(isset($d['total_duration_s']) ? $d['total_duration_s'] : 0) . ' driving.';
		$lines[] = 'BEGIN:VEVENT';
		$lines[] = 'UID:trip-' . $i . '-' . $ymd . '@australiaweb.net';
		$lines[] = 'DTSTAMP:' . $ymd . 'T090000Z';
		$lines[] = 'DTSTART;VALUE=DATE:' . $ymd;
		$lines[] = 'SUMMARY:' . $esc(mb_substr('Day ' . ($i + 1) . ': ' . $stops_list, 0, 90));
		$lines[] = 'DESCRIPTION:' . $esc($desc);
		$lines[] = 'END:VEVENT';
	}
	$lines[] = 'END:VCALENDAR';
	return implode("\r\n", $lines);
}

/** Decode a Google-style encoded polyline (precision 5) into [lat, lng] pairs. */
function awtrip_decode_polyline($encoded) {
	$points = array();
	$index = 0;
	$lat = 0;
	$lng = 0;
	$len = strlen($encoded);
	while ($index < $len) {
		$result = 0; $shift = 0;
		do { $b = ord($encoded[$index++]) - 63; $result |= ($b & 0x1f) << $shift; $shift += 5; } while ($b >= 0x20 && $index < $len);
		$lat += ($result & 1) ? ~($result >> 1) : ($result >> 1);
		$result = 0; $shift = 0;
		do { $b = ord($encoded[$index++]) - 63; $result |= ($b & 0x1f) << $shift; $shift += 5; } while ($b >= 0x20 && $index < $len);
		$lng += ($result & 1) ? ~($result >> 1) : ($result >> 1);
		$points[] = array($lat / 1e5, $lng / 1e5);
	}
	return $points;
}

function awtrip_build_gpx($plan) {
	$esc = function ($s) { return str_replace(array('&', '<', '>'), array('&amp;', '&lt;', '&gt;'), (string) $s); };
	$out = array('<?xml version="1.0" encoding="UTF-8"?>', '<gpx version="1.1" creator="Australia Web Trip Planner" xmlns="http://www.topografix.com/GPX/1/1">');
	$days = isset($plan['days']) ? $plan['days'] : array();
	foreach ($days as $d) {
		foreach ((isset($d['stops']) ? $d['stops'] : array()) as $s) {
			$out[] = '  <wpt lat="' . $s['latitude'] . '" lon="' . $s['longitude'] . '"><name>' . $esc('Day ' . $d['day'] . ': ' . $s['name']) . '</name></wpt>';
		}
	}
	foreach ($days as $d) {
		foreach ((isset($d['legs']) ? $d['legs'] : array()) as $leg) {
			if (empty($leg['geometry'])) continue;
			$pts = awtrip_decode_polyline($leg['geometry']);
			if (count($pts) < 2) continue;
			$tp = array();
			foreach ($pts as $p) $tp[] = '        <trkpt lat="' . $p[0] . '" lon="' . $p[1] . '"/>';
			$out[] = '  <trk><name>' . $esc($leg['fromName'] . ' to ' . $leg['toName']) . "</name>\n   <trkseg>\n" . implode("\n", $tp) . "\n   </trkseg>\n  </trk>";
		}
	}
	$out[] = '</gpx>';
	return implode("\n", $out);
}

function awtrip_slugify($name) {
	$s = strtolower((string) $name);
	$s = preg_replace('/[^a-z0-9]+/', '-', $s);
	return trim($s, '-');
}

/* Random share code + edit token, like the old build (crypto random bytes). */
function awtrip_make_code() {
	$bytes = function_exists('random_bytes') ? random_bytes(4) : openssl_random_pseudo_bytes(4);
	return bin2hex($bytes);
}

function awtrip_make_token() {
	$bytes = function_exists('random_bytes') ? random_bytes(16) : openssl_random_pseudo_bytes(16);
	return bin2hex($bytes);
}
