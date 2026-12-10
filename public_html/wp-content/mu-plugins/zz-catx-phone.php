<?php
/*
 * zz-catx-phone (t866, 2026-10-31): "Find phone number" (Google search link) + "Add the phone number" (moderated)
 * on directory listings that have no phone. Submissions go to the existing feedback table
 * ({base_prefix}site_feedback, type='phone', status='new') so the daily moderation routine sees them.
 * Approve/reject in wp-admin > Tools > Phone suggestions. Nothing is shown publicly until approved.
 * Undo: delete this file (and wp_catx_enrich table if wanted), purge caches.
 */
if (!defined('ABSPATH')) exit;
function cxp_host(){ return preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST))); }
function cxp_cfg(){ static $c; if($c!==null) return $c; $h=cxp_host();
  $m=[
   'localaus.xyz'=>['k'=>'wp','pt'=>'at_biz_dir','ph'=>'_phone','loc'=>'tax:at_biz_dir-location','cc'=>'Australia'],
   'localusa.app'=>['k'=>'wp','pt'=>'at_biz_dir','ph'=>'_phone','loc'=>'tax:at_biz_dir-location','cc'=>'USA'],
   'australiaweb.net'=>['k'=>'wp','pt'=>'aw_place','ph'=>'_aw_phone','loc'=>'tax:*','cc'=>'Australia','show'=>1,'need'=>'_aw_website'],
   'ourfaith.app'=>['k'=>'wp','pt'=>'church','ph'=>'of_phone','loc'=>'meta:of_city','cc'=>'meta:of_country'],
   'massagetherapy.place'=>['k'=>'wp','pt'=>'mt_listing','ph'=>'_mt_phone','loc'=>'meta:_mt_city','cc'=>'meta:_mt_country'],
   'beautytherapy.app'=>['k'=>'wp','pt'=>'bt_listing','ph'=>'_bt_phone','loc'=>'meta:_bt_city','cc'=>'meta:_bt_country'],
   'therapies.place'=>['k'=>'wp','pt'=>'tp_listing','ph'=>'_tp_phone','loc'=>'meta:_tp_city','cc'=>'meta:_tp_country'],
   'opencare.help'=>['k'=>'oc'],
   'web-sites.cn'=>['k'=>'wsc'],
  ];
  return $c=($m[$h]??[]); }
function cxp_lang(){ $l=function_exists('fb_lang')?fb_lang():substr(determine_locale(),0,2);
  if(cxp_host()==='web-sites.cn' && isset($GLOBALS['wsc_lang'])) $l=$GLOBALS['wsc_lang']==='en'?'en':'zh'; return $l; }
