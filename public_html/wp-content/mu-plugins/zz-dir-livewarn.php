<?php
/**
 * Plugin Name: Directory add-listing live warning (t2973u)
 * Shows a "what cannot be listed" note and as-you-type checks on Directorist add-listing forms.
 * Uses the shared helper and the same aw_spam_re() / family-safe patterns as other apps.
 * Server-side filters are unchanged. Undo: /root/bk/submit-rules-all-20261118/UNDO.sh
 */
if (!defined('ABSPATH')) exit;
if (is_readable('/usr/share/submit-livewarn/livewarn.php')) require_once '/usr/share/submit-livewarn/livewarn.php';

function dirlw_note_html(){
  $l = '';
  if (!empty($_COOKIE['catx_lang'])) $l = strtolower(str_replace('_','-',(string)$_COOKIE['catx_lang']));
  if ($l==='' && !empty($_SERVER['REQUEST_URI']) && preg_match('#^/([a-z]{2}(?:-han[st])?)/#i', (string)$_SERVER['REQUEST_URI'], $m)) $l = strtolower($m[1]);
  if ($l==='zh-cn' || $l==='zh-hans') $l='zh';
  if (in_array($l, ['zh-tw','zh-hk','zh-hant'], true)) $l='zh-hant';
  $h = [
    'en' => '<strong>What cannot be listed.</strong> Listings must be family-friendly. Adult services, scams, gambling ads and lots of promotional links are not allowed.',
    'es' => '<strong>Qué no se puede publicar.</strong> Los anuncios deben ser aptos para todo público. No se permiten servicios para adultos, estafas, anuncios de apuestas ni muchos enlaces promocionales.',
    'zh' => '<strong>不能发布的内容。</strong> 信息必须适合所有年龄。不允许成人服务、诈骗、赌博广告或大量推广链接。',
    'zh-hant' => '<strong>不能發布的內容。</strong> 資訊必須適合所有年齡。不允許成人服務、詐騙、賭博廣告或大量推廣連結。',
    'ar' => '<strong>ما لا يمكن إدراجه.</strong> يجب أن تكون الإعلانات مناسبة للعائلة. لا يُسمح بخدمات للبالغين أو الاحتيال أو إعلانات المقامرة أو الكثير من الروابط الترويجية.',
    'ru' => '<strong>Что нельзя размещать.</strong> Объявления должны быть семейными. Запрещены услуги для взрослых, мошенничество, реклама азартных игр и множество рекламных ссылок.',
  ];
  $base = $l ? explode('-', $l)[0] : 'en';
  return $h[$l] ?? $h[$base] ?? $h['en'];
}
function dirlw_script(){
  if (!function_exists('aw_lw_script') || !function_exists('aw_lw_re_js')) return '';
  $re = function_exists('aw_spam_re') ? aw_spam_re() : '/\b(viagra|cialis|casino|betting|pokies|crypto|bitcoin|forex|loan offer|payday|escort|porn|xxx|onlyfans|hookup|brothel|replica|seo services|backlinks?|weed delivery|buy followers)\b/i';
  return aw_lw_script(['prefix'=>'dirlw','form'=>'.directorist-add-listing-form, form.directorist-add-listing, form[name="add_listing_form"]','allText'=>true,'rules'=>[
    array_merge(aw_lw_re_js($re), ['kind'=>'bad','msg'=>'Please keep this listing family-friendly. Adult services, scams, gambling ads and lots of promotional links are not allowed.']),
    array_merge(aw_lw_re_js('/(https?:\/\/.*){4,}/is'), ['kind'=>'extra','msg'=>'Please include at most three web links.']),
  ]]);
}
add_action('directorist_before_add_listing_from_frontend', function(){
  if (!function_exists('aw_lw_note')) return;
  echo aw_lw_note('dirlw', dirlw_note_html(), '.directorist-add-listing-form, form.directorist-add-listing, form[name="add_listing_form"]');
});
add_action('wp_footer', function(){
  if (is_admin()) return;
  if (!function_exists('aw_lw_script')) return;
  // Only print the script when a Directorist add-listing form is (or may be) on the page.
  if (!is_page(['add-listing','add-listing-2']) && empty($GLOBALS['directorist_is_add_listing'])) {
    $p = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if (!preg_match('#/(add-listing)(/|$)#', $p)) return;
  }
  echo dirlw_script();
}, 40);
