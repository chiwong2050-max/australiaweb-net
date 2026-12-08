<?php
/* aw home "Explore the world" PREVIEW (2026-11-03). Only active with ?aw_preview=world on the front page.
   Go live: wp option update aw_home_world_live 1   |  Undo: wp option delete aw_home_world_live (or delete this file) */
if(!defined('ABSPATH')) exit;
function awhw_on(){ return is_front_page() && (get_option('aw_home_world_live') || (isset($_GET['aw_preview']) && $_GET['aw_preview']==='world')); }
function awhw_cont($cc){ static $m=null; if($m===null){ $m=[];
 $d=['Africa'=>'DZ AO BJ BW BF BI CV CM CF TD KM CG CD CI DJ EG GQ ER SZ ET GA GM GH GN GW KE LS LR LY MG MW ML MR MU MA MZ NA NE NG RW ST SN SC SL SO ZA SS SD TZ TG TN UG ZM ZW EH RE YT SH IO TF BV',
 'Asia'=>'AF AM AZ BH BD BT BN KH CN GE HK IN ID IR IQ IL JP JO KZ KW KG LA LB MO MY MV MN MM NP KP OM PK PS PH QA SA SG KR LK SY TW TJ TH TL TR TM AE UZ VN YE GC',
 'Europe'=>'AL AD AT BY BE BA BG HR CY CZ DK EE FO FI FR DE GI GR GG HU IS IE IM IT JE XK LV LI LT LU MT MD MC ME NL MK NO PL PT RO RU SM RS SK SI ES SE CH UA GB VA AX SJ',
 'Americas'=>'AG AR BS BB BZ BO BR CA CL CO CR CU DM DO EC SV GD GT GY HT HN JM MX NI PA PY PE KN LC VC SR TT US UY VE PR GL AI AW BM KY CW GF GP MQ MS SX TC VG VI BL MF PM BQ FK GS',
 'Oceania'=>'FJ KI MH FM NR NZ PW PG WS SB TO TV VU NC PF GU AS MP CK NU TK WF NF PN CX CC UM HM AQ'];
 foreach($d as $k=>$v) foreach(explode(' ',$v) as $c) $m[$c]=$k; } return $m[strtoupper($cc)]??'Other'; }
function awhw_data(){ $d=get_transient('awhw_data'); if(is_array($d)) return $d; if(!function_exists('aww_countries')) return [];
 $d=[]; foreach(aww_countries() as $c){ if((int)$c['n']<1||strtoupper($c['cc'])==='AU') continue; $d[awhw_cont($c['cc'])][]=[$c['cc'],trim(preg_replace('/\s*\(.*?\)\s*/',' ',$c['name'])),$c['slug'],(int)$c['n']]; }
 $o=['Asia','Europe','Americas','Africa','Oceania','Other']; $d=array_filter(array_replace(array_flip($o),$d),'is_array');
 foreach($d as &$l) usort($l,fn($a,$b)=>$b[3]<=>$a[3]); unset($l);
 set_transient('awhw_data',$d,6*HOUR_IN_SECONDS); return $d; }
function awhw_html(){ $d=awhw_data(); if(!$d) return ''; $h=home_url('/'); $n=0; $pl=0; foreach($d as $l){ $n+=count($l); foreach($l as $c) $pl+=$c[3]; }
 $o='<section class="awhw" id="world"><h2>🌏 Explore the world</h2><p class="awh-sub">Australia is home, but we now cover '.number_format($n).' more countries and '.number_format($pl).' places from open map data.</p>';
 $o.='<form class="awhw-s" action="'.esc_url($h).'" role="search"><input type="search" name="s" placeholder="Search any city, place or country…" aria-label="Search" id="awhw-q"><button>Search</button></form>';
 $o.='<div class="awhw-tabs" role="tablist">'; $i=0; foreach($d as $k=>$l){ $o.='<button type="button" role="tab" data-t="'.esc_attr($k).'"'.($i++?'':' class="on"').'>'.esc_html($k).' <small>'.count($l).'</small></button>'; } $o.='</div>';
 $i=0; foreach($d as $k=>$l){ $o.='<div class="aww-grid awhw-p" data-p="'.esc_attr($k).'"'.($i++?' hidden':'').'>'; foreach(array_slice($l,0,6) as $c) $o.='<a class="aww-c" href="'.esc_url($h.'world/'.$c[2].'/').'"><span>'.aww_flag($c[0]).'</span><b>'.esc_html($c[1]).'</b><small>'.number_format($c[3]).' places</small></a>'; $o.='</div>'; }
 $o.='<a class="aww-world-cta" href="'.esc_url($h.'world/').'">See all countries →</a><p class="awh-credit">Place data © <a href="https://www.openstreetmap.org/copyright" rel="nofollow">OpenStreetMap contributors</a>, ODbL.</p></section>';
 $o.='<script>document.addEventListener("click",function(e){var b=e.target.closest(".awhw-tabs button");if(!b)return;document.querySelectorAll(".awhw-tabs button").forEach(function(x){x.classList.toggle("on",x===b)});document.querySelectorAll(".awhw-p").forEach(function(p){p.hidden=p.dataset.p!==b.dataset.t})});</script>';
 return $o; }
