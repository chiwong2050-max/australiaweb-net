<?php
/* t916: australiaweb aw_place archives/search: Nearest/A-Z/Newest, nearest by current state/area centre or "Nearest to me" (phones), distance chips, compact rows. Undo: delete this file.
   aw-geo-20261111: near-sort uses indexed aw_geo + 15-degree bounding-box prefilter (was unboxed postmeta haversine). Undo: /root/bk/aw-geo-20261111/UNDO.sh */
if(!defined('ABSPATH'))exit;
function cxa_main($q){return !is_admin()&&$q instanceof WP_Query&&$q->is_main_query()&&(is_post_type_archive('aw_place')||is_tax(['aw_state','aw_area','aw_type'])||($q->is_search()&&in_array('aw_place',(array)$q->get('post_type'),true)));}
function cxa_origin(){static $o=null;if($o!==null)return $o;$o=false;
 if(isset($_GET['lat'],$_GET['lng'])&&is_numeric($_GET['lat'])&&is_numeric($_GET['lng'])){$la=(float)$_GET['lat'];$ln=(float)$_GET['lng'];if(abs($la)<=90&&abs($ln)<=180)return $o=[$la,$ln,'you'];}
 $t=get_queried_object();if(!($t instanceof WP_Term)||!in_array($t->taxonomy,['aw_state','aw_area'],true))return $o;
 $k='cxa_c_'.$t->term_id;$c=get_transient($k);
 if(!$c){global $wpdb;$r=$wpdb->get_row($wpdb->prepare("SELECT AVG(g.lat) la,AVG(g.lng) ln FROM {$wpdb->term_relationships} r JOIN {$wpdb->prefix}aw_geo g ON g.post_id=r.object_id WHERE r.term_taxonomy_id=%d",$t->term_taxonomy_id));
  $c=($r&&$r->la!==null)?[(float)$r->la,(float)$r->ln,$t->name]:['x'];set_transient($k,$c,DAY_IN_SECONDS);}
 return $o=(count($c)===3?$c:false);}
function cxa_sort(){$s=sanitize_key($_GET['sort']??'');if(!in_array($s,['near','az','new'],true))$s=(cxa_origin()&&!is_search())?'near':(is_search()?'':'az');if($s==='near'&&!cxa_origin())$s='az';return $s;}
$GLOBALS['cxa_d']=[];
add_filter('posts_clauses',function($c,$q){if(!cxa_main($q))return $c;$s=cxa_sort();global $wpdb;$P=$wpdb->posts;
 if($s==='new'){$c['orderby']="$P.post_date DESC";return $c;} if($s==='az'){$c['orderby']="$P.post_title ASC";return $c;} if($s!=='near')return $c;
 list($la,$ln)=cxa_origin();
 $G="{$wpdb->prefix}aw_geo";
 $c['join'].=" LEFT JOIN $G cxg ON cxg.post_id=$P.ID";
 $c['where'].=$wpdb->prepare(" AND cxg.lat BETWEEN %f AND %f AND cxg.lng BETWEEN %f AND %f",$la-15,$la+15,$ln-15,$ln+15);
 $d=$wpdb->prepare("(12742*ASIN(SQRT(POW(SIN(RADIANS(cxg.lat-%f)/2),2)+COS(RADIANS(%f))*COS(RADIANS(cxg.lat))*POW(SIN(RADIANS(cxg.lng-%f)/2),2))))",$la,$la,$ln);
 $c['fields'].=", $d AS cxa_km";$c['orderby']="(cxg.lat IS NULL) ASC, cxa_km ASC";if(strpos($c['groupby'],'ID')===false)$c['groupby']="$P.ID";return $c;},999,2);