function cxp_t($k){ static $T=[
 'zh'=>['Find phone number'=>'查找电话号码','Add the phone number'=>'添加电话号码','No phone number listed yet.'=>'暂无电话号码。','Phone number'=>'电话号码',"I'm the owner"=>'我是店主','Send'=>'提交','Cancel'=>'取消','Thanks! We will check it before it appears.'=>'谢谢！审核后才会显示。','Please enter a valid phone number.'=>'请输入有效的电话号码。','Sorry, please try again later.'=>'抱歉，请稍后再试。','Opens a Google search in a new tab.'=>'在新标签页打开谷歌搜索。'],
 'es'=>['Find phone number'=>'Buscar teléfono','Add the phone number'=>'Añadir el teléfono','No phone number listed yet.'=>'Aún no hay teléfono.','Phone number'=>'Teléfono',"I'm the owner"=>'Soy el dueño','Send'=>'Enviar','Cancel'=>'Cancelar','Thanks! We will check it before it appears.'=>'¡Gracias! Lo revisaremos antes de mostrarlo.','Please enter a valid phone number.'=>'Introduce un teléfono válido.','Sorry, please try again later.'=>'Lo sentimos, inténtalo más tarde.','Opens a Google search in a new tab.'=>'Abre una búsqueda de Google en otra pestaña.'],
 'vi'=>['Find phone number'=>'Tìm số điện thoại','Add the phone number'=>'Thêm số điện thoại','No phone number listed yet.'=>'Chưa có số điện thoại.','Phone number'=>'Số điện thoại',"I'm the owner"=>'Tôi là chủ','Send'=>'Gửi','Cancel'=>'Hủy','Thanks! We will check it before it appears.'=>'Cảm ơn! Chúng tôi sẽ kiểm tra trước khi hiển thị.','Please enter a valid phone number.'=>'Vui lòng nhập số hợp lệ.','Sorry, please try again later.'=>'Xin lỗi, vui lòng thử lại sau.','Opens a Google search in a new tab.'=>'Mở tìm kiếm Google trong thẻ mới.'],
 'ar'=>['Find phone number'=>'ابحث عن رقم الهاتف','Add the phone number'=>'أضف رقم الهاتف','No phone number listed yet.'=>'لا يوجد رقم هاتف بعد.','Phone number'=>'رقم الهاتف',"I'm the owner"=>'أنا المالك','Send'=>'إرسال','Cancel'=>'إلغاء','Thanks! We will check it before it appears.'=>'شكرًا! سنراجعه قبل ظهوره.','Please enter a valid phone number.'=>'يرجى إدخال رقم صالح.','Sorry, please try again later.'=>'عذرًا، حاول لاحقًا.','Opens a Google search in a new tab.'=>'يفتح بحث Google في علامة تبويب جديدة.'],
 'hi'=>['Find phone number'=>'फ़ोन नंबर खोजें','Add the phone number'=>'फ़ोन नंबर जोड़ें','No phone number listed yet.'=>'अभी कोई फ़ोन नंबर नहीं है।','Phone number'=>'फ़ोन नंबर',"I'm the owner"=>'मैं मालिक हूँ','Send'=>'भेजें','Cancel'=>'रद्द करें','Thanks! We will check it before it appears.'=>'धन्यवाद! दिखाने से पहले हम जाँच करेंगे।','Please enter a valid phone number.'=>'कृपया सही नंबर डालें।','Sorry, please try again later.'=>'क्षमा करें, बाद में प्रयास करें।','Opens a Google search in a new tab.'=>'नए टैब में Google खोज खुलती है।'],
 'ko'=>['Find phone number'=>'전화번호 찾기','Add the phone number'=>'전화번호 추가','No phone number listed yet.'=>'아직 전화번호가 없습니다.','Phone number'=>'전화번호',"I'm the owner"=>'제가 사업주입니다','Send'=>'보내기','Cancel'=>'취소','Thanks! We will check it before it appears.'=>'감사합니다! 확인 후 표시됩니다.','Please enter a valid phone number.'=>'올바른 번호를 입력하세요.','Sorry, please try again later.'=>'잠시 후 다시 시도하세요.','Opens a Google search in a new tab.'=>'새 탭에서 Google 검색이 열립니다.'],
 'ja'=>['Find phone number'=>'電話番号を探す','Add the phone number'=>'電話番号を追加','No phone number listed yet.'=>'電話番号はまだありません。','Phone number'=>'電話番号',"I'm the owner"=>'オーナーです','Send'=>'送信','Cancel'=>'キャンセル','Thanks! We will check it before it appears.'=>'ありがとうございます。確認後に表示されます。','Please enter a valid phone number.'=>'正しい番号を入力してください。','Sorry, please try again later.'=>'後でもう一度お試しください。','Opens a Google search in a new tab.'=>'新しいタブでGoogle検索を開きます。'],
 'it'=>['Find phone number'=>'Trova il numero','Add the phone number'=>'Aggiungi il numero','No phone number listed yet.'=>'Nessun numero ancora.','Phone number'=>'Numero di telefono',"I'm the owner"=>'Sono il titolare','Send'=>'Invia','Cancel'=>'Annulla','Thanks! We will check it before it appears.'=>'Grazie! Lo controlleremo prima di pubblicarlo.','Please enter a valid phone number.'=>'Inserisci un numero valido.','Sorry, please try again later.'=>'Riprova più tardi.','Opens a Google search in a new tab.'=>'Apre una ricerca Google in una nuova scheda.'],
 'el'=>['Find phone number'=>'Βρείτε τηλέφωνο','Add the phone number'=>'Προσθέστε το τηλέφωνο','No phone number listed yet.'=>'Δεν υπάρχει ακόμη τηλέφωνο.','Phone number'=>'Τηλέφωνο',"I'm the owner"=>'Είμαι ο ιδιοκτήτης','Send'=>'Αποστολή','Cancel'=>'Ακύρωση','Thanks! We will check it before it appears.'=>'Ευχαριστούμε! Θα ελεγχθεί πριν εμφανιστεί.','Please enter a valid phone number.'=>'Εισαγάγετε έγκυρο αριθμό.','Sorry, please try again later.'=>'Δοκιμάστε ξανά αργότερα.','Opens a Google search in a new tab.'=>'Ανοίγει αναζήτηση Google σε νέα καρτέλα.'],
 'fr'=>['Find phone number'=>'Trouver le numéro','Add the phone number'=>'Ajouter le numéro','No phone number listed yet.'=>'Pas encore de numéro.','Phone number'=>'Numéro de téléphone',"I'm the owner"=>'Je suis le propriétaire','Send'=>'Envoyer','Cancel'=>'Annuler','Thanks! We will check it before it appears.'=>'Merci ! Nous vérifierons avant de l’afficher.','Please enter a valid phone number.'=>'Saisissez un numéro valide.','Sorry, please try again later.'=>'Réessayez plus tard.','Opens a Google search in a new tab.'=>'Ouvre une recherche Google dans un nouvel onglet.'],
 ]; $l=cxp_lang(); return $T[$l][$k]??$k; }

