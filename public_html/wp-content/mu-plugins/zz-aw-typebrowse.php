<?php
/* zz-aw-typebrowse (t1681): friendlier AU type pages /places/type/{type}/ — state chips (?state=), name/town search (?q=),
   grouped by state then town, Near me (uses zz-catx-aw-near ?sort=near&lat&lng), 30 per page.
   Undo: /root/bk/aw-map-labels-20261103/UNDO.sh */
if(!defined('ABSPATH')) exit;
const AWTB_ST=['nsw'=>'NSW','vic'=>'VIC','qld'=>'QLD','wa'=>'WA','sa'=>'SA','tas'=>'TAS','nt'=>'NT','act'=>'ACT'];
const AWTB_SN=['nsw'=>'New South Wales','vic'=>'Victoria','qld'=>'Queensland','wa'=>'Western Australia','sa'=>'South Australia','tas'=>'Tasmania','nt'=>'Northern Territory','act'=>'Australian Capital Territory'];
function awtb_on($q=null){ global $wp_query; $q=$q?:$wp_query; return !is_admin() && $q instanceof WP_Query && $q->is_main_query() && $q->is_tax('aw_type') && !$q->get('aw_cc'); }
function awtb_state(){ $s=sanitize_key($_GET['state']??''); return isset(AWTB_ST[$s])?$s:''; }
function awtb_q(){ return trim(mb_substr(sanitize_text_field(wp_unslash($_GET['q']??'')),0,60)); }
function awtb_grouped(){ return function_exists('cxa_sort') ? cxa_sort()==='az' : true; }
add_filter('query_vars',function($v){ $v[]='state'; return $v; });
add_action('pre_get_posts',function($q){ if(!awtb_on($q)) return; $q->set('posts_per_page',30);
  $s=awtb_state(); if($s){ $tq=(array)$q->get('tax_query'); $tq[]=['taxonomy'=>'aw_state','field'=>'slug','terms'=>[$s]]; $q->set('tax_query',$tq); } },30);
add_filter('posts_clauses',function($c,$q){ if(!awtb_on($q)) return $c; global $wpdb; $P=$wpdb->posts; $TR=$wpdb->term_relationships; $TT=$wpdb->term_taxonomy; $T=$wpdb->terms;
  $k=awtb_q(); if($k!==''){ $like='%'.$wpdb->esc_like($k).'%';
    $c['where'].=$wpdb->prepare(" AND ($P.post_title LIKE %s OR $P.ID IN (SELECT r9.object_id FROM $TR r9 JOIN $TT x9 ON x9.term_taxonomy_id=r9.term_taxonomy_id AND x9.taxonomy='aw_area' JOIN $T t9 ON t9.term_id=x9.term_id WHERE t9.name LIKE %s))",$like,$like); }
  if(awtb_grouped()){
    $c['fields'].=", (SELECT MIN(ts.slug) FROM $TR rs JOIN $TT xs ON xs.term_taxonomy_id=rs.term_taxonomy_id AND xs.taxonomy='aw_state' JOIN $T ts ON ts.term_id=xs.term_id WHERE rs.object_id=$P.ID) awtb_st, (SELECT MIN(ta.name) FROM $TR ra JOIN $TT xa ON xa.term_taxonomy_id=ra.term_taxonomy_id AND xa.taxonomy='aw_area' JOIN $T ta ON ta.term_id=xa.term_id WHERE ra.object_id=$P.ID) awtb_ar";
    $c['orderby']="FIELD(awtb_st,'nsw','vic','qld','wa','sa','tas','nt','act'), awtb_ar IS NULL, awtb_ar ASC, $P.post_title ASC"; }
  return $c; },1000,2);
function awtb_counts($tid){ $k='awtb_c_'.$tid; $d=get_transient($k); if(is_array($d)) return $d; global $wpdb;
  $rows=$wpdb->get_results($wpdb->prepare("SELECT ts.slug s,COUNT(*) c FROM {$wpdb->term_relationships} r JOIN {$wpdb->posts} p ON p.ID=r.object_id AND p.post_status='publish' JOIN {$wpdb->term_relationships} rs ON rs.object_id=r.object_id JOIN {$wpdb->term_taxonomy} xs ON xs.term_taxonomy_id=rs.term_taxonomy_id AND xs.taxonomy='aw_state' JOIN {$wpdb->terms} ts ON ts.term_id=xs.term_id WHERE r.term_taxonomy_id=%d GROUP BY ts.slug",$tid),ARRAY_A);
  $d=[]; foreach($rows as $x) if(isset(AWTB_ST[$x['s']])) $d[$x['s']]=(int)$x['c']; set_transient($k,$d,12*HOUR_IN_SECONDS); return $d; }
