<?php
/**
 * Plugin Name: Nearby on our network (tz-traffic)
 * Description: Renders a "Nearby on our network" box from a precomputed JSON file. Default OFF. Do not enable before 2 Dec 2026. Undo: /root/ops/traffic/UNDO.sh
 */
if (!defined('ABSPATH')) {
    exit;
}

function tznet_enabled() {
    if (defined('TZNET_FORCE_OFF') && TZNET_FORCE_OFF) {
        return false;
    }
    $v = get_option('tz_network_links_enabled', '');
    return $v === '1' || $v === 1 || $v === true;
}

function tznet_host() {
    $h = parse_url(home_url(), PHP_URL_HOST);
    return strtolower(preg_replace('/^www\./', '', (string) $h));
}

function tznet_json_path() {
    $host = tznet_host();
    $cands = array(
        '/home/ausweb/web/' . $host . '/private/tz-traffic/links.json',
        dirname(__DIR__, 2) . '/../private/tz-traffic/links.json', // unlikely
        WP_CONTENT_DIR . '/../private/tz-traffic/links.json',
    );
    // public_html/wp-content -> ../../private
    $priv = dirname(ABSPATH) . '/../private/tz-traffic/links.json';
    // ABSPATH is .../public_html/; private is sibling of public_html
    $cands[] = dirname(rtrim(ABSPATH, '/')) . '/../private/tz-traffic/links.json';
    $cands[] = dirname(rtrim(ABSPATH, '/\\')) . '/private/tz-traffic/links.json';
    foreach ($cands as $p) {
        $r = realpath($p);
        if ($r && is_readable($r)) {
            return $r;
        }
    }
    return '';
}

function tznet_data() {
    static $d = null;
    if ($d !== null) {
        return $d;
    }
    $p = tznet_json_path();
    if (!$p) {
        $d = array();
        return $d;
    }
    $j = json_decode((string) @file_get_contents($p), true);
    $d = is_array($j) ? $j : array();
    return $d;
}

function tznet_norm($s) {
    $s = strtolower(trim((string) $s));
    $s = preg_replace('/[^a-z0-9]+/', ' ', $s);
    return trim($s);
}

function tznet_cell($lat, $lng, $deg = 0.05) {
    return array((int) floor($lat / $deg), (int) floor($lng / $deg));
}

function tznet_ctx() {
    $host = tznet_host();
    // WP singular listings
    $map = array(
        'localusa.app' => 'at_biz_dir',
        'localaus.xyz' => 'at_biz_dir',
        'australiaweb.net' => 'aw_place',
        'ausstay.app' => 'ast_listing',
        'findacarer.app' => 'fc_listing',
        'beautytherapy.app' => 'bt_listing',
        'massagetherapy.place' => 'mt_listing',
        'therapies.place' => 'tp_listing',
        'ourfaith.app' => 'church',
    );
    if (isset($map[$host]) && function_exists('is_singular') && is_singular($map[$host])) {
        $id = get_queried_object_id();
        $meta = array(
            'localusa.app' => array('lat' => '_manual_lat', 'lng' => '_manual_lng'),
            'localaus.xyz' => array('lat' => '_manual_lat', 'lng' => '_manual_lng'),
            'australiaweb.net' => array('lat' => '_aw_lat', 'lng' => '_aw_lng'),
            'ausstay.app' => array('lat' => '_ast_lat', 'lng' => '_ast_lon', 'sub' => '_ast_town', 'cc' => 'AU'),
            'findacarer.app' => array('lat' => '_fc_lat', 'lng' => '_fc_lng', 'sub' => '_fc_city', 'cc' => '_fc_country'),
            'beautytherapy.app' => array('lat' => '_bt_lat', 'lng' => '_bt_lon', 'sub' => '_bt_area', 'city' => '_bt_city', 'cc' => '_bt_country'),
            'massagetherapy.place' => array('lat' => '_mt_lat', 'lng' => '_mt_lon', 'sub' => '_mt_area', 'city' => '_mt_city', 'cc' => '_mt_country'),
            'therapies.place' => array('lat' => '_tp_lat', 'lng' => '_tp_lon', 'sub' => '_tp_area', 'city' => '_tp_city', 'cc' => '_tp_country'),
            'ourfaith.app' => array('lat' => 'of_lat', 'lng' => 'of_lng', 'sub' => 'of_city', 'cc' => 'of_country'),
        );
        $m = $meta[$host];
        $lat = (float) get_post_meta($id, $m['lat'], true);
        $lng = (float) get_post_meta($id, $m['lng'], true);
        $sub = '';
        if (!empty($m['sub'])) {
            $sub = (string) get_post_meta($id, $m['sub'], true);
        }
        if (!$sub && !empty($m['city'])) {
            $sub = (string) get_post_meta($id, $m['city'], true);
        }
        $cc = '';
        if (!empty($m['cc'])) {
            $cc = strlen($m['cc']) === 2 && $m['cc'] === strtoupper($m['cc'])
                ? $m['cc']
                : (string) get_post_meta($id, $m['cc'], true);
        }
        if ($host === 'localusa.app') {
            $cc = $cc ?: 'US';
        }
        if ($host === 'localaus.xyz' || $host === 'ausstay.app') {
            $cc = $cc ?: 'AU';
        }
        return array('sub' => $sub, 'cc' => strtoupper(substr($cc, 0, 2)), 'lat' => $lat, 'lng' => $lng);
    }
    if ($host === 'eatzap.app' && function_exists('ezp_ctx')) {
        $x = ezp_ctx();
        if ($x && !empty($x['t']) && $x['t'] === 'place' && !empty($x['p'])) {
            $p = $x['p'];
            return array(
                'sub' => $p->suburb ?: $p->city,
                'cc' => strtoupper((string) $p->cc),
                'lat' => (float) $p->lat,
                'lng' => (float) $p->lng,
            );
        }
    }
    if ($host === 'opencare.help') {
        $s = function_exists('get_query_var') ? get_query_var('oc_s') : '';
        if ($s && function_exists('oc_get')) {
            $r = oc_get($s);
            if ($r) {
                return array(
                    'sub' => $r->city,
                    'cc' => strtoupper((string) $r->country),
                    'lat' => (float) $r->lat,
                    'lng' => (float) $r->lng,
                );
            }
        }
    }
    return null;
}

