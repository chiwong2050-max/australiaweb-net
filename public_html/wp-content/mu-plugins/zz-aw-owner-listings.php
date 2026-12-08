<?php
/* Plugin Name: AW Owner Listings – optional Google sign-in for the free tourism listing form, My listings page, claim-by-email link, hidden Featured stub (OFF). Added 2026-10-31. Undo: /root/bk/aw-owner-listings-20261031/UNDO.sh */
if(!defined('ABSPATH'))exit;
if (is_readable('/usr/share/submit-livewarn/livewarn.php')) require_once '/usr/share/submit-livewarn/livewarn.php';

function aw_own_listrules_note(){
  if (!function_exists('aw_lw_note')) return '';
  return aw_lw_note('awown', '<strong>What cannot be listed.</strong> Tourism listings must be family-friendly. No ads, adult content, gambling or more than three web links.', 'form.aw-ownform');
}
function aw_own_livewarn_script(){
  if (!function_exists('aw_lw_script') || !function_exists('aw_lw_re_js')) return '';
  $re = function_exists('aw_spam_re') ? aw_spam_re() : '/\b(viagra|cialis|casino|betting|pokies|crypto|bitcoin|forex|loan offer|payday|escort|porn|xxx|onlyfans|hookup|brothel|replica|seo services|backlinks?|weed delivery|buy followers)\b/i';
  return aw_lw_script(['prefix'=>'awown','form'=>'form.aw-ownform','fields'=>['b_name','b_desc','b_web','b_phone','b_town'],'rules'=>[
    array_merge(aw_lw_re_js($re), ['kind'=>'bad','msg'=>'Please keep your listing family-friendly. Ads, adult content, gambling and more than three web links are not allowed.']),
    array_merge(aw_lw_re_js('/(https?:\/\/.*){4,}/is'), ['kind'=>'extra','msg'=>'Please include at most three web links.']),
  ]]);
}

define('AW_OWN_FEATURE_ON',false); // Featured upgrade stub: OFF. No price, no payment. When false nothing is shown to anyone.
function aw_own_url($q=[]){return add_query_arg($q,home_url('/my-listings/'));}
function aw_own_can($id,$u=null){$u=$u?:get_current_user_id();$p=get_post($id);return $u&&$p&&$p->post_type==='tbiz'&&(int)$p->post_author===(int)$u&&in_array($p->post_status,['publish','pending','draft'],true);}
function aw_own_gbtn($to){return function_exists('catx_g_start_url')?'<a class="aw-own-g" href="'.esc_url(catx_g_start_url($to)).'">Sign in with Google</a>':'<a class="aw-own-g" href="'.esc_url(wp_login_url($to)).'">Sign in</a>';}

/* 1. Optional line above the form + prefill email for signed-in users */
add_filter('do_shortcode_tag',function($out,$tag){if($tag!=='aw_listbiz')return $out;
 if(is_user_logged_in()){$u=wp_get_current_user();
  $top='<p class="aw-own-line">Signed in as <b>'.esc_html($u->display_name?:$u->user_login).'</b>. This listing will be saved to <a href="'.esc_url(aw_own_url()).'">My listings</a> so you can edit it later.</p>';
  if($u->user_email)$out=str_replace('name="b_email" type="email"','name="b_email" type="email" value="'.esc_attr($u->user_email).'"',$out);
 } else $top='<p class="aw-own-line">'.aw_own_gbtn(home_url('/list-your-tourism-business/')).' <span>(optional) to edit your listing later</span></p>';
 return $top.$out;},10,2);

/* 2. Link new submissions to the owner, or email a claim link to the submitter */
add_action('admin_post_aw_listbiz',function(){$GLOBALS['aw_own_sub']=1;},1);
add_action('admin_post_nopriv_aw_listbiz',function(){$GLOBALS['aw_own_sub']=1;},1);
add_action('wp_insert_post',function($id,$p,$upd){if($upd||empty($GLOBALS['aw_own_sub'])||$p->post_type!=='tbiz')return;$GLOBALS['aw_own_new']=$id;
 $u=get_current_user_id();if($u){update_post_meta($id,'aw_owner',$u);if((int)$p->post_author!==$u){global $wpdb;$wpdb->update($wpdb->posts,['post_author'=>$u],['ID'=>$id]);clean_post_cache($id);}}},10,3);
