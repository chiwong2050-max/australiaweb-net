<?php
/* AusStay stays on /tourism-businesses/ + REST map. SQLite index (no 95MB unserialize on web).
   Undo: /root/bk/aw-feed-20261105/UNDO.sh */
if (!defined('ABSPATH')) exit;

function aw_as_bad($t) {
  return (bool) preg_match('/(\bescort\w*|\bsex\b|\bsexual\w*|\bsexy\b|topless|nude|naked|\badult\s+(service|fun|entertainment)|hookers?|prostitut\w*|brothel|porn\w*|xxx|onlyfans|fetish\w*|bdsm|massage\s+parlou?r|f+u+c+k\w*|bitcoin|crypto|western\s+union|wire\s+(the\s+)?(money|deposit)|gift\s*cards?|share\s*house|room\s+for\s+rent|flatmate|housemate|bond\s+required|long[\s-]term\s+(rental|lease))/iu', wp_strip_all_tags((string) $t));
}

function aw_as_priv() { return dirname(ABSPATH) . '/private'; }
function aw_as_sqlite_path() { return aw_as_priv() . '/aw-as-feed.sqlite'; }
function aw_as_summary_path() { return aw_as_priv() . '/aw-as-summary.json'; }

function aw_as_ro_db() {
  static $d = null;
  if ($d !== null) return $d;
  $f = aw_as_priv() . '/ausstay-ro.json';
  $c = @json_decode((string) @file_get_contents($f), true);
  if (!$c) { $d = false; return $d; }
  $d = new wpdb($c['u'], $c['p'], $c['db'], 'localhost');
  $d->suppress_errors(true);
  $d->pre = $c['pre'];
  if (!empty($d->error) || !$d->dbh) $d = false;
  return $d;
}

function aw_as_sqlite($write = false) {
  static $ro = null;
  $path = aw_as_sqlite_path();
  if (!is_readable($path)) return null;
  if ($write) {
    $db = new SQLite3($path, SQLITE3_OPEN_READWRITE);
  } else {
    if ($ro instanceof SQLite3) return $ro;
    $db = new SQLite3($path, SQLITE3_OPEN_READONLY);
    $db->busyTimeout(2000);
    $ro = $db;
  }
  return $db;
}

function aw_as_summary() {
  static $mem = null;
  if ($mem !== null) return $mem;
  $f = aw_as_summary_path();
  $j = @json_decode((string) @file_get_contents($f), true);
  if (is_array($j) && isset($j['total'])) return $mem = $j;
  $db = aw_as_sqlite();
  if (!$db) return $mem = ['total' => 0, 'by_state' => []];
  $total = (int) $db->querySingle('SELECT COUNT(*) FROM stays');
  $by = [];
  $q = $db->query('SELECT s, COUNT(*) c FROM stays GROUP BY s');
  while ($q && ($r = $q->fetchArray(SQLITE3_ASSOC))) $by[$r['s']] = (int) $r['c'];
  return $mem = ['total' => $total, 'by_state' => $by, 'updated' => @filemtime($f) ?: time()];
}

function aw_as_row_from_stmt($r) {
  return [
    't' => $r['t'], 'n' => $r['n'], 's' => $r['s'], 'w' => $r['w'],
    'y' => $r['y'], 'la' => (float) $r['la'], 'lo' => (float) $r['lo'], 'd' => $r['d'],
  ];
}

