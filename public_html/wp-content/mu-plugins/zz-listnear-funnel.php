<?php
/**
 * Plugin Name: ListNear funnel card and footer
 * Description: Small family-safe link to ListNear on listing/city pages and in the footer. Country-gated. No ads, no sitemap, no fake counts.
 * Undo: /root/bk/listnear-funnel-20261125/UNDO.sh
 */
if (!defined('ABSPATH')) exit;
$lnf = __DIR__ . '/listnear-funnel/listnear-funnel-lib.php';
if (is_readable($lnf)) {
  require_once $lnf;
  if (function_exists('lnf_boot')) lnf_boot();
}