/* ---- listing context: returns null or [ref,name,place,url] when the current page is a listing WITHOUT phone ---- */
function cxp_ctx(){ static $x=false; if($x!==false) return $x; $x=null; $c=cxp_cfg(); if(!$c) return null;
  if($c['k']==='wp'){ if(!is_singular($c['pt'])) return null; $id=get_queried_object_id(); if(!$id||trim((string)get_post_meta($id,$c['ph'],true))!=='') return null; if(!empty($c['need'])&&!get_post_meta($id,$c['need'],true)) return null;
    $pl=[]; $loc=$c['loc'];
    if(strpos($loc,'meta:')===0) $pl[]=get_post_meta($id,substr($loc,5),true);
    else { $tx=substr($loc,4); $txs=$tx==='*'?array_filter(get_object_taxonomies(get_post_type($id)),function($t){return preg_match('/loc|region|city|state|suburb|town|area/',$t);}):[$tx];
      foreach($txs as $t){ $ts=get_the_terms($id,$t); if($ts&&!is_wp_error($ts)){ foreach($ts as $tm){ $pl[]=$tm->name; if($tm->parent){ $p=get_term($tm->parent); if($p&&!is_wp_error($p)) $pl[]=$p->name; } break; } } } }
    $cc=strpos($c['cc'],'meta:')===0?get_post_meta($id,substr($c['cc'],5),true):$c['cc']; if($cc && strlen($cc)<=3) $cc=['AU'=>'Australia','US'=>'USA','NZ'=>'New Zealand','GB'=>'UK','CA'=>'Canada'][strtoupper($cc)]??$cc;
    if($cc) $pl[]=$cc;
    return $x=['ref'=>'wp:'.$id,'name'=>get_the_title($id),'place'=>cxp_tidy(implode(' ',$pl)),'url'=>get_permalink($id)]; }
  global $wpdb; $p=trim(strtok((string)($_SERVER['REQUEST_URI']??'/'),'?'),'/');
  if($c['k']==='oc' && function_exists('oc_t') && preg_match('#^s/([^/]+)$#',$p,$m)){ $r=$wpdb->get_row($wpdb->prepare("SELECT id,name,city,region,phone FROM ".oc_t('services')." WHERE slug=%s AND status='publish'",$m[1]));
    if(!$r||trim($r->phone)!=='') return null; return $x=['ref'=>'oc:'.$r->id,'name'=>$r->name,'place'=>trim($r->city.' '.strtoupper($r->region)),'url'=>home_url('/'.$p.'/')]; }
  if($c['k']==='wsc' && function_exists('wsc_t') && preg_match('#(?:^|/)biz/(\d+)-#',$p,$m)){ [$B]=wsc_t(); $r=$wpdb->get_row($wpdb->prepare("SELECT id,name,city,phone FROM $B WHERE id=%d AND status='publish'",$m[1]));
    if(!$r||trim($r->phone)!=='') return null; return $x=['ref'=>'wsc:'.$r->id,'name'=>$r->name,'place'=>ucfirst($r->city),'url'=>home_url('/'.$p.'/')]; }
  return null; }

