<?php
/* t3702/t3703/t3706/t3707 GPS "Near me" on directory search forms.
   Button beside the city box; indexed catx_geo + bbox + haversine sort.
   After GPS, fills the city box from the local GeoNames towns DB (CC BY 4.0)
   or the nearest listing suburb — no paid API, no public Nominatim.
   Keeps the keyword and type filters, then sorts matches by distance.
   If nothing matches nearby, shows a notice and falls back to all nearby.
   Coordinate URLs are noindex and not cached. Undo: /root/bk/near-me-20261127/UNDO.sh
*/
if (!defined('ABSPATH')) exit;

function cxnm_host() {
  return preg_replace('/^www\./', '', strtolower(parse_url(home_url(), PHP_URL_HOST) ?: ($_SERVER['HTTP_HOST'] ?? '')));
}

function cxnm_cfg() {
  static $c = null;
  if ($c !== null) return $c;
  $map = [
    'massagetherapy.place' => ['pt' => 'mt_listing', 'lat' => '_mt_lat', 'lng' => '_mt_lon', 'mode' => 'full', 'units' => 'km', 'card' => 'mt-card'],
    'beautytherapy.app'    => ['pt' => 'bt_listing', 'lat' => '_bt_lat', 'lng' => '_bt_lon', 'mode' => 'full', 'units' => 'km', 'card' => 'bt-card'],
    'therapies.place'      => ['pt' => 'tp_listing', 'lat' => '_tp_lat', 'lng' => '_tp_lon', 'mode' => 'full', 'units' => 'km', 'card' => 'tp-card'],
    'ausstay.app'          => ['pt' => 'ast_listing', 'lat' => '_ast_lat', 'lng' => '_ast_lon', 'mode' => 'full', 'units' => 'km', 'card' => 'as-card'],
    'findacarer.app'       => ['pt' => 'fc_listing', 'lat' => '_fc_lat', 'lng' => '_fc_lng', 'mode' => 'full', 'units' => 'km', 'card' => 'fc-card'],
    'localaus.xyz'         => ['mode' => 'button', 'units' => 'km', 'latp' => 'cx_lat', 'lngp' => 'cx_lng'],
    'australiaweb.net'     => ['mode' => 'assist', 'latp' => 'lat', 'lngp' => 'lng'],
    'localusa.app'         => ['mode' => 'assist', 'units' => 'mi', 'latp' => 'lus_lat', 'lngp' => 'lus_lng'],
    'eatzap.app'           => ['mode' => 'assist'],
    'openchildcare.org'    => ['mode' => 'assist', 'latp' => 'lat', 'lngp' => 'lon'],
    'ourfaith.app'         => ['mode' => 'assist'],
    'opencare.help'        => ['mode' => 'assist', 'latp' => 'lat', 'lngp' => 'lng'],
    'localau.app'          => ['mode' => 'assist'],
    'web-sites.cn'         => ['mode' => 'assist', 'latp' => 'lat', 'lngp' => 'lng'],
  ];
  $c = $map[cxnm_host()] ?? null;
  return $c;
}

function cxnm_origin() {
  static $o = null;
  if ($o !== null) return $o;
  $cfg = cxnm_cfg() ?: [];
  $cands = [
    [$cfg['latp'] ?? 'lat', $cfg['lngp'] ?? 'lng'],
    ['lat', 'lng'],
    ['cx_lat', 'cx_lng'],
    ['lus_lat', 'lus_lng'],
    ['lat', 'lon'],
  ];
  foreach ($cands as $p) {
    if (!isset($_GET[$p[0]], $_GET[$p[1]]) || !is_numeric($_GET[$p[0]]) || !is_numeric($_GET[$p[1]])) continue;
    $la = (float) $_GET[$p[0]];
    $ln = (float) $_GET[$p[1]];
    if (abs($la) <= 90 && abs($ln) <= 180) return $o = [$la, $ln, $p[0], $p[1]];
  }
  return $o = false;
}

function cxnm_wants_near() {
  if (!cxnm_origin()) return false;
  $s = sanitize_key($_GET['sort'] ?? '');
  if (in_array($s, ['az', 'new', 'title', 'date'], true)) return false;
  return true;
}

function cxnm_is_geo_url() {
  return (bool) cxnm_origin();
}

function cxnm_kw() {
  $s = isset($_GET['q']) ? sanitize_text_field(wp_unslash($_GET['q'])) : '';
  if ($s === '' && isset($_GET['s'])) $s = sanitize_text_field(wp_unslash($_GET['s']));
  return $s;
}

