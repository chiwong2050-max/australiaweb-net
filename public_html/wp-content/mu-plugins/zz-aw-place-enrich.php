<?php
/* Place page extras: Wikipedia summary + Commons photo (pre-filled by /root/aw-wiki/fill.py into wp_ovUyU_aw_wiki), weather, nearest stays, links.
   No remote fetches on page load. Undo: /root/bk/aw-feed-20261105/UNDO.sh (stays via SQLite aw_as_near)
   13 Nov 2026: Aussie Loo link on AU places is always visible and deep-linked. Undo: /root/bk/aussieloo-links-20261113/UNDO.sh
   t1646: + population (Wikipedia infobox, with year) and nearby Wikipedia places (coords from Wikidata, CC0) filled offline by /root/aw-wiki/dumpfill.py. Undo: /root/bk/aw-wiki-20261103/UNDO.sh */
if(!defined('ABSPATH'))exit;
function awpe_row($id){ $k='awpe_'.$id; $r=wp_cache_get($k,'awpe'); if($r!==false) return $r; global $wpdb; $t=$wpdb->prefix.'aw_wiki';
  $d=$wpdb->get_var($wpdb->prepare("SELECT data FROM $t WHERE post_id=%d AND status IN ('ok','photo','lm')",$id)); $r=$d?(json_decode($d,true)?:[]):[]; wp_cache_set($k,$r,'awpe',12*HOUR_IN_SECONDS); return $r; }
function awpe_stays($id,$la,$lo){ if(!function_exists('aw_as_near')) return []; $k='awpe_st_'.$id; $r=get_transient($k); if(is_array($r)) return $r;
  $o=aw_as_near($la,$lo,60,3); set_transient($k,$o,12*HOUR_IN_SECONDS); return $o; }
