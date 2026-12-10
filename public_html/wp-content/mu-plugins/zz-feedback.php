<?php
/* Plugin Name: Site Feedback (zz-feedback) – visitor problem reports & suggestions. Emails each new report to support@<domain> (plain text, no auto-reply). */
if (!defined('ABSPATH')) exit;
define('FB_VER','1.0');
if (!defined('FB_NOTIFY')) define('FB_NOTIFY', true);
function fb_table(){ global $wpdb; return $wpdb->base_prefix.'site_feedback'; }
function fb_install(){
  global $wpdb; if (get_site_option('fb_db_ver')===FB_VER) return;
  require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE ".fb_table()." (
 id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
 blog_id bigint(20) unsigned NOT NULL DEFAULT 1,
 created datetime NOT NULL,
 type varchar(20) NOT NULL,
 message text NOT NULL,
 email varchar(190) NOT NULL DEFAULT '',
 url varchar(500) NOT NULL DEFAULT '',
 lang varchar(10) NOT NULL DEFAULT '',
 ip_hash char(64) NOT NULL DEFAULT '',
 status varchar(10) NOT NULL DEFAULT 'new',
 updated datetime NULL,
 PRIMARY KEY  (id),
 KEY status (status),
 KEY ip_created (ip_hash,created)
) ".$wpdb->get_charset_collate().";");
  update_site_option('fb_db_ver',FB_VER);
}
add_action('init','fb_install',1);
function fb_lang(){
  $u=$_SERVER['REQUEST_URI']??'';
  if (function_exists('pll_current_language')){ $l=pll_current_language('slug'); if($l) return substr($l,0,2); }
  if (preg_match('#^/(es|zh|cn)(/|$)#',$u,$m)) return $m[1]==='cn'?'zh':$m[1];
  return substr(determine_locale(),0,2);
}
function fb_t($k,$l=null){
  $l=$l?:fb_lang();
  static $S=[
   'zh'=>['Feedback'=>'意见反馈','Report a problem or suggestion'=>'报告问题或提出建议','Type'=>'类型','Problem'=>'问题','Suggestion'=>'建议','Wrong info'=>'信息有误','Other'=>'其他','Message'=>'内容','Your email (optional, only if you want a reply)'=>'您的邮箱（可选，仅在需要回复时填写）','Send'=>'发送','Cancel'=>'取消','Thank you! Your feedback was received.'=>'谢谢！我们已收到您的反馈。','Sorry, please try again later.'=>'抱歉，请稍后再试。','Please write a message.'=>'请填写内容。','Please don\'t include private details like passwords or card numbers.'=>'请勿填写密码、银行卡号等私人信息。'],
   'es'=>['Feedback'=>'Comentarios','Report a problem or suggestion'=>'Informar un problema o sugerencia','Type'=>'Tipo','Problem'=>'Problema','Suggestion'=>'Sugerencia','Wrong info'=>'Información incorrecta','Other'=>'Otro','Message'=>'Mensaje','Your email (optional, only if you want a reply)'=>'Tu correo (opcional, solo si quieres respuesta)','Send'=>'Enviar','Cancel'=>'Cancelar','Thank you! Your feedback was received.'=>'¡Gracias! Recibimos tus comentarios.','Sorry, please try again later.'=>'Lo sentimos, inténtalo más tarde.','Please write a message.'=>'Escribe un mensaje.','Please don\'t include private details like passwords or card numbers.'=>'No incluyas datos privados como contraseñas o números de tarjeta.'],
  ];
  static $X=[
   'zh'=>['Thanks, we got your message'=>'谢谢，我们已收到您的消息','We\'ll reply to %s'=>'我们会回复到 %s','Close'=>'关闭','Sending…'=>'正在发送…','Checking you\'re human, please wait…'=>'正在验证，请稍候…','Sorry, it didn\'t send. Please check and try again — your message is still here.'=>'抱歉，发送失败。请检查后重试——您的内容仍保留在这里。'],
   'es'=>['Thanks, we got your message'=>'Gracias, recibimos tu mensaje','We\'ll reply to %s'=>'Te responderemos a %s','Close'=>'Cerrar','Sending…'=>'Enviando…','Checking you\'re human, please wait…'=>'Verificando que eres humano, espera un momento…','Sorry, it didn\'t send. Please check and try again — your message is still here.'=>'Lo sentimos, no se envió. Revisa e inténtalo de nuevo: tu mensaje sigue aquí.'],
   'ru'=>['Thanks, we got your message'=>'Спасибо, мы получили ваше сообщение','We\'ll reply to %s'=>'Мы ответим на %s','Close'=>'Закрыть','Sending…'=>'Отправка…','Checking you\'re human, please wait…'=>'Проверяем, что вы человек, подождите…','Sorry, it didn\'t send. Please check and try again — your message is still here.'=>'Не удалось отправить. Проверьте и попробуйте снова — ваш текст сохранён.'],
  ];
  if (isset($X[$l][$k])) return $X[$l][$k];
  return $S[$l][$k] ?? $k;
}
function fb_cs_public(){ return defined('FB_CS_PUBLIC') && FB_CS_PUBLIC; }
/* Visitor UI language as sent by the browser; accept any whitelisted BCP-47 code. */
function fb_norm_lang($v){
  static $OK=['en','en-AU','en-US','en-GB','en-NZ','en-IE','zh','zh-Hans','zh-Hant','zh-CN','zh-TW','zh-HK','yue','vi','ar','pa','hi','ne','el','it','es','tl','fil','ko','ur','fa','ta','id','th','tr','ja','bn','fr','de','pt','pt-BR','ru','ht','pl','uk','gu','te','ml','mr','si','km','lo','my','so','sw','am','he','hy','nl','mi','ga','ms','sm','to','fj','hr','sr','mk'];
  $v=str_replace('_','-',trim((string)$v));
  if (!preg_match('/^([A-Za-z]{2,3})(?:-([A-Za-z]{4}))?(?:-([A-Za-z]{2}|\d{3}))?$/',$v,$m)) return 'en';
  $c=strtolower($m[1]).(!empty($m[2])?'-'.ucfirst(strtolower($m[2])):'').(!empty($m[3])?'-'.strtoupper($m[3]):'');
  if (in_array($c,$OK,true)) return $c;
  $b=strtolower($m[1]).(!empty($m[2])?'-'.ucfirst(strtolower($m[2])):'');
  if (in_array($b,$OK,true)) return $b;
  return in_array(strtolower($m[1]),$OK,true)?strtolower($m[1]):'en';
}
/* Plain-text notice to support@<domain> via local exim. Never mails the reporter. */
function fb_notify($id,$type,$url,$l,$msg,$email){
  if (!FB_NOTIFY) return;
  if (stripos((string)$msg,'[app-tester]')!==false || stripos((string)$email,'+apptest')!==false) return;
  $h=preg_replace('/^www\./','',(string)wp_parse_url(home_url(),PHP_URL_HOST)); if(!$h) return;
  $to='support@'.$h; $clean=function($x){ return str_replace(["\r","\n"],' ',(string)$x); };
  $sub='['.$h.'] New visitor feedback #'.(int)$id.' ('.$clean($type).')';
  $b="New visitor feedback on $h\n\nID: ".(int)$id."\nType: $type\nPage: ".($url?:'(not recorded)')."\nLanguage: $l\nReporter email: ".($email?:'(not given)')."\nTime (UTC): ".gmdate('Y-m-d H:i:s')."\n\nMessage:\n$msg\n\n--\nAutomatic notice from the site feedback form. Nothing was sent to the reporter.\nManage it in WP admin > Feedback.\n";
  $hd="From: Site feedback <$to>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nAuto-Submitted: auto-generated\r\nX-Auto-Response-Suppress: All";
  @mail($to,'=?UTF-8?B?'.base64_encode($sub).'?=',$b,$hd);
}
function fb_coming_soon(){ return file_exists(WPMU_PLUGIN_DIR.'/zz-coming-soon.php') || get_option('fb_private'); }
function fb_visible(){ if (is_admin()) return false; return fb_cs_public() || !fb_coming_soon() || current_user_can('manage_options'); }
function fb_ts_keys(){ $k=get_option('cfturnstile_key'); $s=get_option('cfturnstile_secret'); return ($k&&$s)?[$k,$s]:null; }
function fb_iphash(){ return hash('sha256', wp_salt('auth').'|'.($_SERVER['HTTP_CF_CONNECTING_IP']??$_SERVER['REMOTE_ADDR']??'')); }
function fb_token_ok($r){
  $t=(string)$r->get_header('x_fb_token'); $h=(string)get_site_option('fb_token_hash');
  return $t!=='' && $h!=='' && hash_equals($h, hash('sha256',$t));
}

