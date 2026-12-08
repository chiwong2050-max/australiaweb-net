<?php
/* Plugin Name: Enrichment display (t943) — shows hours/email/wheelchair/description found on the business's own website, with source credit. Undo: delete this file. */
function cxe_box($id){ $m=fn($k)=>trim((string)get_post_meta($id,'_cxe_'.$k,true)); $rows=[]; $src=[];
  $lab=['desc'=>'About','hours'=>'Opening hours','email'=>'Email','addr'=>'Address','wheel'=>'Accessibility'];
  foreach($lab as $k=>$l){ $v=$m($k); if($v==='') continue;
    $h=$k==='email'?'<a href="mailto:'.esc_attr($v).'">'.esc_html($v).'</a>':esc_html($v);
    $rows[]='<p style="margin:.3em 0"><strong>'.esc_html($l).':</strong> '.$h.'</p>'; $s=$m('src_'.$k); if($s) $src[$s]=1; }
  if(!$rows) return '';
  $cr=''; foreach(array_keys($src) as $s){ $host=preg_replace('/^www\./','',(string)wp_parse_url($s,PHP_URL_HOST)); $cr.=' <a href="'.esc_url($s).'" rel="nofollow noopener" target="_blank">'.esc_html($host).'</a>'; }
  return '<div class="cxe-box" style="border:1px solid #ddd;border-radius:10px;padding:.7em 1em;margin:1em auto;max-width:1100px">'.implode('',$rows).'<p style="font-size:.85em;color:#666;margin:.4em 0 0">Source: the business\'s own website —'.$cr.'. Details may change; please check before visiting.</p></div>'; }
add_filter('the_content',function($c){
  $pts=['aw_place','church','mt_listing','bt_listing','tp_listing','ast_listing'];
  if(!is_singular($pts)||doing_filter('get_the_excerpt')||doing_action('wp_head')) return $c; $id=get_queried_object_id(); if((int)get_the_ID()!==(int)$id) return $c;
  static $done=0; if($done) return $c; $done=1; return $c.cxe_box($id); },15);
/* Directorist (localaus/localusa) doesn't run the_content for the body: print before the footer instead */
add_action('get_footer',function(){ if(is_singular('at_biz_dir')) echo '<div style="padding:0 15px">'.cxe_box(get_queried_object_id()).'</div>'; },5);
