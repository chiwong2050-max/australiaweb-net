<?php
/* AW Trip Planner - pages + output.
   Virtual routes (no database pages needed):
     /trip-planner/            the form            (noindex)
     /trip-planner/towns/      Towns list          (index)
     /trip-planner/about/      About the tool      (index)
     /trip-planner/faq/        FAQ + FAQPage schema(index)
     /trip/<code>/             shareable plan      (noindex)
   Plus sitemap, robots.txt and llms.txt additions. Delete the awtrip/ folder
   to undo (flushing rewrite rules once is the only side effect). */
if (!defined('ABSPATH')) exit;

/* ---------------------------------------------------------------------------
   Routes + query vars
--------------------------------------------------------------------------- */
add_filter('query_vars', function ($v) {
	$v[] = 'awtrip_view';
	$v[] = 'awtrip_code';
	$v[] = 'awtrip_pg';
	$v[] = 'awtrip_sm';
	return $v;
});

add_action('init', function () {
	add_rewrite_rule('^trip-planner/towns/page/([0-9]+)/?$', 'index.php?awtrip_view=towns&awtrip_pg=$matches[1]', 'top');
	add_rewrite_rule('^trip-planner/towns/?$', 'index.php?awtrip_view=towns', 'top');
	add_rewrite_rule('^trip-planner/about/?$', 'index.php?awtrip_view=about', 'top');
	add_rewrite_rule('^trip-planner/faq/?$', 'index.php?awtrip_view=faq', 'top');
	add_rewrite_rule('^trip-planner/?$', 'index.php?awtrip_view=planner', 'top');
	add_rewrite_rule('^trip/([a-z0-9]+)/?$', 'index.php?awtrip_view=plan&awtrip_code=$matches[1]', 'top');
	add_rewrite_rule('^aw-trip-planner\.xml$', 'index.php?awtrip_sm=1', 'top');
	if (get_option('awtrip_rw') !== '1') { flush_rewrite_rules(false); update_option('awtrip_rw', '1', false); }
}, 20);

function awtrip_view() {
	$v = (string) get_query_var('awtrip_view');
	return in_array($v, array('planner', 'plan', 'towns', 'about', 'faq'), true) ? $v : '';
}
function awtrip_assets_url($f) { return trailingslashit(WPMU_PLUGIN_URL) . 'awtrip/' . $f; }

/* Only the planner and plan pages need the script; nothing else loads it. */
add_action('template_redirect', function () {
	$v = awtrip_view();
	if ($v === '') return;
	wp_enqueue_style('awtrip', awtrip_assets_url('awtrip.css'), array(), '1.0');
	if ($v === 'planner' || $v === 'plan') {
		wp_enqueue_script('awtrip', awtrip_assets_url('awtrip.js'), array(), '1.0', true);
		wp_localize_script('awtrip', 'awtripSettings', array(
			'apiBase' => esc_url_raw(rest_url('awtrip/v1')),
			'view' => $v,
			'leafletJs' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
			'leafletCss' => 'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
			'tileUrl' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
			'i18n' => array(
				'searching' => awui('Searching…'),
				'noPlaces' => awui('No places match'),
				'noPlacesHint' => awui('Check the spelling or try a nearby bigger town.'),
				'browseHint' => awui('Browse by country and state'),
				'loadingTowns' => awui('Loading towns…'),
				'needStart' => awui('Please pick a start town from the list first.'),
				'needStop' => awui('Please add at least one stop.'),
				'building' => awui('Building your plan… (this can take up to a minute)'),
				'footThanks' => awui('Thanks, we got it'),
				'footError' => awui('Sorry, sending failed. Your text is safe — please try again.'),
				'copied' => awui('Link copied'),
				'tryAgain' => awui('Try again'),
				'twoFingers' => awui('Use two fingers to move the map'),
			),
		));
		$GLOBALS['awtrip_needs_assets'] = true;
	}
}, 1);

