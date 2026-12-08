<?php
/* catx-findfix (ux-20261203, t4079u/t4080u): friendlier directory search.
   1) Typo-forgiving keyword search: unknown words are matched to the nearest word in this
      site's own listing titles / categories / places (dictionary files built offline by
      /root/catx-findfix/build.php). "open now" typed in the box turns on the Open now filter.
      A trailing suburb/city name moves into the place box where the site has one.
   2) "Open now" filter chip on result pages (listings with parsed opening hours only).
   3) Single listing: big tap-to-call button + open/closed status (computed in the visitor's
      browser from the listing's hours, so cached pages stay correct).
   Undo: /root/bk/<site>-20261203/UNDO.sh (removes this file + dictionary + table).
*/
if (!defined('ABSPATH')) exit;

function cxff_host() { return preg_replace('/^www\./', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? parse_url(get_option('home'), PHP_URL_HOST)))); }
function cxff_cfg() {
  static $c = null; if ($c !== null) return $c;
  $m = [
    'beautytherapy.app'    => ['pt'=>'bt_listing','kw'=>'q','place'=>'near','paths'=>['/find/'],'phone'=>['_bt_phone'],'hours'=>['_bt_hours'],'ll'=>['_bt_lat','_bt_lon'],'tz'=>'Australia/Melbourne','anchor'=>'.bt-grid,form.bt-search','page'=>['pg']],
    'massagetherapy.place' => ['pt'=>'mt_listing','kw'=>'q','place'=>'near','paths'=>['/find/'],'phone'=>['_mt_phone'],'hours'=>['_mt_hours'],'ll'=>['_mt_lat','_mt_lon'],'tz'=>'Australia/Melbourne','anchor'=>'.mt-grid,form.mt-search','page'=>['pg']],
    'therapies.place'      => ['pt'=>'tp_listing','kw'=>'q','place'=>'near','paths'=>['/find/'],'phone'=>['_tp_phone'],'hours'=>['_tp_hours'],'ll'=>['_tp_lat','_tp_lon'],'tz'=>'Australia/Melbourne','anchor'=>'.tp-grid,form.tp-search','page'=>['pg']],
    'ausstay.app'          => ['pt'=>'ast_listing','kw'=>'q','place'=>'','paths'=>['/find/'],'phone'=>['_ast_phone'],'hours'=>['_cxe_hours'],'ll'=>['_ast_lat','_ast_lon'],'tz'=>'Australia/Melbourne','cc'=>'AU','anchor'=>'.as-grid,form.as-search','page'=>['pg']],
    'localaus.xyz'         => ['pt'=>'at_biz_dir','kw'=>'q','place'=>'','paths'=>['/search-result/'],'phone'=>['_phone'],'hours'=>['_opening_hours','_cxe_hours'],'ll'=>['_manual_lat','_manual_lng'],'tz'=>'Australia/Melbourne','cc'=>'AU','anchor'=>'#cxs-results,.directorist-archive-contents','page'=>['paged','pg']],
    'localusa.app'         => ['pt'=>'at_biz_dir','kw'=>'q','place'=>'','paths'=>['/search-result/'],'phone'=>['_phone'],'hours'=>['_opening_hours','_cxe_hours'],'ll'=>['_manual_lat','_manual_lng'],'tz'=>'America/New_York','cc'=>'US','anchor'=>'#cxs-results,.directorist-archive-contents','page'=>['paged','pg']],
    'australiaweb.net'     => ['pt'=>'aw_place','kw'=>'s','place'=>'','paths'=>['/'],'phone'=>['_aw_phone'],'hours'=>['_cxe_hours'],'ll'=>['_aw_lat','_aw_lng'],'tz'=>'Australia/Melbourne','cc'=>'','anchor'=>'h1.page-title','page'=>['paged']],
  ];
  $c = $m[cxff_host()] ?? false;
  if ($c) { $c['dir'] = WP_CONTENT_DIR . '/uploads/catx-findfix'; }
  return $c;
}
function cxff_off() { return file_exists(WP_CONTENT_DIR . '/uploads/catx-findfix/OFF'); }

