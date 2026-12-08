<?php
/**
 * ListNear funnel helper (25 Nov 2026).
 * Shared by mu-plugins on localusa, localaus, australiaweb, eatzap, listenaudio.
 * Does not invent listing counts. Does not touch ads, sitemaps, or robots.
 * Undo: /root/bk/listnear-funnel-20261125/UNDO.sh
 */
if (!defined('ABSPATH')) exit;
if (!defined('LNF_LIB')) define('LNF_LIB', 1);

function lnf_us_states() {
  return ['al','ak','az','ar','ca','co','ct','de','dc','fl','ga','hi','id','il','in','ia','ks','ky','la','me','md','ma','mi','mn','ms','mo','mt','ne','nv','nh','nj','nm','ny','nc','nd','oh','ok','or','pa','ri','sc','sd','tn','tx','ut','vt','va','wa','wv','wi','wy'];
}
function lnf_au_states() {
  return ['nsw','vic','qld','wa','sa','tas','nt','act'];
}
function lnf_slug($s) {
  $s = strtolower(trim((string)$s));
  $s = str_replace(["'",'’'], '', $s);
  $s = preg_replace('/[^a-z0-9]+/', '-', $s);
  return trim($s, '-');
}
function lnf_base($cc) {
  return $cc === 'au' ? 'https://au.listnear.app' : 'https://listnear.app';
}
/** Map well-known city slugs to a ListNear state when the page has no state. */
function lnf_city_state($cc, $city) {
  $city = lnf_slug($city);
  $map = [
    'au' => [
      'sydney'=>'nsw','newcastle'=>'nsw','wollongong'=>'nsw','central-coast'=>'nsw','albury'=>'nsw','wagga-wagga'=>'nsw',
      'melbourne'=>'vic','geelong'=>'vic','ballarat'=>'vic','bendigo'=>'vic','shepparton'=>'vic','warrnambool'=>'vic',
      'brisbane'=>'qld','gold-coast'=>'qld','sunshine-coast'=>'qld','townsville'=>'qld','cairns'=>'qld','toowoomba'=>'qld',
      'perth'=>'wa','mandurah'=>'wa','bunbury'=>'wa',
      'adelaide'=>'sa','hobart'=>'tas','darwin'=>'nt','canberra'=>'act',
    ],
    'us' => [
      'new-york'=>'ny','los-angeles'=>'ca','san-francisco'=>'ca','san-diego'=>'ca','san-jose'=>'ca','sacramento'=>'ca',
      'chicago'=>'il','seattle'=>'wa','boston'=>'ma','washington-dc'=>'dc','washington'=>'dc',
      'austin'=>'tx','houston'=>'tx','dallas'=>'tx','miami'=>'fl','denver'=>'co','portland'=>'or','phoenix'=>'az',
    ],
  ];
  return $map[$cc][$city] ?? '';
}
function lnf_parse_place_slug($slug, $states) {
  $slug = lnf_slug($slug);
  if ($slug === '') return ['',''];
  if (in_array($slug, $states, true)) return [$slug, ''];
  foreach ($states as $st) {
    if (preg_match('/^(.+)-'.preg_quote($st,'/').'$/', $slug, $m)) return [$st, $m[1]];
  }
  return ['', $slug];
}
function lnf_has_index() {
  static $idx = null;
  if ($idx !== null) return $idx;
  $idx = [];
  $cache = '/home/ausweb/tmp/listnear-funnel-has.json';
  if (!is_readable($cache)) return $idx;
  $j = json_decode((string)@file_get_contents($cache), true);
  if (!is_array($j) || empty($j['keys']) || !is_array($j['keys'])) return $idx;
  $idx = $j['keys'];
  return $idx;
}
/** True only when a real active ListNear ad exists for that place. Defaults to false if the index is missing. */
function lnf_has_active($cc, $state = '', $city = '') {
  $cc = strtolower($cc);
  if ($cc !== 'us' && $cc !== 'au') return false;
  $state = lnf_slug($state);
  $city = lnf_slug($city);
  $idx = lnf_has_index();
  if (!$idx) return false;
  if ($city !== '') return !empty($idx[$cc.'|'.$state.'|'.$city]);
  if ($state !== '') {
    $prefix = $cc.'|'.$state.'|';
    foreach ($idx as $k => $v) { if ($v && strpos($k, $prefix) === 0) return true; }
    return false;
  }
  foreach ($idx as $k => $v) { if ($v && strpos($k, $cc.'|') === 0) return true; }
  return false;
}
/** Destination: city/state browse if a real active ad exists there, else prefilled /post/. */
function lnf_dest($cc, $state = '', $city = '') {
  $cc = ($cc === 'au') ? 'au' : 'us';
  $state = lnf_slug($state);
  $city = lnf_slug($city);
  if ($city !== '' && $state === '') $state = lnf_city_state($cc, $city);
  $base = lnf_base($cc);
  if (lnf_has_active($cc, $state, $city)) {
    $parts = [$cc];
    if ($state !== '') $parts[] = $state;
    if ($city !== '' && $state !== '') $parts[] = $city;
    return $base.'/'.implode('/', $parts).'/';
  }
  $q = http_build_query(array_filter([
    'country' => $cc,
    'state' => $state,
    'city' => $city,
  ], function ($v) { return $v !== '' && $v !== null; }));
  return $base.'/post/'.($q ? '?'.$q : '');
}
function lnf_label() {
  return 'Buy, sell or post a free ad near you on ListNear';
}
function lnf_card_html($cc, $state = '', $city = '', $tiny = false) {
  $url = lnf_dest($cc, $state, $city);
  $cls = $tiny ? 'lnf-card lnf-card--tiny' : 'lnf-card';
  $css = $tiny
    ? 'margin:10px 0 6px;padding:8px 10px;border:1px solid #d9e2ea;border-radius:8px;background:#fbfcfd;font-size:13px;line-height:1.4;max-width:36em'
    : 'margin:16px 0;padding:12px 14px;border:1px solid #d9e2ea;border-radius:10px;background:#f7fafc;font-size:15px;line-height:1.45;max-width:40em';
  return '<aside class="'.esc_attr($cls).'" aria-label="ListNear" style="'.esc_attr($css).'">'
    .'<p style="margin:0"><a class="lnf-link" href="'.esc_url($url).'">'.esc_html(lnf_label()).'</a></p>'
    .'</aside>';
}
function lnf_footer_html($cc) {
  $url = lnf_dest($cc, '', '');
  return '<p class="lnf-foot" style="text-align:center;font-size:13px;line-height:1.4;padding:8px 12px 12px;margin:0">'
    .'<a class="lnf-link" href="'.esc_url($url).'">'.esc_html(lnf_label()).'</a></p>';
}
function lnf_owner_html($cc, $state = '', $city = '') {
  $url = lnf_dest($cc, $state, $city);
  return '<p class="lnf-owner" style="margin:12px 0 0;font-size:14px;line-height:1.45">'
    .'You can also post a free classified for this business on ListNear: '
    .'<a class="lnf-link" href="'.esc_url($url).'">'.esc_html(lnf_label()).'</a></p>';
}

