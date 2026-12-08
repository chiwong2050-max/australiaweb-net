<?php
/* Default share image with the app domain, plus the existing AWShare menu on pages and photos.
   brandmark-apps-20261111. Undo: delete this file; remove /aw-share-images.js; remove
   /aw-share.js only if it was added in this roll-out; remove uploads/og-share-domain.png.
   Originals are not changed. */
if (!defined('ABSPATH')) exit;

add_action('wp_enqueue_scripts', function () {
  wp_enqueue_script('aw-share', home_url('/aw-share.js'), array(), '20261111', true);
  wp_enqueue_script('aw-share-images', home_url('/aw-share-images.js'), array('aw-share'), '20261111', true);
}, 20);

if (is_admin() || PHP_SAPI === 'cli' || (defined('DOING_AJAX') && DOING_AJAX)) return;
if (stripos($_SERVER['HTTP_USER_AGENT'] ?? '', 'aw-og-card') !== false) return;

function aw_brandmark_share_html($h) {
  if (!is_string($h) || $h === '' || stripos($h, '</head>') === false) return $h;
  $p = stripos($h, '</head>');
  $head = substr($h, 0, $p);
  $img = home_url('/wp-content/uploads/og-share-domain.png?v=20261111');
  $has = preg_match('#<meta[^>]+(?:property|name)=["\']og:image["\'][^>]*content=["\']([^"\']+)["\']#i', $head, $m)
      || preg_match('#<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']og:image["\']#i', $head, $m);
  $cur = $has ? $m[1] : '';
  $generic = $has && !preg_match('#og-share-domain\.(png|jpe?g|webp)#i', $cur)
    && preg_match('#/(og-share|aw-share|og-default|[a-z-]*icon-?\d*[^/?]*|og|logo[^/?]*|cropped-[^/?]*|site-icons/[^/?]+)\.(png|jpe?g|webp)#i', $cur);
  if (!$has || $generic) {
    $head = preg_replace('#<meta[^>]*(?:property|name)=["\'](?:og:image(?::width|:height)?|twitter:image)["\'][^>]*>#i', '', $head);
    $head .= '<meta property="og:image" content="'.esc_attr($img).'">'
          .  '<meta property="og:image:width" content="1200">'
          .  '<meta property="og:image:height" content="630">'
          .  '<meta name="twitter:image" content="'.esc_attr($img).'">';
  }
  $head = preg_replace('#<meta[^>]+name=["\']twitter:card["\'][^>]*>#i', '', $head);
  $head .= '<meta name="twitter:card" content="summary_large_image">';
  $h = $head . substr($h, $p);
  if (stripos($h, 'aw-share.js') === false) {
    $scripts = '<script src="'.esc_url(home_url('/aw-share.js?ver=20261111')).'" defer></script>'
             . '<script src="'.esc_url(home_url('/aw-share-images.js?ver=20261111')).'" defer></script>';
    if (stripos($h, '</body>') !== false) {
      $h = preg_replace('#</body>#i', $scripts.'</body>', $h, 1);
    } else {
      $h .= $scripts;
    }
  }
  return $h;
}

ob_start('aw_brandmark_share_html');
/* Also start after page-cache plugins (template_redirect 0) so rewritten HTML is what they store. */
add_action('template_redirect', function () {
  if (headers_sent()) return;
  ob_start('aw_brandmark_share_html');
}, 1);
