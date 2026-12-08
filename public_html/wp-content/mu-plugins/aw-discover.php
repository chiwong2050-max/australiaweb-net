<?php
/* Plugin Name: AW Discover Australia */
if(!defined('ABSPATH'))exit;
if (is_readable('/usr/share/submit-livewarn/livewarn.php')) require_once '/usr/share/submit-livewarn/livewarn.php';

function aw_disc_listrules_note($kind='biz'){
  if (!function_exists('aw_lw_note')) return '';
  $html = $kind==='gem'
    ? '<strong>Please keep suggestions family-friendly.</strong> No ads, adult content, gambling or lots of links. Respect sacred and private sites.'
    : '<strong>What can\'t be listed.</strong> Tourism listings must be family-friendly. No ads, adult content, gambling or lots of links. See our <a href="/privacy-policy/" target="_blank" rel="noopener">privacy policy</a>.';
  $form = $kind==='gem' ? 'form.aw-form[action*="admin-post.php"]' : 'form.aw-form';
  /* both forms share .aw-form; distinguish by hidden action */
  $form = $kind==='gem' ? 'form.aw-form input[name="action"][value="aw_suggest"]' : 'form.aw-form input[name="action"][value="aw_listbiz"]';
  /* selector must be the form; use :has if supported, else add a class */
  $form = $kind==='gem' ? 'form.aw-gemform' : 'form.aw-bizform';
  return aw_lw_note('aw', $html, $form);
}
function aw_disc_livewarn_script($kind='biz'){
  if (!function_exists('aw_lw_script') || !function_exists('aw_lw_re_js')) return '';
  $re = function_exists('aw_spam_re') ? aw_spam_re() : '/\b(viagra|cialis|casino|betting|pokies|crypto|bitcoin|forex|loan offer|payday|escort|porn|xxx|onlyfans|hookup|brothel|replica|seo services|backlinks?|weed delivery|buy followers)\b/i';
  $msg = 'Please keep this family-friendly. Ads, adult content, gambling and more than three web links are not allowed.';
  $fields = $kind==='gem' ? ['aw_name','aw_town','aw_desc','aw_yt'] : ['b_name','b_town','b_web','b_phone','b_desc','b_img'];
  $form = $kind==='gem' ? 'form.aw-gemform' : 'form.aw-bizform';
  return aw_lw_script(['prefix'=>'aw','form'=>$form,'fields'=>$fields,'rules'=>[
    array_merge(aw_lw_re_js($re), ['kind'=>'bad','msg'=>$msg]),
    array_merge(aw_lw_re_js('/(https?:\/\/.*){4,}/is'), ['kind'=>'extra','msg'=>'Please include at most three web links.']),
  ]]);
}

define('AW_ST',['NSW'=>'New South Wales','VIC'=>'Victoria','QLD'=>'Queensland','WA'=>'Western Australia','SA'=>'South Australia','TAS'=>'Tasmania','NT'=>'Northern Territory','ACT'=>'Australian Capital Territory']);
define('AW_TH',['natural'=>'Natural wonders','wildlife'=>'Wildlife encounters','unusual'=>'Unusual places']);
add_action('init',function(){
 register_post_type('gem',['label'=>'Hidden Gems','public'=>true,'has_archive'=>false,'rewrite'=>['slug'=>'gem'],'show_in_rest'=>true,'menu_icon'=>'dashicons-location-alt','supports'=>['title','editor','thumbnail','excerpt','custom-fields']]);
});
function aw_gems($a=[]){
 $mq=[];foreach(['state','theme'] as $k) if(!empty($a[$k])) $mq[]=['key'=>'aw_'.$k,'value'=>strtoupper($k=='state'?$a[$k]:'')?:$a[$k]];
 return get_posts(['post_type'=>'gem','numberposts'=>-1,'orderby'=>'title','order'=>'ASC','meta_query'=>$mq]);
}
function aw_card($p){$img=get_post_meta($p->ID,'aw_img',true);$st=get_post_meta($p->ID,'aw_state',true);
 return '<a class="aw-card" href="'.get_permalink($p).'"><img loading="lazy" src="'.esc_url($img).'" alt="'.esc_attr($p->post_title).'"><span><b>'.esc_html($p->post_title).'</b><small>'.esc_html(get_post_meta($p->ID,'aw_town',true)).' · '.esc_html(AW_TH[get_post_meta($p->ID,'aw_theme',true)]??'').'</small></span></a>';}
