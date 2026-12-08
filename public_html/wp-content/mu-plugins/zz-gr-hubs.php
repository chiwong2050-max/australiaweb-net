<?php
/* Plugin Name: Australia Web growth hubs (LocalUSA recipe, t2586u, 11 Nov 2026).
 * "<place type> in <town>, <STATE>" hubs at /places/<type>/in/<area-slug>/ for Australian type x town combos with 5+ places.
 * Intro from real counts only, ItemList + BreadcrumbList JSON-LD, links to other types in the town and the same type in the
 * nearest towns, /hubs-sitemap.xml in the Rank Math sitemap index and robots.txt. Cached by 000-gr-hubcache.php (6 h).
 * Undo: /root/bk/growth-recipe-20261111/UNDO.sh
 * 20 Nov 2026 (t3023u): world hubs "<type> in <Town>, <Country>" for 10+ places, split hub sitemap. Undo: /root/bk/seo-recipe-20261120/UNDO.sh */
if(!defined('ABSPATH')) exit;
define('AWG_MIN',5);
define('AWG_WMIN',10); /* world (non-Australian) hubs need 10+ places: seo-recipe-20261120 (t3023u) */
function awg_types(){ return ['attraction'=>'Attractions','beach'=>'Beaches','national-park'=>'National parks','lookout'=>'Lookouts','waterfall'=>'Waterfalls','museum-gallery'=>'Museums & galleries','zoo-wildlife'=>'Zoos & wildlife parks','theme-park'=>'Theme parks','historic-site'=>'Historic sites','mountain-peak'=>'Mountains & peaks','nature-reserve'=>'Nature reserves']; }
function awg_states(){ return ['nsw'=>'New South Wales','vic'=>'Victoria','qld'=>'Queensland','wa'=>'Western Australia','sa'=>'South Australia','tas'=>'Tasmania','nt'=>'Northern Territory','act'=>'Australian Capital Territory']; }
function awg_rebuild(){ global $wpdb; @set_time_limit(600); $T=$wpdb->terms; $TT=$wpdb->term_taxonomy; $TR=$wpdb->term_relationships; $P=$wpdb->posts; $M=$wpdb->postmeta;
  $st=$wpdb->get_col("SELECT tt.term_taxonomy_id FROM $TT tt JOIN $T t ON t.term_id=tt.term_id WHERE tt.taxonomy='aw_state' AND t.slug IN ('nsw','vic','qld','wa','sa','tas','nt','act')"); if(!$st) return 'no states';
  $sin=implode(',',array_map('intval',$st)); $ix=['a'=>[],'combo'=>[],'built'=>time()];
  $rows=$wpdb->get_results("SELECT ta.slug a, ta.name an, ty.slug t, COUNT(*) n, SUM(ph.meta_id IS NOT NULL) ph, AVG(la.meta_value) lat, AVG(lo.meta_value) lng
    FROM $TR rs JOIN $P p ON p.ID=rs.object_id AND p.post_type='aw_place' AND p.post_status='publish'
    JOIN $TR ra ON ra.object_id=p.ID JOIN $TT xa ON xa.term_taxonomy_id=ra.term_taxonomy_id AND xa.taxonomy='aw_area' JOIN $T ta ON ta.term_id=xa.term_id
    JOIN $TR rt ON rt.object_id=p.ID JOIN $TT xt ON xt.term_taxonomy_id=rt.term_taxonomy_id AND xt.taxonomy='aw_type' JOIN $T ty ON ty.term_id=xt.term_id
    LEFT JOIN $M ph ON ph.post_id=p.ID AND ph.meta_key='_aw_photo' LEFT JOIN $M la ON la.post_id=p.ID AND la.meta_key='_aw_lat' LEFT JOIN $M lo ON lo.post_id=p.ID AND lo.meta_key='_aw_lng'
    WHERE rs.term_taxonomy_id IN ($sin) GROUP BY ta.term_id, ty.term_id");
  foreach($rows as $r){ if(!preg_match('~-(nsw|vic|qld|wa|sa|tas|nt|act)$~',$r->a,$m)||!isset(awg_types()[$r->t])) continue;
    if(!isset($ix['a'][$r->a])) $ix['a'][$r->a]=['name'=>html_entity_decode($r->an),'st'=>$m[1],'lat'=>0,'lng'=>0,'w'=>0];
    $A=&$ix['a'][$r->a]; if($r->lat){ $A['lat']=($A['lat']*$A['w']+$r->lat*$r->n)/($A['w']+$r->n); $A['lng']=($A['lng']*$A['w']+$r->lng*$r->n)/($A['w']+$r->n); $A['w']+=$r->n; } unset($A);
    $ix['combo'][$r->a][$r->t]=[(int)$r->n,(int)$r->ph]; }
  foreach($ix['combo'] as $a=>$ts){ $ix['combo'][$a]=array_filter($ts,fn($v)=>$v[0]>=AWG_MIN); if(!$ix['combo'][$a]){ unset($ix['combo'][$a]); unset($ix['a'][$a]); } }
  /* seo-recipe-20261120: world hubs for areas named "Town (Country)" with AWG_WMIN+ places of one type */
  $wr=[]; if(PHP_SAPI==='cli'){ $wpdb->query('SET SESSION max_statement_time=600');
  $wr=$wpdb->get_results($wpdb->prepare("SELECT ta.slug a, ta.name an, ty.slug t, COUNT(*) n, SUM(ph.meta_id IS NOT NULL) ph, AVG(la.meta_value) lat, AVG(lo.meta_value) lng
    FROM $P p JOIN $TR ra ON ra.object_id=p.ID JOIN $TT xa ON xa.term_taxonomy_id=ra.term_taxonomy_id AND xa.taxonomy='aw_area' AND xa.count>=%d JOIN $T ta ON ta.term_id=xa.term_id
    JOIN $TR rt ON rt.object_id=p.ID JOIN $TT xt ON xt.term_taxonomy_id=rt.term_taxonomy_id AND xt.taxonomy='aw_type' JOIN $T ty ON ty.term_id=xt.term_id
    LEFT JOIN $M ph ON ph.post_id=p.ID AND ph.meta_key='_aw_photo' LEFT JOIN $M la ON la.post_id=p.ID AND la.meta_key='_aw_lat' LEFT JOIN $M lo ON lo.post_id=p.ID AND lo.meta_key='_aw_lng'
    WHERE p.post_type='aw_place' AND p.post_status='publish' AND ta.name LIKE %s GROUP BY ta.term_id, ty.term_id HAVING n>=%d",AWG_WMIN,'%(%)',AWG_WMIN)); $wpdb->query('SET SESSION max_statement_time=DEFAULT'); }
  foreach((array)$wr as $r){ if(isset($ix['a'][$r->a])||!preg_match('~^[a-z0-9-]+$~',$r->a)||!isset(awg_types()[$r->t])||!preg_match('~^(.+?)\s*\((.+)\)$~u',html_entity_decode($r->an),$m)) continue;
    $ctry=trim(preg_replace('~\s*\(with [^)]*\)$~','',explode(',',$m[2])[0]));
    if(!isset($ix['w'][$r->a])) $ix['w'][$r->a]=['name'=>trim($m[1]),'st'=>'','ctry'=>$ctry,'lat'=>0,'lng'=>0,'w'=>0];
    $A=&$ix['w'][$r->a]; if($r->lat){ $A['lat']=($A['lat']*$A['w']+$r->lat*$r->n)/($A['w']+$r->n); $A['lng']=($A['lng']*$A['w']+$r->lng*$r->n)/($A['w']+$r->n); $A['w']+=$r->n; } unset($A);
    $ix['wc'][$r->a][$r->t]=[(int)$r->n,(int)$r->ph]; }
  foreach(($ix['w']??[]) as $a=>$A){ $ix['a'][$a]=$A; $ix['combo'][$a]=$ix['wc'][$a]; } unset($ix['w'],$ix['wc']);
  update_option('awg_index',$ix,false); delete_transient('awg_sm'); return ['towns'=>count($ix['combo']),'hubs'=>array_sum(array_map('count',$ix['combo'])),'world_hubs'=>array_sum(array_map(fn($a)=>empty($ix['a'][$a]['st'])?count($ix['combo'][$a]):0,array_keys($ix['combo'])))]; }
function awg_lbl($A){ return $A['st']?$A['name'].', '.strtoupper($A['st']):$A['name'].', '.($A['ctry']??''); }
function awg_region($A){ return $A['st']?(awg_states()[$A['st']]??strtoupper($A['st'])):($A['ctry']??''); }
function awg_tlink($tt,$A){ return $A['st']?add_query_arg('state',$A['st'],get_term_link($tt)):get_term_link($tt); }
function awg_ix(){ static $ix=null; if($ix!==null) return $ix; $ix=get_option('awg_index'); if(!is_array($ix)){ awg_rebuild(); $ix=get_option('awg_index'); } return is_array($ix)?$ix:['a'=>[],'combo'=>[]]; }
function awg_url($t,$a){ return home_url("/places/$t/in/$a/"); }
add_action('init',function(){ add_rewrite_rule('^places/('.implode('|',array_keys(awg_types())).')/in/([a-z0-9-]+)/?$','index.php?awg_t=$matches[1]&awg_a=$matches[2]','top');
  add_rewrite_rule('^places/('.implode('|',array_keys(awg_types())).')/in/([a-z0-9-]+)/?$','index.php?awg_t=$matches[1]&awg_a=$matches[2]','top');
  if(get_option('awg_rw')!=='1'){ flush_rewrite_rules(false); update_option('awg_rw','1',false); } },20);
add_filter('query_vars',function($v){ $v[]='awg_t'; $v[]='awg_a'; return $v; });
add_filter('redirect_canonical',function($r){ return get_query_var('awg_t')?false:$r; });
$GLOBALS['awg_page']=null; function awg_cur(){ return $GLOBALS['awg_page']; }
function awg_km($a,$b,$c,$d){ $r=M_PI/180; $x=sin(($c-$a)*$r/2)**2+cos($a*$r)*cos($c*$r)*sin(($d-$b)*$r/2)**2; return 12742*asin(min(1,sqrt($x))); }
function awg_build($t,$a){ $ix=awg_ix(); if(empty($ix['combo'][$a][$t])) return null; $A=$ix['a'][$a]; $TY=awg_types(); $S=awg_states(); $ST=strtoupper($A['st']);
  $k='awg_p_'.md5($t.'|'.$a.'|'.$ix['built']); $c=get_transient($k); if(is_array($c)) return $c;
  [$n,$ph]=$ix['combo'][$a][$t]; $url=awg_url($t,$a); $label=awg_lbl($A); $title=$TY[$t].' in '.$label;
  $tt=get_term_by('slug',$t,'aw_type'); $at=get_term_by('slug',$a,'aw_area'); if(!$tt||!$at) return null;
  $crumbs=[['Home',home_url('/')],['Places',home_url('/places/')],[$TY[$t],awg_tlink($tt,$A)],[$label,get_term_link($at)],[$TY[$t],$url]];
  $all=array_sum(array_map(fn($v)=>$v[0],$ix['combo'][$a]));
  $intro=sprintf('Australia Web lists %s %s in and around %s, %s.',number_format($n),mb_strtolower($TY[$t]),$A['name'],awg_region($A)).($ph?' '.sprintf('%s %s a photo.',number_format($ph),$ph===1?'has':'have'):'').' Place details come from OpenStreetMap.';
  $ids=get_posts(['post_type'=>'aw_place','post_status'=>'publish','posts_per_page'=>80,'fields'=>'ids','no_found_rows'=>true,'orderby'=>'title','order'=>'ASC','tax_query'=>[['taxonomy'=>'aw_type','field'=>'slug','terms'=>$t],['taxonomy'=>'aw_area','field'=>'slug','terms'=>$a]]]);
  $h='<nav class="lal-crumbs" aria-label="Breadcrumb">'; $o=[]; foreach($crumbs as $i=>$c) $o[]=$i<count($crumbs)-1?'<a href="'.esc_url($c[1]).'">'.esc_html($c[0]).'</a>':'<span>'.esc_html($c[0]).'</span>'; $h.=implode(' › ',$o).'</nav>';
  $h.='<h1>'.esc_html($title).'</h1><p class="lal-intro">'.esc_html($intro).'</p><ul class="awg-list">';
  if($ids) update_meta_cache('post',$ids); foreach($ids as $id){ $d=wp_trim_words(wp_strip_all_tags(get_post_field('post_content',$id)),22); $h.='<li><a href="'.esc_url(get_permalink($id)).'"><strong>'.esc_html(get_the_title($id)).'</strong></a>'.($d?'<br><small>'.esc_html($d).'</small>':'').'</li>'; }
  $h.='</ul><p><a class="lal-btn" href="'.esc_url(get_term_link($at)).'">All '.number_format($at->count).' places in '.esc_html($A['name']).'</a> <a href="'.esc_url(awg_tlink($tt,$A)).'">'.esc_html($A['st']?$TY[$t].' in '.awg_region($A):$TY[$t].' worldwide').'</a></p>';
  $oth=$ix['combo'][$a]; unset($oth[$t]); arsort($oth); if($oth){ $h.='<h2>More to see in '.esc_html($A['name']).'</h2><ul class="lal-chips">'; foreach($oth as $k=>$v) $h.='<li><a href="'.esc_url(awg_url($k,$a)).'">'.esc_html($TY[$k]).' ('.number_format($v[0]).')</a></li>'; $h.='</ul>'; }
  $near=[]; if($A['w']) foreach($ix['combo'] as $b=>$ts){ if($b===$a||empty($ts[$t])||empty($ix['a'][$b]['w'])) continue; $near[$b]=awg_km($A['lat'],$A['lng'],$ix['a'][$b]['lat'],$ix['a'][$b]['lng']); }
  asort($near); $near=array_slice($near,0,10,true); if($near){ $h.='<h2>'.esc_html($TY[$t]).' in nearby towns</h2><ul class="lal-chips">'; foreach($near as $b=>$km) $h.='<li><a href="'.esc_url(awg_url($t,$b)).'">'.esc_html(awg_lbl($ix['a'][$b])).' ('.number_format($ix['combo'][$b][$t][0]).', about '.number_format($km).' km)</a></li>'; $h.='</ul>'; }
  $bl=['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[]]; foreach($crumbs as $i=>$c) $bl['itemListElement'][]=['@type'=>'ListItem','position'=>$i+1,'name'=>$c[0],'item'=>$c[1]];
  $il=['@context'=>'https://schema.org','@type'=>'ItemList','name'=>$title,'numberOfItems'=>$n,'itemListElement'=>[]]; foreach($ids as $i=>$id) $il['itemListElement'][]=['@type'=>'ListItem','position'=>$i+1,'url'=>get_permalink($id),'name'=>get_the_title($id)];
  $p=['html'=>$h,'title'=>$title,'desc'=>mb_substr($intro,0,158),'url'=>$url,'schema'=>[$bl,$il]]; set_transient($k,$p,12*HOUR_IN_SECONDS); return $p; }
add_action('template_redirect',function(){ $t=get_query_var('awg_t'); if(!$t) return; $p=awg_build($t,get_query_var('awg_a')); global $wp_query;
  if(!$p){ $wp_query->set_404(); status_header(404); nocache_headers(); return; }
  $GLOBALS['awg_page']=$p; $wp_query->is_404=false; $wp_query->is_home=false; $wp_query->is_front_page=false; $wp_query->is_page=true; $wp_query->is_singular=true; status_header(200);
  get_header(); echo '<div id="primary" class="content-area lal-wrap"><main class="site-main">'.$p['html'].'</main></div>'; get_footer(); exit; },5);
add_filter('rank_math/frontend/title',function($t){ $p=awg_cur(); return $p?$p['title'].' – Australia Web':$t; },99);
add_filter('rank_math/frontend/description',function($d){ $p=awg_cur(); return $p?$p['desc']:$d; },99);
add_filter('rank_math/frontend/canonical',function($c){ $p=awg_cur(); return $p?$p['url']:$c; },99);
add_filter('rank_math/opengraph/url',function($c){ $p=awg_cur(); return $p?$p['url']:$c; },99);
add_filter('rank_math/frontend/robots',function($r){ if(awg_cur()){ $r['index']='index'; $r['follow']='follow'; } return $r; },1000);
add_filter('rank_math/json_ld',function($d){ return awg_cur()?[]:$d; },99);
add_filter('pre_get_document_title',function($t){ $p=awg_cur(); return $p?$p['title'].' – Australia Web':$t; },99);
add_action('wp_head',function(){ $p=awg_cur(); if(!$p) return; echo '<link rel="canonical" href="'.esc_url($p['url']).'">'."\n"; foreach($p['schema'] as $s) echo '<script type="application/ld+json">'.wp_json_encode($s,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE)."</script>\n";
  echo '<style>.lal-wrap{max-width:1100px;margin:0 auto;padding:16px}.lal-crumbs{font-size:13px;margin-bottom:8px}.lal-intro{font-size:17px}.awg-list{list-style:none;padding:0;columns:2;column-gap:24px}.awg-list li{break-inside:avoid;padding:6px 0;border-bottom:1px solid #eee}.lal-btn{display:inline-block;background:#1b7a43;color:#fff!important;padding:8px 14px;border-radius:8px;text-decoration:none;margin-right:8px}.lal-chips{list-style:none;margin:0 0 12px;padding:0;display:flex;flex-wrap:wrap;gap:8px}.lal-chips li a{display:inline-block;border:1px solid #cfe3d6;border-radius:16px;padding:4px 10px;text-decoration:none}@media(max-width:700px){.awg-list{columns:1}}</style>'."\n"; },1);
function awg_sm_urls(){ $u=get_transient('awg_sm'); if(is_array($u)) return $u; $u=[]; foreach(awg_ix()['combo'] as $a=>$ts) foreach(array_keys($ts) as $t) $u[]=awg_url($t,$a); set_transient('awg_sm',$u,12*HOUR_IN_SECONDS); return $u; }
define('AWG_SMPER',5000);
function awg_sm_xml($urls,$lm){ echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"; foreach($urls as $x) echo '<url><loc>'.esc_url($x).'</loc><lastmod>'.$lm."</lastmod></url>\n"; echo '</urlset>'; }
function awg_sm_parts(){ $n=count(awg_sm_urls()); return $n>AWG_SMPER?(int)ceil($n/AWG_SMPER):0; }
add_action('wp_loaded',function(){ if(is_admin()) return; $p=trim((string)wp_parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/'); if(!preg_match('~^hubs-sitemap(?:-([0-9]+))?\.xml$~',$p,$mm)) return;
  $lm=gmdate('c',awg_ix()['built']??time()); $parts=awg_sm_parts(); $i=isset($mm[1])?(int)$mm[1]:0;
  if($i && ($i>$parts)) return;
  status_header(200); header('Content-Type: application/xml; charset=UTF-8'); header('X-Robots-Tag: noindex, follow'); header('Cache-Control: public, max-age=3600');
  if($i){ awg_sm_xml(array_slice(awg_sm_urls(),($i-1)*AWG_SMPER,AWG_SMPER),$lm); exit; }
  if(!$parts){ awg_sm_xml(awg_sm_urls(),$lm); exit; }
  echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"; for($k=1;$k<=$parts;$k++) echo '<sitemap><loc>'.esc_url(home_url("/hubs-sitemap-$k.xml")).'</loc><lastmod>'.$lm."</lastmod></sitemap>\n"; echo '</sitemapindex>'; exit; },1);
add_filter('rank_math/sitemap/index',function($x){ $lm=gmdate('c',awg_ix()['built']??time()); $parts=awg_sm_parts(); if(!$parts) return $x.'<sitemap><loc>'.esc_url(home_url('/hubs-sitemap.xml')).'</loc><lastmod>'.$lm.'</lastmod></sitemap>';
  for($k=1;$k<=$parts;$k++) $x.='<sitemap><loc>'.esc_url(home_url("/hubs-sitemap-$k.xml")).'</loc><lastmod>'.$lm.'</lastmod></sitemap>'; return $x; });
add_filter('robots_txt',function($o){ return strpos($o,'hubs-sitemap.xml')===false?preg_replace('~(Sitemap: [^\n]*aw-world-types\.xml\n)~',"$1\nSitemap: ".home_url('/hubs-sitemap.xml')."\n",$o,1):$o; },1000);
/* link each Australian place page to its type-in-town hub */
add_filter('the_content',function($c){ if(!is_singular('aw_place')||!in_the_loop()||!is_main_query()) return $c; $ix=awg_ix(); $id=get_the_ID();
  $ar=wp_get_post_terms($id,'aw_area',['fields'=>'slugs']); $ty=wp_get_post_terms($id,'aw_type',['fields'=>'slugs']); foreach((array)$ar as $a) foreach((array)$ty as $t) if(!empty($ix['combo'][$a][$t])) return $c.'<p class="awg-more"><a href="'.esc_url(awg_url($t,$a)).'">More '.esc_html(mb_strtolower(awg_types()[$t])).' in '.esc_html($ix['a'][$a]['name']).' ('.number_format($ix['combo'][$a][$t][0]).') →</a></p>';
  return $c; },30);
