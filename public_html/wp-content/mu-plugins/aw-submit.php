<?php
/* Plugin Name: AW Submit (Phase 4) – free events + listing moderation helpers. Adapted from localaus-events/antispam. */
if(!defined('ABSPATH'))exit;

if (is_readable('/usr/share/submit-livewarn/livewarn.php')) require_once '/usr/share/submit-livewarn/livewarn.php';
/* 1. Trust CF-Connecting-IP only from Cloudflare edges (ranges copied from localaus-antispam 1.1.0). Applies to every form on the site. */
function aw_cf_ranges(){$t=get_transient('localaus_cf_ips');if(is_array($t)&&!empty($t['v4'])&&!empty($t['v6']))return array_merge($t['v4'],$t['v6']);
 return ['173.245.48.0/20','103.21.244.0/22','103.22.200.0/22','103.31.4.0/22','141.101.64.0/18','108.162.192.0/18','190.93.240.0/20','188.114.96.0/20','197.234.240.0/22','198.41.128.0/17','162.158.0.0/15','104.16.0.0/13','104.24.0.0/14','172.64.0.0/13','131.0.72.0/22','2400:cb00::/32','2606:4700::/32','2803:f800::/32','2405:b500::/32','2405:8100::/32','2a06:98c0::/29','2c0f:f248::/32'];}
function aw_in_cidr($ip,$c){[$n,$b]=explode('/',$c);$i=@inet_pton($ip);$s=@inet_pton($n);if(!$i||!$s||strlen($i)!==strlen($s))return false;$b=(int)$b;$by=intdiv($b,8);$bi=$b%8;
 if($by&&substr($i,0,$by)!==substr($s,0,$by))return false;if(!$bi)return true;$m=chr((0xff<<(8-$bi))&0xff);return (($i[$by]&$m)===($s[$by]&$m));}
function aw_from_cf($ip){if(strpos($ip,'::ffff:')===0)$ip=substr($ip,7);foreach(aw_cf_ranges() as $c)if(aw_in_cidr($ip,$c))return true;return false;}
function aw_ip(){$ip=$_SERVER['REMOTE_ADDR']??'0.0.0.0';$cf=$_SERVER['HTTP_CF_CONNECTING_IP']??'';return ($cf&&filter_var($cf,FILTER_VALIDATE_IP)&&aw_from_cf($ip))?$cf:$ip;}
if(!empty($_SERVER['HTTP_CF_CONNECTING_IP'])&&!aw_from_cf($_SERVER['REMOTE_ADDR']??''))unset($_SERVER['HTTP_CF_CONNECTING_IP']); // stops spoofing in aw-discover forms too

/* 2. Event post type */
define('AW_EC',['festival'=>'Festival','music-arts'=>'Music & arts','food-wine'=>'Food & drink','sport'=>'Sport','family'=>'Family & kids','markets'=>'Markets','outdoors'=>'Outdoors & nature','culture'=>'Culture & heritage','business'=>'Business & trade','other'=>'Other']);
define('AW_AUD',['all'=>'All ages','18'=>'18+ only','trade'=>'Trade / industry only']);
add_action('init',function(){register_post_type('aw_event',['label'=>'Events (submitted)','labels'=>['name'=>'Events (submitted)','singular_name'=>'Event'],'public'=>true,'has_archive'=>false,'rewrite'=>['slug'=>'event'],'show_in_rest'=>false,'menu_icon'=>'dashicons-calendar-alt','supports'=>['title','editor','custom-fields']]);
 if(get_option('aw_submit_flush')!=='1'){flush_rewrite_rules(false);update_option('aw_submit_flush','1');}});
function aw_spam_re(){return '/\b(viagra|cialis|casino|betting|pokies|crypto|bitcoin|forex|loan offer|payday|escort|porn|xxx|onlyfans|hookup|brothel|replica|seo services|backlinks?|weed delivery|buy followers)\b/i';}
function aw_spam($t){return preg_match(aw_spam_re(),$t)||preg_match_all('#https?://#',$t)>3;}
function aw_ev_listrules_note(){
  if (!function_exists('aw_lw_note')) return '';
  return aw_lw_note('awev', '<strong>What cannot be submitted.</strong> Events must be family-friendly. No ads, adult content, gambling or more than three web links. Dates must be in the future and start within 18 months.', 'form.aw-sub');
}
function aw_ev_livewarn_script(){
  if (!function_exists('aw_lw_script') || !function_exists('aw_lw_re_js')) return '';
  return aw_lw_script(['prefix'=>'awev','form'=>'form.aw-sub','fields'=>['e_title','e_org','e_venue','e_town','e_desc','e_link'],'rules'=>[
    array_merge(aw_lw_re_js(aw_spam_re()), ['kind'=>'bad','msg'=>'Please keep this event family-friendly. Ads, adult content, gambling and more than three web links are not allowed.']),
    array_merge(aw_lw_re_js('/(https?:\/\/.*){4,}/is'), ['kind'=>'extra','msg'=>'Please include at most three web links.']),
  ]]);
}
function aw_ev_fail($back,$c){wp_safe_redirect(add_query_arg('aw_err',$c,remove_query_arg(['aw_ok','aw_err'],$back)).'#aw-ev');exit;}

