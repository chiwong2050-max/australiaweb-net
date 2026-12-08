<?php
/*
 * zz-claim-voice (2026-11-10): free on-page voice guide for claiming a listing.
 *  - "Listen" reads the claim steps aloud; "Tap to guide" plays one step per tap; "Stop" stops.
 *  - Steps are always shown as plain text, nothing autoplays, works with sound off.
 *  - Audio: short pre-made clips made with the free Piper voice en_US-lessac-medium (computer-generated),
 *    served as static files from /claim-voice/v1/ on this site. No outside voice service, no API calls.
 *  - Contexts: the verified claim box on listing pages (listing-claim plugin, details.lcv-claim),
 *    the /claim-your-listing/ hand-checked claim page, and ourfaith /claim-your-church/.
 *  - English pages only (other languages keep the existing text, no audio).
 * Undo: /root/bk/claim-voice-20261110/UNDO.sh
 */
if (!defined('ABSPATH')) exit;
function cvg_en(){
  if (function_exists('ofc_l') && isset($GLOBALS['ofc_lang'])) return $GLOBALS['ofc_lang']==='en';
  if (function_exists('cxc_lang')) return cxc_lang()==='en';
  if (function_exists('fb_lang')) return fb_lang()==='en';
  return strpos((string)determine_locale(),'en')===0;
}
function cvg_sets(){ return [
 'lcv'=>['title'=>'How claiming works, step by step','items'=>[
   ['lcv-0','Claiming this listing is free, and we never ask for ID.'],
   ['lcv-1','<strong>Step 1.</strong> Press the green claim button. Enter your name, your role and your work email (phone is optional). Tick the box to agree to the claim terms, then press <em>Continue</em>.'],
   ['lcv-2','<strong>Step 2.</strong> Choose how to show you represent the business. If this listing shows an email address or a website, the quickest way is an email code: we email a 6-digit code to the address on this listing, or to an address at the business’s own website. Type the code in within 30 minutes.'],
   ['lcv-3','<strong>Another way.</strong> If you can edit the business website, choose the website code. Add the small code we show you to your home page, or upload it as a text file, then press <em>Check my website</em>.'],
   ['@4','@4'],
   ['lcv-5','<strong>What happens next.</strong> Once your email code or website code is confirmed, you manage this listing and can set your password and sign in. Changes you make may be checked before they appear. If you asked for a manual check, we will contact you by email.'],
 ]],
 'man'=>['title'=>'How to claim your listing, step by step','items'=>[
   ['man-0','Claiming your listing is free.'],
   ['man-1','<strong>Step 1.</strong> Make sure the business named on this page is the one you run. If it is not, go back and open the right listing first.'],
   ['man-2','<strong>Step 2.</strong> Enter your name, your email and your role, such as owner or manager. Your phone number is optional.'],
   ['man-3','<strong>Step 3.</strong> In the message box, tell us how we can confirm you run it, for example your business website or a work email address. Tick the box to agree, then press <em>Send claim</em>.'],
   ['man-4','<strong>What happens next.</strong> We check every claim by hand, so it is not approved straight away. We will be in touch by email. Once your claim is confirmed, you can update the listing details, add photos and post events.'],
 ]],
 'ch'=>['title'=>'How to claim your church page, step by step','items'=>[
   ['ch-0','Claiming your church page is free.'],
   ['ch-1','<strong>Step 1.</strong> Sign in, or join free. You need an account so the church page can be linked to you.'],
   ['ch-2','<strong>Step 2.</strong> Enter your name, choose your role at the church, and give an official church email address and a phone number.'],
   ['ch-3','<strong>Step 3.</strong> Tell us how we can check that you serve at this church, for example a church website that lists you. Then press <em>Submit for review</em>.'],
   ['ch-4','<strong>What happens next.</strong> A person checks every claim before linking the page to your account, so it is not approved straight away. Once it is approved, you can keep your church page up to date.'],
 ]],
]; }
function cvg_html($set,$hidden=false){
  $S=cvg_sets()[$set]; $base=home_url('/claim-voice/v1/');
  $us=function_exists('lcv_cfg') && (lcv_cfg()['region']??'')==='US';
  $h='<div class="cvg"'.($hidden?' id="cvg-lcv" hidden':'').' data-cvg><p class="cvg-h"><strong>'.esc_html($S['title']).'</strong></p>'
    .'<div class="cvg-ctl" hidden><button type="button" class="cvg-b cvg-listen" aria-pressed="false">🔊 <span>Listen to the steps</span></button> '
    .'<button type="button" class="cvg-b cvg-next">👆 <span>Tap to guide: start</span></button> '
    .'<button type="button" class="cvg-b cvg-stop" hidden>■ Stop</button>'
    .'<small class="cvg-n">Computer-generated voice. Nothing plays until you press a button. You can also just read the steps.</small></div><ol class="cvg-s">';
  foreach($S['items'] as $it){
    if($it[0]==='@4') $it=$us?['lcv-4us','<strong>No business website or email?</strong> Ask for a manual check instead. We compare your details by hand with public business registers, such as your state’s business search. This can take a few days.']
                              :['lcv-4au','<strong>No business website or email?</strong> Ask for a manual check instead. We compare your details by hand with public records, such as ABN Lookup. This can take a few days.'];
    $h.='<li data-a="'.esc_url($base.$it[0].'.mp3').'">'.wp_kses($it[1],['strong'=>[],'em'=>[]]).'</li>';
  }
  return $h.'</ol><p class="cvg-live" aria-live="polite" style="position:absolute;left:-9999px"></p></div>';
}
function cvg_assets(){ static $d=0; if($d) return ''; $d=1; ob_start(); ?>
<style>.cvg{border:1px solid #cfe0d8;background:#f4faf7;border-radius:10px;padding:12px 14px;margin:1em 0;max-width:640px;font-size:15px;line-height:1.5;color:#222}.cvg-h{margin:0 0 .4em}.cvg-ctl{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:0 0 .5em}.cvg-b{font:inherit;font-weight:600;padding:9px 14px;min-height:44px;border-radius:8px;border:1px solid #0b6e4f;background:#fff;color:#0b6e4f;cursor:pointer}.cvg-b.cvg-listen{background:#0b6e4f;color:#fff}.cvg-n{flex-basis:100%;color:#555;font-size:12.5px}.cvg-s{margin:.2em 0 0 1.2em;padding:0}.cvg-s li{margin:.35em 0;padding:.25em .4em;border-radius:6px}.cvg-s li.on{background:#fff3c4;outline:2px solid #f2b705}</style>
<script>(function(){function init(box){if(!box||box.cvgOk)return;box.cvgOk=1;var L=[].slice.call(box.querySelectorAll('li[data-a]')),c=box.querySelector('.cvg-ctl'),bl=box.querySelector('.cvg-listen'),bn=box.querySelector('.cvg-next'),bs=box.querySelector('.cvg-stop'),lv=box.querySelector('.cvg-live');if(!L.length||!window.Audio)return;c.hidden=false;
var au=new Audio();au.preload='none';var i=0,mode='',busy=0;
function mark(k){L.forEach(function(li,j){li.classList.toggle('on',j===k);if(j===k)li.setAttribute('aria-current','step');else li.removeAttribute('aria-current');});}
function lbl(){bn.querySelector('span').textContent=(mode==='tap'&&busy)?'Skip to the next part':(i>=L.length?'Start the guide again':(i===0?'Tap to guide: start':'Tap for the next part ('+(i+1)+' of '+L.length+')'));bl.querySelector('span').textContent=(mode==='all'&&!au.paused)?'Pause':'Listen to the steps';bl.setAttribute('aria-pressed',mode==='all'&&!au.paused?'true':'false');bs.hidden=!(busy||mode);}
function play(k){if(k>=L.length){stop(true);return;}mark(k);lv.textContent=L[k].textContent;au.src=L[k].getAttribute('data-a');busy=1;var p=au.play();if(p&&p.catch)p.catch(function(){busy=0;lbl();});try{if(L[k].getBoundingClientRect().top<0||L[k].getBoundingClientRect().bottom>innerHeight)L[k].scrollIntoView({block:'nearest',behavior:'smooth'});}catch(e){}lbl();}
function stop(end){au.pause();try{au.currentTime=0;}catch(e){}busy=0;mode='';if(end!==true){mark(-1);i=0;}lbl();}
au.addEventListener('ended',function(){busy=0;if(mode==='all'){i++;if(i<L.length)play(i);else{mode='';i=L.length;lbl();}}else{i++;lbl();}});
au.addEventListener('pause',lbl);au.addEventListener('play',lbl);
bl.addEventListener('click',function(){if(mode==='all'){if(au.paused){au.play();}else{au.pause();}lbl();return;}mode='all';if(i>=L.length)i=0;play(i);});
bn.addEventListener('click',function(){if(mode==='tap'&&busy)i++;mode='tap';au.pause();if(i>=L.length)i=0;play(i);});
bs.addEventListener('click',function(){stop();});
L.forEach(function(li,j){li.style.cursor='pointer';li.title='Tap to hear this step';li.addEventListener('click',function(e){if(e.target.closest('a'))return;mode='tap';au.pause();i=j;play(j);});});
lbl();}
function go(){var t=document.getElementById('cvg-lcv');if(t){var f=document.querySelector('details.lcv-claim input[name="action"][value="lcv_start"]'),d=f&&f.closest('details');if(d){var s=d.querySelector('summary');s.insertAdjacentElement('afterend',t);t.hidden=false;}else{t.parentNode.removeChild(t);t=null;}}
[].forEach.call(document.querySelectorAll('[data-cvg]'),function(b){if(!b.hidden)init(b);});}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',go);else go();})();</script>
<?php return ob_get_clean(); }

/* listing pages: verified claim box (listing-claim plugin). The box itself is not filterable, so the guide is printed once in the footer and moved into the box by JS. */
add_action('wp_footer', function(){
  if (is_admin() || !function_exists('lcv_cfg') || !function_exists('lcv_block')) return;
  $t=array_keys(lcv_cfg()['types']); if(!$t || !is_singular($t) || !cvg_en()) return;
  $id=get_queried_object_id(); if(function_exists('lcv_is_claimed') && lcv_is_claimed($id)) return;
  if(function_exists('lcv_eligible') && !lcv_eligible($id)) return;
  echo cvg_html('lcv',true).cvg_assets(); // phpcs:ignore
}, 40);

/* claim pages: /claim-your-listing/ (hand-checked claims) and ourfaith /claim-your-church/ */
add_filter('the_content', function($c){
  if (is_admin() || !in_the_loop() || !is_main_query() || !cvg_en()) return $c;
  if (is_page('claim-your-listing')) { if(($_GET['lusk_claim']??'')==='ok' || ($_GET['lask_claim']??'')==='ok') return $c; return cvg_html('man').cvg_assets().$c; }
  if (is_page('claim-your-church')) return cvg_html('ch').cvg_assets().$c;
  return $c;
}, 30);
