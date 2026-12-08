<?php
/* AW trip list: save places in localStorage, /my-trip/ page with route map + share link. No personal data stored server-side. */
if(!defined('ABSPATH'))exit;
function aw_trip_page_id(){ return (int)get_option('aw_trip_page_id'); }
function aw_trip_is_page(){ $id=aw_trip_page_id(); return $id && is_page($id); }
function aw_trip_item($id){
  $p=get_post($id); if(!$p||$p->post_type!=='aw_place'||$p->post_status!=='publish')return null;
  $lat=(float)get_post_meta($id,'_aw_lat',true);$lng=(float)get_post_meta($id,'_aw_lng',true);
  $img=function_exists('aw_photo')&&aw_photo($id)?aw_photo_url($id,true):'';
  return ['id'=>(int)$id,'t'=>html_entity_decode(get_the_title($id),ENT_QUOTES),'u'=>get_permalink($id),'lat'=>$lat,'lng'=>$lng,'img'=>$img];
}
add_action('rest_api_init',function(){
  register_rest_route('aw/v1','/trip',['methods'=>'GET','permission_callback'=>'__return_true','callback'=>function($r){
    $ids=array_slice(array_unique(array_filter(array_map('intval',explode(',',(string)$r['ids'])))),0,50);$o=[];
    foreach($ids as $id){$x=aw_trip_item($id);if($x)$o[]=$x;}
    $res=new WP_REST_Response($o);$res->header('Cache-Control','public, max-age=3600');$res->header('X-Robots-Tag','noindex');return $res;}]);
});
function aw_trip_btn($id,$cls=''){
  $x=aw_trip_item($id);if(!$x)return '';
  return '<button type="button" class="aw-save '.$cls.'" aria-pressed="false" data-aw=\''.esc_attr(wp_json_encode($x)).'\'><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.2 5.3 3.1 1.7-1.9 3.2-3.1 5.3-3.1 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z"/></svg><span>Save</span></button>';
}
add_filter('the_content',function($h){ if(is_singular('aw_place')&&in_the_loop()&&is_main_query()) $h=aw_trip_btn(get_the_ID(),'aw-save-lg').$h; return $h; },6);
add_action('generate_after_entry_title',function(){ if(!is_singular()&&get_post_type()==='aw_place') echo aw_trip_btn(get_the_ID()); });
/* noindex + no cache for /my-trip/ (and its ?t= share URLs) */
add_filter('rank_math/frontend/robots',function($r){ if(aw_trip_is_page()){$r['index']='noindex';$r['follow']='follow';} return $r; });
add_action('send_headers',function(){ if(strpos($_SERVER['REQUEST_URI']??'','/my-trip')===0){ header('X-Robots-Tag: noindex, follow'); } });
add_shortcode('aw_trip',function(){ ob_start(); ?>
<div id="awt" class="awt"><p class="awt-load">Loading your trip…</p></div>
<noscript><p>Your saved trip needs JavaScript.</p></noscript>
<?php return ob_get_clean(); });
add_action('wp_footer',function(){ if(is_admin())return; $tp=get_permalink(aw_trip_page_id()); ?>
<style>
.aw-save{display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:6px 14px;border:1px solid #00843D;border-radius:22px;background:#fff;color:#00843D;font-size:15px;font-weight:600;cursor:pointer;margin:4px 0 10px}
.aw-save svg{width:20px;height:20px;fill:none;stroke:#00843D;stroke-width:2}
.aw-save[aria-pressed=true]{background:#00843D;color:#fff}.aw-save[aria-pressed=true] svg{fill:#fff;stroke:#fff}
.awbn-i{position:relative}.awbn-c{position:absolute;top:4px;left:calc(50% + 4px);min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:#B3261E;color:#fff;font-size:11px;font-weight:700;line-height:18px;text-align:center}.awbn-c:empty{display:none}
.awt-map{height:320px;border-radius:12px;margin:12px 0;z-index:0}
.awt ol{list-style:none;margin:0;padding:0}.awt li{display:flex;align-items:center;gap:8px;padding:8px 0;border-bottom:1px solid #e3e8e3}
.awt li img{width:56px;height:42px;object-fit:cover;border-radius:6px}.awt .n{flex:0 0 26px;height:26px;border-radius:13px;background:#00843D;color:#fff;text-align:center;line-height:26px;font-weight:700;font-size:13px}
.awt .t{flex:1;min-width:0}.awt .t a{font-weight:600}.awt .d{display:block;font-size:13px;color:#555}
.awt li button{min-width:44px;min-height:44px;border:1px solid #cfd8cf;background:#fff;border-radius:8px;font-size:18px;color:#1f3a2a;padding:0;cursor:pointer}
.awt li button:disabled{opacity:.3}.awt-act{display:flex;flex-wrap:wrap;gap:8px;margin:14px 0}
.awt-act a,.awt-act button{display:inline-flex;align-items:center;min-height:44px;padding:8px 14px;border-radius:8px;background:#FFCD00;color:#1C1C1A;font-weight:600;border:0;text-decoration:none;font-size:15px;cursor:pointer}
.awt-act .sec{background:#fff;color:#006B32;border:1px solid #006B32}.awt-sum{font-weight:600}.awt-note{font-size:13px;color:#555}
</style>
<script>
(function(){var K='aw_trip',TP=<?php echo wp_json_encode($tp); ?>,API=<?php echo wp_json_encode(rest_url('aw/v1/trip')); ?>;
function get(){try{return JSON.parse(localStorage.getItem(K))||[]}catch(e){return[]}}
function set(a){try{localStorage.setItem(K,JSON.stringify(a))}catch(e){}sync()}
function has(id){return get().some(function(x){return x.id==id})}
function sync(){var n=get().length;document.querySelectorAll('.awbn-c').forEach(function(b){b.textContent=n||''});
 document.querySelectorAll('.aw-save').forEach(function(b){var x=JSON.parse(b.dataset.aw),on=has(x.id);b.setAttribute('aria-pressed',on);b.querySelector('span').textContent=on?'Saved':'Save';b.setAttribute('aria-label',(on?'Remove ':'Save ')+x.t+(on?' from':' to')+' my trip');});}
document.addEventListener('click',function(e){var b=e.target.closest('.aw-save');if(!b)return;e.preventDefault();var x=JSON.parse(b.dataset.aw),a=get();
 if(has(x.id))a=a.filter(function(y){return y.id!=x.id});else a.push(x);set(a);});
window.awTrip={get:get,set:set};
document.addEventListener('DOMContentLoaded',sync);if(document.readyState!=='loading')sync();
var root=document.getElementById('awt');if(!root)return;
function esc(s){return String(s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function km(a,b){var R=6371,r=Math.PI/180,dl=(b.lat-a.lat)*r,dg=(b.lng-a.lng)*r,h=Math.sin(dl/2)*Math.sin(dl/2)+Math.cos(a.lat*r)*Math.cos(b.lat*r)*Math.sin(dg/2)*Math.sin(dg/2);return 2*R*Math.asin(Math.sqrt(h))}
function fmt(k){return k<10?k.toFixed(1)+' km':Math.round(k)+' km'}
var shared=(new URLSearchParams(location.search).get('t')||'').split('.').map(Number).filter(Boolean).slice(0,50),list=[],map,layer;
function leaflet(cb){if(window.L)return cb();var c=document.createElement('link');c.rel='stylesheet';c.href='https://unpkg.com/leaflet@1.9.4/dist/leaflet.css';document.head.appendChild(c);var s=document.createElement('script');s.src='https://unpkg.com/leaflet@1.9.4/dist/leaflet.js';s.onload=cb;document.head.appendChild(s);}
function gmaps(a){var p=a.map(function(x){return x.lat+','+x.lng});if(p.length<2)return 'https://www.google.com/maps/search/?api=1&query='+p[0];return 'https://www.google.com/maps/dir/?api=1&origin='+p[0]+'&destination='+p[p.length-1]+(p.length>2?'&waypoints='+encodeURIComponent(p.slice(1,-1).slice(0,9).join('|')):'')+'&travelmode=driving'}
function draw(){
 if(!list.length){root.innerHTML='<p>No saved places yet. Tap <strong>♡ Save</strong> on any place to add it to your trip.</p><p><a href="/places/">Browse places</a></p>';return}
 var tot=0,h='';if(shared.length)h+='<p class="awt-note">You are viewing a shared trip. <button type="button" class="aw-keep" style="min-height:44px">Save to my trip</button></p>';
 h+='<div id="awt-map" class="awt-map" role="img" aria-label="Route map of saved places"></div><ol>';
 list.forEach(function(x,i){var d=i?km(list[i-1],x):0;tot+=d;h+='<li><span class="n">'+(i+1)+'</span>'+(x.img?'<img src="'+esc(x.img)+'" alt="" loading="lazy" width="56" height="42">':'')+'<span class="t"><a href="'+esc(x.u)+'">'+esc(x.t)+'</a><span class="d">'+(i?fmt(d)+' from previous stop':'Start')+'</span></span>'+(shared.length?'':'<button type="button" data-m="-1" data-i="'+i+'" aria-label="Move '+esc(x.t)+' up"'+(i?'':' disabled')+'>↑</button><button type="button" data-m="1" data-i="'+i+'" aria-label="Move '+esc(x.t)+' down"'+(i<list.length-1?'':' disabled')+'>↓</button><button type="button" data-r="'+i+'" aria-label="Remove '+esc(x.t)+'">✕</button>')+'</li>'});
 var share=TP+'?t='+list.map(function(x){return x.id}).join('.');
 h+='</ol><p class="awt-sum">'+list.length+' stop'+(list.length>1?'s':'')+(list.length>1?' · about '+fmt(tot)+' in straight lines':'')+'</p><p class="awt-note">Distances are straight-line; driving distance will be longer.</p>';
 h+='<div class="awt-act"><a class="awt-g" href="'+gmaps(list)+'" target="_blank" rel="noopener">Open in Google Maps directions</a><button type="button" class="awt-sh sec" data-u="'+esc(share)+'">Share trip</button></div>'+(list.length>11?'<p class="awt-note">Google Maps shows the first 11 stops.</p>':'')+'<p class="awt-note">Your list is stored only on this device. The share link contains just the place numbers.</p>';
 root.innerHTML=h;
 leaflet(function(){var el=document.getElementById('awt-map');if(!el)return;map=L.map(el,{scrollWheelZoom:false});L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'}).addTo(map);
  var ll=list.map(function(x){return[x.lat,x.lng]});list.forEach(function(x,i){L.marker([x.lat,x.lng],{icon:L.divIcon({className:'',html:'<span class="n" style="display:block;width:26px;height:26px;border-radius:13px;background:#00843D;color:#fff;text-align:center;line-height:26px;font-weight:700;border:2px solid #fff">'+(i+1)+'</span>',iconSize:[26,26],iconAnchor:[13,13]})}).addTo(map).bindPopup('<a href="'+esc(x.u)+'">'+esc(x.t)+'</a>')});
  if(ll.length>1)L.polyline(ll,{color:'#00843D',weight:4,dashArray:'6 6'}).addTo(map);if(ll.length>1)map.fitBounds(ll,{padding:[30,30]});else map.setView(ll[0],12);});
}
root.addEventListener('click',function(e){var b=e.target.closest('button');if(!b)return;
 if(b.dataset.m){var i=+b.dataset.i,j=i+ +b.dataset.m,t=list[i];list[i]=list[j];list[j]=t;set(list);draw();var f=root.querySelector('button[data-i="'+j+'"][data-m="'+b.dataset.m+'"]');if(f&&!f.disabled)f.focus();}
 else if(b.dataset.r){list.splice(+b.dataset.r,1);set(list);draw();}
 else if(b.classList.contains('awt-sh')){var u=b.dataset.u;if(navigator.share)navigator.share({title:'My Australia trip',url:u}).catch(function(){});else if(navigator.clipboard)navigator.clipboard.writeText(u).then(function(){b.textContent='Link copied'});else prompt('Copy this link',u);}
});
document.addEventListener('click',function(e){if(e.target.classList.contains('aw-keep')){var a=get();list.forEach(function(x){if(!a.some(function(y){return y.id==x.id}))a.push(x)});set(a);location.href=TP;}});
var ids=shared.length?shared:get().map(function(x){return x.id});
if(!ids.length){draw();return}
fetch(API+'?ids='+ids.join(',')).then(function(r){return r.json()}).then(function(d){var by={};d.forEach(function(x){by[x.id]=x});list=ids.map(function(i){return by[i]}).filter(Boolean);if(!shared.length)set(list);draw();}).catch(function(){list=shared.length?[]:get();draw();});
})();
</script>
<?php },20);