add_shortcode('aw_submit_event',function(){$o='<div id="aw-ev">';
 if(!empty($_GET['aw_ok']))$o.='<p class="aw-note"><b>Thanks!</b> Your event has been sent for review. We check new events within a few days.</p>';
 $err=['fields'=>'Please fill in all the required fields.','date'=>'Please check the dates: the event must not have finished and must start within the next 18 months.','terms'=>'Please tick the confirmation box.'];
 if(!empty($_GET['aw_err'])&&isset($err[$_GET['aw_err']]))$o.='<p class="aw-note aw-err">'.$err[$_GET['aw_err']].'</p>';
 $o.='<form class="aw-form aw-sub" method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="aw_event"><input type="hidden" name="aw_t" value="'.time().'">'.aw_ev_listrules_note();
 $o.='<label>Event name*<input name="e_title" required maxlength="120"></label><label>Organiser*<input name="e_org" required maxlength="120"></label>';
 $o.='<label>Category*<select name="e_cat">';foreach(AW_EC as $k=>$n)$o.='<option value="'.$k.'">'.esc_html($n).'</option>';$o.='</select></label>';
 $o.='<div class="aw-2"><label>Starts*<input type="datetime-local" name="e_start" required></label><label>Ends<input type="datetime-local" name="e_end"></label></div>';
 $o.='<label>Venue*<input name="e_venue" required maxlength="150"></label><div class="aw-2"><label>Town or suburb*<input name="e_town" required maxlength="80"></label><label>State*<select name="e_state">';foreach(AW_ST as $k=>$n)$o.='<option>'.$k.'</option>';$o.='</select></label></div>';
 $o.='<label>Who can attend?*<select name="e_aud">';foreach(AW_AUD as $k=>$n)$o.='<option value="'.$k.'">'.$n.'</option>';$o.='</select></label>';
 $o.='<div class="aw-2"><label>Cost<input name="e_cost" maxlength="100" placeholder="e.g. $10, kids free"></label><label class="aw-chk"><input type="checkbox" name="e_free" value="1"> Free entry</label></div>';
 $o.='<label>Official website or ticket link<input type="url" name="e_link" maxlength="300" placeholder="https://"></label>';
 $o.='<label>Description* (what to expect, access and family info)<textarea name="e_desc" required maxlength="3000" rows="6"></textarea></label>';
 $o.='<label>Your email* (private, only used if we have a question)<input type="email" name="e_email" required maxlength="120"></label>';
 $o.='<label class="aw-hp" aria-hidden="true">Leave blank<input name="aw_web" tabindex="-1" autocomplete="off"></label>';
 $o.='<label class="aw-chk"><input type="checkbox" name="e_terms" value="1" required> The details are accurate, the event is legal and open to the public (or to the trade/18+ audience chosen above).*</label>';
 $o.='<button type="submit">Send event for review</button><p class="aw-small">Free. Every event is checked before it appears. Past, duplicate or spam events are removed. See our <a href="/privacy-policy/">privacy policy</a>.</p></form>'.aw_ev_livewarn_script().'</div>';return $o;});

