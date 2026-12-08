<?php
/* Plugin Name: CATX Contact box (shared, same file on every directory site, 2026-11-01).
 * Near the top of each place page: 📞 Call (tel:) when a real phone is in our data, else 🔍 "Find phone on Google" (plain outbound
 * search link, nofollow, new tab; nothing fetched or stored) + moderated "Add the phone number" (zz-catx-phone); Website; Opening hours;
 * "Suggest a correction / add details" -> existing moderated feedback widget (zz-feedback, nothing auto-published).
 * Undo: /root/bk/contactbox-20261101/UNDO.sh */
if (!defined('ABSPATH')) exit;
function cxcb_host(){ return preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST))); }
function cxcb_cfg(){ $m=[
  'localaus.xyz'=>['pt'=>'at_biz_dir','ph'=>'_phone','web'=>'_website','hr'=>['_opening_hours','_cxe_hours']],
  'localusa.app'=>['pt'=>'at_biz_dir','ph'=>'_phone','web'=>'_website','hr'=>['_opening_hours','_cxe_hours']],
  'australiaweb.net'=>['pt'=>'aw_place','ph'=>'_aw_phone','web'=>'_aw_website','hr'=>['_aw_hours','_cxe_hours']],
  'massagetherapy.place'=>['pt'=>'mt_listing','ph'=>'_mt_phone','web'=>'_mt_web','hr'=>['_mt_hours','_cxe_hours']],
  'beautytherapy.app'=>['pt'=>'bt_listing','ph'=>'_bt_phone','web'=>'_bt_web','hr'=>['_bt_hours','_cxe_hours']],
  'therapies.place'=>['pt'=>'tp_listing','ph'=>'_tp_phone','web'=>'_tp_web','hr'=>['_tp_hours','_cxe_hours']],
  'eatzap.app'=>['k'=>'ez'],'opencare.help'=>['k'=>'oc']];
  return $m[cxcb_host()]??null; }
function cxcb_data(){ static $d=false; if($d!==false) return $d; $d=null; $c=cxcb_cfg(); if(!$c||is_admin()||is_feed()) return null; global $wpdb;
  if(!empty($c['pt'])){ if(!is_singular($c['pt'])) return null; $id=get_queried_object_id(); if(!$id) return null;
    $h=''; foreach($c['hr'] as $k){ $v=trim((string)get_post_meta($id,$k,true)); if($v!==''){ $h=$v; break; } }
    $pl=''; if(function_exists('cxp_tidy')){ $ts=[]; foreach(get_object_taxonomies(get_post_type($id)) as $t){ if(!preg_match('/loc|region|city|state|suburb|town|area/',$t)) continue; $tm=get_the_terms($id,$t); if($tm&&!is_wp_error($tm)){ $ts[]=$tm[0]->name; break; } }
      foreach(['_mt_city','_bt_city','_tp_city','_aw_town','_aw_suburb'] as $k){ $v=get_post_meta($id,$k,true); if($v){ $ts[]=$v; break; } } $pl=cxp_tidy(implode(' ',$ts)); }
    return $d=['n'=>get_the_title($id),'pl'=>$pl,'ph'=>trim((string)get_post_meta($id,$c['ph'],true)),'w'=>trim((string)get_post_meta($id,$c['web'],true)),'h'=>$h]; }
  if($c['k']==='ez'&&function_exists('ezp_ctx')){ $x=ezp_ctx(); if(!$x||$x['t']!=='place') return null; $p=$x['p'];
    return $d=['n'=>$p->name,'pl'=>trim(($p->suburb?$p->suburb.' ':'').($x['c']['name']??'')),'ph'=>trim((string)$p->phone),'w'=>trim((string)$p->website),'h'=>trim((string)$p->hours)]; }
  if($c['k']==='oc'&&function_exists('oc_t')){ $p=trim(strtok((string)($_SERVER['REQUEST_URI']??'/'),'?'),'/'); if(!preg_match('#^s/([^/]+)$#',$p,$m)) return null;
    $r=$wpdb->get_row($wpdb->prepare("SELECT name,city,region,phone,website,hours FROM ".oc_t('services')." WHERE slug=%s AND status='publish'",$m[1])); if(!$r) return null;
    return $d=['n'=>$r->name,'pl'=>trim($r->city.' '.strtoupper($r->region)),'ph'=>trim((string)$r->phone),'w'=>trim((string)$r->website),'h'=>trim((string)$r->hours)]; }
  return null; }
