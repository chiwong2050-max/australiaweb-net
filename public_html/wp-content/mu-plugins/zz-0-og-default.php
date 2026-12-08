<?php
// Default share image when a page has none (og-fix-20261103)
if(!is_admin() && PHP_SAPI!=='cli' && !(defined('DOING_AJAX')&&DOING_AJAX)){ ob_start(function($h){
  $p=stripos($h,'</head>'); if($p===false) return $h;
  $head=substr($h,0,$p); $img=content_url('uploads/og-share.png?v=20261103'); $add='';
  if(!preg_match('#property=["\']og:image["\']#i',$head)) $add.='<meta property="og:image" content="'.esc_attr($img).'"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">';
  if(!preg_match('#name=["\']twitter:card["\']#i',$head)) $add.='<meta name="twitter:card" content="summary_large_image">';
  if(!preg_match('#name=["\']twitter:image["\']#i',$head)) $add.='<meta name="twitter:image" content="'.esc_attr($img).'">';
  return $add? substr($h,0,$p).$add."\n".substr($h,$p) : $h;
}); }