/* ---------- opening hours parser (OSM style + common free text) -> list of [start,end) minutes of week, Mon 00:00 = 0 ---------- */
function cxff_parse_hours($raw) {
  $s = trim((string) $raw); if ($s === '' || strlen($s) > 400) return null;
  $s = preg_replace('/"[^"]*"/u', ' ', $s);
  $s = str_replace(['–','—','−','‒'], '-', $s);
  $l = strtolower($s);
  if (preg_match('/\b(jan|feb|mar|apr|may|jun|jul|aug|sep|sept|oct|nov|dec|january|february|march|april|june|july|august|september|october|november|december|week|sunrise|sunset|dawn|dusk|easter|school)\b/', $l)) return null;
  if (preg_match('#^\s*(24\s*/\s*7|open 24 hours|24 hours)\s*;?\s*$#', $l)) return [[0, 10080]];
  $dm = ['monday'=>'mo','tuesday'=>'tu','wednesday'=>'we','thursday'=>'th','friday'=>'fr','saturday'=>'sa','sunday'=>'su','mon'=>'mo','tue'=>'tu','tues'=>'tu','wed'=>'we','thu'=>'th','thur'=>'th','thurs'=>'th','fri'=>'fr','sat'=>'sa','sun'=>'su'];
  $l = preg_replace_callback('/\b(monday|tuesday|wednesday|thursday|friday|saturday|sunday|tues|thurs|thur|mon|tue|wed|thu|fri|sat|sun)\b\.?/', function ($m) use ($dm) { return $dm[$m[1]]; }, $l);
  $l = preg_replace('/\s+to\s+/', '-', $l);
  $l = preg_replace_callback('/\b(\d{1,2})(?:[:.](\d{2}))?\s*(a\.?m\.?|p\.?m\.?)(?![a-z])/', function ($m) { $h = (int) $m[1]; $mi = ($m[2] ?? '') === '' ? '00' : $m[2]; $ap = $m[3][0]; if ($ap === 'p' && $h < 12) $h += 12; if ($ap === 'a' && $h == 12) $h = 0; return sprintf('%02d:%s', $h, $mi); }, $l);
  $l = preg_replace('/\b(\d{1,2})\.(\d{2})\b/', '$1:$2', $l);
  $l = preg_replace('/\s*-\s*/', '-', $l);
  $l = str_replace('||', ';', $l);
  $D = '(?:mo|tu|we|th|fr|sa|su|ph)';
  $l = preg_replace('/,\s*(?=' . $D . '\b)/', ';', $l);
  $rules = array_values(array_filter(array_map('trim', explode(';', $l)), 'strlen'));
  if (!$rules) return null;
  $idx = ['mo'=>0,'tu'=>1,'we'=>2,'th'=>3,'fr'=>4,'sa'=>5,'su'=>6];
  $week = array_fill(0, 7, null); $carry = []; $any = false;
  foreach ($rules as $r) {
    if (!preg_match('/^((?:' . $D . '(?:-' . $D . ')?[\s,]*)*)(.*)$/', $r, $m)) continue;
    $dp = trim($m[1]); $rest = trim($m[2]);
    $days = [];
    if ($dp !== '') {
      foreach (preg_split('/[\s,]+/', $dp) as $tok) {
        if ($tok === '' || $tok === 'ph') continue;
        if (strpos($tok, '-') !== false) { list($a, $b) = explode('-', $tok, 2); if (!isset($idx[$a], $idx[$b])) continue; $i = $idx[$a]; for ($k = 0; $k < 7; $k++) { $days[] = $i; if ($i == $idx[$b]) break; $i = ($i + 1) % 7; } }
        elseif (isset($idx[$tok])) $days[] = $idx[$tok];
      }
      if (!$days && strpos($dp, 'ph') !== false) { $carry = []; continue; } // public-holiday-only rule
    }
    if ($rest === '' && $dp !== '') { $carry = array_merge($carry, $days); continue; }
    if ($carry) { $days = array_merge($carry, $days); $carry = []; }
    if (!$days) $days = [0,1,2,3,4,5,6];
    $days = array_unique($days);
    if (preg_match('/^(off|closed|close|geschlossen|fermé|ferme|chiuso|cerrado)\b/', $rest)) { foreach ($days as $d) $week[$d] = []; $any = true; continue; }
    if (preg_match('#^24\s*/\s*7#', $rest)) { foreach ($days as $d) $week[$d] = [[0, 1440]]; $any = true; continue; }
    if (!preg_match_all('/(\d{1,2}):(\d{2})-(\d{1,2}):(\d{2})/', $rest, $tm, PREG_SET_ORDER)) continue;
    $iv = [];
    foreach ($tm as $t) {
      $a = (int) $t[1] * 60 + (int) $t[2]; $b = (int) $t[3] * 60 + (int) $t[4];
      if ($a > 1440 || $b > 2880 || (int) $t[2] > 59 || (int) $t[4] > 59) continue;
      if ($b <= $a) $b += 1440;
      if ($b - $a < 15) continue;
      $iv[] = [$a, $b];
    }
    if (!$iv) continue;
    foreach ($days as $d) $week[$d] = $iv;
    $any = true;
  }
  if (!$any) return null;
  $out = [];
  foreach ($week as $d => $iv) { if (!$iv) continue; foreach ($iv as $p) { $s0 = $d * 1440 + $p[0]; $e0 = $d * 1440 + $p[1]; if ($e0 > 10080) { $out[] = [$s0, 10080]; $out[] = [0, $e0 - 10080]; } else $out[] = [$s0, $e0]; } }
  if (!$out) return null;
  usort($out, function ($x, $y) { return $x[0] <=> $y[0]; });
  return $out;
}