$aw_eh=function(){$back=home_url('/events/submit-an-event/');$ok=add_query_arg('aw_ok',1,$back).'#aw-ev';
 $t=(int)($_POST['aw_t']??0);$k='aw_e_'.md5(aw_ip());$n=(int)get_transient($k);
 if(!empty($_POST['aw_web'])||time()-$t<5||time()-$t>30*DAY_IN_SECONDS||$n>=3){wp_safe_redirect($ok);exit;} // bots: silent
 $p=fn($f,$m=200)=>mb_substr(sanitize_text_field(wp_unslash($_POST[$f]??'')),0,$m);
 $title=$p('e_title',120);$org=$p('e_org',120);$venue=$p('e_venue',150);$town=$p('e_town',80);$st=strtoupper($p('e_state',3));$cat=sanitize_key($_POST['e_cat']??'');$aud=sanitize_key($_POST['e_aud']??'all');
 $desc=mb_substr(sanitize_textarea_field(wp_unslash($_POST['e_desc']??'')),0,3000);$email=sanitize_email(wp_unslash($_POST['e_email']??''));$link=esc_url_raw(wp_unslash($_POST['e_link']??''),['http','https']);
 if(empty($_POST['e_terms']))aw_ev_fail($back,'terms');
 if(!$title||!$org||!$venue||!$town||!isset(AW_ST[$st])||!$desc||!is_email($email))aw_ev_fail($back,'fields');
 $tz=new DateTimeZone(aw_ev_tzname($st));try{$s=(new DateTime($p('e_start',20),$tz))->getTimestamp();$e=$p('e_end',20)?(new DateTime($p('e_end',20),$tz))->getTimestamp():$s+3*HOUR_IN_SECONDS;}catch(Exception $x){aw_ev_fail($back,'date');}
 if($e<$s)$e=$s+3*HOUR_IN_SECONDS; if($e<time()||$s>time()+548*DAY_IN_SECONDS)aw_ev_fail($back,'date');
 if(aw_spam("$title $org $desc $link")){set_transient($k,$n+1,DAY_IN_SECONDS);wp_safe_redirect($ok);exit;} // spam: drop silently
 $dup=get_posts(['post_type'=>'aw_event','post_status'=>['publish','pending','draft'],'title'=>$title,'meta_query'=>[['key'=>'aw_ev_day','value'=>wp_date('Y-m-d',$s,$tz)]],'fields'=>'ids','numberposts'=>1]);
 if($dup){wp_safe_redirect($ok);exit;} // duplicate: already queued/published
 $id=wp_insert_post(['post_type'=>'aw_event','post_status'=>'pending','post_title'=>$title,'post_name'=>sanitize_title($title),'post_content'=>wpautop(esc_html($desc))]);
 if(!$id||is_wp_error($id))aw_ev_fail($back,'fields');
 foreach(['start'=>$s,'end'=>$e,'day'=>wp_date('Y-m-d',$s,$tz),'org'=>$org,'venue'=>$venue,'town'=>$town,'state'=>$st,'cat'=>isset(AW_EC[$cat])?$cat:'other','aud'=>isset(AW_AUD[$aud])?$aud:'all','cost'=>$p('e_cost',100),'free'=>empty($_POST['e_free'])?'':'1','link'=>$link,'email'=>$email,'ip'=>wp_hash(aw_ip())] as $mk=>$mv)update_post_meta($id,'aw_ev_'.$mk,$mv);
 update_post_meta($id,'rank_math_robots',['noindex']); // pending items stay noindex until reviewed (re-evaluated on publish)
 set_transient($k,$n+1,DAY_IN_SECONDS);wp_safe_redirect($ok);exit;};
add_action('admin_post_nopriv_aw_event',$aw_eh);add_action('admin_post_aw_event',$aw_eh);

/* 3. Admin notification (site admin email only) for any new pending submission: events, listings, gem suggestions. */
add_action('transition_post_status',function($new,$old,$post){if($new!=='pending'||$old==='pending'||!in_array($post->post_type,['aw_event','tbiz','gem'],true))return;
 $lab=['aw_event'=>'event','tbiz'=>'tourism listing','gem'=>'hidden gem suggestion'][$post->post_type];
 wp_mail(get_option('admin_email'),'[Australia Web] New '.$lab.' waiting for review: '.$post->post_title,"A new $lab was submitted and is pending review.\n\nTitle: {$post->post_title}\nReview: ".admin_url('post.php?post='.$post->ID.'&action=edit')."\nAll pending: ".admin_url('edit.php?post_type='.$post->post_type.'&post_status=pending'));
 $em = '';
 if($post->post_type==='aw_event') $em = sanitize_email((string)get_post_meta($post->ID,'aw_ev_email',true));
 elseif($post->post_type==='tbiz') $em = sanitize_email((string)get_post_meta($post->ID,'aw_email',true));
 elseif($post->post_type==='gem') $em = sanitize_email((string)get_post_meta($post->ID,'aw_suggester_email',true));
 if(is_email($em)) wp_mail($em,'We have received your '.$lab.' on Australia Web',"Thanks for sending your $lab to Australia Web.\n\nWe have received \"{$post->post_title}\" and will review it before it appears on the site.\n\nYou do not need to reply to this message.\n");
},10,3);