/** List stays for a state (or all), ordered by title. Never loads the full dataset. */
function aw_as_list($st = '', $limit = 12, $offset = 0) {
  $db = aw_as_sqlite();
  if (!$db) return [];
  $limit = max(1, min(500, (int) $limit));
  $offset = max(0, (int) $offset);
  if ($st !== '') {
    $stmt = $db->prepare('SELECT n,t,s,w,y,la,lo,d FROM stays WHERE s = :s ORDER BY t LIMIT :lim OFFSET :off');
    $stmt->bindValue(':s', $st, SQLITE3_TEXT);
  } else {
    $stmt = $db->prepare('SELECT n,t,s,w,y,la,lo,d FROM stays ORDER BY t LIMIT :lim OFFSET :off');
  }
  $stmt->bindValue(':lim', $limit, SQLITE3_INTEGER);
  $stmt->bindValue(':off', $offset, SQLITE3_INTEGER);
  $res = $stmt->execute();
  $o = [];
  while ($res && ($r = $res->fetchArray(SQLITE3_ASSOC))) $o[] = aw_as_row_from_stmt($r);
  return $o;
}

function aw_as_count($st = '') {
  $sum = aw_as_summary();
  if ($st === '') return (int) ($sum['total'] ?? 0);
  return (int) ($sum['by_state'][$st] ?? 0);
}

/** Nearby stays via bbox then haversine. Safe for place pages. */
function aw_as_near($la, $lo, $km = 60, $limit = 3) {
  $db = aw_as_sqlite();
  if (!$db || !$la || !$lo) return [];
  $km = max(1, min(200, (float) $km));
  $limit = max(1, min(20, (int) $limit));
  $dlat = $km / 111.0;
  $dlon = $km / max(20.0, 111.0 * cos(deg2rad($la)));
  $stmt = $db->prepare('SELECT n,t,s,w,y,la,lo,d FROM stays WHERE la BETWEEN :la1 AND :la2 AND lo BETWEEN :lo1 AND :lo2 LIMIT 800');
  $stmt->bindValue(':la1', $la - $dlat);
  $stmt->bindValue(':la2', $la + $dlat);
  $stmt->bindValue(':lo1', $lo - $dlon);
  $stmt->bindValue(':lo2', $lo + $dlon);
  $res = $stmt->execute();
  $o = [];
  while ($res && ($r = $res->fetchArray(SQLITE3_ASSOC))) {
    $x = aw_as_row_from_stmt($r);
    if (!$x['la'] || !$x['lo']) continue;
    $dl = deg2rad($x['la'] - $la);
    $dn = deg2rad($x['lo'] - $lo);
    $a = sin($dl / 2) ** 2 + cos(deg2rad($la)) * cos(deg2rad($x['la'])) * sin($dn / 2) ** 2;
    $x['km'] = 12742 * asin(min(1, sqrt($a)));
    if ($x['km'] <= $km) { unset($x['d']); $o[] = $x; }
  }
  usort($o, function ($a, $b) { return $a['km'] <=> $b['km']; });
  return array_slice($o, 0, $limit);
}

/** Map pins for one state (or world sample). Caps at 10k. */
function aw_as_map_pins($st = '', $cap = 10000) {
  $db = aw_as_sqlite();
  if (!$db) return [];
  $cap = max(1, min(10000, (int) $cap));
  if ($st !== '') {
    $stmt = $db->prepare('SELECT la,lo,t,y,w,s,n FROM stays WHERE s = :s AND la != 0 AND lo != 0 LIMIT :cap');
    $stmt->bindValue(':s', $st, SQLITE3_TEXT);
  } else {
    $stmt = $db->prepare('SELECT la,lo,t,y,w,s,n FROM stays WHERE la != 0 AND lo != 0 LIMIT :cap');
  }
  $stmt->bindValue(':cap', $cap, SQLITE3_INTEGER);
  $res = $stmt->execute();
  $o = [];
  while ($res && ($r = $res->fetchArray(SQLITE3_ASSOC))) {
    $o[] = [(float) $r['la'], (float) $r['lo'], $r['t'], $r['y'], implode(', ', array_filter([$r['w'], $r['s']])), $r['n']];
  }
  return $o;
}

/**
 * Full rebuild from AusStay MariaDB into SQLite + summary. WP-CLI / cron only.
 * Never called from a web request.
 */