add_shortcode('aw_gems',function($a){$a=shortcode_atts(['state'=>'','theme'=>'','limit'=>0],$a);$g=aw_gems($a);if($a['limit'])$g=array_slice($g,0,(int)$a['limit']);
 return '<div class="aw-grid">'.implode('',array_map('aw_card',$g)).'</div>';});
add_shortcode('aw_regions',function(){$o='<p class="aw-jump">';foreach(AW_ST as $k=>$n)$o.='<a href="#'.strtolower($k).'">'.$k.'</a> ';$o.='</p>';
 foreach(AW_ST as $k=>$n){$g=aw_gems(['state'=>$k]);$o.='<h2 id="'.strtolower($k).'">'.$n.' ('.$k.')</h2><div class="aw-grid">'.implode('',array_map('aw_card',$g)).'</div><p><a href="https://localaus.xyz/things-to-do/'.strtolower($k).'/">More things to do in '.$k.' on Local Aus →</a></p>';}return $o;});
add_shortcode('aw_videos_old',function(){$o='<p class="aw-jump">';foreach(AW_ST as $k=>$n)$o.='<a href="#v-'.strtolower($k).'">'.$k.'</a> ';$o.='</p>';
 foreach(AW_ST as $k=>$n){$o.='<h2 id="v-'.strtolower($k).'">'.$n.'</h2>';foreach(aw_gems(['state'=>$k]) as $p){$v=json_decode(get_post_meta($p->ID,'aw_videos',true),true)?:[];if(!$v)continue;
  $o.='<h3><a href="'.get_permalink($p).'">'.esc_html($p->post_title).'</a></h3><div class="aw-vids">';foreach($v as $x)$o.=aw_vid($x);$o.='</div>';}}return $o;});
function aw_vid($x){return '<figure class="aw-vid"><div class="aw-ratio"><iframe loading="lazy" src="https://www.youtube-nocookie.com/embed/'.esc_attr($x['id']).'" title="'.esc_attr($x['title']).'" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div><figcaption>'.esc_html($x['title']).' — <a href="https://www.youtube.com/watch?v='.esc_attr($x['id']).'" rel="nofollow noopener" target="_blank">'.esc_html($x['author']).' on YouTube</a></figcaption></figure>';}
add_filter('the_content',function($c){if(!is_singular('gem')||!in_the_loop())return $c;$id=get_the_ID();$m=fn($k)=>get_post_meta($id,'aw_'.$k,true);
 $lat=(float)$m('lat');$lng=(float)$m('lng');$st=$m('state');$d=0.04;
 $o='<figure class="aw-hero"><img src="'.esc_url($m('img')).'" alt="'.esc_attr(get_the_title()).'"><figcaption>Photo: '.esc_html($m('artist')?:'Unknown').', <a href="'.esc_url($m('imgpage')).'" rel="nofollow noopener" target="_blank">'.esc_html($m('lic')).' via Wikimedia Commons</a></figcaption></figure>';
 $o.='<p class="aw-meta">📍 '.esc_html($m('town')).' · '.esc_html(AW_TH[$m('theme')]??'').'</p>'.$c;
 $v=json_decode($m('videos'),true)?:[];if($v){$o.='<h2>Videos</h2><div class="aw-vids">';foreach($v as $x)$o.=aw_vid($x);$o.='</div><p class="aw-small">Videos are embedded from their creators\' YouTube channels.</p>';}
 if($lat){$o.='<h2>Map</h2><div class="aw-ratio"><iframe loading="lazy" title="Map" src="https://www.openstreetmap.org/export/embed.html?bbox='.($lng-$d).','.($lat-$d).','.($lng+$d).','.($lat+$d).'&layer=mapnik&marker='.$lat.','.$lng.'"></iframe></div><p class="aw-small"><a href="https://www.openstreetmap.org/?mlat='.$lat.'&mlon='.$lng.'#map=13/'.$lat.'/'.$lng.'" target="_blank" rel="noopener">Open larger map</a> · Map © OpenStreetMap contributors</p>';}
 $o.='<h2>Plan your visit</h2><ul><li><a href="https://localaus.xyz/things-to-do/'.strtolower($st).'/">Things to do, cafés and places nearby in '.esc_html($st).' — Local Aus</a></li><li>'.(function_exists('aw_aloo_a')?aw_aloo_a(aw_aloo_area_text(aw_aloo_state_name($st)),aw_aloo_url($st,'')).'':'<a href="https://aussieloo.com/" rel="noopener" target="_blank">Find public toilets on the way — Aussie Loo</a>').'</li><li><a href="'.home_url('/explore/'.strtolower($st).'/').'">More hidden gems in '.esc_html(AW_ST[$st]??$st).'</a></li></ul>';
 return $o;});
