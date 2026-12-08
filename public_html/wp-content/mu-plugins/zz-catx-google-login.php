<?php
/* Plugin Name: CatX Google Sign-in (mu). Undo: delete this file. */
if (!defined('ABSPATH')) exit;
const CATX_G_CID = '261651324013-jti2o5gvnt8jpuf5s5fkknur3q8tvnl2.apps.googleusercontent.com';
function catx_g_redirect_uri(){ return home_url('/wp-json/catx/v1/google-callback'); }
function catx_g_start_url($to=''){ return add_query_arg('redirect_to', rawurlencode($to ?: home_url('/')), home_url('/wp-json/catx/v1/google-start')); }
function catx_g_safe($to){ $to = wp_validate_redirect($to, home_url('/')); return $to ?: home_url('/'); }
function catx_g_fail($m){ wp_safe_redirect(add_query_arg('catx_g_err', rawurlencode($m), wp_login_url())); exit; }
function catx_g_blocked($u){ return is_super_admin($u->ID) || user_can($u,'manage_options') || user_can($u,'edit_others_posts') || user_can($u,'promote_users'); }

add_action('rest_api_init', function(){
  register_rest_route('catx/v1','/google-start',['methods'=>'GET','permission_callback'=>'__return_true','callback'=>function($r){
    $state = wp_generate_password(32,false); $nonce = wp_generate_password(32,false);
    set_transient('catx_g_'.$state, ['n'=>$nonce,'to'=>catx_g_safe((string)$r->get_param('redirect_to'))], 600);
    setcookie('catx_g_state', $state, ['expires'=>time()+600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    $url = 'https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query(['client_id'=>CATX_G_CID,'redirect_uri'=>catx_g_redirect_uri(),'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'nonce'=>$nonce,'prompt'=>'select_account']);
    nocache_headers(); header('Location: '.$url, true, 302); exit;
  }]);
  register_rest_route('catx/v1','/google-callback',['methods'=>'GET','permission_callback'=>'__return_true','callback'=>function($r){
    nocache_headers();
    $state = (string)$r->get_param('state'); $ck = $_COOKIE['catx_g_state'] ?? '';
    if (!$state || !hash_equals($ck, $state)) catx_g_fail('state');
    $st = get_transient('catx_g_'.$state); delete_transient('catx_g_'.$state);
    setcookie('catx_g_state','',['expires'=>1,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
    if (!$st) catx_g_fail('expired');
    if ($r->get_param('error') || !$r->get_param('code')) catx_g_fail('cancelled');
    $sec = get_option('catx_google_client_secret'); if (!$sec) catx_g_fail('config');
    $tok = wp_remote_post('https://oauth2.googleapis.com/token',['timeout'=>15,'body'=>['code'=>(string)$r->get_param('code'),'client_id'=>CATX_G_CID,'client_secret'=>$sec,'redirect_uri'=>catx_g_redirect_uri(),'grant_type'=>'authorization_code']]);
    $tj = json_decode(wp_remote_retrieve_body($tok), true);
    if (empty($tj['id_token'])) catx_g_fail('token');
    $ti = json_decode(wp_remote_retrieve_body(wp_remote_get('https://oauth2.googleapis.com/tokeninfo?id_token='.rawurlencode($tj['id_token']),['timeout'=>15])), true);
    if (!is_array($ti) || ($ti['aud']??'')!==CATX_G_CID || !in_array($ti['iss']??'',['accounts.google.com','https://accounts.google.com'],true)
      || (int)($ti['exp']??0) < time() || !hash_equals($st['n'], (string)($ti['nonce']??'')) || ($ti['email_verified']??'')!=='true' || !is_email($ti['email']??'')) catx_g_fail('verify');
    $email = sanitize_email($ti['email']); $sub = (string)$ti['sub'];
    $found = get_users(['meta_key'=>'catx_google_sub','meta_value'=>$sub,'number'=>1]);
    $u = $found ? $found[0] : get_user_by('email', $email);
    if ($u) {
      if (catx_g_blocked($u)) catx_g_fail('admin');
      if (!get_user_meta($u->ID,'catx_google_sub',true)) update_user_meta($u->ID,'catx_google_sub',$sub);
    } else {
      $base = sanitize_user(strstr($email,'@',true), true) ?: 'user'; $login = $base; $i = 1;
      while (username_exists($login)) $login = $base.(++$i);
      $id = wp_insert_user(['user_login'=>$login,'user_email'=>$email,'user_pass'=>wp_generate_password(32,true,true),
        'display_name'=>sanitize_text_field($ti['name'] ?? $login),'first_name'=>sanitize_text_field($ti['given_name']??''),'last_name'=>sanitize_text_field($ti['family_name']??''),
        'role'=>(get_option('default_role') && !in_array(get_option('default_role'),['administrator','editor'],true)) ? get_option('default_role') : 'subscriber']);
      if (is_wp_error($id)) catx_g_fail('create');
      update_user_meta($id,'catx_google_sub',$sub); $u = get_user_by('id',$id);
    }
    wp_set_current_user($u->ID); wp_set_auth_cookie($u->ID, true, true); do_action('wp_login', $u->user_login, $u);
    $to = $st['to']; if (strpos($to,'wp-login.php')!==false || strpos($to,'/wp-admin')!==false && !user_can($u,'edit_posts')) $to = home_url('/');
    wp_safe_redirect($to); exit;
  }]);
});

function catx_g_button_html($to=''){
  return '<div class="catx-g-wrap" style="margin:12px 0;text-align:center"><a class="catx-g-btn" href="'.esc_url(catx_g_start_url($to)).'" style="display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border:1px solid #dadce0;border-radius:6px;background:#fff;color:#3c4043;font:500 14px/1 Roboto,Arial,sans-serif;text-decoration:none"><svg width="18" height="18" viewBox="0 0 48 48"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.7 13.3l7.9 6.2C12.5 13.6 17.8 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.7 6c4.5-4.2 6.9-10.3 6.9-17.7z"/><path fill="#FBBC05" d="M10.6 28.5c-.5-1.4-.8-3-.8-4.5s.3-3.1.8-4.5l-7.9-6.2C1 16.6 0 20.2 0 24s1 7.4 2.7 10.7l7.9-6.2z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.7-6c-2.1 1.4-4.9 2.3-8.2 2.3-6.2 0-11.5-4.2-13.4-9.9l-7.9 6.2C6.6 42.6 14.6 48 24 48z"/></svg>Sign in with Google</a></div>';
}
add_shortcode('catx_google_login', function(){ return is_user_logged_in() ? '' : catx_g_button_html(); });
add_action('login_form', function(){ echo catx_g_button_html(isset($_REQUEST['redirect_to']) ? (string)$_REQUEST['redirect_to'] : ''); });
add_action('register_form', function(){ echo catx_g_button_html(); });
add_filter('login_message', function($m){
  $e = isset($_GET['catx_g_err']) ? sanitize_key($_GET['catx_g_err']) : ''; if (!$e) return $m;
  $t = $e==='admin' ? 'Google sign-in is not available for staff/admin accounts. Please use your password.' : 'Google sign-in did not complete ('.$e.'). Please try again.';
  return $m.'<div id="login_error">'.esc_html($t).'</div>';
});
/* Front-end: add button under any login/register form with a password field (Directorist, community apps, custom pages). */
add_action('wp_footer', function(){
  if (is_user_logged_in()) return;
  $start = esc_url_raw(home_url('/wp-json/catx/v1/google-start'));
  $tpl = catx_g_button_html('__TO__'); ?>
<script>(function(){var T=<?php echo wp_json_encode($tpl); ?>,S=<?php echo wp_json_encode($start); ?>;
function add(){document.querySelectorAll('input[type=password]').forEach(function(p){var f=p.closest('form')||p.parentElement&&p.parentElement.parentElement;if(!f||f.dataset.catxG||f.closest('.catx-g-wrap'))return;
if(f.querySelector('[name=new_password],[name=pass1],[name=current_password]')&&!f.querySelector('[name=log],[name=username],[name=email],[type=email]'))return;
f.dataset.catxG=1;var d=document.createElement('div');d.innerHTML=T.replace(/__TO__/g,'');var a=d.querySelector('a');a.href=S+'?redirect_to='+encodeURIComponent(location.href);f.appendChild(d.firstChild);});}
add();new MutationObserver(add).observe(document.body,{childList:true,subtree:true});})();</script>
<?php }, 99);

/* ---- v2 (t856): visible signed-in state. Undo: restore .bak-t856 ---- */
function catx_g_account_url(){
  foreach (['my-account','account','profile','dashboard'] as $s){ $p = get_page_by_path($s); if ($p && $p->post_status==='publish') return get_permalink($p); }
  return admin_url('profile.php');
}
add_action('wp_login', function($login, $u){
  $n = $u->display_name ?: $u->user_login;
  setcookie('catx_g_hi', rawurlencode(mb_substr($n,0,40)), ['expires'=>time()+120,'path'=>'/','secure'=>true,'httponly'=>false,'samesite'=>'Lax']);
}, 10, 2);
add_action('send_headers', function(){ if (is_user_logged_in()) { nocache_headers(); header('Cache-Control: private, no-store, max-age=0', true); } });
function catx_g_me_out(){
  if (!is_user_logged_in() || is_admin_bar_showing() || !empty($GLOBALS['catx_g_me_done'])) return; $GLOBALS['catx_g_me_done']=1;
  $u = wp_get_current_user(); $n = $u->display_name ?: $u->user_login;
  $here = (is_ssl()?'https://':'http://').$_SERVER['HTTP_HOST'].strtok($_SERVER['REQUEST_URI'],'?');
  $d = ['n'=>$n,'i'=>mb_strtoupper(mb_substr($n,0,1)),'acc'=>catx_g_account_url(),'out'=>wp_logout_url(home_url('/'))]; ?>
<style id="catx-g-me-css">#catx-g-me{display:flex;align-items:center;gap:8px;justify-content:flex-end;flex-wrap:wrap;background:#0f172a;color:#fff;font:600 13px/1.3 system-ui,sans-serif;padding:6px 12px;position:relative;z-index:99996}
#catx-g-me .av{width:24px;height:24px;border-radius:50%;background:#22c55e;color:#04210f;display:inline-flex;align-items:center;justify-content:center;font-weight:800}
#catx-g-me .nm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}#catx-g-me a{color:#fff!important;text-decoration:none;background:rgba(255,255,255,.14);border-radius:999px;padding:4px 10px}
#catx-g-toast{position:fixed;left:50%;top:14px;transform:translateX(-50%);z-index:100000;background:#16a34a;color:#fff;font:600 15px/1.3 system-ui,sans-serif;padding:10px 16px;border-radius:12px;box-shadow:0 8px 24px rgba(0,0,0,.25);max-width:90vw;transition:opacity .4s}</style>
<script>(function(){var D=<?php echo wp_json_encode($d); ?>,d=document;
var b=d.createElement('div');b.id='catx-g-me';b.setAttribute('role','status');
b.innerHTML='<span class="av"></span><span class="nm"></span><a class="acc"></a><a class="out"></a>';
b.querySelector('.av').textContent=D.i;b.querySelector('.nm').textContent='Signed in as '+D.n;
var a=b.querySelector('.acc');a.href=D.acc;a.textContent='My account';var o=b.querySelector('.out');o.href=D.out;o.textContent='Sign out';
d.body.insertBefore(b,d.body.firstChild);
var m=d.cookie.match(/(?:^|; )catx_g_hi=([^;]*)/);if(m){d.cookie='catx_g_hi=; Max-Age=0; path=/; secure; samesite=Lax';
var t=d.createElement('div');t.id='catx-g-toast';t.setAttribute('role','alert');t.textContent='Signed in as '+decodeURIComponent(m[1])+' ✓';d.body.appendChild(t);
setTimeout(function(){t.style.opacity='0';setTimeout(function(){t.remove()},500)},4000);}})();</script>
<?php }
add_action('wp_footer','catx_g_me_out',98);
/* custom page shells that skip wp_footer */
add_action('template_redirect', function(){
  if (!is_user_logged_in() || is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) return;
  ob_start(); catx_g_me_out(); $x = ob_get_clean(); $GLOBALS['catx_g_me_done']=0;
  ob_start(function($h) use ($x){ if (!empty($GLOBALS['catx_g_me_done']) || ($p = strripos($h,'</body>'))===false || strpos($h,'id="catx-g-me-css"')!==false) return $h;
    return substr_replace($h, $x, $p, 0); });
}, 0);
