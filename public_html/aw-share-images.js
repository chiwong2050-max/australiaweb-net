/* Hook images and existing share buttons to the AWShare menu (aw-share.js). brandmark-apps-20261111. No tracking. */
(function(){
function boot(){
  var S=window.AWShare;
  if(!S){ if(boot.n++<50) return setTimeout(boot,100); return; }
  var host=(location.hostname||'').replace(/^www\./,'');
  function pageUrl(){
    var c=document.querySelector('link[rel="canonical"]');
    return (c&&c.href)||(location.origin+location.pathname);
  }
  function title(){
    var t=document.querySelector('meta[property="og:title"]');
    return ((t&&t.content)||document.title||host).trim();
  }
  function ogImg(){
    var t=document.querySelector('meta[property="og:image"]');
    return (t&&t.content)||'';
  }
  function label(t){
    t=(t||'').trim()||host;
    if(host && t.toLowerCase().indexOf(host.toLowerCase())<0) t=t+' · '+host;
    return t;
  }
  document.addEventListener('click',function(e){
    var b=e.target.closest('[data-share], [data-pf-share], [data-vshare], .lask-native, .aws-img-share');
    if(!b) return;
    if(b.tagName==='A' && /facebook\.com\/share|wa\.me|x\.com\/intent|twitter\.com\/intent|t\.me\/share|pinterest\.com|mailto:|sms:/.test(b.getAttribute('href')||'')) return;
    e.preventDefault();
    e.stopPropagation();
    var u=b.getAttribute('data-url')||b.getAttribute('data-share')||pageUrl();
    if(u && u.indexOf('http')!==0 && u.charAt(0)==='/') u=location.origin+u;
    var t=label(b.getAttribute('data-title')||title());
    var img=b.getAttribute('data-image')||ogImg();
    S.open(u,t,img||undefined);
  },true);
  document.querySelectorAll('.lask-native').forEach(function(n){
    n.hidden=false;
    if(!n.textContent||/share/i.test(n.textContent)) n.textContent='↗ Share';
  });
  document.querySelectorAll('.lask-share .lask-row, .lacm-share, .sharebar').forEach(function(row){
    if(row.querySelector('.aws-img-share')) return;
    var box=row.closest('[data-url], .lask-share');
    var b=S.button('Share');
    b.className+=' aws-img-share';
    if(box&&box.getAttribute('data-url')) b.setAttribute('data-url', box.getAttribute('data-url'));
    b.setAttribute('data-title', title());
    b.setAttribute('data-image', ogImg());
    row.insertBefore(b, row.firstChild);
  });
  var sel=[
    '.directorist-listing-single img',
    '.directorist-single-listing-hero img',
    '.directorist-single-contents-area img',
    '.directorist-listing-single__thumb img',
    '.atbd_listing_image img',
    'article .post-thumbnail img',
    'article .entry-content img:not(.emoji)',
    '.lask-card',
    'figure.wp-block-image img',
    '.gallery-item img'
  ].join(',');
  var seen=0;
  document.querySelectorAll(sel).forEach(function(img){
    if(seen>=12) return;
    if(img.closest('header,nav,footer,aside,.site-logo,.custom-logo-link,[class*="logo"]')) return;
    var w=img.naturalWidth||img.width||0;
    if(w && w<120) return;
    var hostEl=img.closest('figure,.directorist-listing-single,.directorist-listing-single__thumb,.atbd_listing_image,.post-thumbnail,.gallery-item,.lask-kit')||img.parentNode;
    if(!hostEl||hostEl.querySelector('.aws-img-share')) return;
    var b=S.button('Share');
    b.className+=' aws-img-share';
    b.setAttribute('data-image', img.currentSrc||img.src||'');
    b.setAttribute('data-url', pageUrl());
    b.setAttribute('data-title', img.alt||title());
    b.style.margin='6px 0 10px';
    img.insertAdjacentElement('afterend', b);
    seen++;
  });
  if(!document.querySelector('.aws-btn, .lask-share, [data-share], [data-pf-share], .sharebar')){
    var h=document.querySelector('article h1, h1.entry-title, .directorist-listing-details__listing-title, h1');
    if(h){
      var b=S.button('Share');
      b.className+=' aws-img-share';
      b.setAttribute('data-url', pageUrl());
      b.setAttribute('data-title', title());
      b.setAttribute('data-image', ogImg());
      h.insertAdjacentElement('afterend', b);
    }
  }
}
boot.n=0;
if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',boot);
else boot();
})();
