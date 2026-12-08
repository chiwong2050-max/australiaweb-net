<?php
/* Plugin Name: CATX Language Button (header language picker; also sets voice-search language). Undo: delete this file + catx-lang-btn.js */
if (!defined('ABSPATH')) exit;
function catx_lb_tag() { $f = __DIR__ . '/catx-lang-btn.js'; return is_readable($f) ? "<script id=\"catx-lang-btn-js\">\n" . file_get_contents($f) . "\n</script>\n" : ''; }
$GLOBALS['catx_lb_done'] = false;
add_action('wp_footer', function () { $GLOBALS['catx_lb_done'] = true; echo catx_lb_tag(); }, 5);
/* Custom templates that skip wp_footer: add before </body> */
add_action('template_redirect', function () {
  if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) return;
  ob_start(function ($h) {
    if (strpos($h, 'catx-lang-btn-js') !== false || stripos($h, '</body>') === false) return $h;
    $p = strripos($h, '</body>'); return substr($h, 0, $p) . catx_lb_tag() . substr($h, $p);
  });
}, 1);
