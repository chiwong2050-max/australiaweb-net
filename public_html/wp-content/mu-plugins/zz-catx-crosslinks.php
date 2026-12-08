<?php
/* Plugin Name: CATX Cross-app links (More Aussie apps + You might also need). Undo: delete this file + catx-crosslinks.{js,json} */
if (!defined('ABSPATH')) exit;
add_action('wp_footer', function () {
  if (is_admin()) return;
  $dir = __DIR__;
  $j = @file_get_contents($dir . '/catx-crosslinks.json');
  $js = @file_get_contents($dir . '/catx-crosslinks.js');
  if (!$j || !$js) return;
  echo "<script id=\"catx-cx-cfg\">window.CATX_APPS=" . $j . ";</script>\n<script id=\"catx-cx-js\">" . $js . "</script>\n";
}, 120);