function lnf_host() {
  return preg_replace('/^www\./', '', strtolower((string)parse_url(home_url(), PHP_URL_HOST)));
}
function lnf_path() {
  $p = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  return trim($p, '/');
}
/** Strip a leading language prefix (e.g. australiaweb /uk/ is Ukrainian, not the UK). */
function lnf_path_parts() {
  $parts = array_values(array_filter(explode('/', lnf_path()), 'strlen'));
  $lang = '/^(uk|en|es|fr|de|it|pt|ru|zh|ja|ko|vi|ar|hi|el|th|id|tr|pl|nl|sv|da|fi|no|cs|ro|hu|he|fa|bn|ms|tl|ukr|zh-cn|zh-tw|pt-br)$/';
  $reserved = array_merge(lnf_au_states(), lnf_us_states(), ['locations','places','world','events','eat','things-to-do','tourism-business','gem','contact','about','privacy','terms']);
  if ($parts && preg_match($lang, $parts[0]) && !in_array($parts[0], $reserved, true)) {
    array_shift($parts);
  }
  return $parts;
}

/**
 * @return array{cc:string,state:string,city:string,card:bool,footer:bool,owner:bool,tiny:bool}|null
 */
function lnf_ctx() {
  $h = lnf_host();
  if ($h === 'localusa.app') return lnf_ctx_localusa();
  if ($h === 'localaus.xyz') return lnf_ctx_localaus();
  if ($h === 'australiaweb.net') return lnf_ctx_australiaweb();
  if ($h === 'eatzap.app') return lnf_ctx_eatzap();
  if ($h === 'listenaudio.app') {
    return ['cc'=>'au','state'=>'','city'=>'','card'=>false,'footer'=>true,'owner'=>false,'tiny'=>false];
  }
  return null;
}