function cxcb_tr(){ static $t=null; if($t===null){ $t=json_decode((string)@file_get_contents(__DIR__.'/catx-contact-i18n.json'),true); if(!is_array($t)) $t=[]; } return $t; }
function cxcb_s($l,$k,$en){ $t=cxcb_tr(); return $t[$l][$k]??$en; }
function cxcb_lang($b){ $t=cxcb_tr(); $l='en'; if(preg_match('~<html[^>]*\slang=["\']([a-zA-Z_-]+)~',$b,$m)){ $x=strtolower(str_replace('_','-',$m[1]));
  if(in_array($x,['zh-tw','zh-hk','zh-hant','zh-hant-tw'],true)) $x='zh-hant'; elseif(strpos($x,'zh')===0) $x='zh'; elseif(!isset($t[$x])) $x=substr($x,0,2);
  if(isset($t[$x])) $l=$x; } return $l; }
function cxcb_html($d,$l){ $rtl=in_array($l,['ar','ur','fa'],true); $btn='display:inline-block;padding:10px 14px;border-radius:8px;text-decoration:none;font-weight:600;margin:0 8px 8px 0;';
  $o='<section class="cxc" aria-label="'.esc_attr(cxcb_s($l,'h','Contact & details')).'"'.($l!=='en'?' lang="'.esc_attr($l).'"':'').($rtl?' dir="rtl"':'').' style="margin:14px 0;padding:12px;border:1px solid #e3e6ea;border-radius:10px;background:#fafafa;font-size:15px;line-height:1.5">';
  $tel=preg_replace('/[^\d+]/','',$d['ph']);
  if($d['ph']!==''&&strlen(preg_replace('/\D/','',$tel))>=6) $o.='<a class="cxc-call" href="tel:'.esc_attr($tel).'" style="'.$btn.'background:#188038;color:#fff">📞 '.esc_html(cxcb_s($l,'call','Call')).' '.esc_html($d['ph']).'</a>';
  else { $g='https://www.google.com/search?q='.rawurlencode(trim('"'.$d['n'].'" '.$d['pl'].' phone'));
    $o.='<a class="cxc-find" href="'.esc_url($g).'" target="_blank" rel="nofollow noopener noreferrer" style="'.$btn.'background:#1a73e8;color:#fff">🔍 '.esc_html(cxcb_s($l,'find','Find phone on Google')).'</a>'; }
  if(preg_match('~^https?://~i',$d['w'])) $o.='<a class="cxc-web" href="'.esc_url($d['w']).'" target="_blank" rel="nofollow noopener" style="'.$btn.'background:#fff;color:#1a73e8;border:1px solid #1a73e8">🌐 '.esc_html(cxcb_s($l,'web','Website')).'</a>';
  if($d['h']!=='') $o.='<div class="cxc-hours" style="margin:4px 0 8px">🕒 <strong>'.esc_html(cxcb_s($l,'hours','Opening hours')).':</strong> '.esc_html(mb_substr($d['h'],0,300)).' <span style="color:#667;font-size:13px">('.esc_html(cxcb_s($l,'check','check before you go')).')</span></div>';
  if(function_exists('fb_table')) $o.='<a href="#" role="button" data-fb-open rel="nofollow" class="cxc-fix" style="color:#1a73e8">✏️ '.esc_html(cxcb_s($l,'fix','Suggest a correction / add details')).'</a>';
  return $o.'</section>'; }
add_action('template_redirect',function(){ $d=cxcb_data(); if(!$d) return;
  ob_start(function($b) use($d){ if(stripos($b,'</html>')===false||strpos($b,'class="cxc"')!==false) return $b; $i=stripos($b,'</h1>'); if($i===false) return $b;
    $h=cxcb_html($d,cxcb_lang($b)); /* no phone: keep the moderated "Add the phone number" form from zz-catx-phone */
    if(strpos($h,'cxc-call')===false&&function_exists('cxp_ctx')&&cxp_ctx()&&function_exists('cxp_block')){ $x=cxp_block(); $x=preg_replace('~<a class="cxp-find".*?</a>~s','',$x,1); $x=preg_replace('~<div style="color:#555;margin-bottom:8px">.*?</div>~s','',$x,1); $h=str_replace('</section>',$x.'</section>',$h); }
    return substr($b,0,$i+5).$h.substr($b,$i+5); }); },1);
