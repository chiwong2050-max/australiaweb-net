<?php
/**
 * Plugin Name: Shared Media Delivery
 * Description: Serves verified public media from media.tezza.dev (Cloudflare R2). r2-media-20261111.
 * Only files listed in wp-content/r2-media-manifest.php (each one size+MD5 verified in R2) are rewritten.
 * Off switch: create wp-content/r2-media-off (or delete the manifest). Local files are never removed.
 */
if (!defined('ABSPATH')) exit;
add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST) || is_feed()) return;
    $mf = WP_CONTENT_DIR . '/r2-media-manifest.php';
    if (file_exists(WP_CONTENT_DIR . '/r2-media-off') || !is_readable($mf)) return;
    $m = include $mf;
    if (!is_array($m) || empty($m['site']) || empty($m['files'])) return;
    $GLOBALS['tz_r2m'] = $m;
    ob_start('tz_r2m_rewrite');
}, 1);
function tz_r2m_rewrite($html) {
    $m = $GLOBALS['tz_r2m'] ?? null;
    if (!$m || !is_string($html) || strpos($html, 'wp-content/uploads/') === false) return $html;
    $host = preg_quote(preg_replace('/^www\./', '', (string) parse_url(home_url(), PHP_URL_HOST)), '~');
    $base = 'https://media.tezza.dev/u/' . $m['site'] . '/';
    $files = $m['files'];
    $re = '~(?:(?:https?:)?//(?:www\.)?' . $host . '|(?<=["\'(\s,=]))/wp-content/uploads/([0-9]{4}/[0-9]{2}/[^"\'\s<>()?#,]+?\.(?:jpe?g|png|gif|webp|avif|mp3|m4a|ogg|mp4|webm|pdf))(?=["\'\s<>()?#,]|$)~i';
    $out = preg_replace_callback($re, function ($x) use ($files, $base) {
        $p = rawurldecode($x[1]);
        if (isset($files[$p])) return $base . str_replace('%2F', '/', rawurlencode($p));
        return $x[0];
    }, $html);
    return is_string($out) ? $out : $html;
}
