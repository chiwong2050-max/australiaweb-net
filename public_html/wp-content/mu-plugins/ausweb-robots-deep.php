<?php
// ausweb: ask crawlers to skip ?view= variants and deep pagination (page 6+). Delete this file to undo.
add_filter('robots_txt', function($o){
  $r = "Disallow: /*?*view=\nDisallow: /*&view=\nDisallow: /*/page/\nDisallow: /page/\n";
  foreach ([2,3,4,5] as $n) $r .= "Allow: /*/page/$n/\$\nAllow: /page/$n/\$\n";
  $c = 0; $o = preg_replace('/^User-agent: \*\s*\n/m', "User-agent: *\n".$r, $o, 1, $c);
  if (!$c) $o = "User-agent: *\n".$r."\n".$o;
  return $o;
}, 999);