add_action('wp_head',function(){if(!is_singular('gem'))return;$id=get_the_ID();$m=fn($k)=>get_post_meta($id,'aw_'.$k,true);
 $j=['@context'=>'https://schema.org','@type'=>'TouristAttraction','name'=>get_the_title(),'description'=>wp_strip_all_tags(get_post_field('post_content',$id)),'image'=>$m('img'),'url'=>get_permalink(),'address'=>['@type'=>'PostalAddress','addressLocality'=>$m('town'),'addressRegion'=>$m('state'),'addressCountry'=>'AU'],'geo'=>['@type'=>'GeoCoordinates','latitude'=>(float)$m('lat'),'longitude'=>(float)$m('lng')]];
 echo '<script type="application/ld+json">'.wp_json_encode($j).'</script>';});
add_action('wp_head',function(){echo '<style>.aw-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:16px;margin:16px 0}.aw-card{display:block;border-radius:12px;overflow:hidden;background:#fff;box-shadow:0 2px 8px rgba(0,0,0,.12);color:#1b3a2b;text-decoration:none}.aw-card img{width:100%;height:160px;object-fit:cover;display:block}.aw-card span{display:block;padding:10px}.aw-card small{display:block;color:#666}.aw-vids{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px}.aw-ratio{position:relative;padding-top:56.25%}.aw-ratio iframe{position:absolute;inset:0;width:100%;height:100%;border:0;border-radius:8px}.aw-hero img{width:100%;max-height:460px;object-fit:cover;border-radius:12px}.aw-hero figcaption,.aw-small,.aw-vid figcaption{font-size:.8em;color:#666}.aw-jump a{display:inline-block;margin:3px;padding:4px 10px;border-radius:14px;background:#00843D;color:#fff;text-decoration:none}.aw-hp{display:none}.aw-form input,.aw-form textarea,.aw-form select{width:100%;margin-bottom:10px}</style>';});
/* suggest form */
add_shortcode('aw_suggest',function(){$msg='';
 if(!empty($_GET['aw_ok']))$msg='<p class="aw-ok"><b>Thanks!</b> Your suggestion will be reviewed before it appears.</p>';
 $o=$msg.'<form class="aw-form aw-gemform" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="aw_suggest"><input type="hidden" name="aw_t" value="'.time().'">'.aw_disc_listrules_note('gem');
 $o.='<label>Place name*<input name="aw_name" required maxlength="120"></label><label>Nearest town and state*<input name="aw_town" required maxlength="120"></label><label>State*<select name="aw_state">';foreach(AW_ST as $k=>$n)$o.='<option>'.$k.'</option>';$o.='</select></label>';
 $o.='<label>Type<select name="aw_theme">';foreach(AW_TH as $k=>$n)$o.='<option value="'.$k.'">'.$n.'</option>';$o.='</select></label><label>Why is it worth the trip?*<textarea name="aw_desc" required maxlength="1500" rows="5"></textarea></label><label>YouTube link (optional, official or your own video)<input name="aw_yt" type="url" maxlength="200"></label><label>Your email (optional, only so we can ask questions)<input name="aw_email" type="email" maxlength="120"></label>';
 $o.='<label class="aw-hp">Leave blank<input name="aw_web" tabindex="-1" autocomplete="off"></label><button type="submit">Send suggestion</button><p class="aw-small">Suggestions are moderated. Please keep it family-friendly and respect sacred and private sites.</p></form>'.aw_disc_livewarn_script('gem');return $o;});
