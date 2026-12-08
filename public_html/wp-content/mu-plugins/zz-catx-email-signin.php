<?php
/* Plugin Name: CatX email sign-in link (shared file, 2026-12-03, t4080u). Based on aussiebbq zz-abq-signin.php (ANA-94).
   "Email me a sign-in link": passwordless, one-time token (only a hash is stored), 15 min, rate-limited,
   honeypot + Cloudflare Turnstile (on sites where the shared anti-spam has Turnstile on).
   Staff/admin/editor accounts never get a link. New accounts get a friendly generated name (no real name shown).
   Mail is sent From noreply@<site> with Reply-To support@<site>.
   Undo: delete this file (/root/bk/ux-20261203/UNDO.sh also drops the token table). */
if (!defined('ABSPATH')) exit;

function catx_esi_tbl(){ global $wpdb; return $wpdb->prefix.'catx_magic'; }
function catx_esi_host(){ return preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST))); }
function catx_esi_site(){ return html_entity_decode(get_bloginfo('name'),ENT_QUOTES,'UTF-8') ?: catx_esi_host(); }
function catx_esi_ip(){ $ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? '0'); return preg_replace('/[^0-9a-fA-F:.]/','',(string)$ip); }
function catx_esi_hit($k,$max,$win){ $t='catx_esi_'.md5($k); $n=(int)get_transient($t); if($n>=$max) return false; set_transient($t,$n+1,$win); return true; }
function catx_esi_blocked($u){ return is_super_admin($u->ID) || user_can($u,'manage_options') || user_can($u,'edit_others_posts') || user_can($u,'promote_users') || user_can($u,'edit_posts'); }
function catx_esi_account(){ $u = function_exists('catx_g_account_url') ? catx_g_account_url() : ''; return ($u && strpos($u,'/wp-admin/')===false) ? $u : home_url('/'); }
function catx_esi_req_url($to=''){ return add_query_arg(array_filter(['action'=>'catx_esi_req','redirect_to'=>$to ? rawurlencode($to) : null]), site_url('wp-login.php')); }
function catx_esi_install(){
  if (get_option('catx_esi_dbv')==='1') return;
  global $wpdb; require_once ABSPATH.'wp-admin/includes/upgrade.php';
  dbDelta("CREATE TABLE ".catx_esi_tbl()." (
    token_hash char(64) NOT NULL,
    email varchar(190) NOT NULL,
    redirect_to varchar(255) NOT NULL DEFAULT '',
    exp int(10) unsigned NOT NULL,
    created int(10) unsigned NOT NULL,
    used tinyint(1) NOT NULL DEFAULT 0,
    PRIMARY KEY  (token_hash),
    KEY email (email),
    KEY exp (exp)
  ) ".$wpdb->get_charset_collate().";");
  update_option('catx_esi_dbv','1',false);
}
function catx_esi_name(){
  $a=['Sunny','Happy','Kind','Calm','Bright','Lucky','Friendly','Cheery','Gentle','Golden'];
  $b=['Friend','Visitor','Mate','Neighbour','Explorer','Member'];
  for($i=0;$i<40;$i++){ $n=$a[random_int(0,count($a)-1)].$b[random_int(0,count($b)-1)].random_int(1000,9999);
    if(!username_exists($n) && !get_user_by('slug',sanitize_title($n))) return $n; }
  return 'Member'.random_int(100000,999999);
}
function catx_esi_page($title,$body,$code=200,$ts=false){
  status_header($code); nocache_headers();
  header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex, nofollow'); header('Referrer-Policy: no-referrer');
  $site = catx_esi_site();
  echo '<!doctype html><html lang="'.esc_attr(get_bloginfo('language')).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.esc_html($title.' – '.$site).'</title>'
   .'<style>*{box-sizing:border-box}body{margin:0;background:#f5f6f8;color:#1b1f24;font:17px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}'
   .'header{background:#1f2937;color:#fff;padding:14px 16px;font-weight:800}header a{color:#fff;text-decoration:none}main{max-width:480px;margin:0 auto;padding:18px 16px}'
   .'.card{background:#fff;border:1px solid #e3e6ea;border-radius:18px;padding:20px;box-shadow:0 8px 24px rgba(0,0,0,.05)}h1{font-size:1.35rem;line-height:1.25;margin:0 0 10px}'
   .'label{display:block;font-weight:600;margin:10px 0 6px}input[type=email]{width:100%;min-height:52px;font-size:17px;padding:0 14px;border:1px solid #c9d0d8;border-radius:12px}'
   .'.btn{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;margin-top:14px;border:0;border-radius:999px;background:#0b4f8a;color:#fff;font:700 1.05rem system-ui,sans-serif;text-decoration:none;cursor:pointer}'
   .'.btn.g{background:#fff;color:#1b1f24;border:1px solid #c9d0d8}.m{color:#5b6470;font-size:.92rem}.hp{position:absolute;left:-9999px}</style></head><body>'
   .'<header><a href="'.esc_url(home_url('/')).'">'.esc_html($site).'</a></header><main><div class="card"><h1>'.esc_html($title).'</h1>'.$body.'</div></main>'
   .($ts && function_exists('catx_ts_on') && catx_ts_on() && function_exists('catx_ts_tag') ? catx_ts_tag() : '').'</body></html>';
  exit;
}
function catx_esi_back(){ return '<a class="btn g" href="'.esc_url(wp_login_url()).'">Back to sign in</a>'; }

