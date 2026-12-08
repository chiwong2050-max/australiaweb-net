<?php
/* zz-aw-ui (Phase 2, 2026-12-09): one helper for every NEW visible UI label, so it can be
   translated later without hunting through files. English text is the key.
     awui('Quick facts')                 -> the label in the page's real language, or English
     awui('N places listed', ['{n}'=>$n]) -> simple {token} replacement
     awui_e(...)                          -> echo, escaped
   Translations live in aw-ui-strings.json (English list + per-language packs, filled on the server).
   Reads the file once per request. Hides nothing; if a translation is missing it falls back to English.
   Undo: delete this file and aw-ui-strings.json. */
if (!defined('ABSPATH')) exit;

function awui_langs() { return ['zh','zh-hant','ja','ko','de','fr','es','id','vi']; }

function awui_lang() {
  static $l = null; if ($l !== null) return $l;
  $p = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
  if (preg_match('#^/(zh-hant|zh|ja|ko|de|fr|es|id|vi)(/|$)#', $p, $m)) return $l = $m[1];
  return $l = 'en';
}

function awui_packs() {
  static $d = null; if ($d !== null) return $d;
  $f = __DIR__ . '/aw-ui-strings.json';
  $j = is_readable($f) ? json_decode((string) file_get_contents($f), true) : null;
  return $d = (is_array($j) ? $j : []);
}

function awui($text, $vars = []) {
  $l = awui_lang(); $p = awui_packs();
  $s = ($l !== 'en' && !empty($p[$l][$text])) ? (string) $p[$l][$text] : $text;
  foreach ($vars as $k => $v) $s = str_replace($k, (string) $v, $s);
  /* if a leftover {token} remains and we are not English, fall back to English text */
  if ($l !== 'en' && preg_match('/\{[a-z_]+\}/', $s) && !empty($p['en'][$text])) {
    $s = $p['en'][$text];
    foreach ($vars as $k => $v) $s = str_replace($k, (string) $v, $s);
  }
  return $s;
}
function awui_e($text, $vars = []) { echo esc_html(awui($text, $vars)); }
