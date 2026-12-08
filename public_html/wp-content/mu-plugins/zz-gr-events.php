<?php
/* growth-recipe-20261111: upcoming aw_event URLs in their own sitemap (past events left out). */
if (!defined('ABSPATH')) exit;
function grev_cfg() {
  $h = preg_replace('/^www\./', '', parse_url(home_url(), PHP_URL_HOST));
  $m = ['australiaweb.net'=>['aw_event','aw_ev_end'], 'localaus.xyz'=>['la_event','_lae_end']];
  return $m[$h] ?? null;
}
add_action('wp_loaded', function () {
  $u = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
  if ($u !== '/events-sitemap.xml' || !($c = grev_cfg())) return;
  $ids = get_posts(['post_type'=>$c[0],'post_status'=>'publish','numberposts'=>5000,'fields'=>'ids',
    'meta_query'=>[['key'=>$c[1],'value'=>time() - 86400,'compare'=>'>=','type'=>'NUMERIC']]]);
  nocache_headers();
  header('Content-Type: application/xml; charset=UTF-8');
  header('X-Robots-Tag: noindex, follow');
  echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
  foreach ($ids as $id) {
    echo '<url><loc>'.esc_url(get_permalink($id)).'</loc><lastmod>'.esc_html(get_post_modified_time('c', true, $id)).'</lastmod></url>'."\n";
  }
  echo '</urlset>';
  exit;
}, 1);
add_filter('rank_math/sitemap/index', function ($xml) {
  if (!grev_cfg()) return $xml;
  return $xml.'<sitemap><loc>'.esc_url(home_url('/events-sitemap.xml')).'</loc><lastmod>'.gmdate('c').'</lastmod></sitemap>'."\n";
}, 21);
add_filter('robots_txt', function ($o) {
  if (!grev_cfg()) return $o;
  return rtrim($o)."\nSitemap: ".home_url('/events-sitemap.xml')."\n";
}, 99);
