/* CatalystX voice search + language detect. Free, on-device, no keys. */
(function(){
'use strict';
var D=document,W=window,LS=W.localStorage;
function ls(k,v){try{if(v===undefined)return LS.getItem(k);LS.setItem(k,v)}catch(e){return null}}
var pageLang=(D.documentElement.lang||'en').toLowerCase();
var navLangs=(navigator.languages&&navigator.languages.length?navigator.languages:[navigator.language||'en']).map(function(l){return String(l).toLowerCase()});
function base(l){return String(l||'').toLowerCase().split('-')[0]}
var NAMES={en:'English',es:'Español',zh:'中文',vi:'Tiếng Việt',ar:'العربية',pa:'ਪੰਜਾਬੀ',el:'Ελληνικά',it:'Italiano',hi:'हिन्दी',ko:'한국어',fr:'Français',de:'Deutsch',ja:'日本語'};
var ASK={es:['¿Ver esta página en español?','Ver'],zh:['用中文查看此页面？','查看'],vi:['Xem trang này bằng tiếng Việt?','Xem'],ar:['هل تريد عرض هذه الصفحة بالعربية؟','عرض'],pa:['ਕੀ ਇਹ ਪੰਨਾ ਪੰਜਾਬੀ ਵਿੱਚ ਵੇਖਣਾ ਹੈ?','ਵੇਖੋ'],el:['Προβολή αυτής της σελίδας στα ελληνικά;','Προβολή'],it:['Vedere questa pagina in italiano?','Vedi'],hi:['क्या यह पेज हिन्दी में देखें?','देखें'],ko:['이 페이지를 한국어로 보시겠습니까?','보기'],en:['View this page in English?','View']};
var ALSO={es:'También buscamos: ',zh:'同时搜索：',vi:'Cũng tìm: ',ar:'نبحث أيضًا عن: ',ko:'함께 검색: ',hi:'इसके लिए भी खोजा: ',pa:'ਇਸ ਲਈ ਵੀ ਖੋਜਿਆ: ',it:'Cerchiamo anche: ',el:'Αναζητούμε επίσης: ',en:'Also searching for: '};
var MICL={es:'Buscar por voz',zh:'语音搜索',vi:'Tìm bằng giọng nói',ar:'البحث الصوتي',ko:'음성 검색',hi:'आवाज़ से खोजें',pa:'ਆਵਾਜ਼ ਨਾਲ ਖੋਜੋ',it:'Cerca con la voce',el:'Φωνητική αναζήτηση',en:'Search by voice'};

/* hreflang alternates */
var alts=[];
[].forEach.call(D.querySelectorAll('link[rel=alternate][hreflang]'),function(l){var h=l.getAttribute('hreflang');if(h&&h!=='x-default')alts.push({hl:h,b:base(h),href:l.href})});

/* Visitor's preferred language (explicit choice wins) */
var chosen=ls('catx_vl_lang');
var visitor=chosen||base(navLangs[0]);

/* ---- Voice search ---- */
var SR=W.SpeechRecognition||W.webkitSpeechRecognition;
function recogLang(){
  try{var ch=W.CATX_LANG&&W.CATX_LANG.get();if(ch&&W.CATX_LANG.locale(ch))return W.CATX_LANG.locale(ch)}catch(x){}
  var pb=base(pageLang);
  // page language if translated page; else visitor's full locale
  if(pb!=='en')return D.documentElement.lang||pb;
  if(base(navLangs[0])!=='en')return navLangs[0];
  return D.documentElement.lang||'en-US';
}
var SEL='.lals-input,input.catx-loc,input[type=search],input[name=s],input[name=q],input[name=keyword],input[role=searchbox],form[role=search] input[type=text]'+(/aussieplatform/.test(location.hostname)?',form[method=get] input[name=suburb]:not([required])':'');
function eligible(i){
  if(i.dataset.catxMic||i.type==='hidden'||i.type==='checkbox'||i.type==='radio'||i.disabled||i.readOnly)return false;
  var f=i.form; if(f&&String(f.method).toLowerCase()==='post')return false;
  if(i.closest('#fb-form,.catx-no-mic'))return false;
  return true;
}
function addMic(inp){
  if(!eligible(inp))return; inp.dataset.catxMic='1';
  var wrap=inp.parentNode;
  if(!wrap.classList.contains('catx-vl-wrap')){
    var w=D.createElement('span');w.className='catx-vl-wrap';
    var cs=getComputedStyle(inp); if(cs.display==='inline-block'||cs.display==='inline'){w.style.display='inline-block';w.style.width=inp.offsetWidth?inp.offsetWidth+'px':''}
    if(cs.flexGrow&&cs.flexGrow!=='0'){w.style.flex=cs.flex}
    wrap.insertBefore(w,inp);w.appendChild(inp);wrap=w;
  }
  var b=D.createElement('button');b.type='button';b.className='catx-mic';
  var lab=MICL[lkey()]||MICL[base(pageLang)]||MICL[visitor]||MICL.en;
  b.setAttribute('aria-label',lab);b.title=lab;b.textContent='🎤';
  wrap.appendChild(b);
  var rec=null;
  b.addEventListener('click',function(e){
    e.preventDefault();e.stopPropagation();
    if(rec){try{rec.stop()}catch(x){}return}
    var ov=micOverlay(),finalT='',gotErr=null,cancelled=false;OV.mic=b;
    ov.cancel=function(){cancelled=true;try{rec&&rec.abort()}catch(x){}ov.hide()};
    try{rec=new SR()}catch(x){ov.msg(MSG('unsupported'));return}
    rec.lang=recogLang();rec.interimResults=true;rec.maxAlternatives=1;rec.continuous=false;
    rec.onstart=function(){b.classList.add('on');b.setAttribute('aria-pressed','true');ov.listen()};
    rec.onresult=function(ev){var t='';for(var k=0;k<ev.results.length;k++){t+=ev.results[k][0].transcript;if(ev.results[k].isFinal)finalT=t}inp.value=t;ov.heard(t);inp.dispatchEvent(new Event('input',{bubbles:true}))};
    rec.onerror=function(ev){gotErr=ev&&ev.error||'error'};
    rec.onend=function(){b.classList.remove('on');b.removeAttribute('aria-pressed');rec=null;var cxvbad=new RegExp('(^|[^a-z])(fuck|f\\*+k?|shit|sh\\*+t|cunt|c\\*+t|bitch|bastard|dickhead|wank|asshole|arsehole|motherf|slut|whore|faggot|nigg|retard|porn|\\w\\*{2,}\\w*)','i');if(inp&&cxvbad.test(inp.value)){inp.value='';inp.placeholder='Try: cafe, plumber or doctor';try{inp.dispatchEvent(new Event('input',{bubbles:true}));inp.focus();}catch(e){}return;}
      if(cancelled)return;
      var v=(finalT||inp.value).trim();
      if(!v){ov.msg(MSG(gotErr==='not-allowed'||gotErr==='service-not-allowed'?'denied':gotErr==='network'?'network':gotErr==='audio-capture'?'nomic':'nospeech'));return}
      ov.hide(); inp.value=v; try{inp.focus()}catch(x){}
      inp.dispatchEvent(new Event('change',{bubbles:true}));
      if(inp.matches('.lals-input,.catx-loc')){inp.dispatchEvent(new Event('input',{bubbles:true}));return}
      var f=inp.form; if(f){ /* t878: never auto-submit; guide user to location then Search */
        var sb=f.querySelector('.cxs-go,.lus-go,[type=submit],button:not([type=button]):not(.catx-mic)');
        var lc=f.querySelector('.lals-input,.catx-loc,[name=lus_loc],[name=in_loc],[name=city],[name=town],[name=state],[name=r]');
        if(!document.getElementById('cxv-st')){var st=document.createElement('style');st.id='cxv-st';st.textContent='.cxv-hl{outline:3px solid #f5a623!important;outline-offset:2px;animation:cxvp 1s 3}@keyframes cxvp{50%{outline-color:transparent}}.cxv-tip{position:fixed;left:12px;right:12px;bottom:84px;z-index:99999;background:#222;color:#fff;padding:12px 14px;border-radius:12px;font-size:15px;text-align:center;box-shadow:0 4px 14px rgba(0,0,0,.3)}';document.head.appendChild(st);}
        var tip=document.createElement('div');tip.className='cxv-tip';tip.textContent='\u201c'+v+'\u201d \u2013 '+(lc?'now type or pick an area, then tap Search':'tap Search when ready');document.body.appendChild(tip);setTimeout(function(){tip.remove()},6000);
        [lc,sb].forEach(function(e){if(e){e.classList.add('cxv-hl');setTimeout(function(){e.classList.remove('cxv-hl')},6000)}});
        var t=lc||sb;if(t){try{t.scrollIntoView({block:'center',behavior:'smooth'})}catch(x){} if(lc&&lc.tagName!=='SELECT')setTimeout(function(){try{lc.focus()}catch(x){}},350);}
        return; }
      else inp.dispatchEvent(new KeyboardEvent('keydown',{key:'Enter',keyCode:13,bubbles:true}));
    };
    ov.wait();
    try{rec.start()}catch(x){rec=null;ov.msg(MSG('denied'))}
  });
}
function MSG(k){var M={
  listen:'Listening… speak now',wait:'Starting the microphone…',cancel:'Cancel',close:'OK',again:'Try again',
  denied:'The microphone is blocked. Tap the 🔒 lock (or ⓘ) next to the web address, choose Permissions → Microphone → Allow, then reload the page and tap 🎤 again.',
  nospeech:'We didn’t hear anything. Tap 🎤 and say what you’re looking for, e.g. “cafe” or “plumber”.',
  network:'Voice search needs an internet connection. Please check your connection and try again.',
  nomic:'No microphone was found on this device.',
  unsupported:'Voice search isn’t supported in this browser. Try Chrome, Edge or Safari, or just type your search.'};return M[k]||k}
var OV=null;
function micOverlay(){
  if(!OV){var s=D.createElement('style');s.textContent='#catx-mic-ov{position:fixed;inset:0;z-index:100001;background:rgba(15,23,42,.82);display:none;align-items:center;justify-content:center;padding:20px}#catx-mic-ov.show{display:flex}#catx-mic-ov .bx{background:#fff;color:#111827;border-radius:20px;padding:28px 22px;max-width:360px;width:100%;text-align:center;font:17px/1.4 system-ui,sans-serif;box-shadow:0 20px 50px rgba(0,0,0,.4)}#catx-mic-ov .mc{width:96px;height:96px;border-radius:50%;margin:0 auto 16px;background:#e5e7eb;display:flex;align-items:center;justify-content:center;font-size:46px}#catx-mic-ov.on .mc{background:#ef4444;animation:catxpulse 1.1s infinite}#catx-mic-ov .t{font-weight:700;font-size:20px;margin-bottom:6px}#catx-mic-ov .h{min-height:1.4em;color:#2563eb;font-style:italic;margin-bottom:14px}#catx-mic-ov button{all:unset;cursor:pointer;background:#111827;color:#fff;border-radius:999px;padding:10px 22px;font-weight:600;margin:4px}';D.head.appendChild(s);
    OV=D.createElement('div');OV.id='catx-mic-ov';OV.setAttribute('role','dialog');OV.setAttribute('aria-live','assertive');
    OV.innerHTML='<div class="bx"><div class="mc">🎤</div><div class="t"></div><div class="h"></div><button type="button" class="c"></button><div><a href="#" class="al" style="display:inline-block;min-height:44px;line-height:44px;color:#2563eb;font-size:15px;text-decoration:underline">Speaking another language?</a></div></div>';D.body.appendChild(OV);
    OV.querySelector('.al').addEventListener('click',function(e){e.preventDefault();var mb=OV.mic;if(!W.CATX_LANG){return}try{OV.api.cancel()}catch(x){}W.CATX_LANG.open(function(){if(mb)setTimeout(function(){mb.click()},250)})});
    OV.querySelector('.c').addEventListener('click',function(){OV.api.cancel()});}
  var t=OV.querySelector('.t'),h=OV.querySelector('.h'),c=OV.querySelector('.c');
  var api={show:function(){OV.classList.add('show')},hide:function(){OV.classList.remove('show','on')},
    wait:function(){t.textContent=MSG('wait');h.textContent='';c.textContent=MSG('cancel');OV.classList.remove('on');api.show()},
    listen:function(){var sf=OV.querySelector('.sf');if(!sf){sf=D.createElement('div');sf.className='sf';sf.style.cssText='margin:10px 0 4px;font-size:14px;color:#b45309;font-weight:600';OV.querySelector('.bx').insertBefore(sf,OV.querySelector('.c'))}sf.textContent='⚠️ '+(SAFE[lkey()]||SAFE.en);t.textContent=MSG('listen');c.textContent=MSG('cancel');OV.classList.add('on');api.show()},
    heard:function(x){h.textContent='“'+x+'”'},
    msg:function(m){OV.classList.remove('on');t.textContent=m;h.textContent='';c.textContent=MSG('close');api.cancel=api.hide;api.show()}};
  OV.api=api;return api;
}
function scan(){ if(!SR||W.isSecureContext===false)return; [].forEach.call(D.querySelectorAll(SEL),addMic) }

/* ---- Language suggestion banner ---- */
function banner(){
  if(!alts.length||ls('catx_vl_dismiss'))return;
  var pb=base(pageLang); if(chosen&&chosen===pb)return;
  for(var i=0;i<navLangs.length;i++){
    var nb=base(navLangs[i]); if(nb===pb)return; // already in a preferred language
    var a=null; alts.forEach(function(x){if(!a&&x.b===nb)a=x});
    if(a&&a.href.split('#')[0]!==location.href.split('#')[0]){
      var t=ASK[nb]||[(NAMES[nb]||nb)+'?','→'];
      var d=D.createElement('div');d.id='catx-vl-banner';d.setAttribute('role','dialog');d.setAttribute('lang',a.hl);d.dir=(nb==='ar')?'rtl':'ltr';
      d.innerHTML='<span></span><a></a><button type="button" aria-label="Close">×</button>';
      d.firstChild.textContent=t[0];var l=d.children[1];l.textContent=t[1];l.href=a.href;l.hreflang=a.hl;
      l.addEventListener('click',function(){ls('catx_vl_lang',nb)});
      d.children[2].addEventListener('click',function(){ls('catx_vl_dismiss','1');ls('catx_vl_lang',pb);d.remove()});
      D.body.appendChild(d);return;
    }
    if(nb==='en')return;
  }
}
/* ---- Compact switcher (only if the theme has none) ---- */
function switcher(){
  if(alts.length<1)return;
  if(D.querySelector('body a[hreflang]:not(#catx-vl-banner a), .la-lang, .lang-switch, .aw-lang, [class*=lang-switch], [class*=langswitch]'))return;
  var s=D.createElement('div');s.id='catx-vl-switch';
  var sel=D.createElement('select');sel.setAttribute('aria-label','Language');
  var have={};alts.forEach(function(a){if(have[a.b])return;have[a.b]=1;var o=D.createElement('option');o.value=a.href;o.textContent=NAMES[a.b]||a.hl;o.lang=a.hl;if(a.b===base(pageLang))o.selected=true;sel.appendChild(o)});
  if(sel.options.length<2)return;
  sel.addEventListener('change',function(){var o=sel.options[sel.selectedIndex];ls('catx_vl_lang',base(o.lang));location.href=o.value});
  s.appendChild(sel);D.body.appendChild(s);
}
/* ---- "also searched for" note ---- */
function note(){
  var c=W.CATX_VL; if(!c||!c.hits||!c.hits.length)return;
  var lb=base(pageLang)!=='en'?base(pageLang):visitor;
  [].forEach.call(D.querySelectorAll(SEL),function(i){if(c.hits.length&&i.value&&i.value!==c.orig){i.value=c.orig}});
  var n=D.createElement('div');n.className='catx-vl-note';n.textContent=(ALSO[lb]||ALSO.en)+c.hits.join(', ');
  var t=D.querySelector('.directorist-archive-contents,.directorist-search-result,main,#main,.site-main,#content')||D.body;
  t.insertBefore(n,t.firstChild);
}


/* t1391: more languages, zh-Hant, matching voices, safety note */

var SAFE={en:'Don’t use while driving – pull over or ask a passenger.',zh:'驾驶时请勿使用——请靠边停车或请乘客帮忙。',zht:'駕駛時請勿使用——請靠邊停車或請乘客幫忙。',es:'No lo use mientras conduce: deténgase o pida ayuda a un pasajero.',vi:'Không sử dụng khi đang lái xe – hãy tấp vào lề hoặc nhờ hành khách.',ar:'لا تستخدمه أثناء القيادة – توقف جانبًا أو اطلب من أحد الركاب.',ko:'운전 중에는 사용하지 마세요. 차를 세우거나 동승자에게 부탁하세요.',hi:'गाड़ी चलाते समय इस्तेमाल न करें – गाड़ी किनारे रोकें या किसी यात्री से कहें।',it:'Non usare durante la guida: accosta o chiedi a un passeggero.',el:'Μην το χρησιμοποιείτε ενώ οδηγείτε – σταματήστε ή ζητήστε από έναν συνεπιβάτη.',pa:'ਗੱਡੀ ਚਲਾਉਂਦੇ ਸਮੇਂ ਵਰਤੋਂ ਨਾ ਕਰੋ – ਗੱਡੀ ਪਾਸੇ ਰੋਕੋ ਜਾਂ ਕਿਸੇ ਯਾਤਰੀ ਨੂੰ ਕਹੋ।',de:'Nicht während der Fahrt benutzen – halten Sie an oder fragen Sie einen Beifahrer.',fr:'Ne pas utiliser en conduisant – arrêtez-vous ou demandez à un passager.',id:'Jangan digunakan saat mengemudi – menepilah atau minta bantuan penumpang.',ja:'運転中は使用しないでください。車を停めるか同乗者に頼んでください。',ms:'Jangan guna semasa memandu – berhenti di tepi atau minta penumpang.',nl:'Niet gebruiken tijdens het rijden – stop of vraag een passagier.',pt:'Não use enquanto dirige – encoste ou peça a um passageiro.',th:'ห้ามใช้ขณะขับรถ – จอดข้างทางหรือให้ผู้โดยสารช่วย',tl:'Huwag gamitin habang nagmamaneho – tumabi o magpatulong sa pasahero.'};
function lkey(){var p=(D.documentElement.lang||'en').toLowerCase();if(/^zh/.test(p))return /hant|tw|hk|mo/.test(p)?'zht':'zh';var b=base(p);return b!=='en'?b:(visitor==='zh'&&/zh-(tw|hk|hant)/.test(navLangs[0])?'zht':visitor)}
function speechLang(k){return {zht:/hk/.test((D.documentElement.lang||'').toLowerCase())?'zh-HK':'zh-TW',zh:'zh-CN',en:'en-AU'}[k]||k}
function pickVoice(tag){var V=(W.speechSynthesis.getVoices()||[]).map(function(v){return [v,String(v.lang).replace('_','-').toLowerCase()]});var t=tag.toLowerCase(),b=t.split('-')[0];
 function f(fn){for(var i=0;i<V.length;i++)if(fn(V[i][1]))return V[i][0];return null}
 if(b==='zh'){var tr=/tw|hk/.test(t);return f(function(l){return l===t})||f(function(l){return tr?/^zh-(tw|hk|hant|mo)/.test(l):/^zh-(cn|hans|sg)$|^zh$/.test(l)})||f(function(l){return /^(cmn|yue|zh)/.test(l)})}
 return f(function(l){return l===t})||f(function(l){return l.split('-')[0]===b})}
function showText(t,lang){var o=D.getElementById('catx-vl-txt');if(o)o.remove();var d=D.createElement('div');d.id='catx-vl-txt';d.lang=lang;d.dir=/^ar/.test(lang)?'rtl':'ltr';d.setAttribute('role','dialog');
 d.style.cssText='position:fixed;left:12px;right:12px;bottom:84px;z-index:100000;background:#fff;color:#111827;border:1px solid #cbd5e1;border-radius:14px;padding:14px 40px 14px 14px;font:16px/1.5 system-ui,sans-serif;box-shadow:0 8px 24px rgba(0,0,0,.18);max-height:50vh;overflow:auto';
 d.textContent=t;var x=D.createElement('button');x.type='button';x.textContent='×';x.setAttribute('aria-label','Close');x.style.cssText='position:absolute;top:6px;right:8px;border:0;background:none;font-size:24px;cursor:pointer';x.onclick=function(){d.remove()};d.appendChild(x);D.body.appendChild(d)}

/* ---- Greeting + voice guide ---- */
var HELLO={en:'Welcome',zh:'欢迎',es:'Bienvenido',vi:'Chào mừng',ar:'مرحبًا',ko:'환영합니다',hi:'स्वागत है',it:'Benvenuto',el:'Καλώς ήρθατε',pa:'ਜੀ ਆਇਆਂ ਨੂੰ'};
var ABOUT={'localaus.xyz':'a free guide to local businesses, places and events across Australia','localusa.app':'a free guide to local businesses and places across the USA','australiaweb.net':'a free guide to beaches, towns, waterfalls and places to visit in Australia','massagetherapy.place':'a free directory of massage therapists','beautytherapy.app':'a free directory of beauty therapists and salons','therapies.place':'a free directory of natural and holistic therapists','opencare.help':'free help near you, such as food, shelter and support services','aussieplatform.app':'a place to post local and freelance jobs and find workers','aussietv.app':'free Australian TV and streaming guide','ausstay.app':'a guide to places to stay in Australia','everydaytools.fyi':'free everyday online tools','funfacts.zone':'fun facts and trivia','listenaudio.app':'free audio to listen to','ourfaith.app':'a faith community','reiki.cn':'a reiki and energy healing community','localau.app':'a local Australian guide','smartbizgo.app':'tools and tips for small business'};
var HOWTO={
 en:'Welcome to {s}, {a}. Type what you are looking for in the search box, or tap the microphone and say it. Then tap a result to see the details.',
 es:'Bienvenido a {s}. Escriba lo que busca en el cuadro de búsqueda, o toque el micrófono y dígalo. Luego toque un resultado para ver los detalles.',
 zh:'欢迎来到 {s}。在搜索框中输入您要找的内容，或点击麦克风直接说出来。然后点击结果查看详情。',
 vi:'Chào mừng bạn đến với {s}. Hãy gõ điều bạn cần tìm vào ô tìm kiếm, hoặc chạm vào micrô và nói. Sau đó chạm vào một kết quả để xem chi tiết.',
 ar:'مرحبًا بك في {s}. اكتب ما تبحث عنه في مربع البحث، أو اضغط على الميكروفون وقله. ثم اضغط على نتيجة لرؤية التفاصيل.',
 ko:'{s}에 오신 것을 환영합니다. 검색창에 찾는 것을 입력하거나 마이크를 누르고 말씀하세요. 그런 다음 결과를 눌러 자세한 내용을 보세요.',
 hi:'{s} में आपका स्वागत है। खोज बॉक्स में लिखें कि आप क्या ढूंढ रहे हैं, या माइक्रोफ़ोन दबाकर बोलें। फिर विवरण देखने के लिए किसी परिणाम पर टैप करें।',
 it:'Benvenuto su {s}. Scrivi cosa cerchi nella casella di ricerca, oppure tocca il microfono e dillo. Poi tocca un risultato per vedere i dettagli.',
 el:'Καλώς ήρθατε στο {s}. Γράψτε αυτό που ψάχνετε στο πλαίσιο αναζήτησης ή πατήστε το μικρόφωνο και πείτε το. Μετά πατήστε ένα αποτέλεσμα για λεπτομέρειες.',
 pa:'{s} ਵਿੱਚ ਜੀ ਆਇਆਂ ਨੂੰ। ਖੋਜ ਬਕਸੇ ਵਿੱਚ ਲਿਖੋ ਕਿ ਤੁਸੀਂ ਕੀ ਲੱਭ ਰਹੇ ਹੋ, ਜਾਂ ਮਾਈਕ੍ਰੋਫ਼ੋਨ ਦਬਾ ਕੇ ਬੋਲੋ। ਫਿਰ ਵੇਰਵੇ ਵੇਖਣ ਲਈ ਕਿਸੇ ਨਤੀਜੇ ਤੇ ਟੈਪ ਕਰੋ।'};
var READ={en:['Read this to me','How to use','Stop'],es:['Leer en voz alta','Cómo usar','Parar'],zh:['朗读给我听','使用说明','停止'],vi:['Đọc cho tôi nghe','Cách dùng','Dừng'],ar:['اقرأ لي','طريقة الاستخدام','إيقاف'],ko:['읽어 주세요','사용 방법','중지'],hi:['मुझे पढ़कर सुनाएँ','कैसे इस्तेमाल करें','रोकें'],it:['Leggimelo','Come si usa','Ferma'],el:['Διάβασέ το μου','Οδηγίες','Διακοπή'],pa:['ਮੈਨੂੰ ਪੜ੍ਹ ਕੇ ਸੁਣਾਓ','ਕਿਵੇਂ ਵਰਤਣਾ ਹੈ','ਰੋਕੋ']};
var host=location.hostname.replace(/^www\./,'');
var isHome=/^\/([a-z]{2}(-[a-z]+)?\/)?$/i.test(location.pathname);
var uiL=(base(pageLang)!=='en')?base(pageLang):visitor;
function greet(){
  if(!isHome||ls('catx_vl_greeted')){D.documentElement.classList.remove('catx-vl-greet');return}
  var g=HELLO[uiL]||HELLO.en;
  var d=D.createElement('div');d.id='catx-vl-hello';d.setAttribute('role','status');d.dir=uiL==='ar'?'rtl':'ltr';d.lang=uiL;
  d.innerHTML='<span></span><button type="button" aria-label="Close">×</button>';d.firstChild.textContent=g+' 👋';
  d.lastChild.addEventListener('click',function(){ls('catx_vl_greeted','1');d.remove();D.documentElement.classList.remove('catx-vl-greet')});
  ls('catx_vl_greeted','1'); D.documentElement.classList.add('catx-vl-greet'); D.body.insertBefore(d,D.body.firstChild);
}
/* t856: pronunciation map for speechSynthesis only */
function sayFix(s){
  var M=[[/localaus(\.xyz)?/gi,'Local Aus'],[/localusa(\.app)?/gi,'Local USA'],[/australiaweb(\.net)?/gi,'Australia Web'],[/massagetherapy(\.place)?/gi,'Massage Therapy'],[/beautytherapy(\.app)?/gi,'Beauty Therapy'],[/therapies\.place/gi,'Therapies'],[/opencare(\.help)?/gi,'Open Care'],[/aussieplatform(\.app)?/gi,'Aussie Platform'],[/aussiebbq(\.app)?/gi,'Aussie B B Q'],[/pocketfaith(\.app)?/gi,'Pocket Faith'],[/aussietv(\.app)?/gi,'Aussie T V'],[/ausstay(\.app)?/gi,'Aus Stay'],[/everydaytools(\.fyi)?/gi,'Everyday Tools'],[/funfacts(\.zone)?/gi,'Fun Facts'],[/listenaudio(\.app)?/gi,'Listen Audio'],[/ourfaith(\.app)?/gi,'Our Faith'],[/reiki\.cn/gi,'Reiki'],[/localau\.app|\blocalau\b/gi,'Local A U'],[/smartbizgo(\.app)?/gi,'Smart Biz Go'],
   [/\b([a-z0-9-]+)\.(com\.au|net\.au|org\.au|xyz|app|net|place|help|com|org|dev)\b/gi,function(_,a,b){return a+' dot '+b.replace(/\./g,' dot ').replace(/^xyz$/i,'x y z')}]];
  M.forEach(function(r){s=s.replace(r[0],r[1])});return s;
}
function guide(){
  var S=W.speechSynthesis; if(!S||!W.SpeechSynthesisUtterance)return;
  var K=lkey(),L=HOWTO[K]?K:'en', R=READ[K]||READ[L]||READ.en;
  var b=D.createElement('button');b.type='button';b.id='catx-vl-speak';
  var lab=isHome?R[1]:R[0];b.textContent='🔊';b.setAttribute('aria-label',lab);b.title=lab;
  function text(){
    var hs=[].map.call(D.querySelectorAll('[data-catx-say]'),function(e){return e.getAttribute('data-catx-say')}).filter(Boolean).join('. ');hs=hs?' '+hs+'.':'';
    if(isHome){var nm=(D.querySelector('meta[property="og:site_name"]')||{}).content||host;return HOWTO[L].replace('{s}',nm).replace('{a}',ABOUT[host]||'')+hs}
    var h=D.querySelector('main h1,article h1,h1'),t=h?h.innerText.trim():D.title;
    var sc=(h&&h.closest('main,article'))||D.querySelector('main,article,.entry-content')||D.body;
    var p=[].filter.call(sc.querySelectorAll('p'),function(x){return x.innerText.trim().length>40&&!x.closest('#catx-vl-banner,#catx-vl-hello,footer,nav')})[0];
    return t+'. '+(p?p.innerText.trim().slice(0,600):'')+hs;
  }
  b.addEventListener('click',function(){
    if(S.speaking){S.cancel();return}
    var tx=text(),tag=speechLang(isHome?L:K),vo=pickVoice(tag);if(!vo&&base(tag)!=='en'){showText(tx,tag);return}var u=new SpeechSynthesisUtterance(L==='en'?sayFix(tx):tx);u.lang=tag;if(vo)u.voice=vo;
    u.onstart=function(){b.textContent='⏹';b.classList.add('on');b.setAttribute('aria-label',R[2])};
    u.onend=u.onerror=function(){b.textContent='🔊';b.classList.remove('on');b.setAttribute('aria-label',lab)};
    S.cancel();S.speak(u);
  });
  D.body.appendChild(b);
}
function init(){/*t1391fix*/(function(){
var H={zht:'歡迎來到 {s}。在搜尋框輸入您要找的內容，或點按麥克風直接說出來。然後點按結果查看詳情。',
de:'Willkommen bei {s}. Geben Sie ins Suchfeld ein, was Sie suchen, oder tippen Sie auf das Mikrofon und sprechen Sie. Tippen Sie dann auf ein Ergebnis, um die Details zu sehen.',
fr:'Bienvenue sur {s}. Tapez ce que vous cherchez dans la barre de recherche, ou touchez le micro et dites-le. Touchez ensuite un résultat pour voir les détails.',
id:'Selamat datang di {s}. Ketik apa yang Anda cari di kotak pencarian, atau ketuk mikrofon dan ucapkan. Lalu ketuk hasil untuk melihat detailnya.',
ja:'{s} へようこそ。検索ボックスに探しているものを入力するか、マイクをタップして話してください。結果をタップすると詳細が表示されます。',
ms:'Selamat datang ke {s}. Taip apa yang anda cari dalam kotak carian, atau ketik mikrofon dan sebutkannya. Kemudian ketik hasil untuk melihat butirannya.',
nl:'Welkom bij {s}. Typ in het zoekvak wat u zoekt, of tik op de microfoon en zeg het. Tik daarna op een resultaat voor de details.',
pt:'Bem-vindo ao {s}. Digite o que procura na caixa de pesquisa ou toque no microfone e diga. Depois toque num resultado para ver os detalhes.',
th:'ยินดีต้อนรับสู่ {s} พิมพ์สิ่งที่คุณกำลังหาในช่องค้นหา หรือแตะไมโครโฟนแล้วพูด จากนั้นแตะผลลัพธ์เพื่อดูรายละเอียด',
tl:'Maligayang pagdating sa {s}. I-type ang hinahanap mo sa search box, o i-tap ang mikropono at sabihin ito. Pagkatapos ay i-tap ang resulta para makita ang detalye.'};
var R={zht:['朗讀給我聽','使用說明','停止'],de:['Vorlesen','So geht\'s','Stopp'],fr:['Lire à voix haute','Mode d\'emploi','Arrêter'],id:['Bacakan untuk saya','Cara pakai','Berhenti'],ja:['読み上げる','使い方','停止'],ms:['Bacakan untuk saya','Cara guna','Berhenti'],nl:['Voorlezen','Hoe werkt het','Stop'],pt:['Ler em voz alta','Como usar','Parar'],th:['อ่านให้ฟัง','วิธีใช้','หยุด'],tl:['Basahin sa akin','Paano gamitin','Itigil']};
var M={zht:'語音搜尋',de:'Sprachsuche',fr:'Recherche vocale',id:'Cari dengan suara',ja:'音声で検索',ms:'Cari dengan suara',nl:'Zoeken met spraak',pt:'Pesquisar por voz',th:'ค้นหาด้วยเสียง',tl:'Maghanap gamit ang boses'};
for(var k in H)HOWTO[k]=H[k];for(k in R)READ[k]=R[k];for(k in M)MICL[k]=M[k];})();try{W.speechSynthesis&&W.speechSynthesis.getVoices()}catch(x){}scan();banner();switcher();note();greet();guide();
  if(SR&&W.MutationObserver){var to;new MutationObserver(function(){clearTimeout(to);to=setTimeout(scan,250)}).observe(D.body,{childList:true,subtree:true})}}
if(D.readyState==='loading')D.addEventListener('DOMContentLoaded',init);else init();
})();


