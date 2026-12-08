<?php
/* Plugin Name: CATX Nearby from our other apps (shared, same file on every site). Shows up to 6 relevant nearby places (<=5 km) from sister apps on indexable place pages only. Data: {prefix}catx_nearby, rebuilt nightly by /root/catx-nearby/nightly.sh. Undo: /root/catx-nearby/undo.sh */
if (!defined('ABSPATH')) exit;
function cxn_cfg(){ $h=preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST)));
  $c=['australiaweb.net'=>['pt'=>'aw_place'],'ausstay.app'=>['pt'=>'ast_listing'],'localaus.xyz'=>['pt'=>'at_biz_dir'],'localusa.app'=>['pt'=>'at_biz_dir'],
      'findacarer.app'=>['pt'=>'fc_listing'],'ourfaith.app'=>['pt'=>'church'],'eatzap.app'=>['fn'=>'ez'],'opencare.help'=>['fn'=>'oc']];
  return $c[$h]??null; }
function cxn_key(){ $c=cxn_cfg(); if(!$c||is_admin()||is_feed()||is_preview()) return null;
  if(!empty($c['pt'])) return is_singular($c['pt'])?(string)get_queried_object_id():null;
  if($c['fn']==='ez'&&function_exists('ezp_ctx')){ $x=ezp_ctx(); return ($x&&$x['t']==='place'&&!empty($x['p']->id))?(string)$x['p']->id:null; }
  if($c['fn']==='oc'){ $s=get_query_var('oc_s'); return $s?sanitize_title($s):null; }
  return null; }
function cxn_tr(){ static $t=null; if($t===null){ $t=json_decode((string)@file_get_contents(__DIR__.'/catx-nearby-i18n.json'),true); if(!is_array($t)) $t=[]; $t=array_change_key_case($t,CASE_LOWER); } return $t; }
function cxn_langs(){ $h=preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST))); $b='zh es fr de ja ko ar vi hi it pt el pa tl ne ur fa tr th id ta';
  $m=['australiaweb.net'=>'zh zh-hant ja ko de fr es id vi hi th ms it nl pt ar tl','ausstay.app'=>'zh ja ko de fr es','localaus.xyz'=>'zh vi ar pa el it hi ko',
      'localusa.app'=>'es zh zh-hant tl vi ar fr ko ru pt ht hi de pl it ur fa ja gu bn'];
  return explode(' ',$m[$h]??$b); }
function cxn_s($l,$k,$en){ $t=cxn_tr(); return $t[$l][$k]??$en; }
function cxn_html($rows,$l='en'){ $rtl=in_array($l,['ar','ur','fa'],true);
  $o='<section class="cxn" aria-labelledby="cxn-h"'.($l!=='en'?' lang="'.esc_attr($l).'"'.($rtl?' dir="rtl"':''):'').'><h2 id="cxn-h" data-cxk="h2">'.esc_html(cxn_s($l,'h2','Nearby from our other apps')).'</h2>';
  foreach($rows as $g){ if(empty($g['i'])) continue; $o.='<h3 data-cxk="'.esc_attr($g['s']??'').'">'.esc_html(cxn_s($l,$g['s']??'',$g['h'])).'</h3><ul>';
    foreach(array_slice($g['i'],0,3) as $i) $o.='<li><a href="'.esc_url($i['u']).'">'.esc_html($i['n']).'</a> <span>'.esc_html(number_format((float)$i['d'],1)).' km</span></li>';
    $o.='</ul>'; }
  $o.='<p class="cxn-n" data-cxk="note">'.esc_html(cxn_s($l,'note','Distances are approximate. Check details before you go.')).'</p></section>';
  if($l==='en'){ $t=cxn_tr(); $d=[]; foreach(cxn_langs() as $x) if(isset($t[$x])) $d[$x]=$t[$x];
    /* visitor-chosen language (shared catx_lang cookie / catx_vl_lang); Google gets the English that matches the English page */
    if($d) $o.='<script>(function(){var T='.wp_json_encode($d,JSON_UNESCAPED_UNICODE).',c=null;try{c=localStorage.getItem("catx_vl_lang")}catch(e){}if(!c){var m=document.cookie.match(/(?:^|; )catx_lang=([a-zA-Z-]+)/);c=m&&m[1]}if(!c)return;c=c.toLowerCase();if(c==="fil")c="tl";var t=T[c];if(!t)return;var s=document.querySelector("section.cxn");if(!s)return;s.lang=c;if(/^(ar|ur|fa)$/.test(c))s.dir="rtl";s.querySelectorAll("[data-cxk]").forEach(function(e){var v=t[e.getAttribute("data-cxk")];if(v)e.textContent=v})})();</script>'; }
  return $o
   .'<style>.cxn{max-width:1100px;margin:28px auto;padding:16px 18px;border:1px solid #e3e6ea;border-radius:12px;background:#fff;font-size:15px;line-height:1.5}.cxn h2{font-size:20px;margin:0 0 6px}.cxn h3{font-size:16px;margin:12px 0 4px}.cxn ul{margin:0;padding-left:18px}.cxn li{margin:2px 0}.cxn li span,.cxn-n{color:#667;font-size:13px}.cxn-n{margin:10px 0 0}</style>'; }
add_action('template_redirect',function(){ $k=cxn_key(); if($k===null) return; global $wpdb;
  $j=$wpdb->get_var($wpdb->prepare("SELECT j FROM {$wpdb->prefix}catx_nearby WHERE k=%s",$k)); if(!$j) return;
  $rows=json_decode($j,true); if(!is_array($rows)||!$rows) return; $n=0; foreach($rows as $g) $n+=count($g['i']??[]); if($n<1) return;
  ob_start(function($b) use($rows){ if(stripos($b,'</html>')===false) return $b;
    $hp=stripos($b,'</head>'); $head=$hp?substr($b,0,$hp):'';
    if(preg_match('~<meta[^>]+name=["\'](?:robots|googlebot)["\'][^>]*noindex~i',$head)||preg_match('~<meta[^>]+content=["\'][^"\']*noindex[^>]+name=["\']robots~i',$head)) return $b;
    foreach(headers_list() as $h) if(stripos($h,'x-robots-tag')===0&&stripos($h,'noindex')!==false) return $b;
    if(strpos($b,'class="cxn"')!==false) return $b;
    $l='en'; if(preg_match('~<html[^>]*\slang=["\']([a-zA-Z-]+)~',$b,$m)){ $x=strtolower($m[1]); $t=cxn_tr(); if(isset($t[$x])) $l=$x; elseif(isset($t[substr($x,0,2)])&&strpos($x,'zh-')!==0) $l=substr($x,0,2); elseif(in_array($x,['zh-tw','zh-hk','zh-hant-tw'],true)) $l='zh-hant'; elseif(strpos($x,'zh')===0) $l='zh'; }
    $html=cxn_html($rows,$l);
    $p=strripos($b,'</main>'); if($p===false) $p=stripos($b,'<footer'); if($p===false) $p=strripos($b,'</body>'); if($p===false) return $b;
    return substr($b,0,$p).$html.substr($b,$p); });
},1);