function aw_as_rebuild() {
  if (!(defined('WP_CLI') && WP_CLI) && php_sapi_name() !== 'cli') {
    return new WP_Error('aw_as_web', 'Rebuild refused on web request');
  }
  $d = aw_as_ro_db();
  if (!$d) return new WP_Error('aw_as_db', 'AusStay read-only DB unavailable');
  $p = $d->pre;
  $rows = $d->get_results("SELECT p.ID,p.post_title t,p.post_name n,LEFT(p.post_content,400) c,
   (SELECT meta_value FROM {$p}postmeta WHERE post_id=p.ID AND meta_key='_ast_lat' LIMIT 1) la,
   (SELECT meta_value FROM {$p}postmeta WHERE post_id=p.ID AND meta_key='_ast_lon' LIMIT 1) lo,
   (SELECT meta_value FROM {$p}postmeta WHERE post_id=p.ID AND meta_key='_ast_state' LIMIT 1) st,
   (SELECT meta_value FROM {$p}postmeta WHERE post_id=p.ID AND meta_key='_ast_town' LIMIT 1) tw,
   (SELECT meta_value FROM {$p}postmeta WHERE post_id=p.ID AND meta_key='_ast_report_count' LIMIT 1) rc,
   (SELECT tm.name FROM {$p}term_relationships r JOIN {$p}term_taxonomy x ON x.term_taxonomy_id=r.term_taxonomy_id AND x.taxonomy='ast_type' JOIN {$p}terms tm ON tm.term_id=x.term_id WHERE r.object_id=p.ID LIMIT 1) ty,
   (SELECT tm.name FROM {$p}term_relationships r JOIN {$p}term_taxonomy x ON x.term_taxonomy_id=r.term_taxonomy_id AND x.taxonomy='ast_place' AND x.parent<>0 JOIN {$p}terms tm ON tm.term_id=x.term_id WHERE r.object_id=p.ID LIMIT 1) pl
   FROM {$p}posts p WHERE p.post_type='ast_listing' AND p.post_status='publish' AND p.post_password='' ORDER BY p.post_title", ARRAY_A);
  $priv = aw_as_priv();
  if (!is_dir($priv)) @mkdir($priv, 0755, true);
  $tmp = $priv . '/aw-as-feed.sqlite.tmp' . getmypid();
  @unlink($tmp);
  $db = new SQLite3($tmp);
  $db->exec('PRAGMA journal_mode=OFF; PRAGMA synchronous=OFF;');
  $db->exec('CREATE TABLE stays (id INTEGER PRIMARY KEY, n TEXT NOT NULL, t TEXT NOT NULL, s TEXT NOT NULL, w TEXT, y TEXT, la REAL, lo REAL, d TEXT)');
  $ins = $db->prepare('INSERT INTO stays(id,n,t,s,w,y,la,lo,d) VALUES(:id,:n,:t,:s,:w,:y,:la,:lo,:d)');
  $db->exec('BEGIN');
  $n = 0;
  $by = [];
  foreach ((array) $rows as $x) {
    if ((int) $x['rc'] > 0) continue;
    if (aw_as_bad($x['t'] . ' ' . $x['c'] . ' ' . $x['tw'])) continue;
    $town = trim((string) ($x['tw'] ?: $x['pl']));
    if (preg_match('/^\d/', $town)) $town = (string) $x['pl'];
    $s = strtoupper((string) $x['st']);
    $t = html_entity_decode($x['t'], ENT_QUOTES);
    $w = html_entity_decode($town, ENT_QUOTES);
    $y = html_entity_decode((string) $x['ty'], ENT_QUOTES);
    $d = wp_trim_words(wp_strip_all_tags(strip_shortcodes($x['c'])), 18, '…');
    $ins->bindValue(':id', (int) $x['ID'], SQLITE3_INTEGER);
    $ins->bindValue(':n', $x['n'], SQLITE3_TEXT);
    $ins->bindValue(':t', $t, SQLITE3_TEXT);
    $ins->bindValue(':s', $s, SQLITE3_TEXT);
    $ins->bindValue(':w', $w, SQLITE3_TEXT);
    $ins->bindValue(':y', $y, SQLITE3_TEXT);
    $ins->bindValue(':la', round((float) $x['la'], 5));
    $ins->bindValue(':lo', round((float) $x['lo'], 5));
    $ins->bindValue(':d', $d, SQLITE3_TEXT);
    $ins->execute();
    $ins->reset();
    $by[$s] = ($by[$s] ?? 0) + 1;
    $n++;
  }
  $db->exec('COMMIT');
  $db->exec('CREATE INDEX idx_s ON stays(s)');
  $db->exec('CREATE INDEX idx_latlon ON stays(la, lo)');
  $db->exec('CREATE INDEX idx_s_t ON stays(s, t)');
  $db->close();
  $final = aw_as_sqlite_path();
  if (!@rename($tmp, $final)) { @unlink($final); @rename($tmp, $final); }
  @chmod($final, 0644);
  $sum = ['total' => $n, 'by_state' => $by, 'updated' => time()];
  $stmp = aw_as_summary_path() . '.tmp' . getmypid();
  file_put_contents($stmp, json_encode($sum));
  @rename($stmp, aw_as_summary_path());
  @chmod(aw_as_summary_path(), 0644);
  return $sum;
}

/** BC: web must never load the old giant array. CLI rebuild path only. */
function aw_as_all() {
  if (defined('WP_CLI') && WP_CLI) {
    $r = aw_as_rebuild();
    if (is_wp_error($r)) return [];
    // Return a light count-only stub; callers should use aw_as_list / aw_as_near.
    return [];
  }
  return [];
}

add_filter('do_shortcode_tag', function ($out, $tag) {
  if ($tag !== 'aw_biz') return $out;
  $st = strtoupper(sanitize_key($_GET['state'] ?? ''));
  $cat = sanitize_key($_GET['cat'] ?? '');
  if ($cat !== '' && $cat !== 'accommodation') return $out;
  $n = aw_as_count($st);
  if (!$n) return $out;
  $out = preg_replace('#<p>No listings here yet\. <a href="([^"]+)">Be the first to list your business free</a>\.</p>#', '<p class="aw-as-lyb"><small><a href="$1">List your business free</a></small></p>', $out);
  $pg = max(1, min(10, (int) ($_GET['stays'] ?? 1)));
  $show_n = 12 * $pg;
  $show = aw_as_list($st, $show_n, 0);
  $h = '<section id="aw-stays" class="aw-stays"><h2>Places to stay from AusStay</h2><p class="aw-as-n">' . number_format($n) . ' stays' . ($st ? ' in ' . esc_html($st) : '') . ' listed on <a href="https://ausstay.app/" rel="noopener">AusStay</a>. Showing ' . count($show) . '.</p><p class="aw-as-tg" role="group" aria-label="View"><button type="button" data-v="list" aria-pressed="true">List</button><button type="button" data-v="map" aria-pressed="false">Map</button></p><div class="aw-as-map" hidden data-base="' . esc_url(content_url('mu-plugins/aw-map-assets/')) . '" data-src="' . esc_url(rest_url('aw/v1/stays') . ($st ? '?state=' . strtolower($st) : '')) . '"></div><div class="aw-grid aw-as-list">';
  foreach ($show as $x) {
    $u = 'https://ausstay.app/stay/' . rawurlencode($x['n']) . '/';
    $h .= '<div class="aw-card aw-biz aw-as"><span>Accommodation</span><b>' . esc_html($x['t']) . '</b><small>' . esc_html(implode(' · ', array_filter([$x['y'], implode(', ', array_filter([$x['w'], $x['s']]))]))) . '</small>' . ($x['d'] ? '<p>' . esc_html($x['d']) . '</p>' : '') . '<a class="aw-as-btn" href="' . esc_url($u) . '" rel="noopener">View on AusStay</a></div>';
  }
  $h .= '</div>';
  if (count($show) < $n && $pg < 10) $h .= '<p class="aw-as-more aw-as-list"><a rel="nofollow" href="' . esc_url(add_query_arg(array_filter(['state' => strtolower($st), 'cat' => $cat, 'stays' => $pg + 1]), get_permalink()) . '#aw-stays') . '">Show more stays</a></p>';
  elseif (count($show) < $n) $h .= '<p class="aw-as-more aw-as-list"><a href="https://ausstay.app/" rel="noopener">See all on AusStay</a></p>';
  $h .= '<footer class="aw-as-foot">Stays from <a href="https://ausstay.app/" rel="noopener">AusStay</a>. Basic details from <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap contributors</a> (ODbL). Map tiles &copy; OpenStreetMap contributors.</footer></section><script src="' . esc_url(content_url('mu-plugins/aw-map-assets/aw-map.js?v=2')) . '" defer></script>';
  return $out . $h;
}, 10, 2);

add_filter('wp_robots', function ($r) {
  if (isset($_GET['stays'])) { $r['noindex'] = true; $r['follow'] = true; unset($r['index']); }
  return $r;
}, 99);
add_filter('rank_math/frontend/robots', function ($r) {
  if (isset($_GET['stays'])) { $r['index'] = 'noindex'; }
  return $r;
}, 99);

add_action('wp_head', function () {
  echo '<style id="aw-as-css">.aw-stays{margin:28px 0}.aw-as .aw-as-btn{display:inline-block;margin-top:8px;padding:6px 12px;border-radius:8px;background:#0f766e;color:#fff!important;text-decoration:none;font-weight:600}.aw-as p{margin:6px 0 0;font-size:.9em}.aw-as-more{text-align:center;margin:16px 0}.aw-as-more a{display:inline-block;padding:8px 18px;border:1px solid #0f766e;border-radius:8px}.aw-as-tg{display:inline-flex;border:1px solid #0f766e;border-radius:8px;overflow:hidden;margin:4px 0 12px}.aw-as-tg button{border:0;padding:8px 20px;background:#fff;color:#0f766e;font-weight:600;cursor:pointer}.aw-as-tg button[aria-pressed=true]{background:#0f766e;color:#fff}.aw-as-map{height:60vh;min-height:320px;border-radius:12px;margin-bottom:12px;background:#e5e7eb}.aw-as-map[hidden],.aw-as-list[hidden]{display:none!important}.aw-pin{background:#0ea5e9;border:2px solid #0f172a;border-radius:50%}.aw-as-map .aw-as-btn{display:inline-block;margin-top:6px;padding:4px 10px;border-radius:6px;background:#0f766e;color:#fff!important;text-decoration:none}.aw-as-foot{margin-top:12px;font-size:.85em;opacity:.85}#cx-foot{color:#f1f5f9!important}#cx-foot *:not(.cx-a):not(.cx-a *):not(.cx-m):not(.cx-m *){color:#f1f5f9!important}#cx-foot .cx-a,#cx-foot .cx-a *,#cx-foot .cx-m,#cx-foot .cx-m *{color:#1f2937!important}</style>';
}, 99);

add_action('rest_api_init', function () {
  register_rest_route('aw/v1', '/stays', [
    'methods' => 'GET',
    'permission_callback' => '__return_true',
    'callback' => function ($q) {
      $st = strtoupper(sanitize_key($q['state'] ?? ''));
      $o = aw_as_map_pins($st, 10000);
      $r = new WP_REST_Response($o);
      $r->header('Cache-Control', 'public, max-age=43200');
      $r->header('X-Robots-Tag', 'noindex');
      return $r;
    },
  ]);
});
