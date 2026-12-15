<?php
/* AW Trip Planner - REST layer (namespace awtrip/v1).
   Mirrors the old build's /api routes. All reads are public; writes are
   rate-limited and honeypot-checked. Free-service calls are cached and
   throttled in awtrip-http.php so crowds and crawlers can't overload them.
   Delete the awtrip/ folder to undo. */
if (!defined('ABSPATH')) exit;

function awtrip_rate($key, $max, $window) {
	if (function_exists('catx_as_hit')) return catx_as_hit('awtrip_' . $key, $max, $window);
	$t = 'awtrip_rl_' . md5($key . ($_SERVER['REMOTE_ADDR'] ?? '0'));
	/* A cache blip must not break a request: read and write fall back softly. */
	$n = (int) awtrip_tget($t);
	if ($n >= $max) return false;
	awtrip_tset($t, $n + 1, $window);
	return true;
}

add_action('rest_api_init', function () {
	$ns = 'awtrip/v1';
	$pub = '__return_true';

	register_rest_route($ns, '/places/search', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$q = awtrip_clean_text((string) $r->get_param('q'), 120);
			if (strlen($q) < 3) return new WP_REST_Response(array('results' => array()), 200);
			if (awtrip_contains_profanity($q)) return new WP_REST_Response(array('results' => array()), 200);
			if (!awtrip_rate('search', 30, MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Too many searches. Please wait a moment.', array('status' => 429));
			$near = awtrip_clean_text((string) $r->get_param('near'), 80);
			$places = awtrip_geocode($q, $near);
			$res = new WP_REST_Response(array('results' => $places), 200);
			$res->header('Cache-Control', 'public, max-age=600');
			return $res;
		},
	));

	register_rest_route($ns, '/places/browse', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$country = awtrip_clean_text((string) $r->get_param('country'), 60);
			$state = awtrip_clean_text((string) $r->get_param('state'), 80);
			if ($country === '') return new WP_REST_Response(array('countries' => awtrip_countries()), 200);
			if ($state === '') {
				$c = awtrip_country($country);
				return new WP_REST_Response(array('states' => $c ? $c['states'] : array()), 200);
			}
			if (!awtrip_rate('browse', 60, MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Too many requests. Please wait a moment.', array('status' => 429));
			$towns = awtrip_list_towns($country, $state);
			return new WP_REST_Response(array('towns' => $towns, 'total' => count($towns), 'source' => $towns ? 'live' : 'none'), 200);
		},
	));

	register_rest_route($ns, '/places/reverse', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			if (!awtrip_rate('reverse', 20, MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Too many requests. Please wait a moment.', array('status' => 429));
			$lat = $r->get_param('lat'); $lng = $r->get_param('lng');
			if (!is_numeric($lat) || !is_numeric($lng)) return new WP_Error('bad', 'Missing coordinates.', array('status' => 400));
			$place = awtrip_reverse_geocode((float) $lat, (float) $lng);
			if (!$place) return new WP_Error('none', 'Could not find a town near you.', array('status' => 404));
			return new WP_REST_Response(array('place' => $place), 200);
		},
	));

	register_rest_route($ns, '/plan', array(
		'methods' => 'POST', 'permission_callback' => $pub,
		'callback' => 'awtrip_rest_plan',
	));

	register_rest_route($ns, '/plan/edit', array(
		'methods' => 'POST', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$plan = $r->get_param('plan');
			if (!is_array($plan) || empty($plan['days']) || !isset($plan['summary'])) return new WP_Error('bad', 'No plan supplied.', array('status' => 400));
			if (!awtrip_rate('edit', 40, MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Too many changes. Please wait a moment.', array('status' => 429));
			$action = (string) $r->get_param('action');
			if ($action === 'rebalance') {
				$next = awtrip_rebalance_days($plan);
				if (!$next) return new WP_REST_Response(array('plan' => $plan, 'changed' => false), 200);
				$plan = $next;
			}
			return new WP_REST_Response(array('plan' => awtrip_recalculate_plan($plan)), 200);
		},
	));

	register_rest_route($ns, '/trips', array(
		'methods' => 'POST', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$plan = $r->get_param('plan');
			if (!is_array($plan) || empty($plan['days'])) return new WP_Error('bad', 'No plan supplied.', array('status' => 400));
			$input = awtrip_rest_input($r);
			if (is_wp_error($input)) return $input;
			$saved = awtrip_save_trip($plan, $input);
			return new WP_REST_Response(array('share_code' => $saved['share_code'], 'edit_token' => $saved['edit_token'], 'title' => $saved['title']), 200);
		},
	));

	register_rest_route($ns, '/trips/(?P<code>[a-z0-9]+)', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$row = awtrip_get_trip($r['code']);
			if (!$row) return new WP_Error('none', 'We could not find that trip. Check the link and try again.', array('status' => 404));
			$res = new WP_REST_Response(array('trip' => awtrip_public_trip($row)), 200);
			$res->header('X-Robots-Tag', 'noindex, follow');
			return $res;
		},
	));

	register_rest_route($ns, '/trips/(?P<code>[a-z0-9]+)/update', array(
		'methods' => 'POST', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$plan = $r->get_param('plan');
			if (!is_array($plan) || empty($plan['days'])) return new WP_Error('bad', 'No plan supplied.', array('status' => 400));
			if (!awtrip_rate('save', 60, MINUTE_IN_SECONDS)) return new WP_Error('rate', 'Too many saves. Please wait a moment.', array('status' => 429));
			$ok = awtrip_update_trip($r['code'], (string) $r->get_param('edit_token'), $plan);
			if (!$ok) return new WP_Error('denied', 'That change link is not valid.', array('status' => 403));
			return new WP_REST_Response(array('ok' => true), 200);
		},
	));

	register_rest_route($ns, '/trips/(?P<code>[a-z0-9]+)/ics', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$row = awtrip_get_trip($r['code']);
			if (!$row) return new WP_Error('none', 'Trip not found.', array('status' => 404));
			return new WP_REST_Response(awtrip_build_ics($row['plan_json']), 200, array(
				'Content-Type' => 'text/calendar; charset=utf-8',
				'Content-Disposition' => 'attachment; filename="trip-' . $row['share_code'] . '.ics"',
			));
		},
	));

	register_rest_route($ns, '/trips/(?P<code>[a-z0-9]+)/gpx', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$row = awtrip_get_trip($r['code']);
			if (!$row) return new WP_Error('none', 'Trip not found.', array('status' => 404));
			return new WP_REST_Response(awtrip_build_gpx($row['plan_json']), 200, array(
				'Content-Type' => 'application/gpx+xml; charset=utf-8',
				'Content-Disposition' => 'attachment; filename="trip-' . $row['share_code'] . '.gpx"',
			));
		},
	));

	register_rest_route($ns, '/feedback', array(
		'methods' => 'POST', 'permission_callback' => $pub,
		'callback' => function ($r) {
			/* Honeypot: bots fill hidden fields. */
			if ((string) $r->get_param('awtrip_hp') !== '') return new WP_Error('spam', 'Sorry, that looked like spam.', array('status' => 403));
			/* Turnstile token is verified only when one was sent (no dead ends). */
			$token = (string) ($r->get_param('cf-turnstile-response') ?: $r->get_header('x_catx_ts'));
			if ($token !== '' && function_exists('catx_ts_verify') && !catx_ts_verify($token)) {
				return new WP_Error('ts', 'Please complete the security check and try again.', array('status' => 403));
			}
			if (!awtrip_rate('feedback', 5, HOUR_IN_SECONDS)) return new WP_Error('rate', 'Too many messages. Please try again later.', array('status' => 429));
			$msg = awtrip_clean_text((string) $r->get_param('message'), 2000);
			if ($msg === '') return new WP_Error('empty', 'Please write a message.', array('status' => 400));
			$email = awtrip_clean_text((string) $r->get_param('email'), 200);
			if ($email !== '' && !awtrip_valid_email($email)) return new WP_Error('email', 'That email address does not look right.', array('status' => 400));
			$type = ((string) $r->get_param('type') === 'idea') ? 'idea' : 'problem';
			$status = awtrip_contains_profanity($msg) ? 'flagged' : 'new';
			global $wpdb;
			$wpdb->insert($wpdb->prefix . 'awtrip_feedback', array(
				'type' => $type, 'message' => $msg, 'email' => $email ?: null,
				'page_url' => awtrip_clean_text((string) $r->get_param('page_url'), 500) ?: null,
				'status' => $status, 'created_at' => current_time('mysql'),
			), array('%s','%s','%s','%s','%s','%s'));
			return new WP_REST_Response(array('ok' => true), 200);
		},
	));

	register_rest_route($ns, '/towns', array(
		'methods' => 'GET', 'permission_callback' => $pub,
		'callback' => function ($r) {
			$page = max(1, (int) $r->get_param('page'));
			$per = min(60, max(6, (int) $r->get_param('perPage') ?: 24));
			global $wpdb;
			$t = $wpdb->prefix . 'awtrip_places_cache';
			$total = (int) $wpdb->get_var("SELECT COUNT(DISTINCT name) FROM {$t} WHERE kind IN ('town','suburb')");
			$rows = $wpdb->get_results($wpdb->prepare(
				"SELECT name, kind, latitude, longitude, state_region, country, osm_id FROM {$t}
				 WHERE kind IN ('town','suburb') GROUP BY name ORDER BY name ASC LIMIT %d OFFSET %d",
				$per, ($page - 1) * $per
			), ARRAY_A);
			$res = new WP_REST_Response(array(
				'towns' => array_map('awtrip_place_row', $rows),
				'total' => $total, 'page' => $page, 'perPage' => $per,
				'pages' => (int) ceil($total / $per),
			), 200);
			$res->header('Cache-Control', 'public, max-age=300');
			return $res;
		},
	));
});