$aw_h=function(){$back=wp_get_referer()?:home_url('/suggest-a-gem/');
 $t=(int)($_POST['aw_t']??0);$ip=$_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR'];$k='aw_s_'.md5($ip);
 if(!empty($_POST['aw_web'])||time()-$t<4||time()-$t>86400||get_transient($k)>=3||empty($_POST['aw_name'])||empty($_POST['aw_desc'])){wp_safe_redirect(add_query_arg('aw_ok',1,$back));exit;}
 set_transient($k,(int)get_transient($k)+1,HOUR_IN_SECONDS);
 $st=strtoupper(sanitize_text_field($_POST['aw_state']??''));$th=sanitize_key($_POST['aw_theme']??'');
 $id=wp_insert_post(['post_type'=>'gem','post_status'=>'pending','post_title'=>sanitize_text_field($_POST['aw_name']),'post_content'=>sanitize_textarea_field($_POST['aw_desc'])]);
 if($id&&!is_wp_error($id)){update_post_meta($id,'aw_state',isset(AW_ST[$st])?$st:'');update_post_meta($id,'aw_theme',isset(AW_TH[$th])?$th:'');update_post_meta($id,'aw_town',sanitize_text_field($_POST['aw_town']??''));update_post_meta($id,'aw_suggested_yt',esc_url_raw($_POST['aw_yt']??''));update_post_meta($id,'aw_suggester_email',sanitize_email($_POST['aw_email']??''));}
 wp_safe_redirect(add_query_arg('aw_ok',1,$back));exit;};
add_action('admin_post_nopriv_aw_suggest',$aw_h);add_action('admin_post_aw_suggest',$aw_h);
/* 404s: send old dead links somewhere useful */
add_action('template_redirect',function(){if(!is_404())return;$p=trim(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH),'/');
 if(preg_match('#^(toilet-finder|guides/accessibility)#',$p)){wp_redirect('https://aussieloo.com/',301);exit;}
 if(preg_match('#^(locations|toilet-finder/by-state|travel-road-trips)/(nsw|vic|qld|wa|sa|tas|nt|act)\b#',$p,$m)){wp_redirect(home_url('/explore/'.$m[2].'/'),301);exit;}
 if(preg_match('#^(locations|travel|travel-road-trips|guides|contact)/#',$p)){wp_redirect(home_url('/hidden-gems/'),301);exit;}});
add_action('init',function(){if(get_option('aw_flush')!=='3'){flush_rewrite_rules(false);update_option('aw_flush','3');}},999);

define('AW_GEN',[645,235,239,237,233,241,150,160,486,484,45,751]);
function aw_vsrc($st){$o=[];foreach(($st?aw_gems(['state'=>$st]):[]) as $p){$v=json_decode(get_post_meta($p->ID,'aw_videos',true),true);if($v)$o[]=[$p,$v];}
 foreach(get_posts(['post_type'=>'page','numberposts'=>-1,'meta_query'=>[['key'=>'aw_state','value'=>$st,'compare'=>'=']],'orderby'=>'title','order'=>'ASC']) as $p){$v=json_decode(get_post_meta($p->ID,'aw_videos',true),true);if($v)$o[]=[$p,$v];}return $o;}
function aw_vgroup($list,$max=99){$o='';foreach($list as [$p,$v]){$o.='<h3><a href="'.get_permalink($p).'">'.esc_html(get_the_title($p)).'</a> <small class="aw-small">'.($p->post_type=='gem'?'Hidden gem':'Travel guide').'</small></h3><div class="aw-vids">';foreach(array_slice($v,0,$max) as $x)$o.=aw_vid($x);$o.='</div>';}return $o;}
function aw_links($ids){$o='<ul class="aw-list">';foreach($ids as $i){$p=get_post($i);if($p&&$p->post_status=='publish')$o.='<li><a href="'.get_permalink($p).'">'.esc_html(get_the_title($p)).'</a></li>';}return $o.'</ul>';}
add_shortcode('aw_videos',function(){$o='<p class="aw-jump">';foreach(AW_ST as $k=>$n)$o.='<a href="#v-'.strtolower($k).'">'.$k.'</a> ';$o.='<a href="#v-au">Australia-wide</a></p>';
 foreach(AW_ST as $k=>$n){$l=aw_vsrc($k);if(!$l)continue;$o.='<h2 id="v-'.strtolower($k).'">'.$n.' <a class="aw-small" href="'.home_url('/explore/'.strtolower($k).'/').'">State guide →</a></h2>'.aw_vgroup($l,1);}
 $o.='<h2 id="v-au">Australia-wide road trips and tips</h2>'.aw_vgroup(aw_vsrc(''),1);return $o;});
