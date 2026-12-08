<?php
/* Plugin Name: Geo-enrich display (rollout-queue-20261120 + free-sources-20261120).
 * Shows the free open-data extras stored by /root/geo-enrich/ge.py and /root/free-sources/fs.py:
 * Commons photo (author + licence), nearest town (GeoNames), OSM facts (ODbL), Wikipedia lead (CC BY-SA), brand owner
 * (SEC EDGAR), ABS Census 2021 area figures (CC BY 4.0). Only the 3 most useful facts are visible; the rest sits in a
 * no-JS <details> "More details" toggle (still in the page source). One attribution line lists only the sources used.
 * Adds no text of its own beyond labels/credits. Undo: /root/bk/free-sources-20261120/UNDO.sh */
if(!defined('ABSPATH'))exit;
function gex_j($id,$k){ $v=get_post_meta($id,'_cxe_'.$k,true); if(!$v) return []; $d=json_decode((string)$v,true); return is_array($d)?$d:[]; }
function gex_a($u,$t,$nf=true){ return '<a href="'.esc_url($u).'" rel="noopener'.($nf?' nofollow':'').'" target="_blank">'.esc_html($t).'</a>'; }
function gex_v($v){ $m=['yes'=>'Yes','no'=>'No','limited'=>'Limited','only'=>'Only','customers'=>'For customers','wlan'=>'Wi-Fi','wifi'=>'Wi-Fi','wired'=>'Wired','terminal'=>'Terminal','designated'=>'Yes','leashed'=>'On a lead','required'=>'Required','recommended'=>'Recommended'];
  $o=[]; foreach(explode(';',(string)$v) as $x){ $x=trim($x); if($x==='') continue; $l=strtolower($x); $o[]=$m[$l]??ucfirst(str_replace('_',' ',$x)); } return implode(', ',$o); }