/* ---------------------------------------------------------------------------
   Titles, meta, robots.
--------------------------------------------------------------------------- */
function awtrip_page_meta() {
	$v = awtrip_view();
	$meta = array(
		'planner' => array('title' => 'Free road trip planner — plan a trip in minutes', 'desc' => 'Pick a start town, add stops, and get a free day-by-day road trip plan with a map, driving times and places to see. No sign-in needed.', 'noindex' => true),
		'towns'   => array('title' => 'Towns with trip plans', 'desc' => 'Browse towns that have been looked up with the free trip planner. Each town page lists nearby towns and places to see.', 'noindex' => false),
		'about'   => array('title' => 'About the planner', 'desc' => 'How the free trip planner works: free OpenStreetMap data, OSRM routing, Nominatim search and Overpass places — no sign-in, no paid APIs.', 'noindex' => false),
		'faq'     => array('title' => 'Trip planner — frequently asked questions', 'desc' => 'How the trip planner works, how sharing and exports work, privacy, and how to report a problem.', 'noindex' => false),
		'plan'    => array('title' => 'Your trip plan', 'desc' => 'A shared day-by-day trip plan.', 'noindex' => true),
	);
	return isset($meta[$v]) ? $meta[$v] : null;
}

add_filter('pre_get_document_title', function ($t) {
	$m = awtrip_page_meta();
	if (!$m) return $t;
	$site = get_bloginfo('name');
	return $m['title'] . ' – ' . $site;
}, 20);
add_filter('rank_math/frontend/title', function ($t) { $m = awtrip_page_meta(); return $m ? $m['title'] : $t; }, 20);
add_filter('rank_math/frontend/description', function ($d) { $m = awtrip_page_meta(); return $m ? $m['desc'] : $d; }, 20);
add_filter('rank_math/frontend/canonical', function ($u) {
	$v = awtrip_view();
	if ($v === '' || $v === 'plan') return $u;
	return home_url('/trip-planner/' . ($v === 'planner' ? '' : $v . '/'));
}, 20);

/* noindex for the form and every /trip/ plan page. */
function awtrip_is_noindex() { $m = awtrip_page_meta(); return $m && !empty($m['noindex']); }
add_filter('rank_math/frontend/robots', function ($r) { if (awtrip_is_noindex()) { $r['index'] = 'noindex'; $r['follow'] = 'follow'; } return $r; }, 99);
add_filter('wp_robots', function ($r) { if (awtrip_is_noindex()) { $r['noindex'] = true; $r['follow'] = true; } return $r; }, 99);
add_action('send_headers', function () {
	if (awtrip_view() === 'plan') header('X-Robots-Tag: noindex, follow', true);
});

/* Keep crawlers out of the plan pages in robots.txt too. */
add_filter('robots_txt', function ($o) { return $o . "\nDisallow: /trip/\nSitemap: " . home_url('/aw-trip-planner.xml') . "\n"; }, 98);

/* ---------------------------------------------------------------------------
   Sitemap of the indexable tool pages.
--------------------------------------------------------------------------- */
add_filter('rank_math/sitemap/index', function ($x) {
	return $x . '<sitemap><loc>' . esc_url(home_url('/aw-trip-planner.xml')) . '</loc><lastmod>' . gmdate('c') . '</lastmod></sitemap>';
});
add_action('template_redirect', function () {
	if (!get_query_var('awtrip_sm')) return;
	header('Content-Type: application/xml; charset=UTF-8');
	header('X-Robots-Tag: noindex, follow', true);
	$urls = array('/trip-planner/towns/', '/trip-planner/about/', '/trip-planner/faq/');
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
	foreach ($urls as $u) {
		global $wpdb;
		echo '<url><loc>' . esc_url(home_url($u)) . '</loc><lastmod>' . gmdate('c', time() - DAY_IN_SECONDS) . '</lastmod></url>';
	}
	echo '</urlset>';
	exit;
}, 1);

/* ---------------------------------------------------------------------------
   llms.txt (plain description for AI crawlers).
--------------------------------------------------------------------------- */
add_action('template_redirect', function () {
	$p = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	if (rtrim($p, '/') !== '/llms.txt' && $p !== '/llms.txt') return;
	$site = home_url('/');
	$body = "# Australia Web\n\n"
		. "> Australia Web is a free guide to places and road trips in Australia, with a free day-by-day trip planner. The planner is plain code (nearest-neighbour + 2-opt ordering), not AI. It uses only free, open data: OpenStreetMap, OSRM, Nominatim and the Overpass API. No sign-in, no paid APIs.\n\n"
		. "## Main sections\n\n"
		. "- [Trip planner](" . $site . "trip-planner/): build a day-by-day road trip plan with a map.\n"
		. "- [Towns](" . $site . "trip-planner/towns/): towns that have been looked up, linked to the site's place pages.\n"
		. "- [About the planner](" . $site . "trip-planner/about/): what it does and where the data comes from.\n"
		. "- [Planner FAQ](" . $site . "trip-planner/faq/): how it works, privacy, and how to report a problem.\n"
		. "- [Places](" . $site . "places/): the site's place pages.\n\n"
		. "## Notes for machines\n\n"
		. "- Place data comes from OpenStreetMap (ODbL) and is cached; it may be incomplete or out of date.\n"
		. "- Trip plan pages under /trip/ are user-generated and are not indexed.\n"
		. "- Do not invent facts about towns from this site; town pages show only data that was actually cached.\n";
	header('Content-Type: text/plain; charset=utf-8');
	header('Cache-Control: public, max-age=86400, stale-while-revalidate=604800');
	echo $body;
	exit;
}, 1);

