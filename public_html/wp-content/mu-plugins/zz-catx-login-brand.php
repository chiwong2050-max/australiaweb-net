<?php
/* CATX login branding (t859/t860/t861): site logo + brand colour on wp-login only. Styling only. */
if (!defined('ABSPATH')) exit;
add_filter('login_headerurl', function(){ return home_url('/'); });
add_filter('login_headertext', function(){ return get_bloginfo('name'); });
function catx_lb_map(){ return [
 'aussiebbq.app'=>['/assets/icon-512.png','#2b1d14'],
 'pocketfaith.app'=>['/assets/icon-512.png','#1f2a44'],
 'australiaweb.net'=>['/wp-content/uploads/aw-pwa/aw-icon-512.png','#00843D'],
 'opencare.help'=>['/oc-icon-192.png','#0f766e'],
 'ourfaith.app'=>['/wp-content/uploads/2026/10/of-icon-192.png','#1e3a5f'],
 'localaus.xyz'=>['','#00532f'],
 'localusa.app'=>['','#0a3161'],
]; }
add_action('login_enqueue_scripts', function(){
  $h = preg_replace('/^www\./','', parse_url(home_url(), PHP_URL_HOST));
  $m = catx_lb_map()[$h] ?? ['', ''];
  $img = '';
  $lid = get_theme_mod('custom_logo');
  if ($lid) { $s = wp_get_attachment_image_src($lid, 'medium'); if ($s) $img = $s[0]; }
  if (!$img && $m[0]) $img = home_url($m[0]);
  if (!$img && function_exists('get_site_icon_url')) $img = get_site_icon_url(192);
  if (!$img && defined('AWPWA_V')) $img = home_url('/?awpwa=icon&s=512&v='.AWPWA_V);
  $up = wp_upload_dir();
  if (!$img && file_exists($up['basedir'].'/catx-logo.svg')) $img = $up['baseurl'].'/catx-logo.svg';
  $acc = $m[1] ?: (defined('AWPWA_COLOR') ? AWPWA_COLOR : '#0b6e4f');
  $acc = sanitize_hex_color($acc) ?: '#0b6e4f';
  echo '<style id="catx-login-brand">';
  if ($img) {
    echo 'body.login #login h1 a{background-image:url('.esc_url($img).')!important;background-size:contain!important;background-repeat:no-repeat!important;background-position:center!important;width:100%!important;max-width:220px;height:90px!important;margin:0 auto 16px!important}';
  } else {
    echo 'body.login #login h1 a{background:none!important;width:auto!important;height:auto!important;text-indent:0!important;overflow:visible!important;font-size:26px!important;font-weight:700;line-height:1.2!important;color:'.$acc.'!important;text-decoration:none;margin:0 auto 12px!important;display:block;text-align:center}';
  }
  echo 'body.login{background:#f4f7f6}#login{width:min(360px,92vw)!important;padding-top:6vh!important}.login form{border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08);border:0}';
  echo 'html body.login.wp-core-ui #loginform .button-primary,html body.login.wp-core-ui .button.button-primary,html body.login #wp-submit{background:'.$acc.'!important;border-color:'.$acc.'!important;color:#fff!important;border-radius:8px!important;min-height:40px;box-shadow:none!important;text-shadow:none!important}html body.login #wp-submit:hover,html body.login #wp-submit:focus{filter:brightness(1.12);box-shadow:0 0 0 2px #fff,0 0 0 4px '.$acc.'!important}';
  echo '.login #backtoblog a,.login #nav a{color:'.$acc.'!important}.login input[type=text]:focus,.login input[type=password]:focus{border-color:'.$acc.'!important;box-shadow:0 0 0 1px '.$acc.'!important}';
  echo '</style>';
}, 999);