function lnf_ctx_localusa() {
  $cc = 'us'; $st = ''; $city = ''; $card = false;
  $stq = lnf_slug(get_query_var('lul_st'));
  $cyq = lnf_slug(get_query_var('lul_sub'));
  if ($stq && in_array($stq, lnf_us_states(), true)) { $st = $stq; $city = $cyq; $card = true; }
  $parts = lnf_path_parts();
  if (!$card && $parts && $parts[0] === 'things-to-do' && !empty($parts[1]) && in_array($parts[1], lnf_us_states(), true)) {
    $st = $parts[1]; $city = $parts[2] ?? ''; $card = true;
  }
  if (!$card && $parts && $parts[0] === 'places' && !empty($parts[1])) {
    [$st,$city] = lnf_parse_place_slug($parts[1], lnf_us_states());
    $card = ($st !== '' || $city !== '');
  }
  if (!$card && count($parts) === 1 && preg_match('/^([a-z0-9-]+)-in-([a-z0-9-]+)-([a-z]{2})$/', $parts[0], $m) && in_array($m[3], lnf_us_states(), true)) {
    $st = $m[3]; $city = $m[2]; $card = true;
  }
  if (function_exists('is_singular') && is_singular() && function_exists('cxc_types')) {
    $types = cxc_types();
    if ($types && is_singular($types)) {
      $card = true;
      $loc = lnf_listing_location(lnf_us_states());
      if ($loc[0] !== '') $st = $loc[0];
      if ($loc[1] !== '') $city = $loc[1];
    }
  }
  $owner = $card || lnf_is_owner_dashboard();
  return ['cc'=>$cc,'state'=>$st,'city'=>$city,'card'=>$card,'footer'=>true,'owner'=>$owner,'tiny'=>false];
}

function lnf_ctx_localaus() {
  $cc = 'au'; $st = ''; $city = ''; $card = false;
  $stq = lnf_slug(get_query_var('lal_st'));
  $cyq = lnf_slug(get_query_var('lal_sub'));
  if ($stq && in_array($stq, lnf_au_states(), true)) { $st = $stq; $city = $cyq; $card = true; }
  $parts = lnf_path_parts();
  if (!$card && $parts && $parts[0] === 'things-to-do' && !empty($parts[1]) && in_array($parts[1], lnf_au_states(), true)) {
    $st = $parts[1]; $city = $parts[2] ?? ''; $card = true;
  }
  if (!$card && $parts && $parts[0] === 'places' && !empty($parts[1])) {
    [$st,$city] = lnf_parse_place_slug($parts[1], lnf_au_states());
    $card = ($st !== '' || $city !== '');
  }
  if (!$card && count($parts) === 1 && preg_match('/^([a-z0-9-]+)-in-([a-z0-9-]+)-([a-z]{2,3})$/', $parts[0], $m) && in_array($m[3], lnf_au_states(), true)) {
    $st = $m[3]; $city = $m[2]; $card = true;
  }
  if (function_exists('is_singular') && is_singular() && function_exists('cxc_types')) {
    $types = cxc_types();
    if ($types && is_singular($types)) {
      $card = true;
      $loc = lnf_listing_location(lnf_au_states());
      if ($loc[0] !== '') $st = $loc[0];
      if ($loc[1] !== '') $city = $loc[1];
    }
  }
  $owner = $card || lnf_is_owner_dashboard();
  return ['cc'=>$cc,'state'=>$st,'city'=>$city,'card'=>$card,'footer'=>true,'owner'=>$owner,'tiny'=>false];
}

