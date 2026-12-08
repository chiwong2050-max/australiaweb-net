<?php
/* Umami analytics (added 2026-10-30). Delete this file to remove tracking. */
if (!defined('ABSPATH')) exit;
function zz_umami_skip() { return is_user_logged_in() && current_user_can('edit_posts'); }
function zz_umami_tag() { return '<script defer src="https://stats.australiaweb.net/s.js" data-website-id="6cc4efb0-ef59-40a8-9ef4-437f66190bf4" data-domains="australiaweb.net,www.australiaweb.net"></script>'; }
add_action('wp_head', function () { if (zz_umami_skip()) return; $GLOBALS['zz_umami_done'] = 1; echo zz_umami_tag() . "\n"; }, 1);
/* Fallback for custom templates that skip wp_head() */
add_action('init', function () {
    if (is_admin() || wp_doing_ajax() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI) || zz_umami_skip()) return;
    ob_start(function ($html) {
        if (!empty($GLOBALS['zz_umami_done']) || (defined('REST_REQUEST') && REST_REQUEST) || strpos($html, 'stats.australiaweb.net/s.js') !== false) return $html;
        foreach (headers_list() as $h) { if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) return $html; }
        if (stripos(substr($html, 0, 600), '<html') === false) return $html;
        $p = stripos($html, '</head>');
        return $p === false ? $html : substr_replace($html, zz_umami_tag() . "\n", $p, 0);
    });
}, 0);
