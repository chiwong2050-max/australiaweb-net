<?php
/* Plugin Name: AW perf hints (aw-perf-hints-20261209, Tezza t4013u)
 * Phase 3 mobile speed: resource hints for hosts that are really used on the page, nowhere else.
 *   - Map hosts (unpkg.com for Leaflet, a/b/c.tile.openstreetmap.org for the map tiles) are dns-prefetched
 *     ONLY on pages that actually render a map: the [aw_home] shortcode page and single place pages with coords.
 *   - Other pages keep the one existing <link rel="preconnect" href="https://stats.australiaweb.net">
 *     from zz-q4-mobile-speed.php, which is correct because the analytics script loads on every page.
 * dns-prefetch is only a DNS lookup, so it does not open a connection for a map the visitor may never scroll to.
 * Touches no ad, robots, AdSense or caching-rule code. Undo: delete this file. */
if (!defined('ABSPATH')) exit;
add_action('wp_head', function () {
    if (is_admin()) return;
    $map = false;
    if (is_singular('aw_place')) {
        $map = get_post_meta(get_the_ID(), '_aw_lat', true) !== '';
    } elseif (is_page()) {
        $p = get_post();
        $map = $p && has_shortcode($p->post_content, 'aw_home');
    }
    if (!$map) return;
    foreach (['unpkg.com', 'a.tile.openstreetmap.org', 'b.tile.openstreetmap.org', 'c.tile.openstreetmap.org'] as $h) {
        echo '<link rel="dns-prefetch" href="//' . esc_attr($h) . '">' . "\n";
    }
}, 2);
