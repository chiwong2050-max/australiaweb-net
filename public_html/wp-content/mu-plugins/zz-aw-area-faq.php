<?php
/* zz-aw-area-faq (Phase 2, 2026-12-09): a short, honest FAQ on area/town/suburb pages, built only from
   our own data - how many places are listed and the main kinds of places. Adds a matching FAQPage
   JSON-LD for exactly the questions shown. Renders nothing when there is no data, so no empty heading
   ever appears. Adds no ads and does not touch robots or sitemaps.
   Undo: delete this file. */
if (!defined('ABSPATH')) exit;

function awaf_ctx() {
  if (!is_tax('aw_area')) return null;
  $o = get_queried_object();
  return ($o && !empty($o->term_id)) ? $o : null;
}
function awaf_types($o) {
  $k = 'awaf_t_' . $o->term_id; $c = wp_cache_get($k, 'awaf'); if (is_array($c)) return $c;
  global $wpdb; $P = $wpdb->posts; $R = $wpdb->term_relationships; $X = $wpdb->term_taxonomy; $T = $wpdb->terms;
  $c = $wpdb->get_results($wpdb->prepare(
    "SELECT t.name n,COUNT(DISTINCT p.ID) c FROM $R ar JOIN $P p ON p.ID=ar.object_id AND p.post_type='aw_place' AND p.post_status='publish'
     JOIN $R tr ON tr.object_id=p.ID JOIN $X x ON x.term_taxonomy_id=tr.term_taxonomy_id AND x.taxonomy='aw_type'
     JOIN $T t ON t.term_id=x.term_id WHERE ar.term_taxonomy_id=%d GROUP BY t.term_id ORDER BY c DESC LIMIT 5",
    (int) $o->term_taxonomy_id), ARRAY_A);
  if (!is_array($c)) $c = [];
  wp_cache_set($k, $c, 'awaf', 6 * HOUR_IN_SECONDS);
  return $c;
}
/* Real question/answer pairs (visible text and schema come from the same list) */
function awaf_qa() {
  static $qa = null; if ($qa !== null) return $qa; $qa = [];
  $o = awaf_ctx(); if (!$o) return $qa;
  $count = (int) $o->count; if ($count < 1) return $qa;
  $qa[] = [awui('How many places are listed here?'), awui('{n} places are listed here.', ['{n}' => number_format_i18n($count)])];
  $ty = awaf_types($o);
  if ($ty) {
    $bits = [];
    foreach (array_slice($ty, 0, 4) as $t) $bits[] = html_entity_decode($t['n']) . ' (' . number_format_i18n((int) $t['c']) . ')';
    $qa[] = [awui('What can I see here?'), awui('The main kinds of places here are {list}.', ['{list}' => implode(', ', $bits)])];
  }
  return $qa;
}
function awaf_html() {
  $qa = awaf_qa(); if (!$qa) return '';
  $h = '<style>.awaf{margin:1.4em 0;max-width:900px}.awaf h2{font-size:1.1em;margin:0 0 .5em}.awaf h3{font-size:1em;margin:.9em 0 .2em}.awaf p{margin:0}</style>'
    . '<section class="awaf" aria-label="' . esc_attr(awui('Frequently asked questions')) . '"><h2>' . esc_html(awui('Frequently asked questions')) . '</h2>';
  foreach ($qa as $q) $h .= '<h3>' . esc_html($q[0]) . '</h3><p>' . esc_html($q[1]) . '</p>';
  return $h . '</section>';
}
add_action('loop_start', function ($q) {
  if (!awaf_ctx()) return;
  if ($q->is_main_query() && awaf_qa() && !doing_filter('render_block')) echo awaf_html();
}, 7);
add_action('wp_head', function () {
  $qa = awaf_qa(); if (!$qa) return;
  $e = [];
  foreach ($qa as $q) $e[] = ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]];
  echo '<script type="application/ld+json">' . wp_json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $e], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>' . "\n";
}, 24);