add_shortcode('aw_stategrid',function(){$o='<div class="aw-grid aw-states">';foreach(AW_ST as $k=>$n){$g=aw_gems(['state'=>$k]);$img=$g?get_post_meta($g[0]->ID,'aw_img',true):'';
 $o.='<a class="aw-card" href="'.home_url('/explore/'.strtolower($k).'/').'"><img loading="lazy" src="'.esc_url($img).'" alt="'.esc_attr($n).'"><span><b>'.$n.'</b><small>'.count($g).' hidden gems · guides · videos</small></span></a>';}return $o.'</div>';});
add_shortcode('aw_hub',function($a){$k=strtoupper($a['state']??'');$n=AW_ST[$k]??'';$hub=get_option('aw_hub')[$k]??[];
 $in=AW_INTRO[$k]??['',''];$o='<div class="aw-first"><h2>Visiting '.$n.' for the first time?</h2><p>Whether you\'re flying in from overseas or driving over from another state, here\'s where to start.</p><p><b>Top must-sees:</b> '.esc_html($in[0]).'.</p><p><b>Best time to visit:</b> '.esc_html($in[1]).'</p></div><p class="aw-jump"><a href="#guides">Guides</a> <a href="#gems">Hidden gems</a> <a href="#videos">Videos</a> <a href="#plan">Plan</a></p>';
 $o.='<h2 id="guides">'.$n.' travel guides</h2>'.($hub?aw_links($hub):'<p>State guides are coming soon. Start with the Australia-wide guides below.</p>');
 $o.='<h2 id="gems">Hidden gems and wildlife in '.$k.'</h2>'.do_shortcode('[aw_gems state="'.$k.'"]');
 $l=aw_vsrc($k);if($l)$o.='<h2 id="videos">'.$n.' videos</h2>'.aw_vgroup(array_slice($l,0,6),1);
 $b=aw_bizq($k);$o.='<h2 id="biz">Tours, stays and experiences in '.$k.'</h2>'.($b?'<div class="aw-grid">'.implode('',array_map('aw_bizcard',array_slice($b,0,12))).'</div>':'').'<p><a href="'.home_url('/tourism-businesses/?state='.strtolower($k)).'">All '.$k.' tourism businesses</a> · <a href="'.home_url('/list-your-tourism-business/').'">List your tourism business free</a></p>';
 $o.='<h2 id="plan">Plan your trip</h2><ul class="aw-list"><li><a href="https://localaus.xyz/things-to-do/'.strtolower($k).'/">Things to do, cafés and places in '.$k.' — Local Aus</a></li><li>'.(function_exists('aw_aloo_a')?aw_aloo_a(aw_aloo_area_text(aw_aloo_state_name($k)),aw_aloo_url($k,'')).'':'<a href="https://aussieloo.com/" rel="noopener" target="_blank">Public toilets on the road — Aussie Loo</a>').'</li><li><a href="'.home_url('/suggest-a-gem/').'">Suggest a hidden gem in '.$k.'</a></li></ul><h3>Australia-wide guides</h3>'.aw_links(AW_GEN);return $o;});
