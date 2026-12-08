<?php
// Point pages that only have the site-wide default share image at a per-page card (/og-card.php). share-20261103. Undo: delete this file.
if(is_admin() || PHP_SAPI==='cli' || (defined('DOING_AJAX')&&DOING_AJAX)) return;
if(stripos($_SERVER['HTTP_USER_AGENT']??'','aw-og-card')!==false) return;
ob_start(function($h){
  $p=stripos($h,'</head>'); if($p===false) return $h;
  $path=strtok($_SERVER['REQUEST_URI']??'/','?#'); if($path==='/'||$path==='') return $h;
  $head=substr($h,0,$p);
  $none=!preg_match('#<meta property="og:image" content="([^"]+)"#',$head,$m);
  if(!$none && !preg_match('#/(og-share[^/]*|aw-share[^/]*|og-default[^/]*|[a-z-]*icon-?\d*[^/]*|og|logo[^/]*|cropped-[^/]*)\.(png|jpe?g|webp)#i',$m[1])) return $h;
  $q=$_SERVER['QUERY_STRING']??''; if($q!==''&&!preg_match('/^(id|song|item|listing|slug)=[A-Za-z0-9_-]{1,40}$/',$q)) $q='';
  $img=esc_url(home_url('/og-card.php?p='.rawurlencode($path.($q!==''?'?'.$q:''))));
  if($none) $head=preg_replace('#<meta name="twitter:image" content="[^"]*">#','',$head).'<meta property="og:image" content="'.$img.'"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:image" content="'.$img.'">';
  else $head=preg_replace('#<meta (property|name)="(og:image|twitter:image)" content="[^"]+">#','<meta $1="$2" content="'.$img.'">',$head);
  if(!preg_match('#name="twitter:card"#',$head)) $head.='<meta name="twitter:card" content="summary_large_image">';
  return $head.substr($h,$p);
});
