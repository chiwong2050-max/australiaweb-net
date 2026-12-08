<?php
/* Plugin Name: AW QA fixes 2026-10-28 (mobile layout, share buttons, H1 de-dupe, sitemap). Rollback: delete this file. */
if (!defined('ABSPATH')) exit;

/* 1. Duplicate H1: hide the theme title when the content already has its own H1 */
add_filter('generate_show_title', function($show){
  if (is_singular()) { $p = get_post(); if ($p && preg_match('/<h1[\s>]/i', $p->post_content)) return false; }
  return $show;
}, 99);

/* 2. Keep noindexed /tourism-businesses/ out of the Rank Math sitemap */
function awqf_noindex_ids(){ $p = get_page_by_path('tourism-businesses'); return $p ? [(int)$p->ID] : []; }
add_filter('rank_math/sitemap/entry', function($url, $type, $obj){
  if ($type === 'post' && is_object($obj) && in_array((int)($obj->ID ?? 0), awqf_noindex_ids(), true)) return false;
  return $url;
}, 10, 3);
add_filter('rank_math/sitemap/posts_to_exclude', function($ids){ $ids = is_array($ids) ? $ids : array_filter(array_map('intval', explode(',', (string)$ids))); return array_merge($ids, awqf_noindex_ids()); });

/* 3. Simple share buttons (plain links, no third-party scripts) on listings, gems and events */
function awqf_share_html(){
  $u = get_permalink(); $t = wp_strip_all_tags(get_the_title());
  $eu = rawurlencode($u); $et = rawurlencode($t);
  $h  = '<div class="awqf-share" aria-label="Share this page"><span class="awqf-l">Share:</span>';
  $h .= '<button type="button" class="awqf-b awqf-native" hidden data-u="'.esc_attr($u).'" data-t="'.esc_attr($t).'">Share…</button>';
  $h .= '<a class="awqf-b" href="https://wa.me/?text='.$et.'%20'.$eu.'" target="_blank" rel="noopener nofollow">WhatsApp</a>';
  $h .= '<a class="awqf-b" href="https://www.facebook.com/sharer/sharer.php?u='.$eu.'" target="_blank" rel="noopener nofollow">Facebook</a>';
  $h .= '<a class="awqf-b" href="https://x.com/intent/post?url='.$eu.'&amp;text='.$et.'" target="_blank" rel="noopener nofollow">X</a>';
  $h .= '<a class="awqf-b" href="mailto:?subject='.$et.'&amp;body='.$eu.'">Email</a>';
  $h .= '<button type="button" class="awqf-b awqf-copy" data-u="'.esc_attr($u).'">Copy link</button></div>';
  return $h;
}
function awqf_share_types(){ return ['aw_place','gem','aw_event','at_biz_dir','tbiz']; }
add_filter('the_content', function($c){
  if (is_admin() || !is_singular(awqf_share_types()) || !in_the_loop() || !is_main_query()) return $c;
  $GLOBALS['awqf_shared'] = true; return $c . awqf_share_html();
}, 30);
add_action('wp_footer', function(){
  if (!is_singular(awqf_share_types())) return;
  if (empty($GLOBALS['awqf_shared'])) { echo '<div class="awqf-fallback grid-container">'.awqf_share_html().'</div>'; }
}, 5);

/* 4. CSS: feedback button above the bottom tab bar, language selector inside the menu, desktop install banner */
add_action('wp_head', function(){ ?>
<style id="awqf-css">
.awqf-share{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin:24px 0 8px;padding-top:14px;border-top:1px solid #e3e8e3}
.awqf-l{font-weight:600;color:#1f3a2a;margin-right:4px}
.awqf-b{display:inline-flex;align-items:center;min-height:40px;padding:0 14px;border:1px solid #cfe3d6;border-radius:20px;background:#fff;color:#00602c;font-size:14px;text-decoration:none;cursor:pointer;line-height:1}
.awqf-b:hover{background:#eef7f1}
.awqf-b[hidden]{display:none}
.awqf-fallback{padding:0 20px 20px}
.main-navigation .menu-item-gtranslate>div[id^="gtranslate_menu_wrapper"]{position:relative!important;top:auto!important;left:auto!important}
.main-navigation .menu-item-gtranslate{display:flex;align-items:center}
@media (min-width:769px){
 .main-navigation .menu-item-gtranslate{padding:0 10px}
 .main-navigation .menu-item-gtranslate .gt_switcher{width:130px!important;font-size:12px!important;line-height:1.2!important}
 .main-navigation .menu-item-gtranslate .gt_switcher .gt_selected a{width:auto!important;padding:6px 22px 6px 8px!important;font-size:12px!important;border:0!important}
 .main-navigation .menu-item-gtranslate{display:flex;align-items:center;padding:0 10px}
 .main-navigation .menu-item-gtranslate .gt_switcher,.main-navigation .menu-item-gtranslate .gt_switcher *{line-height:1.2!important}
 .main-navigation .menu-item-gtranslate .gt_switcher{height:auto!important}
 .main-navigation .menu-item-gtranslate .gt_switcher .gt_option{width:130px!important;font-size:12px!important}
 .awin{position:fixed;right:16px;bottom:16px;z-index:9991;display:flex;align-items:center;gap:10px;max-width:420px;background:#fff;border:1px solid #cfe3d6;border-radius:12px;padding:8px 8px 8px 14px;box-shadow:0 4px 14px rgba(0,0,0,.15);font:14px/1.3 system-ui,sans-serif;color:#1f3a2a}
 .awin[hidden]{display:none}
 .awin span{flex:1}
 .awin-go{min-height:40px;padding:0 14px;background:#00843D;color:#fff;border:0;border-radius:8px;font-weight:600;cursor:pointer}
 .awin-x{min-width:40px;min-height:40px;background:none;border:0;font-size:22px;color:#555;cursor:pointer}
}
@media (max-width:768px){
 #fb-btn{bottom:calc(70px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;left:10px;padding:6px 12px;font-size:12px}
 body:has(.awbn.awbn-h) #fb-btn{bottom:12px!important}
 body:has(.awin:not([hidden])) #fb-btn{display:none}
 .main-navigation .menu-item-gtranslate{padding:10px 20px;min-height:56px}
 .main-navigation:not(.toggled) .menu-item-gtranslate{display:none}
}
</style>
<?php }, 99);

add_action('wp_footer', function(){ if (!is_singular(awqf_share_types())) return; ?>
<script>
(function(){document.querySelectorAll('.awqf-native').forEach(function(b){if(navigator.share){b.hidden=false;b.onclick=function(){navigator.share({title:b.dataset.t,url:b.dataset.u}).catch(function(){});};}});
document.querySelectorAll('.awqf-copy').forEach(function(b){b.onclick=function(){var u=b.dataset.u;(navigator.clipboard?navigator.clipboard.writeText(u):Promise.reject()).then(function(){b.textContent='Link copied';},function(){prompt('Copy this link:',u);});};});})();
</script>
<?php }, 60);
