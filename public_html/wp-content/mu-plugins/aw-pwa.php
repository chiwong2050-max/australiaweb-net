<?php
/* Plugin Name: AW PWA + mobile (Phase 5). Rollback: delete this file, restore option superpwa_settings from aw_p5_backup_spwa, re-save SuperPWA settings. */
if (!defined('ABSPATH')) exit;
function aw_pwa_icon($f){ return content_url('uploads/aw-pwa/'.$f); }
function aw_pwa_noswpath(){ $u=$_SERVER['REQUEST_URI']??''; return (bool)preg_match('#^/(events/submit-an-event|list-your-tourism-business|suggest-a-gem|wp-admin|wp-login)#',$u); }
add_action('send_headers',function(){ if(is_user_logged_in()||aw_pwa_noswpath()) header('X-AW-NoSW: 1'); });

add_filter('superpwa_manifest',function($m){
  $m['id']='/'; $m['start_url']='/'; $m['scope']='/';
  $m['icons']=[
    ['src'=>aw_pwa_icon('aw-icon-192.png'),'sizes'=>'192x192','type'=>'image/png','purpose'=>'any'],
    ['src'=>aw_pwa_icon('aw-icon-512.png'),'sizes'=>'512x512','type'=>'image/png','purpose'=>'any'],
    ['src'=>aw_pwa_icon('aw-maskable-192.png'),'sizes'=>'192x192','type'=>'image/png','purpose'=>'maskable'],
    ['src'=>aw_pwa_icon('aw-maskable-512.png'),'sizes'=>'512x512','type'=>'image/png','purpose'=>'maskable']];
  $i=[['src'=>aw_pwa_icon('aw-icon-192.png'),'sizes'=>'192x192']];
  $m['shortcuts']=[['name'=>"What's on",'url'=>'/events/','icons'=>$i],['name'=>'Places','url'=>'/places/','icons'=>$i],['name'=>'List your business free','short_name'=>'List free','url'=>'/list-your-tourism-business/','icons'=>$i]];
  unset($m['screenshots']); return $m;
},99);

add_filter('superpwa_sw_template',function($sw){
  $off=get_permalink((int)get_option('aw_pwa_offline_id')) ?: home_url('/');
  $v='aw-pwa-v3';
  return "'use strict';
const CACHE='$v',OFFLINE=".wp_json_encode($off).";
const PRE=[OFFLINE,".wp_json_encode(aw_pwa_icon('aw-icon-192.png'))."];
const NEVER=[/\\/wp-admin/,/\\/wp-login/,/admin-post\\.php/,/admin-ajax\\.php/,/\\/wp-json\\//,/preview=/,/\\/events\\/submit-an-event/,/\\/list-your-tourism-business/,/\\/suggest-a-gem/,/wp-comments-post/,/\\/feed\\//];
self.addEventListener('install',e=>{self.skipWaiting();e.waitUntil(caches.open(CACHE).then(c=>Promise.all(PRE.map(u=>c.add(u).catch(()=>{})))));});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==CACHE).map(x=>caches.delete(x)))).then(()=>self.clients.claim()));});
function ok(r){return r&&r.ok&&r.type==='basic'&&!r.headers.has('X-AW-NoSW')&&!/no-store|private/i.test(r.headers.get('Cache-Control')||'');}
self.addEventListener('fetch',e=>{const q=e.request,u=new URL(q.url);
 if(q.method!=='GET'||u.origin!==location.origin||NEVER.some(r=>r.test(q.url))||q.headers.has('range'))return;
 if(q.mode==='navigate'){e.respondWith(fetch(q).then(r=>{if(ok(r)){const c=r.clone();caches.open(CACHE).then(x=>x.put(q,c));}return r;}).catch(()=>caches.match(q).then(r=>r||caches.match(OFFLINE))));return;}
 if(/\\.(css|js|png|jpe?g|webp|svg|woff2?|gif)(\\?|$)/.test(u.pathname)){e.respondWith(caches.match(q).then(h=>{const f=fetch(q).then(r=>{if(ok(r)){const c=r.clone();caches.open(CACHE).then(x=>x.put(q,c));}return r;}).catch(()=>h);return h||f;}));}
});
";
},99);

/* Don't register SW for logged-in users / form pages (and remove any existing one there). */
add_action('wp_enqueue_scripts',function(){ if(is_user_logged_in()||aw_pwa_noswpath()){ wp_dequeue_script('superpwa-register-sw'); } },100);

