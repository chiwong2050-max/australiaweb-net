<?php
/* zz-aw-breadcrumbs (Phase 2, 2026-12-09): real, visible breadcrumbs on place, area, type, state and
   world/country pages (Home > State or country > Area > Place), plus one matching BreadcrumbList in the
   page's JSON-LD. Built only from real data (term names, titles); renders nothing when it cannot make a
   sensible trail. Keeps the schema single: it drops any other BreadcrumbList so the visible trail and the
   schema always agree. Adds no ads and does not touch robots or sitemaps.
   Undo: delete this file. */
if (!defined('ABSPATH')) exit;

function awbc_state_name($t) {
  if (is_object($t) && defined('AWH_ST') && isset(AWH_ST[$t->slug][0])) return AWH_ST[$t->slug][0];
  return is_object($t) ? html_entity_decode($t->name, ENT_QUOTES) : '';
}
function awbc_one($id, $tax) {
  $x = wp_get_object_terms($id, $tax);
  return (is_wp_error($x) || !$x) ? null : $x[0];
}

/* The trail as [ [label, url], ... ]. The last item is the current page. */
function awbc_trail() {
  static $t = false; if ($t !== false) return $t; $t = [];
  $home = [awui('Home'), home_url('/')];
  if (is_singular('aw_place')) {
    $id = (int) get_the_ID(); if (!$id) return $t = [];
    $t[] = $home;
    if ($st = awbc_one($id, 'aw_state')) $t[] = [awbc_state_name($st), get_term_link($st)];
    if ($ar = awbc_one($id, 'aw_area'))  $t[] = [html_entity_decode($ar->name, ENT_QUOTES), get_term_link($ar)];
    $t[] = [html_entity_decode(get_the_title($id), ENT_QUOTES), get_permalink($id)];
  } elseif (is_tax('aw_area')) {
    $o = get_queried_object(); if (!$o) return $t = [];
    $t[] = $home; $t[] = [html_entity_decode($o->name, ENT_QUOTES), get_term_link($o)];
  } elseif (is_tax('aw_type')) {
    $o = get_queried_object(); if (!$o) return $t = [];
    $t[] = $home;
    if (function_exists('awts_cc_term') && awts_cc_term()) $t[] = [awui('World'), home_url('/world/')];
    $t[] = [html_entity_decode($o->name, ENT_QUOTES), get_term_link($o)];
  } elseif (is_tax('aw_state')) {
    $o = get_queried_object(); if (!$o) return $t = [];
    $t[] = $home; $t[] = [awbc_state_name($o), get_term_link($o)];
  } elseif (is_page()) {
    $o = get_queried_object(); if (!$o) return $t = [];
    $cc = get_post_meta($o->ID, '_aww_hub_cc', true) ?: get_post_meta($o->ID, '_aw_world_hub', true);
    if ($o->post_name === 'world' || $cc === 'index') { $t[] = $home; $t[] = [awui('World'), get_permalink($o)]; }
    elseif ($cc && function_exists('aww_country') && ($c = aww_country($cc))) {
      $t[] = $home; $t[] = [awui('World'), home_url('/world/')]; $t[] = [$c['name'], get_permalink($o)];
    }
  }
  if (count($t) < 2) $t = [];
  return $t;
}

function awbc_nav() {
  $t = awbc_trail(); if (!$t) return '';
  $o = ''; $n = count($t);
  foreach ($t as $i => $c) {
    $label = esc_html($c[0]); $u = (string) $c[1];
    if ($i < $n - 1 && $u !== '') $o .= '<li><a href="' . esc_url($u) . '">' . $label . '</a></li>';
    else $o .= '<li aria-current="page">' . $label . '</li>';
  }
  return '<nav class="awbc" aria-label="Breadcrumb"><ol>' . $o . '</ol></nav>';
}
function awbc_print() { static $done = false; if ($done) return; $h = awbc_nav(); if ($h === '') return; $done = true; echo $h; }
/* Single place and country pages: below the menu bar, just above the page title. */
add_action('generate_before_content', function () {
  if (is_archive()) return; // archive pages print above the archive title instead (see below), not inside the first listing card
  awbc_print();
}, 5);
/* Archive pages (area / type / state): print once, above the archive title. */
add_action('generate_archive_title', 'awbc_print', 5);

add_action('wp_head', function () {
  if (!awbc_trail()) return;
  echo '<style id="awbc-css">.awbc{font-size:13px;margin:0 0 .6em}.awbc ol{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:.25em .5em}.awbc li{display:inline-flex;align-items:center}.awbc li+li:before{content:"\203A";color:#999;margin-right:.5em}.awbc a{text-decoration:none}</style>' . "\n";
}, 22);

/* One BreadcrumbList only: drop any other, then emit ours (matching the visible trail) */
add_filter('rank_math/json_ld', function ($d) {
  if (!is_array($d) || !awbc_trail()) return $d;
  foreach ($d as $k => $v) if (isset($v['@type']) && $v['@type'] === 'BreadcrumbList') unset($d[$k]);
  return $d;
}, 98);
add_action('wp_head', function () {
  $t = awbc_trail(); if (!$t) return;
  $items = [];
  foreach ($t as $i => $c) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => wp_strip_all_tags($c[0]), 'item' => (string) $c[1]];
  echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 23);