/* ---- noindex + no-store for coordinate result URLs ---- */
add_filter('wp_robots', function ($r) {
  if (!cxnm_is_geo_url()) return $r;
  unset($r['index'], $r['max-snippet'], $r['max-image-preview']);
  $r['noindex'] = true;
  $r['follow'] = true;
  return $r;
}, 99);

add_action('wp_head', function () {
  if (!cxnm_is_geo_url()) return;
  echo "<meta name=\"robots\" content=\"noindex,follow\" />\n";
}, 0);

add_action('template_redirect', function () {
  if (!cxnm_is_geo_url() || is_admin()) return;
  if (!headers_sent()) {
    header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('X-Robots-Tag: noindex, follow');
  }
}, 0);

/* When GPS is on, do not also filter by the displayed suburb text. */
add_action('pre_get_posts', function ($q) {
  if (!cxnm_origin() || isset($_GET['cxnm_keep_place'])) return;
  if (isset($_GET['du_place'])) $_GET['du_place'] = '';
}, 39);

/* ---- indexed geo table (full-mode apps) ---- */
function cxnm_table() {
  global $wpdb;
  return $wpdb->prefix . 'catx_geo';
}

function cxnm_ensure_table() {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full') return false;
  global $wpdb;
  $t = cxnm_table();
  $ok = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t));
  if ($ok === $t) return true;
  $collate = $wpdb->get_charset_collate();
  $wpdb->query("CREATE TABLE IF NOT EXISTS `$t` (
    post_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    lat DECIMAL(10,6) NOT NULL,
    lng DECIMAL(10,6) NOT NULL,
    KEY lat_lng (lat, lng)
  ) ENGINE=InnoDB $collate");
  return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $t)) === $t;
}

function cxnm_upsert($post_id) {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full' || !cxnm_ensure_table()) return;
  $post_id = (int) $post_id;
  $p = get_post($post_id);
  if (!$p || $p->post_type !== $cfg['pt']) return;
  global $wpdb;
  $t = cxnm_table();
  if ($p->post_status !== 'publish') {
    $wpdb->delete($t, ['post_id' => $post_id], ['%d']);
    return;
  }
  $la = get_post_meta($post_id, $cfg['lat'], true);
  $ln = get_post_meta($post_id, $cfg['lng'], true);
  if ($la === '' || $ln === '' || !is_numeric($la) || !is_numeric($ln)) {
    $wpdb->delete($t, ['post_id' => $post_id], ['%d']);
    return;
  }
  $wpdb->replace($t, [
    'post_id' => $post_id,
    'lat' => round((float) $la, 6),
    'lng' => round((float) $ln, 6),
  ], ['%d', '%f', '%f']);
}

function cxnm_backfill($limit = 0) {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full' || !cxnm_ensure_table()) return 0;
  global $wpdb;
  $t = cxnm_table();
  $lim = $limit > 0 ? ' LIMIT ' . (int) $limit : '';
  $sql = $wpdb->prepare(
    "INSERT INTO `$t` (post_id, lat, lng)
     SELECT p.ID, CAST(a.meta_value AS DECIMAL(10,6)), CAST(b.meta_value AS DECIMAL(10,6))
     FROM {$wpdb->posts} p
     INNER JOIN {$wpdb->postmeta} a ON a.post_id=p.ID AND a.meta_key=%s AND a.meta_value REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
     INNER JOIN {$wpdb->postmeta} b ON b.post_id=p.ID AND b.meta_key=%s AND b.meta_value REGEXP '^-?[0-9]+(\\.[0-9]+)?$'
     WHERE p.post_type=%s AND p.post_status='publish'
     ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng)
     $lim",
    $cfg['lat'], $cfg['lng'], $cfg['pt']
  );
  $wpdb->query($sql);
  return (int) $wpdb->get_var("SELECT COUNT(*) FROM `$t`");
}

add_action('save_post', function ($id, $post, $update) {
  $cfg = cxnm_cfg();
  if ($cfg && ($cfg['mode'] ?? '') === 'full' && $post && $post->post_type === $cfg['pt']) cxnm_upsert($id);
}, 20, 3);
add_action('deleted_post', function ($id) {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full') return;
  global $wpdb;
  if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', cxnm_table())) === cxnm_table()) {
    $wpdb->delete(cxnm_table(), ['post_id' => (int) $id], ['%d']);
  }
});

/* ---- reverse geocode: local GeoNames towns.sqlite, then nearest listing ---- */
function cxnm_geo_lib() {
  $f = '/home/ausweb/web/roadbreakmap.com/private/geo_lib.php';
  if (!function_exists('geo_near') && is_readable($f)) {
    require_once $f;
  }
  return function_exists('geo_near');
}

