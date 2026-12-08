<?php
/* Plugin Name: CatX visitor comfort (text size + saved list), shared file, 2026-12-03 (t4080u)
   1) "Aa" button: A- / A / A+ text size, remembered per visitor in this browser (localStorage, no cookies, nothing sent to the server).
   2) "Save" heart on listing pages + "Saved" list in the same panel. Share my list = link /?catx_saved=ID.ID.ID
      which shows those listings (each with its own photo, link and share button for that listing).
   Undo: delete this file (or run /root/bk/ux-20261203/UNDO.sh). */
if (!defined('ABSPATH')) exit;

function catx_ux_is_listing_type($pt){
  $ok = apply_filters('catx_ux_types', ['ast_listing','aw_place','gem','tbiz','aw_event','bt_listing','fc_listing','at_biz_dir','la_event','lu_event','mt_listing','church','tp_listing']);
  return in_array($pt, $ok, true);
}
function catx_ux_thumb($id){
  $bad = '#og-share|og-default|logo|icon|placeholder|default-#i'; /* never the site logo / generic share card */
  $u = get_the_post_thumbnail_url($id, 'medium'); if ($u && !preg_match($bad, $u)) return $u;
  foreach (['_aw_img','image','_image','photo','_thumbnail_url'] as $k){ $v = get_post_meta($id, $k, true); if (is_string($v) && preg_match('#^https://#', $v) && !preg_match($bad, $v)) return $v; }
  return '';
}

