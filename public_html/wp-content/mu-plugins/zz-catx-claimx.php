<?php
/*
 * zz-catx-claimx (t868, 2026-10-31): extras on top of the shared Listing Claim Verification plugin (listing-claim, lcv_*).
 *  1) Claim button wording "Is this your business? Claim it free" (translated).
 *  2) Visitor note next to call / website / directions buttons: "Mention you found them on <Site>".
 *  3) Owner badge + embed snippet + printable QR poster, shown ONLY to the verified owner (_lcv_owner) of a listing.
 *  4) Owner edits of Directorist / australiaweb listings go to "pending" (moderation), same as the mt/bt/tp/ausstay owner forms.
 * Claims queue = {prefix}lcv_claims (status 'pending' = waiting for admin), wp-admin > Tools > Listing claims.
 * QR is generated on this server with bundled phpqrcode (LGPL), no external API.
 * Undo: delete this file + catx-lib/phpqrcode.php, purge caches. Does not touch listing-claim or zz-catx-phone.
 */
if (!defined('ABSPATH')) exit;
function cxc_lang(){ if(isset($GLOBALS['wsc_lang'])) return $GLOBALS['wsc_lang']==='en'?'en':'zh'; return function_exists('fb_lang')?fb_lang():substr(determine_locale(),0,2); }
function cxc_t($k){ static $T=[
 'zh'=>['note'=>'联系时请说是在 %s 上找到他们的','claim'=>'这是您的商家吗？免费认领','badge'=>'我们在 %s 上','tools'=>'您的徽章和二维码海报','embed'=>'把这段代码粘贴到您的网站上：','poster'=>'打印二维码海报','scan'=>'扫码在 %s 上查看我们','print'=>'打印','dl'=>'下载二维码 (PNG)'],
 'es'=>['note'=>'Diles que los encontraste en %s','claim'=>'¿Es tu negocio? Reclámalo gratis','badge'=>'Estamos en %s','tools'=>'Tu insignia y póster con código QR','embed'=>'Pega este código en tu sitio web:','poster'=>'Imprimir póster QR','scan'=>'Escanea para vernos en %s','print'=>'Imprimir','dl'=>'Descargar código QR (PNG)'],
 'vi'=>['note'=>'Hãy nói bạn tìm thấy họ trên %s','claim'=>'Đây là doanh nghiệp của bạn? Nhận miễn phí','badge'=>'Chúng tôi có trên %s','tools'=>'Huy hiệu và áp phích mã QR của bạn','embed'=>'Dán mã này vào trang web của bạn:','poster'=>'In áp phích QR','scan'=>'Quét để xem chúng tôi trên %s','print'=>'In','dl'=>'Tải mã QR (PNG)'],
 'ar'=>['note'=>'أخبرهم أنك وجدتهم على %s','claim'=>'هل هذا نشاطك التجاري؟ اطلبه مجانًا','badge'=>'نحن على %s','tools'=>'شارتك وملصق رمز QR','embed'=>'الصق هذا الرمز في موقعك:','poster'=>'اطبع ملصق QR','scan'=>'امسح لترانا على %s','print'=>'طباعة','dl'=>'تنزيل رمز QR (PNG)'],
 'hi'=>['note'=>'उन्हें बताएँ कि आपने उन्हें %s पर पाया','claim'=>'क्या यह आपका व्यवसाय है? मुफ़्त में क्लेम करें','badge'=>'हम %s पर हैं','tools'=>'आपका बैज और QR पोस्टर','embed'=>'यह कोड अपनी वेबसाइट पर लगाएँ:','poster'=>'QR पोस्टर प्रिंट करें','scan'=>'%s पर हमें देखने के लिए स्कैन करें','print'=>'प्रिंट','dl'=>'QR कोड डाउनलोड करें (PNG)'],
 'ko'=>['note'=>'%s에서 찾았다고 말씀해 주세요','claim'=>'내 업체인가요? 무료로 등록하세요','badge'=>'%s에 있어요','tools'=>'배지와 QR 포스터','embed'=>'이 코드를 웹사이트에 붙여넣으세요:','poster'=>'QR 포스터 인쇄','scan'=>'스캔해서 %s에서 보기','print'=>'인쇄','dl'=>'QR 코드 다운로드 (PNG)'],
 'ja'=>['note'=>'%sで見つけたとお伝えください','claim'=>'あなたのお店ですか？無料で登録','badge'=>'%sに掲載中','tools'=>'バッジとQRポスター','embed'=>'このコードをサイトに貼り付けてください：','poster'=>'QRポスターを印刷','scan'=>'スキャンして%sで見る','print'=>'印刷','dl'=>'QRコードをダウンロード (PNG)'],
 'it'=>['note'=>'Di\' che li hai trovati su %s','claim'=>'È la tua attività? Rivendicala gratis','badge'=>'Siamo su %s','tools'=>'Il tuo badge e poster QR','embed'=>'Incolla questo codice sul tuo sito:','poster'=>'Stampa poster QR','scan'=>'Scansiona per vederci su %s','print'=>'Stampa','dl'=>'Scarica codice QR (PNG)'],
 'el'=>['note'=>'Πείτε τους ότι τους βρήκατε στο %s','claim'=>'Είναι η επιχείρησή σας; Διεκδικήστε τη δωρεάν','badge'=>'Είμαστε στο %s','tools'=>'Το σήμα και η αφίσα QR σας','embed'=>'Επικολλήστε αυτόν τον κώδικα στον ιστότοπό σας:','poster'=>'Εκτύπωση αφίσας QR','scan'=>'Σαρώστε για να μας δείτε στο %s','print'=>'Εκτύπωση','dl'=>'Λήψη κωδικού QR (PNG)'],
 'fr'=>['note'=>'Dites-leur que vous les avez trouvés sur %s','claim'=>'C’est votre entreprise ? Revendiquez-la gratuitement','badge'=>'Nous sommes sur %s','tools'=>'Votre badge et affiche QR','embed'=>'Collez ce code sur votre site :','poster'=>'Imprimer l’affiche QR','scan'=>'Scannez pour nous voir sur %s','print'=>'Imprimer','dl'=>'Télécharger le code QR (PNG)'],
];
 $E=['note'=>'Mention you found them on %s','claim'=>'Is this your business? Claim it free','badge'=>"We're on %s",'tools'=>'Your badge & QR poster','embed'=>'Paste this code on your website:','poster'=>'Print QR poster','scan'=>'Scan to see us on %s','print'=>'Print','dl'=>'Download QR code (PNG)'];
 $l=cxc_lang(); return $T[$l][$k]??$E[$k]; }
