<?php
/* Site icon guard: always output own icons, never WP default. */
function zz_siteicon_links(){ echo "<link rel=\"icon\" href=\"/favicon.ico\" sizes=\"any\"><link rel=\"icon\" type=\"image/png\" sizes=\"32x32\" href=\"/wp-content/uploads/site-icons/icon-32.png\"><link rel=\"icon\" type=\"image/png\" sizes=\"192x192\" href=\"/wp-content/uploads/site-icons/icon-192.png\"><link rel=\"apple-touch-icon\" href=\"/wp-content/uploads/site-icons/apple-touch-icon.png\">\n"; }
add_action("login_head","zz_siteicon_links",1);
add_action("admin_head","zz_siteicon_links",1);
add_action("wp_head",function(){ if(!has_site_icon()) zz_siteicon_links(); },1);
add_filter("get_site_icon_url",function($u,$s){ return $u?:home_url("/wp-content/uploads/site-icons/icon-".($s<=32?32:($s<=192?192:512)).".png"); },10,2);
add_filter("login_headerurl",function(){return home_url("/");});
add_action("login_head",function(){ echo "<style>.login h1 a{background-image:url(/wp-content/uploads/site-icons/icon-192.png)!important;background-size:contain!important}</style>"; },20);

/* Inject icon links into any HTML page (custom heads included) that lacks them. */
if(!is_admin() && PHP_SAPI!=='cli' && !(defined('DOING_AJAX')&&DOING_AJAX) && strpos($_SERVER['REQUEST_URI']??'','/wp-json')===false){
 ob_start(function($h){
  if(stripos($h,'</head>')===false || preg_match('/<link[^>]+rel=["\']?(shortcut )?icon/i',$h)) return $h;
  $l='<link rel="icon" href="/favicon.ico" sizes="any"><link rel="icon" type="image/png" sizes="32x32" href="/wp-content/uploads/site-icons/icon-32.png"><link rel="icon" type="image/png" sizes="192x192" href="/wp-content/uploads/site-icons/icon-192.png"><link rel="apple-touch-icon" href="/wp-content/uploads/site-icons/apple-touch-icon.png">';
  return preg_replace('~</head>~i',$l.'</head>',$h,1);
 });
}