/* nearest IANA zone for a coordinate (optionally limited to one country) */
function cxff_tz_for($lat, $lng, $cc = '', $def = 'UTC') {
  static $Z = []; static $memo = [];
  if ($lat === null || $lng === null || ($lat == 0 && $lng == 0)) return $def;
  $key = $cc . '|' . round($lat, 1) . '|' . round($lng, 1);
  if (isset($memo[$key])) return $memo[$key];
  if (!isset($Z[$cc])) {
    $Z[$cc] = [];
    $ids = $cc ? DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $cc) : DateTimeZone::listIdentifiers();
    foreach ($ids as $id) { $loc = (new DateTimeZone($id))->getLocation(); if (!$loc || $loc['country_code'] === '??') continue; $Z[$cc][] = [$id, $loc['latitude'], $loc['longitude']]; }
  }
  $best = $def; $bd = INF; $cl = cos(deg2rad($lat));
  foreach ($Z[$cc] as $z) { $dy = $z[1] - $lat; $dx = ($z[2] - $lng) * $cl; if ($dx > 180) $dx -= 360; $d = $dy * $dy + $dx * $dx; if ($d < $bd) { $bd = $d; $best = $z[0]; } }
  if (count($memo) > 50000) $memo = [];
  return $memo[$key] = $best;
}
function cxff_has_geo() {
  static $h = null; if ($h !== null) return $h; global $wpdb;
  $h = wp_cache_get('cxff_geo_' . get_current_blog_id(), 'cxff');
  if ($h === false) { $h = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $wpdb->prefix . 'catx_geo')) ? 'y' : 'n'; wp_cache_set('cxff_geo_' . get_current_blog_id(), $h, 'cxff', DAY_IN_SECONDS); }
  return $h = ($h === 'y');
}
function cxff_ll($id) {
  global $wpdb; $c = cxff_cfg();
  $g = cxff_has_geo() ? $wpdb->get_row($wpdb->prepare("SELECT lat,lng FROM {$wpdb->prefix}catx_geo WHERE post_id=%d", $id)) : null;
  if ($g && ($g->lat != 0 || $g->lng != 0)) return [(float) $g->lat, (float) $g->lng];
  if (!empty($c['ll'])) { $a = get_post_meta($id, $c['ll'][0], true); $b = get_post_meta($id, $c['ll'][1], true); if (is_numeric($a) && is_numeric($b)) return [(float) $a, (float) $b]; }
  return null;
}
function cxff_now_mow($tz) { try { $d = new DateTime('now', new DateTimeZone($tz)); } catch (Exception $e) { $d = new DateTime('now'); } return ((int) $d->format('N') - 1) * 1440 + (int) $d->format('G') * 60 + (int) $d->format('i'); }