add_filter('the_content',function($html){ if(!is_singular('aw_place')||!in_the_loop()||!is_main_query()) return $html;
  $id=get_the_ID(); $la=(float)get_post_meta($id,'_aw_lat',true); $lo=(float)get_post_meta($id,'_aw_lng',true); if(!$la||!$lo) return $html;
  $name=html_entity_decode(get_the_title($id),ENT_QUOTES); $u=get_permalink($id); $stc=preg_match('#/places/([a-z]+)/#',$u,$m)?strtoupper($m[1]):'';
  $w=awpe_row($id); $h='<section class="awpe">';
  if(!empty($w['photo']['src'])&&strpos($w['photo']['src'],'https://media.tezza.dev/')===0){ $p=$w['photo']; $h.='<figure class="awpe-ph"><img src="'.esc_url($p['src']).'" alt="'.esc_attr($name).'" loading="lazy" decoding="async"'.(!empty($p['w'])?' width="'.(int)$p['w'].'" height="'.(int)$p['h'].'"':'').'><figcaption>Photo: <a href="'.esc_url($p['page']).'" rel="noopener nofollow" target="_blank">'.esc_html($p['author']).'</a>, '.(!empty($p['licence_url'])?'<a href="'.esc_url($p['licence_url']).'" rel="noopener nofollow" target="_blank">'.esc_html($p['licence']).'</a>':esc_html($p['licence'])).', via Wikimedia Commons</figcaption></figure>'; }
  if(!empty($w['extract'])){ $h.='<div class="awpe-wiki"><h2>About '.esc_html($name).'</h2><p>'.esc_html($w['extract']).'</p><p class="awpe-cr"><a href="'.esc_url($w['url']).'" rel="noopener" target="_blank">Read more on Wikipedia</a> · <small>From Wikipedia, <a href="https://creativecommons.org/licenses/by-sa/4.0/" rel="noopener nofollow" target="_blank">CC BY-SA 4.0</a></small></p></div>'; }
  if(!empty($w['pop'])&&!empty($w['pop_year'])) $h.='<p class="awpe-pop"><b>Population:</b> '.esc_html(number_format((int)$w['pop'])).' ('.(int)$w['pop_year'].') <small>· Wikipedia</small></p>';
  if(!empty($w['lm'])&&is_array($w['lm'])){ $h.='<h2>Nearby landmarks</h2><ul class="awpe-list">'; foreach(array_slice($w['lm'],0,5) as $l){ if(!is_array($l)||empty($l[0])) continue; $h.='<li><a href="'.esc_url('https://en.wikipedia.org/wiki/'.str_replace('%2F','/',rawurlencode(str_replace(' ','_',$l[0])))).'" rel="noopener" target="_blank">'.esc_html($l[0]).'</a> <small>'.esc_html(number_format((float)$l[1],1)).' km</small></li>'; }
    $h.='</ul><p class="awpe-cr"><small>Locations from <a href="https://www.wikidata.org/" rel="noopener nofollow" target="_blank">Wikidata</a> (CC0); names from Wikipedia.</small></p>'; }
  $town=preg_match('#km from ([^,.<]{2,60})[,.]#',$html,$tm)?trim($tm[1]):'';
  $h.='<h2>Good to know</h2><ul class="awpe-list">';
  $h.='<li class="awpe-wx" data-lat="'.esc_attr(round($la,4)).'" data-lng="'.esc_attr(round($lo,4)).'"><b>Weather today:</b> <span class="awpe-wxt">loading…</span> <small>(<a href="https://open-meteo.com/" rel="noopener nofollow" target="_blank">Open-Meteo</a>, CC BY 4.0)</small></li>';
  $h.='<li hidden><b>Elevation:</b> <span class="awpe-elev"></span></li>';
  if($town) $h.='<li><b>Nearest town:</b> '.esc_html($town).'</li>';
  $loo='';
  if(function_exists('aw_aloo_is_au_state')&&aw_aloo_is_au_state($stc)){
    $lurl=aw_aloo_url($stc,$town,$la,$lo);
    $loo='<li class="awpe-loo">'.aw_aloo_a(aw_aloo_place_text($name),$lurl).'</li>';
  }
  $h.=$loo.'</ul>';
  $st=awpe_stays($id,$la,$lo);
  if($st){ $h.='<h2>Places to stay nearby</h2><ul class="awpe-stays">'; foreach($st as $x){ $h.='<li><b>'.esc_html($x['t']).'</b> <small>'.esc_html(implode(' · ',array_filter([$x['y'],$x['w']?:$x['s'],number_format($x['km'],1).' km']))).'</small> <a class="awpe-btn2" href="'.esc_url('https://ausstay.app/stay/'.rawurlencode($x['n']).'/').'" rel="noopener" target="_blank">View on AusStay</a></li>'; } $h.='</ul><p class="awpe-cr"><small>Stays from AusStay; basic details from OpenStreetMap contributors (ODbL).</small></p>'; }
  $h.='<p><a class="awpe-btn" href="'.esc_url('https://www.google.com/search?q='.rawurlencode(trim($name.' '.$stc.' Australia'))).'" target="_blank" rel="noopener nofollow">Find out more</a></p></section>';
  return $html.$h; },20);
add_action('wp_head',function(){ if(!is_singular('aw_place')) return; echo '<style id="awpe-css">.awpe{margin:24px 0;display:flex;flex-direction:column;gap:6px}.awpe h2{font-size:1.25em;margin:14px 0 6px}.awpe-ph{margin:0}.awpe-ph img{width:100%;height:auto;max-height:440px;object-fit:cover;border-radius:12px;display:block}.awpe-ph figcaption{font-size:.8em;opacity:.8;margin-top:4px}.awpe-cr{font-size:.9em}.awpe-list,.awpe-stays{list-style:none;padding:0;margin:0;display:grid;gap:8px}.awpe-list li,.awpe-stays li{padding:10px 12px;border:1px solid #e5e7eb;border-radius:10px;background:#fff}.awpe-stays small{display:block;opacity:.8}.awpe-btn,.awpe-btn2{display:inline-block;padding:8px 16px;border-radius:8px;background:#0f766e;color:#fff!important;text-decoration:none;font-weight:600;margin-top:6px}.awpe-btn2{padding:5px 10px;font-size:.9em}</style>'; },99);
add_action('wp_footer',function(){ if(is_singular('aw_place')) echo '<script src="'.esc_url(content_url('mu-plugins/aw-place-assets/aw-place.js?v=2')).'" defer></script>'; },99);