function lnf_ctx_australiaweb() {
  $parts = lnf_path_parts();
  // Only Australian pages. /world/ (including the US world page) is out of scope for this rollout.
  if ($parts && $parts[0] === 'world') {
    return null;
  }
  $st = ''; $city = ''; $card = false; $footer = false;
  if (!$parts) {
    // Homepage is the Australia visitor guide.
    return ['cc'=>'au','state'=>'','city'=>'','card'=>false,'footer'=>true,'owner'=>false,'tiny'=>false];
  }
  if ($parts[0] === 'locations' && !empty($parts[1]) && in_array($parts[1], lnf_au_states(), true)) {
    $st = $parts[1]; $city = $parts[2] ?? ''; $card = true; $footer = true;
  }
  if ($st === '' && function_exists('get_query_var')) {
    $area = lnf_slug(get_query_var('awg_a'));
    if ($area !== '' && function_exists('awg_ix')) {
      $ix = awg_ix();
      $A = $ix['a'][$area] ?? null;
      if (is_array($A) && !empty($A['st']) && in_array(strtolower($A['st']), lnf_au_states(), true)) {
        $st = strtolower($A['st']);
        if ($city === '') $city = lnf_slug($A['name'] ?? $area);
        $card = true; $footer = true;
      } elseif (is_array($A) && empty($A['st'])) {
        // Non-AU area hub: no card.
        return null;
      }
    }
  }
  if (function_exists('is_singular') && is_singular()) {
    $id = get_queried_object_id();
    $meta_st = strtolower((string)(get_post_meta($id, 'aw_state', true) ?: get_post_meta($id, 'aw_ev_state', true)));
    $meta_town = get_post_meta($id, 'aw_ev_town', true) ?: get_post_meta($id, 'aw_town', true);
    if ($meta_st && in_array($meta_st, lnf_au_states(), true)) {
      if ($st === '') $st = $meta_st;
      if ($city === '' && $meta_town) $city = lnf_slug($meta_town);
      $card = true; $footer = true;
    }
  }
  if (!$footer && $parts && in_array($parts[0], array_merge(lnf_au_states(), ['places','events','gem','tourism-business','location','locations']), true)) {
    $footer = true;
  }
  if (!$card && !$footer) {
    // Other AU site pages (about, contact, etc.): footer only.
    $footer = true;
  }
  return ['cc'=>'au','state'=>$st,'city'=>$city,'card'=>$card,'footer'=>$footer,'owner'=>false,'tiny'=>false];
}

function lnf_ctx_eatzap() {
  if (!function_exists('ezp_ctx')) return null;
  $x = ezp_ctx();
  if (!$x || empty($x['t']) || $x['t'] === '404' || $x['t'] === 'root') return null;
  $cc = strtolower((string)($x['cc'] ?? ''));
  if ($cc !== 'au' && $cc !== 'us') return null;
  $city = lnf_slug($x['c']['slug'] ?? '');
  $st = lnf_city_state($cc, $city);
  $is_loc = in_array($x['t'], ['city','place'], true);
  // Tiny card only on city and place pages (not country hubs).
  return ['cc'=>$cc,'state'=>$st,'city'=>$city,'card'=>$is_loc,'footer'=>$is_loc,'owner'=>false,'tiny'=>true];
}

