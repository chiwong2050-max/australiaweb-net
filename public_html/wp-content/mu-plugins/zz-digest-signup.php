<?php
/* P14 (t925u): opt-in weekly digest SIGN-UP ONLY. Stores the email privately; NOTHING is ever sent by this file.
   Honeypot + rate limit. Undo: delete this file (+ optional DROP TABLE {prefix}digest_optin). */
if(!defined('ABSPATH')) exit;
function dg_t(){global $wpdb;return $wpdb->prefix.'digest_optin';}
add_action('rest_api_init',function(){ register_rest_route('dg/v1','/join',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($r){
 if(!empty($r['website'])) return ['ok'=>1]; $em=sanitize_email((string)$r['email']); if(!is_email($em)) return new WP_Error('bad','Please check your email',['status'=>400]);
 $k='dg_'.md5(($_SERVER['REMOTE_ADDR']??'').wp_salt()); $n=(int)get_transient($k); if($n>=5) return ['ok'=>1]; set_transient($k,$n+1,DAY_IN_SECONDS);
 global $wpdb; $t=dg_t(); $wpdb->query("CREATE TABLE IF NOT EXISTS $t (email VARCHAR(190) PRIMARY KEY,created DATETIME,lang VARCHAR(8),confirmed TINYINT DEFAULT 0) DEFAULT CHARSET=utf8mb4");
 $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $t (email,created,lang) VALUES (%s,%s,%s)",strtolower($em),current_time('mysql',1),substr(determine_locale(),0,8))); return ['ok'=>1]; }]); });
add_action('wp_footer',function(){ if(!is_front_page()) return; ?>
<div class="dg-box" style="max-width:520px;margin:16px auto;padding:14px 16px;border:1px solid #ddd;border-radius:12px">
<form id="dg-f" style="display:flex;gap:8px;flex-wrap:wrap"><label for="dg-e" style="width:100%;font-weight:600">Get a weekly local digest (optional)</label>
<input id="dg-e" type="email" required placeholder="Your email" style="flex:1;min-width:180px;padding:10px;font-size:16px"><input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
<button style="padding:10px 14px;font-size:16px">Join</button><small style="width:100%;opacity:.75">Unsubscribe anytime. We never share your email.</small></form></div>
<script>document.getElementById('dg-f').addEventListener('submit',function(e){e.preventDefault();var f=this;fetch('/wp-json/dg/v1/join',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({email:document.getElementById('dg-e').value,website:f.website.value})}).then(function(r){f.innerHTML=r.ok?'<p>Thanks! You\'re on the list.</p>':'<p>Please check your email address.</p>';});});</script>
<?php },6);
