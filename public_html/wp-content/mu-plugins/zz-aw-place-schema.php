<?php
/* zz-aw-place-schema (Phase 2, 2026-12-09): JSON-LD for aw_place pages that matches what the visitor
   actually sees: a Place / TouristAttraction (the type is chosen from the place's aw_type) carrying the
   name, URL, area + state/country, coordinates, phone and website whenever those real fields exist.
   Emits ONE node built only from our own fields; hides every property it does not have.
   Never duplicates a type: any Place/TouristAttraction node Rank Math may add is removed first.
   The visible breadcrumb trail + its BreadcrumbList live in zz-aw-breadcrumbs.php; area FAQPage lives in
   zz-aw-area-faq.php. Place pages stay noindex,follow (unchanged) - this only adds structured data.
   No ads, no remote calls. Undo: delete this file. */
if (!defined('ABSPATH')) exit;

/* Pick the schema.org type that fits the place type; fall back to TouristAttraction. */
function awps_type($slugs) {
  $m = [
    'beach'          => 'Beach',
    'museum-gallery' => 'Museum',
    'national-park'  => 'Park',
    'nature-reserve' => 'Park',
    'mountain-peak'  => 'Mountain',
    'zoo-wildlife'   => 'Zoo',
    'historic-site'  => 'LandmarksOrHistoricalBuildings',
  ];
  foreach ((array) $slugs as $s) if (isset($m[$s])) return $m[$s];
  return 'TouristAttraction';
}

function awps_node() {
  if (!is_singular('aw_place')) return null;
  $id = (int) get_the_ID(); if (!$id) return null;
  $ty  = wp_get_object_terms($id, 'aw_type', ['fields' => 'slugs']);
  $url = get_permalink($id);
  $node = [
    '@context' => 'https://schema.org',
    '@type'    => awps_type(is_wp_error($ty) ? [] : $ty),
    'name'     => html_entity_decode(get_the_title($id), ENT_QUOTES),
    'url'      => $url,
    '@id'      => $url . '#place',
  ];
  $addr = [];
  $ar = wp_get_object_terms($id, 'aw_area', ['fields' => 'names']);
  if ($ar && !is_wp_error($ar) && $ar[0] !== '') $addr['addressLocality'] = html_entity_decode($ar[0], ENT_QUOTES);
  $so = wp_get_object_terms($id, 'aw_state');
  if ($so && !is_wp_error($so)) {
    $addr['addressRegion'] = function_exists('awbc_state_name') ? awbc_state_name($so[0]) : html_entity_decode($so[0]->name, ENT_QUOTES);
  }
  if ($addr) { $addr['@type'] = 'PostalAddress'; $node['address'] = $addr; }
  $lat = (float) get_post_meta($id, '_aw_lat', true);
  $lng = (float) get_post_meta($id, '_aw_lng', true);
  if ($lat && $lng) $node['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => $lat, 'longitude' => $lng];
  $phone = trim((string) get_post_meta($id, '_aw_phone', true));
  if ($phone !== '') $node['telephone'] = $phone;
  $web = trim((string) get_post_meta($id, '_aw_website', true));
  if ($web !== '') { $web = preg_match('#^https?://#i', $web) ? $web : 'https://' . $web; $node['sameAs'] = esc_url_raw($web); }
  return $node;
}

/* Emit our single node */
add_action('wp_head', function () {
  $n = awps_node(); if (!$n) return;
  echo '<script type="application/ld+json">' . wp_json_encode($n, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 25);

/* Never output the same type twice: drop any Place/TouristAttraction node Rank Math may add */
add_filter('rank_math/json_ld', function ($d) {
  if (!is_array($d) || !awps_node()) return $d;
  foreach ($d as $k => $v) {
    $t = $v['@type'] ?? ''; $ts = is_array($t) ? $t : [$t];
    if (array_intersect($ts, ['Place', 'TouristAttraction'])) unset($d[$k]);
  }
  return $d;
}, 97);