function lnf_listing_location($states) {
  $st = ''; $city = '';
  if (!function_exists('get_the_terms')) return [$st,$city];
  $id = get_queried_object_id();
  if (!$id) return [$st,$city];
  $terms = get_the_terms($id, 'at_biz_dir-location');
  if (is_wp_error($terms) || !$terms) return [$st,$city];
  // Prefer the most specific (child) term.
  usort($terms, function ($a, $b) { return (int)$b->parent <=> (int)$a->parent; });
  foreach ($terms as $t) {
    [$s,$c] = lnf_parse_place_slug($t->slug, $states);
    if ($s === '' && $t->name) {
      // Names like "Sydney, NSW" or "Los Angeles, CA"
      if (preg_match('/,\s*([A-Za-z]{2,3})\s*$/', $t->name, $m) && in_array(strtolower($m[1]), $states, true)) {
        $s = strtolower($m[1]);
        $c = lnf_slug(trim(preg_replace('/,\s*[A-Za-z]{2,3}\s*$/', '', $t->name)));
      }
    }
    if ($s !== '' || $c !== '') {
      if ($s !== '') $st = $s;
      if ($c !== '') $city = $c;
      break;
    }
  }
  return [$st,$city];
}

function lnf_is_owner_dashboard() {
  if (!function_exists('is_page') || !is_user_logged_in()) return false;
  return is_page(['dashboard','my-listing']);
}

function lnf_boot() {
  add_filter('the_content', 'lnf_filter_content', 1002);
  add_action('wp_footer', 'lnf_footer_action', 80);
}

function lnf_filter_content($c) {
  if (is_admin()) return $c;
  if (function_exists('in_the_loop') && !in_the_loop()) return $c;
  // Taxonomy/archive loops also call the_content per listing. Add the card once in the footer instead.
  if (function_exists('is_singular') && !is_singular() && !lnf_is_owner_dashboard()) return $c;
  $ctx = lnf_ctx();
  if (!$ctx) return $c;
  if (!empty($ctx['card']) && empty($GLOBALS['lnf_card_printed'])) {
    $c .= lnf_card_html($ctx['cc'], $ctx['state'], $ctx['city'], !empty($ctx['tiny']));
    $GLOBALS['lnf_card_printed'] = 1;
  }
  if (!empty($ctx['owner']) && lnf_is_owner_dashboard() && empty($GLOBALS['lnf_owner_printed'])) {
    $c .= lnf_owner_html($ctx['cc'], $ctx['state'], $ctx['city']);
    $GLOBALS['lnf_owner_printed'] = 1;
  } elseif (!empty($ctx['owner']) && function_exists('cxc_owner_ok') && function_exists('is_singular')) {
    $id = get_queried_object_id();
    if ($id && cxc_owner_ok($id) && empty($GLOBALS['lnf_owner_printed'])) {
      $c .= lnf_owner_html($ctx['cc'], $ctx['state'], $ctx['city']);
      $GLOBALS['lnf_owner_printed'] = 1;
    }
  }
  return $c;
}

function lnf_footer_action() {
  if (is_admin()) return;
  $ctx = lnf_ctx();
  if (!$ctx) return;
  // Listing/city templates that do not run the_content still get a card here once.
  if (!empty($ctx['card']) && empty($GLOBALS['lnf_card_printed'])) {
    echo '<div class="lnf-wrap" style="max-width:1200px;margin:0 auto;padding:0 15px">';
    echo lnf_card_html($ctx['cc'], $ctx['state'], $ctx['city'], !empty($ctx['tiny']));
    echo '</div>';
    $GLOBALS['lnf_card_printed'] = 1;
  }
  if (!empty($ctx['owner']) && empty($GLOBALS['lnf_owner_printed']) && lnf_is_owner_dashboard()) {
    echo '<div class="lnf-wrap" style="max-width:1200px;margin:0 auto;padding:0 15px">';
    echo lnf_owner_html($ctx['cc'], $ctx['state'], $ctx['city']);
    echo '</div>';
    $GLOBALS['lnf_owner_printed'] = 1;
  }
  if (!empty($ctx['footer'])) {
    echo lnf_footer_html($ctx['cc']);
  }
}
