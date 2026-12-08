<?php
/* aw-i18n429-20261107: do NOT blanket-429 translated place pages for humans.
   Only shed place crawls when load is high. Undo: /root/bk/aw-i18n429-20261107/UNDO.sh
   Earlier load-20261105 always-429 on /xx/places/ blocked real browsers (Firefox via CF). */
$uri = $_SERVER["REQUEST_URI"] ?? "";
$ua = $_SERVER["HTTP_USER_AGENT"] ?? "";
$seo = preg_match("/Googlebot|GoogleOther|Google-InspectionTool|AdsBot-Google|bingbot|DuckDuckBot|YandexBot|Applebot/i", $ua);
$load = @file_get_contents("/proc/loadavg");
$l1 = $load !== false ? (float) strtok($load, " ") : 0.0;
// High load only: shed place-like paths (EN and translated) for non-SEO
if ($l1 >= 12.0 && preg_match("#^/(?:[a-z]{2}(?:-[a-z]+)?/)?(?:places|world|explore|locations)/#i", $uri) && !$seo) {
  header("HTTP/1.1 503 Service Unavailable");
  header("Retry-After: 300");
  header("Content-Type: text/plain; charset=utf-8");
  echo "Busy — try again shortly.";
  exit;
}
