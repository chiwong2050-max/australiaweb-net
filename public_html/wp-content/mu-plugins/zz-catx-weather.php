<?php
/* catx-weather v1: Now + 3-day weather box (MET Norway, CC BY 4.0) on place/event pages. Undo: delete this file. */
if(!defined('ABSPATH')) exit;
add_action('wp_footer', function(){
  if(is_admin()||is_front_page()||is_home()||is_search()||is_404()) return;
  if(is_singular('gz_event')){ // Kumbivo events: city term -> kv_cities coords, date from gz_when
    global $wpdb; $id=get_the_ID(); $ts=strtotime((string)get_post_meta($id,'gz_when',true)); $c=null;
    foreach((array)wp_get_post_terms($id,'gz_city') as $t){ if(is_object($t)) $c=$wpdb->get_row($wpdb->prepare("SELECT lat,lng FROM kv_cities WHERE slug=%s OR name=%s LIMIT 1",$t->slug,$t->name)); if($c) break; }
    if($c) echo '<section class="cx-wx" data-wx-lat="'.esc_attr($c->lat).'" data-wx-lon="'.esc_attr($c->lng).'" data-wx-date="'.($ts?esc_attr(gmdate('Y-m-d',$ts)):'').'"></section>';
  } elseif(is_archive()) return;
  echo '<script src="/wx.js?v=3" defer></script>';
}, 50);
