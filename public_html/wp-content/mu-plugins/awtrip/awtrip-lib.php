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

/** Split ordered stops into days so each day's estimated driving stays under the limit. */
function awtrip_split_into_days($start, $ordered_stops, $days, $max_drive_hours) {
	$max_drive_s = $max_drive_hours * 3600;
	$groups = array();
	$current = array();
	$current_s = 0.0;
	$prev = $start;
	foreach ($ordered_stops as $stop) {
		$leg_s = (awtrip_haversine_m($prev, $stop) * AWTRIP_FALLBACK_FACTOR) / ((AWTRIP_FALLBACK_SPEED_KMH * 1000) / 3600);
		$would_exceed = ($current_s + $leg_s) > $max_drive_s;
		$can_open_new_day = count($groups) < $days - 1;
		if (count($current) > 0 && $would_exceed && $can_open_new_day) {
			$groups[] = $current;
			$current = array();
			$current_s = 0.0;
		}
		$current[] = $stop;
		$current_s += $leg_s;
		$prev = $stop;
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
