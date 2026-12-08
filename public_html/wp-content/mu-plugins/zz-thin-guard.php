<?php
/*
 * zz-thin-guard: conservative noindex,follow + sitemap exclusion for thin archive/listing pages.
 * No content deleted, no URL changes, no 404s. Undo: delete this file (then clear page caches).
 * Counts are cached in a transient rebuilt daily by a single cron event (no heavy queries per view).
 */
if (!defined('ABSPATH')) exit;
define('TG_MIN_TERM', 3);   // public taxonomy terms need >= 3 published items
define('TG_MIN_TAG', 5);    // tag taxonomies need >= 5 published items
function tg_host(){ return preg_replace('/^www\./','',strtolower(parse_url(home_url(),PHP_URL_HOST))); }
function tg_cfg(){ static $c; if($c!==null) return $c;
  $all=[
    'beautytherapy.au'=>['listing'=>['bt_listing','_bt_']],
    'massagetherapy.au'=>['listing'=>['mt_listing','_mt_']],
    'therapies.au'=>['listing'=>['tp_listing','_tp_']],
    'localaus.xyz'=>['skip_pages'=>['single-tag']],
  ];
  $h=tg_host(); foreach($all as $k=>$v){ if(strpos($h,strtok($k,'.'))===0) return $c=$v; } return $c=[]; }

/* ---------- cached counts ---------- */
function tg_data(){ static $d; if($d!==null) return $d; $d=get_transient('tg_data_v1');
  if(!is_array($d)){ $d=['terms'=>[],'thin_ids'=>[],'built'=>0]; if(!wp_next_scheduled('tg_rebuild')) wp_schedule_single_event(time()+30,'tg_rebuild'); }
  return $d; }
