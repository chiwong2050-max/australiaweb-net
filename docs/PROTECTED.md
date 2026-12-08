# PROTECTED - do not change (this site is Google AdSense approved)
1. **AdSense.** The AdSense script lives in the database (Insert Headers and Footers option `ihaf_insert_header`), not in git. Never move, remove, duplicate or reconfigure it. Never add ad units, ad code or ad placement logic. Several files only *avoid* ads (e.g. `zz-q4-mobile-speed.php` leaves ad scripts alone, `aw-pwa.php` adjusts for anchor ads, `000-a-amazon.php` detects ad slots). Do not alter that behaviour.
2. **`public_html/ads.txt`** - leave exactly as it is.
3. **noindex rules.** Place pages, thin hubs and utility pages are deliberately `noindex,follow` (set in `zz-thin-guard.php`, `zz-rx-rich.php`, `zz-aw-world.php`, `zz-aw-typescope.php`, `ausweb-seo.php`, `aw-tbiz-empty.php`, Rank Math settings and per-post robots in the database). A noindex decision made on 2 Dec 2026 must stay. Do not remove, loosen or bypass any noindex, and do not add pages to sitemaps that are noindex. Making pages richer is allowed; changing their indexing is the owner's decision.
4. **robots.txt rules** in `ausweb-robots-*.php`: AI crawlers stay allowed; `Mediapartners-Google` stays allowed; keep the `?view=` and deep-pagination rules.
5. **Affiliate code:** Amazon, Skimlinks, Wise (`000-a-amazon.php`, `000-aw-skimlinks.php`, `zz-wise-aff.php`). Do not change IDs, tags or placement.
6. **`{{PLACEHOLDER}}` tokens** (server IPs) - leave as they are.
7. **Secrets.** Never write a password, key, token, salt, DB login or private URL into any file. Never read from `private/` paths in new ways that echo their content.
8. **URLs.** Existing URLs stay. If one must change, add a 301 redirect (see `zz-aw-world-redirects.php` for the pattern).