/* ---------- typo-forgiving query ---------- */
function cxff_dict_file($n) { $c = cxff_cfg(); return $c['dir'] . '/' . $n; }
function cxff_known() { static $k = null; if ($k === null) { $f = cxff_dict_file('known.txt'); $k = is_readable($f) ? file_get_contents($f) : ''; } return $k; }
function cxff_known_freq($w) { $k = cxff_known(); if ($k === '') return -1; $p = strpos($k, "\n" . $w . ' '); if ($p === false) return -1; $p += strlen($w) + 2; return (int) substr($k, $p, strpos($k, "\n", $p) - $p); }
function cxff_is_eng($w) { static $e = null; if ($e === null) { $f = cxff_dict_file('eng.txt'); $e = is_readable($f) ? file_get_contents($f) : ''; } if ($e === '') return false; if (strpos($e, "\n" . $w . "\n") !== false) return true; foreach (['s', 'es', 'ing', 'ed', 'er', 'ers'] as $x) { $n = strlen($x); if (strlen($w) > $n + 2 && substr($w, -$n) === $x && strpos($e, "\n" . substr($w, 0, -$n) . "\n") !== false) return true; } return false; }
function cxff_is_known($w) { return cxff_known_freq($w) >= 0; }
function cxff_is_prefix($w) { $k = cxff_known(); return strlen($w) >= 4 && strpos($k, "\n" . $w) !== false; }
function cxff_cands($len) { static $C = []; if (!isset($C[$len])) { $C[$len] = []; $f = cxff_dict_file('c' . $len . '.txt'); if (is_readable($f)) foreach (explode("\n", file_get_contents($f)) as $ln) { if ($ln === '') continue; $p = strrpos($ln, ' '); $C[$len][substr($ln, 0, $p)] = (int) substr($ln, $p + 1); } } return $C[$len]; }
function cxff_places() { static $P = null; if ($P === null) { $P = []; $f = cxff_dict_file('places.txt'); if (is_readable($f)) foreach (explode("\n", file_get_contents($f)) as $ln) { $t = explode("\t", $ln); if (count($t) >= 2) $P[$t[0]] = [$t[1], (int) ($t[2] ?? 0)]; } } return $P; }
function cxff_terms() { static $T = null; if ($T === null) { $f = cxff_dict_file('terms.txt'); $T = is_readable($f) ? file_get_contents($f) : ''; } return $T; }
function cxff_stop($w) {
  static $S = null;
  if ($S === null) $S = array_flip(explode(' ', 'near open now today me my the and for with from best good cheap top new local service services shop store place places centre center hours near-me nearby around area free kids child children family home mobile online club group help care support hire repair repairs cafe food bar pub hotel motel park beach cheap affordable quality professional private public available opening closed close late night day weekend weekends sunday saturday monday tuesday wednesday thursday friday walk walkin walk-in appointment appointments book booking same urgent emergency 24hr hour'));
  return isset($S[$w]);
}
function cxff_fix_word($w) {
  $L = strlen($w);
  if ($L < 4 || !preg_match('/^[a-z][a-z\'-]*$/', $w) || cxff_stop($w)) return $w;
  if (cxff_is_eng($w)) return $w;           // a real English word: never "corrected"
  $kf = cxff_known_freq($w);
  if ($kf < 0 && cxff_is_prefix($w)) return $w; // start of a real word (search matches it)
  $max = $L <= 6 ? 1 : 2;
  $need = $kf >= 0 ? max(20, 30 * max(1, $kf)) : 0; // a rare word that is itself in a few titles is only swapped for a far more common one
  $best = $w; $bd = 99; $bf = -1;
  for ($n = max(3, $L - $max); $n <= $L + $max; $n++) {
    foreach (cxff_cands($n) as $c => $f) {
      if ($c === $w || $f < $need || ($c[0] !== $w[0] && $L < 6)) continue;
      $d = levenshtein($w, $c);
      if ($n == $L && $d == 2) { // count one adjacent swap as one typo
        for ($i = 0; $i < $L - 1; $i++) if ($w[$i] !== $c[$i]) { if ($w[$i] === $c[$i + 1] && $w[$i + 1] === $c[$i] && substr($w, $i + 2) === substr($c, $i + 2)) $d = 1; break; }
      }
      if ($d > $max) continue;
      $fe = $f * (cxff_is_eng($c) ? 50 : 1); // same distance: a real English word wins
      if ($d < $bd || ($d == $bd && $fe > $bf)) { $bd = $d; $bf = $fe; $best = $c; }
    }
  }
  return $best;
}
function cxff_fix_query($q) {
  $q0 = trim(preg_replace('/\s+/u', ' ', (string) $q));
  $low = function_exists('mb_strtolower') ? mb_strtolower($q0) : strtolower($q0);
  $res = ['q' => $q0, 'open' => false, 'place' => '', 'changed' => false];
  if ($q0 === '' || strlen($q0) > 120) return $res;
  if (preg_match('/\b(open now|opened now|open right now|open today|currently open|open late tonight)\b/', $low)) {
    $res['open'] = true; $low = trim(preg_replace('/\b(open now|opened now|open right now|open today|currently open|open late tonight)\b/', ' ', $low)); $low = trim(preg_replace('/\s+/', ' ', $low));
  }
  $ck = 'cxff6_' . md5(cxff_host() . '|' . $low);
  $hit = wp_cache_get($ck, 'cxff');
  if (is_array($hit)) { $hit['fixed'] = $hit['changed']; $hit['open'] = $res['open']; $hit['changed'] = $hit['changed'] || $res['open']; if ($res['open'] && !$hit['fixed']) $hit['q'] = $low; return $hit; }
  $toks = $low === '' ? [] : explode(' ', $low);
  $fixed = []; $chg = false;
  foreach ($toks as $t) { $tt = trim($t, ".,!?;:()\"'"); $f = cxff_fix_word($tt); if ($f !== $tt) $chg = true; $fixed[] = $f; }
  $place = '';
  $cfg = cxff_cfg();
  if (!empty($cfg['place']) && count($fixed) >= 1) {
    $P = cxff_places(); $T = cxff_terms();
    for ($n = min(3, count($fixed)); $n >= 1 && $place === ''; $n--) {
      $tail = implode(' ', array_slice($fixed, -$n)); $head = array_slice($fixed, 0, count($fixed) - $n);
      if (!isset($P[$tail])) continue;
      $prep = $head && in_array(end($head), ['in', 'near', 'at', 'around'], true);
      $isTerm = $T !== '' && strpos($T, "\n" . $tail . "\n") !== false;
      if ($isTerm && !$prep) continue;
      if (!$prep && $n == 1) { // a lone word like "park" or "beach": only when it is far more a place than a title word
        $tf = max(0, cxff_known_freq($tail));
        if ($P[$tail][1] < 5 || $P[$tail][1] < 0.5 * $tf) continue;
      }
      if ($prep) array_pop($head);
      $place = $P[$tail][0]; $fixed = $head;
    }
  }
  $nq = implode(' ', $fixed);
  $res2 = ['q' => ($chg || $place !== '' || $res['open']) ? $nq : $q0, 'open' => $res['open'], 'place' => $place, 'changed' => ($chg || $place !== '' || $res['open']), 'fixed' => ($chg || $place !== '')];
  $store = $res2; $store['open'] = false; $store['changed'] = ($chg || $place !== ''); if (!$store['changed']) $store['q'] = $low === $q0 ? $q0 : $low;
  wp_cache_set($ck, $store, 'cxff', DAY_IN_SECONDS);
  if (!$res2['changed']) $res2['q'] = $q0;
  return $res2;
}
function cxff_on_search_path() {
  $c = cxff_cfg(); if (!$c) return false;
  $p = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  foreach ($c['paths'] as $x) { if ($x === '/' ? ($p === '/' || preg_match('#^/page/\d+/?$#', $p)) : strpos($p, $x) === 0) return true; }
  return false;
}
$GLOBALS['cxff_note'] = null;
/* localusa: the Near me button sends lus_lat/lus_lng, but the distance chips (zz-catx-near-sort) read cx_lat/cx_lng: mirror them */
if (cxff_host() === 'localusa.app' && isset($_GET['lus_lat'], $_GET['lus_lng']) && !isset($_GET['cx_lat']) && is_numeric($_GET['lus_lat']) && is_numeric($_GET['lus_lng']) && !is_admin()) {
  $_GET['cx_lat'] = $_GET['lus_lat']; $_GET['cx_lng'] = $_GET['lus_lng']; if (!isset($_GET['sort'])) $_GET['sort'] = 'near';
}
(function () {
  $c = cxff_cfg();
  if (!$c || cxff_off() || is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || (defined('REST_REQUEST')) || PHP_SAPI === 'cli') return;
  if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || !cxff_on_search_path()) return;
  $kw = $c['kw'];
  if (!isset($_GET[$kw]) || is_array($_GET[$kw]) || !empty($_GET['cxexact'])) return;
  $orig = trim((string) $_GET[$kw]); if ($orig === '') return; // mu-plugins run before wp_magic_quotes(): raw value
  $r = cxff_fix_query($orig);
  if (!$r['changed']) return;
  $_GET[$kw] = $r['q'];
  if ($r['open'] && !empty($c['hours'])) $_GET['open_now'] = '1';
  if ($r['place'] !== '' && !empty($c['place']) && trim((string) ($_GET[$c['place']] ?? '')) === '') $_GET[$c['place']] = $r['place'];
  else if ($r['place'] !== '') $_GET[$kw] = trim($r['q'] . ' ' . $r['place']);
  if (!empty($r['fixed'])) $GLOBALS['cxff_note'] = ['orig' => $orig, 'q' => $_GET[$kw], 'place' => $r['place'], 'open' => $r['open']];
})();