/* 4. Robots: thin/empty listings and events noindex; on publish recompute. */
function aw_thin($id){$p=get_post($id);$len=mb_strlen(trim(wp_strip_all_tags($p->post_content)));
 if($p->post_type==='aw_event')return $len<160||(int)get_post_meta($id,'aw_ev_end',true)<time();return $len<160;}
add_action('transition_post_status',function($new,$old,$post){if($new==='publish'&&in_array($post->post_type,['aw_event','tbiz'],true)){if(aw_thin($post->ID))update_post_meta($post->ID,'rank_math_robots',['noindex']);else delete_post_meta($post->ID,'rank_math_robots');}},20,3);
add_filter('rank_math/frontend/robots',function($r){if(is_singular(['aw_event','tbiz'])&&aw_thin(get_queried_object_id())){$r['index']='noindex';$r['follow']='follow';}return $r;},99);
add_filter('rank_math/sitemap/exclude_post_type',fn($ex,$t)=>in_array($t,['aw_event','tbiz'],true)&&!get_option('aw_sitemap_submit')?true:$ex,10,2);

/* 5. Event page body + schema */
function aw_ev_when($id){$s=(int)get_post_meta($id,'aw_ev_start',true);$e=(int)get_post_meta($id,'aw_ev_end',true);$z=aw_ev_tz($id);$ad=aw_ev_allday($id);if($ad&&$e>$s)$e--;$multi=$e&&wp_date('Ymd',$e,$z)!==wp_date('Ymd',$s,$z);return wp_date('D j M Y',$s,$z).($ad?($multi?'':' (all day)'):', '.wp_date('g:ia',$s,$z)).($multi?' – '.wp_date('D j M Y',$e,$z):'');}
function aw_ev_badge($id){$a=get_post_meta($id,'aw_ev_aud',true);$o='';if($a==='18')$o.='<span class="aw-badge aw-18">18+</span> ';if($a==='trade')$o.='<span class="aw-badge aw-trade">Trade only</span> ';if(get_post_meta($id,'aw_ev_free',true))$o.='<span class="aw-badge aw-free">Free</span> ';return $o;}
add_filter('the_content',function($c){if(!is_singular('aw_event')||!in_the_loop())return $c;$id=get_the_ID();$m=fn($k)=>get_post_meta($id,'aw_ev_'.$k,true);
 $box='<div class="aw-evbox">'.aw_ev_badge($id).'<p><b>When:</b> '.esc_html(aw_ev_when($id)).'<br><b>Where:</b> '.esc_html($m('venue').', '.$m('town').' '.$m('state')).'<br><b>Organiser:</b> '.esc_html($m('org')).($m('cost')?'<br><b>Cost:</b> '.esc_html($m('cost')):'').'</p>'.($m('link')?'<p><a href="'.esc_url($m('link')).'" rel="nofollow ugc noopener" target="_blank">Official website / tickets</a></p>':'').'</div>';
 return $box.$c.'<p class="aw-small">Details supplied by the organiser and checked before publishing. Please confirm with the organiser before you travel. <a href="/events/submit-an-event/">Post your event free</a></p>';});
add_action('wp_head',function(){if(!is_singular('aw_event'))return;$id=get_queried_object_id();$m=fn($k)=>get_post_meta($id,'aw_ev_'.$k,true);
 $j=['@context'=>'https://schema.org','@type'=>'Event','name'=>get_the_title($id),'startDate'=>wp_date(aw_ev_allday($id)?'Y-m-d':'c',(int)$m('start'),aw_ev_tz($id)),'endDate'=>wp_date(aw_ev_allday($id)?'Y-m-d':'c',aw_ev_allday($id)?(int)$m('end')-1:(int)$m('end'),aw_ev_tz($id)),'eventStatus'=>'https://schema.org/EventScheduled','eventAttendanceMode'=>'https://schema.org/OfflineEventAttendanceMode','location'=>['@type'=>'Place','name'=>$m('venue'),'address'=>['@type'=>'PostalAddress','addressLocality'=>$m('town'),'addressRegion'=>$m('state'),'addressCountry'=>'AU']],'organizer'=>['@type'=>'Organization','name'=>$m('org')],'description'=>wp_trim_words(wp_strip_all_tags(get_post_field('post_content',$id)),40),'url'=>get_permalink($id)];
 if($m('free'))$j['isAccessibleForFree']=true; if($m('aud')==='18')$j['typicalAgeRange']='18-';
 echo '<script type="application/ld+json">'.wp_json_encode($j).'</script>';});

