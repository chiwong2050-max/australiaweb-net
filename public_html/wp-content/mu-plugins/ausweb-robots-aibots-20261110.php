<?php
// directory-bot-traffic-20261110 -> ai-crawlers-allowed-20261205 (Tezza's rule: AI crawlers are allowed).
// The mainstream AI search/answer crawlers now get an explicit group that ALLOWS the site and keeps the same
// admin / parameter / deep-pagination rules as "*" (a named group would otherwise ignore the "*" group).
// Still disallowed: SEO-backlink scrapers and a few aggressive bulk scrapers (they are also challenged at Cloudflare).
// Does not mention Googlebot, Bingbot, Applebot (ranking), AdsBot, Mediapartners-Google, DuckDuckBot, or YandexBot.
// Undo: restore /root/bk/aw-report-fixes-20261205/files/ausweb-robots-aibots-20261110.php (see UNDO.sh).
add_filter('robots_txt', function ($o) {
    $allow = array(
        'GPTBot','ChatGPT-User','OAI-SearchBot','Google-Extended','Applebot-Extended','CCBot',
        'ClaudeBot','Claude-User','Claude-SearchBot','Anthropic-ai','Amazonbot','meta-externalagent','meta-externalfetcher',
        'PerplexityBot','Perplexity-User','GrokBot','xAI-Bot','DeepSeekBot','ChatGLM-Spider','Qwenbot','KimiBot','Kimi-SearchBot','MoonshotBot',
        'Google-CloudVertexBot','DuckAssistBot','MistralAI-User','Cohere-ai','YouBot','PhindBot',
    );
    $block = array('Bytespider','ShapBot','Reflectionbot','ExaSearchBot','ElevenlabsCrawler','QlyzeBot','SERankingBacklinksBot','TokenFoundryBot','Barkrowler');
    // reuse the rules of the "*" group (admin, parameter and deep-pagination disallows)
    $rules = '';
    if (preg_match('/^User-agent: \*\s*\n((?:(?!User-agent:).*\n?)*)/m', $o, $m)) {
        foreach (preg_split('/\r?\n/', $m[1]) as $l) { $l = trim($l); if ($l !== '' && preg_match('/^(Disallow|Allow):/i', $l)) $rules .= $l . "\n"; }
    }
    if ($rules === '') $rules = "Disallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";
    $x = "\n";
    foreach ($allow as $b) $x .= "User-agent: $b\n";
    $x .= "Allow: /\n" . $rules;
    foreach ($block as $b) $x .= "\nUser-agent: $b\nDisallow: /\n";
    return $o . $x;
}, 1001);