/* toolbar before first article */
add_action('loop_start',function($q){ if(!awtb_on($q)) return; $o=get_queried_object(); if(!($o instanceof WP_Term)) return;
  $base=get_term_link($o); $cur=awtb_state(); $k=awtb_q(); $cn=awtb_counts($o->term_taxonomy_id); $all=array_sum($cn);
  $u=function($s)use($base,$k){ return esc_url(add_query_arg(array_filter(['state'=>$s,'q'=>$k]),$base)); };
  /* 2026-12-10: one-paragraph intro on the clean first page so thin type pages (/places/type/...) carry real
     content above the fold. Count is the real AU-scoped total; hidden on filtered/paged views to avoid duplicates. */
  if(!is_paged()&&$cur===''&&$k===''){ $nm=html_entity_decode($o->name); $lbl=function_exists('awis_types')?(awis_types()[$o->slug][1]??strtolower($nm)):strtolower($nm);
    echo '<p class="awtb-intro">Australia Web lists <b>'.number_format($all).'</b> '.esc_html($lbl).' across Australia, grouped by state and area, with maps and directions. Place data from OpenStreetMap.</p>'; }
  echo '<div class="awtb"><div class="awtb-chips"><a href="'.$u('').'"'.($cur?'':' class="on"').'>All <b>'.number_format($all).'</b></a>';
  foreach(AWTB_ST as $s=>$l) if(!empty($cn[$s])) echo '<a href="'.$u($s).'"'.($cur===$s?' class="on"':'').'>'.$l.' <b>'.number_format($cn[$s]).'</b></a>';
  echo '</div><form class="awtb-f" method="get" action="'.esc_url($base).'">'.($cur?'<input type="hidden" name="state" value="'.esc_attr($cur).'">':'').'<input type="search" name="q" value="'.esc_attr($k).'" placeholder="Search by name or town" aria-label="Search by name or town"><button type="submit">Search</button></form>';
  echo '<button type="button" class="awtb-near" onclick="awtbNear(this)">📍 Near me</button>';
  if($k!==''||$cur){ global $wp_query; echo '<p class="awtb-n">'.number_format($wp_query->found_posts).' found'.($k!==''?' for “'.esc_html($k).'”':'').($cur?' in '.esc_html(AWTB_SN[$cur]):'').' · <a href="'.esc_url($base).'">Clear</a></p>'; }
  echo '</div>'; $GLOBALS['awtb_last']=['',''];
});
/* group headings */
add_action('the_post',function($p,$q){ if(!awtb_on($q)||!awtb_grouped()||!in_the_loop()) return; $st=$p->awtb_st??''; $ar=$p->awtb_ar??''; $L=&$GLOBALS['awtb_last']; if(!is_array($L)) $L=['',''];
  if($st!==$L[0]){ echo '<h2 class="awtb-h">'.esc_html(AWTB_SN[$st]??'Other').'</h2>'; $L=[$st,'']; }
  if($ar!==$L[1]){ echo '<h3 class="awtb-a">'.esc_html($ar!==''?$ar:'Other areas').'</h3>'; $L[1]=$ar; } },10,2);
add_action('wp_head',function(){ if(!awtb_on()) return; echo '<style id="awtb-css">.awtb{margin:4px 0 12px}.awtb-intro{margin:6px 0 10px;font-size:15px;line-height:1.5;color:#334155;max-width:70ch}.awtb-chips{display:flex;gap:6px;overflow-x:auto;padding-bottom:6px;-webkit-overflow-scrolling:touch}.awtb-chips a{flex:0 0 auto;background:#EAF4EC;border:1px solid #CFE3D5;border-radius:20px;padding:6px 11px;font-size:14px;text-decoration:none;color:#1C1C1A}.awtb-chips a b{color:#006B32}.awtb-chips a.on{background:#006B32;color:#fff;border-color:#006B32}.awtb-chips a.on b{color:#FFCD00}.awtb-f{display:flex;gap:6px;margin:8px 0}.awtb-f input{flex:1;min-width:0;height:42px;padding:0 12px;font-size:16px;border:1px solid #cbd5e1;border-radius:10px}.awtb-f button{height:42px;padding:0 14px;border-radius:10px;border:0;background:#FFCD00;color:#1C1C1A;font-weight:700}button.awtb-near{background:#fff!important;color:#006B32!important;border:2px solid #006B32!important;border-radius:10px;padding:8px 14px!important;font-weight:700;width:100%}.awtb-n{font-size:14px;color:#4A4A45;margin:8px 0 0}.awtb-h{font-size:21px;margin:18px 0 4px;color:#006B32;border-bottom:2px solid #006B32;padding-bottom:4px}.awtb-a{font-size:15px;margin:12px 0 2px;color:#4A4A45;text-transform:none}form.cxa-bar{display:none!important}article.aw_place .entry-summary{display:block!important;-webkit-line-clamp:unset!important;overflow:visible!important}</style>'; });
add_action('wp_footer',function(){ if(!awtb_on()) return; echo '<script>function awtbNear(b){if(!navigator.geolocation){alert("Location is not available. Pick a state instead.");return}b.textContent="📍 Finding you…";navigator.geolocation.getCurrentPosition(function(p){var u=new URL(location.href);u.pathname=u.pathname.replace(/\/page\/\d+\/?$/,"/");u.searchParams.set("sort","near");u.searchParams.set("lat",p.coords.latitude.toFixed(4));u.searchParams.set("lng",p.coords.longitude.toFixed(4));location.href=u.toString()},function(){b.textContent="📍 Near me";alert("We could not get your location.")},{timeout:10000,maximumAge:600000})}</script>'; });
