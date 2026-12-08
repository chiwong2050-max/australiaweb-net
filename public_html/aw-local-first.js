/* t2628u local-first: client-only, no cookies/IP/redirect, same HTML for Googlebot */
(function(){
'use strict';
var W=window,D=document,N=W.navigator||{};
if(!D||!N)return;
if(/Googlebot|Google-InspectionTool|bingbot|DuckDuckBot|Baiduspider|YandexBot|Applebot|Slurp|GPTBot|ClaudeBot|Bytespider|CCBot|petalsearch|SemrushBot|AhrefsBot|MJ12bot|DotBot/i.test(N.userAgent||''))return;
var LS='aw_lf',I18N=null,SITE=null,TZP='',pref=null;
function jget(){try{var s=W.localStorage.getItem(LS);return s?JSON.parse(s):null}catch(e){return null}}
function jset(v){try{W.localStorage.setItem(LS,JSON.stringify(v))}catch(e){}}
function norm(t){t=(t||'').toLowerCase().replace(/_/g,'-');if(/^zh-(hant|tw|hk|mo)/.test(t)||t==='zh-hant')return'zh-hant';if(/^zh/.test(t))return'zh';t=t.split('-')[0];return(t==='fil'||t==='tl')?'tl':((t==='nb'||t==='nn')?'no':t)}
function tzCC(){var z='';try{z=Intl.DateTimeFormat().resolvedOptions().timeZone||''}catch(e){}if(!z||!TZP)return'';var i,p,idx,cont,rest,k,item,cc,city,segs=TZP.split(';');
for(i=0;i<segs.length;i++){p=segs[i];idx=p.indexOf('/');if(idx<0)continue;cont=p.slice(0,idx+1);rest=p.slice(idx+1).split(',');
for(k=0;k<rest.length;k++){item=rest[k];if(!item)continue;cc=item.slice(-2);city=item.slice(0,-2);if(cont+city===z)return cc.toUpperCase()}}return''}
function region(l){try{var r=new Intl.Locale(l).maximize().region;if(r)return r.toUpperCase()}catch(e){}
return({el:'GR',ja:'JP',ko:'KR',th:'TH',vi:'VN',id:'ID',hi:'IN',tr:'TR',uk:'UA',ru:'RU',pl:'PL',sw:'KE',ne:'NP',pa:'IN',ta:'IN',ur:'PK',fa:'IR',ms:'MY',tl:'PH',it:'IT',de:'DE',nl:'NL',fr:'FR',es:'ES',pt:'PT',ar:'SA'}[norm(l)]||'')}
function pathLang(){var m=(location.pathname||'').match(/^\/(zh-hant|zh-hans|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl|el|pa|ne|ur|fa|tr|ta|pl|ru|uk|sw|bn|mr|te|he|ro|ha|am|yo|my|az|uz|zu|so|km|si|hu|cs|sv|sr|kk|hy|bg|da|fi|no|sk|hr|ka|lt|lv)(?=\/|$)/);return m?norm(m[1]==='zh-hans'?'zh':m[1]):''}
function detect(){pref=jget()||{};var tzc=tzCC(),pl=pathLang(),nav=N.languages&&N.languages.length?N.languages:[N.language||'en'],lang='en',i,n;
for(i=0;i<nav.length;i++){n=norm(nav[i]);if(n&&n!=='en'){lang=n;break}}
if(pref.preferEn)return{lang:'en',cc:(pref.cc||tzc||'').toUpperCase(),from:'en',tzc:tzc,path:pl};
if(pref.lang)return{lang:norm(pref.lang),cc:(pref.cc||tzc||region(pref.lang)).toUpperCase(),from:'ls',path:pl,tzc:tzc};
var cc2='';if(lang&&lang!=='en')cc2=region(lang)||tzc;else cc2=tzc||'';return{lang:pl||lang,cc:(cc2||'').toUpperCase(),from:'nav',path:pl,tzc:tzc}}
function st(lang){var S=(I18N&&I18N.S)||{};return S[lang]||S.en||{s:'Showing {n} content first',c:'change',v:'View this page in {l}',f:'For you',k:'Keep English first',x:'Close'}}
function nm(lang){return(I18N&&I18N.L&&I18N.L[lang])||lang}
function fill(t,a){return(t||'').replace(/\{n\}/g,a.n||'').replace(/\{l\}/g,a.l||'')}
function alts(){var r={},nodes=D.querySelectorAll('link[rel="alternate"][hreflang],.awi18n-foot a[hreflang],.lai-sw a[hreflang]'),i,a,c;
for(i=0;i<nodes.length;i++){a=nodes[i];c=norm(a.getAttribute('hreflang')||'');if(c&&c!=='x'&&a.href)r[c]=a.href}return r}
function inOnly(only){if(!only||!only.length)return true;var p=location.pathname||'/',i,o;for(i=0;i<only.length;i++){o=only[i];if(o==='/'&&(p==='/'||p===''))return true;if(o!=='/'&&(p===o||p.indexOf(o)===0))return true}return false}
function fj(u){return fetch(u,{credentials:'omit',cache:'force-cache'}).then(function(r){return r.ok?r.json():null}).catch(function(){return null})}
function css(){if(D.getElementById('aw-lf-css'))return;var s=D.createElement('style');s.id='aw-lf-css';s.textContent=
'#aw-lf-bar{position:fixed;z-index:99990;left:50%;bottom:12px;transform:translateX(-50%);max-width:min(640px,calc(100% - 24px));box-sizing:border-box;background:#0f172a;color:#f8fafc;border-radius:999px;padding:8px 14px 8px 16px;font:14px/1.35 system-ui,sans-serif;box-shadow:0 8px 28px rgba(15,23,42,.28);display:flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:center}'+
'#aw-lf-bar[dir=rtl]{flex-direction:row-reverse}#aw-lf-bar a,#aw-lf-bar button{color:#93c5fd;background:0;border:0;padding:0;font:inherit;cursor:pointer;text-decoration:underline}'+
'#aw-lf-bar a.cta{color:#0f172a;background:#fde68a;text-decoration:none;border-radius:999px;padding:4px 10px;font-weight:650}'+
'#aw-lf-bar .x{color:#cbd5e1;text-decoration:none;margin-inline-start:4px;font-size:16px;line-height:1}'+
'#aw-lf-panel{margin:12px 0 16px;padding:14px 16px;border:1px solid #e2e8f0;border-radius:12px;background:#fffbeb}'+
'#aw-lf-panel h2{margin:0 0 8px;font-size:1.1em}#aw-lf-panel ul{margin:0;padding:0 0 0 1.1em}#aw-lf-panel li{margin:.25em 0}'+
'@media(max-width:600px){#aw-lf-bar{border-radius:16px;bottom:8px}}';
D.head.appendChild(s)}
function openPicker(){var b=D.getElementById('catx-lang-btn')||D.querySelector('#catx-lang-btn,button.catx-lang-btn');if(b){try{b.click()}catch(e){}}
var bar=D.getElementById('aw-lf-bar');if(!bar||D.getElementById('aw-lf-keep'))return;
var k=D.createElement('button');k.id='aw-lf-keep';k.type='button';k.textContent=st(bar.getAttribute('data-lang')||'en').k;
k.onclick=function(){pref=pref||{};pref.preferEn=1;jset(pref);hide()};bar.appendChild(k)}
function hide(){var b=D.getElementById('aw-lf-bar');if(b)b.remove();pref=pref||{};pref.hide=1;jset(pref)}
function bar(d,opt){if((pref&&(pref.hide||pref.preferEn))||D.getElementById('aw-lf-bar'))return;
var lang=d.lang||'en',s=st(lang),name=opt.name||nm(lang);if(!name||(lang==='en'&&!opt.hub&&!opt.alt))return;
css();var el=D.createElement('div');el.id='aw-lf-bar';el.setAttribute('role','region');el.setAttribute('data-lang',lang);if(/^(ar|ur|fa|he)$/.test(lang))el.dir='rtl';
var msg=D.createElement('span');msg.textContent=fill(s.s,{n:name});
var ch=D.createElement('button');ch.type='button';ch.textContent=s.c;ch.onclick=openPicker;
el.appendChild(msg);el.appendChild(D.createTextNode(' · '));el.appendChild(ch);
if(opt.hub&&opt.hub.url){var a=D.createElement('a');a.className='cta';a.href=opt.hub.url;a.textContent=opt.hub.title||opt.name;el.appendChild(a)}
if(opt.alt&&lang!=='en'&&!d.path){var v=D.createElement('a');v.href=opt.alt;v.lang=lang;v.textContent=fill(s.v,{l:nm(lang)});el.appendChild(v)}
var x=D.createElement('button');x.className='x';x.type='button';x.setAttribute('aria-label',s.x);x.textContent='×';x.onclick=hide;el.appendChild(x);
D.body.appendChild(el)}
function panel(d,feed){if(!feed||(!feed.hub&&!(feed.items&&feed.items.length)))return;
var main=D.querySelector('main,.entry-content,.site-main,#content,article,.ezp,.hub')||D.body,lang=d.lang,s=st(lang);
var el=D.createElement('aside');el.id='aw-lf-panel';el.setAttribute('aria-label',s.f);
var h=D.createElement('h2');h.textContent=s.f+(feed.native||feed.country?(' — '+(feed.native||feed.country)):'');el.appendChild(h);
var ul=D.createElement('ul'),items=(feed.items||[]).slice(),seen={},i,it,li,a;
if(feed.hub)items.unshift(feed.hub);if(feed.langHub)items.push(feed.langHub);
for(i=0;i<items.length&&i<8;i++){it=items[i];if(!it||!it.url||seen[it.url])continue;seen[it.url]=1;li=D.createElement('li');a=D.createElement('a');a.href=it.url;a.textContent=it.title+(it.n?(' ('+Number(it.n).toLocaleString()+')'):'');li.appendChild(a);ul.appendChild(li)}
if(!ul.firstChild)return;el.appendChild(ul);
var slot=D.querySelector('h1');
if(slot&&slot.parentNode){if(slot.nextSibling)slot.parentNode.insertBefore(el,slot.nextSibling);else slot.parentNode.appendChild(el)}
else main.insertBefore(el,main.firstChild)}
function reorder(paths){if(!paths||!paths.length)return;var i,j,p,as,a,item,par,seen={};
for(i=0;i<paths.length;i++){p=paths[i];if(!p)continue;as=D.querySelectorAll('a[href*="'+p.replace(/"/g,'')+'"]');
for(j=0;j<as.length;j++){a=as[j];item=a.closest('li,article,.card,.chip,tr');if(!item||!item.parentNode)continue;par=item.parentNode;
if(par.closest('nav,header,footer,#aw-lf-bar,#aw-lf-panel,.awi18n-foot'))continue;if(seen[par])continue;seen[par]=1;
if(par.firstElementChild!==item)par.insertBefore(item,par.firstElementChild)}}}
function go(){var d=detect();if(SITE&&SITE.only&&!inOnly(SITE.only))return;if(pref&&pref.preferEn)return;
var A=alts(),lang=d.lang,cc=(d.cc||'').toLowerCase();
Promise.all([cc?fj('/local-first/'+cc+'.json'):Promise.resolve(null),(lang&&lang!=='en')?fj('/local-first/lang/'+lang+'.json'):Promise.resolve(null)]).then(function(xs){
var feed=xs[0]||xs[1]||{},name=feed.native||feed.country||(lang!=='en'?nm(lang):''),hub=feed.hub||feed.langHub||null,alt=(lang!=='en'&&A[lang])?A[lang]:'',paths=[];
if(hub&&hub.url){try{paths.push(new URL(hub.url,location.origin).pathname)}catch(e){paths.push(hub.url)}}
if(feed.paths)paths=paths.concat(feed.paths);
if(SITE&&SITE.hubPattern&&cc)paths.push(SITE.hubPattern.replace('{cc}',cc).replace('{CC}',cc.toUpperCase()));
if(!name&&!hub&&!alt)return;
if(d.path===lang&&!hub&&!feed.items)return;
var quiet=(lang==='en'&&(!d.cc||d.cc==='AU')&&!alt);
if(!quiet)bar(d,{name:name,hub:hub,alt:alt});
reorder(paths);
if(!quiet&&((location.pathname||'/')==='/'||(SITE&&SITE.panelOn&&inOnly(SITE.panelOn))))panel(d,feed)})}
function boot(){Promise.all([fj('/local-first/i18n.json'),fj('/local-first/site.json'),fj('/local-first/tz.json')]).then(function(xs){
I18N=xs[0]||{L:{},S:{}};SITE=xs[1]||{};TZP=(xs[2]&&(typeof xs[2]==='string'?xs[2]:xs[2].p||xs[2].tz))||'';
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',go);else go()})}
boot();
})();
