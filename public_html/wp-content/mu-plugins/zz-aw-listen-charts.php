<?php
/* AW Listen + town charts. Static MP3 + pre-rendered SVG. Undo: /root/bk/listen-ml-20261107/UNDO.sh
   Fix 2026-11-07: click handler marked noptimize (Autoptimize was replacing it with unrelated JS). */
if (!defined('ABSPATH')) exit;

function awlc_static_base() {
  return trailingslashit(ABSPATH) . 'aw-static/';
}

function awlc_listen_js() {
  static $done = 0;
  if ($done++) return '';
  return '<!--noptimize--><script id="awlc-lazy" data-noptimize="1">(function(){if(window.__awlcListen)return;window.__awlcListen=1;document.addEventListener("click",function(e){var b=e.target.closest&&e.target.closest(".awlc-play");if(!b)return;var wrap=b.closest(".awlc-listen");var a=wrap&&wrap.querySelector("audio");if(!a)return;e.preventDefault();e.stopPropagation();var src=b.getAttribute("data-src");if(!src)return;if(a.getAttribute("src")!==src){a.setAttribute("src",src);a.src=src;}a.style.display="block";a.setAttribute("controls","controls");document.querySelectorAll("audio").forEach(function(x){if(x!==a){try{x.pause()}catch(err){}}});var p=a.play();if(p&&p.catch)p.catch(function(err){console.warn("awlc play failed",err);});},true);})();</script><!--/noptimize-->';
}

function awlc_listen_btn($stem) {
  $mp3 = awlc_static_base() . 'listen/' . $stem . '.mp3';
  $meta = awlc_static_base() . 'listen/' . $stem . '.json';
  if (!is_readable($mp3)) return '';
  $url = home_url('/aw-static/listen/' . $stem . '.mp3');
  $dur = '';
  if (is_readable($meta)) {
    $j = json_decode(file_get_contents($meta), true);
    if (!empty($j['duration_s'])) $dur = ' · ' . esc_html(gmdate('i:s', (int)$j['duration_s']));
  }
  return '<div class="awlc-listen" data-awlc-listen="1">'
    . '<button type="button" class="awlc-play" data-src="' . esc_url($url) . '" aria-label="Listen to this page">Listen to this page</button>'
    . '<span class="awlc-meta">Spoken summary' . $dur . ' · loads when you press play</span>'
    . '<audio preload="none" controls playsinline style="display:none"></audio></div>';
}

add_action('wp_head', function () {
  if (is_admin()) return;
  /* Phase 4 (2026-12-09): only print the Listen/chart CSS where the markup is actually rendered
     (place singles + aw_area term pages, see the_content filter and wp_footer below). Saves ~1.2 KB
     on every other page (home, state, world, country). The translated static pages served by
     zz-awi18n.php carry their own inline styles, so they are unaffected. */
  if (!is_singular('aw_place') && !is_tax('aw_area')) return;
  static $once = 0; if ($once++) return;
  echo '<style id="awlc-css">
.awlc-listen{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 0;padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc}
.awlc-listen button{appearance:none;border:0;background:#0f766e;color:#fff;font-weight:600;border-radius:8px;padding:8px 14px;cursor:pointer}
.awlc-listen button:hover{background:#0d9488}
.awlc-listen .awlc-meta{font-size:.9em;opacity:.85}
.awlc-chart{margin:20px 0;padding:14px;border:1px solid #e2e8f0;border-radius:12px;background:#fff}
.awlc-chart .awlc-h{font-size:1.15em;margin:0 0 8px}
.awlc-svg{width:100%;height:auto;max-width:560px;display:block}
.awlc-src,.awlc-note{font-size:.8em;opacity:.85;margin:8px 0 0}
.awlc-pop{margin:0 0 8px}
</style>';
}, 98);

/* After wpautop (10) so the button div is not mangled */
add_filter('the_content', function ($html) {
  if (is_admin() || !in_the_loop() || !is_main_query()) return $html;
  if (!is_singular('aw_place')) return $html;
  return awlc_listen_btn('place-' . (int) get_the_ID()) . $html;
}, 12);

add_action('wp_footer', function () {
  if (is_admin()) return;
  /* Phase 4 (2026-12-09): the "Listen" click handler is only needed where an .awlc-play button
     exists (place singles / aw_area pages). Skip it elsewhere to save ~0.7 KB. */
  if (!is_singular('aw_place') && !is_tax('aw_area')) return;
  if (is_tax('aw_area')) {
    $t = get_queried_object();
    if ($t && !is_wp_error($t)) {
      $slug = $t->slug;
      $chart = awlc_static_base() . 'charts/' . $slug . '.html';
      if (is_readable($chart)) {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- pre-generated trusted HTML
        echo file_get_contents($chart);
      }
      echo awlc_listen_btn('area-' . (int)$t->term_id);
    }
  }
  echo awlc_listen_js();
}, 40);

add_filter('autoptimize_filter_js_exclude', function ($exclude) {
  return trim($exclude . ', awlc-lazy, __awlcListen, awlc-play', ', ');
}, 10, 1);
add_filter('autoptimize_filter_js_noptimize', function ($noptimize, $tag = '') {
  if (is_string($tag) && (strpos($tag, 'awlc-lazy') !== false || strpos($tag, '__awlcListen') !== false)) {
    return true;
  }
  return $noptimize;
}, 10, 2);
