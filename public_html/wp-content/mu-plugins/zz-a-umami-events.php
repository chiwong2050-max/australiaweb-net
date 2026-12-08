<?php
/* Umami custom events for australiaweb (no cookies, no personal data, no search text). Undo: /root/bk/aw-audience-20261031/UNDO.sh */
if(!defined('ABSPATH'))exit;
function zz_ume_js(){ return <<<'JS'
<script id="zz-ume">(function(){function t(n,d){try{if(window.umami&&umami.track)umami.track(n,d||{})}catch(e){}}
var H=location.hostname.replace(/^www\./,''),SK=/(^|\.)(australiaweb\.net|ausstay\.app|google\.[a-z.]+|apple\.com|openstreetmap\.org|facebook\.com|instagram\.com|x\.com|twitter\.com|youtube\.com|tiktok\.com|linkedin\.com|wa\.me|whatsapp\.com)$/;
document.addEventListener('click',function(e){var el=e.target.closest&&e.target.closest('a,button');if(!el)return;
var lp=el.closest('#awlp');if(lp&&el.classList.contains('o')){t('language-pick',{lang:el.classList.contains('more')?'more':(el.getAttribute('lang')||el.dataset.l||'').toLowerCase()||'unknown'});return}
if(el.matches('.aw-as-tg button[data-v=map]')){var s=(new URLSearchParams(location.search)).get('state')||'all';t('map-open',{state:s.toUpperCase()});return}
if(el.tagName!=='A')return;var h=el.getAttribute('href')||'';
if(/^tel:/i.test(h)){t('phone-tap');return}
if(/ausstay\.app\/stay\//.test(h)){t('view-on-ausstay',{where:el.closest('.leaflet-popup')?'map':'list'});return}
if(/google\.[a-z.]+\/maps|maps\.apple\.com|maps\.google\./.test(h)||/^\s*directions\s*$/i.test(el.textContent)){t('directions');return}
if(/list-your/.test(h)){t('list-your-business');return}
if(el.closest('#cx-foot,#cx-rel,header,nav,footer'))return;
try{var u=new URL(h,location.href);if(/^https?:$/.test(u.protocol)&&u.hostname.replace(/^www\./,'')!==H&&!SK.test(u.hostname)&&el.closest('main,article,.entry-content,.aw-biz-single,.site-content'))t('business-website',{site:u.hostname.replace(/^www\./,'')})}catch(x){}
},true);
document.addEventListener('submit',function(e){var f=e.target;if(!f||f.id==='fb-form')return;var s=f.querySelector('[name=state]'),q=f.querySelector('[name=s],[type=search]');if(!s&&!q&&!f.classList.contains('aw-filter'))return;
var d={form:f.classList.contains('aw-filter')?'filter':'search'};if(s&&s.value)d.state=String(s.value).toUpperCase();var c=f.querySelector('[name=cat]');if(c&&c.value)d.cat=c.value;t('search-submit',d)},true);})();</script>
JS;
}
function zz_ume_skip(){ return function_exists('zz_umami_skip')&&zz_umami_skip(); }
add_action('wp_footer',function(){ if(zz_ume_skip())return; $GLOBALS['zz_ume_done']=1; echo zz_ume_js(); },99);
if(!is_admin()&&PHP_SAPI!=='cli'&&!(defined('DOING_CRON')&&DOING_CRON)&&strpos($_SERVER['REQUEST_URI']??'','/wp-json/')===false&&strpos($_SERVER['REQUEST_URI']??'','admin-ajax')===false){
  ob_start(function($html){ if(!empty($GLOBALS['zz_ume_done'])||strpos($html,'id="zz-ume"')!==false||stripos(substr($html,0,600),'<html')===false)return $html; if(function_exists('is_user_logged_in')&&zz_ume_skip())return $html; foreach(headers_list() as $hh){ if(stripos($hh,'content-type:')===0&&stripos($hh,'text/html')===false)return $html; } $p=strripos($html,'</body>'); return $p===false?$html:substr_replace($html,zz_ume_js(),$p,0); }); }