/* ---------- Open now filter ---------- */
function cxff_open_on() { $c = cxff_cfg(); return $c && !empty($c['hours']) && !cxff_off() && !is_admin() && !empty($_GET['open_now']) && cxff_table_ok(); }
function cxff_table() { global $wpdb; return $wpdb->prefix . 'catx_open'; }
function cxff_table_ok() { static $ok = null; if ($ok === null) { $ok = file_exists(cxff_cfg()['dir'] . '/open.ok'); } return $ok; }
function cxff_open_sql() {
  global $wpdb; $t = cxff_table();
  $zones = wp_cache_get('cxff_zones_' . get_current_blog_id(), 'cxff');
  if (!is_array($zones)) { $zones = $wpdb->get_col("SELECT DISTINCT tz FROM $t"); wp_cache_set('cxff_zones_' . get_current_blog_id(), $zones, 'cxff', 3600); }
  if (!$zones) return '0=1';
  $or = [];
  foreach ($zones as $z) { $m = cxff_now_mow($z); $or[] = $wpdb->prepare('(tz=%s AND s<=%d AND e>%d)', $z, $m, $m); }
  return "SELECT post_id FROM $t WHERE " . implode(' OR ', $or);
}
add_filter('posts_where', function ($where, $q) {
  if (!cxff_open_on() || !($q instanceof WP_Query)) return $where;
  $c = cxff_cfg(); $pt = (array) $q->get('post_type');
  $mine = in_array($c['pt'], $pt, true) || ($q->is_main_query() && $q->is_search() && $c['kw'] === 's');
  if (!$mine || $q->get('cxff_skip')) return $where;
  global $wpdb;
  return $where . " AND {$wpdb->posts}.ID IN (" . cxff_open_sql() . ")";
}, 50, 2);
add_action('send_headers', function () { if (!empty($_GET['open_now']) && cxff_cfg()) { header('Cache-Control: private, no-store, max-age=0'); } });
add_filter('wp_robots', function ($r) { if (!empty($_GET['open_now']) && cxff_cfg()) { unset($r['index']); $r['noindex'] = true; $r['follow'] = true; } return $r; });