/* 1. Request page: wp-login.php?action=catx_esi_req (GET shows the form, POST sends the link).
   Lives on wp-login.php so app-style front pages can't hide it. Old /?catx_esi=1 links redirect here. */
add_action('init', function(){
  if (!isset($_GET['catx_esi']) || wp_doing_ajax() || is_admin()) return;
  wp_safe_redirect(catx_esi_req_url((string)($_GET['redirect_to'] ?? ''))); exit;
}, 0);
add_action('login_form_catx_esi_req', function(){
  if (is_user_logged_in()) { wp_safe_redirect(catx_esi_account()); exit; }
  $to = wp_validate_redirect(rawurldecode((string)($_REQUEST['redirect_to'] ?? '')), '');
  if (($_SERVER['REQUEST_METHOD']??'')!=='POST') {
    catx_esi_page('Sign in with your email',
      '<p>We\'ll email you a link. Tap it to sign in. No password needed.</p>'
      .'<form method="post" action="?action=catx_esi_req"><label for="catx-esi-e">Your email address</label>'
      .'<input id="catx-esi-e" type="email" name="email" required autocomplete="email" inputmode="email" maxlength="190">'
      .'<div class="hp" aria-hidden="true"><label>Leave empty<input type="text" name="website2" tabindex="-1" autocomplete="off"></label></div>'
      .'<input type="hidden" name="redirect_to" value="'.esc_attr($to).'"><input type="hidden" name="catx_esi_t" value="'.time().'">'
      .'<button class="btn" type="submit">Email me a sign-in link</button></form>'
      .'<p class="m">New here? The link also creates your free account. Staff accounts please use the normal sign-in.</p>'.catx_esi_back(), 200, true);
  }
  if (function_exists('catx_ts_on') && catx_ts_on() && function_exists('catx_ts_verify') && !catx_ts_verify((string)($_POST['cf-turnstile-response'] ?? '')))
    catx_esi_page('Security check','<p>Please complete the security check (the Cloudflare box) and try again.</p><a class="btn g" href="'.esc_url(catx_esi_req_url($to)).'">Try again</a>',403);
  catx_esi_handle_request($to);
});
function catx_esi_handle_request($to){
  $sent = '<p>If that email address is right, a sign-in link is on its way. It can take a minute or two. Please check your junk folder too.</p><p class="m">The link works once and expires in 15 minutes.</p>'.catx_esi_back();
  if (!empty($_POST['website2'])) catx_esi_page('Check your email',$sent);
  if (isset($_POST['catx_esi_t']) && time()-(int)$_POST['catx_esi_t'] < 2) catx_esi_page('Check your email',$sent);
  $email = strtolower(sanitize_email(wp_unslash((string)($_POST['email']??''))));
  $again = '<a class="btn g" href="'.esc_url(catx_esi_req_url($to)).'">Try again</a>';
  if (!is_email($email) || strlen($email)>190) catx_esi_page('Check the email address','<p>That email address doesn\'t look right. Please try again.</p>'.$again,400);
  if (function_exists('catx_as_disposable') && catx_as_disposable($email)) catx_esi_page('Use a permanent email','<p>Please use a permanent email address.</p>'.$again,400);
  if (!catx_esi_hit('ip|'.catx_esi_ip(),6,900)) catx_esi_page('Too many tries','<p>Too many requests from your network. Please wait 15 minutes and try again.</p>'.catx_esi_back(),429);
  if (!catx_esi_hit('em|'.$email,3,900) || !catx_esi_hit('emd|'.gmdate('Ymd').'|'.$email,8,DAY_IN_SECONDS)) catx_esi_page('Check your email',$sent);
  catx_esi_install(); global $wpdb; $t=catx_esi_tbl(); $now=time();
  $wpdb->query($wpdb->prepare("DELETE FROM $t WHERE exp < %d",$now-86400));
  $u = get_user_by('email',$email);
  if (!$u || !catx_esi_blocked($u)) {
    $tok = bin2hex(random_bytes(32));
    $wpdb->delete($t,['email'=>$email,'used'=>0],['%s','%d']);
    $wpdb->insert($t,['token_hash'=>hash('sha256',$tok),'email'=>$email,'redirect_to'=>substr((string)$to,0,255),'exp'=>$now+900,'created'=>$now,'used'=>0],['%s','%s','%s','%d','%d','%d']);
    $url = add_query_arg(['action'=>'catx_esi','t'=>$tok], site_url('wp-login.php'));
    $site = catx_esi_site(); $h = catx_esi_host();
    $msg = "Hello,\n\nTap the link below to sign in to ".$site.". No password needed:\n\n".$url."\n\n"
         ."This link works once and expires in 15 minutes.\n\nIf you didn't ask for it, just ignore this email. Nothing happens and nobody can get into an account without the link.\n\n".$site."\n".home_url('/')."\n";
    wp_mail($email,'Your '.$site.' sign-in link',$msg,['Content-Type: text/plain; charset=UTF-8','Reply-To: '.$site.' <support@'.$h.'>']);
  }
  catx_esi_page('Check your email',$sent);
}