/** Read + validate the planning input (mirrors /api/plan/route.ts). */
function awtrip_rest_input($r) {
	$start = $r->get_param('start');
	if (!awtrip_valid_place($start)) return new WP_Error('start', 'Please pick a start town from the list first.', array('status' => 400));

	$stops_in = $r->get_param('stops');
	if (!is_array($stops_in)) $stops_in = array();
	$stops = array();
	foreach (array_slice($stops_in, 0, 8) as $s) {
		if (awtrip_valid_place($s)) $stops[] = awtrip_norm_place($s);
	}
	if (empty($stops)) return new WP_Error('stops', 'Please add at least one stop.', array('status' => 400));

	$pace = (string) $r->get_param('pace');
	if (!in_array($pace, array('relaxed', 'normal', 'packed'), true)) $pace = 'normal';

	$interests = array();
	$raw = $r->get_param('interests');
	if (is_array($raw)) foreach (array_slice($raw, 0, 10) as $i) { $s = awtrip_clean_text((string) $i, 40); if ($s !== '') $interests[] = $s; }

	return array(
		'start' => awtrip_norm_place($start),
		'stops' => $stops,
		'days' => awtrip_clamp_int($r->get_param('days'), 1, 14, 1),
		'pace' => $pace,
		'interests' => $interests,
		'max_drive_hours' => awtrip_clamp_int($r->get_param('maxDriveHours'), 2, 5, awtrip_default_drive()),
		'auto_order' => $r->get_param('autoOrder') === null ? true : (bool) $r->get_param('autoOrder'),
	);
}

function awtrip_rest_plan($r) {
	$input = awtrip_rest_input($r);
	if (is_wp_error($input)) return $input;
	if (!awtrip_rate('plan', 10, HOUR_IN_SECONDS)) return new WP_Error('rate', 'Too many plans in a short time. Please try again in a little while.', array('status' => 429));

	/* Cap the whole request so a slow free service can never hold a shared-host
	   worker open long enough to be reset into a 503. The builder and this
	   fallback both stay inside the same budget. */
	@set_time_limit((int) ceil(AWTRIP_PLAN_BUDGET_S) + 8);

	/* The builder degrades on its own, but wrap it anyway: a hiccup in the
	   database or a free service must never turn a plan request into a 5xx. */
	try {
		$plan = awtrip_build_plan($input);
	} catch (\Throwable $e) {
		$plan = awtrip_plain_plan($input);
	}
	$saved = awtrip_save_trip($plan, $input);

	return new WP_REST_Response(array(
		'plan' => $plan,
		'share_code' => $saved['share_code'],
		'edit_token' => $saved['edit_token'],
		'title' => $saved['title'],
		'url' => home_url('/trip/' . $saved['share_code'] . '/'),
	), 200);
}
