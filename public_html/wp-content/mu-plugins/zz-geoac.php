<?php
/* t1390 shared location autocomplete (endpoint roadbreakmap.com/geo/ac.php, GeoNames CC BY 4.0). Undo: /root/bk/geoac-20261101/UNDO.sh */
if(!defined('ABSPATH'))exit;
function geoac_tag(){
 $M=['ausstay.app'=>['input.catx-near','AU'],'beautytherapy.app'=>['input.catx-near','AU'],'massagetherapy.place'=>['input.catx-near','AU'],'therapies.place'=>['input.catx-near','AU'],
 'aussieplatform.app'=>['input[name=w][data-sub]','AU'],'localaus.xyz'=>['input.laes-sub','AU'],'localusa.app'=>['input[name=lus_loc]','US'],
 'openchildcare.org'=>['input.catx-loc,input.occ-where',''],'opencare.help'=>['input.catx-loc',''],'ourfaith.app'=>['#of-q',''],'findacarer.app'=>['input.fc-loc,input[name=r]',''],
 'educonnect.study'=>['input[data-sub],input.catx-loc',''],'aroundoz.xyz'=>['input.catx-loc','AU'],'findinaus.xyz'=>['input.catx-loc','AU']];
 $h=preg_replace('/^www\./','',strtolower(parse_url(home_url(),PHP_URL_HOST)));$c=$M[$h]??['input.catx-loc,input.catx-near',''];
return '<script>window.GEOAC={sel:'.wp_json_encode($c[0]).',cc:'.wp_json_encode($c[1]).'};</script><script src="https://roadbreakmap.com/geo/ac.js?v=1" defer></script>';}
add_action('wp_footer',function(){if(!is_admin())echo geoac_tag();},98);
/* pages that exit before wp_footer */
add_action('template_redirect',function(){if(is_admin()||wp_doing_ajax())return;ob_start(function($h){if(strpos($h,'window.GEOAC')!==false||stripos($h,'</body>')===false)return $h;$i=strripos($h,'</body>');return substr($h,0,$i).geoac_tag().substr($h,$i);});},0);
