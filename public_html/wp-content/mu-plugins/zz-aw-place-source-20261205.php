<?php
/* aw-report-fixes-20261205: small plain "Source / Last updated" line at the end of every place page.
   Names only the sources that really apply to this place (real fields: _aw_source, the wiki row in {prefix}aw_wiki, _aw_photo, _cxe_src_* enrichment).
   Plain text, no links, small font. No remote fetches, one tiny indexed query. Undo: delete this file (see /root/bk/aw-report-fixes-20261205/UNDO.sh). */
if(!defined('ABSPATH')) exit;
add_filter('the_content',function($html){
  if(!is_singular('aw_place')||!in_the_loop()||!is_main_query()||doing_filter('get_the_excerpt')||strpos($html,'class="awpe-src"')!==false) return $html;
  global $wpdb; $id=get_the_ID(); $src=[]; $date=get_post_modified_time('U',true,$id);
  $s=get_post_meta($id,'_aw_source',true); if($s==='OpenStreetMap'||$s==='') $src[]='OpenStreetMap contributors';
  $w=function_exists('awpe_row')?awpe_row($id):[];
  if($w){ $r=$wpdb->get_row($wpdb->prepare("SELECT updated FROM {$wpdb->prefix}aw_wiki WHERE post_id=%d AND status IN ('ok','photo','lm')",$id),ARRAY_A);
    if($r&&!empty($r['updated'])){ $u=strtotime($r['updated'].' UTC'); if($u&&$u>$date) $date=$u; }
    if(!empty($w['extract'])) $src[]='Wikipedia (CC BY-SA)';
    if((!empty($w['pop'])&&!empty($w['pop_year']))||(!empty($w['lm'])&&is_array($w['lm']))) $src[]='Wikidata (CC0)'; }
  $ph=!empty($w['photo']['src'])&&strpos($w['photo']['src'],'https://media.tezza.dev/')===0; if(!$ph&&function_exists('aw_photo')&&aw_photo($id)) $ph=true; if($ph) $src[]='Wikimedia Commons (photo)';
  foreach(['_cxe_src_desc','_cxe_src_hours','_cxe_src_email','_cxe_src_addr','_cxe_src_wheel'] as $k) if(get_post_meta($id,$k,true)){ $src[]="the place's own website"; break; }
  if(!$src||!$date) return $html;
  return $html.'<p class="awpe-src" style="font-size:.78em;line-height:1.4;opacity:.75;margin:14px 0 0">Source: '.esc_html(implode(' · ',$src)).' · Last updated '.esc_html(wp_date('F Y',$date)).'</p>';
},40);
