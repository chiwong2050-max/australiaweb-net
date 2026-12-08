<?php
/**
 * Plugin Name: Upload limits (australiaweb.net admin)
 * Description: 8 MB max, resize to 1600px, convert to WebP q80, strip EXIF/GPS, delete originals,
 *              image-only types for members, per-item caps, new-member daily cap, member images held until approved.
 */
if (!defined('ABSPATH')) exit;

const AWUL_MAX_BYTES = 8388608, AWUL_EDGE = 1600, AWUL_Q = 80, AWUL_NEW_DAILY = 5, AWUL_NEW_POSTS = 3;

function awul_exempt() { return !is_user_logged_in() || current_user_can('manage_options') || current_user_can('edit_others_posts'); }
function awul_member() { return is_user_logged_in() && !awul_exempt(); }
function awul_heic_ok() { static $ok = null; if ($ok === null) $ok = class_exists('Imagick') && count(Imagick::queryFormats('HEIC')) > 0 && count(Imagick::queryFormats('WEBP')) > 0; return $ok; }
function awul_cap_for($pt) {
  $map = [
    'at_biz_dir'=>10,'aw_place'=>10,'tbiz'=>10,'gem'=>10,'church'=>10,'of_group'=>10,
    'aw_event'=>5,'la_event'=>5,'lu_event'=>5,'of_event'=>5,'rk_event'=>5,
    'topic'=>3,'reply'=>3,'forum'=>3,'prayer'=>3,'post'=>3,'review'=>3,
  ];
  return (int) apply_filters('awul_item_cap', $map[$pt] ?? 3, $pt);
}

/* Size limit + big image threshold */
add_filter('upload_size_limit', function ($b) { return awul_exempt() ? $b : min($b, AWUL_MAX_BYTES); });
add_filter('big_image_size_threshold', function () { return AWUL_EDGE; });
add_filter('wp_editor_set_quality', function ($q) { return AWUL_Q; });

