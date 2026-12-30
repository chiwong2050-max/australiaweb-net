<?php
/* Plugin Name: Right-to-left hidden fields layout fix
 * Description: Keeps hidden form fields and skip links from widening right-to-left pages.
 * Undo: bash /root/bk/aw-deploy-20261230-rtl/UNDO.sh --yes
 */
if ( ! defined( 'ABSPATH' ) ) exit;
(function () {
 $method=$_SERVER['REQUEST_METHOD'] ?? 'GET';
 if ($method!=='GET') return;
 $path=(string)parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH);
 if (!preg_match('#^/(?:fa|ar|ur|he|iw)(?:/|$)#',$path)) return;
 ob_start(function ($h) {
   if (!is_string($h) || $h==='' || strpos($h,'aw-net-rtl-hidden-20261230')!==false) return $h;
   if (!preg_match('/<html\b[^>]*\bdir\s*=\s*[\'"]?rtl\b/i',$h)) return $h;
   foreach (headers_list() as $header) {
     if (stripos($header,'Content-Type:')===0 && stripos($header,'text/html')===false) return $h;
     if (stripos($header,'Content-Encoding:')===0) return $h;
   }
   $out=preg_replace_callback('#</head>#i',function($m){return '<style id="aw-net-rtl-hidden-20261230">html[dir="rtl"] [aria-hidden="true"][style*="left:-9999px"],html[dir="rtl"] [aria-hidden="true"][style*="left: -9999px"],html[dir="rtl"] .aw-hp{position:absolute!important;left:0!important;right:auto!important;width:1px!important;height:1px!important;min-width:0!important;max-width:1px!important;margin:0!important;padding:0!important;border:0!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;clip-path:inset(50%)!important;white-space:nowrap!important}</style>'.'</head>';},$h,1);
   if ($out===null) return $h;
   if (!headers_sent() && $out!==$h) header_remove('Content-Length');
   return $out;
 });
})();
