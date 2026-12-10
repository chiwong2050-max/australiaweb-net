<?php
/* zz-aw-intl-seo (t1686): country-specific titles/descriptions for world pages + better type titles. Undo: /root/bk/aw-intl-seo-20261103/UNDO.sh */
if(!defined('ABSPATH')) exit;
function awis_types(){ return ['attraction'=>['Attractions & things to do','attractions and things to do'],'beach'=>['Beaches','beaches'],'hidden-gem'=>['Hidden gems','hidden gems'],'historic-site'=>['Historic sites & heritage places','historic sites and heritage places'],'lookout'=>['Lookouts & viewpoints','lookouts and viewpoints'],'mountain-peak'=>['Mountains & peaks','mountains and peaks'],'museum-gallery'=>['Museums & galleries','museums and galleries'],'national-park'=>['National parks','national parks'],'nature-reserve'=>['Nature reserves','nature reserves'],'theme-park'=>['Theme parks','theme parks'],'walk-trail'=>['Walks & trails','walks and trails'],'waterfall'=>['Waterfalls','waterfalls'],'zoo-wildlife'=>['Zoos & wildlife parks','zoos and wildlife parks']]; }
function awis_ctx(){ static $x=false; if($x!==false) return $x; $x=null;
  if(is_tax('aw_type')){ $o=get_queried_object(); $T=awis_types(); $n=html_entity_decode($o->name); $t=$T[$o->slug]??[$n,strtolower($n)];
    $c=function_exists('awts_cc_term')?awts_cc_term():null; global $wp_query; $x=['k'=>'type','t'=>$t,'where'=>$c?$c['name']:'Australia','n'=>(int)$wp_query->found_posts,'world'=>(bool)$c,'p'=>max(1,(int)get_query_var('paged'))]; }
  elseif(is_page()){ $h=get_post_meta(get_the_ID(),'_aww_hub_cc',true)?:get_post_meta(get_the_ID(),'_aw_world_hub',true);
    if($h==='index') $x=['k'=>'world'];
    elseif($h && function_exists('aww_country') && ($c=aww_country($h))) $x=['k'=>'country','where'=>$c['name'],'n'=>(int)$c['n']]; }
  return $x; }
add_filter('rank_math/frontend/title',function($t){ $x=awis_ctx(); if(!$x) return $t; $pg=(!empty($x['p'])&&$x['p']>1)?' (page '.$x['p'].')':'';
  if($x['k']==='type') return $x['t'][0].' in '.$x['where'].($x['n']?': '.number_format($x['n']).' places to visit, map and directions':': map and guide').$pg.' | Australia Web';
  if($x['k']==='country') return 'Things to do in '.$x['where'].': beaches, waterfalls, lookouts and parks | Australia Web';
  return 'Explore the world by country: places to visit, map and guides | Australia Web'; },120);
add_filter('rank_math/frontend/description',function($d){ $x=awis_ctx(); if(!$x) return $d;
  if($x['k']==='type') return ($x['n']?number_format($x['n']).' ':'').$x['t'][1].' in '.$x['where'].' on a map, grouped by area, with directions and local details. Place data from OpenStreetMap.';
  if($x['k']==='country') return 'Explore '.number_format($x['n']).' places to visit in '.$x['where'].': beaches, waterfalls, lookouts, national parks, museums and historic sites, on a map with directions.';
  return 'Australia first, and the world too: pick a country to find beaches, waterfalls, lookouts, national parks and museums on a map, from open map data.'; },120);
