<?php
/* Plugin Name: CATX Menu Label (visible "Menu"/"Close" text on mobile menu toggles) */
if (!defined('ABSPATH')) exit;
add_action('wp_footer', function () { ?>
<style id="catx-ml-css">
.menu-toggle,.wp-block-navigation__responsive-container-open{min-height:44px;min-width:44px;align-items:center;justify-content:center;gap:6px}
.catx-ml{font-size:15px;font-weight:600;line-height:1;white-space:nowrap}
.main-navigation .menu-toggle .mobile-menu{display:none!important}.main-navigation .menu-toggle{width:auto!important;max-width:max-content;margin-left:auto}
</style>
<script id="catx-ml-js">
(function(){
var L=((function(){try{return localStorage.getItem('catx_vl_lang')}catch(e){}})()||document.documentElement.lang||navigator.language||'en').toLowerCase().slice(0,2);
var T={en:['Menu','Close'],zh:['菜单','关闭'],vi:['Menu','Đóng'],ar:['القائمة','إغلاق'],es:['Menú','Cerrar'],fr:['Menu','Fermer'],it:['Menu','Chiudi'],el:['Μενού','Κλείσιμο'],ko:['메뉴','닫기'],ja:['メニュー','閉じる'],hi:['मेनू','बंद करें'],de:['Menü','Schließen'],pt:['Menu','Fechar'],id:['Menu','Tutup'],th:['เมนู','ปิด'],tl:['Menu','Isara']};
var t=T[L]||T.en;
function setup(b){
 if(b.dataset.catxMl)return;b.dataset.catxMl=1;
 var s=document.createElement('span');s.className='catx-ml';s.setAttribute('aria-hidden','true');b.appendChild(s);
 b.setAttribute('aria-label',t[0]);
 if(!b.hasAttribute('aria-expanded'))b.setAttribute('aria-expanded','false');
 function upd(){var o=b.getAttribute('aria-expanded')==='true';s.textContent=o?t[1]:t[0];}
 upd();new MutationObserver(upd).observe(b,{attributes:true,attributeFilter:['aria-expanded']});
 if(b.classList.contains('wp-block-navigation__responsive-container-open')||b.id==='menu-toggle'&&!b.closest('.main-navigation')){
  b.addEventListener('click',function(){setTimeout(function(){b.setAttribute('aria-expanded','true')},0)});
  document.addEventListener('click',function(e){if(e.target.closest('.wp-block-navigation__responsive-container-close,.menu-close'))b.setAttribute('aria-expanded','false')});
  document.addEventListener('keydown',function(e){if(e.key==='Escape')b.setAttribute('aria-expanded','false')});
 }
}
function run(){document.querySelectorAll('.menu-toggle,.wp-block-navigation__responsive-container-open').forEach(setup);}
if(document.readyState!=='loading')run();else document.addEventListener('DOMContentLoaded',run);
})();
</script>
<?php }, 99);