/* 2. Open the link: wp-login.php?action=catx_esi&t=TOKEN (GET shows a button; POST signs in, so mail scanners can't use the link up) */
add_action('login_form_catx_esi', function(){
  nocache_headers();
  $bad = '<p>This sign-in link has expired or has already been used. Please ask for a new one.</p><a class="btn" href="'.esc_url(catx_esi_req_url()).'">Get a new link</a>';
  $tok = strtolower(preg_replace('/[^a-fA-F0-9]/','',(string)($_REQUEST['t']??'')));
  if (strlen($tok)!==64) catx_esi_page('Link not valid',$bad,400);
  if (!catx_esi_hit('vip|'.catx_esi_ip(),20,900)) catx_esi_page('Too many tries','<p>Please wait a few minutes and try again.</p>',429);
  catx_esi_install(); global $wpdb; $t=catx_esi_tbl(); $h=hash('sha256',$tok); $now=time();
  $row = $wpdb->get_row($wpdb->prepare("SELECT email,redirect_to,exp,used FROM $t WHERE token_hash=%s",$h));
  if (!$row || (int)$row->used || (int)$row->exp < $now) catx_esi_page('Link not valid',$bad,400);
  $site = catx_esi_site();
  if (($_SERVER['REQUEST_METHOD']??'')!=='POST') {
    $e=$row->email; $at=strpos($e,'@'); $mask=substr($e,0,1).str_repeat('*',max(2,min(6,$at-1))).substr($e,$at);
    $legal=''; foreach (['terms'=>'Terms','privacy-policy'=>'Privacy policy','privacy'=>'Privacy policy'] as $s=>$l){ $p=get_page_by_path($s); if($p && $p->post_status==='publish' && strpos($legal,$l)===false) $legal.=($legal?' and ':'').'<a href="'.esc_url(get_permalink($p)).'">'.$l.'</a>'; }
    catx_esi_page('Sign in to '.$site,'<p>Signing in as <b>'.esc_html($mask).'</b></p><form method="post" action="'.esc_url(site_url('wp-login.php?action=catx_esi')).'"><input type="hidden" name="t" value="'.esc_attr($tok).'"><button class="btn" type="submit">Sign me in</button></form>'
      .'<p class="m">New here? This also creates your free account'.($legal ? '. By continuing you agree to the '.$legal : '').', and confirm you are 16 or older.</p>');
  }
  $n = $wpdb->query($wpdb->prepare("UPDATE $t SET used=1 WHERE token_hash=%s AND used=0 AND exp>=%d",$h,$now));
  if ($n!==1) catx_esi_page('Link not valid',$bad,400);
  $email = $row->email; $u = get_user_by('email',$email);
  if ($u) {
    if (catx_esi_blocked($u)) catx_esi_page('Please use your password','<p>Email sign-in links are not available for staff accounts. Please use your password.</p>',403);
  } else {
    $name = catx_esi_name(); $role = get_option('default_role'); if (!$role || in_array($role,['administrator','editor','author','contributor','shop_manager'],true)) $role='subscriber';
    $id = wp_insert_user(['user_login'=>$name,'user_email'=>$email,'user_pass'=>wp_generate_password(32,true,true),'display_name'=>$name,'nickname'=>$name,'role'=>$role]);
    if (is_wp_error($id)) catx_esi_page('Sorry','<p>We couldn\'t create your account just now. Please try again.</p>',500);
    update_user_meta($id,'show_admin_bar_front','false'); $u = get_user_by('id',$id);
  }
  wp_set_current_user($u->ID); wp_set_auth_cookie($u->ID,true,true); do_action('wp_login',$u->user_login,$u);
  $to = $row->redirect_to ? wp_validate_redirect($row->redirect_to, '') : '';
  if (!$to || strpos($to,'wp-login.php')!==false || strpos($to,'/wp-admin')!==false) $to = catx_esi_account();
  wp_safe_redirect($to); exit;
});

