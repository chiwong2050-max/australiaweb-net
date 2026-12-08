<?php
/* Aussie Loo contextual links (13 Nov 2026). Visible, relevant links from
   Australia Web place, city, state, event and trip pages to aussieloo.com.
   Undo: /root/bk/aussieloo-links-20261113/UNDO.sh */
if(!defined('ABSPATH'))exit;

function aw_aloo_capitals(){
  return [
    'nsw'=>['sydney','Sydney'],
    'vic'=>['melbourne','Melbourne'],
    'qld'=>['brisbane','Brisbane'],
    'wa'=>['perth','Perth'],
    'sa'=>['adelaide','Adelaide'],
    'act'=>['canberra','Canberra'],
    'nt'=>['darwin','Darwin'],
    'tas'=>['hobart','Hobart'],
  ];
}

function aw_aloo_is_au_state($st){
  $st=strtolower(trim((string)$st));
  return isset(aw_aloo_capitals()[$st]);
}

function aw_aloo_slug($s){
  $s=strtolower(trim((string)$s));
  $s=str_replace(['\'','’'],'',$s);
  $s=preg_replace('/[^a-z0-9]+/','-',$s);
  return trim($s,'-');
}

function aw_aloo_url($state='',$town='',$lat=0,$lng=0){
  $caps=aw_aloo_capitals();
  $state=strtolower(trim((string)$state));
  $town=aw_aloo_slug($town);
  foreach($caps as $row){
    if($town!=='' && ($town===$row[0] || strpos($town,$row[0].'-')===0)) return 'https://aussieloo.com/toilets-'.$row[0];
  }
  $lat=(float)$lat; $lng=(float)$lng;
  // Mainland Australia and Tasmania bounding box — used only for nearby results.
  if($lat && $lng && $lat>=-45 && $lat<=-10 && $lng>=110 && $lng<=155){
    return 'https://aussieloo.com/results?lat='.rawurlencode((string)round($lat,4)).'&lng='.rawurlencode((string)round($lng,4));
  }
  if($town!==''){
    return 'https://aussieloo.com/results?q='.rawurlencode($town).'&type=location';
  }
  if(isset($caps[$state])) return 'https://aussieloo.com/toilets-'.$caps[$state][0];
  return 'https://aussieloo.com/';
}

function aw_aloo_a($text,$url){
  return '<a href="'.esc_url($url).'" rel="noopener" target="_blank">'.esc_html($text).'</a>';
}

function aw_aloo_place_text($name){
  $name=trim((string)$name);
  return $name!=='' ? 'Public toilets near '.$name.' — Aussie Loo' : 'Public toilets nearby — Aussie Loo';
}

function aw_aloo_area_text($label){
  $label=trim((string)$label);
  return $label!=='' ? 'Public toilets in '.$label.' — Aussie Loo' : 'Public toilets nearby — Aussie Loo';
}

function aw_aloo_state_name($st){
  $st=strtoupper(trim((string)$st));
  if(defined('AW_ST') && isset(AW_ST[$st])) return AW_ST[$st];
  $f=['NSW'=>'New South Wales','VIC'=>'Victoria','QLD'=>'Queensland','WA'=>'Western Australia','SA'=>'South Australia','TAS'=>'Tasmania','NT'=>'Northern Territory','ACT'=>'Australian Capital Territory'];
  return $f[$st]??$st;
}

/* City and state visitor-guide pages under /locations/{state}/ and /locations/{state}/{city}/ */
add_filter('the_content',function($c){
  if(!is_page()||!in_the_loop()||!is_main_query()) return $c;
  if(stripos($c,'aussieloo.com')!==false) return $c;
  $path=trim((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');
  if(!preg_match('#^locations/(nsw|vic|qld|wa|sa|tas|nt|act)(?:/([a-z0-9-]+))?/?$#i',$path,$m)) return $c;
  $st=strtolower($m[1]); $city=isset($m[2])?strtolower($m[2]):'';
  $url=aw_aloo_url($st,$city);
  $label=$city!==''?ucwords(str_replace('-',' ',$city)):aw_aloo_state_name($st);
  return $c.'<p class="aw-aloo">'.aw_aloo_a(aw_aloo_area_text($label),$url).'</p>';
},24);

/* Event detail pages: one facilities line. State event hubs: one matching line. */
add_filter('the_content',function($c){
  if(!in_the_loop()||!is_main_query()) return $c;
  if(is_singular('aw_event')){
    if(stripos($c,'aussieloo.com')!==false) return $c;
    $id=get_the_ID();
    $st=get_post_meta($id,'aw_ev_state',true);
    $town=get_post_meta($id,'aw_ev_town',true);
    if(!aw_aloo_is_au_state($st) && aw_aloo_slug($town)==='') return $c;
    $url=aw_aloo_url($st,$town);
    $label=$town?$town:aw_aloo_state_name($st);
    return $c.'<p class="aw-aloo aw-ev-facilities"><b>Getting there / facilities:</b> Check the venue listing for parking and access notes. '.aw_aloo_a(aw_aloo_area_text($label),$url).'.</p>';
  }
  if(function_exists('aw_ef_on')&&aw_ef_on()){
    if(stripos($c,'aussieloo.com')!==false) return $c;
    $x=function_exists('aw_ef_ctx')?aw_ef_ctx():[];
    if(empty($x['st'])||!aw_aloo_is_au_state($x['st'])) return $c;
    $st=$x['st'];
    $url=aw_aloo_url($st,'');
    return $c.'<p class="aw-aloo">'.aw_aloo_a(aw_aloo_area_text(aw_aloo_state_name($st)),$url).'</p>';
  }
  return $c;
},26);

/* Trip planner page */
add_filter('the_content',function($c){
  if(!is_page()||!in_the_loop()||!is_main_query()) return $c;
  if(!is_page('my-trip')) return $c;
  if(stripos($c,'aussieloo.com')!==false) return $c;
  return $c.'<p class="aw-aloo">'.aw_aloo_a('Find public toilets along the way — Aussie Loo','https://aussieloo.com/').'</p>';
},24);

