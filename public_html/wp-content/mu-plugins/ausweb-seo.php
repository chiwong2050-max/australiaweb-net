<?php
/* ausweb-seo (29 Oct 2026): indexing fixes. Delete this file to undo.
   Never removes the thin-listing noindex (lu-thin-noindex.php) and never adds content that isn't in the site's own data. */
if (!defined('ABSPATH')) exit;
define('AWS_RM', defined('RANK_MATH_VERSION') || class_exists('RankMath'));
define('AWS_KEYFILE', __DIR__.'/ausweb-indexnow.key');

/* ---------- IndexNow: ping on publish/update (all sites) ---------- */
function aws_indexnow_key(){ $k=@file_get_contents(AWS_KEYFILE); return $k?trim($k):''; }
add_action('transition_post_status',function($new,$old,$p){
  if($new!=='publish' || wp_is_post_revision($p) || !is_post_type_viewable($p->post_type)) return;
  if(get_post_meta($p->ID,'_lu_thin',true)==='1') return;
  $k=aws_indexnow_key(); if(!$k) return;
  $u=get_permalink($p); if(!$u) return;
  wp_remote_get('https://api.indexnow.org/indexnow?url='.rawurlencode($u).'&key='.$k,['timeout'=>2,'blocking'=>false]);
},10,3);
if (AWS_RM) return; /* Rank Math sites manage the rest themselves */

/* ---------- Sitemaps ---------- */
add_filter('wp_sitemaps_add_provider',function($p,$n){ return $n==='users'?false:$p; },10,2);
add_filter('wp_sitemaps_posts_entry',function($e,$post){ $e['lastmod']=mysql2date('c',$post->post_modified_gmt.' +00:00',false); return $e; },10,2);
function aws_utility_slugs(){ return ['search-home','search-result','add-listing','dashboard','sign-in','author-profile','single-category','single-location','single-tag','all-listings','my-account','login','register','cart','checkout']; }
add_filter('wp_sitemaps_posts_query_args',function($a,$pt){
  if($pt==='page'){ $ids=[]; foreach(aws_utility_slugs() as $s){ $pg=get_page_by_path($s); if($pg) $ids[]=$pg->ID; } if($ids) $a['post__not_in']=array_merge($a['post__not_in']??[],$ids); }
  return $a; },10,2);

/* ---------- Robots: noindex author archives and app utility pages ---------- */
function aws_is_utility(){ if(!is_page()) return false; $o=get_queried_object(); return $o && in_array($o->post_name,aws_utility_slugs(),true) && !get_query_var('atbdp_category') && !get_query_var('atbdp_location') && !get_query_var('atbdp_tag'); }
add_filter('wp_robots',function($r){ if(is_author()||is_search()||aws_is_utility()){ unset($r['index'],$r['max-snippet']); $r['noindex']=true; $r['follow']=true; } return $r; },50);

/* ---------- Canonical for sub-routes served by one WP page (e.g. /find/australia/) ---------- */
function aws_req_path(){ return '/'.ltrim((string)parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH),'/'); }
add_filter('get_canonical_url',function($c,$post){
  if(!is_page()||is_paged()) return $c;
  $cp=(string)parse_url($c,PHP_URL_PATH); $rp=aws_req_path();
  if($cp && $rp!==$cp && strpos($rp,$cp)===0 && http_response_code()==200) return home_url(user_trailingslashit(untrailingslashit($rp)));
  return $c; },20,2);

