<?php
/* P9 (t925u): anonymous "Popular searches" per city. A term is only a candidate once 5+ different visitors searched it;
   no IPs stored (salted daily hash), terms with digits/@/urls dropped (personal details), family-safe filter,
   nothing public until an admin approves it (Tools > Popular searches), and only shown while it still finds real listings.
   Undo: delete this file (+ optional DROP TABLE {prefix}ps_log, {prefix}ps_terms). */
if(!defined('ABSPATH')) exit;
function ps_t(){global $wpdb;return [$wpdb->prefix.'ps_log',$wpdb->prefix.'ps_terms'];}
function ps_install(){ if(get_option('ps_db')==='1') return; global $wpdb; [$L,$T]=ps_t();
 $wpdb->query("CREATE TABLE IF NOT EXISTS $L (term VARCHAR(60),loc INT DEFAULT 0,lang VARCHAR(8),iph CHAR(40),day DATE,UNIQUE KEY u(term,loc,iph,day),KEY d(day)) DEFAULT CHARSET=utf8mb4");
 $wpdb->query("CREATE TABLE IF NOT EXISTS $T (term VARCHAR(60),loc INT DEFAULT 0,lang VARCHAR(8),status VARCHAR(10) DEFAULT 'pending',people INT DEFAULT 0,updated DATETIME,PRIMARY KEY(term,loc)) DEFAULT CHARSET=utf8mb4");
 update_option('ps_db','1'); }
function ps_bad($t){ $b='fuck|shit|cunt|bitch|dick|cock|pussy|porn|sex|nude|naked|escort|hooker|xxx|nsfw|rape|nazi|kill|drug|cocaine|meth|weed|bastard|slut|whore|fag|nigg|happy ending|erotic|strip';
 return (bool)preg_match('/'.$b.'/iu',$t); }
function ps_norm($q){ $q=mb_strtolower(trim(wp_strip_all_tags((string)$q))); $q=preg_replace('/\s+/u',' ',$q);
 if($q===''||mb_strlen($q)<3||mb_strlen($q)>40) return ''; if(preg_match('/[0-9@\/:\\\\<>{}=_]|www\.|\.com/u',$q)) return '';
 if(str_word_count_u($q)>4||ps_bad($q)) return ''; return $q; }
