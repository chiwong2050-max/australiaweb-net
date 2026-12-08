<?php
/**
 * Plugin Name: Cloudflare purge queue (speed5-20261117)
 * Description: On save_post, queue the post URL and homepage for a root purge helper. Does nothing visible. No-ops until a root CF token exists.
 */
if (!defined('ABSPATH')) exit;

add_action('save_post', function ($post_id, $post, $update) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (wp_is_post_revision($post_id)) return;
    if (!$post || $post->post_status !== 'publish') return;
    $type = $post->post_type ?? '';
    if (in_array($type, ['revision', 'nav_menu_item', 'customize_changeset', 'oembed_cache'], true)) return;
    $urls = [];
    $link = get_permalink($post_id);
    if ($link && !is_wp_error($link)) $urls[] = $link;
    $urls[] = home_url('/');
    $urls = array_values(array_unique(array_filter($urls)));
    $dir = WP_CONTENT_DIR . '/cache/cf-purge';
    if (!is_dir($dir)) {
        wp_mkdir_p($dir);
    }
    $line = wp_json_encode(['t' => time(), 'urls' => $urls]) . "\n";
    $file = $dir . '/queue.jsonl';
    // phpcs:ignore
    @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
}, 20, 3);
