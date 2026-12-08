# Architecture (how australiaweb.net is built)

**Stack:** WordPress 7.2 + PHP 8.3 (PHP-FPM pool for this site: 12 workers, `memory_limit` 512M), GeneratePress theme (stock, no child theme), MariaDB, Redis object cache (Redis Object Cache plugin, shared Redis, selective flush), nginx caching proxy + Cloudflare in front, Cache Enabler + Autoptimize + EWWW for speed. Real cron runs from server cron (`DISABLE_WP_CRON` is on; wp-cron.php is hit every 5 minutes).

Almost all behaviour is in **must-use plugins** (`wp-content/mu-plugins/`). They load alphabetically; `000-*` first, `zz-*` late, `zzz-*` last. Most files start with a comment saying what they do, who asked for it and how to undo it. Read the header before changing a file.

## Content model
| Thing | Where |
|---|---|
| Places (about 630,000 published) | custom post type `aw_place` (`plugins/aw-places/aw-places.php`), URL `/places/<state>/<slug>/` |
| States / regions (204: 8 AU states + overseas countries/regions) | taxonomy `aw_state`, `/places/state/<slug>/`; countries have term meta `_aw_country` |
| Areas (towns, suburbs; about 154,000) | taxonomy `aw_area`, `/places/area/<slug>/` |
| Place types (13: attraction, beach, lookout...) | taxonomy `aw_type`, `/places/type/<slug>/` |
| Events | post type `aw_event`, `/events/...` (`aw-events.php`, router + importer) |
| Hidden gems | post type `gem` (`aw-gems.json`, `aw-discover.php`) |
| Tourism businesses | post type `tbiz`, page `/tourism-businesses/` (shows AusStay stays) |
| Pages (about 300 published) | explore, locations, regions, travel-road-trips, guides, wildlife, videos, toilet-finder, my-trip, world, faq, about, contact, etc. |