/* ---- Shared list page: /?catx_saved=12.34.56 ---- */
add_action('template_redirect', function(){
  if (!isset($_GET['catx_saved'])) return;
  $ids = array_slice(array_unique(array_filter(array_map('intval', preg_split('/[.,\s]+/', (string)$_GET['catx_saved'])))), 0, 50);
  $items = [];
  foreach ($ids as $id){
    $p = get_post($id);
    if (!$p || $p->post_status !== 'publish' || !empty($p->post_password) || !catx_ux_is_listing_type($p->post_type)) continue;
    $ex = has_excerpt($p) ? get_the_excerpt($p) : wp_trim_words(wp_strip_all_tags(strip_shortcodes($p->post_content)), 22);
    $items[] = ['id'=>$id, 't'=>html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'), 'u'=>get_permalink($p), 'i'=>catx_ux_thumb($id), 'x'=>$ex];
  }
  $site = html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8');
  $title = $items ? 'A shared list of '.count($items).' '.(count($items)===1?'place':'places').' – '.$site : 'Shared list – '.$site;
  status_header(200); nocache_headers(); header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex, follow');
  $og = $items && $items[0]['i'] ? $items[0]['i'] : '';
  echo '<!doctype html><html lang="'.esc_attr(get_bloginfo('language')).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,follow">'
     .'<title>'.esc_html($title).'</title><meta property="og:title" content="'.esc_attr($title).'"><meta property="og:type" content="website">'
     .($og ? '<meta property="og:image" content="'.esc_url($og).'"><meta name="twitter:card" content="summary_large_image">' : '')
     .'<style>*{box-sizing:border-box}body{margin:0;background:#f6f7f9;color:#1b1f24;font:17px/1.5 system-ui,-apple-system,Segoe UI,Roboto,sans-serif}header{background:#1f2937;color:#fff;padding:14px 16px}header a{color:#fff;text-decoration:none;font-weight:800}'
     .'main{max-width:720px;margin:0 auto;padding:16px}h1{font-size:1.3rem;margin:4px 0 14px}.it{display:flex;gap:12px;background:#fff;border:1px solid #e3e6ea;border-radius:14px;padding:12px;margin:0 0 12px}'
     .'.it img{width:96px;height:96px;object-fit:cover;border-radius:10px;flex:none;background:#eef}.it h2{font-size:1.05rem;margin:0 0 4px}.it h2 a{color:#0b4f8a}.it p{margin:0 0 8px;color:#4b5563;font-size:.95rem}'
     .'.b{display:inline-flex;align-items:center;justify-content:center;min-height:44px;min-width:44px;padding:0 14px;border-radius:999px;border:1px solid #cbd2da;background:#fff;color:#1b1f24;font:600 .95rem system-ui,sans-serif;cursor:pointer;text-decoration:none;margin:0 6px 6px 0}'
     .'.b.p{background:#0b4f8a;color:#fff;border-color:#0b4f8a}.m{color:#6b7280;font-size:.9rem}</style></head><body>'
     .'<header><a href="'.esc_url(home_url('/')).'">'.esc_html($site).'</a></header><main><h1>'.esc_html($items ? 'Someone shared these places with you' : 'This shared list is empty').'</h1>';
  foreach ($items as $it){
    echo '<div class="it">'.($it['i'] ? '<img loading="lazy" src="'.esc_url($it['i']).'" alt="">' : '').'<div><h2><a href="'.esc_url($it['u']).'">'.esc_html($it['t']).'</a></h2><p>'.esc_html($it['x']).'</p>'
       .'<a class="b p" href="'.esc_url($it['u']).'">Open</a><button class="b" type="button" data-share="'.esc_attr($it['u']).'" data-title="'.esc_attr($it['t']).'">Share this place</button></div></div>';
  }
  echo ($items ? '<button class="b p" type="button" id="saveall">♥ Save all to my list</button><p class="m">Your saved list stays on this phone or computer only.</p>' : '<p><a class="b p" href="'.esc_url(home_url('/')).'">Go to '.esc_html($site).'</a></p>')
     .'</main><script>(function(){var I='.wp_json_encode($items).',K="catx_saved_v1";'
     .'document.querySelectorAll("[data-share]").forEach(function(b){b.onclick=function(){var u=b.dataset.share,t=b.dataset.title;if(navigator.share){navigator.share({title:t,url:u}).catch(function(){})}else{navigator.clipboard&&navigator.clipboard.writeText(u);b.textContent="Link copied ✓"}}});'
     .'var s=document.getElementById("saveall");if(s)s.onclick=function(){var L=[];try{L=JSON.parse(localStorage.getItem(K)||"[]")}catch(e){}I.forEach(function(x){if(!L.some(function(y){return y.id==x.id}))L.push({id:x.id,t:x.t,u:x.u,i:x.i})});try{localStorage.setItem(K,JSON.stringify(L.slice(-50)))}catch(e){}s.textContent="Saved ✓";s.disabled=true};'
     .'})();</script></body></html>';
  exit;
}, 1);

/* ---- The widget (injected into every normal front-end HTML page, incl. custom page shells) ---- */
function catx_ux_head(){
  return "<script>/*catx-ux-h*/try{var z=parseFloat(localStorage.getItem('catx_txt')||'1');if(z&&z!=1)document.documentElement.style.setProperty('--catx-z',z),document.documentElement.classList.add('catx-z')}catch(e){}</script>"
        ."<style>html.catx-z body{zoom:var(--catx-z)}</style>";
}
function catx_ux_foot(){
  $cur = null;
  if (is_singular()) { $p = get_queried_object(); if ($p instanceof WP_Post && $p->post_status==='publish' && catx_ux_is_listing_type($p->post_type))
    $cur = ['id'=>$p->ID, 't'=>html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'), 'u'=>get_permalink($p), 'i'=>catx_ux_thumb($p->ID)]; }
  $cfg = ['cur'=>$cur, 'list'=>home_url('/?catx_saved='), 'site'=>html_entity_decode(get_bloginfo('name'), ENT_QUOTES, 'UTF-8')];
  ob_start(); ?>
<style id="catx-ux-css">#catx-ux-b{position:fixed;right:12px;bottom:196px;z-index:99990;width:44px;height:44px;border-radius:50%;border:1px solid rgba(0,0,0,.15);background:#fff;color:#111;font:700 16px/1 system-ui,sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.18);cursor:pointer;padding:0}
#catx-ux-b .n{position:absolute;top:-4px;right:-4px;min-width:18px;height:18px;border-radius:9px;background:#e11d48;color:#fff;font-size:11px;line-height:18px;display:none}
#catx-ux-p{position:fixed;right:12px;bottom:248px;z-index:99991;width:min(330px,calc(100vw - 24px));max-height:60vh;overflow:auto;background:#fff;color:#111;border-radius:16px;box-shadow:0 10px 30px rgba(0,0,0,.25);padding:14px;font:15px/1.4 system-ui,sans-serif;display:none;text-align:left}
#catx-ux-p.o{display:block}#catx-ux-p h3{font:700 15px system-ui,sans-serif;margin:4px 0 8px;color:#111}#catx-ux-p .r{display:flex;gap:8px;margin-bottom:12px}
#catx-ux-p button,#catx-ux-p a.k{min-height:44px;min-width:44px;border-radius:10px;border:1px solid #cfd5dc;background:#f8fafc;color:#111;font:600 15px system-ui,sans-serif;cursor:pointer;padding:0 10px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
#catx-ux-p button[aria-pressed=true]{background:#1f2937;color:#fff;border-color:#1f2937}#catx-ux-p ul{list-style:none;margin:0 0 10px;padding:0}#catx-ux-p li{display:flex;gap:8px;align-items:center;border-top:1px solid #eef0f3;padding:6px 0}
#catx-ux-p li a.t{flex:1;color:#0b4f8a;text-decoration:none;font-weight:600;min-height:44px;display:flex;align-items:center}#catx-ux-p .m{color:#555;font-size:13px}
.catx-ux-save{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:0 16px;margin:8px 8px 8px 0;border-radius:999px;border:1px solid #e11d48;background:#fff;color:#be123c;font:600 15px system-ui,sans-serif;cursor:pointer;vertical-align:middle}
.catx-ux-save[aria-pressed=true]{background:#e11d48;color:#fff}
.catx-disclaimer a,a.cxc-fix,a.cxp-add{display:inline-block;min-height:24px;padding:3px 0}
</style>
<script>/*catx-ux-f*/(function(){if(window.__catxUx)return;window.__catxUx=1;var C=<?php echo wp_json_encode($cfg); ?>,K="catx_saved_v1",d=document,Z=[0.9,1,1.15,1.3];
function L(){try{return JSON.parse(localStorage.getItem(K)||"[]")}catch(e){return[]}}function S(l){try{localStorage.setItem(K,JSON.stringify(l.slice(-50)))}catch(e){}}
function z(){return parseFloat(localStorage.getItem("catx_txt")||"1")||1}
function setz(v){try{localStorage.setItem("catx_txt",String(v))}catch(e){}var h=d.documentElement;h.style.setProperty("--catx-z",v);h.classList.toggle("catx-z",v!=1);draw()}
var b=d.createElement("button");b.id="catx-ux-b";b.type="button";b.setAttribute("aria-label","Text size and saved places");b.setAttribute("aria-expanded","false");b.innerHTML='Aa<span class="n"></span>';
var p=d.createElement("div");p.id="catx-ux-p";p.setAttribute("role","dialog");p.setAttribute("aria-label","Text size and saved places");
function esc(s){var e=d.createElement("span");e.textContent=s==null?"":String(s);return e.innerHTML}
function shareUrl(u,t,btn){if(navigator.share){navigator.share({title:t,url:u}).catch(function(){})}else if(navigator.clipboard){navigator.clipboard.writeText(u);if(btn)btn.textContent="Copied ✓"}}
function draw(){var l=L(),c=z(),n=b.querySelector(".n");n.textContent=l.length;n.style.display=l.length?"block":"none";
 var h='<h3>Text size</h3><div class="r">';[[0.9,"A−"],[1,"A"],[1.15,"A+"],[1.3,"A++"]].forEach(function(x){h+='<button type="button" data-z="'+x[0]+'" aria-pressed="'+(Math.abs(c-x[0])<.01)+'">'+x[1]+'</button>'});
 h+='</div><h3>♥ Saved ('+l.length+')</h3>';
 if(!l.length)h+='<p class="m">Tap ♡ Save on any listing to keep it here.</p>';else{h+='<ul>';l.slice().reverse().forEach(function(x){h+='<li><a class="t" href="'+esc(x.u)+'">'+esc(x.t)+'</a><button type="button" data-sh="'+x.id+'" aria-label="Share '+esc(x.t)+'">↗</button><button type="button" data-rm="'+x.id+'" aria-label="Remove '+esc(x.t)+'">✕</button></li>'});
  h+='</ul><button type="button" data-all="1">Share my list</button>'}
 h+='<p class="m">Kept on this device only.</p>';p.innerHTML=h;
 p.querySelectorAll("[data-z]").forEach(function(e){e.onclick=function(){setz(parseFloat(e.dataset.z))}});
 p.querySelectorAll("[data-rm]").forEach(function(e){e.onclick=function(){S(L().filter(function(x){return x.id!=e.dataset.rm}));draw();sv()}});
 p.querySelectorAll("[data-sh]").forEach(function(e){e.onclick=function(){var x=L().filter(function(y){return y.id==e.dataset.sh})[0];if(x)shareUrl(x.u,x.t,e)}});
 var a=p.querySelector("[data-all]");if(a)a.onclick=function(){shareUrl(C.list+L().map(function(x){return x.id}).join("."),"My saved places – "+C.site,a)}}
b.onclick=function(){var o=p.classList.toggle("o");b.setAttribute("aria-expanded",o);if(o)draw()};
d.addEventListener("keydown",function(e){if(e.key==="Escape"&&p.classList.contains("o")){p.classList.remove("o");b.setAttribute("aria-expanded","false")}});
var sb=null;function sv(){if(!sb||!C.cur)return;var on=L().some(function(x){return x.id==C.cur.id});sb.setAttribute("aria-pressed",on);sb.textContent=on?"♥ Saved":"♡ Save"}

/* contrast helper: only our shared small-print bits, only on light backgrounds, only if below 4.5:1 */
function lum(c){var m=c.match(/[\d.]+/g);if(!m)return null;var a=m.length>3?parseFloat(m[3]):1;var r=[m[0],m[1],m[2]].map(function(v){v=v/255;return v<=0.03928?v/12.92:Math.pow((v+0.055)/1.055,2.4)});return{l:0.2126*r[0]+0.7152*r[1]+0.0722*r[2],a:a}}
function bgl(e){while(e&&e.nodeType==1){var s=getComputedStyle(e);if(s.backgroundImage&&s.backgroundImage!="none")return null;var b=lum(s.backgroundColor);if(b&&b.a>0.9)return b.l;e=e.parentElement}return 1}
function fixc(){try{d.querySelectorAll(".cxc-fix,.cxp-add,.catx-disclaimer,.catx-disclaimer a,.cx-ww,.mt-loc,.tp-loc,.bt-loc,.mt-credit,.tp-credit,.bt-credit,.bt-vb,.tp-vb,.mt-vb").forEach(function(e){var f=lum(getComputedStyle(e).color),b=bgl(e);if(!f||b==null||b<0.6)return;
 if((b+0.05)/(f.l+0.05)<4.5)e.style.setProperty("color",e.tagName=="A"?"#1e40af":"#374151","important")})}catch(x){}}
function init(){fixc();d.body.appendChild(b);d.body.appendChild(p);draw();
 if(C.cur){var h=d.querySelector("main h1, article h1, .entry-title, h1");sb=d.createElement("button");sb.type="button";sb.className="catx-ux-save";
  sb.onclick=function(){var l=L(),i=l.findIndex(function(x){return x.id==C.cur.id});if(i>=0)l.splice(i,1);else l.push(C.cur);S(l);sv();draw()};sv();
  if(h&&h.parentNode)h.parentNode.insertBefore(sb,h.nextSibling);else{sb.style.cssText="position:fixed;right:64px;bottom:196px;z-index:99990;margin:0";d.body.appendChild(sb)}}}
if(d.readyState==="loading")d.addEventListener("DOMContentLoaded",init);else init()})();</script>
<?php return ob_get_clean();
}
add_action('template_redirect', function(){
  if (is_admin() || wp_doing_ajax() || is_feed() || is_embed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['catx_saved'])) return;
  $foot = catx_ux_foot();
  ob_start(function($h) use ($foot){
    if (strpos($h,'/*catx-ux-f*/')!==false || stripos($h,'</body>')===false) return $h;
    $s = ltrim(substr($h,0,800)); if (stripos($s,'<!doctype')!==0 && stripos($s,'<html')!==0) return $h;
    if (($q = stripos($h,'</head>'))!==false) { $h = substr_replace($h, catx_ux_head(), $q, 0); }
    $p = strripos($h,'</body>'); return substr_replace($h, $foot, $p, 0);
  });
}, 0);