function cxnm_km($a, $b, $c, $e) {
  if (function_exists('geo_km')) return geo_km($a, $b, $c, $e);
  $r = M_PI / 180;
  $x = sin(($c - $a) * $r / 2) ** 2 + cos($a * $r) * cos($c * $r) * sin(($e - $b) * $r / 2) ** 2;
  return 12742 * asin(min(1, sqrt($x)));
}

function cxnm_revgeo_listing($la, $ln) {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full' || !cxnm_ensure_table()) return '';
  global $wpdb;
  $t = cxnm_table();
  $box = 0.2;
  $id = (int) $wpdb->get_var($wpdb->prepare(
    "SELECT post_id FROM `$t` WHERE lat BETWEEN %f AND %f AND lng BETWEEN %f AND %f
     ORDER BY (lat-%f)*(lat-%f)+(lng-%f)*(lng-%f) ASC LIMIT 1",
    $la - $box, $la + $box, $ln - $box, $ln + $box, $la, $la, $ln, $ln
  ));
  if (!$id) return '';
  $px = preg_replace('/_lat$|_lon$|_lng$/', '', $cfg['lat']);
  $city = trim((string) get_post_meta($id, $px . '_city', true));
  $area = trim((string) get_post_meta($id, $px . '_area', true));
  $pc = trim((string) get_post_meta($id, $px . '_postcode', true));
  $co = trim((string) get_post_meta($id, $px . '_country', true));
  $st = trim((string) get_post_meta($id, $px . '_region', true));
  $name = $area ?: $city;
  if ($name === '') return '';
  $bits = [$name];
  if ($st && strcasecmp($st, $name) !== 0) $bits[] = $st;
  if ($pc) $bits[] = $pc;
  if ($co && !preg_match('~australia~i', $co)) $bits[] = $co;
  return trim(preg_replace('/ +/', ' ', implode(' ', $bits)));
}

function cxnm_revgeo_http($la, $ln) {
  $url = sprintf('http://{{MAIN_SERVER_IP}}:8080/geo/ac.php?lat=%s&lon=%s', rawurlencode((string) $la), rawurlencode((string) $ln));
  $body = '';
  $res = wp_remote_get($url, [
    'timeout' => 2,
    'redirection' => 0,
    'headers' => ['Host' => 'roadbreakmap.com'],
  ]);
  if (!is_wp_error($res) && (int) wp_remote_retrieve_response_code($res) === 200) {
    $body = (string) wp_remote_retrieve_body($res);
  } else {
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'header' => "Host: roadbreakmap.com\r\n", 'timeout' => 2, 'ignore_errors' => true]]);
    $body = (string) @file_get_contents($url, false, $ctx);
  }
  $j = json_decode($body, true);
  if (!is_array($j) || empty($j[4])) return '';
  $d = cxnm_km($la, $ln, (float) $j[2], (float) $j[3]);
  return ($d <= 30) ? (string) $j[4] : '';
}

function cxnm_revgeo($la, $ln) {
  $key = 'cxnm_rg2_' . md5(sprintf('%.3f,%.3f', $la, $ln));
  $cached = get_transient($key);
  if (is_string($cached) && $cached !== '') return $cached;
  $label = '';
  if (cxnm_geo_lib()) {
    $r = geo_near($la, $ln);
    if ($r && !empty($r[4])) {
      $d = cxnm_km($la, $ln, (float) $r[2], (float) $r[3]);
      if ($d <= 30) $label = $r[4];
    }
  }
  if ($label === '') $label = cxnm_revgeo_http($la, $ln);
  if ($label === '') $label = cxnm_revgeo_listing($la, $ln);
  if ($label === '') $label = 'Near your location';
  set_transient($key, $label, DAY_IN_SECONDS);
  return $label;
}

function cxnm_label() {
  static $l = null;
  if ($l !== null) return $l;
  $o = cxnm_origin();
  if (!$o) return $l = '';
  return $l = cxnm_revgeo($o[0], $o[1]);
}

function cxnm_revgeo_payload($la, $ln) {
  if (!is_numeric($la) || !is_numeric($ln) || abs($la) > 90 || abs($ln) > 180) {
    return ['label' => 'Near your location'];
  }
  return ['label' => cxnm_revgeo((float) $la, (float) $ln)];
}

function cxnm_revgeo_rl() {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $k = 'cxnm_rl_' . md5($ip . wp_salt('nonce'));
  $n = (int) get_transient($k);
  if ($n >= 60) return false;
  set_transient($k, $n + 1, HOUR_IN_SECONDS);
  return true;
}

