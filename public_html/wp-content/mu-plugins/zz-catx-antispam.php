<?php
/* zz-catx-antispam.php - shared anti-spam (reversible: delete this file). Config: CATX_AS_KEEP_COMMENTS */
if(!defined('ABSPATH'))exit;
if(defined('XMLRPC_REQUEST')&&XMLRPC_REQUEST){status_header(403);header('Content-Type: text/plain');echo 'XML-RPC disabled';exit;}
add_filter('xmlrpc_enabled','__return_false');
function catx_as_ip(){$ip=$_SERVER['HTTP_CF_CONNECTING_IP']??($_SERVER['REMOTE_ADDR']??'0');return preg_replace('/[^0-9a-fA-F:.]/','',$ip);}
function catx_as_hit($k,$max,$win){$t='catx_as_'.md5($k.catx_as_ip());$n=(int)get_transient($t);if($n>=$max)return false;set_transient($t,$n+1,$win);return true;}
$catx_keep=defined('CATX_AS_KEEP_COMMENTS')?CATX_AS_KEEP_COMMENTS:in_array(parse_url(home_url(),PHP_URL_HOST),['meow.community','volo.social'],true);
/* 1. Comments / pings */
add_filter('pings_open','__return_false',99);
add_filter('pre_option_default_ping_status',function(){return 'closed';});
add_filter('pre_option_default_pingback_flag',function(){return '0';});
if(!$catx_keep){
 add_filter('comments_open','__return_false',99);
 add_filter('comments_array','__return_empty_array',99);
 add_filter('pre_option_default_comment_status',function(){return 'closed';});
 add_action('init',function(){foreach(get_post_types() as $pt){if(post_type_supports($pt,'comments')){remove_post_type_support($pt,'comments');remove_post_type_support($pt,'trackbacks');}}},100);
 add_action('admin_menu',function(){remove_menu_page('edit-comments.php');},99);
 add_filter('rest_endpoints',function($e){if(!is_user_logged_in()){unset($e['/wp/v2/comments']);}return $e;});
 add_action('init',function(){if(basename($_SERVER['SCRIPT_NAME']??'')==='wp-comments-post.php'){status_header(403);exit('Comments are closed');}});
}else{
 add_filter('pre_option_close_comments_for_old_posts',function(){return '1';});
 add_filter('pre_option_close_comments_days_old',function(){return '30';});
}
/* 2. User enumeration */
add_action('template_redirect',function(){if(!is_user_logged_in()&&(isset($_GET['author'])||is_author())){wp_safe_redirect(home_url('/'),301);exit;}},1);
add_filter('rest_endpoints',function($e){if(!is_user_logged_in()){foreach(array_keys($e) as $k){if(strpos($k,'/wp/v2/users')===0)unset($e[$k]);}}return $e;});
add_filter('oembed_response_data',function($d){unset($d['author_name'],$d['author_url']);return $d;});
add_filter('wp_sitemaps_add_provider',function($p,$n){return $n==='users'?false:$p;},10,2);
/* 3. Login lockout: 5 fails / 15 min per IP */
add_filter('authenticate',function($u,$name){if($name!==''&&(int)get_transient('catx_as_lf_'.md5(catx_as_ip()))>=5)return new WP_Error('locked','Too many failed logins. Please try again in 15 minutes.');return $u;},5,2);
add_action('wp_login_failed',function(){$t='catx_as_lf_'.md5(catx_as_ip());set_transient($t,(int)get_transient($t)+1,15*MINUTE_IN_SECONDS);});
add_filter('login_errors',function($e){return (strpos($e,'Too many')!==false)?$e:'Login failed. Please check your details.';});
/* 4. Disposable email list */
function catx_as_disposable($email){$d=strtolower(substr(strrchr((string)$email,'@'),1));if(!$d)return false;
 $bad=['mailinator.com','guerrillamail.com','guerrillamail.net','sharklasers.com','10minutemail.com','tempmail.com','temp-mail.org','yopmail.com','trashmail.com','getnada.com','dispostable.com','maildrop.cc','throwawaymail.com','fakeinbox.com','mintemail.com','mohmal.com','emailondeck.com','tempail.com','spamgourmet.com','mailnesia.com','tempr.email','discard.email','33mail.com','grr.la','mytemp.email','moakt.com','burnermail.io','emailfake.com','tempmailo.com','minuteinbox.com','spambox.us','mailcatch.com','inboxkitten.com','1secmail.com','tmpmail.org','getairmail.com'];
 foreach($bad as $b){if($d===$b||substr($d,-strlen($b)-1)==='.'.$b)return true;}return false;}
