<?php
/* Plugin Name: CATX UI Tidy (cleaner button hierarchy: one solid primary, ghost Menu, light secondary) */
if (!defined('ABSPATH')) exit;
add_action('wp_head', function () { ?>
<style id="catx-ui-tidy">
:root{--catx-r:12px;--catx-pill:999px;--catx-ink:#0f172a;--catx-soft:#f1f5f9;--catx-line:#d6dde6}
button,.button,input[type=submit],.directorist-btn,.lx-chip{font-family:inherit}
/* Menu: ghost/outlined */
.menu-toggle,.wp-block-navigation__responsive-container-open{background:transparent!important;color:var(--catx-mc,var(--catx-ink))!important;border:1.5px solid var(--catx-mb,currentColor)!important;border-radius:999px!important;padding:0 14px!important;min-height:44px;box-shadow:none!important;font-weight:600}
.menu-toggle:hover,.menu-toggle:focus-visible,.wp-block-navigation__responsive-container-open:hover{background:rgba(127,127,127,.12)!important}
.menu-toggle svg,.wp-block-navigation__responsive-container-open svg{fill:currentColor}
/* Primary: one solid filled action */
.cxs-go{border-radius:999px!important;font-weight:700!important;min-height:48px;box-shadow:0 1px 2px rgba(0,0,0,.12)!important;border:0!important}
/* Secondary: light pills */
.lanm-btn,.lx-near,.directorist-btn-search,.directorist-search-form-action__submit .directorist-btn,.directorist-filter-btn,.cxs-bar button,.cxs-bar a,.lx-chip{background:var(--catx-soft)!important;color:var(--catx-ink)!important;border:1px solid var(--catx-line)!important;border-radius:var(--catx-pill)!important;box-shadow:none!important;font-weight:600!important;min-height:44px;padding:0 16px!important;display:inline-flex!important;align-items:center;justify-content:center;gap:6px;text-decoration:none!important}
.lx-chip{min-height:40px;font-weight:500!important;margin:4px!important}
.lanm-btn:hover,.lx-near:hover,.lx-chip:hover,.cxs-bar button:hover{background:#e2e8f0!important}
/* Tertiary: plain text link */
.cxs-more{background:transparent!important;color:var(--catx-link,#0b5d3b)!important;border:0!important;box-shadow:none!important;text-decoration:underline!important;text-underline-offset:3px;font-weight:600!important;min-height:44px;padding:0 4px!important}
.lanm-btn:focus-visible,.lx-near:focus-visible,.lx-chip:focus-visible,.cxs-more:focus-visible,.cxs-go:focus-visible,.menu-toggle:focus-visible{outline:3px solid #2563eb!important;outline-offset:2px}
/* v2: one search button, consistent radius */
html body .cxs-go{border-radius:999px!important}
.directorist-search-form-action__submit{display:none!important}
.directorist-search-form-action__filter .directorist-filter-btn{background:transparent!important;border:0!important;text-decoration:underline!important;text-underline-offset:3px;color:var(--catx-link,#0b5d3b)!important;padding:0 4px!important}
/* v3: single filter control */
.directorist-search-form-action__filter,.directorist-search-form-action__submit,.directorist-search-form-action{display:none!important}
/* BuddyX mobile header tidy */
@media(max-width:767px){.buddyx-mobile-header .site-description,.site-branding .site-description{display:none!important}
.site-branding .site-title,.site-branding .site-title a{font-size:22px!important;line-height:1.2!important;white-space:nowrap!important;margin:0!important}
.site-header-wrapper .container,.site-header .site-header-wrapper{flex-wrap:nowrap}}
</style>
<?php }, 99);
add_action('wp_footer', function () { ?>
<script id="catx-ui-tidy-js">
(function(){function bg(e){while(e&&e!==document.documentElement){var c=getComputedStyle(e).backgroundColor;var m=c.match(/[\d.]+/g);if(m&&(m.length<4||+m[3]>0.5))return m.map(Number);e=e.parentElement}return[255,255,255]}
function lum(m){return(0.299*m[0]+0.587*m[1]+0.114*m[2])/255}
function run(){var h=document.querySelector('.site-header,header,.wp-block-template-part');var hb=h?bg(h):[255,255,255];var link='#0b5d3b';if(lum(hb)<0.6)link='rgb('+hb.slice(0,3).join(',')+')';else if(h){var as=h.querySelectorAll('a,.wp-block-site-title,.site-title');for(var i=0;i<as.length;i++){var m=getComputedStyle(as[i]).color.match(/[\d.]+/g).map(Number);var mx=Math.max(m[0],m[1],m[2]),mn=Math.min(m[0],m[1],m[2]);if(mx-mn>60&&lum(m)<0.75){link='rgb('+m.slice(0,3).join(',')+')';break}}}document.documentElement.style.setProperty('--catx-link',link);
document.querySelectorAll('.menu-toggle,.wp-block-navigation__responsive-container-open').forEach(function(b){b.style.removeProperty('background');var p=bg(b.parentElement);if(lum(p)<0.55){b.style.setProperty('--catx-mc','#fff');b.style.setProperty('--catx-mb','rgba(255,255,255,.7)')}else{b.style.setProperty('--catx-mc',link);b.style.setProperty('--catx-mb',link)}});}
if(document.readyState!=='loading')run();else document.addEventListener('DOMContentLoaded',run);})();
</script>
<?php }, 100);
