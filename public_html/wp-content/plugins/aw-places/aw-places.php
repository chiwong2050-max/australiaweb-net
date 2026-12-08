<?php
/*
Plugin Name: AW Places
Description: Places to visit at /places/{state}/{slug}/, with State, Area and Type taxonomies. Empty archives and the places/listings sections stay noindex and out of the sitemap until content exists.
Version: 1.0.0
*/
if (!defined('ABSPATH')) exit;
const AW_STATES = ['nsw'=>'New South Wales','vic'=>'Victoria','qld'=>'Queensland','wa'=>'Western Australia','sa'=>'South Australia','tas'=>'Tasmania','act'=>'Australian Capital Territory','nt'=>'Northern Territory'];

add_action('init', function () {
  register_taxonomy('aw_state', ['aw_place'], ['label'=>'States','public'=>true,'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,'rewrite'=>['slug'=>'places/state','with_front'=>false]]);
  register_taxonomy('aw_area', ['aw_place'], ['label'=>'Areas','public'=>true,'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,'rewrite'=>['slug'=>'places/area','with_front'=>false,'hierarchical'=>true]]);
  register_taxonomy('aw_type', ['aw_place'], ['label'=>'Place types','public'=>true,'hierarchical'=>true,'show_in_rest'=>true,'show_admin_column'=>true,'rewrite'=>['slug'=>'places/type','with_front'=>false]]);
  register_post_type('aw_place', ['label'=>'Places','labels'=>['singular_name'=>'Place','add_new_item'=>'Add place'],'public'=>true,'show_in_rest'=>true,'rest_base'=>'places','menu_icon'=>'dashicons-location-alt','has_archive'=>'places','supports'=>['title','editor','excerpt','thumbnail','custom-fields','revisions'],'rewrite'=>['slug'=>'places/%aw_state%','with_front'=>false]]);
  foreach (['lat','lng','source','source_id','licence','address','website'] as $k)
    register_post_meta('aw_place', "_aw_$k", ['type'=>'string','single'=>true,'show_in_rest'=>true,'auth_callback'=>fn()=>current_user_can('edit_posts')]);
}, 5);

add_filter('post_type_link', function ($link, $post) {
  if ($post->post_type !== 'aw_place') return $link;
  $t = wp_get_object_terms($post->ID, 'aw_state', ['fields'=>'slugs']);
  return str_replace('%aw_state%', $t && !is_wp_error($t) ? $t[0] : 'australia', $link);
}, 10, 2);

register_activation_hook(__FILE__, function () {
  do_action('init');
  foreach (AW_STATES as $s=>$n) if (!term_exists($s,'aw_state')) wp_insert_term($n,'aw_state',['slug'=>$s]);
  foreach (['Attraction','Beach','National park','Lookout','Waterfall','Museum & gallery','Zoo & wildlife','Theme park','Walk & trail','Historic site','Hidden gem'] as $n) if (!term_exists(sanitize_title($n),'aw_type')) wp_insert_term($n,'aw_type');
  flush_rewrite_rules();
});
register_deactivation_hook(__FILE__, 'flush_rewrite_rules');

/* Is the current new-section view empty (or a section not launched yet)? */
function aw_new_section_noindex() {
  if (is_post_type_archive('aw_place') || is_tax(['aw_state','aw_area','aw_type'])) {
    global $wp_query; return $wp_query->found_posts < 3;
  }
  if (is_post_type_archive('at_biz_dir') || is_tax(['at_biz_dir-category','at_biz_dir-location','at_biz_dir-tags','atbdp_listing_types'])) {
    global $wp_query; return $wp_query->found_posts < 3;
  }
  return false;
}
add_filter('rank_math/frontend/robots', function ($r) { if (aw_new_section_noindex()) { $r['index']='noindex'; $r['follow']='follow'; } return $r; }, 99);
add_filter('wp_robots', function ($r) { if (aw_new_section_noindex()) { $r['noindex']=true; $r['follow']=true; } return $r; }, 99);

/* Keep new types/taxonomies out of the Rank Math + core sitemaps until there is real content. Flip via option aw_sitemap_live. */
$aw_hide = fn() => !get_option('aw_sitemap_live');
add_filter('rank_math/sitemap/exclude_post_type', function ($ex, $type) use ($aw_hide) { return in_array($type, ['aw_place','at_biz_dir'], true) && $aw_hide() ? true : $ex; }, 10, 2);
add_filter('rank_math/sitemap/exclude_taxonomy', function ($ex, $tax) use ($aw_hide) { return in_array($tax, ['aw_state','aw_area','aw_type','at_biz_dir-category','at_biz_dir-location','at_biz_dir-tags','atbdp_listing_types'], true) && $aw_hide() ? true : $ex; }, 10, 2);
add_filter('wp_sitemaps_post_types', function ($t) { unset($t['aw_place'], $t['at_biz_dir']); return $t; });
add_filter('wp_sitemaps_taxonomies', function ($t) { foreach (['aw_state','aw_area','aw_type','at_biz_dir-category','at_biz_dir-location','at_biz_dir-tags','atbdp_listing_types'] as $x) unset($t[$x]); return $t; });

/* Stable sitemap pagination: Rank Math orders by post_modified only; bulk-imported places share timestamps, so add an ID tiebreaker. */
add_filter('query', function ($q) { if (strpos($q, "'aw_place'") !== false && strpos($q, 'rank_math_robots') !== false) $q = preg_replace('/ORDER BY\s+(\w+\.)?post_modified\s+(ASC|DESC)\s+LIMIT/i', 'ORDER BY $1post_modified $2, $1ID $2 LIMIT', $q); return $q; });