function cxp_tidy($s){ $s=preg_replace('/\s+-\s+/',' ',str_replace(',',' ',$s)); $o=[]; foreach(preg_split('/\s+/',trim($s)) as $w){ if($w!==''&&!in_array(strtolower($w),array_map('strtolower',$o),true)) $o[]=$w; } return implode(' ',$o); }
function cxp_block(){ $x=cxp_ctx(); if(!$x) return ''; $q='"'.$x['name'].'" '.$x['place'].' phone';
  $g='https://www.google.com/search?q='.rawurlencode($q); $ts=function_exists('fb_ts_keys')?fb_ts_keys():null;
  $h='<div class="cxp" style="margin:14px 0;padding:12px;border:1px solid #e3e3e3;border-radius:10px;background:#fafafa;font-size:15px">';
  $h.='<div style="color:#555;margin-bottom:8px">📞 '.esc_html(cxp_t('No phone number listed yet.')).'</div>';
  $h.='<a class="cxp-find" href="'.esc_url($g).'" target="_blank" rel="nofollow noopener noreferrer" title="'.esc_attr(cxp_t('Opens a Google search in a new tab.')).'" style="display:inline-block;padding:10px 14px;border-radius:8px;background:#1a73e8;color:#fff;text-decoration:none;font-weight:600;margin:0 8px 8px 0">🔎 '.esc_html(cxp_t('Find phone number')).'</a>';
  $h.='<a href="#" class="cxp-add" rel="nofollow" style="display:inline-block;padding:10px 4px;color:#1a73e8">➕ '.esc_html(cxp_t('Add the phone number')).'</a>';
  $h.='<form class="cxp-f" hidden style="margin-top:10px"><input type="hidden" name="ref" value="'.esc_attr($x['ref']).'"><input type="hidden" name="url" value="'.esc_attr($x['url']).'">';
  $h.='<input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">';
  $h.='<label style="display:block">'.esc_html(cxp_t('Phone number')).'<br><input name="phone" type="tel" inputmode="tel" maxlength="30" required style="width:100%;max-width:280px;padding:10px;font-size:16px"></label>';
  $h.='<label style="display:block;margin:8px 0"><input type="checkbox" name="owner" value="1"> '.esc_html(cxp_t("I'm the owner")).'</label>';
  if($ts) $h.='<div class="cf-turnstile" data-sitekey="'.esc_attr($ts[0]).'" style="min-height:65px"></div>';
  $h.='<button type="submit" style="padding:10px 16px;font-size:16px">'.esc_html(cxp_t('Send')).'</button> <button type="button" class="cxp-x" style="padding:10px 12px">'.esc_html(cxp_t('Cancel')).'</button><p class="cxp-m" role="status" style="margin:8px 0 0"></p></form></div>';
  return $h.cxp_js(); }