/* 5. Registration: honeypot + min fill time + disposable */
add_action('register_form',function(){echo '<p style="position:absolute;left:-9999px" aria-hidden="true"><label>Leave empty<input type="text" name="catx_hp" tabindex="-1" autocomplete="off"></label></p><input type="hidden" name="catx_ts" value="'.time().'">';});
add_filter('registration_errors',function($err,$login,$email){
 if(!empty($_POST['catx_hp']))$err->add('spam','Registration failed.');
 if(isset($_POST['catx_ts'])&&time()-(int)$_POST['catx_ts']<3)$err->add('spam','Please take a moment and try again.');
 if(catx_as_disposable($email))$err->add('disposable','Please use a permanent email address.');
 if(!catx_as_hit('reg',5,HOUR_IN_SECONDS))$err->add('rate','Too many sign-ups from your network. Try later.');
 return $err;},10,3);
/* 6. All front-end guest forms: JS-injected honeypot + time, checked only when marker present */
add_action('wp_footer',function(){if(is_user_logged_in())return;?>
<script>(function(){var t0=Date.now(),t=Math.floor(t0/1000);function up(){document.querySelectorAll('input[name=catx_el]').forEach(function(i){i.value=Date.now()-t0})}document.querySelectorAll('form').forEach(function(f){if((f.method||'').toLowerCase()!=='post'||f.querySelector('[name=catx_hp]'))return;var h=document.createElement('div');h.style.cssText='position:absolute;left:-9999px';h.setAttribute('aria-hidden','true');h.innerHTML='<input type="text" name="catx_hp" tabindex="-1" autocomplete="off"><input type="hidden" name="catx_ts" value="'+t+'"><input type="hidden" name="catx_el" value="0">';f.appendChild(h);});up();setInterval(up,500);['click','submit'].forEach(function(e){document.addEventListener(e,up,true)});})();</script>
<?php },99);
add_action('init',function(){
 if(function_exists('aw_app_tester_request') && aw_app_tester_request()) return; /* apptester-extras-20261118: verified tester header + worker IP only */
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||is_user_logged_in()||is_admin()&&!wp_doing_ajax())return;
 $uri=$_SERVER['REQUEST_URI']??'';if(strpos($uri,'/wp-json/catx')!==false||strpos($uri,'wp-login.php')!==false||strpos($uri,'wp-cron.php')!==false)return;
 if(isset($_POST['catx_hp'])){$catx_fast=false;if(isset($_POST['catx_el'])&&is_numeric($_POST['catx_el'])&&(int)$_POST['catx_el']>0){$catx_fast=((int)$_POST['catx_el']<3000);}elseif(isset($_POST['catx_ts'])){$catx_d=time()-(int)$_POST['catx_ts'];$catx_fast=($catx_d>=0&&$catx_d<3);} /* forms-audit-20261203: time is measured in the browser (no clock mix-up); old cached pages: ignore a phone clock that is ahead */
 if($_POST['catx_hp']!==''||$catx_fast){status_header(403);exit('Sorry, that looked like spam. Please go back and try again.');}}
 $em=$_POST['email']??($_POST['user_email']??'');if($em&&catx_as_disposable($em)){status_header(403);exit('Please use a permanent email address.');}
 if(strpos($uri,'/wp-json/')===false&&!catx_as_hit('post',40,10*MINUTE_IN_SECONDS)){status_header(429);exit('Too many submissions. Please wait a few minutes.');}
},1);

/* 7. Cloudflare Turnstile on guest sign-up / submit forms (t1124). Undo: /root/bk/antispam-20261031/UNDO.sh */
function catx_ts_on(){static $on=null;if($on!==null)return $on;
 $h=preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST)));
 $on=in_array($h,['kumbivo.com','groopza.com','aussieplatform.app','aussiebbq.app','australiaweb.net','localaus.xyz','reiki.cn','ourfaith.app','opencare.help','meow.community'],true);
 if($on&&!defined('CATX_TS_SECRET')){$f=dirname(ABSPATH).'/private/catx-turnstile.php';if(@is_readable($f))include_once $f;}
 if($on&&!defined('CATX_TS_SECRET')){catx_ts_log('secret file missing, Turnstile off');$on=false;}return $on;}
