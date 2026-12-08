<?php
/* Plugin Name: AW FAQ page – renders /faq/ from aw-faq.json with matching FAQPage JSON-LD, title, meta description and a footer link. Remove this file (and aw-faq.json) to undo. */
if (!defined('ABSPATH')) exit;
function aw_faq_data(){ static $d=null; if($d===null){ $f=__DIR__.'/aw-faq.json'; $d=is_readable($f)?json_decode(file_get_contents($f),true):false; } return $d; }
/* Live place count so numbers stay true: rounded down to the nearest 100,000, cached 6h. {{places}} token in aw-faq.json. */
function aw_faq_count(){ $n=get_transient('aw_faq_pc');
  if($n===false||(int)$n<1){ $c=(int)wp_count_posts('aw_place')->publish; if($c<1) $c=600000; set_transient('aw_faq_pc',$c,6*HOUR_IN_SECONDS); $n=$c; }
  return number_format_i18n((int)(floor((int)$n/100000)*100000)); }
function aw_faq_txt($s){ return str_replace('{{places}}',aw_faq_count(),(string)$s); }
function aw_faq_path(){ $d=aw_faq_data(); return $d && !empty($d['path']) ? trim($d['path'],'/') : 'faq'; }
function aw_faq_is(){ if(!aw_faq_data()||!is_page()) return false; $p=get_queried_object(); return $p && get_page_uri($p)===aw_faq_path(); }
function aw_faq_html(){ $d=aw_faq_data(); $h='<div class="aw-faq">';
  if(!empty($d['intro'])) $h.='<p>'.esc_html(aw_faq_txt($d['intro'])).'</p>';
  foreach($d['qa'] as $q) $h.='<h2 style="font-size:1.15em;margin:1.4em 0 .4em">'.esc_html($q[0]).'</h2><p>'.esc_html(aw_faq_txt($q[1])).'</p>';
  return $h.'</div>'; }
function aw_faq_ld(){ $d=aw_faq_data(); $e=[]; foreach($d['qa'] as $q) $e[]=['@type'=>'Question','name'=>$q[0],'acceptedAnswer'=>['@type'=>'Answer','text'=>aw_faq_txt($q[1])]];
  return '<script type="application/ld+json">'.wp_json_encode(['@context'=>'https://schema.org','@type'=>'FAQPage','url'=>home_url('/'.aw_faq_path().'/'),'mainEntity'=>$e],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>'; }
add_filter('the_content',function($c){ return (in_the_loop() && aw_faq_is()) ? aw_faq_html() : $c; },99);
add_action('wp_head',function(){ if(aw_faq_is()) echo aw_faq_ld()."\n"; },5);
add_action('template_redirect',function(){
  if(is_admin()||wp_doing_ajax()||is_feed()||(defined('REST_REQUEST')&&REST_REQUEST)) return;
  $is=aw_faq_is(); $d=aw_faq_data(); if(!$d) return;
  ob_start(function($html) use($is,$d){
    if(stripos($html,'<html')===false) return $html;
    if($is){
      $t=esc_html($d['title']); $ds=esc_attr(aw_faq_txt($d['desc']));
      $html=preg_replace('#<title>.*?</title>#s','<title>'.$t.'</title>',$html,1);
      foreach(['og:title'=>$t,'twitter:title'=>$t] as $k=>$v) $html=preg_replace('#(<meta[^>]+(?:property|name)="'.$k.'"[^>]+content=")[^"]*#','${1}'.$v,$html,1);
      if(preg_match('#<meta[^>]+name="description"#i',$html)) $html=preg_replace('#(<meta[^>]+name="description"[^>]+content=")[^"]*#i','${1}'.$ds,$html);
      else $html=preg_replace('#</title>#','</title>'."\n".'<meta name="description" content="'.$ds.'" />',$html,1);
      foreach(['og:description','twitter:description'] as $k) $html=preg_replace('#(<meta[^>]+(?:property|name)="'.$k.'"[^>]+content=")[^"]*#','${1}'.$ds,$html,1);
      if(strpos($html,'"FAQPage"')===false) $html=preg_replace('#</head>#',aw_faq_ld().'</head>',$html,1);
    }
    $u=home_url('/'.aw_faq_path().'/'); $fp=strripos($html,'<footer'); $tail=(int)(strlen($html)/2); if($fp!==false&&$fp<$tail) $tail=$fp;
    if(!preg_match('#<a\s[^>]*href="(?:'.preg_quote($u,'#').'|/'.preg_quote(aw_faq_path(),'#').'/)"#',$html) && preg_match_all('#<a\s[^>]*href="[^"]*privacy[^"]*"[^>]*>.*?</a>#is',$html,$m,PREG_OFFSET_CAPTURE)){
      $last=end($m[0]); if($last[1]>=$tail){ $pos=$last[1]+strlen($last[0]); $html=substr($html,0,$pos).' · <a href="'.esc_url($u).'">FAQ</a>'.substr($html,$pos); }
    }
    return $html; });
},1);