/* ---------- labels ---------- */
function cxff_t($k) {
  static $T = [
    'zh' => ['Open now'=>'营业中','Closed now'=>'已打烊','Call'=>'致电','closes'=>'营业至','opens'=>'开门','Showing results for'=>'已显示以下结果：','Search instead for'=>'仍搜索','Show all'=>'显示全部','Only places with listed hours that are open right now.'=>'仅显示列出营业时间且现在营业的地点。','Hours from listing info, please check before you go.'=>'营业时间来自商家信息，出发前请确认。'],
    'es' => ['Open now'=>'Abierto ahora','Closed now'=>'Cerrado ahora','Call'=>'Llamar','closes'=>'cierra','opens'=>'abre','Showing results for'=>'Mostrando resultados de','Search instead for'=>'Buscar en su lugar','Show all'=>'Ver todo','Only places with listed hours that are open right now.'=>'Solo lugares con horario publicado que están abiertos ahora.','Hours from listing info, please check before you go.'=>'Horario según el anuncio; confírmalo antes de ir.'],
    'vi' => ['Open now'=>'Đang mở cửa','Closed now'=>'Đã đóng cửa','Call'=>'Gọi','closes'=>'đóng lúc','opens'=>'mở lúc','Showing results for'=>'Hiển thị kết quả cho','Search instead for'=>'Tìm chính xác','Show all'=>'Xem tất cả','Only places with listed hours that are open right now.'=>'Chỉ những nơi có giờ mở cửa và đang mở.','Hours from listing info, please check before you go.'=>'Giờ lấy từ thông tin niêm yết, hãy kiểm tra trước khi đi.'],
    'fr' => ['Open now'=>'Ouvert maintenant','Closed now'=>'Fermé','Call'=>'Appeler','closes'=>'ferme à','opens'=>'ouvre','Showing results for'=>'Résultats pour','Search instead for'=>'Rechercher plutôt','Show all'=>'Tout afficher','Only places with listed hours that are open right now.'=>'Seulement les lieux avec horaires, ouverts maintenant.','Hours from listing info, please check before you go.'=>'Horaires indicatifs, vérifiez avant de partir.'],
    'it' => ['Open now'=>'Aperto ora','Closed now'=>'Chiuso ora','Call'=>'Chiama','closes'=>'chiude','opens'=>'apre','Showing results for'=>'Risultati per','Search instead for'=>'Cerca invece','Show all'=>'Mostra tutto','Only places with listed hours that are open right now.'=>'Solo luoghi con orari indicati e aperti ora.','Hours from listing info, please check before you go.'=>'Orari indicativi, verifica prima di andare.'],
    'el' => ['Open now'=>'Ανοιχτό τώρα','Closed now'=>'Κλειστό τώρα','Call'=>'Κλήση','closes'=>'κλείνει','opens'=>'ανοίγει','Showing results for'=>'Αποτελέσματα για','Search instead for'=>'Αναζήτηση για','Show all'=>'Όλα','Only places with listed hours that are open right now.'=>'Μόνο μέρη με ωράριο που είναι ανοιχτά τώρα.','Hours from listing info, please check before you go.'=>'Ωράριο από την καταχώριση, ελέγξτε πριν πάτε.'],
    'ar' => ['Open now'=>'مفتوح الآن','Closed now'=>'مغلق الآن','Call'=>'اتصال','closes'=>'يغلق','opens'=>'يفتح','Showing results for'=>'عرض نتائج','Search instead for'=>'ابحث بدلاً عن','Show all'=>'عرض الكل','Only places with listed hours that are open right now.'=>'الأماكن ذات المواعيد المفتوحة الآن فقط.','Hours from listing info, please check before you go.'=>'المواعيد من بيانات الإدراج، تحقق قبل الذهاب.'],
    'hi' => ['Open now'=>'अभी खुला','Closed now'=>'अभी बंद','Call'=>'कॉल करें','closes'=>'बंद होगा','opens'=>'खुलेगा','Showing results for'=>'इसके परिणाम','Search instead for'=>'इसके बजाय खोजें','Show all'=>'सभी दिखाएँ','Only places with listed hours that are open right now.'=>'केवल वे स्थान जो अभी खुले हैं।','Hours from listing info, please check before you go.'=>'समय सूची से है, जाने से पहले जाँच लें।'],
    'ko' => ['Open now'=>'영업 중','Closed now'=>'영업 종료','Call'=>'전화','closes'=>'종료','opens'=>'시작','Showing results for'=>'다음 검색 결과','Search instead for'=>'원래 검색어로 검색','Show all'=>'전체 보기','Only places with listed hours that are open right now.'=>'영업시간이 있고 지금 영업 중인 곳만.','Hours from listing info, please check before you go.'=>'영업시간은 등록 정보 기준이니 방문 전 확인하세요.'],
    'ja' => ['Open now'=>'営業中','Closed now'=>'営業時間外','Call'=>'電話する','closes'=>'閉店','opens'=>'開店','Showing results for'=>'次の検索結果','Search instead for'=>'元の語で検索','Show all'=>'すべて表示','Only places with listed hours that are open right now.'=>'営業時間が登録され、今営業中の場所のみ。','Hours from listing info, please check before you go.'=>'営業時間は掲載情報です。お出かけ前にご確認ください。'],
  ];
  $l = function_exists('fb_lang') ? fb_lang() : substr((string) determine_locale(), 0, 2);
  return $T[$l][$k] ?? $k;
}