/* 6. Upcoming list: [aw_events limit=12 state=] */
add_shortcode('aw_events',function($a){$a=shortcode_atts(['limit'=>12,'state'=>''],$a);$mq=[['key'=>'aw_ev_end','value'=>time(),'compare'=>'>=','type'=>'NUMERIC']];if($a['state'])$mq[]=['key'=>'aw_ev_state','value'=>strtoupper($a['state'])];
 $q=get_posts(['post_type'=>'aw_event','post_status'=>'publish','numberposts'=>(int)$a['limit'],'meta_key'=>'aw_ev_start','orderby'=>'meta_value_num','order'=>'ASC','meta_query'=>$mq]);
 if(!$q)return '<p>No upcoming community-submitted events yet. <a href="/events/submit-an-event/">Post your event free</a>.</p>';
 $o='<div class="aw-evlist">';foreach($q as $p)$o.='<a class="aw-evcard" href="'.get_permalink($p).'"><b>'.esc_html($p->post_title).'</b> '.aw_ev_badge($p->ID).'<small>'.esc_html(aw_ev_when($p->ID).' · '.get_post_meta($p->ID,'aw_ev_town',true).' '.get_post_meta($p->ID,'aw_ev_state',true)).'</small></a>';return $o.'</div>';});

/* 7. Daily clean-up: finished events are trashed 2 days after they end (removed from site). */
add_action('init',function(){if(!wp_next_scheduled('aw_ev_cleanup'))wp_schedule_event(time()+600,'daily','aw_ev_cleanup');});
add_action('aw_ev_cleanup',function(){foreach(get_posts(['post_type'=>'aw_event','post_status'=>['publish','pending','draft'],'numberposts'=>200,'fields'=>'ids','meta_query'=>[['key'=>'aw_ev_end','value'=>time()-2*DAY_IN_SECONDS,'compare'=>'<','type'=>'NUMERIC']]]) as $id)wp_trash_post($id);});

/* 8. Admin columns so moderation is quick */
add_filter('manage_aw_event_posts_columns',fn($c)=>array_slice($c,0,2)+['aw_when'=>'When','aw_where'=>'Where','aw_aud'=>'Audience']+$c);
add_action('manage_aw_event_posts_custom_column',function($c,$id){if($c==='aw_when')echo esc_html(aw_ev_when($id));if($c==='aw_where')echo esc_html(get_post_meta($id,'aw_ev_town',true).' '.get_post_meta($id,'aw_ev_state',true));if($c==='aw_aud')echo esc_html(AW_AUD[get_post_meta($id,'aw_ev_aud',true)]??'');},10,2);
add_filter('is_protected_meta',fn($p,$k)=>in_array($k,['aw_ev_email','aw_ev_ip','aw_email'],true)?true:$p,10,2);

/* 9. Mobile-friendly form CSS */
add_action('wp_head',function(){if(!is_page(['submit-an-event','list-your-tourism-business','suggest-a-gem'])&&!is_singular('aw_event')&&!is_page('events'))return;
 echo '<style>.aw-sub,.aw-form{max-width:640px}.aw-form label{display:block;font-weight:600;margin:0 0 12px}.aw-form input,.aw-form select,.aw-form textarea{display:block;width:100%;box-sizing:border-box;font-size:16px;padding:10px;margin-top:4px;border:1px solid #ccd;border-radius:8px}.aw-form .aw-chk{font-weight:400}.aw-form .aw-chk input{display:inline;width:auto;margin-right:6px}.aw-form button{width:100%;padding:14px;font-size:17px;border-radius:10px;background:#00843D;color:#fff;border:0}.aw-2{display:grid;grid-template-columns:1fr 1fr;gap:10px}@media(max-width:520px){.aw-2{grid-template-columns:1fr}}.aw-hp{position:absolute!important;left:-9999px!important}.aw-note{background:#e6f6ea;padding:10px 14px;border-radius:8px}.aw-err{background:#fde8e8}.aw-badge{display:inline-block;font-size:.75em;font-weight:700;padding:1px 7px;border-radius:10px;background:#eee}.aw-18{background:#7a1f1f;color:#fff}.aw-trade{background:#006B32;color:#fff}.aw-free{background:#e6f6ea;color:#006B32}.aw-evbox{background:#FAF7F0;border-radius:10px;padding:12px 16px;margin-bottom:1em}.aw-evcard{display:block;border:1px solid #e3e3e3;border-radius:10px;padding:10px 12px;margin:0 0 10px;text-decoration:none}.aw-evcard small{display:block;color:#555}</style>';});
