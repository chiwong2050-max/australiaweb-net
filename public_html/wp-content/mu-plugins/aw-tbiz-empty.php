<?php
/* AW: friendly empty state for /tourism-businesses/ + auto noindex while < 3 listings. Remove this file to roll back. */
if(!defined('ABSPATH'))exit;
function aw_tbiz_count(){static $n=null;if($n===null)$n=(int)wp_count_posts('tbiz')->publish;return $n;}
add_action('init',function(){global $shortcode_tags;$orig=$shortcode_tags['aw_biz']??null;
 add_shortcode('aw_biz',function($a=[],$c='',$t='')use($orig){if(aw_tbiz_count()>0&&$orig)return call_user_func($orig,$a,$c,$t);
 $b=['Free to list, no fees or lock-in','Your own pin on our Australia-wide map','Monthly visitor stats for your listing (once enabled)','Promote your events on our Events pages'];
 $h='<section class="aw-tbiz-empty" style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 20px;margin:20px 0;text-align:center">';
 $h.='<h2 style="margin:0 0 8px">Be the first to list your tourism business free</h2><p style="color:#475569;margin:0 0 18px">Tours, stays, attractions and transport: reach families and accessible-travel visitors exploring Australia.</p>';
 $h.='<ul style="list-style:none;padding:0;margin:0 auto 22px;max-width:460px;text-align:left">';foreach($b as $x)$h.='<li style="padding:6px 0 6px 28px;position:relative"><span aria-hidden="true" style="position:absolute;left:0;color:#00843D;font-weight:700">✓</span>'.esc_html($x).'</li>';
 $h.='</ul><a href="/list-your-tourism-business/" style="display:inline-block;background:#F2B705;color:#1C1C1A;font-weight:700;font-size:1.15em;padding:16px 30px;border-radius:10px;text-decoration:none;min-width:240px">List your business free</a>';
 $h.='<p style="margin:16px 0 0">Running an event? <a href="/events/submit-an-event/">Post your event</a></p></section>';return $h;});},99);
add_filter('rank_math/frontend/robots',function($r){if(is_page('tourism-businesses')){if(aw_tbiz_count()<3){$r['index']='noindex';$r['follow']='follow';}else{$r['index']='index';}}return $r;});
add_action('wp_head',function(){if(is_page('tourism-businesses')&&aw_tbiz_count()<3)echo '<link rel="canonical" href="'.esc_url(home_url('/tourism-businesses/')).'" />'."\n";},1);