add_action('added_post_meta',function($mid,$id,$key,$val){if($key!=='aw_email'||empty($GLOBALS['aw_own_new'])||(int)$GLOBALS['aw_own_new']!==(int)$id||get_current_user_id()||!is_email($val))return;
 $tok=wp_generate_password(40,false,false);update_post_meta($id,'aw_claim_hash',wp_hash_password($tok));update_post_meta($id,'aw_claim_exp',time()+7*DAY_IN_SECONDS);
 $link=aw_own_url(['claim'=>$id.'.'.$tok]);$t=get_the_title($id);
 wp_mail($val,'Manage your Australia Web listing: '.$t,"Thanks for listing \"$t\" on Australia Web. It will be reviewed before it goes live.\n\nWant to edit it later or add more listings? Open this private link and sign in with Google (free, optional):\n$link\n\nThe link works once and expires in 7 days. If you didn't submit this listing, you can ignore this email.\n\nAustralia Web");},10,4);
add_filter('is_protected_meta',fn($p,$k)=>in_array($k,['aw_owner','aw_claim_hash','aw_claim_exp','aw_own_feat_req'],true)?true:$p,10,2);

/* 3. Owner edit: saved back to pending so it is reviewed again */
$aw_own_save=function(){$id=(int)($_POST['aw_id']??0);
 if(!is_user_logged_in()||!wp_verify_nonce($_POST['_awn']??'','aw_own_edit_'.$id)||!aw_own_can($id)){wp_safe_redirect(aw_own_url(['aw_msg'=>'err']));exit;}
 $name=sanitize_text_field(wp_unslash($_POST['b_name']??''));$desc=mb_substr(sanitize_textarea_field(wp_unslash($_POST['b_desc']??'')),0,600);$email=sanitize_email(wp_unslash($_POST['b_email']??''));
 if(!$name||!$desc||!is_email($email)){wp_safe_redirect(aw_own_url(['edit'=>$id,'aw_msg'=>'fields']));exit;}
 if(function_exists('aw_spam')&&aw_spam($name.' '.$desc)){wp_safe_redirect(aw_own_url(['edit'=>$id,'aw_msg'=>'words']));exit;}
 $st=strtoupper(sanitize_text_field($_POST['b_state']??''));$c=sanitize_key($_POST['b_cat']??'');
 wp_update_post(['ID'=>$id,'post_title'=>$name,'post_content'=>$desc,'post_status'=>'pending']);
 foreach(['state'=>isset(AW_ST[$st])?$st:'','cat'=>isset(AW_BC[$c])?$c:'','town'=>sanitize_text_field(wp_unslash($_POST['b_town']??'')),'web'=>esc_url_raw(wp_unslash($_POST['b_web']??''),['http','https']),'phone'=>sanitize_text_field(wp_unslash($_POST['b_phone']??'')),'email'=>$email,'public'=>empty($_POST['b_public'])?'':'1','img'=>esc_url_raw(wp_unslash($_POST['b_img']??''),['http','https'])] as $k=>$v)update_post_meta($id,'aw_'.$k,$v);
 update_post_meta($id,'rank_math_robots',['noindex']);
 wp_safe_redirect(aw_own_url(['aw_msg'=>'saved']));exit;};
add_action('admin_post_aw_own_edit',$aw_own_save);

