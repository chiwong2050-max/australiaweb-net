<?php
/* Plugin Name: CATX Map Touch (two-finger pan, ctrl+wheel zoom). Undo: delete this file. */
if(!defined('ABSPATH'))exit;
function catx_mt_js(){ return <<<'CMTJS'
/* catx-map-touch v1: one-finger scroll page, two-finger move map; ctrl/cmd+wheel zoom */
(function(){if(window.__catxMT)return;window.__catxMT=1;
var T=('ontouchstart' in window)||(navigator.maxTouchPoints>0);
var css='.cmt-ov{position:absolute;inset:0;z-index:1200;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.45);color:#fff;font:600 16px/1.3 system-ui,sans-serif;text-align:center;padding:16px;pointer-events:none;opacity:0;transition:opacity .25s}.cmt-ov.on{opacity:1}.cmt-btn{background:#fff;border:2px solid rgba(0,0,0,.25);border-radius:8px;padding:8px 12px;font:600 14px system-ui,sans-serif;color:#222;cursor:pointer;box-shadow:0 1px 4px rgba(0,0,0,.3)}.cmt-btn.on{background:#1a73e8;color:#fff}';
function addCss(){if(document.getElementById('cmt-css'))return;var s=document.createElement('style');s.id='cmt-css';s.textContent=css;(document.head||document.documentElement).appendChild(s)}
function msg(k){var l=(navigator.language||'en').slice(0,2);var M={en:['Use two fingers to move the map','Use ctrl + scroll to zoom the map','Move map','Lock map'],zh:['请用两根手指移动地图','按住 Ctrl 并滚动以缩放地图','移动地图','锁定地图'],vi:['Dùng hai ngón tay để di chuyển bản đồ','Nhấn Ctrl + cuộn để thu phóng','Di chuyển bản đồ','Khóa bản đồ'],es:['Usa dos dedos para mover el mapa','Usa Ctrl + desplazamiento para hacer zoom','Mover mapa','Bloquear mapa']};var a=M[l]||M.en;if(/Mac/.test(navigator.platform)&&k===1)return a[1].replace('Ctrl','⌘').replace('ctrl','⌘');return a[k]}
function setup(map){try{addCss();var c=map.getContainer();if(c.__cmt)return;c.__cmt=1;
 var ov=document.createElement('div');ov.className='cmt-ov';ov.setAttribute('aria-hidden','true');c.appendChild(ov);var tm;
 function show(t){ov.textContent=t;ov.classList.add('on');clearTimeout(tm);tm=setTimeout(function(){ov.classList.remove('on')},1400)}
 function hide(){clearTimeout(tm);ov.classList.remove('on')}
 if(map.scrollWheelZoom)map.scrollWheelZoom.disable();
 var last=0;c.addEventListener('wheel',function(e){if(e.ctrlKey||e.metaKey){e.preventDefault();hide();var n=Date.now();if(n-last<180)return;last=n;map.setZoom(map.getZoom()+(e.deltaY<0?1:-1))}else if(!T){show(msg(1))}},{passive:false});
 if(!T)return;
 var unlocked=false;
 function lock(){if(map.dragging)map.dragging.disable();if(map.tap&&map.tap.disable)map.tap.disable()}
 lock();
 c.addEventListener('touchstart',function(e){if(unlocked)return;if(e.touches.length>1){hide();return}var t=e.target;if(t.closest&&t.closest('.leaflet-control,.leaflet-popup,a,button,input,select'))return;show(msg(0))},{passive:true});
 c.addEventListener('touchmove',function(e){if(e.touches.length>1)hide()},{passive:true});
 function big(){var h=c.getBoundingClientRect().height;return h>=window.innerHeight*0.7}
 function addBtn(){if(c.__cmtBtn||!big()||!window.L||!L.Control)return;c.__cmtBtn=1;var Ctl=L.Control.extend({options:{position:'topright'},onAdd:function(){var b=L.DomUtil.create('button','cmt-btn');b.type='button';b.textContent='✋ '+msg(2);L.DomEvent.disableClickPropagation(b);b.onclick=function(){unlocked=!unlocked;if(unlocked){map.dragging&&map.dragging.enable();hide();b.classList.add('on');b.textContent='🔒 '+msg(3)}else{lock();b.classList.remove('on');b.textContent='✋ '+msg(2)}};return b}});map.addControl(new Ctl())}
 map.whenReady(function(){addBtn();setTimeout(addBtn,800)});window.addEventListener('resize',addBtn);
}catch(e){}}
function hook(L){try{if(!L||!L.Map||L.__catxMT)return;L.__catxMT=1;L.Map.addInitHook(function(){var m=this;setup(m)})}catch(e){}}
if(window.L&&window.L.Map)hook(window.L);else{var cur=window.L;try{Object.defineProperty(window,'L',{configurable:true,enumerable:true,get:function(){return cur},set:function(v){cur=v;hook(v)}})}catch(e){var iv=setInterval(function(){if(window.L&&window.L.Map){hook(window.L);clearInterval(iv)}},50);setTimeout(function(){clearInterval(iv)},20000)}}
})();
CMTJS;
}
add_action('wp_head',function(){if(is_admin())return;echo '<script id="catx-map-touch">'.catx_mt_js().'</script>';$GLOBALS['catx_mt_done']=1;},0);
add_action('template_redirect',function(){if(is_admin()||wp_doing_ajax()||(defined('REST_REQUEST')&&REST_REQUEST)||is_feed())return;ob_start(function($h){if(strpos($h,'id="catx-map-touch"')!==false||stripos($h,'leaflet')===false)return $h;return preg_replace('/<head[^>]*>/i','$0<script id="catx-map-touch">'.str_replace(['\\','$'],['\\\\','\\$'],catx_mt_js()).'</script>',$h,1);});},0);