/* ---------- Real-data descriptions where the page would otherwise reuse the tagline ---------- */
function aws_listing_desc(){
  if(!is_singular()) return '';
  $p=get_queried_object(); if(!$p) return ''; $m=function($k)use($p){ return trim((string)get_post_meta($p->ID,$k,true)); };
  $site=get_bloginfo('name'); $n=html_entity_decode(get_the_title($p),ENT_QUOTES,'UTF-8');
  if($p->post_type==='church'){ $where=implode(', ',array_filter([$m('of_city'),$m('of_country')])); $d=trim($n.' is a'.(preg_match('/^[aeiou]/i',$m('of_denom'))?'n ':' ').($m('of_denom')?:'').' church'.($where?" in $where":'').'.');
    $d=preg_replace('/\s+/',' ',$d); if($m('of_addr')) $d.=' Address: '.$m('of_addr').'.'; return $d.' Service details and directions on '.$site.'.'; }
  if(preg_match('/^([a-z]{2,3})_listing$/',$p->post_type,$mm)){ $k='_'.$mm[1].'_';
    if(trim(wp_strip_all_tags($p->post_content))!=='' && mb_strlen(trim(wp_strip_all_tags($p->post_content)))>=40) return '';
    $where=implode(', ',array_filter([$m($k.'city')?:$m($k.'town'),$m($k.'country')?:$m($k.'state')])); $d=$n.($where?" in $where":'').'.';
    if($m($k.'address')) $d.=' Address: '.$m($k.'address').'.';
    $has=array_filter(['phone'=>$m($k.'phone'),'website'=>$m($k.'web'),'opening hours'=>$m($k.'hours')]); if($has) $d.=' '.ucfirst(implode(', ',array_keys($has))).' on '.$site.'.';
    return $d; }
  return '';
}
function aws_term_desc(){
  if(!(is_tax()||is_category()||is_tag())) return ''; if(is_tax('aw_type')) return ''; /* t1686: zz-aw-intl-seo supplies scoped desc */
  $t=get_queried_object(); if(!$t||trim(wp_strip_all_tags($t->description))!=='') return '';
  $where=$t->name; if($t->parent){ $pt=get_term($t->parent,$t->taxonomy); if($pt&&!is_wp_error($pt)) $where.=', '.$pt->name; }
  $cnt=(int)$t->count; $site=get_bloginfo('name');
  return $cnt>0 ? sprintf('%s: browse %s listing%s on %s.',$where,number_format_i18n($cnt),$cnt==1?'':'s',$site) : sprintf('%s on %s.',$where,$site);
}
add_action('wp_head',function(){
  $d=aws_term_desc(); if(!$d) $d=aws_listing_desc();
  if($d) echo '<meta name="description" content="'.esc_attr(mb_strlen($d)>158?rtrim(mb_substr($d,0,155)).'…':$d).'">'."\n";
},1);