add_filter('the_posts',function($p,$q){if(cxa_main($q))foreach($p as $x)if(isset($x->cxa_km)&&$x->cxa_km!==null)$GLOBALS['cxa_d'][get_permalink($x->ID)]=(float)$x->cxa_km;return $p;},10,2);
function cxa_fmt($km){if($km<0.5)return 'Under 500 m';if($km<0.95)return (round($km*10)*100).' m away';if($km<10)return number_format($km,1).' km away';return number_format(round($km)).' km away';}
add_action('template_redirect',function(){global $wp_query;if(!cxa_main($wp_query))return;
 ob_start(function($h){$s=cxa_sort();$o=cxa_origin();
  foreach($GLOBALS['cxa_d'] as $u=>$km)$h=preg_replace('~(<h2 class="entry-title"[^>]*><a href="'.preg_quote(esc_url($u),'~').'"[^>]*>[^<]*</a>)~','$1 <span class="cxa-dc">'.esc_html(cxa_fmt($km)).'</span>',$h,1);
  $opt='';foreach(($o?['near'=>'Nearest'.($o[2]==='you'?' to you':' to '.$o[2])]:[])+(is_search()?[''=>'Best match']:[])+['az'=>'A to Z','new'=>'Newest'] as $v=>$l)$opt.='<option value="'.$v.'"'.selected($s,$v,false).'>'.esc_html($l).'</option>';
  $keep='';foreach(['s','post_type','lat','lng'] as $f)if(isset($_GET[$f])&&$_GET[$f]!=='')$keep.='<input type="hidden" name="'.$f.'" value="'.esc_attr(wp_unslash($_GET[$f])).'">';
  $bar='<form class="cxa-bar" method="get">'.$keep.'<label>Sort <select name="sort" onchange="this.form.submit()">'.$opt.'</select></label><button type="button" class="cxa-me" onclick="cxaMe(this)">📍 Nearest to me</button></form>';
  $h=preg_replace('~(<article )~',$bar.'$1',$h,1);
  $css='<style id="cxa-css">.cxa-bar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin:6px 0 10px}.cxa-bar select{height:36px;font-size:15px;border-radius:8px;border:1px solid #cbd5e1;padding:0 8px}form.cxa-bar button.cxa-me{display:none!important;border:0!important;background:none!important;color:#0f766e!important;font-weight:600;text-decoration:underline;padding:4px!important}@media (pointer:coarse){form.cxa-bar button.cxa-me{display:inline-block!important}}
article.aw_place{margin:0!important;padding:0!important;border-bottom:1px solid #eee}article.aw_place .inside-article{padding:10px 14px!important;display:flex;flex-wrap:wrap;align-items:center;gap:4px 10px}article.aw_place .post-image{order:-1;margin:0!important;flex:0 0 56px}article.aw_place .post-image img{width:56px;height:56px;object-fit:cover;border-radius:8px}article.aw_place .entry-header{flex:1;min-width:0}article.aw_place .entry-title{font-size:17px!important;margin:0!important}article.aw_place .entry-summary{flex-basis:100%;font-size:13px;color:#555;margin:0!important;display:-webkit-box;-webkit-line-clamp:1;-webkit-box-orient:vertical;overflow:hidden}article.aw_place .entry-summary p{margin:0}article.aw_place footer.entry-meta{display:none}
article.aw_place .inside-article button,article.aw_place .inside-article .aw-save{padding:2px 10px!important;font-size:13px!important;min-height:0!important;height:auto!important;margin:0!important}
.cxa-dc{font-size:12px;background:#ecfdf5;color:#065f46;border-radius:999px;padding:2px 8px;white-space:nowrap;font-weight:400;vertical-align:middle}</style>';
  $js='<script id="cxa-js">function cxaMe(b){if(!navigator.geolocation){alert("Location is not available. Pick a state or area instead.");return}b.textContent="📍 Finding you…";navigator.geolocation.getCurrentPosition(function(p){location.href="/places/?sort=near&lat="+p.coords.latitude.toFixed(4)+"&lng="+p.coords.longitude.toFixed(4)},function(){b.textContent="📍 Nearest to me";alert("We could not get your location.")},{timeout:10000,maximumAge:600000})}</script>';
  return str_replace('</head>',$css.'</head>',preg_replace('~</body>~i',$js.'</body>',$h,1));});},2);