/* 4. Claim: ?claim=ID.TOKEN (one-time, 7 days) */
function aw_own_claim($raw){if(!preg_match('/^(\d+)\.([A-Za-z0-9]{40})$/',$raw,$m))return 'bad';$id=(int)$m[1];$p=get_post($id);
 $h=get_post_meta($id,'aw_claim_hash',true);$e=(int)get_post_meta($id,'aw_claim_exp',true);
 if(!$p||$p->post_type!=='tbiz'||!$h||!wp_check_password($m[2],$h))return 'bad';if($e<time())return 'expired';
 if((int)$p->post_author&&(int)$p->post_author!==get_current_user_id()&&get_user_by('id',$p->post_author)&&!user_can($p->post_author,'edit_others_posts'))return 'taken';
 global $wpdb;$wpdb->update($wpdb->posts,['post_author'=>get_current_user_id()],['ID'=>$id]);clean_post_cache($id);update_post_meta($id,'aw_owner',get_current_user_id());
 delete_post_meta($id,'aw_claim_hash');delete_post_meta($id,'aw_claim_exp');return 'ok';}

/* 5. My listings page [aw_my_listings] */
add_shortcode('aw_my_listings',function(){
 if(!is_user_logged_in()){$to=home_url(add_query_arg([]));$cl=!empty($_GET['claim']);
  return '<div class="aw-own"><p>'.($cl?'Sign in to attach your listing to your account.':'Sign in to see and edit your free tourism listings.').'</p><p class="aw-own-main">'.aw_own_gbtn($to).'</p><p class="aw-small">Sign-in is optional and free. Staff accounts use the normal login.</p></div>';}
 $msgs=['saved'=>'Saved. Your changes will be checked before they go live.','ok'=>'Done! The listing is now in your account.','expired'=>'That link has expired. Please contact us and we will help.','bad'=>'That link is not valid or was already used.','taken'=>'That listing already belongs to another account.','err'=>'Sorry, that did not work.','fields'=>'Please fill in all the required fields.','words'=>'Please keep your listing family-friendly. Ads, adult content, gambling and more than three web links are not allowed.'];
 $o='<div class="aw-own">';
 if(!empty($_GET['claim'])){$r=aw_own_claim(sanitize_text_field(wp_unslash($_GET['claim'])));$o.='<p class="aw-note'.($r==='ok'?'':' aw-err').'">'.esc_html($msgs[$r]).'</p>';}
 elseif(!empty($_GET['aw_msg'])&&isset($msgs[$_GET['aw_msg']]))$o.='<p class="aw-note'.(in_array($_GET['aw_msg'],['saved','ok'])?'':' aw-err').'">'.esc_html($msgs[$_GET['aw_msg']]).'</p>';
 $eid=(int)($_GET['edit']??0);
 if($eid&&aw_own_can($eid)){$p=get_post($eid);$m=fn($k)=>get_post_meta($eid,'aw_'.$k,true);
  $o.='<p><a href="'.esc_url(aw_own_url()).'">← My listings</a></p>'.($p->post_status==='publish'?'<p class="aw-small">This listing is live. After you save, it will be hidden until we review the changes (usually a few days).</p>':'');
  $o.='<form class="aw-form aw-ownform" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="aw_own_edit"><input type="hidden" name="aw_id" value="'.$eid.'">'.wp_nonce_field('aw_own_edit_'.$eid,'_awn',true,false).aw_own_listrules_note();
  $o.='<label>Business name*<input name="b_name" required maxlength="120" value="'.esc_attr($p->post_title).'"></label><label>Category*<select name="b_cat">';foreach(AW_BC as $k=>$n)$o.='<option value="'.$k.'"'.selected($m('cat'),$k,false).'>'.esc_html($n).'</option>';
  $o.='</select></label><label>State*<select name="b_state">';foreach(AW_ST as $k=>$n)$o.='<option'.selected($m('state'),$k,false).'>'.$k.'</option>';
  $o.='</select></label><label>Town or suburb*<input name="b_town" required maxlength="100" value="'.esc_attr($m('town')).'"></label><label>Website<input name="b_web" type="url" maxlength="200" value="'.esc_attr($m('web')).'"></label><label>Phone<input name="b_phone" maxlength="40" value="'.esc_attr($m('phone')).'"></label><label>Email*<input name="b_email" type="email" required maxlength="120" value="'.esc_attr($m('email')).'"></label>';
  $o.='<label class="aw-chk"><input type="checkbox" name="b_public" value="1"'.checked($m('public'),'1',false).'> Show phone and email publicly</label><label>Short description for visitors* (max 600 characters)<textarea name="b_desc" required maxlength="600" rows="4">'.esc_textarea($p->post_content).'</textarea></label><label>Image URL (optional, a photo you own)<input name="b_img" type="url" maxlength="300" value="'.esc_attr($m('img')).'"></label>';
  return $o.'<button type="submit">Save and send for review</button></form>'.aw_own_livewarn_script().'</div>';}
 $q=get_posts(['post_type'=>'tbiz','author'=>get_current_user_id(),'post_status'=>['publish','pending','draft'],'numberposts'=>50,'orderby'=>'date','order'=>'DESC']);
 if(!$q){$u=wp_get_current_user();$fn=$u->first_name?:($u->display_name?:$u->user_login);$fn=preg_split('/\s+/',trim($fn))[0];
  return $o.'<h2>Welcome, '.esc_html($fn).'</h2><p class="aw-own-main"><a class="aw-own-btn" href="'.esc_url(home_url('/list-your-tourism-business/')).'">List your tourism business free</a></p><p class="aw-small">Already listed? <a href="'.esc_url(home_url('/tourism-businesses/')).'">Find your business</a>, then contact us and we will link it to your account.</p></div>';}
 $o.='<p class="aw-own-main"><a class="aw-own-btn" href="'.esc_url(home_url('/list-your-tourism-business/')).'">+ Add another listing</a></p>';
 foreach($q as $p){$live=$p->post_status==='publish';
  $o.='<div class="aw-own-row"><span><b>'.esc_html($p->post_title).'</b><small class="aw-own-st '.($live?'live':'pend').'">'.($live?'Live':'Pending review').'</small></span><span class="aw-own-act">'.($live?'<a href="'.esc_url(get_permalink($p)).'">View</a> ':'').'<a href="'.esc_url(aw_own_url(['edit'=>$p->ID])).'">Edit</a>';
  if(AW_OWN_FEATURE_ON)$o.=' <button type="button" disabled title="Coming soon">Feature (coming soon)</button>'; // stub only, no price/payment
  $o.='</span></div>';}
 return $o.'</div>';});

