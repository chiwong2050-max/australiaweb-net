<?php
// Fill missing og:title/description/url + twitter title/desc from the page's own <title>, meta description and canonical (share-20261103). Undo: delete this file.
if(!is_admin() && PHP_SAPI!=='cli' && !(defined('DOING_AJAX')&&DOING_AJAX) && !(defined('REST_REQUEST')&&REST_REQUEST)){ ob_start(function($h){
  $p=stripos($h,'</head>'); if($p===false) return $h; $head=substr($h,0,$p); $add='';
  $has=function($k)use($head){return preg_match('#(property|name)=["\']'.preg_quote($k,'#').'["\']#i',$head);};
  $t=preg_match('#<title[^>]*>(.*?)</title>#is',$head,$m)?html_entity_decode(trim(strip_tags($m[1])),ENT_QUOTES,'UTF-8'):'';
  $d=preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)#i',$head,$m)?html_entity_decode($m[1],ENT_QUOTES,'UTF-8'):'';
  $u=preg_match('#<link[^>]+rel=["\']canonical["\'][^>]+href=["\']([^"\']+)#i',$head,$m)?html_entity_decode($m[1]):home_url(strtok($_SERVER['REQUEST_URI']??'/','#'));
  if($t!==''&&!$has('og:title')) $add.='<meta property="og:title" content="'.esc_attr($t).'">';
  if($d!==''&&!$has('og:description')) $add.='<meta property="og:description" content="'.esc_attr($d).'">';
  if(!$has('og:url')) $add.='<meta property="og:url" content="'.esc_url($u).'">';
  if(!$has('og:type')) $add.='<meta property="og:type" content="website">';
  if($t!==''&&!$has('twitter:title')) $add.='<meta name="twitter:title" content="'.esc_attr($t).'">';
  if($d!==''&&!$has('twitter:description')) $add.='<meta name="twitter:description" content="'.esc_attr($d).'">';
  return $add? substr($h,0,$p).$add."\n".substr($h,$p) : $h;
}); }
