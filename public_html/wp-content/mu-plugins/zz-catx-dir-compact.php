<?php
/* Plugin Name: CATX Directorist compact (t885): hide Pricing/Rating filters, compact archive cards. Undo: delete this file. */
if (!defined('ABSPATH')) exit;
add_action('wp_head', function () { if (is_admin()) return; ?>
<style id="catx-dir-compact">
.directorist-search-field:has(.directorist-price-ranges),.directorist-search-field-review,.directorist-search-field:has(.directorist-checkbox-rating),.directorist-price-ranges,.directorist-search-field-pricing,.directorist-search-field-price_range{display:none!important}
.directorist-rating-meta,.directorist-listing-rating,.directorist-info-item-rating,.directorist-review-meta,.directorist-listing-single__meta .directorist-rating,.directorist-single-listing-header .directorist-rating,.directorist-review-container,.directorist-review-content,#directorist-review-block,.directorist-single-listing-review,.directorist-search-field:has([name^="search_by_rating"]){display:none!important}
.directorist-search-field:has([name^="in_tag"]){display:none!important}
.directorist-view-count{display:none!important}
body.cx-nofilt .directorist-advanced-filter,body.cx-nofilt .listing-with-sidebar__sidebar,body.cx-nofilt .directorist-filter-btn,body.cx-nofilt .directorist-archive-sidebar-toggle{display:none!important}
body.cx-nofilt .listing-with-sidebar__listing,body.cx-nofilt .listing-with-sidebar__contents>*{flex:1 1 100%!important;max-width:100%!important;width:100%!important}
@media(min-width:1100px){body .directorist-archive-items .directorist-row>[class*="directorist-col-"]{flex:0 0 33.333%!important;max-width:33.333%!important}}
.cx-maplink{display:inline-block;margin:6px 0 10px;font-weight:600;color:#1d4ed8;background:none;border:0;padding:4px 0;cursor:pointer;text-decoration:underline}
.directorist-listing-card-posted-on{display:none!important}
.directorist-archive-items .directorist-row>[class*="directorist-col-"]{flex:0 0 100%!important;max-width:100%!important;width:100%!important}
@media(min-width:900px){.directorist-archive-items .directorist-row>[class*="directorist-col-"]{flex:0 0 50%!important;max-width:50%!important}}
.directorist-archive-items .directorist-listing-single{margin-bottom:8px!important;box-shadow:none!important;border:1px solid #e5e7eb;border-radius:10px}
.directorist-archive-items .directorist-listing-single.cx-nothumb .directorist-listing-single__thumb{display:none!important}
.directorist-archive-items .directorist-listing-single.cx-nothumb .directorist-listing-single__thumb .directorist-thumb-top-right{display:none}
.directorist-archive-items .directorist-listing-single .directorist-card-cover{height:110px!important}
.directorist-archive-items .directorist-listing-single__content{padding:8px 12px!important}
.directorist-archive-items .directorist-listing-single__info__top{margin:0!important;padding:0!important}
.directorist-archive-items .directorist-listing-title{font-size:16px!important;margin:0 0 2px!important;line-height:1.3}
.directorist-archive-items .directorist-listing-single__info__list{margin:0!important;padding:0!important}
.directorist-archive-items .directorist-listing-single__info__list li{font-size:13px!important;margin:2px 0!important}
.directorist-archive-items .directorist-listing-single__meta{padding:6px 12px!important}
</style>
<?php }, 99);
add_action('wp_footer', function () { if (is_admin()) return; ?>
<script id="catx-arch-bar">(function(){function go(){if(/[?&](q|in_loc|in_cat|lals_loc)=/.test(location.search)||document.querySelector('.cxs-bar'))return;if(!document.querySelector('.directorist-archive-items'))return;var f=document.querySelector('form.directorist-search-form');if(!f)return;var w=f.closest('.directorist-search-contents,.directorist-search-form-wrap,.directorist-search-form')||f;var h1=document.querySelector('h1.entry-title,h1.page-title,main h1,h1');var lab=h1?h1.innerText.trim():'All';if(/all listings|search result/i.test(lab))lab='All';
w.style.display='none';var bar=document.createElement('div');bar.className='cxs-bar cx-abar';var sp=document.createElement('span');sp.textContent='\ud83d\udd0d '+lab+' \u00b7 Anywhere';var e=document.createElement('button');e.type='button';e.textContent='Edit';e.setAttribute('aria-expanded','false');bar.appendChild(sp);bar.appendChild(e);w.parentNode.insertBefore(bar,w);
e.onclick=function(){var o=w.style.display=='none';w.style.display=o?'':'none';e.textContent=o?'Close':'Edit';e.setAttribute('aria-expanded',o);};}
if(document.readyState!='loading')go();else document.addEventListener('DOMContentLoaded',go);})();</script>
<style>.cx-abar{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;margin:0 0 10px;border:1px solid #e5e7eb;border-radius:10px;background:#fff;font:600 15px/1.3 system-ui,sans-serif;color:#1f2937}.cx-abar span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.cx-abar button{background:transparent!important;border:1.5px solid currentColor!important;border-radius:999px!important;padding:4px 14px!important;min-height:36px;color:#0e7c3a!important;font-weight:600;cursor:pointer}</style>
<script id="catx-dir-compact-js">(function(){function m(){document.querySelectorAll('.directorist-listing-single').forEach(function(c){if(c.classList.contains('cx-nothumb'))return;var i=c.querySelector('.directorist-listing-single__thumb img');var s=i?(i.currentSrc||i.src||''):'';if(!i||/icon-512|placeholder|no-image|default|logo|site-icon|cropped-/i.test(s))c.classList.add('cx-nothumb');});}
function f(){var adv=document.querySelector('.directorist-advanced-filter__advanced');var any=adv&&[].some.call(adv.querySelectorAll('.directorist-advanced-filter__advanced__element,.directorist-search-field'),function(x){return getComputedStyle(x).display!='none'&&x.offsetHeight>0});if(!any)document.body.classList.add('cx-nofilt');document.querySelectorAll('.directorist-filter-btn,.directorist-archive-sidebar-toggle').forEach(function(b){var sc=document.querySelector('.directorist-advanced-filter,.directorist-search-modal,.directorist-archive-sidebar')||document;var vis=[].some.call(sc.querySelectorAll('.directorist-search-field'),function(x){return getComputedStyle(x).display!='none'&&!x.closest('.directorist-search-form-top')&&!x.matches('.directorist-search-query,.lals-field')&&!x.querySelector('[name=in_cat]')});if(!vis)b.style.display='none';});}setTimeout(f,300);setTimeout(f,1500);(function(){var w=document.getElementById('lamap-wrap');if(!w||!document.querySelector('.directorist-archive-items')||/[?&](q|in_loc|in_cat)=/.test(location.search))return;w.style.display='none';var b=document.createElement('button');b.type='button';b.className='cx-maplink';b.textContent='\ud83d\uddfa Show map';b.onclick=function(){var o=w.style.display=='none';w.style.display=o?'':'none';b.textContent=o?'Hide map':'\ud83d\uddfa Show map';if(o)window.dispatchEvent(new Event('resize'));};w.parentNode.insertBefore(b,w);var nx=w.nextElementSibling;while(nx&&/places across|Open full map/i.test(nx.innerText||'')&&nx.innerText.length<200){nx.style.display='none';nx.classList.add('cx-mapx');nx=nx.nextElementSibling;}})();m();new MutationObserver(m).observe(document.body,{childList:true,subtree:true});})();</script>
<?php }, 99);
