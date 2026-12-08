<?php
/* Plugin Name: ZZ Debrand (hide WordPress references) */
if (!defined('ABSPATH')) exit;
remove_action('wp_head','wp_generator');
add_filter('the_generator','__return_empty_string');
add_filter('show_admin_bar',function($s){return current_user_can('manage_options')?$s:false;},999);
add_action('wp_head',function(){ if(!is_admin_bar_showing()) echo "<style>#wpadminbar{display:none!important}html{margin-top:0!important}</style>\n"; },1);
function zzdb_strip_ver($src){ if(strpos($src,'ver='.get_bloginfo('version'))!==false) $src=remove_query_arg('ver',$src); return $src; }
add_filter('style_loader_src','zzdb_strip_ver',999); add_filter('script_loader_src','zzdb_strip_ver',999);
add_filter('login_headerurl',function(){return home_url('/');});
add_filter('login_headertext',function(){return get_bloginfo('name');});
add_action('login_head',function(){
  $logo=''; $id=get_theme_mod('custom_logo'); if($id){$u=wp_get_attachment_image_url($id,'medium'); if($u)$logo=$u;}
  if(!$logo && has_site_icon()) $logo=get_site_icon_url(192);
  echo '<style>#login h1 a{'.($logo?'background-image:url('.esc_url($logo).')!important;background-size:contain!important;width:200px!important;height:84px!important;text-indent:-9999px;':'background:none!important;text-indent:0!important;width:auto!important;height:auto!important;font-size:24px;font-weight:700;color:#222;').'}</style>';
});
add_filter('admin_footer_text',function(){return '';},999);
function zzdb_filter($h){
  if(stripos($h,'aw-one-audio')===false && stripos($h,'</body>')!==false){ $h=preg_replace('#</body>#i','<script>/*aw-one-audio*/document.addEventListener("play",e=>{document.querySelectorAll("audio").forEach(a=>{if(a!==e.target)a.pause()})},true)</script></body>',$h,1); }
  $y=date('Y'); $n=esc_html(get_bloginfo('name'));
  $pats=[
   '#(?:Proudly\s+)?[Pp]owered\s+by\s*(?:<a[^>]*>)?\s*BuddyX(?:\s+WordPress)?(?:\s+Theme)?\s*(?:</a>)?#i',
   '#(?:Proudly\s+)?[Pp]owered\s+by\s*(?:<a[^>]*>)?\s*WordPress\s*(?:</a>)?\.?#i',
   '#Theme(?:\s*:)?\s*(?:<a[^>]*>)?\s*BuddyX\s*(?:</a>)?(?:\s*by\s*(?:<a[^>]*>)?[^<]*(?:</a>)?)?#i',
   '#<!--[^>]*?WordPress[^>]*?-->#i',
   '#<meta\s+name=["\']generator["\'][^>]*>#i',
   '#<a[^>]*href=["\']https?://(?:[a-z]+\.)?wordpress\.org/?["\'][^>]*>.*?</a>#is',
  ];
  $h=preg_replace($pats,'',$h);
  $h=preg_replace('#\s*\|\s*(?=</(?:div|p|span)>)#','',$h);
  return $h;
}
add_action('template_redirect',function(){ if(is_admin()||wp_doing_ajax()||(defined('REST_REQUEST')&&REST_REQUEST)||is_feed()) return; ob_start('zzdb_filter'); },0);
add_filter('get_the_generator_rss2','__return_empty_string'); add_filter('get_the_generator_atom','__return_empty_string');
add_filter('get_the_generator_rdf','__return_empty_string'); add_filter('get_the_generator_comment','__return_empty_string');
add_action('wp_before_admin_bar_render',function(){global $wp_admin_bar; $wp_admin_bar->remove_node('wp-logo');},0);

/* nowpbrand-20261106 extras */
remove_action('wp_head','rsd_link');
remove_action('wp_head','wlwmanifest_link');
remove_action('wp_head','wp_shortlink_wp_head');
remove_action('wp_head','rest_output_link_wp_head',10);
remove_action('template_redirect','rest_output_link_header',11);
add_action('wp_head', function(){
  if (is_admin()) return;
  $ico = home_url('/favicon.ico');
  $apple = home_url('/apple-touch-icon.png');
  $png = home_url('/wp-content/uploads/site-icons/icon-192.png');
  if (has_site_icon()) {
    // WP already prints site icon links; still ensure apple + ico
  }
  echo '<link rel="icon" href="'.esc_url($ico).'" sizes="any">'."\n";
  echo '<link rel="icon" type="image/png" href="'.esc_url($png).'" sizes="192x192">'."\n";
  echo '<link rel="apple-touch-icon" href="'.esc_url($apple).'">'."\n";
}, 1);

add_action('wp_footer',function(){ if(is_admin()) return; static $d=0; if($d++) return; echo '<script>/*aw-one-audio*/document.addEventListener("play",e=>{document.querySelectorAll("audio").forEach(a=>{if(a!==e.target)a.pause()})},true)</script>'; },99);