function cxp_js(){ if(!cxp_ctx()) return ''; $o=''; $ts=function_exists('fb_ts_keys')?fb_ts_keys():null;
  $L=wp_json_encode(['ok'=>cxp_t('Thanks! We will check it before it appears.'),'bad'=>cxp_t('Please enter a valid phone number.'),'err'=>cxp_t('Sorry, please try again later.'),'wait'=>cxp_t('Checking you\'re human, please wait…')]);
  $o.='<script>(function(){var api='.wp_json_encode(rest_url('catx/v1/phone')).',SK='.wp_json_encode($ts?$ts[0]:'').',L='.$L.',t0=Date.now(),WAIT=15000;'
.'function tsload(done){if(!SK)return;if(window.turnstile&&window.turnstile.render){done();return}if(window.__awTsLoad){window.__awTsLoad(done);return}done()}'
.'document.querySelectorAll(".cxp").forEach(function(b){var f=b.querySelector(".cxp-f"),m=b.querySelector(".cxp-m"),bx=f.querySelector(".cf-turnstile"),wid=null,tok="",tsfail=0;'
.'function start(){if(!SK||wid!==null||!bx)return;if(!(window.turnstile&&window.turnstile.render)){tsfail=1;return}try{wid=turnstile.render(bx,{sitekey:SK,callback:function(t){tok=t},"expired-callback":function(){tok=""}})}catch(e){tsfail=1}}'
.'b.querySelector(".cxp-add").onclick=function(e){e.preventDefault();f.hidden=!f.hidden;if(!f.hidden){try{f.phone.focus()}catch(e){}tsload(function(){start();if(wid===null)tsfail=1})}};b.querySelector(".cxp-x").onclick=function(){f.hidden=true};'
.'function go(){var fd=new FormData(f);fd.append("elapsed",Date.now()-t0);if(SK&&!tok)fd.append("aw_ts_lazy","1");var s=f.querySelector("[type=submit]");s.disabled=true;'
.'fetch(api,{method:"POST",body:fd,credentials:"same-origin"}).then(function(r){return r.json().then(function(j){return[r.ok,j]})}).then(function(x){if(x[0]){m.textContent=L.ok;f.phone.value="";}else m.textContent=(x[1]&&x[1].message)||L.err;}).catch(function(){m.textContent=L.err;}).finally(function(){s.disabled=false;if(window.turnstile&&wid!==null)try{turnstile.reset(wid)}catch(e){}});}'
.'f.onsubmit=function(e){e.preventDefault();var d=f.phone.value.replace(/\D/g,"");if(d.length<6||d.length>15){m.textContent=L.bad;return;}'
.'tsload(function(){start();if(wid===null)tsfail=1});'
.'if(SK&&!tok&&!tsfail){m.textContent=L.wait;var s=f.querySelector("[type=submit]");s.disabled=true;var t0w=Date.now();var iv=setInterval(function(){if(tok||tsfail||Date.now()-t0w>WAIT){clearInterval(iv);m.textContent="";s.disabled=false;go();}},250);return;}'
.'go();};});})();</script>'; return $o; }

/* placement: WP listings via the_content; custom renderers via output buffer */
add_action('template_redirect',function(){ $c=cxp_cfg(); if(!$c||is_admin()) return; if(function_exists('cxcb_data')&&cxcb_data()) return;
  if($c['k']==='wp'){ if(!is_singular($c['pt'])) return; $id=get_queried_object_id(); $p=trim((string)get_post_meta($id,$c['ph'],true));
    if($p!==''){ if(empty($c['show'])) return; $b='<p class="cxp-ph" style="font-size:17px;margin:10px 0">📞 <a href="tel:'.esc_attr(preg_replace('/[^\d+]/','',$p)).'">'.esc_html($p).'</a></p>'; }
    else { $b=cxp_block(); if(!$b) return; } $tags=['</h1>']; }
  else { if($c['k']==='wsc'||!cxp_ctx()) return; $b=cxp_block(); $tags=['</dl>','</main>','</article>']; }
  ob_start(function($o) use($b,$tags){ if(strpos($o,'class="cxp"')!==false) return $o; foreach($tags as $t){ $i=strpos($o,$t); if($i!==false) return substr_replace($o,$t.$b,$i,strlen($t)); } return $o; }); },1);