/* ---------- result page bar (correction notice + Open now chip) ---------- */
add_action('wp_footer', function () {
  $c = cxff_cfg(); if (!$c || cxff_off() || is_admin() || !cxff_on_search_path()) return;
  $kw = $c['kw']; $hasq = isset($_GET[$kw]) || isset($_GET['near']) || isset($_GET['open_now']) || isset($_GET['in_loc']) || isset($_GET['lus_loc']) || isset($_GET['city']) || isset($_GET['service']) || isset($_GET['town']);
  if ($c['kw'] === 's' && !isset($_GET['s'])) return;
  if ($c['kw'] !== 's' && !$hasq && strpos((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), $c['paths'][0]) !== 0) return;
  $h = '';
  $n = $GLOBALS['cxff_note'];
  if ($n && strcasecmp($n['q'] . $n['place'], $n['orig']) !== 0) {
    $shown = trim($n['q'] . ($n['place'] !== '' && $c['place'] ? ' · ' . $n['place'] : ''));
    $raw = remove_query_arg([$c['place'] ?: 'cxnone', 'open_now'], add_query_arg([$kw => rawurlencode($n['orig']), 'cxexact' => '1']));
    if ($shown !== '' && strcasecmp(str_replace(' · ', ' ', $shown), $n['orig']) !== 0) {
      $h .= '<p class="cxff-note">' . esc_html(cxff_t('Showing results for')) . ' <b>' . esc_html($shown) . '</b>. <a href="' . esc_url($raw) . '" rel="nofollow">' . esc_html(cxff_t('Search instead for')) . ' “' . esc_html($n['orig']) . '”</a></p>';
    }
  }
  if (!empty($c['hours']) && cxff_table_ok()) {
    $on = !empty($_GET['open_now']);
    $strip = array_merge($c['page'], ['open_now']);
    $u = $on ? remove_query_arg($strip) : add_query_arg('open_now', '1', remove_query_arg($strip));
    if ($c['kw'] === 's') $u = preg_replace('#/page/\d+/#', '/', $u);
    $h .= '<p class="cxff-chips"><a class="cxff-chip' . ($on ? ' on' : '') . '" href="' . esc_url($u) . '" rel="nofollow">' . ($on ? '✓ ' : '') . '<span class="cxff-dot"></span>' . esc_html(cxff_t('Open now')) . '</a>' . ($on ? ' <a class="cxff-all" href="' . esc_url($u) . '" rel="nofollow">' . esc_html(cxff_t('Show all')) . '</a><span class="cxff-sub">' . esc_html(cxff_t('Only places with listed hours that are open right now.')) . '</span>' : '') . '</p>';
  }
  if ($h === '') return;
  echo '<template id="cxff-bar-t"><div class="cxff-bar">' . $h . '</div></template>';
  echo '<style>.cxff-bar{margin:10px 0 14px;font-size:15px;line-height:1.4}.cxff-note{margin:0 0 8px;padding:8px 12px;background:#fff8e1;border-radius:8px}.cxff-chips{margin:0;display:flex;flex-wrap:wrap;gap:8px;align-items:center}.cxff-chip{display:inline-flex;align-items:center;gap:6px;min-height:40px;padding:6px 16px;border:1.5px solid #2e7d32;border-radius:999px;color:#1b5e20;background:#fff;text-decoration:none;font-weight:600}.cxff-chip.on{background:#2e7d32;color:#fff}.cxff-dot{width:9px;height:9px;border-radius:50%;background:#43a047;display:inline-block}.cxff-chip.on .cxff-dot{background:#c8e6c9}.cxff-all{font-size:14px}.cxff-sub{flex-basis:100%;font-size:13px;color:#555}</style>';
  echo '<script>(function(){var t=document.getElementById("cxff-bar-t");if(!t)return;var n=t.content.firstElementChild.cloneNode(true),sel=' . wp_json_encode($c['anchor']) . '.split(","),a=null,i;for(i=0;i<sel.length&&!a;i++)a=document.querySelector(sel[i]);if(a){if(/^(FORM|H1|H2|H3)$/.test(a.tagName))a.parentNode.insertBefore(n,a.nextSibling);else a.parentNode.insertBefore(n,a);return}var m=document.querySelector("main h1,main")||document.body.firstElementChild;if(m.tagName==="H1")m.parentNode.insertBefore(n,m.nextSibling);else m.insertBefore(n,m.firstChild)})();</script>';
}, 20);

