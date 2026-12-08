<?php
/* Plugin Name: AW speed + photos (Phase 6). Rollback: delete this file (photos meta _aw_photo + uploads/aw-photos stay harmless). */
if (!defined('ABSPATH')) exit;

/* ---------- speed ---------- */
remove_action('wp_head','print_emoji_detection_script',7); remove_action('wp_print_styles','print_emoji_styles');
add_filter('emoji_svg_url','__return_false');
add_action('wp_enqueue_scripts',function(){
  global $post;
  $cf7 = is_singular() && $post && has_shortcode($post->post_content,'contact-form-7');
  if(!$cf7){ foreach(['contact-form-7','swv','wpcf7-recaptcha','google-recaptcha'] as $h){ wp_dequeue_script($h); wp_dequeue_style($h);} }
  if(!is_admin()){ wp_dequeue_style('wp-block-library-theme'); }
},100);
add_filter('script_loader_tag',function($tag,$h,$src){
  if(is_admin()||strpos($tag,' defer')!==false||strpos($tag,' async')!==false) return $tag;
  if(preg_match('#generatepress/assets/js/menu\.min\.js|gtranslate/js/|super-progressive-web-apps|lazysizes#',$src)) $tag=str_replace(' src=',' defer src=',$tag);
  return $tag;
},20,3);

/* ---------- photos ---------- */
function aw_photo($id){ $p=get_post_meta($id,'_aw_photo',true); if(!$p) return null; $p=is_array($p)?$p:json_decode($p,true); return $p&&!empty($p['w'])?$p:null; }
function aw_photo_url($id,$small=false){ return content_url('uploads/aw-photos/'.$id.($small?'-480':'').'.webp'); }
function aw_photo_credit($p){
  $a=$p['artist']?:($p['credit']?:'Unknown author');
  $lic=$p['licurl']?'<a href="'.esc_url($p['licurl']).'" rel="license noopener" target="_blank">'.esc_html($p['lic']).'</a>':esc_html($p['lic']);
  return 'Photo: <a href="'.esc_url($p['page']).'" rel="noopener" target="_blank">'.esc_html($a).'</a>, '.$lic.', via Wikimedia Commons';
}
function aw_photo_img($id,$p,$lazy=true,$sizes='(max-width:768px) 100vw, 800px',$alt=''){
  $sw=min(480,$p['w']); $sh=(int)round($p['h']*$sw/$p['w']);
  return '<img src="'.esc_url(aw_photo_url($id)).'" srcset="'.esc_url(aw_photo_url($id,true)).' '.$sw.'w, '.esc_url(aw_photo_url($id)).' '.$p['w'].'w" sizes="'.$sizes.'" width="'.$p['w'].'" height="'.$p['h'].'" alt="'.esc_attr($alt?:get_the_title($id)).'" decoding="async"'.($lazy?' loading="lazy"':' fetchpriority="high" class="skip-lazy" data-skip-lazy="1"').'>';
}
add_filter('the_content',function($html){
  if(!is_singular('aw_place')||!in_the_loop()) return $html; $id=get_the_ID(); $p=aw_photo($id); if(!$p) return $html;
  return '<figure class="awp-photo">'.aw_photo_img($id,$p,false).'<figcaption class="awp-credit">'.aw_photo_credit($p).'</figcaption></figure>'.$html;
},5);
add_action('generate_before_entry_title',function(){
  if(is_singular()||get_post_type()!=='aw_place') return; $id=get_the_ID(); $p=aw_photo($id); if(!$p) return;
  echo '<figure class="awp-thumb"><a href="'.esc_url(get_permalink($id)).'" tabindex="-1" aria-hidden="true">'.aw_photo_img($id,$p,true,'(max-width:768px) 100vw, 480px').'</a><figcaption class="awp-credit">'.aw_photo_credit($p).'</figcaption></figure>';
});
add_filter('rank_math/opengraph/facebook/image',function($img){ if(is_singular('aw_place')&&($p=aw_photo(get_the_ID()))) return aw_photo_url(get_the_ID()); return $img; });
/* homepage state cards: photo of an indexable place in that state (cached 1 day) */
function aw_state_photo($slug){
  $k='aw_stph_'.$slug; $v=get_transient($k); if($v!==false) return $v?:null;
  $q=get_posts(['post_type'=>'aw_place','numberposts'=>1,'orderby'=>'ID','order'=>'ASC','fields'=>'ids','tax_query'=>[['taxonomy'=>'aw_state','field'=>'slug','terms'=>$slug]],
   'meta_query'=>[['key'=>'_aw_photo','compare'=>'EXISTS'],['relation'=>'OR',['key'=>'rank_math_robots','compare'=>'NOT EXISTS'],['key'=>'rank_math_robots','value'=>'noindex','compare'=>'NOT LIKE']]]]);
  $v=$q?['id'=>$q[0]]+aw_photo($q[0]):0; set_transient($k,$v,DAY_IN_SECONDS); return $v?:null;
}
add_action('wp_head',function(){ ?>
<style>.awp-photo{margin:0 0 16px}.awp-photo img{width:100%;height:auto;max-height:520px;object-fit:cover;border-radius:10px;display:block;background:#e8eee9}
.awp-credit{font-size:12px;line-height:1.4;color:#5a5f5c;margin-top:4px}.awp-credit a{color:inherit;text-decoration:underline}
.awp-thumb{margin:0 0 8px}.awp-thumb img{width:100%;aspect-ratio:16/9;height:auto;object-fit:cover;border-radius:8px;display:block;background:#e8eee9}
.awh-card.awh-ph-card{position:relative;overflow:hidden;color:#fff!important;min-height:110px;display:flex;flex-direction:column;justify-content:flex-end}
.awh-card.awh-ph-card img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;z-index:0}
.awh-card.awh-ph-card:after{content:"";position:absolute;inset:0;background:linear-gradient(transparent 30%,rgba(0,0,0,.65));z-index:1}
.awh-card.awh-ph-card b,.awh-card.awh-ph-card small{position:relative;z-index:2;color:#fff}
.awh-credits{font-size:11px;color:#5a5f5c;margin-top:8px}.awh-credits a{color:inherit}</style>
<?php },20);