/* ---------------------------------------------------------------------------
   Render the virtual pages with the theme's header/footer.
--------------------------------------------------------------------------- */
add_action('template_redirect', function () {
	$v = awtrip_view();
	if ($v === '') return;
	nocache_headers();
	get_header();
	echo '<main id="awtrip" class="awtrip awtrip-' . esc_attr($v) . '">';
	if ($v === 'planner') awtrip_v_planner();
	elseif ($v === 'plan') awtrip_v_plan();
	elseif ($v === 'towns') awtrip_v_towns();
	elseif ($v === 'about') awtrip_v_about();
	elseif ($v === 'faq') awtrip_v_faq();
	echo '</main>';
	get_footer();
	exit;
}, 1);

/* ---------------------------------------------------------------------------
   Shared bits
--------------------------------------------------------------------------- */
function awtrip_interest_list() {
	return array('Nature', 'Food and drink', 'History and culture', 'Family fun', 'Beaches', 'Scenic drives', 'Markets', 'Wildlife');
}
function awtrip_pace_list() {
	return array('relaxed' => awui('Relaxed'), 'normal' => awui('Normal'), 'packed' => awui('Packed'));
}
function awtrip_nav() {
	$links = array(
		home_url('/trip-planner/') => 'Plan a trip',
		home_url('/trip-planner/towns/') => 'Towns',
		home_url('/trip-planner/about/') => 'About',
		home_url('/trip-planner/faq/') => 'FAQ',
	);
	$out = '<nav class="awtrip-tabs" aria-label="Trip planner">';
	foreach ($links as $u => $t) $out .= '<a href="' . esc_url($u) . '">' . esc_html(awui($t)) . '</a>';
	return $out . '</nav>';
}

function awtrip_feedback_form($page_url = '') {
	?>
	<form class="awtrip-feedback" method="post" data-awts-fetch novalidate>
		<h3><?php awui_e('Report a problem / Suggest an idea'); ?></h3>
		<p class="awtrip-fb-types">
			<label><input type="radio" name="awtrip_type" value="problem" checked> <?php awui_e('Problem'); ?></label>
			<label><input type="radio" name="awtrip_type" value="idea"> <?php awui_e('Idea'); ?></label>
		</p>
		<p class="awtrip-hp" aria-hidden="true"><label>Leave empty<input type="text" name="awtrip_hp" tabindex="-1" autocomplete="off"></label></p>
		<label class="awtrip-fb-l"><?php awui_e('Your message'); ?>
			<textarea name="awtrip_message" rows="3" maxlength="2000" placeholder="<?php echo esc_attr(awui('Tell us what went wrong or what you would like to see…')); ?>"></textarea>
		</label>
		<label class="awtrip-fb-l"><?php awui_e('Your email (optional)'); ?>
			<input type="email" name="awtrip_email" autocomplete="email" placeholder="<?php echo esc_attr(awui('Only used to reply to you, if you want an answer.')); ?>">
		</label>
		<input type="hidden" name="awtrip_page_url" value="<?php echo esc_attr($page_url); ?>">
		<button type="submit" class="awtrip-btn-light"><?php awui_e('Send'); ?></button>
		<p class="awtrip-fb-msg" role="status" aria-live="polite"></p>
	</form>
	<?php
}

