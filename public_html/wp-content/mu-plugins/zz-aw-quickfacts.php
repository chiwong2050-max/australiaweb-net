<?php
/* zz-aw-quickfacts (Phase 2, 2026-12-09): a compact "Quick facts" card near the top of every
   aw_place page, plus an honest "still collecting" note when a place has almost no real data.
   Shows ONLY what exists (type/area/state, opening hours, website, phone, accessibility); hides empty rows.
   Does not repeat what other blocks already add (type/area/state links live in aw-home.php chips; Google/Apple
   directions live in zz-aw-mapdir.php; hours/phone/website prose lives in zz-cxe-show.php) - here they are plain text.
   A place page with too little data gets a small note + an outlined "Suggest a fix" link that jumps to the
   existing Report-a-problem button (#rp-box), not a new form. No remote calls. Undo: delete this file. */
if (!defined('ABSPATH')) exit;

function awqf_state_name($term) {
  if (defined('AWH_ST') && isset(AWH_ST[$term->slug][0])) return AWH_ST[$term->slug][0];
  return $term->name;
}
function awqf_access($id) {
  $map = ['yes' => 'Wheelchair accessible', 'limited' => 'Limited wheelchair access', 'no' => 'Not wheelchair accessible'];
  $out = [];
  $w = trim((string) get_post_meta($id, '_cxe_wheel', true));
  if ($w !== '') $out[] = $map[strtolower($w)] ?? $w;
  $osm = get_post_meta($id, '_cxe_osm', true);
  if ($osm) {
    $d = json_decode((string) $osm, true);
    $tags = is_array($d['t'] ?? null) ? $d['t'] : [];
    if ($w === '' && !empty($tags['wheelchair'])) $out[] = $map[strtolower($tags['wheelchair'])] ?? $tags['wheelchair'];
    if (($tags['toilets:wheelchair'] ?? '') === 'yes') $out[] = 'Accessible toilet';
    if (!empty($tags['wheelchair:description'])) $out[] = $tags['wheelchair:description'];
  }
  return implode(', ', array_unique($out));
}
function awqf_is_thin($id, $has_facts, $hours, $phone, $web) {
  if ($has_facts || $hours !== '' || $phone !== '' || $web !== '') return false;
  $wiki = function_exists('awpe_row') ? awpe_row($id) : [];
  if (!empty($wiki['extract'])) return false;
  if (get_post_meta($id, '_aw_photo', true) || get_post_meta($id, '_cxe_photo', true)) return false;
  return strlen(trim(wp_strip_all_tags((string) get_post_field('post_content', $id)))) < 80;
}

/* Quick facts card, prepended near the top of the place page */
add_filter('the_content', function ($html) {
  if (!is_singular('aw_place') || !in_the_loop() || !is_main_query() || doing_filter('get_the_excerpt')) return $html;
  static $done = false; if ($done) return $html; $done = true;
  $id = (int) get_the_ID();

  $ty = wp_get_object_terms($id, 'aw_type', ['fields' => 'names']);
  $ar = wp_get_object_terms($id, 'aw_area', ['fields' => 'names']);
  $so = wp_get_object_terms($id, 'aw_state');
  $hours = trim((string) get_post_meta($id, '_aw_hours', true)); if ($hours === '') $hours = trim((string) get_post_meta($id, '_cxe_hours', true));
  $web   = trim((string) get_post_meta($id, '_aw_website', true));
  $phone = trim((string) get_post_meta($id, '_aw_phone', true));
  $acc   = awqf_access($id);

  $rows = '';
  if ($ty && !is_wp_error($ty)) $rows .= '<dt>' . esc_html(awui('Place type')) . '</dt><dd>' . esc_html(implode(', ', $ty)) . '</dd>';
  if ($ar && !is_wp_error($ar)) $rows .= '<dt>' . esc_html(awui('Area')) . '</dt><dd>' . esc_html(implode(', ', $ar)) . '</dd>';
  if ($so && !is_wp_error($so)) $rows .= '<dt>' . esc_html(awui('State or country')) . '</dt><dd>' . esc_html(implode(', ', array_map('awqf_state_name', $so))) . '</dd>';
  if ($hours !== '') $rows .= '<dt>' . esc_html(awui('Opening hours')) . '</dt><dd>' . esc_html($hours) . '</dd>';
  if ($web !== '') { $u = preg_match('#^https?://#i', $web) ? $web : 'https://' . $web; $rows .= '<dt>' . esc_html(awui('Website')) . '</dt><dd><a href="' . esc_url($u) . '" rel="noopener nofollow" target="_blank">' . esc_html(preg_replace('#^https?://#i', '', $web)) . '</a></dd>'; }
  if ($phone !== '') $rows .= '<dt>' . esc_html(awui('Phone')) . '</dt><dd><a href="tel:' . esc_attr(preg_replace('/[^0-9+]/', '', $phone)) . '">' . esc_html($phone) . '</a></dd>';
  if ($acc !== '') $rows .= '<dt>' . esc_html(awui('Accessibility')) . '</dt><dd>' . esc_html($acc) . '</dd>';

  if ($rows === '') return $html; // nothing to show; the thin-data note (priority 30) handles near-empty pages

  $card = '<section class="awqf" aria-label="' . esc_attr(awui('Quick facts')) . '"><h2>' . esc_html(awui('Quick facts')) . '</h2><dl>' . $rows . '</dl></section>';
  return $card . $html;
}, 21);

/* Honest note for places with almost no real data */
add_filter('the_content', function ($html) {
  if (!is_singular('aw_place') || !in_the_loop() || !is_main_query() || doing_filter('get_the_excerpt')) return $html;
  static $done = false; if ($done) return $html; $done = true;
  $id = (int) get_the_ID();
  $hours = trim((string) get_post_meta($id, '_aw_hours', true)); if ($hours === '') $hours = trim((string) get_post_meta($id, '_cxe_hours', true));
  $web   = trim((string) get_post_meta($id, '_aw_website', true));
  $phone = trim((string) get_post_meta($id, '_aw_phone', true));
  $ty = wp_get_object_terms($id, 'aw_type', ['fields' => 'names']);
  $has_facts = ($ty && !is_wp_error($ty));
  if (!awqf_is_thin($id, $has_facts, $hours, $phone, $web)) return $html;
  return $html . '<p class="awqf-thin">' . esc_html(awui('We are still collecting details about this place')) . ' <a class="awqf-fix" href="#rp-box">' . esc_html(awui('Suggest a fix')) . '</a></p>';
}, 30);

add_action('wp_head', function () {
  if (!is_singular('aw_place')) return;
  echo '<style id="awqf-css">.awqf{margin:.6em 0 1.2em;max-width:900px;border:1px solid #e3e3e3;border-radius:10px;padding:.7em 1em}.awqf h2{font-size:1.05em;margin:0 0 .4em}.awqf dl{display:grid;grid-template-columns:auto 1fr;gap:.25em .9em;margin:0}.awqf dt{color:#555;font-weight:600}.awqf dd{margin:0}.awqf-thin{font-size:.92em;color:#555}.awqf-fix{display:inline-block;border:1px solid currentColor;border-radius:8px;padding:.25em .7em;text-decoration:none}</style>' . "\n";
}, 21);
