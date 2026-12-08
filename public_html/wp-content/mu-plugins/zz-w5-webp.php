<?php
/* worker-five-20261112 (t2634u job 5): serve WebP copies of large uploads. The WebP files (<name>.jpg.webp, made on the
 * worker VPS; originals kept untouched) are offered through <picture><source type="image/webp">, so browsers without WebP
 * still get the original and Cloudflare caches stay correct (different URLs, no Vary). Only images whose every srcset
 * candidate has a WebP copy are changed. Undo: delete this file. */
if (!defined('ABSPATH')) exit;
function w5wp_url($url) {
  static $b = null; if ($b === null) { $u = wp_get_upload_dir(); $b = [preg_replace('#^https?:#', '', $u['baseurl']), $u['basedir']]; }
  $p = preg_replace('#^https?:#', '', preg_replace('/[?#].*$/', '', html_entity_decode($url)));
  if (strpos($p, $b[0] . '/') !== 0) return null; $rel = substr($p, strlen($b[0]));
  if (!preg_match('/\.(jpe?g|png)$/i', $rel) || strpos($rel, '..') !== false) return null;
  return is_file($b[1] . $rel . '.webp') ? preg_replace('/([?#].*)?$/', '.webp', $url, 1) : null;
}
function w5wp_tag($img) {
  if (!is_string($img) || stripos($img, '<img') === false || strpos($img, 'w5wp') !== false || !preg_match('/\ssrc="([^"]+)"/', $img, $m)) return $img;
  $src = w5wp_url($m[1]); if (!$src) return $img; $set = esc_attr($src); $sizes = '';
  if (preg_match('/\ssrcset="([^"]+)"/', $img, $s)) { $out = [];
    foreach (array_map('trim', explode(',', $s[1])) as $c) { if ($c === '') continue; $pp = preg_split('/\s+/', $c, 2); $w = w5wp_url($pp[0]); if (!$w) return $img; $out[] = $w . (isset($pp[1]) ? ' ' . $pp[1] : ''); }
    $set = esc_attr(implode(', ', $out)); if (preg_match('/\ssizes="([^"]+)"/', $img, $z)) $sizes = ' sizes="' . $z[1] . '"'; }
  return '<picture class="w5wp" style="display:contents"><source type="image/webp" srcset="' . $set . '"' . $sizes . '>' . $img . '</picture>';
}
add_filter('wp_content_img_tag', function ($img) { return w5wp_tag($img); }, 20);
add_filter('post_thumbnail_html', function ($h) { return w5wp_tag($h); }, 20);
add_filter('wp_get_attachment_image', function ($h) { return w5wp_tag($h); }, 20);