function str_word_count_u($s){ return count(preg_split('/\s+/u',$s)); }
add_action('init',function(){ if(is_admin()||empty($_GET['q'])||wp_doing_ajax()) return; if(preg_match('/bot|crawl|spider|slurp|preview/i',$_SERVER['HTTP_USER_AGENT']??'')) return;
 $q=ps_norm(wp_unslash($_GET['q'])); if(!$q) return; ps_install(); global $wpdb; [$L]=ps_t();
 $loc=(int)($_GET['in_loc']??0); $lang=substr(preg_replace('/[^a-z-]/','',strtolower(determine_locale())),0,8);
 $iph=sha1(($_SERVER['REMOTE_ADDR']??'').'|'.gmdate('Ymd').'|'.wp_salt('nonce'));
 $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $L (term,loc,lang,iph,day) VALUES (%s,%d,%s,%s,%s)",$q,$loc,$lang,$iph,gmdate('Y-m-d'))); },20);
/* daily: promote to pending once 5+ different people, drop logs older than 90 days */
add_action('ps_daily',function(){ ps_install(); global $wpdb; [$L,$T]=ps_t();
 $wpdb->query("INSERT INTO $T (term,loc,lang,people,updated) SELECT term,loc,MIN(lang),COUNT(DISTINCT iph) n,UTC_TIMESTAMP() FROM $L GROUP BY term,loc HAVING n>=5 ON DUPLICATE KEY UPDATE people=VALUES(people),updated=VALUES(updated)");
 $wpdb->query("DELETE FROM $L WHERE day<UTC_DATE()-INTERVAL 90 DAY"); });
add_action('init',function(){ if(!wp_next_scheduled('ps_daily')) wp_schedule_event(time()+300,'daily','ps_daily'); });
function ps_count($term,$loc){ $a=['post_type'=>'at_biz_dir','post_status'=>'publish','s'=>$term,'fields'=>'ids','posts_per_page'=>1,'no_found_rows'=>false];
 if($loc) $a['tax_query']=[['taxonomy'=>'at_biz_dir-location','field'=>'term_id','terms'=>$loc]]; $q=new WP_Query($a); return (int)$q->found_posts; }
function ps_box($loc=0){ ps_install(); global $wpdb; [,$T]=ps_t(); $k='ps_box_'.(int)$loc; $h=get_transient($k); if($h!==false) return $h;
 $rows=$wpdb->get_results($wpdb->prepare("SELECT term,loc FROM $T WHERE status='approved' AND loc IN (0,%d) ORDER BY people DESC LIMIT 12",(int)$loc)); $o=[];
 foreach($rows as $r){ if(ps_bad($r->term)||ps_count($r->term,(int)$r->loc)<1) continue; $u=add_query_arg(array_filter(['q'=>$r->term,'in_loc'=>$r->loc?:null]),home_url('/search-result/'));
  $o[]='<a href="'.esc_url($u).'" rel="nofollow" style="display:inline-block;margin:4px;padding:8px 12px;border:1px solid #ccc;border-radius:18px;text-decoration:none">'.esc_html($r->term).'</a>'; if(count($o)>=8) break; }
 $h=$o?'<div class="ps-box" style="margin:16px auto;max-width:1100px;padding:0 16px"><h2 style="font-size:18px">Popular searches</h2>'.implode('',$o).'</div>':''; set_transient($k,$h,6*HOUR_IN_SECONDS); return $h; }
add_shortcode('popular_searches',function($a){ return ps_box((int)($a['loc']??0)); });
add_action('wp_footer',function(){ if(!is_front_page()) return; echo ps_box(0); },5);
add_action('admin_menu',function(){ add_management_page('Popular searches','Popular searches','manage_options','ps-review','ps_admin'); });
function ps_admin(){ ps_install(); global $wpdb; [,$T]=ps_t();
 if(!empty($_POST['ps_act'])&&check_admin_referer('ps')){ $s=$_POST['ps_act']==='approve'?'approved':'rejected'; $wpdb->update($T,['status'=>$s],['term'=>wp_unslash($_POST['term']),'loc'=>(int)$_POST['loc']]); foreach($wpdb->get_col("SELECT option_name FROM $wpdb->options WHERE option_name LIKE '_transient_ps_box_%'") as $o) delete_transient(substr($o,11)); }
 echo '<div class="wrap"><h1>Popular searches – review</h1><p>Terms searched by 5+ different visitors. Nothing shows publicly until you approve it.</p><table class="widefat"><tr><th>Term</th><th>Place</th><th>People</th><th>Listings</th><th>Status</th><th></th></tr>';
 foreach($wpdb->get_results("SELECT * FROM $T ORDER BY status='pending' DESC,people DESC LIMIT 200") as $r){ $pl=$r->loc?get_term($r->loc)->name??$r->loc:'All';
  echo '<tr><td>'.esc_html($r->term).'</td><td>'.esc_html($pl).'</td><td>'.(int)$r->people.'</td><td>'.ps_count($r->term,(int)$r->loc).'</td><td>'.esc_html($r->status).'</td><td><form method="post" style="display:inline">'.wp_nonce_field('ps','_wpnonce',true,false).'<input type="hidden" name="term" value="'.esc_attr($r->term).'"><input type="hidden" name="loc" value="'.(int)$r->loc.'"><button name="ps_act" value="approve" class="button">Approve</button> <button name="ps_act" value="reject" class="button">Reject</button></form></td></tr>'; }
 echo '</table></div>'; }