add_action('wp_footer', function(){
  if (!fb_visible()) return;
  $ts=fb_ts_keys(); $T='fb_t';
  $types=['problem'=>'Problem','suggestion'=>'Suggestion','wrong_info'=>'Wrong info','other'=>'Other'];
  ?>
<style>
#fb-btn{position:fixed;left:12px;bottom:12px;z-index:9990;background:#1f3b57;color:#fff;border:0;border-radius:20px;padding:8px 14px;font:600 13px/1.2 system-ui,sans-serif;box-shadow:0 2px 8px rgba(0,0,0,.25);cursor:pointer;opacity:.9}
#fb-btn:hover{opacity:1}
#fb-foot{text-align:center;font:13px system-ui,sans-serif;padding:8px 0 56px}
#fb-foot a{color:inherit;text-decoration:underline;cursor:pointer}
#fb-dlg{border:0;border-radius:12px;padding:0;width:min(440px,94vw);max-height:90vh;box-shadow:0 10px 40px rgba(0,0,0,.35)}
#fb-dlg::backdrop{background:rgba(0,0,0,.45)}
#fb-dlg form{padding:18px;font:15px/1.4 system-ui,sans-serif;color:#222;display:grid;gap:10px}
#fb-dlg h2{margin:0;font-size:18px}
#fb-dlg select,#fb-dlg textarea,#fb-dlg input[type=email]{width:100%;box-sizing:border-box;padding:9px;border:1px solid #bbb;border-radius:8px;font:inherit}
#fb-dlg textarea{min-height:110px}
#fb-dlg .fb-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
#fb-dlg .fb-row{display:flex;gap:8px;justify-content:flex-end}
#fb-dlg button{padding:9px 16px;border-radius:8px;border:1px solid #1f3b57;font:600 14px system-ui;cursor:pointer}
#fb-dlg .fb-send{background:#1f3b57;color:#fff}
#fb-dlg .fb-cancel{background:#fff;color:#1f3b57}
#fb-dlg small{color:#666}
#fb-msg{font-weight:600}
#fb-msg.fb-err{color:#b00020}
#fb-done{padding:26px 18px;font:15px/1.5 system-ui,sans-serif;color:#222;text-align:center;display:grid;gap:12px}
#fb-done[hidden],#fb-dlg form[hidden]{display:none!important}
#fb-done .fb-ok{font-size:19px;font-weight:700;color:#1b6e2e}
#fb-done button{justify-self:center;padding:9px 22px;border-radius:8px;border:1px solid #1f3b57;background:#1f3b57;color:#fff;font:600 14px system-ui;cursor:pointer}
@media print{#fb-btn,#fb-foot{display:none}}
</style>
<div id="fb-foot"><a role="button" tabindex="0" data-fb-open><?php echo esc_html($T('Report a problem or suggestion')); ?></a></div>
<button id="fb-btn" type="button" data-fb-open aria-haspopup="dialog">💬 <?php echo esc_html($T('Feedback')); ?></button>
<dialog id="fb-dlg" aria-labelledby="fb-h"><form id="fb-form" data-no-ts="1" novalidate>
<h2 id="fb-h"><?php echo esc_html($T('Report a problem or suggestion')); ?></h2>
<label><?php echo esc_html($T('Type')); ?><select name="type"><?php foreach($types as $k=>$v) echo '<option value="'.esc_attr($k).'">'.esc_html($T($v)).'</option>'; ?></select></label>
<label><?php echo esc_html($T('Message')); ?><textarea name="message" maxlength="3000" required></textarea></label>
<small><?php echo esc_html($T('Please don\'t include private details like passwords or card numbers.')); ?></small>
<label><?php echo esc_html($T('Your email (optional, only if you want a reply)')); ?><input type="email" name="email" maxlength="190" autocomplete="email"></label>
<div class="fb-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<input type="hidden" name="url"><input type="hidden" name="lang" value="<?php echo esc_attr(fb_lang()); ?>">
<?php if ($ts): ?><div class="cf-turnstile" data-sitekey="<?php echo esc_attr($ts[0]); ?>" data-size="flexible" style="min-height:65px"></div><?php endif; ?>
<div id="fb-msg" role="status" aria-live="polite"></div>
<div class="fb-row"><button type="button" class="fb-cancel"><?php echo esc_html($T('Cancel')); ?></button><button type="submit" class="fb-send"><?php echo esc_html($T('Send')); ?></button></div>
</form><div id="fb-done" hidden role="status" aria-live="polite"><div class="fb-ok"></div><div class="fb-to"></div><button type="button" class="fb-close"><?php echo esc_html($T('Close')); ?></button></div></dialog>
<script>
(function(){var d=document.getElementById('fb-dlg'),f=document.getElementById('fb-form'),m=document.getElementById('fb-msg'),t0=0;
var api=<?php echo wp_json_encode(esc_url_raw(rest_url('fb/v1/submit'))); ?>,nonce=<?php echo wp_json_encode(is_user_logged_in()?wp_create_nonce('wp_rest'):''); ?>;
var L=<?php echo wp_json_encode(['done'=>$T('Thanks, we got your message'),'to'=>$T('We\'ll reply to %s'),'sending'=>$T('Sending…'),'wait'=>$T('Checking you\'re human, please wait…'),'send'=>$T('Send'),'fail'=>$T('Sorry, it didn\'t send. Please check and try again — your message is still here.'),'ok'=>$T('Thank you! Your feedback was received.'),'err'=>$T('Sorry, please try again later.'),'empty'=>$T('Please write a message.')]); ?>;
var D=document.getElementById('fb-done'),sb=f.querySelector('.fb-send'),tm=0;
var SK=<?php echo wp_json_encode($ts?$ts[0]:''); ?>,tb=document.querySelector('#fb-form .cf-turnstile'),wid=null,tok='',tsfail=0,WAIT=15000;
function tsrender(){if(!SK||!tb||wid!==null)return;if(!(window.turnstile&&window.turnstile.render)){tsfail=1;return}try{wid=turnstile.render(tb,{sitekey:SK,size:'flexible',callback:function(t){tok=t;},'expired-callback':function(){tok='';try{turnstile.reset(wid)}catch(e){}},'error-callback':function(){tok='';}})}catch(e){tsfail=1}}
function tsload(){if(!SK||wid!==null)return;if(window.turnstile&&window.turnstile.render){tsrender();return}if(window.__awTsLoad){window.__awTsLoad(function(){tsrender();if(wid===null)tsfail=1});return}if(window.__fbTsBusy)return;window.__fbTsBusy=1;window.__fbTsOn=function(){tsrender();if(wid===null)tsfail=1};var s=document.createElement('script');s.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__fbTsOn';s.async=true;s.onerror=function(){tsfail=1;window.__fbTsOn()};document.head.appendChild(s);setTimeout(function(){if(wid===null)tsfail=1},WAIT)}
function fbL(){var c=document.cookie,m,h=(document.documentElement.getAttribute('lang')||'').trim(),v='';
if(h&&!/^en(\b|-|$)/i.test(h))return h;
if((m=c.match(/(?:^|;\s*)catx_lang=([A-Za-z_-]+)/))&&m[1]!=='en')return m[1];
if((m=c.match(/googtrans=\/[^\/;]*\/([A-Za-z_-]+)/))&&m[1]!=='en')return m[1];
if((m=c.match(/(?:^|;\s*)asl=([A-Za-z_-]+)/))&&m[1]!=='en')return m[1];
try{v=localStorage.getItem('catx_vl_lang')||'';}catch(e){}if(v&&!/^en/i.test(v))return v;
return h||'en';}
function fbSetL(){try{f.elements['lang'].value=fbL();}catch(e){}}
function open(){clearTimeout(tm);fbSetL();m.textContent='';m.className='';D.hidden=true;f.hidden=false;f.url.value=location.href;t0=Date.now();if(d.showModal)d.showModal();else d.setAttribute('open','');tsload();}
function shut(){clearTimeout(tm);if(d.close)d.close();else d.removeAttribute('open');D.hidden=true;f.hidden=false;}
document.querySelectorAll('[data-fb-open]').forEach(function(b){b.addEventListener('click',open);b.addEventListener('keydown',function(e){if(e.key==='Enter')open();});});
f.querySelector('.fb-cancel').onclick=shut;D.querySelector('.fb-close').onclick=shut;
function err(t){m.className='fb-err';m.textContent=t||L.fail;}
function dosend(em){var fd=new FormData(f);fd.append('elapsed',Date.now()-t0);if(!tok&&!fd.get('cf-turnstile-response')&&!fd.get('aw_ts_lazy'))fd.append('aw_ts_lazy','1');var h={};if(nonce)h['X-WP-Nonce']=nonce;
sb.disabled=true;sb.textContent=L.sending;
fetch(api,{method:'POST',body:fd,headers:h,credentials:'same-origin'}).then(function(r){return r.json().catch(function(){return {};}).then(function(j){return [r.ok&&j&&j.ok,j];});}).then(function(x){
 if(x[0]){f.reset();f.hidden=true;D.querySelector('.fb-ok').textContent='✅ '+L.done;D.querySelector('.fb-to').textContent=em?L.to.replace('%s',em):'';D.hidden=false;D.querySelector('.fb-close').focus();tm=setTimeout(shut,5000);}
 else{err(x[1]&&(x[1].code==='fb_empty'||x[1].code==='fb_closed')?x[1].message:L.fail);}
}).catch(function(){err(L.fail);}).finally(function(){sb.disabled=false;sb.textContent=L.send;tok='';if(window.turnstile&&wid!==null)try{turnstile.reset(wid);}catch(e){}});}
f.onsubmit=function(e){e.preventDefault();fbSetL();m.className='';m.textContent='';if(!f.message.value.trim()){err(L.empty);f.message.focus();return;}
var em=(f.email.value||'').trim();tsload();
if(SK&&!tok&&!tsfail){sb.disabled=true;sb.textContent=L.wait;m.textContent=L.wait;var t0w=Date.now();var iv=setInterval(function(){if(tok||tsfail||Date.now()-t0w>WAIT){clearInterval(iv);m.textContent='';sb.disabled=false;sb.textContent=L.send;dosend(em);}},250);return;}
dosend(em);};
})();
</script>
<?php
}, 99);

add_action('rest_api_init', function(){
  register_rest_route('fb/v1','/submit',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($r){
    $is_tok=fb_token_ok($r);
    if (fb_coming_soon() && !fb_cs_public() && !current_user_can('manage_options') && !$is_tok) return new WP_Error('fb_closed','Not available yet.',['status'=>403]);
    if (trim((string)$r['website'])!=='') return ['ok'=>true]; // honeypot: silently drop
    // Too-fast is no longer silently dropped: real messages are saved. Honeypot still drops above.
    $l=fb_norm_lang((string)$r['lang']); $lt=substr($l,0,2);
    $msg=trim(wp_strip_all_tags((string)$r['message']));
    if ($msg===''||mb_strlen($msg)<3) return new WP_Error('fb_empty',fb_t('Please write a message.',$lt),['status'=>400]);
    $msg=mb_substr($msg,0,3000);
    $type=in_array($r['type'],['problem','suggestion','wrong_info','other'],true)?$r['type']:'other';
    $email=sanitize_email((string)$r['email']); if(!is_email($email)) $email='';
    $url=esc_url_raw(mb_substr((string)$r['url'],0,500));
    $home=wp_parse_url(home_url(),PHP_URL_HOST); if($url && wp_parse_url($url,PHP_URL_HOST)!==$home) $url='';
    global $wpdb; $ip=fb_iphash();
    if (!$is_tok){
      $n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".fb_table()." WHERE ip_hash=%s AND created>%s",$ip,gmdate('Y-m-d H:i:s',time()-3600)));
      if ($n>=5) return new WP_Error('fb_rate',fb_t('Sorry, please try again later.',$lt),['status'=>429]);
      if (($ts=fb_ts_keys())){
        $tok=sanitize_text_field(wp_unslash((string)($r['cf-turnstile-response']??'')));
        if ($tok==='' && !empty($r['aw_ts_lazy'])){
          // 2026-12-10: Turnstile loads only when the dialog opens. If the script could not load in this browser the
          // message is still stored (pending review) rather than dead-ended - but only through a limited fallback:
          // at most 2 per IP per hour, the same limit the shared anti-spam check uses. Never unlimited.
          if (function_exists('catx_as_hit') && !catx_as_hit('fb_lazy',2,HOUR_IN_SECONDS)) return new WP_Error('fb_ts',fb_t('Sorry, please try again later.',$lt),['status'=>429]);
        } else {
          $v=wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['timeout'=>8,'body'=>['secret'=>$ts[1],'response'=>$tok]]);
          $j=json_decode(wp_remote_retrieve_body($v),true);
          if (empty($j['success'])) return new WP_Error('fb_ts',fb_t('Sorry, please try again later.',$lt),['status'=>400]);
        }
      }
    }
    $wpdb->insert(fb_table(),['blog_id'=>get_current_blog_id(),'created'=>gmdate('Y-m-d H:i:s'),'type'=>$type,'message'=>$msg,'email'=>$email,'url'=>$url,'lang'=>$l,'ip_hash'=>$ip,'status'=>'new']);
    $fid=(int)$wpdb->insert_id; if($fid) fb_notify($fid,$type,$url,$l,$msg,$email);
    return ['ok'=>true,'id'=>$fid];
  }]);
  register_rest_route('fb/v1','/list',['methods'=>'GET','permission_callback'=>'fb_token_ok','callback'=>function($r){
    global $wpdb; $st=(string)$r['status']; $where='1=1'; $a=[];
    if ($st && $st!=='all'){ $where='status=%s'; $a[]=$st; }
    $lim=min(500,max(1,(int)($r['limit']?:200)));
    $sql="SELECT id,blog_id,created,type,message,email,url,lang,status,updated FROM ".fb_table()." WHERE $where ORDER BY id DESC LIMIT $lim";
    $rows=$a?$wpdb->get_results($wpdb->prepare($sql,$a),ARRAY_A):$wpdb->get_results($sql,ARRAY_A);
    $c=$wpdb->get_results("SELECT status,COUNT(*) n FROM ".fb_table()." GROUP BY status",OBJECT_K);
    return ['site'=>wp_parse_url(network_home_url(),PHP_URL_HOST),'counts'=>array_map(function($x){return (int)$x->n;},$c),'entries'=>$rows];
  }]);
  register_rest_route('fb/v1','/status',['methods'=>'POST','permission_callback'=>'fb_token_ok','callback'=>function($r){
    global $wpdb; $id=(int)$r['id']; $s=(string)$r['status'];
    if ($s==='delete'){ return ['deleted'=>(int)$wpdb->delete(fb_table(),['id'=>$id])]; }
    if (!in_array($s,['new','seen','fixed','declined'],true)) return new WP_Error('fb_bad','bad status',['status'=>400]);
    return ['updated'=>(int)$wpdb->update(fb_table(),['status'=>$s,'updated'=>gmdate('Y-m-d H:i:s')],['id'=>$id])];
  }]);
});

