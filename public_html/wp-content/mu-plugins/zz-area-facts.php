<?php
/* Plugin Name: Area quick facts (enrich-20261203, Tezza t4082u)
 * Small "Quick facts" card on area/town/suburb pages, shown just after the area-wiki block: population and alternate
 * names (GeoNames, CC BY 4.0), time zone, nearest airport with scheduled flights (OurAirports, public domain) and a
 * small country locator map (Natural Earth outline, public domain, served from media.tezza.dev). Data pre-built offline
 * by /root/enrich-20261203/build_facts.py into {prefix}area_facts. No remote calls on page load; hidden when no row.
 * Separate add-on: does not touch robots/noindex, sitemaps, AdSense or other plugins.
 * Off switch: create wp-content/area-facts-off. Undo: /root/bk/enrich-20261203/UNDO-<site>.sh */
if (!defined('ABSPATH')) exit;
function afx_tax() {
  static $m = ['findacarer.app'=>'fc_place','ausstay.app'=>'ast_place','localaus.xyz'=>'at_biz_dir-location','localusa.app'=>'at_biz_dir-location',
    'beautytherapy.app'=>'bt_place','massagetherapy.place'=>'mt_place','therapies.place'=>'tp_place','australiaweb.net'=>'aw_area']; /* rollout-all-20261203: 4 more sites */
  $h = preg_replace('/^www\./', '', (string) parse_url(home_url(), PHP_URL_HOST)); return $m[$h] ?? '';
}
function afx_row() {
  static $r = null; if ($r !== null) return $r; $r = false;
  if (is_admin() || file_exists(WP_CONTENT_DIR.'/area-facts-off')) return $r;
  $tx = afx_tax(); if (!$tx) return $r;
  if (is_tax($tx)) $t = get_queried_object();
  elseif ($tx === 'fc_place' && is_page('find') && ($s = get_query_var('fc_city'))) $t = get_term_by('slug', sanitize_title($s), $tx);
  elseif ($tx === 'at_biz_dir-location' && ($s = get_query_var('atbdp_location'))) $t = get_term_by('slug', $s, $tx);
  else return $r;
  if (!$t || is_wp_error($t) || empty($t->term_id)) return $r;
  $k = 'afx_'.$t->term_id; $d = wp_cache_get($k, 'afx');
  if ($d === false) { global $wpdb; $s = $wpdb->suppress_errors(true);
    $d = $wpdb->get_var($wpdb->prepare("SELECT data FROM {$wpdb->prefix}area_facts WHERE term_id=%d", $t->term_id)); $wpdb->suppress_errors($s);
    $d = $d ? (json_decode($d, true) ?: []) : []; wp_cache_set($k, $d, 'afx', 6 * HOUR_IN_SECONDS); }
  if (!$d) return $r;
  return $r = ['t'=>$t, 'd'=>$d];
}
function afx_html() {
  static $done = false; if ($done) return ''; $x = afx_row(); if (!$x) return ''; $done = true;
  $t = $x['t']; $d = $x['d']; $name = html_entity_decode($t->name, ENT_QUOTES); $li = ''; $src = [];
  $nf = ' rel="noopener nofollow" target="_blank"';
  if (!empty($d['pop'])) { $li .= '<li><strong>Population:</strong> about '.esc_html(number_format_i18n((int)$d['pop'])).' <small>(GeoNames figure)</small></li>'; $src['gn'] = 1; }
  if (!empty($d['tz'])) { $off = '';
    try { $z = new DateTimeZone($d['tz']); $o = $z->getOffset(new DateTime('now', $z)); $off = 'UTC'.($o < 0 ? '−' : '+').gmdate($o % 3600 ? 'G:i' : 'G', abs($o)); } catch (Exception $e) {}
    $li .= '<li><strong>Time zone:</strong> '.esc_html(str_replace('_', ' ', $d['tz'])).($off ? ' <small>('.esc_html($off).' at the moment)</small>' : '').'</li>'; $src['gn'] = 1; }
  if (!empty($d['ap'][0])) { $a = $d['ap'];
    $li .= '<li><strong>Nearest airport with scheduled flights:</strong> '.esc_html($a[0]).' ('.esc_html($a[1]).'), about '.esc_html(number_format_i18n((int)$a[2])).' '.($a[3] === 'mi' ? 'miles' : 'km').' in a straight line</li>'; $src['oa'] = 1; }
  if (!empty($d['ap2'][0])) { $a = $d['ap2'];
    $li .= '<li><strong>Nearest major airport:</strong> '.esc_html($a[0]).' ('.esc_html($a[1]).'), about '.esc_html(number_format_i18n((int)$a[2])).' '.($a[3] === 'mi' ? 'miles' : 'km').'</li>'; $src['oa'] = 1; }
  if (!empty($d['names'])) { $n = [];
    foreach ((array)$d['names'] as $v) if (is_array($v) && count($v) >= 3) $n[] = '<span lang="'.esc_attr($v[0]).'">'.esc_html($v[2]).'</span> <small>('.esc_html($v[1]).')</small>';
    if ($n) { $li .= '<li><strong>'.esc_html(trim(preg_replace('/,.*$/', '', $name))).' in other languages:</strong> '.implode(' · ', $n).'</li>'; $src['gn'] = 1; } }
  if (!$li) return '';
  $map = '';
  if (!empty($d['map'][0]) && preg_match('/^[A-Z]{2}$/', $d['map'][0])) { $m = $d['map']; $src['ne'] = 1;
    $map = '<div class="afx-map" role="img" aria-label="'.esc_attr('Where '.$name.' is').'"><img src="'.esc_url('https://media.tezza.dev/enrich/outline/'.$m[0].'.svg').'" alt="" width="'.(int)$m[3].'" height="'.(int)$m[4].'" loading="lazy" decoding="async"><span style="left:'.(float)$m[1].'%;top:'.(float)$m[2].'%"></span></div>'; }
  $cr = [];
  if (!empty($src['gn'])) $cr[] = '<a href="https://www.geonames.org/"'.$nf.'>GeoNames</a> (<a href="https://creativecommons.org/licenses/by/4.0/" rel="noopener nofollow license" target="_blank">CC BY 4.0</a>)';
  if (!empty($src['oa'])) $cr[] = '<a href="https://ourairports.com/"'.$nf.'>OurAirports</a> (public domain)';
  if (!empty($src['ne'])) $cr[] = 'map outline <a href="https://www.naturalearthdata.com/"'.$nf.'>Natural Earth</a> (public domain)';
  return '<style>.afx{margin:.6em 0 1.4em;max-width:900px;border:1px solid #e3e3e3;border-radius:10px;padding:.7em 1em;display:flex;gap:1em;flex-wrap:wrap;align-items:flex-start}.afx h2{font-size:1em;margin:0 0 .3em}.afx ul{margin:0;padding:0 0 0 1.1em}.afx li{margin:.2em 0;line-height:1.45}.afx-b{flex:1 1 320px}.afx-map{position:relative;flex:0 0 auto;width:160px;max-width:40%}.afx-map img{width:100%;height:auto;display:block}.afx-map span{position:absolute;width:10px;height:10px;margin:-5px 0 0 -5px;border-radius:50%;background:#d33;border:2px solid #fff;box-shadow:0 0 0 1px #d33}.afx-cr{font-size:.8em;color:#666;margin:.5em 0 0}</style>'
    .'<section class="afx" aria-label="'.esc_attr('Quick facts about '.$name).'"><div class="afx-b"><h2>Quick facts about '.esc_html($name).'</h2><ul>'.$li.'</ul>'
    .'<p class="afx-cr">Sources: '.implode(' · ', $cr).'. Figures can be out of date; please check locally.</p></div>'.$map.'</section>';
}
add_filter('render_block', function ($html, $b) { if (($b['blockName'] ?? '') === 'core/query-title' && afx_row()) $html .= afx_html(); return $html; }, 31, 2);
add_filter('do_shortcode_tag', function ($o, $tag) {
  if ($tag !== 'fc_find' || !afx_row()) return $o;
  if (($p = strpos($o, '<section class="awb"')) !== false && ($q = strpos($o, '</section>', $p)) !== false) return substr_replace($o, '</section>'.afx_html(), $q, 10);
  if (($p = strpos($o, '</h1>')) !== false) return substr_replace($o, '</h1>'.afx_html(), $p, 5); return $o; }, 31, 2);
add_action('loop_start', function ($q) { if (afx_tax() === 'fc_place') return; if ($q->is_main_query() && afx_row() && !doing_filter('render_block')) echo afx_html(); }, 6);
