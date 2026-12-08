<?php /* Generic BMC support popup (undo: delete this file) */
add_action('wp_footer',function(){ if(is_admin())return; ?><script><?php echo file_get_contents(__FILE__,false,null,__COMPILER_HALT_OFFSET__); ?></script><?php },99);
__halt_compiler();/* Support prompt: after ~70% scroll or 90s on page; max once/7 days; Not now hides 21 days. No tracking. */
(function(){var D=document,K='site_bmc',t0=Date.now(),done=0;
function g(){try{return JSON.parse(localStorage.getItem(K))||{}}catch(e){return{}}}
function s(o){try{localStorage.setItem(K,JSON.stringify(o))}catch(e){}}
function ok(){var st=g(),n=Date.now();if(st.nn&&n-st.nn<18144e5)return false;if(st.last&&n-st.last<6048e5)return false;return !done}
function show(){if(!ok()||!D.body)return;done=1;var st=g();st.last=Date.now();s(st);
var c=D.createElement('div');c.id='site-bmc';c.setAttribute('role','dialog');c.setAttribute('aria-label','Support this site');
c.style.cssText='position:fixed;left:12px;top:12px;z-index:99999;max-width:260px;background:#fff;color:#222;border-radius:12px;box-shadow:0 4px 18px rgba(0,0,0,.18);padding:10px 12px;font:13px/1.4 system-ui,sans-serif';
c.innerHTML='<div>☕ <b>Find this useful?</b> A coffee helps keep it free.</div><div style="margin-top:8px;display:flex;gap:8px"><a href="https://buymeacoffee.com/aussieloo" target="_blank" rel="noopener" style="background:#FFDD00;color:#000;padding:5px 11px;border-radius:8px;text-decoration:none;font-weight:600">Support</a><button type="button" style="background:none;border:1px solid #ccc;border-radius:8px;padding:5px 11px;cursor:pointer;color:#444">Not now</button></div>';
c.querySelector('button').onclick=function(){var st=g();st.nn=Date.now();s(st);c.remove()};c.querySelector('a').onclick=function(){setTimeout(function(){c.remove()},300)};
D.body.appendChild(c)}
function sc(){var h=D.documentElement,m=h.scrollHeight-h.clientHeight;if(m>200&&(h.scrollTop||D.body.scrollTop)/m>=.7&&Date.now()-t0>8000)show()}
window.addEventListener('scroll',sc,{passive:true});setTimeout(show,90000);})();
