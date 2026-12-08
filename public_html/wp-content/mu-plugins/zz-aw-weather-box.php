<?php
/* Australia Web place weather box (hidden until 2 Dec).
   Admin-only while AW_WEATHER_BOX_PUBLIC is false. No sitemap, schema or routing changes.
   Undo: /root/bk/aw-weather-box-20261127/UNDO-main.sh
   Trae copy: /root/trae/aw-weather-box-20261127/ */
if (!defined('ABSPATH')) {
    exit;
}

$awwx_switch = dirname(ABSPATH) . '/private/aw-wx-switch.php';
if (is_readable($awwx_switch)) {
    require_once $awwx_switch;
}
if (!defined('AW_WEATHER_BOX_PUBLIC')) {
    define('AW_WEATHER_BOX_PUBLIC', false);
}

function awwx_templates()
{
    static $t = null;
    if ($t !== null) {
        return $t;
    }
    $f = dirname(ABSPATH) . '/private/aw-wx-templates.json';
    $j = is_readable($f) ? json_decode((string) file_get_contents($f), true) : null;
    $t = is_array($j) ? $j : array();
    if (empty($t['en'])) {
        $en = '/opt/open-meteo/templates.en.json';
        /* fallback bundled next to this plugin if private file not yet copied */
        $local = dirname(__FILE__) . '/aw-wx-templates.json';
        if (is_readable($local)) {
            $j = json_decode((string) file_get_contents($local), true);
            $t = is_array($j) ? $j : array();
        }
    }
    return $t;
}

function awwx_langs()
{
    return array('zh', 'zh-hant', 'ja', 'ko', 'de', 'fr', 'es', 'id', 'vi', 'hi', 'th', 'ms', 'it', 'nl', 'pt', 'ar', 'tl');
}

function awwx_page_lang()
{
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (preg_match('#^/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl)(/|$)#', $path, $m)) {
        return $m[1];
    }
    return 'en';
}

function awwx_is_us($post_id)
{
    $u = get_permalink($post_id);
    if ($u && preg_match('#/places/united-states/#', $u)) {
        return true;
    }
    $slugs = wp_get_object_terms($post_id, 'aw_state', array('fields' => 'slugs'));
    return is_array($slugs) && in_array('united-states', $slugs, true);
}

function awwx_state_slug($post_id)
{
    $slugs = wp_get_object_terms($post_id, 'aw_state', array('fields' => 'slugs'));
    return (is_array($slugs) && $slugs) ? (string) $slugs[0] : '';
}

function awwx_place_type($post_id)
{
    $slugs = wp_get_object_terms($post_id, 'aw_type', array('fields' => 'slugs'));
    if (!is_array($slugs)) {
        return 'generic';
    }
    foreach (array('beach', 'lookout', 'waterfall') as $s) {
        if (in_array($s, $slugs, true)) {
            return $s;
        }
    }
    return 'generic';
}

function awwx_t($lang, $key, $vars = array())
{
    $all = awwx_templates();
    $pack = $all[$lang] ?? array();
    $en = $all['en'] ?? array();
    $s = $pack[$key] ?? $en[$key] ?? $key;
    /* If a flagged broken translation slipped through, use English. */
    if (!empty($pack["_{$key}_flag"])) {
        $s = $en[$key] ?? $s;
    }
    foreach ($vars as $k => $v) {
        $s = str_replace('{' . $k . '}', (string) $v, $s);
    }
    /* leftover placeholders → English fallback */
    if (preg_match('/\{[a-z_]+\}/', $s) && $lang !== 'en') {
        $s = $en[$key] ?? $s;
        foreach ($vars as $k => $v) {
            $s = str_replace('{' . $k . '}', (string) $v, $s);
        }
    }
    return $s;
}

function awwx_fmt_temp($c, $us)
{
    if ($c === null || $c === '') {
        return '';
    }
    $c = (float) $c;
    if ($us) {
        return (string) (int) round($c * 9 / 5 + 32) . '°F';
    }
    return (string) (int) round($c) . '°';
}

function awwx_fmt_time($iso, $us, $lang)
{
    if (!$iso) {
        return '';
    }
    $ts = strtotime($iso);
    if (!$ts) {
        return '';
    }
    if ($us || $lang === 'en') {
        return strtolower(date('g:ia', $ts));
    }
    return date('H:i', $ts);
}