function tznet_lookup($ctx) {
    $data = tznet_data();
    $keys = isset($data['keys']) ? $data['keys'] : array();
    if (!$keys || !$ctx) {
        return array();
    }
    $cc = strtoupper((string) ($ctx['cc'] ?? ''));
    $sub = tznet_norm($ctx['sub'] ?? '');
    $try = array();
    if ($cc && $sub) {
        $try[] = 'sub:' . $cc . ':' . $sub;
    }
    if ($cc && !empty($ctx['lat']) && !empty($ctx['lng'])) {
        list($i, $j) = tznet_cell((float) $ctx['lat'], (float) $ctx['lng']);
        $try[] = 'cell:' . $cc . ':' . $i . ':' . $j;
    }
    foreach ($try as $k) {
        if (!empty($keys[$k]['links']) && is_array($keys[$k]['links'])) {
            return array_slice($keys[$k]['links'], 0, 5);
        }
    }
    return array();
}

function tznet_render($links) {
    if (!$links) {
        return '';
    }
    $o = '<section class="tznet" aria-labelledby="tznet-h">'
        . '<h2 id="tznet-h">Nearby on our network</h2><ul>';
    foreach ($links as $L) {
        $u = esc_url($L['url'] ?? '');
        $t = esc_html($L['title'] ?? '');
        $km = isset($L['km']) ? ' <span>' . esc_html(number_format((float) $L['km'], 1)) . ' km</span>' : '';
        $h = esc_html($L['heading'] ?? '');
        if (!$u || !$t) {
            continue;
        }
        $o .= '<li><a href="' . $u . '">' . $t . '</a>' . $km
            . ($h ? ' <em>' . $h . '</em>' : '') . '</li>';
    }
    $o .= '</ul><p class="tznet-n">Distances are approximate. Check details before you go. These links go to other sites we run.</p></section>';
    $o .= '<style>.tznet{max-width:1100px;margin:28px auto;padding:16px 18px;border:1px solid #e3e6ea;border-radius:12px;background:#fff;font-size:15px;line-height:1.5}'
        . '.tznet h2{font-size:20px;margin:0 0 8px}.tznet ul{margin:0;padding-left:18px}.tznet li{margin:4px 0}'
        . '.tznet li span,.tznet em,.tznet-n{color:#667;font-size:13px;font-style:normal}.tznet-n{margin:10px 0 0}</style>';
    return $o;
}

add_action('wp_footer', function () {
    if (is_admin() || is_feed() || is_preview()) {
        return;
    }
    if (!tznet_enabled()) {
        return;
    }
    $ctx = tznet_ctx();
    if (!$ctx) {
        return;
    }
    echo tznet_render(tznet_lookup($ctx));
}, 42);
