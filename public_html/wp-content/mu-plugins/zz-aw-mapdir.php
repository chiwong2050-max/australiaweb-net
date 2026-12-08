<?php
/* Plugin Name: AW map + directions (phone-friendly). Adds Google/Apple Maps direction buttons and, where missing, a lazy OSM embed on listing pages. */
if(!defined('ABSPATH'))exit;
function awmd_cfg(){
 $h=strtolower(preg_replace('/^www\./','',$_SERVER['HTTP_HOST']??''));
 $C=[
  'localusa.app'=>['pt'=>['at_biz_dir'],'map'=>'.directorist-single-map','break'=>1],
  'localaus.xyz'=>['pt'=>['at_biz_dir'],'map'=>'.directorist-single-map','break'=>1],
  'australiaweb.net'=>['pt'=>['aw_place'],'map'=>'#awp-map','after'=>'.awp-dir'],
  'ausstay.app'=>['pt'=>['ast_listing'],'map'=>'#as-map'],
  'ourfaith.app'=>['pt'=>['church'],'map'=>'.of-map-s','after'=>'.of-credit'],
  'opencare.help'=>['path'=>'#^/s/[^/]+/?$#','map'=>'#map','linksonly'=>1,'ob'=>1],
  'therapies.place'=>['pt'=>['tp_listing'],'embed'=>1],
  'massagetherapy.place'=>['pt'=>['mt_listing'],'embed'=>1],
  'beautytherapy.app'=>['pt'=>['bt_listing'],'embed'=>1],
 ];
 return $C[$h]??null;
}
function awmd_on(){
 $c=awmd_cfg(); if(!$c||is_admin())return null;
 if(!empty($c['path'])) return preg_match($c['path'],parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)?:'')?$c:null;
 return (!empty($c['pt'])&&is_singular($c['pt']))?$c:null;
}
function awmd_head($c){ ?>
<style id="awmd-css">.awmd-bar{display:flex;flex-wrap:wrap;gap:8px;margin:10px 0 14px}.awmd-bar a{flex:1 1 140px;display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:44px;padding:8px 14px;border:1px solid currentColor;border-radius:10px;font-weight:600;text-decoration:none!important;font-size:15px;line-height:1.2;box-sizing:border-box}.awmd-embed{position:relative;width:100%;height:240px;border-radius:12px;overflow:hidden;background:#e8eef2;margin:12px 0 4px}.awmd-embed iframe{border:0;width:100%;height:100%;display:block}.awmd-cr{font-size:12px;opacity:.8;margin:0 0 6px}
<?php if(!empty($c['map'])) echo $c['map'].'{max-width:100%;box-sizing:border-box}'; ?>
@media(max-width:600px){<?php if(!empty($c['break'])) echo $c['map'].'{width:calc(100vw - 24px)!important;max-width:none!important;margin-left:calc(50% - 50vw + 12px)!important;margin-right:0!important;border-radius:10px}'; elseif(!empty($c['map'])) echo $c['map'].'{width:100%!important}'; ?>.awmd-embed{height:220px}}</style>
<?php }
function awmd_foot($c){
 $cfg=['map'=>$c['map']??'','after'=>$c['after']??'','embed'=>!empty($c['embed']),'lo'=>!empty($c['linksonly'])]; ?>
<script id="awmd-js">(function(){var C=<?php echo wp_json_encode($cfg); ?>;
function run(){if(document.querySelector('.awmd-bar'))return;
var L={en:['Google Maps','Apple Maps','Directions'],es:['Google Maps','Apple Maps','Cómo llegar'],pt:['Google Maps','Apple Maps','Como chegar'],fr:['Google Maps','Plans (Apple)','Itinéraire'],de:['Google Maps','Apple Karten','Route'],zh:['谷歌地图','苹果地图','路线'],ru:['Google Карты','Apple Карты','Маршрут'],ar:['خرائط Google','خرائط Apple','الاتجاهات'],vi:['Google Maps','Apple Maps','Chỉ đường'],ko:['구글 지도','애플 지도','길찾기'],hi:['Google Maps','Apple Maps','दिशा-निर्देश'],it:['Google Maps','Mappe Apple','Indicazioni'],el:['Google Maps','Apple Χάρτες','Οδηγίες']};
var lg=(document.documentElement.lang||'en').slice(0,2).toLowerCase(),T=L[lg]||L.en;
var m=C.map?document.querySelector(C.map):null,lat=null,lon=null,q='';
if(m&&!C.lo){lat=m.dataset.lat||m.getAttribute('data-latitude');lon=m.dataset.lng||m.dataset.lon||m.getAttribute('data-longitude');}
var re=[/[?&]mlat=(-?[\d.]+)&mlon=(-?[\d.]+)/,/destination=(-?[\d.]+)(?:,|%2C)\s*(-?[\d.]+)/i,/daddr=(-?[\d.]+),(?:%20|\s)*(-?[\d.]+)/i,/directions\?to=(-?[\d.]+)(?:,|%2C)(-?[\d.]+)/i,/query=(-?[\d.]+)(?:,|%2C)(-?[\d.]+)$/i];
if(!(lat&&lon)){var as=document.querySelectorAll('a[href*="openstreetmap.org"],a[href*="google."]');for(var i=0;i<as.length&&!(lat&&lon);i++){for(var j=0;j<re.length;j++){var x=as[i].href.match(re[j]);if(x){lat=x[1];lon=x[2];break;}}if(!q){var y=as[i].href.match(/google\.[^/]+\/maps\/search\/\?api=1&query=([^&]+)/);if(y&&!/^-?[\d.]+(,|%2C)-?[\d.]+$/i.test(y[1]))q=decodeURIComponent(y[1]);}}}
var ok=lat&&lon&&isFinite(lat)&&isFinite(lon)&&!(+lat==0&&+lon==0);if(!ok&&!q)return;
var ll=ok?(+lat).toFixed(6)+','+(+lon).toFixed(6):'';
var g='https://www.google.com/maps/dir/?api=1&destination='+(ok?ll:encodeURIComponent(q));
var a=ok?'https://maps.apple.com/?daddr='+ll+'&ll='+ll:'https://maps.apple.com/?daddr='+encodeURIComponent(q);
var bar=document.createElement('div');bar.className='awmd-bar';bar.setAttribute('aria-label',T[2]);
bar.innerHTML='<a href="'+g+'" target="_blank" rel="noopener">🧭 '+T[2]+' · '+T[0]+'</a><a href="'+a+'" target="_blank" rel="noopener"> '+T[2]+' · '+T[1]+'</a>';
var anchor=null;
if(C.embed){var osm=document.querySelector('a[href*="openstreetmap.org/?mlat"],a[href*="openstreetmap.org/search"]');anchor=osm?osm.closest('p')||osm:null;
 if(anchor&&ok){var d=.006,la=+lat,lo=+lon,w=document.createElement('div');w.className='awmd-embed';
  w.innerHTML='<iframe loading="lazy" title="Map" referrerpolicy="no-referrer-when-downgrade" src="https://www.openstreetmap.org/export/embed.html?bbox='+(lo-d)+','+(la-d*.7)+','+(lo+d)+','+(la+d*.7)+'&layer=mapnik&marker='+la+','+lo+'"></iframe>';
  var cr=document.createElement('p');cr.className='awmd-cr';cr.innerHTML='Map © <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors';
  anchor.parentNode.insertBefore(w,anchor);anchor.parentNode.insertBefore(cr,anchor);anchor.parentNode.insertBefore(bar,anchor);return;}}
if(!anchor&&C.after){var af=document.querySelector(C.after);if(af)anchor=af.closest('p')||af;}
if(!anchor&&m)anchor=m;
if(!anchor)return;
anchor.parentNode.insertBefore(bar,anchor.nextSibling);
if(m&&window.L&&m._leaflet_id){}
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run);else run();})();</script>
<?php }
add_action('wp_head',function(){ if(($c=awmd_on())&&empty($c['ob']))awmd_head($c); },20);
add_action('wp_footer',function(){ if(($c=awmd_on())&&empty($c['ob']))awmd_foot($c); },99);
add_action('template_redirect',function(){ $c=awmd_cfg(); if(!$c||empty($c['ob'])||!awmd_on())return; ob_start();awmd_head($c);awmd_foot($c);$x=ob_get_clean(); ob_start(function($h)use($x){ if(stripos($h,'</body>')===false||strpos($h,'awmd-js')!==false)return $h; return preg_replace('~</body>~i',$x.'</body>',$h,1); }); },4);