function gex_facts($id,$pt){
  $f=[]; $src=[]; $w=gex_j($id,'wiki'); $g=gex_j($id,'geo'); $o=gex_j($id,'osm'); $co=gex_j($id,'co'); $t=is_array($o['t']??null)?$o['t']:[];
  if(!empty($co['name'])&&!empty($co['url'])){ $np=($co['how']??'')==='name-prefix'; $lbl=($co['how']??'')==='osm-operator'?'Operator (public company)':($np?'Listed company':'Brand owner (public company)');
    $f['co']='<strong>'.$lbl.':</strong> '.gex_a($co['url'],html_entity_decode((string)$co['name'],ENT_QUOTES)).(!empty($co['ticker'])?' <small>('.esc_html(($co['exch']??'').': '.$co['ticker']).')</small>':'');
    $f['co_more']='<strong>SEC record:</strong> CIK '.esc_html((string)$co['cik']).(!empty($co['sic'])?' · '.esc_html(html_entity_decode((string)$co['sic'],ENT_QUOTES)):'').(!empty($co['inc'])?' · incorporated in '.esc_html($co['inc']):'').($np?' <small>(matched by name to the SEC record)</small>':' <small>(the listing shows this brand; individual locations may be franchised)</small>');
    $src['edgar']=gex_a('https://www.sec.gov/edgar/search/','SEC EDGAR').' (US public record)'; }
  if($t){ $ac=[]; if(!empty($t['wheelchair'])) $ac[]=gex_v($t['wheelchair']); if(!empty($t['toilets:wheelchair'])&&$t['toilets:wheelchair']==='yes') $ac[]='accessible toilet';
    if($ac) $f['access']='<strong>Wheelchair access:</strong> '.esc_html(implode(', ',$ac));
    $sv=[]; foreach(['takeaway'=>'Takeaway','delivery'=>'Delivery','outdoor_seating'=>'Outdoor seating','drive_through'=>'Drive-through','reservation'=>'Bookings'] as $k=>$l) if(in_array($t[$k]??'',['yes','only','recommended','required'],true)) $sv[]=$l;
    if(in_array($t['internet_access']??'',['yes','wlan','wifi'],true)) $sv[]='Wi-Fi';
    if($sv) $f['services']='<strong>Services:</strong> '.esc_html(implode(', ',$sv));
    $pay=[]; $diet=[]; $rest=[];
    $L=['cuisine'=>'Cuisine','healthcare'=>'Health care','toilets'=>'Toilets','changing_table'=>'Baby changing table','highchair'=>'High chairs','kids_area'=>'Kids area','air_conditioning'=>'Air conditioning','dog'=>'Dogs','opening_hours'=>'Opening hours (OpenStreetMap)','brand'=>'Brand','operator'=>'Operator','level'=>'Floor level','capacity'=>'Capacity','fee'=>'Fee','self_service'=>'Self-service','organic'=>'Organic products','second_hand'=>'Second-hand goods','wheelchair:description'=>'Accessibility note','hearing_loop'=>'Hearing loop','braille'=>'Braille','bicycle_parking'=>'Bicycle parking','parking'=>'Parking','beds'=>'Beds','rooms'=>'Rooms','stars'=>'Stars (OpenStreetMap)','check_date'=>'Last checked on OpenStreetMap'];
    $PL=['payment:cash'=>'Cash','payment:credit_cards'=>'Credit cards','payment:debit_cards'=>'Debit cards','payment:contactless'=>'Contactless','payment:apple_pay'=>'Apple Pay','payment:google_pay'=>'Google Pay'];
    $DL=['diet:vegetarian'=>'Vegetarian','diet:vegan'=>'Vegan','diet:gluten_free'=>'Gluten-free','diet:halal'=>'Halal','diet:kosher'=>'Kosher'];
    foreach($PL as $k=>$l) if(in_array($t[$k]??'',['yes','only'],true)) $pay[]=$l; foreach($DL as $k=>$l) if(in_array($t[$k]??'',['yes','only'],true)) $diet[]=$l;
    if($pay) $rest[]='<li><strong>Payment:</strong> '.esc_html(implode(', ',$pay)).'</li>'; if($diet) $rest[]='<li><strong>Dietary options:</strong> '.esc_html(implode(', ',$diet)).'</li>';
    foreach($L as $k=>$l){ if(!isset($t[$k])||$t[$k]==='') continue; if($k==='operator'&&!empty($co)) continue; if($k==='brand'&&!empty($co)) continue; $rest[]='<li><strong>'.esc_html($l).':</strong> '.esc_html(in_array($k,['opening_hours','brand','operator','wheelchair:description','check_date','level','capacity','beds','rooms','stars'],true)?(string)$t[$k]:gex_v($t[$k])).'</li>'; }
    if($rest) $f['osm_more']='<ul style="margin:.2em 0 .4em 1.2em">'.implode('',$rest).'</ul>';
    if(!empty($o['k'])&&preg_match('/^([nwr])(\d+)$/',$o['k'],$mm)) $f['osm_link']='<small>'.gex_a('https://www.openstreetmap.org/'.['n'=>'node','w'=>'way','r'=>'relation'][$mm[1]].'/'.$mm[2],'See or fix this place on OpenStreetMap').'</small>';
    $src['osm']='© '.gex_a('https://www.openstreetmap.org/copyright','OpenStreetMap contributors').' (ODbL)'; }
  if(!empty($g['town'])){ $tn=$g['town'].(!empty($g['st'])&&!is_numeric($g['st'])?', '.$g['st']:''); $f['town']='<strong>Nearest town:</strong> '.esc_html($tn).(isset($g['km'])?' <small>(about '.esc_html(number_format((float)$g['km'],1)).' km in a straight line)</small>':''); $src['geonames']=gex_a('https://www.geonames.org/','GeoNames').' (CC BY 4.0)'; }
  if(!empty($g['lm'])&&is_array($g['lm'])){ $h='<strong>Nearby landmarks</strong><ul style="margin:.2em 0 .4em 1.2em">'; foreach(array_slice($g['lm'],0,5) as $l){ if(!is_array($l)||empty($l[0])) continue; $h.='<li>'.gex_a('https://en.wikipedia.org/wiki/'.str_replace('%2F','/',rawurlencode(str_replace(' ','_',$l[0]))),$l[0],false).' <small>'.esc_html(number_format((float)$l[1],1)).' km</small></li>'; } $f['lm']=$h.'</ul>'; $src['wikipedia']='Wikipedia ('.gex_a('https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0').')'; }
  if(!empty($w['extract'])&&!empty($w['url'])){ $f['wiki']='<h3 style="margin:.2em 0 .4em">About '.esc_html(get_the_title($id)).'</h3><blockquote style="margin:0 0 .4em;padding:.2em .8em;border-left:3px solid #ccc">'.esc_html($w['extract']).'</blockquote><p style="font-size:.85em;color:#666;margin:0 0 .4em">'.gex_a($w['url'],'Read more on Wikipedia',false).' · From Wikipedia, '.gex_a('https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0').'</p>'; $src['wikipedia']='Wikipedia ('.gex_a('https://creativecommons.org/licenses/by-sa/4.0/','CC BY-SA 4.0').')'; }
  return [$f,$src]; }