add_filter('the_content',function($h){ if(!awhw_on()||!in_the_loop()) return $h; $w=awhw_html(); if(!$w) return $h;
 /* insert after the "Browse by area" section if present, else append */
 /* aw-report-fixes-20261205: world section sits lower, just before the "Run a tourism business?" call-to-action; fallback = after Browse by area */
 $c=strpos($h,'<section class="awh-cta">'); if($c!==false) return substr($h,0,$c).$w.substr($h,$c);
 $p=strpos($h,'<h2>Browse by area</h2>'); if($p!==false){ $e=strpos($h,'</section>',$p); if($e!==false) return substr($h,0,$e+10).$w.substr($h,$e+10); } return $h.$w; },120);
/* aw-report-fixes-20261205: four task buttons under the Australian intro (hero). Plain links, no ads, no scripts. */
add_filter('the_content',function($h){ if(!is_front_page()||!in_the_loop()||strpos($h,'awh-tasks')!==false) return $h;
 $p=strpos($h,'class="awh-hero"'); if($p===false) return $h; $e=strpos($h,'</section>',$p); if($e===false) return $h; $b=home_url('/');
 $t=[['🧭','Explore a place','States, towns and types',$b.'explore/',''],['🚻','Find a toilet','Free toilet finder (AussieLoo)','https://aussieloo.com/?utm_source=australiaweb&utm_medium=home_task',' rel="noopener"'],['🚗','Plan a road trip','Routes and itineraries',$b.'travel-road-trips/',''],['🛟','Travel safely','Emergency numbers and road safety',$b.'emergency-tips/','']];
 $o='<section class="awh-tasks" aria-label="What would you like to do?">'; foreach($t as $x) $o.='<a class="awh-task" href="'.esc_url($x[3]).'"'.$x[4].'><span aria-hidden="true">'.$x[0].'</span><b>'.esc_html($x[1]).'</b><small>'.esc_html($x[2]).'</small></a>'; $o.='</section>';
 return substr($h,0,$e+10).$o.substr($h,$e+10); },119);
add_action('wp_head',function(){ if(!is_front_page()) return; echo '<style>.awh-tasks{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin:14px 0}.awh-task{display:flex;flex-direction:column;gap:2px;padding:14px;border:1px solid #CFE3D5;border-radius:12px;background:#EAF4EC;color:#1C1C1A;text-decoration:none;min-height:44px}.awh-task span{font-size:1.5em;line-height:1}.awh-task b{font-size:1rem}.awh-task small{color:#4a5a50;font-size:.82rem;line-height:1.25}.awh-task:hover,.awh-task:focus{border-color:#006B32}@media(min-width:760px){.awh-tasks{grid-template-columns:repeat(4,1fr)}}</style>'; },2);
add_filter('wp_nav_menu_items',function($i,$a){ if(!awhw_on()) return $i; return $i.'<li class="menu-item awhw-nav"><a href="'.esc_url(home_url('/world/')).'">🌏 World</a></li>'; },20,2);
add_action('wp_head',function(){ if(!awhw_on()) return; echo '<style>.awhw-tabs{display:flex;gap:6px;overflow-x:auto;margin:12px 0 4px;padding-bottom:4px}.awhw-tabs button{flex:0 0 auto;border:1px solid #CFE3D5;background:#EAF4EC;color:#1C1C1A;border-radius:20px;padding:8px 14px;font-weight:600;font-size:14px}.awhw-tabs button.on{background:#006B32;color:#fff;border-color:#006B32}.awhw-tabs small{opacity:.7}.awhw-s{display:flex;gap:6px}.awhw-s input{flex:1;min-width:0;padding:12px;border-radius:10px;border:1px solid #ccc;font-size:16px}.awhw-s button{padding:0 14px;border-radius:10px;border:0;background:#006B32;color:#fff;font-weight:700}.awhw .aww-grid{grid-template-columns:repeat(auto-fill,minmax(140px,1fr))}.awhw .aww-c{color:#1C1C1A}.awhw-p[hidden]{display:none}</style>';
 if(!get_option('aw_home_world_live')) echo '<meta name="robots" content="noindex">'; },1);