add_action('wp_footer',function(){ if(is_admin()) return; ?>
<nav class="awbn" aria-label="App navigation">
 <a href="/" class="awbn-i"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 11l9-8 9 8v10h-6v-6H9v6H3z"/></svg>Home</a>
 <a href="/#awh-map" class="awbn-i"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6a2.5 2.5 0 0 1 0 5.5z"/></svg>Near you</a>
 <a href="/events/" class="awbn-i"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2zM5 9h14v11H5z"/></svg>What's on</a>
 <a href="/my-trip/" class="awbn-i awbn-saved"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.2 5.3 3.1 1.7-1.9 3.2-3.1 5.3-3.1 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg><span class="awbn-c" aria-label="saved places"></span>Saved</a>
 <a href="/list-your-tourism-business/" class="awbn-i"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 5h2v6h6v2h-6v6h-2v-6H5v-2h6z"/></svg>List free</a>
</nav>
<div class="awin" hidden role="dialog" aria-label="Install app"><span>Add Australia Web to your home screen</span><button type="button" class="awin-go">Install</button><button type="button" class="awin-x" aria-label="Dismiss">&times;</button></div>
<style>
.awbn{display:none}
@media (max-width:768px){
 body{padding-bottom:calc(60px + var(--awbn-off,0px) + env(safe-area-inset-bottom))}
 #awh-near-btn{scroll-margin-bottom:calc(80px + var(--awbn-off,0px) + env(safe-area-inset-bottom))}
 .awbn{display:flex;position:fixed;left:0;right:0;bottom:var(--awbn-off,0px);z-index:9990;background:#fff;border-top:1px solid #dde3dd;box-shadow:0 -2px 8px rgba(0,0,0,.08);padding-bottom:env(safe-area-inset-bottom);transition:transform .2s}
 .awbn.awbn-h{transform:translateY(110%)}
 .awbn-i{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:56px;min-width:44px;font-size:11px;line-height:1.2;color:#1f3a2a;text-decoration:none;gap:2px}
 .awbn-i svg{width:22px;height:22px;fill:#00843D}
 .awbn-i[aria-current]{font-weight:700;color:#00843D}
 .awin{position:fixed;left:10px;right:10px;bottom:calc(68px + var(--awbn-off,0px) + env(safe-area-inset-bottom));z-index:9991;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid #cfe3d6;border-radius:12px;padding:6px 6px 6px 12px;box-shadow:0 4px 14px rgba(0,0,0,.12);font-size:14px}
 .awin[hidden]{display:none}
 .awin span{flex:1}
 .awin-go{min-height:44px;padding:0 14px;background:#00843D;color:#fff;border:0;border-radius:8px;font-weight:600}
 .awin-x{min-width:44px;min-height:44px;background:none;border:0;font-size:22px;color:#555}
 /* mobile tidy */
 html,body{overflow-x:clip}
 .entry-content pre,.entry-content code{white-space:pre-wrap;word-break:break-word;max-width:100%}
 .entry-content pre{overflow-x:auto}
 .entry-content img,.entry-content iframe,.entry-content table{max-width:100%}
 .entry-content table{display:block;overflow-x:auto}
 .entry-content li>a:only-child,.entry-content li>a:first-child:last-child,.aw-chips a,.entry-content li>a{display:inline-block;padding:11px 0;line-height:1.3}
 .entry-content ul li{margin-bottom:0}
 .leaflet-touch .leaflet-bar a{width:44px!important;height:44px!important;line-height:44px!important}
 input[type=checkbox],input[type=radio]{width:22px;height:22px;vertical-align:middle;margin:11px 8px 11px 0}
 label:has(>input[type=checkbox]),label:has(>input[type=radio]){display:inline-flex;align-items:center;min-height:44px}
 .entry-content a.button,.entry-content button,.entry-content input[type=submit]{min-height:44px}
 .site-footer a{display:inline-block;padding:10px 4px}
 .entry-title a{display:inline-block;padding:8px 0}
 .nav-links .page-numbers{display:inline-block;min-width:44px;min-height:44px;line-height:44px;text-align:center}
 .awp-facts a{display:inline-flex;align-items:center;min-height:44px}
 .aw-vids figcaption a{display:inline-block;padding:13px 0}
 .aw-form input[type=checkbox],.aw-form input[type=radio]{width:22px!important;height:22px!important;flex:0 0 22px}
}
</style>
<script>
(function(){var n=document.querySelector('.awbn');if(!n)return;var p=location.pathname;
n.querySelectorAll('a').forEach(function(a){var h=a.getAttribute('href');if(h!=='/#awh-map'&&(h==='/'?p==='/':p.indexOf(h)===0))a.setAttribute('aria-current','page');});
/* keep clear of Google anchor ads at the bottom */
function adj(){var off=0;document.querySelectorAll('ins.adsbygoogle[data-anchor-status],.adsbygoogle-noablate').forEach(function(a){var r=a.getBoundingClientRect(),s=getComputedStyle(a);if(s.position==='fixed'&&r.height>0&&r.bottom>=innerHeight-2&&s.display!=='none'&&s.visibility!=='hidden')off=Math.max(off,r.height);});document.documentElement.style.setProperty('--awbn-off',off+'px');}
setInterval(adj,1500);addEventListener('resize',adj);
/* hide on scroll down, show on scroll up */
var ly=scrollY;addEventListener('scroll',function(){var y=scrollY;if(y>ly+8&&y>200)n.classList.add('awbn-h');else if(y<ly-8)n.classList.remove('awbn-h');ly=y;},{passive:true});
/* install prompt: only after a 2nd page view, dismiss remembered 30 days */
var b=document.querySelector('.awin'),ev=null,K='aw_pwa_dismiss';
try{var v=+(localStorage.getItem('aw_pv')||0)+1;localStorage.setItem('aw_pv',v);}catch(e){var v=1}
function dismissed(){try{return Date.now()-(+localStorage.getItem(K)||0)<2592e6}catch(e){return true}}
if(matchMedia('(display-mode: standalone)').matches||navigator.standalone)return;
addEventListener('beforeinstallprompt',function(e){e.preventDefault();ev=e;if(v>=2&&!dismissed())b.hidden=false;});
b.querySelector('.awin-go').onclick=function(){b.hidden=true;if(ev){ev.prompt();ev=null;}};
b.querySelector('.awin-x').onclick=function(){b.hidden=true;try{localStorage.setItem(K,Date.now())}catch(e){}};
var ios=/iphone|ipad|ipod/i.test(navigator.userAgent)&&!/crios|fxios/i.test(navigator.userAgent);
if(ios&&v>=2&&!dismissed()){b.querySelector('span').textContent='Install: tap Share, then “Add to Home Screen”';b.querySelector('.awin-go').hidden=true;b.hidden=false;}
})();
</script>
<?php },50);
