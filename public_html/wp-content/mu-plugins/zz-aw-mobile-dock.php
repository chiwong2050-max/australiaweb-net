<?php
/* Plugin Name: AW mobile floating-control dock (2026-12-26)
   Keeps the fixed buttons/bars above the bottom PWA nav from overlapping each other:
   #fb-btn + #catx-vl-switch (left), #catx-ux-b + #catx-vl-speak (right), and the full-width
   #catx-vl-banner / #aw-lf-bar / .awin rows above them. Mobile only (<=768px); desktop untouched.
   The CSS is a no-JS fallback; the tiny footer layout manager measures the real element heights
   (so translated/long labels and install prompts are handled) and writes inline !important
   offsets that win over older per-plugin bottom rules. Undo: delete this file. */
if (!defined('ABSPATH')) exit;

add_action('wp_head', function () {
  if (is_admin()) return;
  echo '<style id="aw-mobile-dock-css">'
    . '@media(max-width:768px){'
    . 'html body #fb-btn#fb-btn{bottom:calc(65px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;left:10px!important}'
    . 'html body #catx-vl-switch{bottom:calc(117px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;left:10px!important}'
    . 'html body #catx-ux-b{bottom:calc(65px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;right:12px!important}'
    . 'html body #catx-vl-speak{bottom:calc(117px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;right:12px!important}'
    . 'html body #catx-vl-banner{bottom:calc(171px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;z-index:99998!important}'
    . 'html body #aw-lf-bar{bottom:calc(249px + var(--awbn-off,0px) + env(safe-area-inset-bottom))!important;left:12px!important;right:12px!important;transform:none!important;width:auto!important;max-width:none!important;z-index:99990!important}'
    . '}'
    . '</style>' . "\n";
}, 1000);

add_action('wp_footer', function () {
  if (is_admin()) return;
  ?>
<script id="aw-mobile-dock-js">
(function(){
  if(!document.body)return;
  var MQ='(max-width:768px)', tracked=[], raf=0, busy=false;
  var mo=window.MutationObserver?new MutationObserver(schedule):null;
  function isMq(){return window.matchMedia?window.matchMedia(MQ).matches:(window.innerWidth<=768);}
  function rect(el){return el.getBoundingClientRect();}
  function h(el){return Math.ceil(rect(el).height)||0;}
  function vis(el){if(!el)return false;var cs=getComputedStyle(el);if(cs.display==='none'||cs.visibility==='hidden'||parseFloat(cs.opacity)===0)return false;var r=rect(el);return r.width>0&&r.height>0;}
  function restoreAll(){
    for(var i=tracked.length-1;i>=0;i--){var t=tracked[i];if(t.orig==='')t.el.style.removeProperty(t.prop);else t.el.style.setProperty(t.prop,t.orig,t.origP);}
    tracked.length=0;
  }
  function apply(el,prop,val,prio){
    if(!el)return;
    val=String(val);prio=prio||'';
    if(el.style.getPropertyValue(prop)===val&&el.style.getPropertyPriority(prop)===prio)return;
    for(var i=0;i<tracked.length;i++)if(tracked[i].el===el&&tracked[i].prop===prop){
      el.style.setProperty(prop,val,prio);return;
    }
    tracked.push({el:el,prop:prop,orig:el.style.getPropertyValue(prop),origP:el.style.getPropertyPriority(prop)});
    el.style.setProperty(prop,val,prio);
  }
  function observe(){if(mo)mo.observe(document.body,{childList:true,subtree:true,attributes:true,attributeFilter:['hidden','class','style']});
    if(mo)mo.observe(document.documentElement,{attributes:true,attributeFilter:['style','class']});}
  function schedule(){if(busy||raf)return;raf=requestAnimationFrame(function(){raf=0;layout();});}
  function layout(){
    busy=true;if(mo)mo.disconnect();
    try{
      restoreAll();
      if(!isMq())return;
      var fb=document.getElementById('fb-btn'),
          sw=document.getElementById('catx-vl-switch'),
          ux=document.getElementById('catx-ux-b'),
          sp=document.getElementById('catx-vl-speak'),
          bn=document.getElementById('catx-vl-banner'),
          lf=document.getElementById('aw-lf-bar'),
          aw=document.querySelector('.awin'),
          uxp=document.getElementById('catx-ux-p');
      var nav=document.querySelector('.awbn');
      var navH=nav?nav.offsetHeight:0;
      var off=parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--awbn-off'))||0;
      var gap=8, cursor=navH+off+gap;
      /* full-width install prompt sits right above the tab bar */
      if(vis(aw)){apply(aw,'bottom',cursor+'px','important');cursor+=h(aw)+gap;}
      /* the language-first bar becomes a full-width row; apply its horizontal reset before measuring height */
      if(lf){apply(lf,'left','12px','important');apply(lf,'right','12px','important');apply(lf,'transform','none','important');apply(lf,'width','auto','important');apply(lf,'max-width','none','important');apply(lf,'z-index','99990','important');}
      function stack(list,start){
        var c=start,any=false;
        for(var i=0;i<list.length;i++){var el=list[i];if(!vis(el))continue;apply(el,'bottom',c+'px','important');c+=h(el)+gap;any=true;}
        return any?c-gap:start;
      }
      var topL=stack([fb,sw],cursor), topR=stack([ux,sp],cursor);
      var colTop=Math.max(topL,topR);
      if(colTop>cursor)cursor=colTop+gap;
      if(vis(bn)){apply(bn,'bottom',cursor+'px','important');cursor+=h(bn)+gap;}
      if(vis(lf)){apply(lf,'bottom',cursor+'px','important');cursor+=h(lf)+gap;}
      if(uxp&&uxp.classList.contains('o')&&vis(uxp)){
        apply(uxp,'bottom',cursor+'px','important');
        var avail=Math.max(120,window.innerHeight-cursor-8);
        apply(uxp,'max-height',avail+'px','important');
      }
    }finally{
      busy=false;
      if(mo){mo.takeRecords&&mo.takeRecords();observe();}
    }
  }
  observe();
  layout();
  window.addEventListener('resize',schedule);
  window.addEventListener('orientationchange',schedule);
  window.addEventListener('load',schedule);
  document.addEventListener('DOMContentLoaded',schedule);
  setTimeout(schedule,300);setTimeout(schedule,1200);setTimeout(schedule,3000);
})();
</script>
<?php
}, 100);
