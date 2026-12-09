<?php
/* zz-aw-country-info (Phase 2, 2026-12-09): a "Local information" block on world country pages
   (/world/<country>/): currency, languages, emergency number, driving side and country calling code,
   plus a few ready-made links to the country's own place-type pages. All facts come from the small
   static file aw-country-info.json (REST Countries, CC BY-SA 4.0; Wikidata, CC0). Renders nothing when
   the country is not in the file, so no empty heading ever shows. Appends after the country's own
   content; adds no ads and does not touch robots or sitemaps.
   Undo: delete this file and aw-country-info.json. */
if (!defined('ABSPATH')) exit;

function awci_data() {
  static $d = null; if ($d !== null) return $d;
  $f = __DIR__ . '/aw-country-info.json';
  $j = is_readable($f) ? json_decode((string) file_get_contents($f), true) : null;
  return $d = (is_array($j) ? $j : []);
}
function awci_cc() {
  if (!is_page()) return '';
  $o = get_queried_object(); if (!$o) return '';
  $cc = (string) get_post_meta($o->ID, '_aww_hub_cc', true);
  if ($cc === '') $cc = (string) get_post_meta($o->ID, '_aw_world_hub', true); // live country pages store the hub here
  $cc = strtoupper($cc);
  return preg_match('/^[A-Z]{2}$/', $cc) ? $cc : '';
}
/* The country's own type pages that really have places (so we never link to a 404) */
function awci_types($cc) {
  $k = 'awci_t_' . $cc; $c = get_transient($k); if (is_array($c)) return $c;
  $c = [];
  if (function_exists('aww_country') && ($ctry = aww_country($cc)) && !empty($ctry['tt'])) {
    global $wpdb; $P = $wpdb->posts; $R = $wpdb->term_relationships; $X = $wpdb->term_taxonomy; $T = $wpdb->terms;
    $c = $wpdb->get_results($wpdb->prepare(
      "SELECT t.slug s,t.name n,COUNT(*) c FROM $R r JOIN $P p ON p.ID=r.object_id AND p.post_status='publish'
       JOIN $R r2 ON r2.object_id=p.ID JOIN $X x ON x.term_taxonomy_id=r2.term_taxonomy_id AND x.taxonomy='aw_type'
       JOIN $T t ON t.term_id=x.term_id WHERE r.term_taxonomy_id=%d GROUP BY t.term_id ORDER BY c DESC LIMIT 4",
      (int) $ctry['tt']), ARRAY_A);
    if (!is_array($c)) $c = [];
  }
  set_transient($k, $c, 12 * HOUR_IN_SECONDS);
  return $c;
}
function awci_html() {
  $cc = awci_cc(); if ($cc === '') return '';
  $c = awci_data(); if (empty($c[$cc]) || !is_array($c[$cc])) return '';
  $c = $c[$cc]; $name = (string) ($c['name'] ?? $cc);
  $rows = '';
  $row = function ($label, $val) { return ($val === '' || $val === null) ? '' : '<dt>' . esc_html($label) . '</dt><dd>' . esc_html($val) . '</dd>'; };
  if (!empty($c['currency'])) $rows .= $row(awui('Currency'), (string) $c['currency']);
  if (!empty($c['languages']) && is_array($c['languages'])) $rows .= $row(awui('Languages'), implode(', ', $c['languages']));
  if (!empty($c['emergency'])) $rows .= $row(awui('Emergency number'), (string) $c['emergency']);
  if (!empty($c['driving'])) $rows .= $row(awui('Driving side'), $c['driving'] === 'left' ? awui('Left') : ($c['driving'] === 'right' ? awui('Right') : (string) $c['driving']));
  if (!empty($c['calling'])) $rows .= $row(awui('Country calling code'), (string) $c['calling']);
  if ($rows === '') return '';
  $h = '<style>.awci{margin:1.2em 0;max-width:900px;border:1px solid #e3e3e3;border-radius:10px;padding:.7em 1em}.awci h2{font-size:1.05em;margin:0 0 .4em}.awci dl{display:grid;grid-template-columns:auto 1fr;gap:.25em .9em;margin:0}.awci dt{color:#555;font-weight:600}.awci dd{margin:0}.awci-ex{font-size:.92em;margin:.6em 0 0}.awci-cr{font-size:.8em;color:#666;margin:.5em 0 0}</style>'
    . '<section class="awci" aria-label="' . esc_attr(awui('Local information')) . '"><h2>' . esc_html(awui('Local information')) . '</h2><dl>' . $rows . '</dl>';
  $ty = awci_types($cc);
  if ($ty && function_exists('aww_country') && ($ctry = aww_country($cc))) {
    $ex = [];
    foreach ($ty as $t) $ex[] = '<a href="' . esc_url(home_url('/world/' . $ctry['slug'] . '/type/' . $t['s'] . '/')) . '">' . esc_html(html_entity_decode($t['n'])) . ' in ' . esc_html($name) . '</a>';
    if ($ex) $h .= '<p class="awci-ex"><strong>' . esc_html(awui('Search examples')) . ':</strong> ' . implode(' · ', $ex) . '</p>';
  }
  $h .= '<p class="awci-cr">' . esc_html(awui('Sources')) . ': <a href="https://restcountries.com/" rel="noopener nofollow" target="_blank">REST Countries</a> (CC BY-SA 4.0) · <a href="https://www.wikidata.org/" rel="noopener nofollow" target="_blank">Wikidata</a> (CC0). Check current details before you travel.</p></section>';
  return $h;
}
add_filter('the_content', function ($html) {
  if (!in_the_loop() || !is_main_query() || doing_filter('get_the_excerpt')) return $html;
  static $done = false; if ($done || awci_cc() === '') return $html; $done = true;
  return $html . awci_html();
}, 99);