/* ---------- single listing: tap-to-call + open status ---------- */
add_action('wp_footer', function () {
  $c = cxff_cfg(); if (!$c || cxff_off() || !is_singular($c['pt'])) return;
  $id = get_queried_object_id(); if (!$id) return;
  $phone = '';
  foreach ($c['phone'] as $k) { $v = trim((string) get_post_meta($id, $k, true)); if ($v !== '') { $phone = $v; break; } }
  $phone = trim(preg_split('/\s*[;,|\/]\s*|\s+or\s+/i', $phone)[0] ?? '');
  $tel = preg_replace('/[^0-9+]/', '', $phone);
  if (strlen(ltrim($tel, '+')) < 6 || strlen($tel) > 16) { $tel = ''; }
  $iv = null; $tz = $c['tz'];
  foreach ($c['hours'] as $k) { $v = get_post_meta($id, $k, true); if (is_string($v) && $v !== '') { $iv = cxff_parse_hours($v); if ($iv) break; } }
  if ($iv) { $g = cxff_ll($id); if ($g) $tz = cxff_tz_for($g[0], $g[1], $c['cc'] ?? '', $c['tz']); }
  if ($tel === '' && !$iv) return;
  $L = ['open' => cxff_t('Open now'), 'closed' => cxff_t('Closed now'), 'closes' => cxff_t('closes'), 'opens' => cxff_t('opens'), 'call' => cxff_t('Call'), 'note' => cxff_t('Hours from listing info, please check before you go.')];
  echo '<template id="cxff-one-t"><div class="cxff-one">' . ($tel !== '' ? '<a class="cxff-call" href="tel:' . esc_attr($tel) . '" aria-label="' . esc_attr($L['call'] . ' ' . $phone) . '"><span aria-hidden="true">📞</span> ' . esc_html($L['call']) . ' <span class="cxff-num">' . esc_html($phone) . '</span></a>' : '') . ($iv ? '<span class="cxff-st" title="' . esc_attr($L['note']) . '"></span>' : '') . '</div></template>';
  echo '<style>.cxff-one{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:10px 0 16px}.cxff-call{display:inline-flex;align-items:center;gap:8px;min-height:48px;padding:10px 20px;border-radius:999px;background:#1565c0;color:#fff!important;font-weight:700;font-size:17px;text-decoration:none}.cxff-call:hover{background:#0d47a1}.cxff-num{font-weight:500;opacity:.92}.cxff-st{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;font-weight:600;font-size:15px}.cxff-st.o{background:#e8f5e9;color:#1b5e20}.cxff-st.c{background:#fbe9e7;color:#b71c1c}.cxff-st i{width:9px;height:9px;border-radius:50%;background:currentColor;display:inline-block}</style>';
  echo '<script>(function(){var t=document.getElementById("cxff-one-t");if(!t)return;var n=t.content.firstElementChild.cloneNode(true),h=document.querySelector("main h1, article h1, h1"),cb=n.querySelector(".cxff-call");if(cb){var ex=document.querySelectorAll("a[href^=\"tel:\"]"),k;for(k=0;k<ex.length;k++){var r=ex[k].getBoundingClientRect();if(r.width>0&&r.top+window.scrollY<1000){cb.remove();break}}}if(!n.children.length)return;if(h)h.parentNode.insertBefore(n,h.nextSibling);else document.body.insertBefore(n,document.body.firstChild);var st=n.querySelector(".cxff-st");if(!st)return;var iv=' . wp_json_encode($iv) . ',tz=' . wp_json_encode($tz) . ',L=' . wp_json_encode($L) . ';try{var p=new Intl.DateTimeFormat("en-GB",{timeZone:tz,weekday:"short",hour:"2-digit",minute:"2-digit",hourCycle:"h23"}).formatToParts(new Date()),o={};p.forEach(function(x){o[x.type]=x.value});var d={Mon:0,Tue:1,Wed:2,Thu:3,Fri:4,Sat:5,Sun:6}[o.weekday],m=d*1440+(+o.hour%24)*60+(+o.minute);}catch(e){return}var f=function(x){x=x%1440;var hh=Math.floor(x/60),mm=x%60,us=' . (($c['cc'] ?? '') === 'US' ? 'true' : 'false') . ';if(us){var ap=hh<12?"am":"pm",h12=hh%12||12;return h12+(mm?":"+("0"+mm).slice(-2):"")+ap}return("0"+hh).slice(-2)+":"+("0"+mm).slice(-2)};var DN=' . wp_json_encode(array_map(function ($i) { return date_i18n('D', strtotime('monday this week +' . $i . ' days')); }, range(0, 6))) . ';var cur=null,nx=null,best=1e9,i,a;for(i=0;i<iv.length;i++){a=iv[i];if(a[0]<=m&&m<a[1]){cur=a;break}var w=(a[0]-m+10080)%10080;if(w<best){best=w;nx=a}}if(cur){var e=cur[1];for(i=0;i<iv.length;i++){if(iv[i][0]===e%10080&&iv[i][1]>e%10080){e=e+(iv[i][1]-iv[i][0]);break}}st.className="cxff-st o";st.innerHTML="<i></i>"+L.open+(cur[1]-cur[0]>=10080?"":" · "+L.closes+" "+f(e))}else if(nx){st.className="cxff-st c";st.innerHTML="<i></i>"+L.closed+" · "+L.opens+" "+(Math.floor(nx[0]/1440)===d&&nx[0]>m?"":DN[Math.floor(nx[0]/1440)]+" ")+f(nx[0])}else st.remove()})();</script>';
}, 21);
