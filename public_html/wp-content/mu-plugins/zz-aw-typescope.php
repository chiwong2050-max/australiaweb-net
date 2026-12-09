<?php
/* zz-aw-typescope (t1422): keep Australia's type lists Australia-only; country-scoped type pages at /world/{country}/type/{type}/.
   Undo: /root/bk/aw-typescope-20261101/UNDO.sh */
if(!defined('ABSPATH')) exit;
function awts_au(){ return defined('AWH_ST')?array_keys(AWH_ST):['nsw','vic','qld','wa','sa','tas','act','nt']; }
function awts_cc_term(){ static $t=false; if($t!==false) return $t; $s=get_query_var('aw_cc'); $t=null;
  if($s && function_exists('aww_countries')) foreach(aww_countries() as $c) if($c['slug']===$s){ $t=$c; break; } return $t; }
add_filter('query_vars',function($v){ $v[]='aw_cc'; return $v; });
add_action('init',function(){
  add_rewrite_rule('^world/([a-z0-9-]+)/type/([a-z0-9-]+)/page/([0-9]+)/?$','index.php?aw_type=$matches[2]&aw_cc=$matches[1]&paged=$matches[3]','top');
  add_rewrite_rule('^world/([a-z0-9-]+)/type/([a-z0-9-]+)/?$','index.php?aw_type=$matches[2]&aw_cc=$matches[1]','top');
  add_rewrite_rule('^aw-world-types\.xml$','index.php?awts_sm=1','top');
  if(get_option('awts_rw')!=='3'){ flush_rewrite_rules(false); update_option('awts_rw','3'); } });
add_filter('query_vars',function($v){ $v[]='awts_sm'; return $v; });
/* scope main queries */
add_action('pre_get_posts',function($q){ if(is_admin()||!$q->is_main_query()) return;
  $pt=$q->get('post_type'); $search_places=$q->is_search() && ($pt==='aw_place'||(is_array($pt)&&$pt===['aw_place']));
  if(!($q->is_tax('aw_type')||$q->is_post_type_archive('aw_place')||$search_places)) return;
  $cc=$q->get('aw_cc');
  if($cc){ $c=awts_cc_term(); if(!$c){ $q->set_404(); status_header(404); return; } $terms=[$c['slug']]; } else $terms=awts_au();
  $tq=(array)$q->get('tax_query'); $tq[]=['taxonomy'=>'aw_state','field'=>'slug','terms'=>$terms]; $q->set('tax_query',$tq); },20);
add_filter('redirect_canonical',function($r){ return get_query_var('aw_cc')?false:$r; });
/* titles + canonicals for country type pages */
function awts_label(){ $c=awts_cc_term(); $o=get_queried_object(); if(!$c||!($o instanceof WP_Term)) return null; return html_entity_decode($o->name).' in '.$c['name']; }
add_filter('get_the_archive_title',function($t){ $l=awts_label(); if($l) return esc_html($l); if(is_tax('aw_type')){ $o=get_queried_object(); return esc_html(html_entity_decode($o->name)).' in Australia'; } return $t; },99);
add_filter('rank_math/frontend/title',function($t){ $l=awts_label(); if($l) return $l.' – Australia Web'; if(is_tax('aw_type')){ $o=get_queried_object(); return html_entity_decode($o->name).' in Australia – Australia Web'; } return $t; },99);
add_filter('rank_math/frontend/description',function($d){ $l=awts_label(); if($l){ global $wp_query; return number_format($wp_query->found_posts).' '.strtolower($l).', with maps and directions. Place data from OpenStreetMap.'; } return $d; },99);
add_filter('rank_math/frontend/canonical',function($u){ $c=awts_cc_term(); if($c && is_tax('aw_type')){ $o=get_queried_object(); $p=max(1,(int)get_query_var('paged')); return home_url('/world/'.$c['slug'].'/type/'.$o->slug.'/'.($p>1?'page/'.$p.'/':'')); } return $u; },99);
add_filter('get_pagenum_link',function($l,$p=0){ $c=awts_cc_term(); if($c && is_tax('aw_type')){ $o=get_queried_object(); $n=(int)preg_replace('~.*/page/(\d+)/?.*~','$1',$l); $n=preg_match('~/page/\d+~',$l)?$n:1; return home_url('/world/'.$c['slug'].'/type/'.$o->slug.'/'.($n>1?'page/'.$n.'/':'')); } return $l; },99,2);
add_filter('rank_math/frontend/breadcrumb/items',function($i){ return $i; });
/* type link on overseas place pages -> that country's type page */
function awts_country_of($pid){ static $m=[]; if(isset($m[$pid])) return $m[$pid]; $s=wp_get_object_terms($pid,'aw_state',['fields'=>'slugs']); $s=$s&&!is_wp_error($s)?$s[0]:''; return $m[$pid]=($s&&!in_array($s,awts_au(),true))?$s:''; }
add_filter('term_link',function($u,$t,$tax){ if($tax!=='aw_type') return $u; if(get_query_var('aw_cc')&&awts_cc_term()) return home_url('/world/'.awts_cc_term()['slug'].'/type/'.$t->slug.'/');
  if(is_singular('aw_place')){ $c=awts_country_of(get_queried_object_id()); if($c) return home_url('/world/'.$c.'/type/'.$t->slug.'/'); } return $u; },20,3);