function awwx_fmt_clock($iso, $us, $lang)
{
    if (!$iso || !preg_match('/T(\d{2}):(\d{2})/', (string) $iso, $m)) {
        return awwx_fmt_time($iso, $us, $lang);
    }
    $h = (int) $m[1];
    $min = (int) $m[2];
    if ($us || $lang === 'en') {
        $ampm = $h >= 12 ? 'pm' : 'am';
        $h12 = $h % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }
        if ($min === 0) {
            return (string) $h12 . $ampm;
        }
        return $h12 . ':' . str_pad((string) $min, 2, '0', STR_PAD_LEFT) . $ampm;
    }
    return sprintf('%02d:%02d', $h, $min);
}

function awwx_dayname($iso, $lang)
{
    $date = substr((string) $iso, 0, 10);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return '';
    }
    $ts = strtotime($date . ' 12:00:00 UTC');
    if (!$ts) {
        return '';
    }
    $locales = array(
        'en' => 'en_AU', 'zh' => 'zh_CN', 'zh-hant' => 'zh_TW', 'ja' => 'ja_JP',
        'ko' => 'ko_KR', 'de' => 'de_DE', 'fr' => 'fr_FR', 'es' => 'es_ES',
        'id' => 'id_ID', 'vi' => 'vi_VN', 'hi' => 'hi_IN', 'th' => 'th_TH',
        'ms' => 'ms_MY', 'it' => 'it_IT', 'nl' => 'nl_NL', 'pt' => 'pt_PT',
        'ar' => 'ar_SA', 'tl' => 'fil_PH',
    );
    $loc = $locales[$lang] ?? 'en_AU';
    if (class_exists('IntlDateFormatter')) {
        $fmt = new IntlDateFormatter($loc, IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::GREGORIAN, 'EEEE');
        if ($fmt) {
            $s = $fmt->format($ts);
            if ($s) {
                return $s;
            }
        }
    }
    return date('l', $ts);
}

function awwx_window_flavor($type)
{
    if ($type === 'bbq') {
        return 'bbq';
    }
    if (in_array($type, array('rest', 'fuel', 'diesel', 'ev', 'drive', 'toilet'), true)) {
        return 'road';
    }
    return 'go';
}

function awwx_pick_window($type, $wx, $us, $lang)
{
    $w = $wx['window'] ?? null;
    if (!is_array($w) || empty($w['kind'])) {
        return null;
    }
    $kind = (string) $w['kind'];
    $ok = array('nice', 'today_then_showers', 'today_then_storms', 'today_then_wind', 'today_then_heat', 'today_later', 'today_later_after', 'wetter_better', 'today_poor_better');
    if (!in_array($kind, $ok, true)) {
        return null;
    }
    $flavor = awwx_window_flavor($type);
    if ($kind === 'nice' && $type === 'beach') {
        $key = 'win_nice_beach';
    } elseif ($flavor === 'bbq') {
        $key = 'win_bbq_' . $kind;
    } elseif ($flavor === 'road') {
        $key = 'win_road_' . $kind;
    } else {
        $key = 'win_' . $kind;
    }
    $vars = array();
    if (!empty($w['part'])) {
        $part = (string) $w['part'];
        if (!in_array($part, array('morning', 'afternoon', 'evening'), true)) {
            return null;
        }
        $vars['part'] = awwx_t($lang, 'win_part_' . $part);
    }
    if (!empty($w['time'])) {
        $vars['time'] = awwx_fmt_clock($w['time'], $us, $lang);
    }
    $today = substr((string) (($wx['current']['time'] ?? '') ?: ($wx['days'][0]['date'] ?? '')), 0, 10);
    foreach (array('wet_date' => 'wet_day', 'better_date' => 'better_day') as $src => $slot) {
        if (!empty($w[$src])) {
            $d = substr((string) $w[$src], 0, 10);
            $vars[$slot] = ($today && $d === $today) ? awwx_t($lang, 'word_today') : awwx_dayname($d, $lang);
        }
    }
    return array($key, $vars);
}

function awwx_dow($iso, $lang)
{
    if (!$iso) {
        return '';
    }
    $ts = strtotime($iso);
    if (!$ts) {
        return '';
    }
    $locales = array(
        'en' => 'en_AU', 'zh' => 'zh_CN', 'zh-hant' => 'zh_TW', 'ja' => 'ja_JP',
        'ko' => 'ko_KR', 'de' => 'de_DE', 'fr' => 'fr_FR', 'es' => 'es_ES',
        'id' => 'id_ID', 'vi' => 'vi_VN', 'hi' => 'hi_IN', 'th' => 'th_TH',
        'ms' => 'ms_MY', 'it' => 'it_IT', 'nl' => 'nl_NL', 'pt' => 'pt_PT',
        'ar' => 'ar_SA', 'tl' => 'fil_PH',
    );
    $loc = $locales[$lang] ?? 'en_AU';
    if (class_exists('IntlDateFormatter')) {
        $fmt = new IntlDateFormatter($loc, IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::GREGORIAN, 'EEE');
        if ($fmt) {
            $s = $fmt->format($ts);
            if ($s) {
                return $s;
            }
        }
    }
    return date('D', $ts);
}

