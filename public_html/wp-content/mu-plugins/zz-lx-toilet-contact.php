<?php
/* t1431: on public toilet listings hide Find phone / Add phone / owner / claim; keep Suggest a correction + Is this still open?. Undo: /root/bk/localaus-blank-20261101/UNDO.sh */
function lxtc_is(){ if(!is_singular()) return false; $p=get_queried_object(); if(!$p||empty($p->post_name)) return false;
 if(strpos($p->post_name,'public-toilet')!==false) return true;
 if(get_post_meta($p->ID,'_p26',true)==='toilet') return true;
 foreach((array)get_object_taxonomies($p->post_type) as $tx){ $t=get_the_terms($p->ID,$tx); if(is_array($t)) foreach($t as $x) if(stripos($x->name,'public toilet')!==false) return true; } return false; }
add_filter('body_class',function($c){ if(lxtc_is()) $c[]='lx-toilet'; return $c; });
add_action('wp_head',function(){ if(lxtc_is()) echo '<style id="lx-toilet-contact">.lx-toilet .cxc-find,.lx-toilet .cxp-add,.lx-toilet form:has(input[name="owner"]),.lx-toilet label:has(input[name="owner"]),.lx-toilet a[href*="claim-your-listing"],.lx-toilet .directorist-claim-listing,.lx-toilet [class*="claim-listing"]{display:none!important}</style>'; },99);