/* ---------------------------------------------------------------------------
   View: planner form
--------------------------------------------------------------------------- */
function awtrip_v_planner() {
	$countries = awtrip_countries();
	$days = 1; $drive = awtrip_default_drive();
	?>
	<header class="awtrip-head">
		<h1><?php awui_e('Plan your trip in minutes'); ?></h1>
		<p><?php awui_e('Pick a start town, add stops, and get a clear day-by-day plan with a map. Free, no sign-in.'); ?></p>
	</header>
	<?php echo awtrip_nav(); ?>

	<form id="awtrip-form" class="awtrip-form" autocomplete="off">
		<div class="awtrip-field">
			<label class="awtrip-lbl" for="awtrip-start"><?php awui_e('Start from'); ?></label>
			<p class="awtrip-hint"><?php awui_e('Type a town or postcode, then pick from the list. Example: Carlton 3053.'); ?></p>
			<div class="awtrip-picker" data-role="start" data-nearme="1">
				<div class="awtrip-pick-row">
					<input type="text" id="awtrip-start" class="awtrip-pick-input" placeholder="<?php echo esc_attr(awui('e.g. Carlton 3053')); ?>">
					<button type="button" class="awtrip-btn-icon awtrip-pick-search" aria-label="<?php echo esc_attr(awui('Search')); ?>"><?php awui_e('Search'); ?></button>
				</div>
				<button type="button" class="awtrip-link awtrip-nearme"><?php awui_e('Near me'); ?></button>
				<p class="awtrip-pick-status" role="status"></p>
				<div class="awtrip-pick-list" hidden></div>
			</div>
		</div>

		<div class="awtrip-field">
			<label class="awtrip-lbl"><?php awui_e('Stops'); ?></label>
			<p class="awtrip-hint"><?php awui_e('Type a town or place, then pick from the list. Example: Bondi Beach.'); ?></p>
			<ul class="awtrip-stops"></ul>
			<div class="awtrip-picker" data-role="stop" data-nearme="0">
				<div class="awtrip-pick-row">
					<input type="text" class="awtrip-pick-input" placeholder="<?php echo esc_attr(awui('e.g. Ballarat')); ?>">
					<button type="button" class="awtrip-btn-icon awtrip-pick-search" aria-label="<?php echo esc_attr(awui('Search')); ?>"><?php awui_e('Search'); ?></button>
					<button type="button" class="awtrip-btn-icon awtrip-pick-add" aria-label="<?php echo esc_attr(awui('Add a stop')); ?>"><?php awui_e('Add a stop'); ?></button>
				</div>
				<p class="awtrip-pick-status" role="status"></p>
				<div class="awtrip-pick-list" hidden></div>
			</div>
			<p class="awtrip-hint awtrip-stops-max" hidden><?php awui_e('Maximum of 8 stops reached. Remove one to add another.'); ?></p>
		</div>

		<div class="awtrip-grid">
			<div class="awtrip-field">
				<label class="awtrip-lbl" for="awtrip-days"><?php awui_e('Number of days'); ?></label>
				<select id="awtrip-days" class="awtrip-days">
					<?php for ($i = 1; $i <= 14; $i++) : ?>
						<option value="<?php echo $i; ?>"<?php selected($i, $days); ?>><?php echo $i; ?></option>
					<?php endfor; ?>
				</select>
			</div>
			<div class="awtrip-field">
				<label class="awtrip-lbl" for="awtrip-drive"><?php awui_e('Max driving per day'); ?></label>
				<select id="awtrip-drive" class="awtrip-drive">
					<?php for ($h = 2; $h <= 5; $h++) : ?>
						<option value="<?php echo $h; ?>"<?php selected($h, $drive); ?>><?php echo $h; ?> <?php awui_e('hours'); ?></option>
					<?php endfor; ?>
				</select>
			</div>
		</div>

		<fieldset class="awtrip-field awtrip-pace">
			<legend class="awtrip-lbl"><?php awui_e('Pace'); ?></legend>
			<?php foreach (awtrip_pace_list() as $val => $label) : ?>
				<label><input type="radio" name="awtrip_pace" value="<?php echo esc_attr($val); ?>"<?php checked($val, 'normal'); ?>> <?php echo esc_html($label); ?></label>
			<?php endforeach; ?>
		</fieldset>

		<fieldset class="awtrip-field awtrip-interests">
			<legend class="awtrip-lbl"><?php awui_e('Interests'); ?></legend>
			<?php foreach (awtrip_interest_list() as $it) : ?>
				<label><input type="checkbox" name="awtrip_interest" value="<?php echo esc_attr($it); ?>"> <?php echo esc_html(awui($it)); ?></label>
			<?php endforeach; ?>
		</fieldset>

		<label class="awtrip-check"><input type="checkbox" class="awtrip-auto" checked> <?php awui_e('Let the planner suggest the best order'); ?></label>

		<div class="awtrip-submit">
			<button type="submit" id="awtrip-go" class="awtrip-btn"><?php awui_e('Make my plan'); ?></button>
			<p class="awtrip-form-status" role="status" aria-live="polite"></p>
		</div>
	</form>

	<section class="awtrip-faq-mini">
		<h2><?php awui_e('About the planner'); ?></h2>
		<p><?php awui_e('This free planner uses only open data: OpenStreetMap map tiles, OSRM driving times, Nominatim for finding towns, and Overpass for places of interest. Plans are plain code, not AI. No sign-in, no paid APIs.'); ?></p>
		<p><a class="awtrip-link" href="<?php echo esc_url(home_url('/trip-planner/about/')); ?>"><?php awui_e('Read more about the planner'); ?></a></p>
	</section>

	<?php awtrip_feedback_form(home_url('/trip-planner/')); ?>
	<?php
}

