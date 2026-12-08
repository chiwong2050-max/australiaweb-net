<?php
/**
 * Plugin Name: Mobile speed tweaks (queued-four-20261112)
 * Description: Defer non-critical JS, font-display swap, image dimensions, preconnect, lazy-load, CLS reserves. No AdSense changes.
 * Undo: delete this file. Backup: /root/bk/queued-four-20261112/
 */
if (!defined('ABSPATH')) {
    exit;
}

remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

add_filter('script_loader_tag', function ($tag, $handle, $src) {
    if (is_admin() || strpos($tag, ' defer') !== false || strpos($tag, ' async') !== false) {
        return $tag;
    }
    // Never touch ad scripts.
    if (preg_match('#(?:adsbygoogle|pagead|googlesyndication|fundingchoices|lidar\.js)#i', $src)) {
        return $tag;
    }
    // Do not defer jQuery core (inline scripts on the page depend on it).
    if (preg_match('#/jquery(?:\.min)?\.js#i', $src) && !preg_match('#jquery-migrate#i', $src)) {
        return $tag;
    }
    if (preg_match('#(?:
        /aw-share(?:-images)?\.js|
        /aw-still-listen\.js|
        jquery-migrate|
        menu\.min\.js|
        gtranslate/js/|
        lazysizes|
        register-sw\.js|
        catx-voice-lang|
        qrcode\.js|
        bmc-engage|
        aloo\.js|
        /geo/ac\.js|
        /geo/mic\.js|
        antispam\.js|
        lanm\.js|
        lamap\.js|
        swiper\.js|
        listing-slider\.js|
        range-slider\.js|
        geolocation\.js|
        all-location-category\.js|
        all-listings\.js|
        select2\.js|
        search-form\.js|
        imagesloaded|
        masonry|
        isotope\.pkgd|
        sticky-kit|
        slick\.min|
        buddyx-buddypress|
        color-mode-toggle|
        custom\.min\.js|
        navigation\.min\.js|
        leaflet\.js|
        /ez-assets/ez\.js|
        ezp\.js|
        bookplayer\.js|
        lax\.js|
        la-ai\.js|
        of-app\.js|
        /as-assets/as\.js|
        /fc-assets/fc\.js
    )#ix', $src)) {
        $tag = str_replace(' src=', ' defer src=', $tag);
    }
    return $tag;
}, 20, 3);

add_filter('style_loader_tag', function ($tag, $handle, $href) {
    if (is_admin()) {
        return $tag;
    }
    if (!preg_match('#(?:directorist-swiper|directorist-sweetalert|directorist-ez-media-uploader|buddyx-dark-mode|buddyx-site-loader|buddyx-slick)#i', $handle . $href)) {
        return $tag;
    }
    if (preg_match('/\bonload=/i', $tag)) {
        return $tag;
    }
    if (preg_match("/media=(['\"])all\\1/", $tag)) {
        return preg_replace("/media=(['\"])all\\1/", 'media="print" onload="this.media=\'all\'"', $tag, 1);
    }
    return preg_replace('/\/?>/', ' media="print" onload="this.media=\'all\'"$0', $tag, 1);
}, 20, 3);

add_action('wp_head', function () {
    $host = wp_parse_url(home_url(), PHP_URL_HOST);
    echo '<link rel="preconnect" href="https://stats.australiaweb.net" crossorigin>' . "\n";
    if (in_array($host, array('localaus.xyz', 'www.localaus.xyz', 'localusa.app', 'www.localusa.app', 'localau.app'), true)) {
        echo '<link rel="preconnect" href="https://media.tezza.dev" crossorigin>' . "\n";
    }
    $fa = '';
    if ($host && (strpos($host, 'ourfaith.app') !== false)) {
        $fa_url = content_url('themes/buddyx/assets/fonts/fa-solid-900.woff2');
        $fa = '@font-face{font-family:"Font Awesome 5 Free";font-style:normal;font-weight:900;font-display:swap;src:url("' . esc_url($fa_url) . '") format("woff2")}';
        echo '<link rel="preload" as="font" type="font/woff2" href="' . esc_url($fa_url) . '" crossorigin>' . "\n";
    }
    echo '<style id="aw-q4-speed">' . $fa
        . '.zz-wise-aff-wrap{min-height:180px;box-sizing:border-box}'
        . '.mh-box{min-height:160px}'
        . 'img.directorist-thumnail-card-front-img,.directorist-thumnail-card-front-img{aspect-ratio:16/9;width:100%;height:auto;object-fit:cover;background:#e8eee9;display:block}'
        . '.as-hero,.fc-hero,.ez-hero{min-height:140px;background-size:cover;background-position:center}'
        . '</style>' . "\n";
}, 1);

add_filter('wp_get_attachment_image_attributes', function ($attr) {
    if (empty($attr['decoding'])) {
        $attr['decoding'] = 'async';
    }
    if (empty($attr['loading']) && (empty($attr['fetchpriority']) || $attr['fetchpriority'] !== 'high')) {
        $attr['loading'] = 'lazy';
    }
    return $attr;
}, 20);

add_filter('wp_content_img_tag', function ($tag) {
    if (!is_string($tag) || $tag === '') {
        return $tag;
    }
    if (!preg_match('/\bdecoding=/i', $tag)) {
        $tag = preg_replace('/<img\b/i', '<img decoding="async"', $tag, 1);
    }
    if (!preg_match('/\bloading=/i', $tag) && !preg_match('/fetchpriority=["\']high["\']/i', $tag)) {
        $tag = preg_replace('/<img\b/i', '<img loading="lazy"', $tag, 1);
    }
    return $tag;
}, 20);

add_action('wp_enqueue_scripts', function () {
    if (is_admin()) {
        return;
    }
    wp_dequeue_style('wp-block-library-theme');
    wp_deregister_script('wp-embed');
}, 100);
