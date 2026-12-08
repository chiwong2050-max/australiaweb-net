<?php
// applebot-20261109 (PAUSED-ADSENSE-20261109): ease load during AdSense review. Delete this file to undo.
// Applebot gets its own group (so it ignores "*"): repeat the * rules + block /places/ and /wx.php.
// All agents: skip /wx.php (noindex JSON weather proxy). AdSense crawler explicitly allowed.
add_filter('robots_txt', function($o){
  $o = preg_replace('/^User-agent: \*\s*\n/m', "User-agent: *\nDisallow: /wx.php\n", $o, 1);
  $a  = "\nUser-agent: Applebot\nDisallow: /places/\nDisallow: /*/places/\nDisallow: /wx.php\n";
  $a .= "Disallow: /*?*view=\nDisallow: /*&view=\nDisallow: /*/page/\nDisallow: /page/\nDisallow: /wp-admin/\n";
  $a .= "\nUser-agent: Mediapartners-Google\nAllow: /\n";
  return $o.$a;
}, 1000);