add_action('rest_api_init', function () {
  register_rest_route('cxnm/v1', '/revgeo', [
    'methods' => 'GET',
    'permission_callback' => '__return_true',
    'callback' => function ($req) {
      if (!cxnm_revgeo_rl()) return new WP_REST_Response(['label' => 'Near your location'], 200);
      return cxnm_revgeo_payload($req->get_param('lat'), $req->get_param('lng'));
    },
  ]);
});

add_action('wp_ajax_cxnm_revgeo', 'cxnm_ajax_revgeo');
add_action('wp_ajax_nopriv_cxnm_revgeo', 'cxnm_ajax_revgeo');
function cxnm_ajax_revgeo() {
  if (!cxnm_revgeo_rl()) wp_send_json(['label' => 'Near your location']);
  wp_send_json(cxnm_revgeo_payload($_GET['lat'] ?? '', $_GET['lng'] ?? ''));
}

/* ---- query: bbox + haversine; keyword kept via WP search / zz-catx-kw-search ---- */
function cxnm_is_listing_query($q) {
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full' || is_admin() || !($q instanceof WP_Query)) return false;
  $pt = (array) $q->get('post_type');
  if (!in_array($cfg['pt'], $pt, true)) return false;
  if ($q->get('p') || $q->get('name') || $q->is_singular) return false;
  if ($q->get('cxnm_probe')) return true;
  $ppp = (int) $q->get('posts_per_page');
  if ($ppp > 0 && $ppp < 12) return false;
  return true;
}

$GLOBALS['cxnm_d'] = [];
$GLOBALS['cxnm_kw_fallback'] = '';

add_action('pre_get_posts', function ($q) {
  if ($q->get('cxnm_probe') || !cxnm_wants_near() || !cxnm_is_listing_query($q)) return;
  $s = $q->get('s');
  if (!is_string($s) || trim($s) === '') {
    $kw = cxnm_kw();
    if ($kw !== '') {
      $q->set('s', $kw);
      $s = $kw;
    }
  }
  $s = is_string($s) ? trim($s) : '';
  if ($s === '') return;
  if (!cxnm_kw_nearby_exists($s)) {
    $q->set('s', '');
    $q->set('cxnm_kw_fallback', $s);
    $GLOBALS['cxnm_kw_fallback'] = $s;
  }
}, 50);

function cxnm_kw_nearby_exists($s) {
  static $busy = false, $memo = [];
  $key = md5($s);
  if (isset($memo[$key])) return $memo[$key];
  if ($busy) return true;
  $cfg = cxnm_cfg();
  if (!$cfg || ($cfg['mode'] ?? '') !== 'full') return $memo[$key] = true;
  $busy = true;
  $qq = new WP_Query([
    'post_type' => $cfg['pt'],
    'post_status' => 'publish',
    'posts_per_page' => 1,
    'fields' => 'ids',
    's' => $s,
    'cxnm_probe' => 1,
    'suppress_filters' => false,
    'no_found_rows' => false,
  ]);
  $n = (int) $qq->found_posts;
  $busy = false;
  return $memo[$key] = ($n > 0);
}

add_filter('posts_clauses', function ($c, $q) {
  if (!cxnm_wants_near() || !cxnm_is_listing_query($q)) return $c;
  if (!cxnm_ensure_table()) return $c;
  global $wpdb;
  $t = cxnm_table();
  $n = (int) $wpdb->get_var("SELECT COUNT(*) FROM `$t`");
  if ($n < 1) return $c;
  $o = cxnm_origin();
  $la = $o[0];
  $ln = $o[1];
  $box = $q->get('cxnm_probe') ? 0.5 : 5.0; // ~55 km for the keyword probe, ~550 km otherwise
  $la1 = max(-90, $la - $box);
  $la2 = min(90, $la + $box);
  $ln1 = $ln - $box;
  $ln2 = $ln + $box;
  $c['join'] .= " INNER JOIN `$t` cxnm ON cxnm.post_id={$wpdb->posts}.ID";
  if ($ln1 < -180 || $ln2 > 180) {
    $a = fmod($ln1 + 540, 360) - 180;
    $b = fmod($ln2 + 540, 360) - 180;
    $c['where'] .= $wpdb->prepare(" AND cxnm.lat BETWEEN %f AND %f AND (cxnm.lng >= %f OR cxnm.lng <= %f)", $la1, $la2, $a, $b);
  } else {
    $c['where'] .= $wpdb->prepare(" AND cxnm.lat BETWEEN %f AND %f AND cxnm.lng BETWEEN %f AND %f", $la1, $la2, $ln1, $ln2);
  }
  $d = $wpdb->prepare(
    "(12742*ASIN(LEAST(1,SQRT(POW(SIN(RADIANS(cxnm.lat-%f)/2),2)+COS(RADIANS(%f))*COS(RADIANS(cxnm.lat))*POW(SIN(RADIANS(cxnm.lng-%f)/2),2)))))",
    $la, $la, $ln
  );
  $c['fields'] .= ", $d AS cxs_km, $d AS cxnm_km";
  $c['orderby'] = "cxnm_km ASC";
  if (strpos($c['groupby'], 'ID') === false) $c['groupby'] = "{$wpdb->posts}.ID";
  return $c;
}, 1001, 2);