add_action('init',function(){ if(is_admin()||defined('REST_REQUEST')) return; $c=cxp_cfg(); if(($c['k']??'')!=='wsc'||!cxp_ctx()) return; $tags=['</dl>','</main>'];
  ob_start(function($o) use($tags){ if(strpos($o,'class="cxp"')!==false) return $o; $b=cxp_block(); foreach($tags as $t){ $i=strpos($o,$t); if($i!==false) return substr_replace($o,$t.$b,$i,strlen($t)); } return $o; }); },1);

/* ---- submit -> feedback table (moderation queue) ---- */
add_action('rest_api_init',function(){ register_rest_route('catx/v1','/phone',['methods'=>'POST','permission_callback'=>'__return_true','callback'=>function($r){
  if(!function_exists('fb_table')) return new WP_Error('x','Unavailable',['status'=>503]);
  if(trim((string)$r['website'])!=='') return ['ok'=>true]; if((int)$r['elapsed']>0&&(int)$r['elapsed']<2500) return ['ok'=>true];
  $ph=trim(preg_replace('/[^\d+()\- .]/','',(string)$r['phone'])); $d=preg_replace('/\D/','',$ph);
  if(strlen($d)<6||strlen($d)>15) return new WP_Error('bad',cxp_t('Please enter a valid phone number.'),['status'=>400]);
  $ref=(string)$r['ref']; if(!preg_match('/^(wp|oc|wsc):\d+$/',$ref)) return new WP_Error('bad','Bad listing',['status'=>400]);
  [$k,$id]=explode(':',$ref); $name='';
  if($k==='wp'){ $c=cxp_cfg(); if(get_post_type((int)$id)!==($c['pt']??'')) return new WP_Error('bad','Bad listing',['status'=>400]); $name=get_the_title((int)$id); }
  global $wpdb; $ip=fb_iphash();
  if((int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".fb_table()." WHERE ip_hash=%s AND created>%s",$ip,gmdate('Y-m-d H:i:s',time()-3600)))>=5) return new WP_Error('rate',cxp_t('Sorry, please try again later.'),['status'=>429]);
  if(($ts=fb_ts_keys())){
   $tok=sanitize_text_field((string)($r['cf-turnstile-response']??''));
   if($tok==='' && !empty($r['aw_ts_lazy'])){
    /* 2026-12-10: no unlimited lazy skip (a hand-crafted aw_ts_lazy=1 must not bypass Turnstile). The script
       could not load in this browser: allow at most 2 per IP per hour, the same limit the shared anti-spam
       check uses. Over the limit, reject. This route is not covered by the shared gate, so the counter lives here. */
    if(function_exists('catx_as_hit') && !catx_as_hit('cxp_lazy',2,HOUR_IN_SECONDS)) return new WP_Error('ts',cxp_t('Sorry, please try again later.'),['status'=>429]);
   } else {
    $v=wp_remote_post('https://challenges.cloudflare.com/turnstile/v0/siteverify',['timeout'=>8,'body'=>['secret'=>$ts[1],'response'=>$tok]]);
    $j=json_decode(wp_remote_retrieve_body($v),true);
    if(empty($j['success'])) return new WP_Error('ts',cxp_t('Sorry, please try again later.'),['status'=>400]);
   }
  }
  $url=esc_url_raw(mb_substr((string)$r['url'],0,500)); if($url && wp_parse_url($url,PHP_URL_HOST)!==wp_parse_url(home_url(),PHP_URL_HOST)) $url='';
  $msg='Phone suggestion: '.$ph.' | owner: '.(!empty($r['owner'])?'yes':'no').' | listing: '.mb_substr($name,0,120).' [ref:'.$ref.'] (approve in wp-admin > Tools > Phone suggestions)';
  $wpdb->insert(fb_table(),['blog_id'=>get_current_blog_id(),'created'=>gmdate('Y-m-d H:i:s'),'type'=>'phone','message'=>$msg,'email'=>'','url'=>$url,'lang'=>substr(cxp_lang(),0,5),'ip_hash'=>$ip,'status'=>'new']);
  return ['ok'=>true]; }]); });

/* ---- apply a phone to a listing (used by approval + enrichment) ---- */
function cxp_apply($ref,$ph){ global $wpdb; [$k,$id]=explode(':',$ref); $id=(int)$id; $c=cxp_cfg();
  if($k==='wp'){ if(get_post_type($id)!==$c['pt']) return false; update_post_meta($id,$c['ph'],$ph); clean_post_cache($id); if(function_exists('tg_rebuild')) wp_schedule_single_event(time()+60,'tg_rebuild'); return true; }
  if($k==='oc' && function_exists('oc_t')) return (bool)$wpdb->update(oc_t('services'),['phone'=>$ph],['id'=>$id]);
  if($k==='wsc' && function_exists('wsc_t')){ [$B]=wsc_t(); return (bool)$wpdb->update($B,['phone'=>$ph],['id'=>$id]); }
  return false; }

/* ---- wp-admin moderation ---- */
add_action('admin_menu',function(){ if(!cxp_cfg()||!function_exists('fb_table')) return; add_management_page('Phone suggestions','Phone suggestions','manage_options','cxp-mod','cxp_admin'); });
function cxp_admin(){ global $wpdb; $T=fb_table();
  if(!empty($_POST['cxp_id']) && check_admin_referer('cxp_mod')){ $id=(int)$_POST['cxp_id']; $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $T WHERE id=%d AND type='phone'",$id));
    if($row){ if($_POST['do']==='approve' && preg_match('/^Phone suggestion: (.+?) \| owner.*\[ref:((?:wp|oc|wsc):\d+)\]/',$row->message,$m)){ $ph=sanitize_text_field($_POST['phone']??$m[1]); $ok=cxp_apply($m[2],$ph);
        $wpdb->update($T,['status'=>$ok?'done':'new','updated'=>gmdate('Y-m-d H:i:s')],['id'=>$id]); echo '<div class="notice notice-'.($ok?'success':'error').'"><p>'.($ok?'Approved and published. Purge page/Cloudflare cache for that URL.':'Could not apply.').'</p></div>'; }
      elseif($_POST['do']==='reject'){ $wpdb->update($T,['status'=>'rejected','updated'=>gmdate('Y-m-d H:i:s')],['id'=>$id]); echo '<div class="notice notice-info"><p>Rejected.</p></div>'; } } }
  $rows=$wpdb->get_results($wpdb->prepare("SELECT * FROM $T WHERE type='phone' AND status='new' AND blog_id=%d ORDER BY id DESC LIMIT 200",get_current_blog_id()));
  echo '<div class="wrap"><h1>Phone suggestions</h1><p>Visitor-submitted numbers. Nothing is public until you approve. Check the number (e.g. call or check the business site) first.</p><table class="widefat striped"><tr><th>When (UTC)</th><th>Suggestion</th><th>Listing</th><th></th></tr>';
  if(!$rows) echo '<tr><td colspan=4>No pending suggestions.</td></tr>';
  foreach($rows as $r){ preg_match('/^Phone suggestion: (.+?) \|/',$r->message,$m);
    echo '<tr><td>'.esc_html($r->created).'</td><td>'.esc_html($r->message).'</td><td><a href="'.esc_url($r->url).'" target="_blank">open</a></td><td><form method="post">'.wp_nonce_field('cxp_mod','_wpnonce',true,false).'<input type="hidden" name="cxp_id" value="'.(int)$r->id.'"><input name="phone" value="'.esc_attr($m[1]??'').'" size="16"> <button class="button button-primary" name="do" value="approve">Approve</button> <button class="button" name="do" value="reject">Reject</button></form></td></tr>'; }
  echo '</table></div>'; }
