<?php
/* Plugin Name: Area wiki block (area-wiki-block-20261201, Tezza t4013u)
 * Bendigo-style block on area/town/suburb archive pages: Wikipedia intro (CC BY-SA 4.0, linked), Wikimedia Commons photo
 * copied to R2 (media.tezza.dev, credited), nearby towns that have their own page here. Data pre-filled offline by
 * /root/area-wiki/fill.py into {prefix}area_wiki. No remote calls on page load; hidden when a page has no match.
 * Does not touch robots/noindex, sitemaps or AdSense. Off switch: create wp-content/area-wiki-off. Undo: /root/bk/area-wiki-block-20261201/UNDO.sh */
if (!defined('ABSPATH')) exit;
function awb_tax() {
  static $m = ['massagetherapy.place'=>'mt_place','beautytherapy.app'=>'bt_place','therapies.place'=>'tp_place','findacarer.app'=>'fc_place',
    'ausstay.app'=>'ast_place','australiaweb.net'=>'aw_area','localaus.xyz'=>'at_biz_dir-location','localusa.app'=>'at_biz_dir-location'];
  $h = preg_replace('/^www\./', '', (string) parse_url(home_url(), PHP_URL_HOST)); return $m[$h] ?? '';
}
/* Key mode: custom-route area pages (no taxonomy). Returns [key, name] or null. Data in {prefix}area_wiki_k. */
function awb_key() {
  if (!empty($GLOBALS['awb_fk'])) return $GLOBALS['awb_fk'];
  $h = preg_replace('/^www\./', '', (string) parse_url(home_url(), PHP_URL_HOST));
  if ($h === 'openchildcare.org' && get_query_var('occh_cc') && function_exists('occh_cur') && ($c = occh_cur()) && $c['k'] === 'city') return [$c['row']->cc.'/'.$c['row']->cs, $c['row']->city];
  if ($h === 'eatzap.app' && function_exists('ezp_ctx') && ($x = ezp_ctx()) && ($x['t'] ?? '') === 'city' && (int)($x['pg'] ?? 1) <= 1) return [$x['cc'].'/'.$x['c']['slug'], $x['c']['name']];
  return null;
}
function awb_row($reset = false) {
  static $r = null; if ($reset) $r = null; if ($r !== null) return $r; $r = false;
  if (is_admin() || file_exists(WP_CONTENT_DIR.'/area-wiki-off')) return $r;
  if (($kk = awb_key())) { $ck = 'awbk_'.md5($kk[0]); $d = wp_cache_get($ck, 'awb');
    if ($d === false) { global $wpdb; $s = $wpdb->suppress_errors(true);
      $d = $wpdb->get_var($wpdb->prepare("SELECT data FROM {$wpdb->prefix}area_wiki_k WHERE k=%s AND status='ok'", $kk[0])); $wpdb->suppress_errors($s);
      $d = $d ? (json_decode($d, true) ?: []) : []; wp_cache_set($ck, $d, 'awb', 6 * HOUR_IN_SECONDS); }
    return $r = empty($d['extract']) ? false : ['t'=>(object)['name'=>$kk[1], 'taxonomy'=>'', 'term_id'=>0], 'd'=>$d, 'key'=>1]; }
  $tx = awb_tax(); if (!$tx) return $r;
  if (is_tax($tx)) $t = get_queried_object();
  elseif ($tx === 'fc_place' && is_page('find') && ($s = get_query_var('fc_city'))) $t = get_term_by('slug', sanitize_title($s), $tx); // findacarer /find/<c>/<type>/<city>/
  elseif ($tx === 'at_biz_dir-location' && ($s = get_query_var('atbdp_location'))) $t = get_term_by('slug', $s, $tx); // Directorist /single-location/<slug>/
  else return $r;
  if (!$t || is_wp_error($t) || empty($t->term_id)) return $r;
  if (function_exists('astw_data') && astw_data($t->term_id)) return $r; // ausstay: older town block already shown
  $k = 'awb_'.$t->term_id; $d = wp_cache_get($k, 'awb');
  if ($d === false) { global $wpdb; $s = $wpdb->suppress_errors(true);
    $d = $wpdb->get_var($wpdb->prepare("SELECT data FROM {$wpdb->prefix}area_wiki WHERE term_id=%d AND status='ok'", $t->term_id)); $wpdb->suppress_errors($s);
    $d = $d ? (json_decode($d, true) ?: []) : []; wp_cache_set($k, $d, 'awb', 6 * HOUR_IN_SECONDS); }
  if (empty($d['extract'])) return $r;
  return $r = ['t'=>$t, 'd'=>$d];
}
function awb_html() {
  static $done = false; if ($done) return ''; $x = awb_row(); if (!$x) return ''; $done = true;
  $t = $x['t']; $d = $x['d']; $name = $t->name;
  $h = '<style>.awb{margin:.6em 0 1.4em;max-width:900px}.awb-intro{font-size:1.02em;line-height:1.55;margin:.3em 0}.awb-cr{font-size:.8em;color:#666;margin:.2em 0 .8em}.awb-ph{margin:.6em 0 1em}.awb-ph img{width:100%;height:auto;max-height:420px;object-fit:cover;border-radius:10px}.awb-near h2{font-size:.95em;color:#555;margin:.4em 0}.awb-near ul{list-style:none;padding:0;margin:0;display:flex;flex-wrap:wrap;gap:.3em 1.1em}.awb-near small{color:#777}</style><section class="awb" aria-label="About '.esc_attr($name).'">';
  $h .= '<p class="awb-intro">'.esc_html($d['extract']).'</p>';
  $h .= '<p class="awb-cr"><a href="'.esc_url($d['url']).'" rel="noopener" target="_blank">From Wikipedia</a> &middot; '.esc_html($d['title']).' &middot; Text available under <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener nofollow license" target="_blank">CC BY-SA 4.0</a></p>';
  if (!empty($d['photo']['src']) && strpos($d['photo']['src'], 'https://media.tezza.dev/') === 0) { $p = $d['photo'];
    $lic = !empty($p['licence_url']) ? '<a href="'.esc_url($p['licence_url']).'" rel="noopener nofollow license" target="_blank">'.esc_html($p['licence']).'</a>' : esc_html($p['licence']);
    $h .= '<figure class="awb-ph"><img src="'.esc_url($p['src']).'" alt="Photo of '.esc_attr($name).'" loading="lazy" decoding="async"'.(!empty($p['w']) ? ' width="'.(int)$p['w'].'" height="'.(int)$p['h'].'"' : '').'>'
      .'<figcaption class="awb-cr">Photo by '.esc_html(wp_strip_all_tags($p['author'])).' &middot; '.$lic.' &middot; <a href="'.esc_url($p['page']).'" rel="noopener nofollow" target="_blank">Wikimedia Commons</a></figcaption></figure>'; }
  $li = '';
  foreach ((array) ($d['near'] ?? []) as $n) { if (!is_array($n) || empty($n[0])) continue;
    if (!empty($x['key'])) { if (count($n) < 4 || strpos((string)$n[0], home_url('/')) !== 0) continue; $li .= '<li><a href="'.esc_url($n[0]).'">'.esc_html($n[1]).'</a> <small>'.(int)$n[2].' '.($n[3] === 'mi' ? 'mi' : 'km').'</small></li>'; continue; }
    $nt = get_term((int) $n[0], $t->taxonomy);
    if (!$nt || is_wp_error($nt) || !$nt->count) continue; $u = $t->taxonomy === 'fc_place' ? home_url('/find/'.sanitize_title(get_query_var('fc_c')).'/all/'.$nt->slug.'/') : get_term_link($nt); if (is_wp_error($u)) continue;
    $li .= '<li><a href="'.esc_url($u).'">'.esc_html($nt->name).'</a> <small>'.(int)$n[1].' '.($n[2] === 'mi' ? 'mi' : 'km').'</small></li>'; }
  if ($li) $h .= '<div class="awb-near"><h2>Nearby towns and suburbs</h2><ul>'.$li.'</ul></div>';
  return $h.'</section>';
}
/* For full-page custom templates (opencare.help): echo awb_block_k('<cc>/<region>/<city>', 'Name') after the H1. */
function awb_block_k($k, $name) { $GLOBALS['awb_fk'] = [(string)$k, (string)$name]; awb_row(true); return awb_html(); }
add_filter('render_block', function ($html, $b) {
  if (($b['blockName'] ?? '') === 'core/query-title' && awb_row()) $html .= awb_html(); return $html; }, 30, 2);
add_filter('do_shortcode_tag', function ($o, $tag) { if ($tag === 'fc_find' && awb_row() && ($p = strpos($o, '</h1>')) !== false) $o = substr_replace($o, '</h1>'.awb_html(), $p, 5); return $o; }, 30, 2);
add_filter('do_shortcode_tag', function ($o, $tag) { if ($tag === 'ezp_eat' && awb_row()) $o = awb_html().$o; return $o; }, 30, 2);
add_filter('the_content', function ($c) { if (get_query_var('occh_cc') && awb_row()) { $b = awb_html(); if (!$b) return $c; $p = strpos($c, '</h1>'); return $p !== false ? substr_replace($c, '</h1>'.$b, $p, 5) : $b.$c; } return $c; }, 20);
add_action('loop_start', function ($q) { if (awb_tax() === 'fc_place' || awb_key()) return; if ($q->is_main_query() && awb_row() && !doing_filter('render_block')) echo awb_html(); }, 5);