/* ---------------------------------------------------------------------------
   View: shareable plan
--------------------------------------------------------------------------- */
function awtrip_v_plan() {
	$code = (string) get_query_var('awtrip_code');
	$row = awtrip_get_trip($code);
	if (!$row) {
		?>
		<header class="awtrip-head"><h1><?php awui_e('We could not find that trip.'); ?></h1>
		<p><?php awui_e('Check the link and try again.'); ?></p></header>
		<p><a class="awtrip-btn" href="<?php echo esc_url(home_url('/trip-planner/')); ?>"><?php awui_e('Plan a trip'); ?></a></p>
		<?php
		return;
	}
	$plan = $row['plan_json'];
	$s = $plan['summary'];
	?>
	<header class="awtrip-plan-head">
		<h1><?php echo esc_html($row['title']); ?></h1>
		<p class="awtrip-summary">
			<span><?php echo esc_html(awtrip_format_km($s['total_distance_m'])); ?> total</span>
			<span><?php echo esc_html(awtrip_format_duration($s['total_duration_s'])); ?> driving</span>
			<span><?php echo (int) $s['days']; ?> <?php echo $s['days'] > 1 ? esc_html(awui('days')) : esc_html(awui('day')); ?></span>
		</p>
		<div class="awtrip-actions">
			<button type="button" class="awtrip-btn-light awtrip-share"><?php awui_e('Share'); ?></button>
			<button type="button" class="awtrip-btn-light awtrip-print"><?php awui_e('Print / PDF'); ?></button>
			<a class="awtrip-btn-light" href="<?php echo esc_url(rest_url('awtrip/v1/trips/' . $row['share_code'] . '/ics')); ?>">.ics</a>
			<a class="awtrip-btn-light" href="<?php echo esc_url(rest_url('awtrip/v1/trips/' . $row['share_code'] . '/gpx')); ?>">GPX</a>
			<button type="button" class="awtrip-btn-light awtrip-edit-toggle" data-code="<?php echo esc_attr($row['share_code']); ?>"><?php awui_e('Edit plan'); ?></button>
		</div>
		<?php if (!empty($plan['warnings'])) : ?>
			<ul class="awtrip-warnings">
				<?php foreach ($plan['warnings'] as $w) echo '<li>' . esc_html($w) . '</li>'; ?>
			</ul>
		<?php endif; ?>
		<p class="awtrip-save-status" role="status"></p>
	</header>

	<div class="awtrip-daybar" role="tablist">
		<?php foreach ($plan['days'] as $i => $d) : ?>
			<button type="button" class="awtrip-daytab<?php echo $i === 0 ? ' on' : ''; ?>" data-day="<?php echo (int) $d['day']; ?>">
				<?php echo esc_html(awui('Day')); ?> <?php echo (int) $d['day']; ?><?php echo $d['total_duration_s'] > $s['max_drive_hours'] * 3600 ? ' ⚠' : ''; ?>
			</button>
		<?php endforeach; ?>
	</div>

	<div id="awtrip-map" class="awtrip-map" role="img" aria-label="<?php echo esc_attr(awui('Route map')); ?>"></div>
	<p class="awtrip-map-note"><?php awui_e('Use two fingers to move the map'); ?></p>

	<div class="awtrip-days">
		<?php foreach ($plan['days'] as $i => $d) : ?>
			<section class="awtrip-day" data-day="<?php echo (int) $d['day']; ?>"<?php echo $i === 0 ? '' : ' hidden'; ?>>
				<h2><?php echo esc_html(awui('Day')); ?> <?php echo (int) $d['day']; ?></h2>
				<p class="awtrip-day-meta"><?php echo esc_html(awtrip_format_km($d['total_distance_m'])); ?> · <?php echo esc_html(awtrip_format_duration($d['total_duration_s'])); ?> <?php awui_e('driving'); ?> · <?php awui_e('pace'); ?>: <?php echo esc_html(awui(ucfirst($d['pace']))); ?></p>

				<ol class="awtrip-legs">
					<?php foreach ($d['legs'] as $leg) : ?>
						<li>
							<span class="awtrip-dot" aria-hidden="true"></span>
							<span class="awtrip-leg-to"><?php if (!empty($leg['toUrl'])) : ?><a href="<?php echo esc_url($leg['toUrl']); ?>"><?php echo esc_html($leg['toName']); ?></a><?php else : ?><?php echo esc_html($leg['toName']); ?><?php endif; ?></span>
							<?php if ($leg['source'] === 'estimate') : ?><span class="awtrip-est"><?php awui_e('estimate'); ?></span><?php endif; ?>
							<span class="awtrip-leg-from"><?php echo esc_html(sprintf(awui('from %s'), $leg['fromName'])); ?> — <?php echo esc_html(awtrip_format_km($leg['distance_m'])); ?>, <?php echo esc_html(awtrip_format_duration($leg['duration_s'])); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>

				<?php if (!empty($d['attractions'])) : ?>
					<h3><?php awui_e('Suggested stops along the way'); ?></h3>
					<ul class="awtrip-attractions">
						<?php foreach ($d['attractions'] as $a) : ?>
							<li>
								<?php if (!empty($a['url'])) : ?>
									<a class="awtrip-att-name" href="<?php echo esc_url($a['url']); ?>"><?php echo esc_html($a['name']); ?></a>
								<?php else : ?>
									<span class="awtrip-att-name"><?php echo esc_html($a['name']); ?></span>
								<?php endif; ?>
								<?php if (!empty($a['category'])) : ?><span class="awtrip-att-cat"><?php echo esc_html($a['category']); ?></span><?php endif; ?>
								<span class="awtrip-att-why"><?php echo esc_html($a['reason']); ?><?php if (isset($a['detour_s'])) echo ' · ' . esc_html(sprintf(awui('about %d min detour'), (int) round($a['detour_s'] / 60))); ?></span>
								<?php if (!empty($a['osm_id'])) : ?><a class="awtrip-link" href="https://www.openstreetmap.org/<?php echo esc_attr($a['osm_id']); ?>" target="_blank" rel="noreferrer noopener"><?php awui_e('Map'); ?></a><?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if (!empty($d['meals']) || !empty($d['fuel'])) : ?>
					<h3><?php awui_e('Meal and fuel suggestions'); ?></h3>
					<ul class="awtrip-meals">
						<?php foreach ($d['meals'] as $m) echo '<li>☕ ' . esc_html($m['name']) . ' — ' . esc_html($m['reason']) . '</li>'; ?>
						<?php foreach ($d['fuel'] as $f) echo '<li>⛽ ' . esc_html($f['name']) . ' — ' . esc_html($f['reason']) . '</li>'; ?>
					</ul>
				<?php endif; ?>

				<div class="awtrip-edit" hidden data-day="<?php echo (int) $d['day']; ?>">
					<h3><?php awui_e('Edit this day'); ?></h3>
					<ul class="awtrip-edit-stops">
						<?php foreach ($d['stops'] as $st) : ?>
							<li data-name="<?php echo esc_attr($st['name']); ?>">
								<span><?php echo esc_html($st['name']); ?></span>
								<button type="button" class="awtrip-move" data-dir="-1">↑ <?php awui_e('Move up'); ?></button>
								<button type="button" class="awtrip-move" data-dir="1">↓ <?php awui_e('Move down'); ?></button>
								<button type="button" class="awtrip-remove"><?php awui_e('Remove'); ?></button>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</section>
		<?php endforeach; ?>
	</div>

	<div class="awtrip-editbar" hidden>
		<button type="button" class="awtrip-undo awtrip-btn-light" disabled><?php awui_e('Undo'); ?></button>
		<button type="button" class="awtrip-redo awtrip-btn-light" disabled><?php awui_e('Redo'); ?></button>
		<button type="button" class="awtrip-fix awtrip-btn-light"><?php awui_e('Fix it'); ?></button>
	</div>

	<script type="application/json" id="awtrip-plan-data"><?php echo wp_json_encode(array('code' => $row['share_code'], 'plan' => $plan, 'maxDrive' => (int) $s['max_drive_hours']), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>

	<?php awtrip_feedback_form(home_url('/trip/' . $row['share_code'] . '/')); ?>
	<?php
}

/* ---------------------------------------------------------------------------
   View: towns list (links to the site's own place pages)
--------------------------------------------------------------------------- */
function awtrip_v_towns() {
	global $wpdb;
	$t = $wpdb->prefix . 'awtrip_places_cache';
	$per = 24;
	$page = max(1, (int) get_query_var('awtrip_pg'));
	$total = (int) $wpdb->get_var("SELECT COUNT(DISTINCT name) FROM {$t} WHERE kind IN ('town','suburb')");
	$rows = $wpdb->get_results($wpdb->prepare(
		"SELECT name, kind, latitude, longitude, state_region, country, osm_id FROM {$t}
		 WHERE kind IN ('town','suburb') GROUP BY name ORDER BY name ASC LIMIT %d OFFSET %d",
		$per, ($page - 1) * $per
	), ARRAY_A);
	$pages = (int) ceil($total / $per);
	?>
	<header class="awtrip-head">
		<h1><?php awui_e('Towns'); ?></h1>
		<p><?php awui_e('Towns that have been looked up with the planner. Each one links to the site place pages where they exist.'); ?></p>
	</header>
	<?php echo awtrip_nav(); ?>

	<?php if (!$rows) : ?>
		<p class="awtrip-empty"><?php awui_e('No towns yet. Plan a trip first and the towns you pick will appear here.'); ?></p>
		<p><a class="awtrip-btn" href="<?php echo esc_url(home_url('/trip-planner/')); ?>"><?php awui_e('Open the planner'); ?></a></p>
	<?php else : ?>
		<p class="awtrip-count"><?php echo esc_html(sprintf(awui('%s towns'), number_format_i18n($total))); ?> · <?php echo esc_html(sprintf(awui('Page %1$d of %2$d'), $page, max(1, $pages))); ?></p>
		<ul class="awtrip-townlist">
			<?php foreach ($rows as $r) :
				$link = awtrip_place_link($r['name']);
				?>
				<li>
					<?php if ($link) : ?>
						<a href="<?php echo esc_url($link); ?>"><?php echo esc_html($r['name']); ?></a>
					<?php else : ?>
						<span class="awtrip-town-plain"><?php echo esc_html($r['name']); ?></span>
					<?php endif; ?>
					<?php if (!empty($r['state_region'])) echo '<span class="awtrip-town-region">' . esc_html($r['state_region']) . '</span>'; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php if ($pages > 1) : ?>
			<nav class="awtrip-pager" aria-label="<?php echo esc_attr(awui('Pages')); ?>">
				<?php for ($p = 1; $p <= $pages; $p++) :
					$u = home_url('/trip-planner/towns/' . ($p > 1 ? 'page/' . $p . '/' : ''));
					?>
					<a href="<?php echo esc_url($u); ?>"<?php echo $p === $page ? ' class="on" aria-current="page"' : ''; ?>><?php echo (int) $p; ?></a>
				<?php endfor; ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>
	<?php
}

/* ---------------------------------------------------------------------------
   View: about
--------------------------------------------------------------------------- */
function awtrip_v_about() {
	?>
	<header class="awtrip-head">
		<h1><?php awui_e('About the planner'); ?></h1>
	</header>
	<?php echo awtrip_nav(); ?>
	<div class="awtrip-prose">
		<p><?php awui_e('The trip planner is a free tool for Australia Web. It helps you plan a road trip, a weekend away or a day trip in Australia — and it works for any country, because the map data comes from OpenStreetMap.'); ?></p>
		<p><?php awui_e('The planner uses only free and open data sources: OpenStreetMap map tiles, the OSRM public routing service for driving times, Nominatim for finding towns, and the Overpass API for places of interest. Results are cached to be gentle on these free services. There are no paid APIs, no API keys, and no sign-in.'); ?></p>
		<p><?php awui_e('Plans are plain code, not AI. Stops are ordered with a simple nearest-neighbour route and a 2-opt improvement pass, then split across your days so the driving stays within your limit.'); ?></p>
		<p><a class="awtrip-link" href="<?php echo esc_url(home_url('/trip-planner/')); ?>"><?php awui_e('Try the planner'); ?></a> <?php awui_e('or read the'); ?> <a class="awtrip-link" href="<?php echo esc_url(home_url('/trip-planner/faq/')); ?>"><?php awui_e('frequently asked questions'); ?></a>.</p>
	</div>
	<?php
}

/* ---------------------------------------------------------------------------
   View: FAQ + FAQPage schema
--------------------------------------------------------------------------- */
function awtrip_faq_groups() {
	return array(
		array('heading' => awui('What it does'), 'items' => array(
			array(awui('What is the trip planner?'), awui('A free web tool that plans road trips. You pick a start town, add stops, choose how many days, your pace and your interests, and it builds a day-by-day plan with a map, driving times and suggested places to see.')),
			array(awui('Is it really free?'), awui('Yes. It uses free, open data sources and shows no paid upgrades, ads or sign-up walls.')),
			array(awui('Do I need an account?'), awui('No. Trips are anonymous. When you make a plan, your device keeps an edit token so you can change the plan later using the same link.')),
			array(awui('Can I use it outside Australia?'), awui('Yes. The map data is worldwide OpenStreetMap data, so the planner works for any country.')),
		)),
		array('heading' => awui('How it works'), 'items' => array(
			array(awui('Where does the map and place data come from?'), awui('OpenStreetMap contributors (ODbL). Driving times come from the free OSRM public service, town searches use Nominatim, and places of interest come from the Overpass API. Results are cached so these free services are asked only when needed.')),
			array(awui('How are the stops ordered?'), awui('With plain code, not AI: a nearest-neighbour pass followed by a 2-opt improvement, then the stops are split across your days so the driving stays within your limit.')),
			array(awui('Why did my plan take a while to build?'), awui('The planner asks the free routing and place services for real data, politely and one request at a time. If a service is slow, we show what we have with a Try again option.')),
			array(awui('Why does a leg say "estimate"?'), awui('When the routing service is unavailable, we estimate the drive from straight-line distance (times 1.3, at 70 km/h) and label it "estimate" so you know it is not a measured route.')),
		)),
		array('heading' => awui('Sharing and exports'), 'items' => array(
			array(awui('How do I share a plan?'), awui('Every plan has a share link you can send to anyone. Anyone with the link can view the plan; only your device can edit it.')),
			array(awui('Can I export my plan?'), awui('Yes. Print or save as PDF from the Print button, download a .ics calendar file with one all-day event per day, or download a GPX file for GPS apps.')),
		)),
		array('heading' => awui('Privacy and problems'), 'items' => array(
			array(awui('What do you store about me?'), awui('The trip itself (towns, days, pace, interests and the generated plan) with a random share code, plus any feedback or problem reports you send. No account, no trackers, no data sale.')),
			array(awui('How do I report a wrong place or a bad route?'), awui('Use the Report a problem form at the bottom of the planner pages. Tell us the town and what looks wrong and we will look into it.')),
		)),
	);
}

function awtrip_v_faq() {
	$groups = awtrip_faq_groups();
	$ld = array('@context' => 'https://schema.org', '@type' => 'FAQPage', 'url' => home_url('/trip-planner/faq/'), 'mainEntity' => array());
	foreach ($groups as $g) foreach ($g['items'] as $it) $ld['mainEntity'][] = array('@type' => 'Question', 'name' => $it[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $it[1]));
	echo '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
	?>
	<header class="awtrip-head">
		<h1><?php awui_e('Trip planner — frequently asked questions'); ?></h1>
		<p><?php awui_e('Short, honest answers about what the planner does and how it works.'); ?></p>
	</header>
	<?php echo awtrip_nav(); ?>
	<div class="awtrip-prose">
		<?php foreach ($groups as $g) : ?>
			<h2><?php echo esc_html($g['heading']); ?></h2>
			<?php foreach ($g['items'] as $it) : ?>
				<details class="awtrip-q"><summary><?php echo esc_html($it[0]); ?></summary><p><?php echo esc_html($it[1]); ?></p></details>
			<?php endforeach; ?>
		<?php endforeach; ?>
	</div>
	<?php
}

/* ---------------------------------------------------------------------------
   Shortcode so the planner can also be placed on any page if wanted.
--------------------------------------------------------------------------- */
add_shortcode('awtrip_planner', function () {
	wp_enqueue_style('awtrip', awtrip_assets_url('awtrip.css'), array(), '1.0');
	wp_enqueue_script('awtrip', awtrip_assets_url('awtrip.js'), array(), '1.0', true);
	ob_start();
	echo '<div class="awtrip awtrip-shortcode">';
	awtrip_v_planner();
	echo '</div>';
	return ob_get_clean();
});