function catx_ts_log($m){$l=dirname(ABSPATH).'/private/catx-turnstile.log';$s=gmdate('c').' '.$m.' '.($_SERVER['REQUEST_URI']??'')."\n";if(!@file_put_contents($l,$s,FILE_APPEND|LOCK_EX))error_log('[catx-ts] '.$s);}
function catx_ts_verify($t,$ip=''){ if (function_exists('aw_app_tester_request') && aw_app_tester_request()) return true;$t=(string)$t;if($t===''||strlen($t)>2048)return false;
 $r=wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['timeout'=>8,'body'=>['secret'=>CATX_TS_SECRET,'response'=>$t,'remoteip'=>$ip?:catx_as_ip()]]);
 $c=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
 if($c===0||$c>=500){catx_ts_log('siteverify unreachable ('.(is_wp_error($r)?$r->get_error_message():$c).'), allowed');return true;}
 $j=json_decode(wp_remote_retrieve_body($r),true);return !empty($j['success']);}
function catx_ts_msg(){return 'Please complete the security check (the Cloudflare box) and try again.';}
function catx_ts_tag(){static $done=0;if($done++)return '';return "\n<script>/*catx-ts*/".<<<'CATXJS'
(function(){if(window.__catxTs)return;window.__catxTs=1;
/* 2026-12-10: load Cloudflare Turnstile only when a form needs it. NO api.js is fetched on page
   load any more; the shared loader window.__awTsLoad is reused by zz-feedback, zz-catx-phone,
   listing-claim and zz-report-problem so the script is fetched at most ONCE per page. Server-side
   checks (siteverify, secrets, protected routes, reject/pending rules) are UNCHANGED. A send pressed
   before the widget is ready waits (up to 15s) instead of being rejected, and nothing typed is lost. */
var K='0x4AAAAAAFt4OtaypCFqy32V',W=[],last=null,WAIT=15000;
window.__awTsLoad=window.__awTsLoad||function(cb){
 var Q=window.__awTsQ=window.__awTsQ||[];function fire(){var q=window.__awTsQ||[];window.__awTsQ=[];for(var i=0;i<q.length;i++){try{q[i]()}catch(e){}}}
 if(window.turnstile&&window.turnstile.render){if(cb)try{cb()}catch(e){}return}
 if(window.__awTsFail){if(cb)try{cb()}catch(e){}return}
 if(typeof cb==='function')Q.push(cb);
 if(window.__awTsBusy)return;window.__awTsBusy=1;window.__awTsOn=fire;
 var s=document.createElement('script');s.src='https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=__awTsOn';s.async=true;s.onerror=function(){window.__awTsFail=1;fire()};
 document.head.appendChild(s);setTimeout(function(){if(!(window.turnstile&&window.turnstile.render)){window.__awTsFail=1;fire()}},WAIT);};
var PROT=/\/wp-json\/(fb\/v1\/submit|dg\/v1\/join)|rest_route=%?2?F?\/?(fb\/v1\/submit|dg\/v1\/join)|\/api\/x\.php\?r=(suggest|register|feedback)(&|$)/;
function want(f){if(f.__ts||f.hasAttribute('data-no-ts')||f.getAttribute('role')==='search')return false;
 var m=(f.getAttribute('method')||'').toLowerCase(),a=f.getAttribute('action')||'',id=f.id||'';
 if(m==='get'||/search/i.test(f.className+' '+id)||/login/i.test(id))return false;
 if(/wp-login\.php/.test(a)&&!/action=register/.test(a))return false;
 var LP=/^\/(login|log-in|sign-in|signin)(\/|$)/i,ap='';try{ap=new URL(a||location.href,location.href).pathname}catch(e){}if(LP.test(ap))return false;
 if(m==='post'||m==='dialog'||/^(fb-form|dg-f|sugf|regf)$/.test(id))return true;return false}
function box(f){var d=f.querySelector('.catx-ts');if(d)return d;d=document.createElement('div');d.className='catx-ts';d.style.cssText='margin:8px 0;min-height:65px';
 var b=f.querySelector('button[type=submit],input[type=submit],button:not([type])'),p=b;while(p&&p.parentNode!==f)p=p.parentNode;
 if(p)f.insertBefore(d,p);else f.appendChild(d);return d}
function tsgo(f){if(!(window.turnstile&&window.turnstile.render))return;var d=f.querySelector('.catx-ts');if(!d||d.__tsDone)return;d.__tsDone=1;
 try{var o={id:null};o.id=turnstile.render(d,{sitekey:K,callback:function(){last=o},'expired-callback':function(){try{turnstile.reset(o.id)}catch(e){}}});W.push(o)}catch(e){}}
function warm(f){box(f);window.__awTsLoad(function(){tsgo(f)})}
function tok(){var c=[];if(last)c.push(last);for(var i=W.length-1;i>=0;i--)c.push(W[i]);
 for(var j=0;j<c.length;j++){try{var t=turnstile.getResponse(c[j].id);if(t)return{t:t,id:c[j].id}}catch(e){}}return null}
function add(f){if(!want(f))return;f.__ts=1;box(f);['focusin','pointerdown','click','keydown','touchstart'].forEach(function(ev){f.addEventListener(ev,function(){warm(f)},{passive:true})})}
function lazy(f){if(f&&!f.querySelector('input[name=aw_ts_lazy]')){var i=document.createElement('input');i.type='hidden';i.name='aw_ts_lazy';i.value='1';f.appendChild(i)}}
/* native (non-fetch) forms: if Send is pressed before the token is ready, wait for it instead of rejecting */
document.addEventListener('submit',function(e){var f=e.target;if(!f||f.tagName!=='FORM'||!f.__ts)return;
 if(f.__tsGo||f.__tsWait||f.hasAttribute('data-awts-fetch')||tok())return;
 if(window.__awTsFail){lazy(f);return} /* Turnstile could not load here: send anyway so the server saves it for review (never a dead end) */
 e.preventDefault();e.stopPropagation();f.__tsWait=1;
 var b=f.querySelector('button[type=submit],input[type=submit],button:not([type])');
 var m=document.createElement('p');m.className='catx-ts-wait';m.setAttribute('role','status');m.style.cssText='margin:6px 0;font:13px/1.4 system-ui,sans-serif;color:#555';m.textContent="Checking you're human, please wait…";
 if(b&&b.parentNode)b.parentNode.insertBefore(m,b.nextSibling);else f.appendChild(m);
 if(b)b.disabled=true;warm(f);var t0=Date.now();
 var iv=setInterval(function(){var t=tok();if(t||Date.now()-t0>WAIT){clearInterval(iv);f.__tsWait=0;
  if(b)b.disabled=false;if(m.parentNode)m.parentNode.removeChild(m);if(!t)lazy(f);f.__tsGo=1;if(f.requestSubmit)f.requestSubmit();else f.submit()}},250);},true);
function scan(r){if(!r||!r.querySelectorAll)return;if(r.tagName==='FORM')add(r);r.querySelectorAll('form').forEach(add)}
function hdr(o,t){o=Object.assign({},o||{});var h=new Headers(o.headers||{});h.set('X-CATX-TS',t);o.headers=h;return o}
function selfTok(o){try{var b=o&&o.body;if(!b||typeof FormData==='undefined'||!(b instanceof FormData))return false;var v=b.get('cf-turnstile-response');if(v&&(''+v).length>=8)return true;return !!b.get('aw_ts_lazy')}catch(e){return false}}
var of=window.fetch;if(of)window.fetch=function(u,o){try{var url=typeof u==='string'?u:(u&&u.url)||'',m=((o&&o.method)||(u&&u.method)||'GET').toUpperCase();
 if(m==='POST'&&PROT.test(url)){if(selfTok(o))return of.apply(this,arguments);var self=this,t=tok(),pr;
  if(t){pr=of.call(self,u,hdr(o,t));pr.then(function(){},function(){}).then(function(){try{turnstile.reset(t.id)}catch(e){}});return pr}
  document.querySelectorAll('form').forEach(function(f){if(want(f))warm(f)});
  return new Promise(function(res){var s0=self,t0=Date.now();var iv=setInterval(function(){var t2=tok();
   if(t2){clearInterval(iv);var p2=of.call(s0,u,hdr(o,t2));p2.then(function(){},function(){}).then(function(){try{turnstile.reset(t2.id)}catch(e){}});res(p2)}
   else if(Date.now()-t0>WAIT){clearInterval(iv);res(of.call(s0,u,o))}},250)})}}catch(e){}return of.apply(this,arguments)};
function start(){scan(document);if(window.MutationObserver)new MutationObserver(function(ms){ms.forEach(function(m){m.addedNodes.forEach(function(n){if(n.nodeType===1)scan(n)})})}).observe(document.documentElement,{childList:true,subtree:true})}
document.addEventListener('wpcf7submit',function(e){try{e.target.querySelectorAll('.catx-ts').forEach(function(d){turnstile.reset(d)})}catch(x){}},false);
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start);else start()})();
CATXJS
."</script>\n";}
function catx_ts_js(){echo catx_ts_tag();}
add_action('template_redirect',function(){if(!catx_ts_on()||is_user_logged_in()||is_admin()||is_feed()||wp_doing_ajax())return;
 ob_start(function($h){if(stripos($h,'</body>')===false||strpos($h,'/*catx-ts*/')!==false||stripos(substr($h,0,600),'<html')===false&&stripos(substr($h,0,600),'<!doctype')===false)return $h;
  $j=catx_ts_tag();$p=strripos($h,'</body>');return substr($h,0,$p).$j.substr($h,$p);});},0);