add_filter('the_posts', function ($posts, $q) {
  if (!cxnm_is_listing_query($q) || $q->get('cxnm_probe')) return $posts;
  foreach ($posts as $p) {
    if (isset($p->cxnm_km) && $p->cxnm_km !== null) {
      $km = (float) $p->cxnm_km;
      $GLOBALS['cxnm_d'][get_permalink($p->ID)] = $km;
      $GLOBALS['cxs_d'][get_permalink($p->ID)] = $km;
    } elseif (isset($p->cxs_km) && $p->cxs_km !== null) {
      $GLOBALS['cxnm_d'][get_permalink($p->ID)] = (float) $p->cxs_km;
    }
  }
  return $posts;
}, 11, 2);

function cxnm_use_miles() {
  $cfg = cxnm_cfg();
  return $cfg && ($cfg['units'] ?? 'km') === 'mi';
}

function cxnm_fmt($km) {
  if (cxnm_use_miles()) {
    $mi = $km * 0.621371;
    if ($mi < 0.3) return 'Under 0.3 miles';
    if ($mi < 10) return number_format($mi, 1) . ' miles away';
    return number_format((int) round($mi)) . ' miles away';
  }
  if ($km < 0.5) return 'Under 500 m';
  if ($km < 0.95) return (round($km * 10) * 100) . ' m away';
  if ($km < 10) return number_format($km, 1) . ' km away';
  return number_format((int) round($km)) . ' km away';
}