add_shortcode('aw_latest',function(){return aw_links([648,725,41,720,235,239,751,45,484,486]);});
add_shortcode('aw_featured',function(){$o='<div class="aw-vids">';foreach([['gem','Phillip Island Penguin Parade'],['gem','Karlu Karlu (Devils Marbles)'],['page',648]] as $f){$p=$f[0]=='gem'?get_page_by_title($f[1],OBJECT,'gem'):get_post($f[1]);if(!$p)continue;$v=json_decode(get_post_meta($p->ID,'aw_videos',true),true);if($v)$o.=str_replace('</figcaption>',' · <a href="'.get_permalink($p).'">'.esc_html(get_the_title($p)).'</a></figcaption>',aw_vid($v[0]));}return $o.'</div><p><a href="'.home_url('/videos/').'">All videos by state →</a></p>';});
add_filter('the_content',function($c){if(!is_page()||!in_the_loop())return $c;$v=json_decode(get_post_meta(get_the_ID(),'aw_videos',true),true);if(!$v)return $c;
 $o='<h2>Watch: '.esc_html(get_the_title()).'</h2><div class="aw-vids">';foreach($v as $x)$o.=aw_vid($x);return $c.$o.'</div><p class="aw-small">Videos play from their creators\' YouTube channels. <a href="'.home_url('/videos/').'">More videos by state</a></p>';},20);
add_action('wp_head',function(){echo '<style>.aw-list{columns:2 260px}.aw-first{background:#f3f8f1;border-left:4px solid #FFCD00;padding:12px 16px;border-radius:8px;margin:12px 0}.aw-biz{position:relative}.aw-feat{outline:2px solid #FFCD00}.aw-badge{position:absolute;top:8px;left:8px;background:#FFCD00;color:#1b3a2b;font-style:normal;font-weight:700;font-size:.75em;padding:2px 8px;border-radius:10px}.aw-biz span{font-size:.95em}.aw-filter select{width:auto;margin:4px}.aw-list li{margin:4px 0}@media(max-width:600px){.aw-vids{grid-template-columns:1fr}.aw-grid{grid-template-columns:1fr 1fr;gap:10px}.aw-card img{height:110px}}</style>';});

define('AW_BC',['tours'=>'Tours','experiences'=>'Experiences & activities','accommodation'=>'Accommodation','attractions'=>'Attractions','transport'=>'Transport & hire']);
define('AW_INTRO',[
'NSW'=>['Sydney Harbour, Bondi to Coogee walk, Blue Mountains, Hunter Valley, Byron Bay, Lord Howe Island','Spring (Sep–Nov) and autumn (Mar–May) are mild; summer is beach season.'],
'VIC'=>['Melbourne laneways, Great Ocean Road and Twelve Apostles, Phillip Island penguins, Grampians, Yarra Valley','Summer and autumn (Dec–May); winters are cool and great for the snowfields.'],
'QLD'=>['Great Barrier Reef, Daintree Rainforest, Whitsundays, K\'gari, Gold Coast, Noosa','Dry season (May–Oct) is best in the tropical north; the south is warm all year.'],
'WA'=>['Perth and Fremantle, Rottnest quokkas, Margaret River, Ningaloo Reef, the Kimberley, Pinnacles','Spring (Sep–Nov) for wildflowers in the south; dry season (May–Sep) up north.'],
'SA'=>['Adelaide, Barossa Valley, Kangaroo Island, Flinders Ranges, Coober Pedy','Spring and autumn are ideal; outback summers are very hot.'],
'TAS'=>['Hobart and MONA, Freycinet and Wineglass Bay, Cradle Mountain, Bay of Fires, Port Arthur','Summer (Dec–Mar) for walking; winter brings snow and the Dark Mofo season.'],
'NT'=>['Uluru-Kata Tjuta, Kakadu, Litchfield, Kings Canyon, Darwin markets','Dry season (May–Sep). The wet season (Nov–Apr) is hot with storms and road closures.'],
'ACT'=>['Parliament House, Australian War Memorial, National Gallery, Tidbinbilla, Floriade','Autumn colours (Mar–May) and spring Floriade (Sep–Oct).'],
]);
add_action('init',function(){register_post_type('tbiz',['label'=>'Tourism Businesses','public'=>true,'has_archive'=>false,'rewrite'=>['slug'=>'tourism-business'],'show_in_rest'=>false,'menu_icon'=>'dashicons-store','supports'=>['title','editor','custom-fields']]);});
function aw_bizcard($p){$m=fn($k)=>get_post_meta($p->ID,'aw_'.$k,true);$img=$m('img');
 $o='<div class="aw-card aw-biz'.(aw_isfeat($p)?' aw-feat':'').'">'.(aw_isfeat($p)?'<em class="aw-badge">Featured</em>':'').($img?'<img loading="lazy" src="'.esc_url($img).'" alt="">':'').'<span><b>'.esc_html($p->post_title).'</b><small>'.esc_html((AW_BC[$m('cat')]??'').' · '.$m('town').', '.$m('state')).'</small><br>'.esc_html(wp_trim_words($p->post_content,30));
 if($m('web'))$o.='<br><a href="'.esc_url($m('web')).'" rel="nofollow ugc noopener" target="_blank">Website</a>';
 if($m('public')){if($m('phone'))$o.=' · '.esc_html($m('phone'));if($m('email'))$o.=' · <a href="mailto:'.esc_attr($m('email')).'">Email</a>';}
 return $o.'</span></div>';}