/* 6. Page housekeeping: private page, noindex, no cache, minimal CSS, "My listings" link in the signed-in bar */
add_action('send_headers',function(){if(is_page('my-listings'))nocache_headers();});
add_filter('rank_math/frontend/robots',function($r){if(is_page('my-listings')){$r['index']='noindex';$r['follow']='nofollow';}return $r;},100);
add_action('wp_head',function(){if(!is_page(['my-listings','list-your-tourism-business']))return;
 echo '<style>.aw-own-line{background:#FAF7F0;border-radius:10px;padding:10px 14px;margin:0 0 14px;max-width:640px}.aw-own-g{display:inline-block;padding:8px 14px;border:1px solid #dadce0;border-radius:8px;background:#fff;color:#3c4043!important;font-weight:600;text-decoration:none}.aw-own-main{margin:12px 0}.aw-own .aw-own-g,.aw-own-btn{display:block;text-align:center;max-width:640px;padding:14px;font-size:17px;border-radius:10px;text-decoration:none}.aw-own-btn{background:#00843D;color:#fff!important}.aw-own-row{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;max-width:640px;border:1px solid #e3e3e3;border-radius:10px;padding:10px 12px;margin:0 0 10px}.aw-own-row small{display:block}.aw-own-st.live{color:#006B32}.aw-own-st.pend{color:#9a6700}.aw-own-act a{display:inline-block;padding:6px 12px;border:1px solid #ccd;border-radius:8px;text-decoration:none}</style>';});
add_action('wp_footer',function(){if(!is_user_logged_in())return;?>
<script>(function(){function go(){var b=document.getElementById('catx-g-me');if(!b){return}if(b.querySelector('.aw-ml'))return;var a=document.createElement('a');a.className='aw-ml';a.href=<?php echo wp_json_encode(aw_own_url()); ?>;a.textContent='My listings';var acc=b.querySelector('.acc');b.insertBefore(a,acc||null);}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();})();</script>
<?php },99);
