<?php
/* AW listing stats: privacy-friendly counters (counts only, no IPs/cookies) + monthly stats email. SENDING IS OFF unless option aw_stats_send === '1'. */
if(!defined('ABSPATH'))exit;
const AW_ST_M=['view','save','map','web','phone'];
function aw_st_table(){global $wpdb;return $wpdb->prefix.'aw_stats';}
function aw_st_install(){ if(get_option('aw_stats_db')==='1')return; global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
 dbDelta("CREATE TABLE ".aw_st_table()." (post_id bigint(20) unsigned NOT NULL, ym char(7) NOT NULL, metric varchar(8) NOT NULL, n int unsigned NOT NULL DEFAULT 0, PRIMARY KEY  (post_id,ym,metric)) ".$wpdb->get_charset_collate().";"); update_option('aw_stats_db','1'); }
add_action('init','aw_st_install');
function aw_st_isbot(){ $ua=$_SERVER['HTTP_USER_AGENT']??''; return $ua===''||preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|pingdom|monitor|curl|wget|python|httpclient|java\/|go-http|scrapy|phantom|selenium|puppeteer|playwright/i',$ua); }
/* Beacon: admin-ajax so logged-in users hit wp_ajax_ (ignored) and the page cache is irrelevant. */
add_action('wp_ajax_aw_hit',function(){ wp_send_json(['ok'=>0,'why'=>'logged-in']); });
add_action('wp_ajax_nopriv_aw_hit',function(){
 nocache_headers(); $id=(int)($_POST['id']??0); $m=(string)($_POST['m']??'');
 if(!$id||!in_array($m,AW_ST_M,true)||aw_st_isbot()) wp_send_json(['ok'=>0]);
 $pt=get_post_type($id); if(!in_array($pt,['tbiz','aw_place'],true)||get_post_status($id)!=='publish') wp_send_json(['ok'=>0]);
 global $wpdb; $wpdb->query($wpdb->prepare("INSERT INTO ".aw_st_table()." (post_id,ym,metric,n) VALUES (%d,%s,%s,1) ON DUPLICATE KEY UPDATE n=n+1",$id,wp_date('Y-m'),$m));
 wp_send_json(['ok'=>1]); });
add_action('wp_footer',function(){ if(!is_singular(['tbiz','aw_place'])||is_user_logged_in())return; ?>
<script>(function(){if(navigator.webdriver&&!window.awStatTest)return;var id=<?php echo (int)get_the_ID(); ?>,A=<?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>,S={};
function hit(m){if(S[m])return;S[m]=1;var k='awst'+id+m;try{if(sessionStorage.getItem(k))return;sessionStorage.setItem(k,1)}catch(e){}var f=new FormData();f.append('action','aw_hit');f.append('id',id);f.append('m',m);navigator.sendBeacon?navigator.sendBeacon(A,f):fetch(A,{method:'POST',body:f,keepalive:true});}
hit('view');
document.addEventListener('click',function(e){var s=e.target.closest('.aw-save');if(s&&s.getAttribute('aria-pressed')!=='true'&&JSON.parse(s.dataset.aw).id==id){hit('save');return}
 var a=e.target.closest('a[href]');if(a){var h=a.href;if(/^tel:/i.test(h))return hit('phone');if(/google\.[a-z.]+\/maps|maps\.apple|openstreetmap\.org\/directions/i.test(h))return hit('map');if(a.host&&a.host!==location.host&&!/openstreetmap|wikimedia|wikipedia|creativecommons|leafletjs/i.test(a.host)&&a.closest('.entry-content,.inside-article'))return hit('web');}
 if(e.target.closest('.leaflet-container,#awp-map,.awp-map'))hit('map');},true);})();</script>
<?php },30);
/* Data */
function aw_st_get($id,$ym){ global $wpdb; $o=array_fill_keys(AW_ST_M,0); foreach($wpdb->get_results($wpdb->prepare("SELECT metric,n FROM ".aw_st_table()." WHERE post_id=%d AND ym=%s",$id,$ym)) as $r)$o[$r->metric]=(int)$r->n; return $o; }
/* Recipients: published tbiz listings submitted through our own form with a valid contact email, not unsubscribed. */
function aw_st_recipients(){ $q=get_posts(['post_type'=>'tbiz','post_status'=>'publish','numberposts'=>-1,'fields'=>'ids','meta_query'=>[['key'=>'aw_email','compare'=>'EXISTS']]]); $o=[];
 foreach($q as $id){$e=get_post_meta($id,'aw_email',true); if(is_email($e)&&!get_post_meta($id,'aw_stats_unsub',true)&&!in_array(strtolower($e),aw_st_unsub_list(),true))$o[$id]=$e;} return $o; }
function aw_st_unsub_list(){ return array_map('strtolower',(array)get_option('aw_stats_unsub_emails',[])); }
function aw_st_key($id,$e){ return substr(hash_hmac('sha256',$id.'|'.strtolower($e),wp_salt('auth').'aw_unsub'),0,24); }
function aw_st_unsub_url($id,$e){ return add_query_arg(['action'=>'aw_unsub','id'=>$id,'k'=>aw_st_key($id,$e)],admin_url('admin-post.php')); }
function aw_st_unsub_do(){ $id=(int)($_REQUEST['id']??0);$e=(string)get_post_meta($id,'aw_email',true);
 if(!$id||!$e||!hash_equals(aw_st_key($id,$e),(string)($_REQUEST['k']??''))) wp_die('This unsubscribe link is not valid. Email the site owner and we will remove you.','Unsubscribe',['response'=>400]);
 update_post_meta($id,'aw_stats_unsub',time()); $l=(array)get_option('aw_stats_unsub_emails',[]); if(!in_array(strtolower($e),array_map('strtolower',$l),true)){$l[]=strtolower($e);update_option('aw_stats_unsub_emails',$l,false);}
 if(($_REQUEST['List-Unsubscribe']??'')==='One-Click'){status_header(200);exit('unsubscribed');}
 wp_die('<h1>You are unsubscribed</h1><p>We will not send monthly stats emails to '.esc_html($e).' again. Your free listing stays live.</p><p><a href="'.esc_url(home_url('/')).'">Back to Australia Web</a></p>','Unsubscribed',['response'=>200]); }
add_action('admin_post_nopriv_aw_unsub','aw_st_unsub_do'); add_action('admin_post_aw_unsub','aw_st_unsub_do');
/* Email */
function aw_st_email_html($d){ /* $d: name,url,month,stats[],prev[],unsub,example */
 $L=['view'=>'Page views','save'=>'Saved to trip lists','map'=>'Map & directions clicks','web'=>'Website clicks','phone'=>'Phone clicks'];
 $rows='';foreach($L as $k=>$lab){$n=(int)($d['stats'][$k]??0);$p=(int)($d['prev'][$k]??0);$ch=$p?(($n>=$p?'▲ ':'▼ ').abs(round(($n-$p)/$p*100)).'%'):'';$rows.='<tr><td style="padding:10px 12px;border-bottom:1px solid #e3e8e3">'.$lab.'</td><td style="padding:10px 12px;border-bottom:1px solid #e3e8e3;text-align:right;font-size:20px;font-weight:700">'.number_format($n).'</td><td style="padding:10px 12px;border-bottom:1px solid #e3e8e3;color:#555;font-size:13px;text-align:right">'.$ch.'</td></tr>';}
 $ex=!empty($d['example'])?'<div style="background:#fff4ce;border:2px dashed #c99a00;color:#5c4400;padding:10px;text-align:center;font-weight:700">EXAMPLE DATA – sample only, not a real business or real stats</div>':'';
 $ev=home_url('/events/submit-an-event/'); $ed=home_url('/list-your-tourism-business/');
 return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Your '.esc_html($d['month']).' stats</title></head><body style="margin:0;background:#f2f5f2;font-family:Arial,Helvetica,sans-serif;color:#1f2a22">'.$ex.'
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:16px 8px"><table role="presentation" width="100%" style="max-width:560px;background:#fff;border-radius:12px;overflow:hidden" cellpadding="0" cellspacing="0">
<tr><td style="background:#00843D;color:#fff;padding:18px 20px;font-size:20px;font-weight:700">Australia Web<div style="font-size:14px;font-weight:400;opacity:.9">Your listing stats for '.esc_html($d['month']).'</div></td></tr>
<tr><td style="padding:20px"><p style="margin:0 0 12px">Hi '.esc_html($d['name']).' team,</p><p style="margin:0 0 16px">Here is how your free listing <a href="'.esc_url($d['url']).'" style="color:#00843D;font-weight:700">'.esc_html($d['name']).'</a> did on Australia Web last month.</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:15px">'.$rows.'</table>
<p style="font-size:12px;color:#666;margin:8px 0 18px">Counts only: we do not track who visited. Bots and site staff are excluded. Change vs the month before shown where available.</p>
<h2 style="font-size:17px;margin:0 0 8px">Tips to get more visitors</h2><ul style="padding-left:20px;margin:0 0 18px;line-height:1.5"><li>Post an upcoming event or a deal – it appears in “What\'s on” and “Near you”, free.</li><li>Add a clear photo and opening hours so travellers can plan.</li><li>Keep your description over a few sentences and mention access and family facilities.</li></ul>
<p style="text-align:center;margin:0 0 10px"><a href="'.esc_url($ev).'" style="display:inline-block;background:#FFCD00;color:#1C1C1A;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:8px">Post a free event or deal</a></p>
<p style="text-align:center;margin:0 0 4px;font-size:14px"><a href="'.esc_url($ed).'" style="color:#00843D">Update your listing</a></p></td></tr>
<tr><td style="background:#f7f9f7;padding:14px 20px;font-size:12px;color:#555;line-height:1.5">You are receiving this because you listed <strong>'.esc_html($d['name']).'</strong> on Australia Web (australiaweb.net) and gave this email as its contact. Sent by Australia Web, '.esc_html(get_option('aw_stats_sender_line','australiaweb.net')).'.<br><a href="'.esc_url($d['unsub']).'" style="color:#555">Unsubscribe from monthly stats emails</a> – one click, your listing stays live.</td></tr>
</table></td></tr></table></body></html>'; }
function aw_st_send_month($ym=null,$dry=true){ $ym=$ym?:wp_date('Y-m',strtotime('first day of last month',current_time('timestamp')));$pm=wp_date('Y-m',strtotime($ym.'-01 -1 month'));$log=[];
 foreach(aw_st_recipients() as $id=>$e){ $html=aw_st_email_html(['name'=>get_the_title($id),'url'=>get_permalink($id),'month'=>wp_date('F Y',strtotime($ym.'-01')),'stats'=>aw_st_get($id,$ym),'prev'=>aw_st_get($id,$pm),'unsub'=>aw_st_unsub_url($id,$e)]);
  if($dry||get_option('aw_stats_send')!=='1'){$log[]="DRY $id";continue;}
  if(get_post_meta($id,'aw_stats_sent_'.$ym,true))continue;
  $u=aw_st_unsub_url($id,$e); $ok=wp_mail($e,'Your Australia Web listing stats for '.wp_date('F Y',strtotime($ym.'-01')),$html,['Content-Type: text/html; charset=UTF-8','List-Unsubscribe: <'.$u.'>','List-Unsubscribe-Post: List-Unsubscribe=One-Click']);
  if($ok)update_post_meta($id,'aw_stats_sent_'.$ym,time()); $log[]=($ok?'SENT ':'FAIL ').$id; }
 update_option('aw_stats_last_run',['ym'=>$ym,'at'=>time(),'send_enabled'=>get_option('aw_stats_send')==='1','log'=>array_slice($log,0,200)],false); return $log; }
/* Monthly cron: runs on the 2nd at ~09:00 site time. Without aw_stats_send=1 it is a dry run (no mail). */
add_action('init',function(){ if(!wp_next_scheduled('aw_stats_monthly'))wp_schedule_event(strtotime('tomorrow 09:00',current_time('timestamp'))-(int)(get_option('gmt_offset')*3600),'daily','aw_stats_monthly'); });
add_action('aw_stats_monthly',function(){ if((int)wp_date('j')!==2)return; aw_st_send_month(null,get_option('aw_stats_send')!=='1'); });
/* Admin page: Tools > Listing stats */
add_action('admin_menu',function(){ add_management_page('Listing stats','Listing stats','manage_options','aw-stats',function(){
 if(isset($_POST['aw_st_save'])&&check_admin_referer('aw_st')){update_option('aw_stats_send',empty($_POST['aw_send'])?'0':'1');update_option('aw_stats_sender_line',sanitize_text_field(wp_unslash($_POST['aw_sender']??'')));echo '<div class="updated"><p>Saved.</p></div>';}
 $r=aw_st_recipients(); global $wpdb; $top=$wpdb->get_results($wpdb->prepare("SELECT post_id,SUM(n) t FROM ".aw_st_table()." WHERE ym=%s GROUP BY post_id ORDER BY t DESC LIMIT 20",wp_date('Y-m')));
 echo '<div class="wrap"><h1>Listing stats</h1><p>Eligible recipients (published self-submitted listings with an email, not unsubscribed): <strong>'.count($r).'</strong></p><form method="post">';wp_nonce_field('aw_st');
 echo '<p><label><input type="checkbox" name="aw_send" value="1" '.checked(get_option('aw_stats_send'),'1',false).'> <strong>Send monthly stats emails to businesses</strong> (off by default; runs on the 2nd of each month)</label></p><p><label>Sender line in footer (business name, ABN, postal or contact address):<br><input type="text" class="regular-text" name="aw_sender" value="'.esc_attr(get_option('aw_stats_sender_line','australiaweb.net')).'"></label></p><p><button class="button button-primary" name="aw_st_save" value="1">Save</button></p></form>';
 echo '<h2>Top this month</h2><table class="widefat"><tr><th>Listing</th><th>Total</th></tr>';foreach($top as $t)echo '<tr><td>'.esc_html(get_the_title($t->post_id)).'</td><td>'.(int)$t->t.'</td></tr>';echo '</table><p>Last run: '.esc_html(wp_json_encode(get_option('aw_stats_last_run'))).'</p></div>'; }); });