/* ---- UI ---- */
function cxnm_css() {
  return '<style id="cxnm-css">
.du-form .cxnm-btn, button.cxnm-btn{min-height:44px;padding:0 14px;border-radius:10px;border:1px solid #0f766e;background:#0f766e;color:#fff;font:600 16px/1.2 system-ui,sans-serif;cursor:pointer;white-space:nowrap;flex:0 0 auto}
.du-form .cxnm-btn:hover, button.cxnm-btn:hover{background:#115e59}
.du-form .cxnm-btn:disabled{opacity:.7;cursor:wait}
.cxnm-msg{flex:1 1 100%;margin:0;font-size:14px;color:#9a3412}
.cxnm-note{flex:1 1 100%;margin:8px 0;padding:10px 12px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;font-size:14px;color:#78350f}
.cxnm-dc,.cxs-dc{display:inline-block;font:600 12px/1.2 system-ui,sans-serif;color:#065f46;background:#ecfdf5;border-radius:999px;padding:2px 8px;margin:2px 0 4px;white-space:nowrap}
.cxnm-pill{display:inline-flex;align-items:center;gap:4px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;border-radius:999px;padding:6px 8px 6px 12px;font:600 14px/1.2 system-ui,sans-serif;max-width:100%}
.cxnm-pill button{border:0;background:transparent;color:#065f46;font-size:20px;line-height:1;cursor:pointer;min-width:32px;min-height:32px;border-radius:999px}
.cxnm-pill button:hover{background:#d1fae5}
form.cxs-bar button.cxs-me{display:inline-block!important}
</style>';
}

function cxnm_js() {
  $btn = '📍 Near me';
  $finding = '📍 Finding you…';
  $no_geo = 'Location is not available on this device. Type a city, suburb or postcode instead.';
  $denied = 'Location permission was not given. Type a city, suburb or postcode instead.';
  $fail = 'We could not get your location. Type a city, suburb or postcode instead.';
  $cfg = cxnm_cfg() ?: [];
  $rest = esc_url_raw(rest_url('cxnm/v1/revgeo'));
  $ajax = esc_url_raw(admin_url('admin-ajax.php'));
  return '<script id="cxnm-js">
(function(){
  var BTN=' . wp_json_encode($btn) . ', FINDING=' . wp_json_encode($finding) . ';
  var REST=' . wp_json_encode($rest) . ', AJAX=' . wp_json_encode($ajax) . ';
  var HOST=' . wp_json_encode(cxnm_host()) . ';
  var BOX="input[name=du_place], input[name=lus_loc], input[name=near], input.catx-near, input.catx-loc, input[name=where], #of-q, input.occ-where";
  var NEAR_BTNS=".cxnm-btn,.cxs-me,.cxa-me,.wme,.awtb-near,.lus-near,.ocme,.cx-near";
  function msg(el, t){
    var form=el && el.closest && el.closest("form");
    var m=form && form.querySelector(".cxnm-msg");
    if(!m){ m=document.querySelector(".cxnm-msg"); }
    if(!m && form){ m=document.createElement("p"); m.className="cxnm-msg"; m.setAttribute("role","status"); form.appendChild(m); }
    if(!m){ alert(t); return; }
    m.hidden=false; m.textContent=t;
  }
  function paramNames(){
    var latk="lat", lngk="lng";
    if(HOST==="localaus.xyz"){ latk="cx_lat"; lngk="cx_lng"; }
    else if(HOST==="localusa.app"){ latk="lus_lat"; lngk="lus_lng"; }
    else if(HOST==="openchildcare.org"){ latk="lat"; lngk="lon"; }
    return [latk,lngk];
  }
  function closestForm(b){
    return (b && b.form) || document.querySelector(".du-form, .lus-form, form.ocsr, form.search, form.mt-search, form.bt-search, form.tp-search, form.as-search, form.xp-step, form.awh-search, form.of-search, #occ-f, form.ez-bar, .ez-bar");
  }
  function copyFilters(u, form){
    if(!form) return;
    ["q","s","service","type","kind","cat","r"].forEach(function(k){
      var el=form.querySelector("[name=\""+k+"\"]");
      if(!el || el.disabled) return;
      var v=(el.value||"").trim();
      if(v) u.searchParams.set(k, v);
    });
  }
  function setBoxes(label){
    if(!label) return;
    document.querySelectorAll(BOX).forEach(function(el){
      // of-q is a place box on the finder; fill it with the suburb after GPS
      el.value=label;
      el.classList.add("cxnm-filled");
    });
    document.querySelectorAll(".du-form, .lus-form, form.ocsr, #occ-f, form.of-search, form.search").forEach(function(form){
      var p=form.querySelector(".cxnm-pill");
      if(!p){
        p=document.createElement("span");
        p.className="cxnm-pill";
        p.setAttribute("role","status");
        var after=form.querySelector(BOX) || form.querySelector(".cxnm-btn") || form.lastElementChild;
        if(after && after.parentNode) after.parentNode.insertBefore(p, after.nextSibling);
        else form.appendChild(p);
      }
      var text=(label.indexOf("Near ")===0?label:("Near "+label));
      p.innerHTML="";
      p.appendChild(document.createTextNode(text+" "));
      var x=document.createElement("button");
      x.type="button"; x.className="cxnm-clear"; x.setAttribute("aria-label","Clear location"); x.textContent="×";
      x.addEventListener("click", function(){
        var u=new URL(location.href);
        ["lat","lng","lon","cx_lat","cx_lng","lus_lat","lus_lng","sort","near_label"].forEach(function(k){ u.searchParams.delete(k); });
        location.href=u.toString();
      });
      p.appendChild(x);
    });
  }
  function lookup(lat,lng,cb){
    var url=REST+(REST.indexOf("?")>=0?"&":"?")+"lat="+encodeURIComponent(lat)+"&lng="+encodeURIComponent(lng);
    function ok(j){ cb((j && j.label) ? j.label : "Near your location"); }
    fetch(url,{credentials:"same-origin"}).then(function(r){return r.json();}).then(ok).catch(function(){
      var a=AJAX+"?action=cxnm_revgeo&lat="+encodeURIComponent(lat)+"&lng="+encodeURIComponent(lng);
      fetch(a,{credentials:"same-origin"}).then(function(r){return r.json();}).then(ok).catch(function(){ cb("Near your location"); });
    });
  }
  function go(b){
    var form=closestForm(b);
    var m=form && form.querySelector(".cxnm-msg");
    if(m){ m.hidden=true; m.textContent=""; }
    if(!navigator.geolocation){ msg(b,' . wp_json_encode($no_geo) . '); return; }
    if(b){ b.disabled=true; b.setAttribute("aria-busy","true"); if(b.tagName==="BUTTON"||b.classList.contains("cxnm-btn")||b.classList.contains("cxs-me")||b.classList.contains("cxa-me")) b.textContent=FINDING; }
    navigator.geolocation.getCurrentPosition(function(p){
      var lat=p.coords.latitude, lng=p.coords.longitude;
      lookup(lat,lng,function(label){ setBoxes(label); });
      var kn=paramNames(), latk=kn[0], lngk=kn[1];
      if(HOST==="localusa.app" && form && form.lus_lat){
        form.lus_lat.disabled=form.lus_lng.disabled=false;
        form.lus_lat.value=lat.toFixed(4); form.lus_lng.value=lng.toFixed(4);
        if(form.lus_loc) form.lus_loc.value="";
        form.submit(); return;
      }
      if(HOST==="opencare.help" && form){
        if(form.lat) form.lat.value=lat.toFixed(4);
        if(form.lng) form.lng.value=lng.toFixed(4);
        if(form.sort) form.sort.value="near";
        form.submit(); return;
      }
      var u=new URL(location.href);
      if(HOST==="findacarer.app"){
        var country=null;
        if(lat>49 && lat<61 && lng>-8 && lng<2) country="united-kingdom";
        else if(lat>-44 && lat<-10 && lng>113 && lng<154) country="australia";
        var mm=u.pathname.match(/^\/find\/([a-z0-9-]+)(?:\/([a-z0-9-]+))?(?:\/[a-z0-9-]*)?/i);
        var typ="all";
        if(mm && mm[2] && mm[2]!=="all") typ=mm[2];
        if(!country && mm) country=mm[1];
        if(!country) country="australia";
        u.pathname="/find/"+country+"/"+typ+"/";
      }
      if(HOST==="australiaweb.net" && !/\/places\//.test(u.pathname)){
        u.pathname="/places/";
      }
      copyFilters(u, form);
      u.searchParams.set(latk, lat.toFixed(4));
      u.searchParams.set(lngk, lng.toFixed(4));
      u.searchParams.set("sort","near");
      ["du_place","city","town","state","pg","near","country","in_loc","lus_loc"].forEach(function(k){ u.searchParams.delete(k); });
      location.href=u.toString();
    }, function(err){
      if(b){ b.disabled=false; b.removeAttribute("aria-busy"); if(b.tagName==="BUTTON") b.textContent=BTN; }
      msg(b, (err && err.code===1) ? ' . wp_json_encode($denied) . ' : ' . wp_json_encode($fail) . ');
    }, {timeout:10000, maximumAge:600000, enableHighAccuracy:false});
  }
  document.addEventListener("click", function(e){
    var b=e.target.closest(NEAR_BTNS);
    if(!b) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    go(b);
  }, true);
  if(window.cxaMe) window.cxaMe=function(b){ go(b); };
  if(window.cxsMe) window.cxsMe=function(b){ go(b); };
  if(window.awtbNear) window.awtbNear=function(b){ go(b); };
  // Keep keyword + lat/lng when the Search button is used again
  document.querySelectorAll(".du-form, .lus-form, form.ocsr").forEach(function(form){
    form.addEventListener("submit", function(){
      var kn=paramNames();
      var latEl=form.querySelector("[name=\""+kn[0]+"\"]");
      var q=form.querySelector("[name=q], [name=s]");
      var u=null;
      // If hidden lat is present, drop du_place so the suburb label is not used as a filter
      if(latEl && latEl.value){
        var dp=form.querySelector("[name=du_place]");
        if(dp) dp.disabled=true;
      }
    });
  });
  // Fill boxes if this page already has coordinates (and wrap geolocation for AJAX apps)
  var o=new URL(location.href);
  var kn=paramNames();
  if(o.searchParams.get(kn[0]) && o.searchParams.get(kn[1])){
    var lab=' . wp_json_encode(cxnm_is_geo_url() ? cxnm_label() : '') . ';
    if(lab) setBoxes(lab);
  }
  if(navigator.geolocation && !navigator.geolocation._cxnm){
    var _gcp=navigator.geolocation.getCurrentPosition.bind(navigator.geolocation);
    navigator.geolocation.getCurrentPosition=function(success, err, opt){
      return _gcp(function(p){
        lookup(p.coords.latitude, p.coords.longitude, function(label){
          setBoxes(label);
          if(typeof success==="function") success(p);
          setTimeout(function(){ setBoxes(label); }, 0);
        });
      }, err, opt);
    };
    navigator.geolocation._cxnm=1;
  }
})();
</script>';
}

function cxnm_button_html() {
  return '<button type="button" class="cxnm-btn" aria-label="Use my location to show the closest listings first">📍 Near me</button><p class="cxnm-msg" role="status" hidden></p>';
}

function cxnm_hidden_geo($form_html) {
  $o = cxnm_origin();
  if (!$o) return $form_html;
  $latk = $o[2];
  $lngk = $o[3];
  if (strpos($form_html, 'name="' . $latk . '"') !== false) return $form_html;
  $h = '<input type="hidden" name="' . esc_attr($latk) . '" value="' . esc_attr(sprintf('%.4f', $o[0])) . '">';
  $h .= '<input type="hidden" name="' . esc_attr($lngk) . '" value="' . esc_attr(sprintf('%.4f', $o[1])) . '">';
  if (strpos($form_html, 'name="sort"') === false) $h .= '<input type="hidden" name="sort" value="near">';
  return preg_replace('~(<form[^>]*class="[^"]*(?:du-form|lus-form|ocsr)[^"]*"[^>]*>)~', '$1' . $h, $form_html, 1);
}

function cxnm_inject_html($h) {
  if (!is_string($h) || $h === '') return $h;
  if (cxnm_is_geo_url()) {
    $h = preg_replace('~<meta\s+name=["\']robots["\']\s+content=["\'](?![^"\']*noindex)[^"\']*\bindex\b[^"\']*["\']\s*/?>~i', '', $h);
  }
  $cfg = cxnm_cfg();
  $mode = $cfg['mode'] ?? '';
  if (in_array($mode, ['full', 'button', 'assist'], true)) {
    if (strpos($h, 'id="cxnm-css"') === false) {
      $h = str_replace('</head>', cxnm_css() . '</head>', $h);
    }
    if (strpos($h, 'id="cxnm-js"') === false && stripos($h, '</body>') !== false) {
      $h = preg_replace('~</body>~i', cxnm_js() . '</body>', $h, 1);
    }
  }
  if (in_array($mode, ['full', 'button'], true) && strpos($h, 'class="cxnm-btn"') === false) {
    $btn = cxnm_button_html();
    $n = 0;
    $h = preg_replace('~(<label>[^<]*<input name="du_place"[^>]*>\s*</label>)~', '$1' . $btn, $h, 1, $n);
    if (!$n) {
      $h = preg_replace('~(<form class="du-form"[^>]*>.*?)(<button type="submit">Search</button>)~s', '$1' . $btn . '$2', $h, 1);
    }
  }
  if (cxnm_is_geo_url()) {
    $label = cxnm_label();
    if ($label !== '') {
      $h = preg_replace_callback(
        '~(<input\b[^>]*name="(?:du_place|lus_loc|near|where)"[^>]*)>~i',
        function ($m) use ($label) {
          $tag = $m[1];
          if (preg_match('~\svalue="[^"]*"~', $tag)) {
            $tag = preg_replace('~\svalue="[^"]*"~', ' value="' . esc_attr($label) . '"', $tag, 1);
          } else {
            $tag .= ' value="' . esc_attr($label) . '"';
          }
          return $tag . '>';
        },
        $h
      );
    }
    $h = cxnm_hidden_geo($h);
    $fb = $GLOBALS['cxnm_kw_fallback'] ?? '';
    if ($fb !== '') {
      $note = '<p class="cxnm-note" role="status">No listings matching “' . esc_html($fb) . '” found within 50 km, showing all nearby.</p>';
      if (strpos($h, 'class="cxnm-note"') === false) {
        $h = preg_replace('~(<p class="(?:mt|bt|tp|as|fc)[^"]*">[^<]*found.*?</p>)~', $note . '$1', $h, 1, $n);
        if (!$n) {
          $h = preg_replace('~(<form class="du-form".*?</form>)~s', '$1' . $note, $h, 1);
        }
      }
    }
  }
  $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', '/');
  $let_cxs = function_exists('cxs_k') && cxs_k() && $path === 'find';
  if (!$let_cxs && !empty($GLOBALS['cxnm_d'])) {
    foreach ($GLOBALS['cxnm_d'] as $u => $km) {
      $chip = '<span class="cxnm-dc">' . esc_html(cxnm_fmt($km)) . '</span>';
      $href = 'href="' . esc_url($u) . '">';
      if (strpos($h, $href) !== false && strpos($h, $href . '<span class="cxnm-dc">') === false && strpos($h, $href . '<span class="cxs-dc">') === false) {
        $h = str_replace($href, $href . $chip, $h);
      }
    }
  }
  return $h;
}

function cxnm_page_ok() {
  if (cxnm_is_geo_url()) return true;
  $p = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
  if ($p === '/' || $p === '') return true;
  return (bool) preg_match('~/(find|places|search|search-result|childcare|find-a-church|eat|in/)(/|$)|/$~', $p);
}

add_action('template_redirect', function () {
  $cfg = cxnm_cfg();
  if (!$cfg || is_admin()) return;
  $mode = $cfg['mode'] ?? '';
  if (!in_array($mode, ['full', 'button', 'assist'], true) && !cxnm_is_geo_url()) return;
  if (!in_array($mode, ['full', 'button'], true) && !cxnm_page_ok()) return;
  ob_start('cxnm_inject_html');
}, 0); // run after other buffers so we can fill late-injected city boxes