add_action('login_footer',function(){if(catx_ts_on()&&(($_GET['action']??'')==='register'))catx_ts_js();},100);
/* Also print the widget in wp_footer: /forgot-password/ is often served by a stub that never runs template_redirect, so the output-buffer injection never fires. */
add_action('wp_footer',function(){if(catx_ts_on()&&!is_user_logged_in())catx_ts_js();},100);
add_action('register_form',function(){if(catx_ts_on())echo '<div class="catx-ts-reg"></div>';},99);
add_filter('registration_errors',function($err){if(catx_ts_on()&&!catx_ts_verify($_POST['cf-turnstile-response']??''))$err->add('catx_ts',catx_ts_msg());return $err;},20);
/* Guest form POSTs to normal pages and admin-post.php. Not wp-login (admins), REST, AJAX, cron, XML-RPC or Google sign-in. */
add_action('init',function(){
 if(($_SERVER['REQUEST_METHOD']??'')!=='POST'||is_user_logged_in()||!catx_ts_on())return;
 $uri=$_SERVER['REQUEST_URI']??'';$sn=basename($_SERVER['SCRIPT_NAME']??'');
 if(strpos($uri,'/wp-json/')!==false||isset($_GET['rest_route'])||preg_match('/google|oauth/i',$uri))return;
 if(in_array($sn,['wp-login.php','wp-cron.php','admin-ajax.php','xmlrpc.php','wp-signup.php','wp-activate.php'],true))return;
 if(strpos($uri,'/wp-admin/')!==false&&$sn!=='admin-post.php')return;
 if(preg_match('#^/(login|log-in|sign-in|signin)(/|$)#i',(string)parse_url($uri,PHP_URL_PATH)))return; /* member login pages: not in scope */
 if(catx_ts_verify($_POST['cf-turnstile-response']??($_SERVER['HTTP_X_CATX_TS']??'')))return;
 /* 2026-12-10: Turnstile is now loaded only when a form needs it. If the script could not load in this browser
    (blocked / offline) the visitor is not dead-ended: allow a couple per IP per hour, exactly like Report-a-problem.
    Honeypots, browser fill-time, disposable-email and rate limits above still apply. */
 if(!empty($_POST['aw_ts_lazy'])&&catx_as_hit('tslazy',2,HOUR_IN_SECONDS)){catx_ts_log('lazy fallback (script blocked), allowed');return;}
 status_header(403);nocache_headers();header('Content-Type: text/html; charset=utf-8');
 echo '<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><title>Security check</title><p style="font:16px sans-serif;max-width:32em;margin:3em auto">'.esc_html(catx_ts_msg()).' <a href="javascript:history.back()">Go back</a></p>';exit;
},0);
/* App REST routes that are guest submit/sign-up forms */
add_filter('rest_pre_dispatch',function($res,$srv,$req){
 if($res!==null||$req->get_method()!=='POST'||is_user_logged_in()||!catx_ts_on())return $res;
 if(!preg_match('#^/(fb/v1/submit|dg/v1/join|abq/v1/(suggest|register|feedback)|contact-form-7/v1/contact-forms/\d+/feedback)$#',$req->get_route()))return $res;
 $ip=preg_replace('/[^0-9a-fA-F:.]/','',(string)$req->get_header('x_abq_ip'));
 if(catx_ts_verify((string)($req->get_header('x_catx_ts')?:$req->get_param('cf-turnstile-response')),$ip))return $res;
 /* 2026-12-10: same no-dead-end rule as the native-form gate above (Turnstile script blocked / offline). */
 if(!empty($req->get_param('aw_ts_lazy'))&&catx_as_hit('tslazy',2,HOUR_IN_SECONDS)){catx_ts_log('lazy fallback (script blocked), allowed');return $res;}
 return new WP_Error('catx_ts',catx_ts_msg(),['status'=>403]);},5,3);
