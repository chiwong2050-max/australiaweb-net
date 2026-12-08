<?php
/* Plugin Name: App auto-update (checks for new app version on every visit). Delete this file to remove. */
if (!defined('ABSPATH')) exit;
add_action('wp_footer', function(){ ?>
<script>(function(){if(!('serviceWorker' in navigator))return;var sw=navigator.serviceWorker,had=!!sw.controller;
function up(){sw.getRegistration('/').then(function(r){if(r)r.update().catch(function(){})})}
addEventListener('load',up);document.addEventListener('visibilitychange',function(){if(document.visibilityState==='visible')up()});
sw.addEventListener('controllerchange',function(){if(!had){had=true;return;}try{var t=+sessionStorage.getItem('pwa-reloaded')||0;if(Date.now()-t<15000)return;sessionStorage.setItem('pwa-reloaded',Date.now());}catch(e){if(window.__pwaR)return;window.__pwaR=1;}location.reload();});})();</script>
<?php }, 100);