function aw_bizq($st='',$cat=''){$mq=[];if($st)$mq[]=['key'=>'aw_state','value'=>$st];if($cat)$mq[]=['key'=>'aw_cat','value'=>$cat];$b=get_posts(['post_type'=>'tbiz','numberposts'=>200,'orderby'=>'title','order'=>'ASC','meta_query'=>$mq]);usort($b,fn($x,$y)=>aw_isfeat($y)<=>aw_isfeat($x));return array_slice($b,0,60);}
function aw_isfeat($p){if(!get_post_meta($p->ID,'aw_featured',true))return 0;$u=get_post_meta($p->ID,'aw_featured_until',true);return (!$u||strtotime($u.' 23:59:59')>=current_time('timestamp'))?1:0;}
add_shortcode('aw_biz',function(){$st=strtoupper(sanitize_key($_GET['state']??''));$cat=sanitize_key($_GET['cat']??'');if(!isset(AW_ST[$st]))$st='';if(!isset(AW_BC[$cat]))$cat='';
 $o='<form method="get" class="aw-filter"><select name="state"><option value="">All states</option>';foreach(AW_ST as $k=>$n)$o.='<option value="'.strtolower($k).'"'.selected($st,$k,false).'>'.$n.'</option>';
 $o.='</select> <select name="cat"><option value="">All categories</option>';foreach(AW_BC as $k=>$n)$o.='<option value="'.$k.'"'.selected($cat,$k,false).'>'.$n.'</option>';$o.='</select> <button>Filter</button></form>';
 $b=aw_bizq($st,$cat);$o.=$b?'<div class="aw-grid">'.implode('',array_map('aw_bizcard',$b)).'</div>':'<p>No listings here yet. <a href="'.home_url('/list-your-tourism-business/').'">Be the first to list your business free</a>.</p>';return $o;});
add_shortcode('aw_listbiz',function(){$o=!empty($_GET['aw_ok'])?'<p><b>Thanks!</b> Your listing will be reviewed before it appears.</p>':'';
 $o.='<form class="aw-form aw-bizform" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="aw_listbiz"><input type="hidden" name="aw_t" value="'.time().'">'.aw_disc_listrules_note('biz');
 $o.='<label>Business name*<input name="b_name" required maxlength="120"></label><label>Category*<select name="b_cat">';foreach(AW_BC as $k=>$n)$o.='<option value="'.$k.'">'.$n.'</option>';$o.='</select></label><label>State*<select name="b_state">';foreach(AW_ST as $k=>$n)$o.='<option>'.$k.'</option>';$o.='</select></label>';
 $o.='<label>Town or suburb*<input name="b_town" required maxlength="100"></label><label>Website<input name="b_web" type="url" maxlength="200"></label><label>Phone<input name="b_phone" maxlength="40"></label><label>Email*<input name="b_email" type="email" required maxlength="120"></label><label><input type="checkbox" name="b_public" value="1" style="width:auto"> Show phone and email publicly</label>';
 $o.='<label>Short description for visitors* (max 600 characters)<textarea name="b_desc" required maxlength="600" rows="4"></textarea></label><label>Image URL (optional, a photo you own)<input name="b_img" type="url" maxlength="300"></label>';
 $o.='<label class="aw-hp">Leave blank<input name="aw_web" tabindex="-1" autocomplete="off"></label><button type="submit">Submit free listing</button><p class="aw-small">Free. Listings are reviewed before publishing and must be family-friendly. Your email is private unless you tick the box. See our <a href="/privacy-policy/">privacy policy</a>.</p></form>'.aw_disc_livewarn_script('biz');return $o;});