/* ---------- JSON-LD: BreadcrumbList + Church where missing ---------- */
function aws_crumbs(){
  if(is_front_page()||is_404()||is_search()) return null;
  $items=[['Home',home_url('/')]];
  if(is_singular()){ $p=get_queried_object();
    $anc=array_reverse(get_post_ancestors($p)); foreach($anc as $a) $items[]=[get_the_title($a),get_permalink($a)];
    if(!in_array($p->post_type,['page','post'],true)){ $o=get_post_type_object($p->post_type); $al=get_post_type_archive_link($p->post_type); if($o&&$al) $items[]=[$o->labels->name,$al]; }
    $items[]=[get_the_title($p),get_permalink($p)];
  } elseif(is_tax()||is_category()||is_tag()){ $t=get_queried_object(); $ch=[]; $x=$t; while($x&&!is_wp_error($x)){ array_unshift($ch,$x); $x=$x->parent?get_term($x->parent,$x->taxonomy):null; }
    foreach($ch as $c) $items[]=[$c->name,get_term_link($c)];
  } else return null;
  $l=[]; foreach($items as $i=>$it) $l[]=['@type'=>'ListItem','position'=>$i+1,'name'=>wp_strip_all_tags(html_entity_decode($it[0],ENT_QUOTES,'UTF-8')),'item'=>$it[1]];
  return count($l)>1?['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$l]:null;
}
function aws_church_ld(){
  if(!is_singular('church')) return null; $p=get_queried_object(); $m=function($k)use($p){ return trim((string)get_post_meta($p->ID,$k,true)); };
  $ld=['@context'=>'https://schema.org','@type'=>'Church','name'=>html_entity_decode(get_the_title($p),ENT_QUOTES,'UTF-8'),'url'=>get_permalink($p)];
  $ad=array_filter(['@type'=>'PostalAddress','streetAddress'=>$m('of_addr'),'addressLocality'=>$m('of_city'),'addressCountry'=>$m('of_country')]); if(count($ad)>1) $ld['address']=$ad;
  if(is_numeric($m('of_lat'))&&is_numeric(ltrim($m('of_lng'),"'"))) $ld['geo']=['@type'=>'GeoCoordinates','latitude'=>(float)$m('of_lat'),'longitude'=>(float)ltrim($m('of_lng'),"'")];
  if($m('of_phone')) $ld['telephone']=$m('of_phone'); if(preg_match('~^https?://~',$m('of_web'))) $ld['sameAs']=$m('of_web');
  return $ld;
}
add_action('template_redirect',function(){
  if(is_admin()||is_feed()||is_robots()||($_SERVER['REQUEST_METHOD']??'')!=='GET') return;
  ob_start(function($h){
    if(stripos($h,'</head>')===false) return $h; $add='';
    if(stripos($h,'"BreadcrumbList"')===false && ($b=aws_crumbs())) $add.='<script type="application/ld+json">'.wp_json_encode($b,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>'."\n";
    if(!preg_match('~"@type"\s*:\s*"(Church|PlaceOfWorship|LocalBusiness)"~',$h) && ($c=aws_church_ld())) $add.='<script type="application/ld+json">'.wp_json_encode($c,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>'."\n";
    return $add?preg_replace('~</head>~i',$add.'</head>',$h,1):$h;
  });
},5);

/* ---------- Directorist /single-tag|category|location/<slug>/ pages: real term title + description ---------- */
function aws_dir_term(){
  static $t=false; if($t!==false) return $t; $t=null;
  foreach(['atbdp_tag'=>'at_biz_dir-tags','atbdp_category'=>'at_biz_dir-category','atbdp_location'=>'at_biz_dir-location'] as $v=>$tax){
    $s=get_query_var($v); if($s && taxonomy_exists($tax)){ $x=get_term_by('slug',$s,$tax); if($x){ $t=$x; break; } } }
  return $t;
}
add_filter('document_title_parts',function($p){ if(($t=aws_dir_term())){ $p['title']=$t->name.((int)$t->parent&&($pt=get_term($t->parent,$t->taxonomy))&&!is_wp_error($pt)?', '.$pt->name:''); } return $p; },30);
add_action('wp_head',function(){ if(!($t=aws_dir_term())) return; $c=(int)$t->count;
  $d=trim(wp_strip_all_tags($t->description))?:sprintf('%s: browse %s place%s on %s.',$t->name,number_format_i18n($c),$c==1?'':'s',get_bloginfo('name'));
  echo '<meta name="description" content="'.esc_attr(mb_substr($d,0,158)).'">'."\n"; },1);

/* ---------- Sitemap index: page count must match the thin-filtered listings (else index links to 404 sub-sitemaps) ---------- */
add_filter('wp_sitemaps_posts_pre_max_num_pages',function($n,$pt){
  if(!function_exists('lutn_cfg')||!in_array($pt,lutn_cfg()['pt'],true)) return $n;
  $k='aws_smcount_'.$pt; $c=get_transient($k);
  if($c===false){ global $wpdb; $c=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_lu_thin' AND m.meta_value='0' WHERE p.post_type=%s AND p.post_status='publish'",$pt)); set_transient($k,$c,6*HOUR_IN_SECONDS); }
  return max(1,(int)ceil($c/wp_sitemaps_get_max_urls('post')));
},10,2);