function cxc_brand(){ $n=trim(wp_specialchars_decode(get_bloginfo('name'),ENT_QUOTES)); return $n!==''?$n:preg_replace('/^www\./','',parse_url(home_url(),PHP_URL_HOST)); }
function cxc_types(){ if(function_exists('lcv_cfg')) return array_keys(lcv_cfg()['types']); return []; }
function cxc_is_listing(){ if(is_admin()) return false; $t=cxc_types(); if($t && is_singular($t)) return true;
  $p=trim(strtok((string)($_SERVER['REQUEST_URI']??'/'),'?'),'/'); $h=preg_replace('/^www\./','',parse_url(home_url(),PHP_URL_HOST));
  if($h==='opencare.help' && preg_match('#^s/[^/]+$#',$p)) return true;
  if($h==='web-sites.cn' && preg_match('#(?:^|/)biz/\d+-#',$p)) return true;
  return false; }

/* 1) claim button wording */
add_filter('gettext_lcv', function($tr,$txt){ return $txt==='Is this your business or organisation? Claim this listing (free)'?cxc_t('claim'):$tr; },10,2);

/* 2) visitor note, placed by JS right after the block holding the call / website / directions buttons */
add_action('wp_footer', function(){ if(!cxc_is_listing()) return;
  $n=sprintf(cxc_t('note'),cxc_brand()); ?>
<style>.cxn{font-size:13px;color:#555;margin:6px 0 10px;line-height:1.4}.cxn:before{content:"💬 "}</style>
<script>(function(){var t=<?php echo wp_json_encode($n); ?>;var m=document.querySelector('main,article,#main,.site-main,.wsc,.oc,body');if(!m||document.querySelector('.cxn'))return;
var A=[].slice.call(m.querySelectorAll('a[href^="tel:"],a[href*="maps.google"],a[href*="google.com/maps"],a[href*="maps.apple"],a[href*="openstreetmap.org/directions"],a[href*="directions"],a.website,a[rel~="external"][href^="http"]')).filter(function(a){return !a.closest('header,footer,nav,.cxp,.lcv-claim,.cxn,.fb-wrap')&&a.offsetParent!==null;});
if(!A.length)return;var a=A[0],b=a.parentElement;while(b&&b!==m&&b.parentElement&&b.parentElement!==m&&getComputedStyle(b).display.indexOf('inline')===0)b=b.parentElement;
if(b&&b.tagName==='LI')b=b.parentElement;var p=document.createElement('p');p.className='cxn';p.textContent=t;(b&&b!==m)?b.insertAdjacentElement('afterend',p):a.insertAdjacentElement('afterend',p);})();</script>
<?php },30);

/* 3) owner badge / QR poster */
function cxc_qr_png($text){ if(!class_exists('QRcode')) require_once __DIR__.'/catx-lib/phpqrcode.php'; ob_start(); QRcode::png($text,false,QR_ECLEVEL_M,10,4); return ob_get_clean(); }
function cxc_svg(){ $t=htmlspecialchars(sprintf(cxc_t('badge'),cxc_brand()),ENT_XML1|ENT_QUOTES,'UTF-8'); $w=max(200,min(340,60+mb_strlen($t)*8));
  return '<svg xmlns="http://www.w3.org/2000/svg" width="'.$w.'" height="48" viewBox="0 0 '.$w.' 48" role="img" aria-label="'.$t.'"><rect width="'.$w.'" height="48" rx="10" fill="#1d3b53"/><circle cx="24" cy="24" r="11" fill="#ffc94a"/><path d="M19 24l3.5 3.5L29 21" stroke="#1d3b53" stroke-width="3" fill="none" stroke-linecap="round"/><text x="44" y="30" font-family="Arial,Helvetica,sans-serif" font-size="15" font-weight="700" fill="#fff">'.$t.'</text></svg>'; }
add_action('init', function(){ if(isset($_GET['catx_badge'])){ header('Content-Type: image/svg+xml; charset=utf-8'); header('Cache-Control: public, max-age=2592000'); header('Access-Control-Allow-Origin: *'); header('X-Robots-Tag: noindex'); echo cxc_svg(); exit; } },1);
function cxc_owner_ok($id){ return $id && is_user_logged_in() && ((int)get_post_meta($id,'_lcv_owner',true)===get_current_user_id() || current_user_can('manage_options')) && in_array(get_post_type($id),cxc_types(),true); }
function cxc_badge_url(){ return add_query_arg('catx_badge',cxc_lang()==='en'?1:cxc_lang(),home_url('/')); }
function cxc_snippet($id){ $l=sprintf(cxc_t('badge'),cxc_brand()); return '<a href="'.esc_url(get_permalink($id)).'" target="_blank" rel="noopener"><img src="'.esc_url(cxc_badge_url()).'" alt="'.esc_attr($l).'" height="48" style="border:0"></a>'; }
function cxc_owner_box($id){ if(!cxc_owner_ok($id)||!get_post_meta($id,'_lcv_owner',true)) return '';
  $pu=add_query_arg(['action'=>'catx_poster','listing'=>$id],admin_url('admin-post.php'));
  return '<div class="cxc-owner" style="border:1px solid #d9e2ea;border-radius:12px;padding:14px;margin:16px 0;background:#f7fafc;max-width:640px"><strong>'.esc_html(cxc_t('tools')).'</strong>'
   .'<p style="margin:10px 0">'.cxc_snippet($id).'</p><label style="font-size:14px">'.esc_html(cxc_t('embed')).'<textarea readonly rows="3" onclick="this.select()" style="width:100%;font:12px monospace;margin-top:4px">'.esc_textarea(cxc_snippet($id)).'</textarea></label>'
   .'<p style="margin:10px 0 0"><a href="'.esc_url($pu).'" style="display:inline-block;padding:10px 16px;border-radius:8px;background:#1d3b53;color:#fff;text-decoration:none;font-weight:600">🖨️ '.esc_html(cxc_t('poster')).'</a> &nbsp;<a href="'.esc_url(add_query_arg('dl',1,$pu)).'" rel="nofollow">'.esc_html(cxc_t('dl')).'</a></p></div>'; }
add_action('wp', function(){ $t=cxc_types(); if(!$t||!is_user_logged_in()||!is_singular($t)) return; $id=get_queried_object_id(); if(!cxc_owner_ok($id)) return;
  add_filter('the_content',function($c)use($id){ static $d=0; if($d||get_the_ID()!==$id) return $c; $d=1; $GLOBALS["cxc_done_".$id]=1; return $c.cxc_owner_box($id); },1000);
  add_action("get_footer",function()use($id){ static $d=0; if($d) return; $d=1; if(empty($GLOBALS["cxc_done_".$id])) echo "<div style=\"max-width:1200px;margin:0 auto;padding:0 15px\">".cxc_owner_box($id)."</div>"; },2); });
/* owner dashboards (/my-listing/ on mt/bt/tp/ausstay, /dashboard/ on Directorist sites): list badge boxes for every owned listing */
add_filter('the_content', function($c){ if(!is_user_logged_in()||!is_page(['my-listing','dashboard'])||!in_the_loop()) return $c; static $d=0; if($d) return $c; $d=1;
  $ids=get_posts(['post_type'=>cxc_types(),'post_status'=>'publish','meta_key'=>'_lcv_owner','meta_value'=>get_current_user_id(),'fields'=>'ids','numberposts'=>20]);
  $h=''; foreach($ids as $i) $h.='<p style="margin:16px 0 0"><strong>'.esc_html(get_the_title($i)).'</strong></p>'.cxc_owner_box($i); return $c.$h; },1001);
$cxc_poster=function(){ $id=(int)($_GET['listing']??0); if(!cxc_owner_ok($id)){ auth_redirect(); wp_die('Only the verified owner of this listing can open its poster.','Not allowed',403); }
  $url=get_permalink($id); $png=cxc_qr_png($url);
  if(!empty($_GET['dl'])){ header('Content-Type: image/png'); header('Content-Disposition: attachment; filename="qr-'.$id.'.png"'); echo $png; exit; }
  nocache_headers(); $b=cxc_brand(); $title=get_the_title($id); ?>
<!doctype html><html lang="<?php echo esc_attr(cxc_lang()); ?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?php echo esc_html($title.' – '.$b); ?></title>
<style>body{font-family:system-ui,Arial,sans-serif;margin:0;background:#eef2f5}.pg{max-width:560px;margin:20px auto;background:#fff;border-radius:14px;padding:28px 22px;text-align:center;box-shadow:0 2px 12px rgba(0,0,0,.08)}h1{font-size:26px;margin:.2em 0 .1em;line-height:1.2}.s{color:#444;font-size:18px;margin:.6em 0}.qr{width:min(320px,80vw);height:auto;image-rendering:pixelated}.u{font-size:13px;color:#666;word-break:break-all}.btn{display:inline-block;margin:14px 6px 0;padding:12px 18px;border-radius:8px;background:#1d3b53;color:#fff;text-decoration:none;font-weight:600;border:0;font-size:16px;cursor:pointer}@media print{body{background:#fff}.pg{box-shadow:none;margin:0 auto}.np{display:none}}</style></head><body>
<div class="pg"><div><?php echo cxc_svg(); ?></div><h1><?php echo esc_html($title); ?></h1><p class="s"><?php echo esc_html(sprintf(cxc_t('scan'),$b)); ?></p>
<img class="qr" src="data:image/png;base64,<?php echo base64_encode($png); ?>" alt="QR"><p class="u"><?php echo esc_html($url); ?></p>
<p class="np"><button class="btn" onclick="print()">🖨️ <?php echo esc_html(cxc_t('print')); ?></button><a class="btn" style="background:#5b6b78" href="<?php echo esc_url(add_query_arg('dl',1)); ?>"><?php echo esc_html(cxc_t('dl')); ?></a></p></div></body></html>
<?php exit; };
add_action('admin_post_catx_poster',$cxc_poster); add_action('admin_post_nopriv_catx_poster',function(){ wp_safe_redirect(wp_login_url(add_query_arg(['action'=>'catx_poster','listing'=>(int)($_GET['listing']??0)],admin_url('admin-post.php')))); exit; });

/* 4) owner edits are moderated: a non-admin editing a live Directorist / australiaweb listing sends it to review */
add_filter('wp_insert_post_data', function($d,$a){ if(empty($a['ID'])||current_user_can('edit_others_posts')) return $d;
  if(!in_array($d['post_type'],['at_biz_dir','aw_place','tbiz'],true)) return $d;
  if(get_post_status((int)$a['ID'])==='publish' && $d['post_status']==='publish' && is_user_logged_in()) $d['post_status']='pending'; return $d; },99,2);