function awwx_fmt_months($nums, $lang)
{
    $nums = array_values(array_unique(array_map('intval', (array) $nums)));
    sort($nums);
    if (!$nums) {
        return '';
    }
    $locales = array(
        'en' => 'en_AU', 'zh' => 'zh_CN', 'zh-hant' => 'zh_TW', 'ja' => 'ja_JP', 'ko' => 'ko_KR',
        'de' => 'de_DE', 'fr' => 'fr_FR', 'es' => 'es_ES', 'id' => 'id_ID', 'vi' => 'vi_VN',
        'hi' => 'hi_IN', 'th' => 'th_TH', 'ms' => 'ms_MY', 'it' => 'it_IT', 'nl' => 'nl_NL',
        'pt' => 'pt_PT', 'ar' => 'ar_SA', 'tl' => 'fil_PH',
    );
    $loc = $locales[$lang] ?? 'en_AU';
    $fmt = function ($m) use ($loc) {
        if (class_exists('IntlDateFormatter')) {
            $f = new IntlDateFormatter($loc, IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', null, 'LLLL');
            $t = $f ? $f->format(gmmktime(0, 0, 0, $m, 15, 2020)) : null;
            if ($t) {
                return $t;
            }
        }
        return gmdate('F', gmmktime(0, 0, 0, $m, 15, 2020));
    };
    /* collapse runs: 1,2,3 → January–March */
    $start = $nums[0];
    $end = $nums[0];
    $parts = array();
    for ($i = 1; $i <= count($nums); $i++) {
        if ($i < count($nums) && $nums[$i] === $end + 1) {
            $end = $nums[$i];
            continue;
        }
        $parts[] = ($start === $end) ? $fmt($start) : $fmt($start) . '–' . $fmt($end);
        if ($i < count($nums)) {
            $start = $end = $nums[$i];
        }
    }
    return implode(', ', $parts);
}

function awwx_icon($code)
{
    $c = (int) $code;
    if ($c <= 1) {
        return '☀️';
    }
    if ($c <= 3) {
        return '⛅';
    }
    if ($c === 45 || $c === 48) {
        return '🌫️';
    }
    if ($c >= 71 && $c <= 77) {
        return '❄️';
    }
    if ($c >= 95) {
        return '⛈️';
    }
    if ($c >= 51) {
        return '🌧️';
    }
    return '☁️';
}

function awwx_official($state, $us)
{
    if ($us) {
        return array(
            'warnings' => array('key' => 'official_warnings_us', 'url' => 'https://www.weather.gov/'),
            'air' => array('key' => 'official_air_us', 'url' => 'https://www.airnow.gov/'),
            'fire' => array('key' => 'official_fire_us', 'url' => 'https://www.nifc.gov/fire-information'),
        );
    }
    $air = array(
        'nsw' => array('official_air_nsw', 'https://www.airquality.nsw.gov.au/'),
        'vic' => array('official_air_vic', 'https://www.epa.vic.gov.au/for-community/airwatch'),
        'qld' => array('official_air_qld', 'https://www.qld.gov.au/environment/management/monitoring/air'),
        'sa' => array('official_air_sa', 'https://www.epa.sa.gov.au/environmental_info/air_quality'),
        'wa' => array('official_air_wa', 'https://www.wa.gov.au/organisation/department-of-water-and-environmental-regulation/air-quality'),
        'tas' => array('official_air_tas', 'https://epa.tas.gov.au/environment/air'),
        'act' => array('official_air_act', 'https://www.health.act.gov.au/health-professionals/environmental-health/air-quality'),
        'nt' => array('official_air_nt', 'https://ntepa.nt.gov.au/your-environment/air'),
    );
    $fire = array(
        'nsw' => array('official_fire_nsw', 'https://www.rfs.nsw.gov.au/'),
        'vic' => array('official_fire_vic', 'https://www.cfa.vic.gov.au/'),
        'qld' => array('official_fire_qld', 'https://www.fire.qld.gov.au/safety-education/using-fire-outdoors/fire-bans-and-restrictions'),
        'sa' => array('official_fire_sa', 'https://www.cfs.sa.gov.au/warnings-restrictions/restrictions/total-fire-bans-ratings/'),
        'wa' => array('official_fire_wa', 'https://www.emergency.wa.gov.au/'),
        'tas' => array('official_fire_tas', 'https://www.fire.tas.gov.au/'),
        'act' => array('official_fire_act', 'https://esa.act.gov.au/'),
        'nt' => array('official_fire_nt', 'https://pfes.nt.gov.au/'),
    );
    $ak = $air[$state] ?? array('official_air_au', 'https://www.bom.gov.au/catalogue/observations/about-air-quality.shtml');
    $fk = $fire[$state] ?? array('official_fire_au', 'https://www.bom.gov.au/weather-services/fire-weather-centre/');
    return array(
        'warnings' => array('key' => 'official_warnings_au', 'url' => 'https://www.bom.gov.au/warnings/'),
        'air' => array('key' => $ak[0], 'url' => $ak[1]),
        'fire' => array('key' => $fk[0], 'url' => $fk[1]),
    );
}

function awwx_pick_tip($type, $wx, $us)
{
    $today = $wx['days'][0] ?? array();
    $cur = $wx['current'] ?? array();
    $code = (int) ($cur['weather_code'] ?? $today['weather_code'] ?? 0);
    $high = $today['temp_max'] ?? $cur['temp'] ?? null;
    $wind = (float) ($cur['wind'] ?? 0);
    $gust = (float) ($cur['gust'] ?? 0);
    $rain_today = (float) ($today['precip_mm'] ?? 0);
    $wet = $rain_today >= 1.0 || ($code >= 51 && $code <= 99);
    $windy = $wind >= 30 || $gust >= 50;
    $hot = is_numeric($high) && (float) $high >= 32;
    $cold = is_numeric($high) && (float) $high <= 10;
    $clear = $code <= 1;
    $past = (float) ($wx['past_rain_mm'] ?? 0);
    $sunset = $today['sunset'] ?? '';

    if ($type === 'beach') {
        if ($wet) {
            return array('tip_beach_rain', array('temp' => awwx_fmt_temp($high, $us)));
        }
        if ($windy) {
            return array('tip_beach_windy', array('temp' => awwx_fmt_temp($high, $us)));
        }
        if ($hot) {
            return array('tip_beach_hot', array('temp' => awwx_fmt_temp($high, $us)));
        }
        return array('tip_beach_good', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($type === 'lookout') {
        if ($wet) {
            return array('tip_lookout_rain', array('temp' => awwx_fmt_temp($high, $us)));
        }
        if ($clear && $sunset) {
            return array('tip_lookout_sunset', array('sunset' => $sunset));
        }
        if ($code <= 1) {
            return array('tip_lookout_clear', array('temp' => awwx_fmt_temp($high, $us)));
        }
        return array('tip_generic_mild', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($type === 'waterfall') {
        if ($past >= 15) {
            return array('tip_waterfall_rain', array());
        }
        if ($wet) {
            return array('tip_waterfall_rain_today', array());
        }
        if ($past < 3) {
            return array('tip_waterfall_dry', array());
        }
        return array('tip_generic_mild', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($wet) {
        return array('tip_generic_rain', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($windy) {
        return array('tip_generic_windy', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($hot) {
        return array('tip_generic_hot', array('temp' => awwx_fmt_temp($high, $us)));
    }
    if ($cold) {
        return array('tip_generic_cold', array('temp' => awwx_fmt_temp($high, $us)));
    }
    return array('tip_generic_mild', array('temp' => awwx_fmt_temp($high, $us)));
}

function awwx_key_file()
{
    return dirname(ABSPATH) . '/private/aw-wx-key';
}

function awwx_fetch($lat, $lng, $path = '/wx')
{
    $key = is_readable(awwx_key_file()) ? trim((string) file_get_contents(awwx_key_file())) : '';
    if ($key === '') {
        return null;
    }
    $url = 'http://{{OVH2_ORIGIN_IP}}:8091' . $path . '?lat=' . rawurlencode((string) $lat) . '&lng=' . rawurlencode((string) $lng);
    $ctx = stream_context_create(array(
        'http' => array(
            'method' => 'GET',
            'header' => "X-AW-Weather-Key: $key\r\n",
            'timeout' => 12,
            'ignore_errors' => true,
        ),
    ));
    $raw = @file_get_contents($url, false, $ctx);
    if ($raw === false) {
        return null;
    }
    $j = json_decode($raw, true);
    return is_array($j) ? $j : null;
}

function awwx_climate_row($post_id)
{
    global $wpdb;
    $t = $wpdb->prefix . 'aw_wx_climate';
    return $wpdb->get_row($wpdb->prepare("SELECT * FROM $t WHERE post_id=%d", $post_id), ARRAY_A);
}

function awwx_nearby($post_id, $lat, $lng, $us, $n = 3)
{
    global $wpdb;
    $G = $wpdb->prefix . 'aw_geo';
    $P = $wpdb->posts;
    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT p.ID, p.post_title,
            (12742*ASIN(LEAST(1,SQRT(POW(SIN(RADIANS(g.lat-%f)/2),2)+COS(RADIANS(%f))*COS(RADIANS(g.lat))*POW(SIN(RADIANS(g.lng-%f)/2),2))))) AS km
         FROM $G g
         JOIN $P p ON p.ID=g.post_id AND p.post_type='aw_place' AND p.post_status='publish'
         WHERE g.post_id<>%d AND g.lat BETWEEN %f AND %f AND g.lng BETWEEN %f AND %f
         ORDER BY km ASC
         LIMIT %d",
        $lat, $lat, $lng, $post_id, $lat - 1, $lat + 1, $lng - 1, $lng + 1, $n
    ));
    $out = array();
    foreach ((array) $rows as $r) {
        $km = (float) $r->km;
        if ($us) {
            $miles = $km * 0.621371;
            $dist = $miles < 0.1 ? '< 0.1 mi' : number_format($miles, 1) . ' mi';
        } else {
            if ($km < 0.1) {
                $dist = '< 100 m';
            } elseif ($km < 1) {
                $dist = (string) ((int) round($km * 10) * 100) . ' m';
            } else {
                $dist = number_format($km, 1) . ' km';
            }
        }
        $out[] = array('title' => $r->post_title, 'url' => get_permalink((int) $r->ID), 'dist' => $dist);
    }
    return $out;
}

function awwx_can_show()
{
    if (!is_singular('aw_place')) {
        return false;
    }
    if (AW_WEATHER_BOX_PUBLIC) {
        return true;
    }
    return is_user_logged_in() && current_user_can('manage_options');
}

function awwx_render($post_id, $lang = 'en')
{
    $lat = (float) get_post_meta($post_id, '_aw_lat', true);
    $lng = (float) get_post_meta($post_id, '_aw_lng', true);
    if (!$lat && !$lng) {
        global $wpdb;
        $g = $wpdb->get_row($wpdb->prepare('SELECT lat,lng FROM ' . $wpdb->prefix . 'aw_geo WHERE post_id=%d', $post_id));
        if ($g) {
            $lat = (float) $g->lat;
            $lng = (float) $g->lng;
        }
    }
    if (!$lat && !$lng) {
        return '';
    }
    $wx = awwx_fetch($lat, $lng, '/wx');
    if (!$wx || empty($wx['days'])) {
        return '';
    }
    $us = awwx_is_us($post_id);
    $state = awwx_state_slug($post_id);
    $type = awwx_place_type($post_id);
    $off = awwx_official($state, $us);
    $today = $wx['days'][0];
    /* format sunset in local pattern for the tip */
    $wx_for_tip = $wx;
    if (!empty($today['sunset'])) {
        $wx_for_tip['days'][0]['sunset'] = awwx_fmt_time($today['sunset'], $us, $lang);
    }
    $win = awwx_pick_window($type, $wx, $us, $lang);
    $keep_special = false;
    if ($type === 'waterfall') {
        $past = (float) ($wx['past_rain_mm'] ?? 0);
        if ($past >= 15 || $past < 3) {
            $keep_special = true;
        }
    }
    if ($type === 'lookout' && $win && (($win[0] ?? '') === 'win_nice')) {
        $code_l = (int) ($wx['current']['weather_code'] ?? $today['weather_code'] ?? 0);
        if ($code_l <= 1 && !empty($today['sunset'])) {
            $keep_special = true;
        }
    }
    if ($win && !$keep_special) {
        list($tip_key, $vars) = $win;
    } else {
        list($tip_key, $vars) = awwx_pick_tip($type, $wx_for_tip, $us);
    }
    $icon = awwx_icon($wx['current']['weather_code'] ?? $today['weather_code'] ?? 0);
    $html = '<section class="awwx" lang="' . esc_attr($lang === 'en' ? 'en-AU' : $lang) . '">';
    $html .= '<p class="awwx-tip"><span class="awwx-ic" aria-hidden="true">' . $icon . '</span> ' . esc_html(awwx_t($lang, $tip_key, $vars)) . '</p>';

    $air = $wx['air'] ?? null;
    if (is_array($air) && !empty($air['band'])) {
        $ak = 'aq_moderate';
        if ($air['band'] === 'very_poor') {
            $ak = 'aq_very_poor';
        } elseif ($air['band'] === 'poor') {
            $ak = !empty($air['haze']) ? 'aq_poor_haze' : 'aq_poor';
        } elseif (!empty($air['haze'])) {
            $ak = 'aq_poor_haze';
        }
        $html .= '<p class="awwx-aq">' . esc_html(awwx_t($lang, $ak)) . ' <a href="' . esc_url($off['air']['url']) . '" rel="noopener nofollow" target="_blank">' . esc_html(awwx_t($lang, $off['air']['key'])) . '</a></p>';
    }

    /* Never claim an official fire ban. Only a caution, linking the official local authority. */
    $high_f = $today['temp_max'] ?? ($wx['current']['temp'] ?? null);
    $wind_f = (float) ($wx['current']['wind'] ?? 0);
    $gust_f = (float) ($wx['current']['gust'] ?? 0);
    if (is_numeric($high_f) && (float) $high_f >= 32 && ($wind_f >= 30 || $gust_f >= 50)) {
        $html .= '<p class="awwx-fire"><a href="' . esc_url($off['fire']['url']) . '" rel="noopener nofollow" target="_blank">' . esc_html(awwx_t($lang, $off['fire']['key'])) . '</a></p>';
    }

    $cli = awwx_climate_row($post_id);
    if ($cli && (!empty($cli['months_warm']) || !empty($cli['months_dry']))) {
        $warm = array_values(array_filter(array_map('intval', explode(',', (string) $cli['months_warm']))));
        $dry = array_values(array_filter(array_map('intval', explode(',', (string) $cli['months_dry']))));
        $overlap = array_values(array_intersect($warm, $dry));
        if ($overlap) {
            $html .= '<p class="awwx-best">' . esc_html(awwx_t($lang, 'best_warm_dry', array('months' => awwx_fmt_months($overlap, $lang)))) . '</p>';
        } elseif ($warm && $dry) {
            $html .= '<p class="awwx-best">' . esc_html(awwx_t($lang, 'best_warm', array('months' => awwx_fmt_months($warm, $lang)))) . ' ' . esc_html(awwx_t($lang, 'best_dry', array('months' => awwx_fmt_months($dry, $lang)))) . '</p>';
        } elseif ($warm) {
            $html .= '<p class="awwx-best">' . esc_html(awwx_t($lang, 'best_warm', array('months' => awwx_fmt_months($warm, $lang)))) . '</p>';
        } else {
            $html .= '<p class="awwx-best">' . esc_html(awwx_t($lang, 'best_dry', array('months' => awwx_fmt_months($dry, $lang)))) . '</p>';
        }
    }

    /* next 3 days: icons + highs only, skip today */
    $row = '';
    foreach (array_slice($wx['days'], 1, 3) as $d) {
        $label = $d['date'] ?? '';
        $ts = $label ? strtotime($label) : 0;
        $dow = awwx_dow($label, $lang);
        $row .= '<span class="awwx-d"><span aria-hidden="true">' . awwx_icon($d['weather_code'] ?? 0) . '</span> ' . esc_html($dow) . ' ' . esc_html(awwx_fmt_temp($d['temp_max'] ?? null, $us)) . '</span>';
    }
    if ($row) {
        $html .= '<p class="awwx-3">' . $row . '</p>';
    }

    $near = awwx_nearby($post_id, $lat, $lng, $us, 3);
    if ($near) {
        $lis = array();
        foreach ($near as $n) {
            $lis[] = '<a href="' . esc_url($n['url']) . '">' . esc_html($n['title']) . '</a> ' . esc_html($n['dist']);
        }
        $html .= '<p class="awwx-near"><b>' . esc_html(awwx_t($lang, 'nearby_heading')) . '</b> ' . implode(' · ', $lis) . '</p>';
    }

    $html .= '<p class="awwx-disc">' . esc_html(awwx_t($lang, 'disclaimer')) . ' <a href="' . esc_url($off['warnings']['url']) . '" rel="noopener nofollow" target="_blank">' . esc_html(awwx_t($lang, $off['warnings']['key'])) . '</a></p>';
    $cr = '<a href="https://open-meteo.com/" rel="noopener nofollow" target="_blank">' . esc_html(awwx_t($lang, 'credit_wx')) . '</a>';
    if (is_array($air) && !empty($air['band'])) {
        $cr .= ' · ' . esc_html(awwx_t($lang, 'credit_aq'));
    }
    $html .= '<p class="awwx-cr">' . $cr . '</p>';
    $html .= '</section>';
    return $html;
}

function awwx_css()
{
    return '<style id="awwx-css">.awwx{max-width:40rem;margin:1.25rem 0;padding:12px 14px;border:1px solid #e5e7eb;border-radius:12px;background:#fff;font-size:15px;line-height:1.45}.awwx p{margin:0 0 8px}.awwx p:last-child{margin:0}.awwx-tip{font-weight:600}.awwx-ic{font-style:normal}.awwx-aq,.awwx-best,.awwx-near{font-size:14px}.awwx-3{display:flex;gap:12px;flex-wrap:wrap;font-size:14px}.awwx-d{white-space:nowrap}.awwx-disc,.awwx-cr{font-size:12px;color:#667}.awwx a{color:#0f766e}</style>';
}

add_action('wp_ajax_awwx_box', function () {
    if (!awwx_can_show()) {
        wp_send_json_error(null, 403);
    }
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0 || get_post_type($id) !== 'aw_place') {
        wp_send_json_error(null, 400);
    }
    $lang = sanitize_key($_GET['lang'] ?? awwx_page_lang());
    if (!in_array($lang, array_merge(array('en'), awwx_langs()), true)) {
        $lang = 'en';
    }
    $html = awwx_render($id, $lang);
    wp_send_json_success(array('html' => $html));
});
/* No wp_ajax_nopriv while the switch is off. After go-live, enable public fetch. */
if (AW_WEATHER_BOX_PUBLIC) {
    add_action('wp_ajax_nopriv_awwx_box', function () {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0 || get_post_type($id) !== 'aw_place') {
            wp_send_json_error(null, 400);
        }
        $lang = sanitize_key($_GET['lang'] ?? awwx_page_lang());
        if (!in_array($lang, array_merge(array('en'), awwx_langs()), true)) {
            $lang = 'en';
        }
        wp_send_json_success(array('html' => awwx_render($id, $lang)));
    });
}

add_action('wp_footer', function () {
    if (!awwx_can_show()) {
        return;
    }
    $id = (int) get_the_ID();
    $lang = awwx_page_lang();
    $url = admin_url('admin-ajax.php?action=awwx_box&id=' . $id . '&lang=' . rawurlencode($lang));
    echo awwx_css();
    echo '<div id="awwx-slot" data-awwx="1" hidden></div>';
    echo '<!--noptimize--><script data-noptimize="1">(function(){var s=document.getElementById("awwx-slot");if(!s)return;var dest=document.querySelector("main section.awpe")||document.querySelector("article section.awpe")||document.querySelector("main .entry-content")||document.querySelector("article .entry-content");if(dest&&dest.parentNode&&s.parentNode!==dest.parentNode){dest.parentNode.insertBefore(s,dest.nextSibling);}var u=' . wp_json_encode($url) . ';var load=function(){if(s.getAttribute("data-loaded"))return;s.setAttribute("data-loaded","1");fetch(u,{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data&&j.data.html){s.innerHTML=j.data.html;s.hidden=false;}});};if("IntersectionObserver" in window){var o=new IntersectionObserver(function(x){if(x[0]&&x[0].isIntersecting){o.disconnect();load();}},{rootMargin:"200px"});o.observe(s);}else{load();}})();</script><!--/noptimize-->';
}, 80);

/* Optional hook for static /lang/ pages after go-live: called from zz-awi18n if present. */
function awwx_inject_static($html, $lang, $path)
{
    if (!AW_WEATHER_BOX_PUBLIC) {
        return $html;
    }
    if (!is_string($html) || strpos($html, 'id="awwx-slot"') !== false) {
        return $html;
    }
    /* Resolve the English path to a place ID only on place permalinks. */
    if (!preg_match('#^/places/[^/]+/[^/]+/?$#', $path)) {
        return $html;
    }
    $post = get_page_by_path(basename(rtrim($path, '/')), OBJECT, 'aw_place');
    /* permalink is /places/{state}/{slug}/ so get_page_by_path may fail; query by name */
    if (!$post) {
        $q = new WP_Query(array('post_type' => 'aw_place', 'name' => basename(rtrim($path, '/')), 'post_status' => 'publish', 'posts_per_page' => 1, 'no_found_rows' => true));
        $post = $q->posts[0] ?? null;
    }
    if (!$post) {
        return $html;
    }
    $url = admin_url('admin-ajax.php?action=awwx_box&id=' . (int) $post->ID . '&lang=' . rawurlencode($lang));
    $inject = awwx_css() . '<div id="awwx-slot" data-awwx="1" hidden></div><!--noptimize--><script data-noptimize="1">(function(){var s=document.getElementById("awwx-slot");if(!s)return;fetch(' . wp_json_encode($url) . ',{credentials:"same-origin"}).then(function(r){return r.json()}).then(function(j){if(j&&j.success&&j.data&&j.data.html){s.innerHTML=j.data.html;s.hidden=false;}});})();</script><!--/noptimize-->';
    $p = strripos($html, '</body>');
    return $p === false ? $html . $inject : substr($html, 0, $p) . $inject . substr($html, $p);
}


/**
 * Move #awwx-slot from the footer hook to just after the place info
 * (section.awpe, else .entry-content) so the affiliate box can sit below it.
 * Undo: /root/bk/aw-ads-tonedown-20261127/UNDO.sh
 */
function awwx_element_end($html, $start)
{
    if ($start < 0 || !preg_match('/<([a-zA-Z][a-zA-Z0-9]*)\b[^>]*>/', substr($html, $start), $m)) {
        return false;
    }
    $tag = strtolower($m[1]);
    $open = $m[0];
    if (preg_match('#/\s*>$#', $open)) {
        return $start + strlen($open);
    }
    $pos = $start + strlen($open);
    $depth = 1;
    $len = strlen($html);
    $open_need = '<' . $tag;
    $close_need = '</' . $tag;
    while ($pos < $len && $depth > 0) {
        $next_close = stripos($html, $close_need, $pos);
        if ($next_close === false) {
            return false;
        }
        $next_open = false;
        $search = $pos;
        while (true) {
            $cand = stripos($html, $open_need, $search);
            if ($cand === false || $cand >= $next_close) {
                break;
            }
            $after = substr($html, $cand + 1 + strlen($tag), 1);
            if ($after === '' || ctype_space($after) || $after === '>' || $after === '/') {
                $next_open = $cand;
                break;
            }
            $search = $cand + 1;
        }
        if ($next_open !== false && $next_open < $next_close) {
            $gt = strpos($html, '>', $next_open);
            if ($gt === false) {
                return false;
            }
            $depth++;
            $pos = $gt + 1;
            continue;
        }
        $gt = strpos($html, '>', $next_close);
        if ($gt === false) {
            return false;
        }
        $depth--;
        $pos = $gt + 1;
    }
    return $depth === 0 ? $pos : false;
}

function awwx_relocate_slot($html)
{
    if (!is_string($html) || $html === '' || false === stripos($html, 'id="awwx-slot"')) {
        return $html;
    }
    if (!preg_match('/<div[^>]*\bid=["\']awwx-slot["\'][^>]*>/i', $html, $m, PREG_OFFSET_CAPTURE)) {
        return $html;
    }
    $start = $m[0][1];
    $end = awwx_element_end($html, $start);
    if ($end === false) {
        return $html;
    }
    $slot = substr($html, $start, $end - $start);
    $anchor_end = false;
    if (preg_match('/<section[^>]*class="[^"]*\bawpe\b[^"]*"[^>]*>/i', $html, $am, PREG_OFFSET_CAPTURE)) {
        $anchor_end = awwx_element_end($html, $am[0][1]);
    }
    if ($anchor_end === false && preg_match('/<div[^>]*class="[^"]*\bentry-content\b[^"]*"[^>]*>/i', $html, $am, PREG_OFFSET_CAPTURE)) {
        $anchor_end = awwx_element_end($html, $am[0][1]);
    }
    if ($anchor_end === false) {
        return $html;
    }
    /* Already in place (allow a few chars of whitespace). */
    if (abs($start - $anchor_end) <= 8) {
        return $html;
    }
    $html = substr($html, 0, $start) . substr($html, $end);
    if ($start < $anchor_end) {
        $anchor_end -= strlen($slot);
    }
    return substr($html, 0, $anchor_end) . $slot . substr($html, $anchor_end);
}

if (!defined('AWWX_RELOCATE_BUFFER')) {
    define('AWWX_RELOCATE_BUFFER', true);
    ob_start('awwx_relocate_slot');
}