## Key features and the file that owns them
- **Home page, map, place template:** `aw-home.php` (app-style home, state map, place page layout, `#awp-map`). Map assets in `aw-map-assets/`.
- **Place pages enrichment (blocks under the place text):** `zz-aw-place-enrich.php` (wiki text, stays, from tables `aw_wiki`, `area_wiki`), `zz-area-facts.php` (population, time zone, airport), `zz-area-wiki-block.php`, `zz-aw-weather-box.php` (climate/weather, table `aw_wx_climate`), `zz-catx-nearby.php` (nearby places from our other apps, table `catx_nearby`), `zz-aw-place-source-20261205.php` (source credit), `aw-speed.php` (photos).
- **World / country pages:** `zz-aw-world.php` (`/world/` and `/world/<country>/`, shortcodes `aw_world`, `aw_country`), `zz-aw-typescope.php` (`/world/<country>/type/<type>/`, `/aw-world-types.xml`), `zz-aw-intl-seo.php` (country-specific titles), `zz-aw-home-world-preview.php`, `zz-w5-aw-us-redirect.php` and `zz-aw-world-redirects.php` + `aw-world-redirects.json` (301s). World hubs with fewer than 30 places are noindex.
- **Hubs and lists:** `zz-gr-hubs.php` (`/places/<type>/in/<area>/`), `zz-aw-statesearch.php` (`/explore/<state>/`), `zz-aw-typebrowse.php`, `zz-du-browse.php`, `zz-popular-searches.php`.
- **Search and "Nearest" sorting:** `zz-catx-kw-search.php` (keyword search), `000-catx-findfix.php` (typo-forgiving search, "open now"), `zz-catx-near-me.php` + `zz-catx-aw-near.php` (Nearest / A-Z / Newest, distance chips, uses indexed table `aw_geo` with a bounding box), `zz-geoac.php` (location autocomplete).
- **List | Map views:** list/map toggle on directory/archive pages (the `?view=` URLs are blocked in robots.txt; find it with `grep -rn "view=" mu-plugins`), `zz-aw-mapdir.php` (directions buttons and lazy OSM embed on place pages), `zz-catx-map-touch.php` (two-finger map movement), `zz-dir-tax-map.php`.
- **AusStay stays feed:** `zz-aw-ausstay-feed.php`. It reads a **SQLite index** (`private/aw-as-feed.sqlite`, built from the AusStay MariaDB by a server cron every 12 hours) so web requests do not load a ~95MB array. Redis here is the general WordPress object cache, not the stays feed. Used on `/tourism-businesses/`, the REST map, and place pages (stays near a place).
- **Translations:** `zz-awi18n.php` serves real-URL translated pages `/<lang>/<path>` from `private/i18n/` (built offline), adds hreflang + `/i18n-sitemap.xml`; `zz-aw-langpicker.php` (language button), `zz-aw-hreflang-titles-20261204.php`, GTranslate plugin for machine fallback, UI-string JSON (`catx-*-i18n.json`), `zz-0-fmt-i18n.php`.
- **SEO:** `ausweb-seo.php` (indexing fixes, IndexNow), Rank Math (sitemaps and schema), `zz-thin-guard.php` and `zz-rx-rich.php` (noindex thin pages), `ausweb-robots-*.php` (robots.txt rules, AI crawlers allowed), `000-gsc-trim-20261204.php` (which sitemaps are advertised), `zz-catx-sitemap-fix.php`, `zz-aw-faq.php` + `aw-faq.json`, `llms.txt`.
- **Cross-app links:** `zz-catx-crosslinks.php` (+ `.js`, `.json`; the "More Aussie apps" box), `zz-tz-network-links.php` (default OFF), `aw-aloo.php` and `zz-aussieloo-link.php` + `aloo.js` (links to aussieloo.com toilets), `zz-listnear-funnel.php`.
- **Trips and events:** `aw-trip.php` (`/my-trip/`, localStorage trip list, route map, share link), `aw-events.php`, `zz-past-events.php`.
- **Visitor accounts, claims, forms:** `zz-catx-google-login.php`, `zz-catx-email-signin.php`, `zz-aw-registration.php`, `zz-aw-owner-listings.php`, `aw-submit.php`, `zz-catx-claimx.php` + plugin `listing-claim`, `zz-feedback.php`, `zz-report-problem.php`, `zz-support-inbox.php`, `zz-catx-antispam.php`.
- **Money (protected):** `000-a-amazon.php` (Amazon "Helpful products" block), `000-aw-skimlinks.php`, `zz-wise-aff.php`, `zz-bmc-*` (support popups). AdSense itself is not in code (see PROTECTED.md).
- **Speed:** `aw-speed.php`, `zz-q4-mobile-speed.php`, `000-gr-hubcache.php` (file cache for hub pages), `zz-0-load-shed.php` (sheds crawler load), `zz-w5-webp.php`, `aw-pwa.php` (PWA + mobile).

## Database tables created by our code (prefix is the live WP prefix, always use `$wpdb->prefix`)
`aw_wiki` (88MB), `area_wiki` (87MB), `aw_wx_climate` (83MB), `catx_enrich` (82MB), `aw_geo` (49MB), `catx_nearby` (43MB), `area_facts`, `catx_open`, `aw_stats`, `lcv_claims`, `lcv_reports`, `lcv_log`. Several are filled by offline server scripts, not on page load.

## Files outside the docroot that code reads (not in git)
`../private/i18n/` (translations), `../private/aw-as-feed.sqlite`, `../private/ausstay-ro.json` (read-only DB login for AusStay), some JSON config. Code must keep working, and quietly hide its block, when these are missing.

## Shared files (copied to many sister sites)
These carry the same code on other sites; keep changes backwards compatible and tell the admin so the others can be updated: aw-trip, tz-r2-media, zz-aw-multilang-input, zz-aw-qafix, zz-catx-antispam, zz-catx-claimx, zz-catx-contact, zz-catx-email-signin, zz-catx-nearby, zz-catx-ux, zz-dir-livewarn, zz-geoac, zz-ldx-dupe, zz-report-problem, zz-support-inbox, and the other `zz-catx-*` / `000-catx-*` files.