function fb_admin_page(){
  if (!current_user_can('manage_options')) return;
  global $wpdb; $tb=fb_table();
  if (!empty($_POST['fb_id']) && check_admin_referer('fb_status')){
    $s=sanitize_key($_POST['fb_status']);
    if (in_array($s,['new','seen','fixed','declined'],true)) $wpdb->update($tb,['status'=>$s,'updated'=>gmdate('Y-m-d H:i:s')],['id'=>(int)$_POST['fb_id']]);
  }
  $f=sanitize_key($_GET['st']??'');
  $where=is_network_admin()?'1=1':$wpdb->prepare('blog_id=%d',get_current_blog_id());
  if ($f) $where.=$wpdb->prepare(' AND status=%s',$f);
  $rows=$wpdb->get_results("SELECT * FROM $tb WHERE $where ORDER BY id DESC LIMIT 300");
  echo '<div class="wrap"><h1>Visitor feedback</h1><p>Filter: ';
  foreach([''=>'All','new'=>'New','seen'=>'Seen','fixed'=>'Fixed','declined'=>'Declined'] as $k=>$v) echo '<a href="'.esc_url(add_query_arg('st',$k)).'">'.esc_html($v).'</a> | ';
  echo '</p><table class="widefat striped"><thead><tr><th>#</th><th>Date (UTC)</th><th>Type</th><th>Message</th><th>Email</th><th>Page</th><th>Status</th></tr></thead><tbody>';
  if (!$rows) echo '<tr><td colspan="7">No feedback yet.</td></tr>';
  foreach($rows as $x){
    echo '<tr><td>'.(int)$x->id.(is_multisite()?' <small>(blog '.(int)$x->blog_id.')</small>':'').'</td><td>'.esc_html($x->created).'</td><td>'.esc_html($x->type).'</td><td style="max-width:420px;white-space:pre-wrap">'.esc_html($x->message).'</td><td>'.esc_html($x->email).'</td><td>'.($x->url?'<a href="'.esc_url($x->url).'" target="_blank">open</a>':'').'</td><td><form method="post">';
    wp_nonce_field('fb_status');
    echo '<input type="hidden" name="fb_id" value="'.(int)$x->id.'"><select name="fb_status" onchange="this.form.submit()">';
    foreach(['new','seen','fixed','declined'] as $s) echo '<option'.selected($x->status,$s,false).'>'.$s.'</option>';
    echo '</select></form></td></tr>';
  }
  echo '</tbody></table></div>';
}
add_action('admin_menu', function(){
  global $wpdb; $n=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".fb_table()." WHERE status='new' AND blog_id=%d",get_current_blog_id()));
  add_menu_page('Visitor feedback','Feedback'.($n?' <span class="awaiting-mod">'.$n.'</span>':''),'manage_options','fb-feedback','fb_admin_page','dashicons-format-chat',80);
});
add_action('network_admin_menu', function(){ add_menu_page('Visitor feedback','Feedback','manage_network_options','fb-feedback','fb_admin_page','dashicons-format-chat',80); });