/* Allowed types for members */
add_filter('upload_mimes', function ($m) {
  $m['heic'] = 'image/heic';
  if (awul_exempt()) return $m;
  return ['jpg|jpeg|jpe'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','heic'=>'image/heic'];
}, 99);

/* Fewer generated sizes: drop the ones no theme here uses */
add_filter('intermediate_image_sizes_advanced', function ($s) {
  unset($s['1536x1536'], $s['2048x2048'], $s['medium_large']);
  return $s;
});

/* Pre-upload checks */
function awul_prefilter($file) {
  if (!empty($file['error'])) return $file;
  $ext = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
  if ($ext === 'heic' && !awul_heic_ok()) { $file['error'] = 'iPhone HEIC photos are not supported here yet. Please choose JPG or PNG (Settings > Camera > Formats > Most Compatible).'; return $file; }
  if (!awul_member()) return $file;
  if (!in_array($ext, ['jpg','jpeg','jpe','png','webp','heic'], true)) { $file['error'] = 'Only photos can be uploaded (JPG, PNG, WebP or HEIC). For video, please paste a YouTube link instead.'; return $file; }
  if (($file['size'] ?? 0) > AWUL_MAX_BYTES) { $file['error'] = 'That photo is over 8 MB. Please choose a smaller one.'; return $file; }
  $uid = get_current_user_id();
  // New members: 5 uploads per day
  if (awul_is_new($uid)) {
    $key = 'awul_day_' . wp_date('Ymd');
    if ((int) get_user_meta($uid, $key, true) >= AWUL_NEW_DAILY) { $file['error'] = 'New members can upload 5 photos a day. Please try again tomorrow.'; return $file; }
  }
  // Per-item cap
  $pid = (int) ($_REQUEST['post_id'] ?? $_REQUEST['post_ID'] ?? $GLOBALS['awul_parent'] ?? 0);
  if ($pid && ($p = get_post($pid))) {
    $cap = awul_cap_for($p->post_type);
    $n = count(get_children(['post_parent'=>$pid,'post_type'=>'attachment','post_mime_type'=>'image','fields'=>'ids','post_status'=>'any']));
    if ($n >= $cap) { $file['error'] = sprintf('You can add up to %d photos here.', $cap); return $file; }
  }
  return $file;
}
add_filter('wp_handle_upload_prefilter', 'awul_prefilter', 5);
add_filter('wp_handle_sideload_prefilter', 'awul_prefilter', 5);

function awul_is_new($uid) {
  $n = (int) get_user_meta($uid, 'awul_approved_n', true);
  if ($n >= AWUL_NEW_POSTS) return false;
  global $wpdb;
  $c = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_author=%d AND post_status='publish' AND post_type NOT IN ('attachment','revision','nav_menu_item')", $uid));
  $c += (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->comments} WHERE user_id=%d AND comment_approved='1'", $uid));
  if ($c >= AWUL_NEW_POSTS) { update_user_meta($uid, 'awul_approved_n', $c); return false; }
  return true;
}

/* Convert: resize to 1600, WebP q80, strip metadata, delete original */
add_filter('wp_handle_upload', function ($u, $ctx = 'upload') {
  if (!empty($u['error']) || empty($u['file']) || !file_exists($u['file'])) return $u;
  $type = $u['type'] ?? '';
  if (!in_array($type, ['image/jpeg','image/png','image/webp','image/heic','image/heif'], true)) return $u;
  if (!class_exists('Imagick')) return $u;
  try {
    $im = new Imagick($u['file']);
    if ($im->getNumberImages() > 1) { $im = $im->coalesceImages(); $im->setIteratorIndex(0); $f = $im->getImage(); $im->clear(); $im = $f; }
    if (method_exists($im, 'autoOrient')) $im->autoOrient(); else $im->setImageOrientation(Imagick::ORIENTATION_TOPLEFT);
    $w = $im->getImageWidth(); $h = $im->getImageHeight();
    if (max($w, $h) > AWUL_EDGE) $im->resizeImage($w >= $h ? AWUL_EDGE : 0, $h > $w ? AWUL_EDGE : 0, Imagick::FILTER_LANCZOS, 1);
    $profiles = $im->getImageProfiles('icc', true);
    $im->stripImage();
    if (!empty($profiles['icc'])) $im->profileImage('icc', $profiles['icc']);
    $im->setImageFormat('webp');
    $im->setImageCompressionQuality(AWUL_Q);
    $im->setOption('webp:method', '4');
    $dir = dirname($u['file']);
    $base = pathinfo($u['file'], PATHINFO_FILENAME);
    $new = $dir . '/' . wp_unique_filename($dir, $base . '.webp');
    if (!$im->writeImage($new)) return $u;
    $im->clear();
    if (realpath($new) !== realpath($u['file'])) @unlink($u['file']);
    $u['file'] = $new;
    $u['url'] = trailingslashit(dirname($u['url'])) . basename($new);
    $u['type'] = 'image/webp';
    $u['awul'] = 1;
  } catch (Throwable $e) {
    if (($u['type'] ?? '') === 'image/heic') { @unlink($u['file']); return ['error' => 'Sorry, that HEIC photo could not be read. Please choose a JPG or PNG.']; }
  }
  return $u;
}, 5, 2);

/* Never keep an "-scaled" original copy */
add_filter('wp_generate_attachment_metadata', function ($md, $id) {
  if (!empty($md['original_image'])) {
    $f = get_attached_file($id);
    $orig = path_join(dirname($f), $md['original_image']);
    if (file_exists($orig) && $orig !== $f) @unlink($orig);
    unset($md['original_image']);
  }
  return $md;
}, 99, 2);

/* Count uploads + hold member images */
add_action('add_attachment', function ($id) {
  if (!awul_member()) return;
  $uid = get_current_user_id();
  $key = 'awul_day_' . wp_date('Ymd');
  update_user_meta($uid, $key, (int) get_user_meta($uid, $key, true) + 1);
  if (wp_attachment_is_image($id) || strpos((string) get_post_mime_type($id), 'image/') === 0) update_post_meta($id, '_awul_pending', 1);
});

function awul_hidden($id) { return get_post_meta($id, '_awul_pending', true) && !current_user_can('edit_others_posts') && (int) get_post_field('post_author', $id) !== get_current_user_id(); }
add_filter('wp_get_attachment_image_src', function ($img, $id) { return awul_hidden($id) ? false : $img; }, 99, 2);
add_filter('wp_get_attachment_url', function ($url, $id) { return awul_hidden($id) ? '' : $url; }, 99, 2);
add_filter('wp_content_img_tag', function ($tag, $ctx, $id) { return ($id && awul_hidden($id)) ? '' : $tag; }, 99, 3);
/* http500-fix-20261208: returning WP_Error from rest_prepare_attachment is fatal on WP 7.x (get_data on WP_Error). Hide pending photos in the list query and block single requests instead. */
add_filter('rest_attachment_query', function ($args) {
  if (current_user_can('edit_others_posts')) return $args;
  global $wpdb;
  $ids = $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_awul_pending' AND m.meta_value NOT IN ('','0') WHERE p.post_type='attachment' AND p.post_author<>%d", get_current_user_id()));
  if ($ids) $args['post__not_in'] = array_merge((array) ($args['post__not_in'] ?? []), array_map('intval', $ids));
  return $args;
});
add_filter('rest_request_before_callbacks', function ($resp, $handler, $request) {
  if (preg_match('#^/wp/v2/media/(\\d+)#', $request->get_route(), $m) && awul_hidden((int) $m[1])) return new WP_Error('rest_forbidden', 'Pending review', ['status' => 404]);
  return $resp;
}, 10, 3);
add_filter('ajax_query_attachments_args', function ($q) { if (awul_member()) $q['author'] = get_current_user_id(); return $q; });
add_action('template_redirect', function () { if (is_attachment() && awul_hidden(get_queried_object_id())) { status_header(404); nocache_headers(); include get_query_template('404') ?: ''; exit; } });

/* Admin: Media > Pending photos */
add_action('admin_menu', function () {
  global $wpdb;
  $n = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key='_awul_pending'");
  add_media_page('Pending photos', 'Pending photos' . ($n ? " <span class='awaiting-mod'>$n</span>" : ''), 'edit_others_posts', 'awul-pending', 'awul_page');
});
function awul_page() {
  if (!current_user_can('edit_others_posts')) return;
  if (!empty($_POST['awul']) && check_admin_referer('awul')) {
    foreach ((array) ($_POST['ids'] ?? []) as $id) {
      $id = (int) $id;
      if ($_POST['awul'] === 'approve') delete_post_meta($id, '_awul_pending');
      elseif ($_POST['awul'] === 'delete') wp_delete_attachment($id, true);
    }
    echo '<div class="updated"><p>Done.</p></div>';
  }
  $ids = get_posts(['post_type'=>'attachment','post_status'=>'any','meta_key'=>'_awul_pending','fields'=>'ids','numberposts'=>200]);
  echo '<div class="wrap"><h1>Pending photos</h1><form method="post">'; wp_nonce_field('awul');
  if (!$ids) echo '<p>Nothing waiting.</p>';
  foreach ($ids as $id) {
    $u = get_userdata(get_post_field('post_author', $id)); $par = wp_get_post_parent_id($id);
    echo '<label style="display:inline-block;margin:6px;text-align:center"><input type="checkbox" name="ids[]" value="' . $id . '"><br>' . wp_get_attachment_image($id, 'thumbnail') . '<br><small>' . esc_html($u ? $u->user_login : '?') . ($par ? ' · ' . esc_html(get_the_title($par)) : '') . '</small></label>';
  }
  if ($ids) echo '<p><button class="button button-primary" name="awul" value="approve">Approve selected</button> <button class="button" name="awul" value="delete" onclick="return confirm(\'Delete?\')">Delete selected</button></p>';
  echo '</form></div>';
}