/* AU-only counts */
function awts_type_counts($stateSlugs){ global $wpdb; $in="'".implode("','",array_map('esc_sql',$stateSlugs))."'";
  return $wpdb->get_results("SELECT t.slug,t.name,COUNT(DISTINCT p.ID) c FROM {$wpdb->posts} p JOIN {$wpdb->term_relationships} r ON r.object_id=p.ID JOIN {$wpdb->term_taxonomy} x ON x.term_taxonomy_id=r.term_taxonomy_id AND x.taxonomy='aw_type' JOIN {$wpdb->terms} t ON t.term_id=x.term_id JOIN {$wpdb->term_relationships} r2 ON r2.object_id=p.ID JOIN {$wpdb->term_taxonomy} x2 ON x2.term_taxonomy_id=r2.term_taxonomy_id AND x2.taxonomy='aw_state' JOIN {$wpdb->terms} s ON s.term_id=x2.term_id AND s.slug IN ($in) WHERE p.post_type='aw_place' AND p.post_status='publish' GROUP BY t.term_id ORDER BY c DESC",ARRAY_A); }
add_filter('pre_set_transient_awh_counts',function($c){ if(!is_array($c)) return $c; global $wpdb;
  /* AU-only type counts; keep whatever was there when the query failed or returned nothing. */
  $t=awts_type_counts(awts_au()); if($t && empty($wpdb->last_error)) $c['type']=$t;
  /* Australia-only total from the 8 Australian state rows. Never the worldwide count. Leave the total untouched when
     the state list is missing, so awh_counts() in aw-home.php rejects the whole rebuild and keeps the last good copy. */
  if(!empty($c['state'])){ $au=array_filter($c['state'],fn($s)=>in_array($s['slug'],awts_au(),true)); if($au) $c['total']=array_sum(array_map(fn($s)=>(int)$s['c'],$au)); }
  return $c; },20);
/* country page: type chips */
function awts_country_types($slug){ $k='awts_ct_'.$slug; $d=get_transient($k); if(!is_array($d)){ $d=awts_type_counts([$slug]); set_transient($k,$d,12*HOUR_IN_SECONDS); } return $d; }
add_filter('the_content',function($h){ if(!is_page()||!in_the_loop()||!is_main_query()||doing_filter('get_the_excerpt')) return $h; $cc=get_post_meta(get_the_ID(),'_aww_hub_cc',true)?:get_post_meta(get_the_ID(),'_aw_world_hub',true);
  if(!$cc||$cc==='index'||!function_exists('aww_country')) return $h; $c=aww_country($cc); if(!$c) return $h;
  $o='<h2>Browse '.esc_html($c['name']).' by type</h2><div class="awh-chips">'; foreach(awts_country_types($c['slug']) as $t) $o.='<a href="'.esc_url(home_url('/world/'.$c['slug'].'/type/'.$t['slug'].'/')).'">'.esc_html(html_entity_decode($t['name'])).' <b>'.number_format($t['c']).'</b></a>'; $o.='</div>';
  $p=strpos($h,'<div id="aww-map"'); return $p!==false? substr($h,0,$p).$o.substr($h,$p) : $o.$h; },100);
/* sitemap of country type pages (>=3 places) */
add_action('template_redirect',function(){ if(!get_query_var('awts_sm')) return; header('Content-Type: application/xml; charset=UTF-8'); header('X-Robots-Tag: noindex, follow', true);
  echo '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
  foreach(aww_countries() as $c) foreach(awts_country_types($c['slug']) as $t) if((int)$t['c']>=3) echo '<url><loc>'.esc_url(home_url('/world/'.$c['slug'].'/type/'.$t['slug'].'/')).'</loc></url>';
  echo '</urlset>'; exit; },1);
add_filter('rank_math/sitemap/index',function($x){ return $x.'<sitemap><loc>'.esc_url(home_url('/aw-world-types.xml')).'</loc><lastmod>'.gmdate('c').'</lastmod></sitemap>'; });
add_filter('robots_txt',function($o){ return $o."\nSitemap: ".home_url('/aw-world-types.xml')."\n"; },99);