$aw_b=function(){$back=wp_get_referer()?:home_url('/list-your-tourism-business/');$ok=add_query_arg('aw_ok',1,$back);
 $t=(int)($_POST['aw_t']??0);$ip=$_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR'];$k='aw_b_'.md5($ip);
 if(!empty($_POST['aw_web'])||time()-$t<5||time()-$t>86400||get_transient($k)>=3||empty($_POST['b_name'])||empty($_POST['b_desc'])||!is_email($_POST['b_email']??'')){wp_safe_redirect($ok);exit;}
 set_transient($k,(int)get_transient($k)+1,HOUR_IN_SECONDS);$st=strtoupper(sanitize_text_field($_POST['b_state']??''));$c=sanitize_key($_POST['b_cat']??'');
 $id=wp_insert_post(['post_type'=>'tbiz','post_status'=>'pending','post_title'=>sanitize_text_field($_POST['b_name']),'post_content'=>mb_substr(sanitize_textarea_field($_POST['b_desc']),0,600)]);
 if($id&&!is_wp_error($id)){foreach(['state'=>isset(AW_ST[$st])?$st:'','cat'=>isset(AW_BC[$c])?$c:'','town'=>sanitize_text_field($_POST['b_town']??''),'web'=>esc_url_raw($_POST['b_web']??''),'phone'=>sanitize_text_field($_POST['b_phone']??''),'email'=>sanitize_email($_POST['b_email']),'public'=>empty($_POST['b_public'])?'':'1','img'=>esc_url_raw($_POST['b_img']??'')] as $mk=>$mv)update_post_meta($id,'aw_'.$mk,$mv);}
 wp_safe_redirect($ok);exit;};
add_action('admin_post_nopriv_aw_listbiz',$aw_b);add_action('admin_post_aw_listbiz',$aw_b);
add_shortcode('aw_firsttrip',function(){return '<div class="aw-first"><h2>Plan your trip around Australia</h2><p>Whether it\'s your first trip to Australia or you\'re a local exploring a new state, start here.</p><ul class="aw-list"><li><b>Size:</b> Australia is almost as big as the USA. Pick 2–3 regions and fly between them.</li><li><b>Seasons are reversed:</b> summer is Dec–Feb, winter Jun–Aug. The tropical north is best May–Oct.</li><li><b>Visas:</b> most visitors need an ETA or eVisitor before flying. Check the official Department of Home Affairs website.</li><li><b>Sun and safety:</b> the UV is strong, so wear sunscreen and a hat, and swim between the red and yellow flags. Emergency number: 000.</li><li><b>Driving:</b> drive on the left. Outback distances are huge, so plan fuel and rest stops (toilets on <a href="https://aussieloo.com/">AussieLoo</a>).</li><li><b>Respect Country:</b> many sites are sacred to Aboriginal and Torres Strait Islander people. Follow the signs.</li></ul></div>';});

add_action('add_meta_boxes_tbiz',function(){add_meta_box('aw_feat','Featured listing',function($p){wp_nonce_field('aw_feat','aw_feat_n');echo '<p><label><input type="checkbox" name="aw_featured" value="1" '.checked(get_post_meta($p->ID,'aw_featured',true),'1',false).'> Featured</label></p><p><label>Featured until (optional)<br><input type="date" name="aw_featured_until" value="'.esc_attr(get_post_meta($p->ID,'aw_featured_until',true)).'"></label></p>';},'tbiz','side');});
add_action('save_post_tbiz',function($id){if(!isset($_POST['aw_feat_n'])||!wp_verify_nonce($_POST['aw_feat_n'],'aw_feat')||!current_user_can('manage_options')||wp_is_post_revision($id))return;
 update_post_meta($id,'aw_featured',empty($_POST['aw_featured'])?'':'1');$u=sanitize_text_field($_POST['aw_featured_until']??'');update_post_meta($id,'aw_featured_until',preg_match('/^\d{4}-\d{2}-\d{2}$/',$u)?$u:'');});
add_filter('is_protected_meta',fn($p,$k)=>in_array($k,['aw_featured','aw_featured_until'])?true:$p,10,2);
