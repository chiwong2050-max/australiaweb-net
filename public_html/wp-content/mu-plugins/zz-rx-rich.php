<?php
/* Plugin Name: Thin->rich guard (t1385, 2026-11-01). Listings scored nightly by /root/richness/score.py from real fields only
 * (desc, owner claim, Wikipedia, photo, hours, phone, website, nearby, registry) into {prefix}rx_score. Score below the
 * threshold -> noindex,follow + left out of sitemaps; at/above -> left to the site's normal rules (other thin guards still apply).
 * Adds no text. Undo: /root/bk/rx-thin-rich-20261101/UNDO.sh */
if(!defined('ABSPATH'))exit;
function rx_pt(){static $m=['localaus'=>'at_biz_dir','localusa'=>'at_biz_dir','australiaweb'=>'aw_place','ourfaith'=>'church','ausstay'=>'ast_listing','beautytherapy'=>'bt_listing','massagetherapy'=>'mt_listing','therapies'=>'tp_listing','findacarer'=>'fc_listing'];
 $h=preg_replace('/^www\./','',strtolower((string)parse_url(home_url(),PHP_URL_HOST)));return $m[strtok($h,'.')]??'';}
function rx_ok(){static $o=null;if($o!==null)return $o;global $wpdb;$o=get_transient('rx_tbl_ok');if($o===false){$o=$wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->prefix.'rx_score'))?'1':'0';set_transient('rx_tbl_ok',$o,HOUR_IN_SECONDS);}return $o=($o==='1');}
function rx_thin($id){static $c=[];if(!rx_ok())return false;if(!isset($c[$id])){global $wpdb;$c[$id]=((string)$wpdb->get_var($wpdb->prepare("SELECT thin FROM {$wpdb->prefix}rx_score WHERE id=%d",$id))==='1');}return $c[$id];}
function rx_view(){static $r=null;if($r!==null)return $r;$pt=rx_pt();return $r=($pt&&is_singular($pt)&&rx_thin((int)get_queried_object_id()));}
add_filter('wp_robots',function($a){if(rx_view()){unset($a['index'],$a['max-snippet'],$a['max-image-preview'],$a['max-video-preview']);$a['noindex']=true;$a['follow']=true;}return $a;},1000);
add_filter('rank_math/frontend/robots',function($r){if(rx_view()){$r['index']='noindex';$r['follow']='follow';}return $r;},1000);
add_filter('wpseo_robots_array',function($r){if(rx_view()){$r['index']='noindex';$r['follow']='follow';}return $r;},1000);
/* core sitemaps: only scored-rich listings */
add_filter('wp_sitemaps_posts_query_args',function($a,$pt){if($pt===rx_pt()&&rx_ok())$a['rx_rich']=1;return $a;},1000,2);
add_filter('posts_clauses',function($c,$q){if($q->get('rx_rich')){global $wpdb;$c['join'].=" INNER JOIN {$wpdb->prefix}rx_score rxs ON rxs.id={$wpdb->posts}.ID AND rxs.thin=0";}return $c;},10,2);
/* Rank Math sitemap */
function rx_thin_set(){static $s=null;if($s!==null)return $s;global $wpdb;$s=[];if(rx_ok())foreach($wpdb->get_col("SELECT id FROM {$wpdb->prefix}rx_score WHERE thin=1") as $i)$s[(int)$i]=1;return $s;}
add_filter('rank_math/sitemap/entry',function($u,$t,$o){if($t==='post'&&is_object($o)&&!empty($o->ID)&&($o->post_type??'')===rx_pt()&&isset(rx_thin_set()[(int)$o->ID]))return false;return $u;},1000,3);
