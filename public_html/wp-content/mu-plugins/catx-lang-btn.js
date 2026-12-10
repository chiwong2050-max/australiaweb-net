/* f902: always shown; drives hand-written pages, GTranslate, Polylang. CATX language button + shared picker (t-lang). Choice: localStorage catx_vl_lang + cookie catx_lang. */
(function(){
'use strict';
var D=document,W=window;
var LIST=[['en','English','en-AU'],['zh','中文','zh-CN'],['vi','Tiếng Việt','vi-VN'],['ar','العربية','ar-SA'],['es','Español','es-ES'],['hi','हिन्दी','hi-IN'],['it','Italiano','it-IT'],['el','Ελληνικά','el-GR'],['ko','한국어','ko-KR'],['ja','日本語','ja-JP'],['fil','Filipino','fil-PH'],['pa','ਪੰਜਾਬੀ','pa-IN'],['ne','नेपाली','ne-NP'],['th','ไทย','th-TH'],['id','Bahasa Indonesia','id-ID'],['fr','Français','fr-FR'],['de','Deutsch','de-DE']];
function ls(k,v){try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch(e){return null}}
function get(){var c=ls('catx_vl_lang');if(!c){var m=D.cookie.match(/(?:^|; )catx_lang=([a-z-]+)/);c=m&&m[1]}return c||null}
function set(c){ls('catx_vl_lang',c);D.cookie='catx_lang='+c+';path=/;max-age=31536000;samesite=lax'}
function locale(c){for(var i=0;i<LIST.length;i++)if(LIST[i][0]===c)return LIST[i][2];return null}
var TITLE={en:'Choose your language',zh:'选择语言',vi:'Chọn ngôn ngữ',ar:'اختر لغتك',es:'Elige tu idioma',hi:'अपनी भाषा चुनें',it:'Scegli la lingua',el:'Επιλέξτε γλώσσα',ko:'언어 선택',ja:'言語を選択',fil:'Piliin ang wika',pa:'ਆਪਣੀ ਭਾਸ਼ਾ ਚੁਣੋ',ne:'भाषा छान्नुहोस्',th:'เลือกภาษา',id:'Pilih bahasa',fr:'Choisissez votre langue'};
function b2(x){x=(x||'').toLowerCase();if(/^zh-(hant|tw|hk)/.test(x))return 'zh-hant';x=x.split('-')[0];return x==='tl'?'fil':x}
var XN={'zh-hant':['中文(繁體)','zh-TW'],de:['Deutsch','de-DE'],pt:['Português','pt-PT'],ur:['اردو','ur-PK'],fa:['فارسی','fa-IR'],tr:['Türkçe','tr-TR'],ta:['தமிழ்','ta-IN'],ms:['Bahasa Melayu','ms-MY'],nl:['Nederlands','nl-NL'],pl:['Polski','pl-PL'],ru:['Русский','ru-RU'],uk:['Українська','uk-UA'],sw:['Kiswahili','sw-KE']};function addX(){[].forEach.call(D.querySelectorAll('.awi18n-foot a[hreflang]'),function(a){var c=b2(a.getAttribute('hreflang'));if(XN[c]&&!LIST.some(function(l){return l[0]===c}))LIST.push([c,XN[c][0],XN[c][1]])})}

function gtc(){var v=ls('__GT_TRANSLATE_LANGS'),m=v&&v.match(/"tgtLang":"([A-Za-z-]+)"/);if(m&&m[1]!=='en')return b2(m[1]);m=D.cookie.match(/(?:^|; )googtrans=\/[^\/]+\/([A-Za-z-]+)/);return m&&m[1]!=='en'?b2(m[1]):null}
var cur=function(){var h=b2(D.documentElement.lang);return gtc()||(h&&h!=='en'?h:null)||get()||b2(navigator.language||'en')};
function alts(){var r={};[].forEach.call(D.querySelectorAll('.lai-sw a[hreflang],.awi18n-foot a[hreflang],link[rel=alternate][hreflang],.lang-item a[hreflang]'),function(a){var c=b2(a.getAttribute('hreflang'));if(c&&c!=='x'&&!r[c])r[c]=a.href});return r}
function gtOpts(){var s=D.querySelector('select.gt_selector'),r={};if(s)[].forEach.call(s.options,function(o){var v=(o.value.split('|')[1]||'');if(v)r[b2(v)]=v});[].forEach.call(D.querySelectorAll('[data-gt-lang]'),function(a){var v=a.getAttribute('data-gt-lang');r[b2(v)]=v});return r}
function hasGT(){return typeof W.doGTranslate==='function'}
function clrGT(){try{localStorage.removeItem('__GT_TRANSLATE_LANGS');localStorage.setItem('gt_autoswitch','1')}catch(e){}var h=location.hostname;['',';domain='+h,';domain=.'+h.replace(/^www\./,'')].forEach(function(d){D.cookie='googtrans=;path=/;max-age=0'+d})}
function go(c){var gtWas=!!gtc()||/translated-/.test(D.documentElement.className);var A=alts(),here=location.href.split(/[?#]/)[0];if(!A.en){var mm=location.pathname.match(/^\/(zh-hant|[a-z]{2,3})(\/.*)$/);if(mm&&b2(D.documentElement.lang)===b2(mm[1]))A.en=location.origin+mm[2]}
 if(A[c]){if(A[c].split(/[?#]/)[0]!==here){clrGT();location.href=A[c];return}if(hasGT()&&gtWas){clrGT();location.reload();return}label();return}
 if(hasGT()){var g=gtOpts()[c]||(c==='zh'?'zh-CN':c==='fil'?'tl':c);if(c==='en'){clrGT();if(gtWas){location.reload();return}}if(gtOpts()[c]||c==='en'){if(b2(D.documentElement.lang)!=='en'&&A.en&&A.en.split(/[?#]/)[0]!==here){ls('__GT_TRANSLATE_LANGS',JSON.stringify({srcLang:'en',tgtLang:g}));location.href=A.en;return}try{localStorage.setItem('gt_autoswitch','1')}catch(e){}W.doGTranslate('en|'+g);setTimeout(label,300);return}}
 location.reload()}
var B=null;function label(){if(!B)return;var c=cur();B.querySelector('.t').textContent=(c==='fil'?'FIL':c.toUpperCase().slice(0,2));B.setAttribute('aria-label','Language: '+((LIST.filter(function(l){return l[0]===c})[0]||[0,'English'])[1]))}
function css(){if(D.getElementById('catx-lp-css'))return;var s=D.createElement('style');s.id='catx-lp-css';s.textContent=
'#catx-lang-btn{all:unset;box-sizing:border-box;cursor:pointer;display:inline-flex;align-items:center;gap:4px;min-height:44px;min-width:44px;padding:0 12px;margin:0 6px;border:1.5px solid currentColor;border-radius:999px;font:600 14px/1 system-ui,sans-serif;white-space:nowrap;background:transparent}'+
'#catx-lang-btn:focus-visible{outline:3px solid #2563eb;outline-offset:2px}'+
'#catx-lp{position:fixed;inset:0;z-index:100002;background:rgba(15,23,42,.6);display:flex;align-items:flex-end;justify-content:center}'+
'#catx-lp .bx{background:#fff;color:#0f172a;width:100%;max-width:440px;max-height:80vh;overflow:auto;border-radius:18px 18px 0 0;padding:14px 14px 20px;font:16px/1.3 system-ui,sans-serif}'+
'@media(min-width:600px){#catx-lp{align-items:center}#catx-lp .bx{border-radius:18px}}'+
'#catx-lp h2{font-size:17px;margin:4px 6px 10px;display:flex;justify-content:space-between;align-items:center}'+
'#catx-lp h2 button{all:unset;cursor:pointer;width:44px;height:44px;text-align:center;font-size:24px}'+
'#catx-lp ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:8px}'+
'#catx-lp li button{all:unset;box-sizing:border-box;cursor:pointer;width:100%;min-height:48px;padding:0 14px;border:1px solid #d6dde6;border-radius:12px;background:#f8fafc}'+
'#catx-lp li button[aria-current=true]{border-color:#0f5132;background:#e8f5ee;font-weight:700}';D.head.appendChild(s)}
function open(cb){css();var c=cur();var L=LIST;if(hasGT()){var G=gtOpts(),A=alts();if(Object.keys(G).length)L=LIST.filter(function(l){return l[0]==='en'||G[l[0]]||A[l[0]]})}var o=D.createElement('div');o.id='catx-lp';o.setAttribute('role','dialog');o.setAttribute('aria-modal','true');
 o.innerHTML='<div class="bx"><h2><span></span><button type="button" aria-label="Close">×</button></h2><ul></ul></div>';
 o.querySelector('h2 span').textContent=TITLE[c]||TITLE.en;var ul=o.querySelector('ul');
 L.forEach(function(l){var li=D.createElement('li'),b=D.createElement('button');b.type='button';b.lang=l[0];b.textContent=l[1];if(l[0]===c)b.setAttribute('aria-current','true');
  b.addEventListener('click',function(){set(l[0]);o.remove();cb&&cb(l[0])});li.appendChild(b);ul.appendChild(li)});
 function close(){o.remove();D.removeEventListener('keydown',esc)}function esc(e){if(e.key==='Escape')close()}
 o.querySelector('h2 button').addEventListener('click',close);o.addEventListener('click',function(e){if(e.target===o)close()});D.addEventListener('keydown',esc);
 D.body.appendChild(o);var f=o.querySelector('[aria-current=true]')||o.querySelector('li button');f&&f.focus()}
W.CATX_LANG={list:LIST,get:get,set:set,locale:locale,open:open};
function hasSwitcher(){return !!D.querySelector('.lai-sw,.gtranslate_wrapper,.gt_switcher,.gt_selector,.pll-switcher-select,.lang-item,#catx-vl-switch,.la-lang,.lang-switch,[class*=lang-switch],[class*=langswitch]')}
function btn(){addX();
 /* existing switcher: remember its choice for the mic, no second button */
 D.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[hreflang],a[lang],.lang-item a,[data-gt-lang]');if(a){var c=(a.getAttribute('data-gt-lang')||a.getAttribute('hreflang')||a.getAttribute('lang')||'').toLowerCase().split('-')[0];if(c)set(c==='tl'?'fil':c)}},true);
 if(D.getElementById('catx-lang-btn'))return;
 css();var b=D.createElement('button');b.type='button';b.id='catx-lang-btn';var c=cur();
 b.innerHTML='<span aria-hidden="true">🌐</span><span class="t"></span><span aria-hidden="true">▾</span>';b.querySelector('.t').textContent=(c==='fil'?'FIL':c.toUpperCase().slice(0,2));
 b.setAttribute('aria-label','Language: '+((LIST.filter(function(l){return l[0]===c})[0]||[0,'English'])[1]));b.setAttribute('aria-haspopup','dialog');
 B=b;b.addEventListener('click',function(){open(go)});
 var t=D.querySelector('.menu-toggle:not([style*="display: none"]),.wp-block-navigation__responsive-container-open');
 if(t&&t.offsetParent){t.parentNode.insertBefore(b,t)}
 else{var h=D.querySelector('header,.site-header,.topbar,.appbar,[class*=header]');
  if(h){var row=[].filter.call(h.querySelectorAll('nav,.main-navigation ul,.inside-header'),function(n){return n.offsetParent})[0]||h;row.appendChild(b)}}
 /* f902: copy the Menu button colour now and again after load. At DOMContentLoaded the toggle can still be its
    pre-CSS (dark) colour, which left the language button dark on the dark green mobile bar; re-reading the toggle
    on load (and once more shortly after, for late theme CSS) keeps the button matching the Menu button. */
 function paint(){var m=D.querySelector('.menu-toggle:not([style*="display: none"]),.wp-block-navigation__responsive-container-open');if(m&&m.offsetParent){b.style.color=getComputedStyle(m).color;return}var a=D.querySelector('header a,.site-header a');if(a)b.style.color=getComputedStyle(a).color}
 paint();W.addEventListener('load',paint);setTimeout(paint,400);setTimeout(paint,1500);
}
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',btn);else btn();
})();

