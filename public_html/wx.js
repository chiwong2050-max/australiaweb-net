/* catx-weather v2 – Now + next 3 days. Data: MET Norway (CC BY 4.0) via server cache /wx.php */
(function(){if(window.__cxwx)return;window.__cxwx=1;
var D=document,H=D.documentElement;
function geo(){var e=D.querySelector('[data-wx-lat]');if(e)return{lat:+e.dataset.wxLat,lon:+e.dataset.wxLon,date:e.dataset.wxDate||'',el:e};
 var r=null,dt='';D.querySelectorAll('script[type="application/ld+json"]').forEach(function(s){if(r)return;try{var j=JSON.parse(s.textContent);(function w(o){if(!o||typeof o!='object'||r)return;if(Array.isArray(o)){o.forEach(w);return}
  if(o.startDate&&!dt)dt=String(o.startDate);if(o.latitude!=null&&o.longitude!=null&&(o['@type']=='GeoCoordinates'||!o['@type'])){r={lat:+o.latitude,lon:+o.longitude}}for(var k in o)w(o[k])})(j)}catch(x){}});
 if(!r){var m=D.querySelector('[data-lat][data-lng],[data-lat][data-lon]');if(m)r={lat:+m.dataset.lat,lon:+(m.dataset.lng||m.dataset.lon)}}
 if(r&&isFinite(r.lat)&&isFinite(r.lon)&&!(r.lat==0&&r.lon==0)){r.date=dt;return r}return null}
var g=geo();if(!g)return;
var L=(H.lang||'en').toLowerCase(),b=L.split('-')[0],lk=(L.indexOf('hant')>-1||/zh-(tw|hk|mo)/.test(L))?'zh-hant':(b=='zh'?'zh-hans':b);
var T={en:['Weather','Now','Today','Forecast for event day','Event is beyond the forecast range – showing current conditions','Weather unavailable right now','wind','Weather data'],
'zh-hans':['天气','现在','今天','活动当天预报','活动日期超出预报范围，显示当前天气','暂时无法获取天气','风','天气数据'],
'zh-hant':['天氣','現在','今天','活動當天預報','活動日期超出預報範圍，顯示目前天氣','暫時無法取得天氣','風','天氣資料'],
es:['Tiempo','Ahora','Hoy','Pronóstico del día del evento','El evento está fuera del rango de pronóstico: se muestra el tiempo actual','El tiempo no está disponible ahora','viento','Datos del tiempo'],
fr:['Météo','Maintenant',"Aujourd'hui","Prévisions du jour de l'événement","L'événement est hors de la période de prévision – conditions actuelles",'Météo indisponible pour le moment','vent','Données météo'],
de:['Wetter','Jetzt','Heute','Vorhersage für den Veranstaltungstag','Veranstaltung liegt außerhalb der Vorhersage – aktuelles Wetter','Wetter derzeit nicht verfügbar','Wind','Wetterdaten'],
it:['Meteo','Ora','Oggi',"Previsioni per il giorno dell'evento","L'evento è oltre il periodo di previsione – condizioni attuali",'Meteo non disponibile al momento','vento','Dati meteo'],
pt:['Tempo','Agora','Hoje','Previsão para o dia do evento','O evento está fora do período de previsão – condições atuais','Tempo indisponível no momento','vento','Dados meteorológicos'],
nl:['Weer','Nu','Vandaag','Verwachting voor de evenementdag','Evenement valt buiten de verwachting – huidig weer','Weer nu niet beschikbaar','wind','Weergegevens'],
ja:['天気','現在','今日','イベント当日の予報','イベント日は予報範囲外のため現在の天気を表示','現在天気を取得できません','風','気象データ'],
ko:['날씨','현재','오늘','행사 당일 예보','행사 날짜가 예보 범위를 벗어나 현재 날씨를 표시합니다','지금은 날씨를 불러올 수 없습니다','바람','기상 데이터'],
vi:['Thời tiết','Bây giờ','Hôm nay','Dự báo ngày sự kiện','Ngày sự kiện ngoài phạm vi dự báo – hiển thị thời tiết hiện tại','Hiện không có dữ liệu thời tiết','gió','Dữ liệu thời tiết'],
id:['Cuaca','Sekarang','Hari ini','Prakiraan hari acara','Acara di luar jangkauan prakiraan – menampilkan cuaca saat ini','Cuaca tidak tersedia saat ini','angin','Data cuaca'],
ms:['Cuaca','Sekarang','Hari ini','Ramalan hari acara','Acara di luar julat ramalan – memaparkan cuaca semasa','Cuaca tidak tersedia sekarang','angin','Data cuaca'],
th:['สภาพอากาศ','ตอนนี้','วันนี้','พยากรณ์วันจัดงาน','วันงานเกินช่วงพยากรณ์ – แสดงสภาพอากาศปัจจุบัน','ยังไม่มีข้อมูลสภาพอากาศ','ลม','ข้อมูลสภาพอากาศ'],
hi:['मौसम','अभी','आज','कार्यक्रम के दिन का पूर्वानुमान','कार्यक्रम पूर्वानुमान सीमा से बाहर है – वर्तमान मौसम','मौसम अभी उपलब्ध नहीं','हवा','मौसम डेटा'],
ar:['الطقس','الآن','اليوم','توقعات يوم الفعالية','الفعالية خارج نطاق التوقعات – عرض الطقس الحالي','الطقس غير متاح حالياً','رياح','بيانات الطقس'],
fil:['Panahon','Ngayon','Ngayong araw','Taya sa araw ng event','Lampas sa saklaw ng taya ang event – kasalukuyang panahon','Hindi available ang panahon ngayon','hangin','Datos ng panahon']};
var t=T[lk]||T[b]||T.en;
/* units follow the PLACE's country, never the browser locale */var F=false,MPH=false;function setU(cc){cc=(cc||'').toUpperCase();F=/^(US|LR|MM|PR|GU|VI|AS|MP)$/.test(cc);MPH=F||cc=='GB'}setU(g.el&&g.el.dataset.wxCc);
function tc(c){return F?Math.round(c*9/5+32)+'°F':Math.round(c)+'°C'}
function ic(s){s=s||'';if(/thunder/.test(s))return'⛈️';if(/snow|sleet/.test(s))return'🌨️';if(/rain/.test(s))return/showers/.test(s)?'🌦️':'🌧️';if(/fog/.test(s))return'🌫️';if(/^cloudy/.test(s))return'☁️';if(/partlycloudy/.test(s))return'⛅';if(/fair/.test(s))return/night/.test(s)?'🌙':'🌤️';if(/clearsky/.test(s))return/night/.test(s)?'🌙':'☀️';return'🌡️'}
var css='.cx-wx{min-height:132px;box-sizing:border-box;margin:16px 0;padding:12px 14px;border:1px solid #d9e2ec;border-radius:12px;background:#f5f9ff;color:#1f2933;font:14px/1.35 system-ui,-apple-system,Segoe UI,Roboto,sans-serif;contain:layout}.cx-wx h3{margin:0 0 8px;font-size:15px}.cx-wx .r{display:flex;gap:8px;flex-wrap:nowrap;overflow-x:auto}.cx-wx .c{flex:1 0 64px;text-align:center;padding:6px 4px;border-radius:8px;background:#fff}.cx-wx .c.ev{outline:2px solid #e4572e}.cx-wx .i{font-size:22px;line-height:28px}.cx-wx .s{font-size:11px;color:#52606d}.cx-wx .n{font-size:12px;color:#52606d;margin:6px 0 0}.cx-wx a{color:inherit}';
var st=D.createElement('style');st.textContent=css;D.head.appendChild(st);
var box=g.el&&g.el.classList.contains('cx-wx')?g.el:D.querySelector('.cx-wx');
if(!box){box=D.createElement('section');box.className='cx-wx';var nb=D.querySelector('.catx-nearby,.rbm-nearby,[class*="nearby"]');var mn=D.querySelector('main')||D.body;
 if(nb&&mn.contains(nb))nb.parentNode.insertBefore(box,nb);else mn.appendChild(box)}
var mn0=D.querySelector('main');if(mn0&&!mn0.contains(box))mn0.appendChild(box);
box.setAttribute('aria-label',t[0]);box.innerHTML='<h3>🌤️ '+t[0]+'</h3>';
var cr='<p class="n">'+t[7]+': <a href="https://www.met.no/en" rel="nofollow noopener" target="_blank">MET Norway</a> (<a href="https://creativecommons.org/licenses/by/4.0/" rel="nofollow noopener" target="_blank">CC BY 4.0</a>)</p>';
function run(){fetch('/wx.php?lat='+g.lat.toFixed(1)+'&lon='+g.lon.toFixed(1)).then(function(r){if(!r.ok)throw 0;return r.json()}).then(function(j){
 if(!(g.el&&g.el.dataset.wxCc))setU(j.cc);var ts=j.ts||[];if(!ts.length)throw 0;var off=Math.round(g.lon/15)*3600e3,days={},order=[];
 ts.forEach(function(x){var d=new Date(Date.parse(x[0])+off).toISOString().slice(0,10);if(!days[d]){days[d]={mn:99,mx:-99,s:null,h:-1};order.push(d)}var o=days[d];o.mn=Math.min(o.mn,x[1]);o.mx=Math.max(o.mx,x[1]);var hr=new Date(Date.parse(x[0])+off).getUTCHours();if(x[2]&&Math.abs(hr-12)<Math.abs(o.h-12)){o.s=x[2];o.h=hr}});
 var now=ts[0],fmt;try{fmt=new Intl.DateTimeFormat(L,{weekday:'short',timeZone:'UTC'})}catch(e){fmt=new Intl.DateTimeFormat('en',{weekday:'short',timeZone:'UTC'})}
 function dn(d,i){return i==0?t[2]:fmt.format(new Date(d+'T12:00:00Z'))}
 var ev=(g.date||'').slice(0,10),evIn=ev&&days[ev]&&ev>=order[0],note='';
 var h='<div class="r"><div class="c"><div class="s">'+t[1]+'</div><div class="i">'+ic(now[2])+'</div><b>'+tc(now[1])+'</b><div class="s">'+t[6]+' '+(MPH?Math.round(now[4]*2.237)+' mph':Math.round(now[4]*3.6)+' km/h')+'</div></div>';
 var pick=order.slice(1,4);if(evIn&&pick.indexOf(ev)<0&&ev!==order[0])pick=[order[1],order[2],ev].filter(Boolean);
 pick.forEach(function(d){var o=days[d],i=order.indexOf(d);h+='<div class="c'+(d===ev?' ev':'')+'"><div class="s">'+dn(d,i)+(d===ev?' ★':'')+'</div><div class="i">'+ic(o.s)+'</div><b>'+tc(o.mx)+'</b> <span class="s">'+tc(o.mn)+'</span></div>'});
 h+='</div>';if(ev){note='<p class="n">'+(evIn?'★ '+t[3]:t[4])+'</p>'}
 box.innerHTML='<h3>🌤️ '+t[0]+'</h3>'+h+note+cr}).catch(function(){box.innerHTML='<h3>🌤️ '+t[0]+'</h3><p class="n">'+t[5]+'</p>'+cr})}
if('IntersectionObserver' in window){var io=new IntersectionObserver(function(e){if(e[0].isIntersecting){io.disconnect();run()}},{rootMargin:'400px'});io.observe(box)}else setTimeout(run,1500);
})();
