<?php
/* zz-hardening.php - security hardening (reversible: delete this file) */
if(!defined('DISALLOW_FILE_EDIT'))define('DISALLOW_FILE_EDIT',true);
add_filter('xmlrpc_enabled','__return_false');
add_filter('xmlrpc_methods',function(){return [];});
if(defined('XMLRPC_REQUEST')&&XMLRPC_REQUEST){status_header(403);header('Content-Type: text/plain');echo 'XML-RPC disabled';exit;}
add_filter('wp_headers',function($h){unset($h['X-Pingback']);return $h;});
add_action('send_headers',function(){ if(headers_sent())return;
 $l=array_map('strtolower',array_map(function($x){return explode(':',$x)[0];},headers_list()));
 foreach(['Strict-Transport-Security'=>'max-age=31536000','X-Content-Type-Options'=>'nosniff','X-Frame-Options'=>'SAMEORIGIN','Referrer-Policy'=>'strict-origin-when-cross-origin'] as $k=>$v) if(!in_array(strtolower($k),$l))header("$k: $v");});
