<?php
/* Plugin Name: AW one language picker – EN button lists our real translated pages first (English, 简体中文, 繁體中文, 日本語, 한국어, Deutsch, Français, Español, Bahasa Indonesia, Tiếng Việt), then "More languages (auto-translate)…" via the existing GTranslate. Hides the old GTranslate menu dropdown (plugin kept). 2026-10-31. Undo: /root/bk/aw-langpicker-20261031/UNDO.sh */
if(!defined('ABSPATH'))exit;
if(defined('WP_CLI')||is_admin()||(($_SERVER['REQUEST_METHOD']??'GET')!=='GET'))return;
if(preg_match('#^/(wp-json|wp-admin|wp-login|i18n-sitemap|[^?]*\.(xml|txt|js|css|json)$)#',(string)($_SERVER['REQUEST_URI']??'')))return;
function awlp_tag(){$f=dirname(ABSPATH).'/private/i18n/manifest.json';$m=is_readable($f)?json_decode(file_get_contents($f),true):[];$P=[];
 foreach(($m['pages']??[]) as $p=>$i)if(!empty($i['langs']))$P[$p]=array_values($i['langs']);
 /* speed-20261203: the page only ever reads P[currentPath]; send just that entry (was ~274KB inline on every page). Undo: /root/bk/speed-20261203/australiaweb/UNDO.sh */
 $rp=(string)parse_url((string)($_SERVER['REQUEST_URI']??'/'),PHP_URL_PATH);
 if(preg_match('#^/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl)(/.*)$#',$rp,$mm0))$rp=$mm0[2];
 $rpd=rawurldecode($rp);$Q=[];
 foreach($P as $k=>$v){ if($k===$rp||rawurldecode((string)$k)===$rpd){ $Q[$k]=$v; } }
 $P=$Q;
 $js=<<<'JS'
(function(){var D=document,W=window,P=__P__;
var L=[['en','English'],['zh','简体中文','zh-CN'],['zh-hant','繁體中文','zh-TW'],['ja','日本語','ja'],['ko','한국어','ko'],['de','Deutsch','de'],['fr','Français','fr'],['es','Español','es'],['id','Bahasa Indonesia','id'],['vi','Tiếng Việt','vi'],['hi','हिन्दी','hi'],['th','ไทย','th'],['ms','Bahasa Melayu','ms'],['it','Italiano','it'],['nl','Nederlands','nl'],['pt','Português','pt'],['ar','العربية','ar'],['tl','Filipino','tl']];
var path=location.pathname,mm=path.match(/^\/(zh-hant|zh|ja|ko|de|fr|es|id|vi|hi|th|ms|it|nl|pt|ar|tl)(\/.*)$/),cur=mm?mm[1]:'en',base=mm?mm[2]:path;
function gtOn(){return /(^| )translated-(ltr|rtl)( |$)/.test(D.documentElement.className)}
function gtCk(){var m=D.cookie.match(/(?:^|; )googtrans=\/[^\/]+\/([A-Za-z-]+)/);return m&&m[1]!=='en'?m[1]:null}
function gtCur(){if(!gtOn())return null;var l=D.documentElement.lang||'';return /^zh-(tw|hant|hk)/i.test(l)?'zh-TW':/^zh/i.test(l)?'zh-CN':(l&&!/^en/i.test(l)?l:gtCk())}
function pxy(v){var h=location.hostname.replace(/-/g,'--').replace(/\./g,'-');return 'https://'+h+'.translate.goog'+base+'?_x_tr_sl=en&_x_tr_tl='+encodeURIComponent(v)+'&_x_tr_hl='+encodeURIComponent(v)}
function clrGT(){try{localStorage.removeItem('__GT_TRANSLATE_LANGS')}catch(e){}var h=location.hostname;['',';domain='+h,';domain=.'+h.replace(/^www\./,'')].forEach(function(d){D.cookie='googtrans=;path=/;max-age=0'+d})}
function setLang(c){try{localStorage.setItem('catx_vl_lang',c==='zh-hant'?'zh':c)}catch(e){}D.cookie='catx_lang='+(c==='zh-hant'?'zh':c)+';path=/;max-age=31536000;samesite=lax'}
function href(c){if(c==='en')return base;if((P[base]||[]).indexOf(c)>=0)return '/'+c+base;return null}
function gtList(){var r=[],seen={};[].forEach.call(D.querySelectorAll('select.gt_selector option,[data-gt-lang]'),function(o){var v=o.getAttribute('data-gt-lang')||(o.value.split('|')[1]||''),t=(o.textContent||o.getAttribute('title')||v).trim();if(v&&!seen[v]&&v!=='en'){seen[v]=1;r.push([v,t])}});return r.sort(function(a,b){return a[1].localeCompare(b[1])})}
function autoTr(v){if(!v)return;if(typeof W.doGTranslate==='function'&&!mm){W.doGTranslate('en|'+v);close();setTimeout(lab,300);setTimeout(function(){if(!gtOn()){clrGT();location.href=pxy(v)}},7000);return}try{localStorage.setItem('__GT_TRANSLATE_LANGS',JSON.stringify({srcLang:'en',tgtLang:v}))}catch(e){}D.cookie='googtrans=/en/'+v+';path=/';location.href=base}
function css(){if(D.getElementById('awlp-css'))return;var s=D.createElement('style');s.id='awlp-css';s.textContent=
'#awlp{position:fixed;inset:0;z-index:100003;background:rgba(15,23,42,.6);display:flex;align-items:flex-end;justify-content:center}#awlp .bx{background:#fff;color:#0f172a;width:100%;max-width:440px;max-height:85vh;overflow:auto;border-radius:18px 18px 0 0;padding:12px 14px 20px;font:16px/1.3 system-ui,sans-serif;box-sizing:border-box}@media(min-width:600px){#awlp{align-items:center}#awlp .bx{border-radius:18px}}#awlp h2{font-size:17px;margin:2px 4px 10px;display:flex;justify-content:space-between;align-items:center}#awlp h2 button{all:unset;cursor:pointer;width:44px;height:44px;text-align:center;font-size:26px}#awlp ul{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:1fr 1fr;gap:8px}#awlp a.o,#awlp button.o{all:unset;box-sizing:border-box;cursor:pointer;display:flex;align-items:center;width:100%;min-height:48px;padding:0 14px;border:1px solid #d6dde6;border-radius:12px;background:#f8fafc;color:#0f172a}#awlp a.o[aria-current=true]{border-color:#0f5132;background:#e8f5ee;font-weight:700}#awlp hr{border:0;border-top:1px solid #e2e8f0;margin:12px 0}#awlp .more{width:100%;justify-content:center}#awlp select{width:100%;font-size:16px;padding:12px;border-radius:12px;border:1px solid #d6dde6;margin-top:8px}#awlp small{display:block;color:#64748b;margin-top:6px;font-size:13px}';D.head.appendChild(s)}
var O=null;function close(){if(O){O.remove();O=null}}
function open(){css();close();O=D.createElement('div');O.id='awlp';O.setAttribute('role','dialog');O.setAttribute('aria-modal','true');O.setAttribute('translate','no');O.className='notranslate';
O.innerHTML='<div class="bx"><h2><span>Language · 语言</span><button type="button" aria-label="Close">×</button></h2><ul></ul><hr><button type="button" class="o more">More languages (auto-translate)…</button><div class="mx"></div></div>';
var ul=O.querySelector('ul'),g=gtCur();L.forEach(function(l){var h=href(l[0]),li=D.createElement('li'),a=D.createElement('a');a.className='o';a.lang=l[0]==='zh'?'zh-Hans':l[0]==='zh-hant'?'zh-Hant':l[0];a.textContent=l[1];
 if(!g&&l[0]===cur)a.setAttribute('aria-current','true');
 a.href=h||base;a.addEventListener('click',function(e){setLang(l[0]);clrGT();if(!h&&l[2]){e.preventDefault();autoTr(l[2])}else if(g){e.preventDefault();location.href=a.href}});li.appendChild(a);ul.appendChild(li)});
O.querySelector('h2 button').onclick=close;O.addEventListener('click',function(e){if(e.target===O)close()});
O.querySelector('.more').onclick=function(){var x=O.querySelector('.mx'),G=gtList();if(!G.length){autoTr('');return}var s=D.createElement('select');s.innerHTML='<option value="">Choose a language…</option>';G.forEach(function(o){var op=D.createElement('option');op.value=o[0];op.textContent=o[1];if(o[0]===g)op.selected=true;s.appendChild(op)});s.onchange=function(){if(s.value)autoTr(s.value)};x.innerHTML='';x.appendChild(s);var sm=D.createElement('small');sm.textContent='Machine translation by Google, may contain errors.';x.appendChild(sm);s.focus()};
D.body.appendChild(O);D.addEventListener('keydown',function k(e){if(e.key==='Escape'){close();D.removeEventListener('keydown',k)}});}
D.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('#catx-lang-btn');if(!b)return;e.preventDefault();e.stopImmediatePropagation();open()},true);
function lab(){var b=D.getElementById('catx-lang-btn'),t=b&&b.querySelector('.t');if(!t)return;b.classList.add('notranslate');b.setAttribute('translate','no');var g=gtCur(),x=g?(g==='zh-TW'?'繁':g==='zh-CN'?'中':g.slice(0,2).toUpperCase()):(cur==='zh-hant'?'繁':cur==='zh'?'中':cur.toUpperCase());if(t.textContent!==x)t.textContent=x}
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',lab);else lab();setTimeout(lab,800);setTimeout(lab,2000);try{new MutationObserver(lab).observe(D.documentElement,{attributes:true,attributeFilter:['class','lang']});D.addEventListener('DOMContentLoaded',function(){var b=D.getElementById('catx-lang-btn');if(b)new MutationObserver(lab).observe(b,{childList:true,subtree:true,characterData:true})})}catch(e){}
/* stale googtrans cookie but page never translated: drop it so the label and page agree */
setTimeout(function(){if(gtCk()&&!gtOn()&&!mm){clrGT();lab()}},9000);
})();
JS;
 return '<style id="awlp-hide">li.menu-item-gtranslate,.gtranslate_wrapper .gt_float_switcher{display:none!important}</style><script id="awlp-js">'.str_replace('__P__',wp_json_encode($P?:new stdClass),$js).'</script>';}
ob_start(function($h){if(stripos($h,'</body>')===false||strpos($h,'id="awlp-js"')!==false||stripos($h,'<html')===false)return $h;$p=strripos($h,'</body>');return substr($h,0,$p).awlp_tag().substr($h,$p);});