function gex_box($id){
  $pt=get_post_type($id); $p=gex_j($id,'photo'); [$f,$src]=gex_facts($id,$pt); if(!$p&&!$f) return '';
  $name=get_the_title($id); $h='';
  if(!empty($p['src'])&&!empty($p['page'])){ $h.='<figure style="margin:0 0 .8em"><img src="'.esc_url($p['src']).'" alt="'.esc_attr($name).'" loading="lazy" decoding="async" style="max-width:100%;height:auto;border-radius:8px"'.(!empty($p['w'])?' width="'.(int)$p['w'].'" height="'.(int)$p['h'].'"':'').'><figcaption style="font-size:.8em;color:#666">Photo: '.gex_a($p['page'],$p['author']??'Unknown author').', '.(!empty($p['licence_url'])?gex_a($p['licence_url'],$p['licence']??''):esc_html($p['licence']??'')).', via Wikimedia Commons</figcaption></figure>'; $src['commons']='Wikimedia Commons (photo credit above)'; }
  $order=['at_biz_dir'=>['co','access','services','town','wiki'],'ast_listing'=>['town','access','services','wiki'],'church'=>['wiki','town','access'],'fc_listing'=>['co','town','access']][$pt]??['town','access','services','wiki'];
  $vis=[]; foreach($order as $k){ if(count($vis)>=3) break; if(!empty($f[$k])) $vis[$k]=$f[$k]; }
  foreach($vis as $k=>$v) $h.=($k==='wiki'?$v:'<p style="margin:.3em 0">'.$v.'</p>');
  $more=''; foreach(['wiki','co','access','services','town'] as $k) if(!empty($f[$k])&&!isset($vis[$k])) $more.=($k==='wiki'?$f[$k]:'<p style="margin:.3em 0">'.$f[$k].'</p>');
  foreach(['co_more','osm_more','lm','osm_link'] as $k) if(!empty($f[$k])) $more.=($k==='osm_more'?'<p style="margin:.4em 0 .1em"><strong>More facts from OpenStreetMap</strong></p>':'').(in_array($k,['co_more','osm_link'],true)?'<p style="margin:.3em 0">'.$f[$k].'</p>':$f[$k]);
  if($more) $h.='<details class="gex-more" style="margin:.5em 0"><summary style="cursor:pointer;font-weight:600;padding:.3em 0">More details</summary><div style="padding:.2em 0 .2em .2em">'.$more.'</div></details>';
  if($src) $h.='<p class="gex-src" style="font-size:.8em;color:#666;margin:.5em 0 0">Sources: '.implode(' · ',$src).'.</p>';
  return '<div class="gex-box" style="border:1px solid #ddd;border-radius:10px;padding:.7em 1em;margin:1em auto;max-width:1100px">'.$h.'</div>'; }
add_filter('the_content',function($c){
  if(!is_singular(['ast_listing','church','fc_listing'])||doing_filter('get_the_excerpt')||doing_action('wp_head')) return $c; $id=get_queried_object_id(); if((int)get_the_ID()!==(int)$id) return $c;
  static $done=0; if($done) return $c; $done=1; return $c.gex_box($id); },16);
add_action('get_footer',function(){ if(is_singular('at_biz_dir')) echo '<div style="padding:0 15px">'.gex_box(get_queried_object_id()).'</div>'; },6);
/* ABS Census 2021 figures on Australian area pages (australiaweb.net aw_area terms; termmeta _cxe_abs from fs.py abs) */
function gex_abs_box(){
  static $done=0; if($done||!is_tax('aw_area')) return ''; $t=get_queried_object(); if(!($t instanceof WP_Term)) return '';
  $v=get_term_meta($t->term_id,'_cxe_abs',true); $d=$v?json_decode((string)$v,true):null; if(!is_array($d)||empty($d['pop'])) return ''; $done=1;
  $r='<p style="margin:.3em 0"><strong>Population:</strong> '.esc_html(number_format((int)$d['pop'])).'</p>'; if(!empty($d['age'])) $r.='<p style="margin:.3em 0"><strong>Median age:</strong> '.esc_html($d['age']).'</p>'; if(!empty($d['hh'])) $r.='<p style="margin:.3em 0"><strong>Average people per household:</strong> '.esc_html($d['hh']).'</p>';
  return '<div class="gex-box gex-abs" style="border:1px solid #ddd;border-radius:10px;padding:.7em 1em;margin:1em auto;max-width:1100px"><h2 style="margin:.1em 0 .4em;font-size:1.15em">'.esc_html($t->name).' at the 2021 Census</h2>'.$r.'<p class="gex-src" style="font-size:.8em;color:#666;margin:.5em 0 0">Source: Australian Bureau of Statistics, '.gex_a($d['url'],'2021 Census QuickStats').' for the suburb/locality of '.esc_html($d['name']).', '.gex_a('https://creativecommons.org/licenses/by/4.0/','CC BY 4.0').'.</p></div>'; }
add_action('loop_start',function($q){ if(!is_admin()&&$q->is_main_query()&&is_tax('aw_area')) echo gex_abs_box(); });