add_action('tg_rebuild','tg_rebuild'); function tg_rebuild(){ global $wpdb; @set_time_limit(300);
  $tax=array_values(get_taxonomies(['public'=>true])); if(!$tax){ return; }
  $in="'".implode("','",array_map('esc_sql',$tax))."'";
  $rows=$wpdb->get_results("SELECT tt.term_id, COUNT(p.ID) n FROM {$wpdb->term_taxonomy} tt LEFT JOIN {$wpdb->term_relationships} tr ON tr.term_taxonomy_id=tt.term_taxonomy_id LEFT JOIN {$wpdb->posts} p ON p.ID=tr.object_id AND p.post_status='publish' WHERE tt.taxonomy IN ($in) GROUP BY tt.term_id");
  $t=[]; foreach($rows as $r) $t[(int)$r->term_id]=(int)$r->n;
  $ids=[]; $c=tg_cfg();
  if(!empty($c['listing'])){ [$pt,$px]=$c['listing'];
    $f=['address','phone','web','hours']; $sel=[]; foreach($f as $k) $sel[]="(SELECT COUNT(*)>0 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='".esc_sql($px.$k)."' AND m.meta_value<>'')";
    $sel[]="(SELECT COUNT(*)>0 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_thumbnail_id')";
    $ids=array_map('intval',$wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p WHERE p.post_type=%s AND p.post_status='publish' AND CHAR_LENGTH(TRIM(p.post_content))<80 AND (".implode('+',$sel).")<2",$pt))); }
  set_transient('tg_data_v1',['terms'=>$t,'thin_ids'=>$ids,'built'=>time()],2*DAY_IN_SECONDS);
  set_transient('tg_thin_ids_v1',$ids,2*DAY_IN_SECONDS); }
/* memlog-20261209: hot per-request path (robots filters on every page, incl. 630k place pages) only needs
   the small thin_ids list, not the ~155k-entry term-count map. Read it from its own small transient so place
   pages stop unserialising the whole map. Falls back to (and self-heals from) the combined blob. */
function tg_thin_ids(){ static $ids=null; if($ids!==null) return $ids;
  $x=get_transient('tg_thin_ids_v1');
  if(is_array($x)) return $ids=$x;
  $d=tg_data(); $ids=(is_array($d)&&isset($d['thin_ids'])&&is_array($d['thin_ids']))?$d['thin_ids']:[];
  set_transient('tg_thin_ids_v1',$ids,2*DAY_IN_SECONDS); return $ids; }
add_action('init',function(){ if(!wp_next_scheduled('tg_rebuild_daily')) wp_schedule_event(time()+3600,'daily','tg_rebuild_daily'); });
add_action('tg_rebuild_daily','tg_rebuild');

function tg_term_thin($term){ if(!$term||empty($term->taxonomy)) return false; $d=tg_data();
  $n=isset($d['terms'][$term->term_id])?$d['terms'][$term->term_id]:(int)$term->count;
  $min=(substr($term->taxonomy,-4)==='tags'||$term->taxonomy==='post_tag')?TG_MIN_TAG:TG_MIN_TERM; return $n<$min; }
function tg_is_thin_view(){ static $r; if($r!==null) return $r;
  if(is_author()||is_search()||is_date()||is_attachment()) return $r=true;
  if(is_category()||is_tag()||is_tax()){ $o=get_queried_object(); if($o instanceof WP_Term && tg_term_thin($o)) return $r=true; }
  if(is_singular()){ $id=get_queried_object_id(); $c=tg_cfg();
    if(in_array($id,tg_thin_ids(),true)) return $r=true;
    if(is_page()){ foreach(['atbdp_location'=>'at_biz_dir-location','atbdp_category'=>'at_biz_dir-category','atbdp_tag'=>'at_biz_dir-tags'] as $qv=>$tx){ $sl=get_query_var($qv);
        if($sl){ $t=get_term_by('slug',$sl,$tx); return $r=($t && tg_term_thin($t)); } } }
    if(!empty($c['skip_pages']) && is_page() && in_array(get_post_field('post_name',$id),$c['skip_pages'],true)) return $r=true; }
  return $r=false; }

/* ---------- robots ---------- */
add_filter('wp_robots',function($a){ if(tg_is_thin_view()){ unset($a['index'],$a['max-snippet'],$a['max-image-preview'],$a['max-video-preview']); $a['noindex']=true; $a['follow']=true; } return $a; },999);
add_filter('rank_math/frontend/robots',function($r){ if(tg_is_thin_view()){ $r['index']='noindex'; $r['follow']='follow'; } return $r; },999);

/* ---------- sitemaps (core + Rank Math) ---------- */
function tg_thin_term_ids($tax){ $d=tg_data(); $out=[]; $min=(substr($tax,-4)==='tags'||$tax==='post_tag')?TG_MIN_TAG:TG_MIN_TERM;
  if(!$d['built']) return []; foreach(get_terms(['taxonomy'=>$tax,'hide_empty'=>false,'fields'=>'ids']) as $id){ if(($d['terms'][$id]??0)<$min) $out[]=(int)$id; } return $out; }
add_filter('wp_sitemaps_taxonomies_query_args',function($a,$tax){ $x=tg_thin_term_ids($tax); if($x) $a['exclude']=array_merge((array)($a['exclude']??[]),$x); return $a; },20,2);
add_filter('wp_sitemaps_taxonomies',function($t){ unset($t['post_tag']); return $t; });
add_filter('wp_sitemaps_posts_query_args',function($a,$pt){ $x=tg_thin_ids(); $c=tg_cfg();
  if($x) $a['post__not_in']=array_merge((array)($a['post__not_in']??[]),$x);
  if($pt==='page' && !empty($c['skip_pages'])){ foreach($c['skip_pages'] as $s){ $p=get_page_by_path($s); if($p) $a['post__not_in'][]=$p->ID; } }
  return $a; },20,2);
add_filter('rank_math/sitemap/entry',function($url,$type,$obj){
  if($type==='term' && $obj instanceof WP_Term && tg_term_thin($obj)) return false;
  if($type==='post' && is_object($obj)){ if(in_array((int)$obj->ID,tg_thin_ids(),true)) return false; $c=tg_cfg();
    if(!empty($c['skip_pages']) && $obj->post_type==='page' && in_array($obj->post_name,$c['skip_pages'],true)) return false; }
  return $url; },20,3);

/* ---------- localusa landing pages: one canonical only ---------- */
add_filter('get_canonical_url',function($u){ return (function_exists('lul_cur') && lul_cur() && !defined('RANK_MATH_VERSION')) ? '' : $u; },99);

/* ---------- opencare.help custom routes (own renderer): X-Robots-Tag + sitemap ---------- */
function tg_oc_thin_sql(){ return "(description IS NULL OR CHAR_LENGTH(description)<80) AND ((address<>'')+(phone<>'')+(website<>'')+(hours<>'')+(email<>''))<2"; }
if(strpos(tg_host(),'opencare')===0){
  add_action('template_redirect',function(){ if(!function_exists('oc_t')) return; global $wpdb; $T=oc_t('services');
    $p=trim(strtok((string)($_SERVER['REQUEST_URI']??'/'),'?'),'/'); $nx=false;
    if(preg_match('#^s/([^/]+)$#',$p,$m)) $nx=(bool)$wpdb->get_var($wpdb->prepare("SELECT 1 FROM $T WHERE slug=%s AND ".tg_oc_thin_sql(),$m[1]));
    elseif(preg_match('#^in/au/([a-z]+)/([^/]+)$#',$p,$m) && function_exists('oc_city_slug')){ $k='tg_oc_'.md5($p); $n=get_transient($k);
      if($n===false){ $n=0; foreach($wpdb->get_col($wpdb->prepare("SELECT city FROM $T WHERE country='AU' AND region=%s AND status='publish' AND city<>'' LIMIT 3000",$m[1])) as $c) if(oc_city_slug($c)===$m[2]) $n++; set_transient($k,$n,DAY_IN_SECONDS); }
      $nx=(int)$n<TG_MIN_TERM; }
    elseif(preg_match('#^search$#',$p) && !empty($_GET)) $nx=true;
    if($nx && !headers_sent()) header('X-Robots-Tag: noindex, follow'); },0);
  add_filter('wp_sitemaps_add_provider',function($prov,$name){ if($name!=='opencare'||!class_exists('AW_OC_Sitemap')) return $prov;
    if(!class_exists('TG_OC_Sitemap')){ eval('class TG_OC_Sitemap extends AW_OC_Sitemap {
      public function get_max_num_pages($sub=""){ global $wpdb; if($sub!=="services") return 1; $T=oc_t("services"); return max(1,(int)ceil($wpdb->get_var("SELECT COUNT(*) FROM $T WHERE status=\'publish\' AND NOT (".tg_oc_thin_sql().")")/2000)); }
      public function get_url_list($page,$sub=""){ global $wpdb; $T=oc_t("services"); $out=[];
        if($sub==="services"){ foreach($wpdb->get_results($wpdb->prepare("SELECT slug,last_checked FROM $T WHERE status=\'publish\' AND NOT (".tg_oc_thin_sql().") ORDER BY id LIMIT %d OFFSET %d",2000,($page-1)*2000)) as $r){ $u=["loc"=>home_url("/s/".$r->slug."/")]; if($r->last_checked&&strtotime($r->last_checked)) $u["lastmod"]=gmdate("c",strtotime($r->last_checked)); $out[]=$u; } return $out; }
        $out=parent::get_url_list($page,$sub); $keep=[]; $ok=[];
        foreach($wpdb->get_results("SELECT region,city,COUNT(*) n FROM $T WHERE country=\'AU\' AND status=\'publish\' AND city<>\'\' GROUP BY region,city HAVING n>=".TG_MIN_TERM) as $x) $ok[home_url("/in/au/".strtolower($x->region)."/".sanitize_title($x->city)."/")]=1;
        foreach($out as $u){ if(preg_match("#/in/au/[a-z]+/[^/]+/$#",$u["loc"]) && empty($ok[$u["loc"]])) continue; $keep[]=$u; } return $keep; } }'); }
    return new TG_OC_Sitemap(); },10,2);
}