/* 3. Show "Email me a sign-in link" next to every Google button (wp-login form and front-end forms) */
function catx_esi_link_html($to=''){
  return '<div class="catx-esi-wrap" style="margin:8px 0;text-align:center"><a class="catx-esi-btn" href="'.esc_url(catx_esi_req_url($to)).'" style="display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border:1px solid #dadce0;border-radius:6px;background:#fff;color:#3c4043;font:500 14px/1 Roboto,Arial,sans-serif;text-decoration:none">✉️ Email me a sign-in link</a></div>';
}
add_action('login_form', function(){ echo catx_esi_link_html(isset($_REQUEST['redirect_to']) ? (string)$_REQUEST['redirect_to'] : ''); }, 11);
add_action('register_form', function(){ echo catx_esi_link_html(); }, 11);
add_action('wp_footer', function(){
  if (is_user_logged_in()) return; $u = esc_url_raw(catx_esi_req_url()); ?>
<script>/*catx-esi*/(function(){var U=<?php echo wp_json_encode($u); ?>;function add(){document.querySelectorAll('.catx-g-wrap').forEach(function(g){if(g.dataset.esi||g.closest('#loginform,#registerform'))return;g.dataset.esi=1;
var d=document.createElement('div');d.className='catx-esi-wrap';d.style.cssText='margin:8px 0;text-align:center';var a=document.createElement('a');a.href=U+'&redirect_to='+encodeURIComponent(location.href);a.textContent='✉️ Email me a sign-in link';
a.style.cssText='display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 16px;border:1px solid #dadce0;border-radius:6px;background:#fff;color:#3c4043;font:500 14px/1 Roboto,Arial,sans-serif;text-decoration:none';d.appendChild(a);g.parentNode.insertBefore(d,g.nextSibling)})}
add();if(window.MutationObserver)new MutationObserver(add).observe(document.body,{childList:true,subtree:true})})();</script>
<?php }, 100);
