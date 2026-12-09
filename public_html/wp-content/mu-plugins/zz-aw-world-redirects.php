<?php
/* aw-report-fixes-20261205: 301s for /world/ + place URLs whose country slug changed (gc, sg, sa hub, american-oceania, us-puerto-rico, us-us-virgin-islands)
   and renamed town (area) slugs (*-gc, *-sg). Map: aw-world-redirects.json (same folder).
   Runs on 404s, and also on old /places/{code}/{slug}/ URLs that WP still resolves by post name.
   Undo: delete this file and the json (see /root/bk/aw-report-fixes-20261205/UNDO.sh). */
if(!defined('ABSPATH')) exit;
add_action('template_redirect',function(){
  $path=(string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH);
  if(!preg_match('#^/(world|places)/#',$path)) return;
  $f=__DIR__.'/aw-world-redirects.json'; if(!is_readable($f)) return;
  /* Phase 3: keep the ~99 KB map in the object cache (Redis on the live server) instead of reading + json_decoding
     the file on every /world/ and /places/ request. Keyed by file mtime so edits are picked up. No behaviour change. */
  $mk='aw_wr_'.filemtime($f); $m=wp_cache_get($mk,'awwr');
  if(!is_array($m)){ $m=json_decode((string)file_get_contents($f),true); if(!is_array($m)) return; wp_cache_set($mk,$m,'awwr',DAY_IN_SECONDS); }
  $to=null; $home=home_url('/');
  if(preg_match('#^/world/([^/]+)/(.*)$#',$path,$x) && isset($m['hubs'][$x[1]])){ $n=$m['hubs'][$x[1]]; $to=$n==='*world'?$home.'world/':$home.'world/'.$n.'/'.$x[2]; }
  elseif(preg_match('#^/places/state/([^/]+)/#',$path,$x) && isset($m['states'][$x[1]])){ $n=$m['states'][$x[1]]; $to=$n==='*world'?$home.'world/':$home.'world/'.$n.'/'; }
  elseif(preg_match('#^/places/area/([^/]+)/(.*)$#',$path,$x) && isset($m['areas'][$x[1]])){ $to=$home.'places/area/'.$m['areas'][$x[1]].'/'.$x[2]; }
  elseif(preg_match('#^/places/([^/]+)/([^/]+)/?$#',$path,$x) && isset($m['states'][$x[1]]) && !in_array($x[1],['state','area'],true)){
    $p=get_posts(['name'=>$x[2],'post_type'=>'aw_place','post_status'=>'publish','numberposts'=>1,'fields'=>'ids','no_found_rows'=>true]); if($p) $to=get_permalink($p[0]); }
  if($to){ $q=(string)parse_url($_SERVER['REQUEST_URI'],PHP_URL_QUERY); if($q!=='') $to.='?'.$q; wp_redirect($to,301); exit; }
},1);
