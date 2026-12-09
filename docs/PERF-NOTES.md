# PERF-NOTES — Phase 1 memory audit (2026-12-09)

Scope: find and safely fix the worst per-request PHP memory users on the **place page** (custom
post type `aw_place`, ~630k posts), then keep an eye on area / world pages. Goal: place page peak
memory under 128 MB, **no visible change** to the site, and no changes to robots, ads, sitemaps or
URLs beyond what is listed here.

Everything here is *measurement first*. Nothing was rewritten wholesale — the rule is "add a small
`zz-aw-<feature>.php` or a two-line guarded fix, never gut a big file".

## How to measure (new, off unless you turn it on)

`zz-aw-memlog.php` is a new must-use plugin that is **completely inert** unless the constant
`AW_MEM_LOG` is defined and true. Enable it temporarily by adding to `wp-config.php`:

```php
define('AW_MEM_LOG', true);
```

It then logs one line per request to the PHP error log at shutdown:

```
AW_MEM_LOG path=/places/... peak=41.2MB queries=63 slowest=the_content:118ms,wp_head:44ms,...
```

`path` has the query string stripped so logs stay low-cardinality. `peak` is
`memory_get_peak_usage(true)` in MB, `queries` is `$wpdb->num_queries`, and `slowest` is the five
largest gaps between hooks (a cheap profiler built on the `all` action). Off by default: delete the
constant, or delete the file, to fully remove it.

## Top findings (file · why it matters · rough size)

| # | File | Finding | Roughly |
|---|------|---------|---------|
| 1 | `zz-thin-guard.php` | **Hot path.** The `wp_robots` / Rank Math robots filters run on *every* request, including all 630k place pages. It read the whole `tg_data_v1` transient just to check one post id against `thin_ids`, which meant unserialising the term-count map too. | ~155k-entry term map loaded per request |
| 2 | `zz-aw-world-redirects.php` | Reads a 96.7 KB `aw-world-redirects.json` on `template_redirect` whenever the path looks like `/world/` or `/places/` — i.e. on a large share of real place URLs. | 96.7 KB JSON, parsed per matching request |
| 3 | `aw-home.php` (place template) | `awh_near()` / `awh_pins()` / `awh_counts()` all cached (12h transient / 1h transient) and use the indexed `aw_geo` bbox. Good — kept as the pattern to follow. | cached; OK |
| 4 | `zz-aw-weather-box.php` | Would call a remote origin (`{{OVH2_ORIGIN_IP}}:8091`) and load `aw-wx-templates.json`. Already gated behind `AW_WEATHER_BOX_PUBLIC` (false) + AJAX + `awwx_can_show()`, so it is dormant. Noted so nobody calls it on render. | dormant; ~? JSON only when shown |
| 5 | `zz-catx-near-me.php` | Shared file. Runs `SHOW TABLES LIKE`, a `SELECT COUNT(*)` and a `new WP_Query`. It is the directory "near me" search, not the place-page render path, so low priority. | directory pages only |
| 6 | `assets` JSON bundles | Several JSON files are read per request by small features: `aw-gems.json` 38.7 KB, `catx-nearby-i18n.json` 23.1 KB, `aw-data2.json` 15.8 KB, `catx-contact-i18n.json` 8.3 KB, `catx-crosslinks.json` 6.3 KB, `aw-faq.json` 2.1 KB. Each is loaded once per request by a static guard, so the cost is bounded — flagged for later `wp_cache`/object-cache moves if they show up in memlog. | 2–39 KB each |
| 7 | `zz-catx-nearby.php` | Shared file. Single indexed `SELECT j FROM {prefix}catx_nearby WHERE k=%s` and output buffering. Cheap. | 1 row |
| 8 | `zz-area-facts.php` / `zz-area-wiki-block.php` | Single row per request via `wp_cache` (6h). Cheap — keep the single-row pattern. | 1 row each |
| 9 | `zz-aw-ausstay-feed.php` | Opens `private/aw-as-feed.sqlite` read-only once per request (static) and does bbox `LIMIT 800` then slices. **Never** loads the ~95 MB in-memory array on web — correct. Rebuild is CLI/cron only. | SQLite handle, small |
| 10 | `zz-catx-crosslinks.php` | Shared file. Reads 6.3 KB `catx-crosslinks.json` + inline JS on `wp_footer` (priority 120). Minor. | 6.3 KB |
| 11 | `zz-aw-langpicker.php` | Was 274 KB per request (whole manifest) until the 20261203 fix, now only sends the current-path entry. Already good. | fixed earlier |
| 12 | `zz-catx-sitemap-fix.php` | `get_terms([... 'number'=>0])` but guarded by a transient, so it is not per-view. | cached |

## Changes made in Phase 1

### 1. `zz-thin-guard.php` — stop loading the term map on place pages (#1)

`tg_rebuild()` now writes the small `thin_ids` list to its **own** transient `tg_thin_ids_v1` in
addition to the combined `tg_data_v1` blob. A new `tg_thin_ids()` helper reads the small transient
first and, if it is missing, falls back to the combined blob and self-heals the small one.

The three call sites that only needed `thin_ids` were switched to `tg_thin_ids()`:
`tg_is_thin_view()`, the `wp_sitemaps_posts_query_args` filter, and the `rank_math/sitemap/entry`
filter. `tg_term_thin()` / `tg_thin_term_ids()` still use `tg_data()` because they genuinely need
the term counts.

**Backwards compatible:** if `tg_thin_ids_v1` is absent (fresh deploy, cleared cache) the code falls
back to `tg_data()['thin_ids']` and re-creates the small transient, so behaviour is identical to
before. `zz-thin-guard.php` is a **shared file** (used on the sister sites too) — this change is
additive and safe there.

**Before → after (place page, robots filters):** previously unserialised the whole `tg_data_v1`
blob (term-count map plus thin_ids). Now it unserialises only the small `thin_ids` list. On a site
with ~155k counted terms this removes a large single allocation from *every* request; the exact
figure will be confirmed from `zz-aw-memlog.php` output once `AW_MEM_LOG` is switched on in staging.

Nothing about *which* pages/URLs are noindexed or excluded from sitemaps changed — same ids, same
logic.

## Undo

- `zz-aw-memlog.php`: delete the file, or remove `define('AW_MEM_LOG', true)`.
- `zz-thin-guard.php`: restore from git (`git checkout -- public_html/wp-content/mu-plugins/zz-thin-guard.php`).
  The change is purely a read-path optimisation; reverting restores the old (slower) behaviour with
  no content or routing difference.

---

# PERF-NOTES — Phase 3 mobile speed (2026-12-09)

Most visitors are on phones. The job was to remove work *we* add on the page, without touching AdSense,
robots/noindex, caching rules or the EWWW/WebP image setup.

## What was already in place (audited, left as-is)

| Area | State | Where |
|------|-------|-------|
| Language picker inline data | Fixed earlier (speed-20261203): only the current path's entry is sent, not the old ~274 KB manifest. Confirmed no large inline array remains. | `zz-aw-langpicker.php` |
| Maps load lazily | Leaflet's JS + CSS are injected only after the map element enters view (`IntersectionObserver`, `rootMargin:300px`). A light placeholder (`#awh-map`/`#awp-map` = fixed height + `background:#EFEBE0`) reserves the space, so no layout shift. | `aw-home.php` |
| Duplicate map libraries | Leaflet is loaded once per map page only (`awh_leaflet()` from unpkg; AusStay `.aw-as-map` uses the local copies under `aw-map-assets/` on a tap). No page loads both. | `aw-home.php`, `aw-map-assets/aw-map.js` |
| Two-finger map rule | Kept: one finger scrolls the page, two fingers move the map, ctrl/⌘+wheel zooms, plus a hint + "Move map" button. Applied to every Leaflet map. | `zz-catx-map-touch.php` (shared — not changed) |
| Images | `aw_photo_img()` already emits `width`/`height`/`srcset`/`decoding`, `loading="lazy"` below the fold and `fetchpriority="high"` on the first main image only. Card/gem thumbnails use fixed CSS heights so they cannot shift. EWWW/WebP untouched. | `aw-speed.php`, `aw-home.php`, `aw-discover.php` |
| Defer our own scripts | Non-critical JS is deferred (menu, gtranslate, superpwa, lazysizes, share, leaflet, …); ad scripts are explicitly excluded. | `zz-q4-mobile-speed.php`, `aw-speed.php` |
| Resource hints | Only hosts really used are hinted: `stats.australiaweb.net` preconnect (analytics loads on every page); `media.tezza.dev` scoped to its own sites. No wasted preconnects on australiaweb.net. | `zz-q4-mobile-speed.php` |

## Changes made in Phase 3

### 1. `zz-aw-world-redirects.php` — stop re-reading a 99 KB JSON on every place/world request

The redirect map (`aw-world-redirects.json`, ~99 KB) was read and `json_decode`d on **every** `/world/*`
and `/places/*` request — i.e. on all 630k place pages — just to check a handful of renamed slugs.

The decoded map is now kept in the **object cache** (Redis on the live server), keyed by the file's
mtime, with the file read as the fallback. First request after a deploy/edit reads the file; the rest
are a single cache fetch. Behaviour is identical (same matches, same 301s). With no persistent object
cache it simply falls back to the old per-request read.

### 2. `aw-home.php` — cache the home-page "Hidden gems" list

`awh_gems()` ran `get_posts()` (50 gems) plus per-post title/permalink/thumbnail lookups on every home
page load. It is now cached for 6 hours (transient `awh_gems_v1`) with a per-request static guard, and
the cache is cleared automatically when a gem is saved (`save_post_gem`). Output is unchanged. This
removes that query set from the home page render path (Phase 3 item 6).

Also added `decoding="async"` to the gem thumbnails (they already had `loading="lazy"`).

### 3. `zz-aw-perf-hints.php` (new, small) — map-host resource hints, map pages only

Adds `dns-prefetch` for the hosts a map really uses — `unpkg.com` (Leaflet) and
`a/b/c.tile.openstreetmap.org` (tiles) — **only** on the `[aw_home]` page and single place pages that
have coordinates. `dns-prefetch` is just a DNS lookup, so it does not open a connection for a map the
visitor may never scroll to. No ad, robots or AdSense code is touched. Undo: delete the file.

## Files changed in Phase 3

- `public_html/wp-content/mu-plugins/zz-aw-world-redirects.php` (object-cache the redirect map)
- `public_html/wp-content/mu-plugins/aw-home.php` (cache `awh_gems()`, `decoding="async"` on gem images)
- `public_html/wp-content/mu-plugins/zz-aw-perf-hints.php` (new; map-host dns-prefetch on map pages)
- no new database table; one new transient (`awh_gems_v1`, 6 h); no option added
- no shared `zz-catx-*` / `000-catx-*` file was changed

## Still to do (must be run by the admin on the live site)

Phase 3 acceptance asks for **Lighthouse mobile** on the home page, one state page, one place page and
one world page, before and after, with the numbers written here. Lighthouse needs a real phone-class
run against the live site and cannot be produced from this workspace. Please run it and drop the four
score sets (Performance / LCP / CLS / TBT) below; the target is CLS < 0.1 and LCP < 2.5 s, and no score
should end up worse. Also confirm on a real phone that maps still need two fingers and that there are
no console errors, and that ads, cookie/consent and sign-in still work.

```
BEFORE                             PERFORMANCE   LCP    CLS    TBT
Home      /                        
State     /explore/nsw/            
Place     /places/nsw/<a place>/   
World     /world/japan/            

AFTER                              PERFORMANCE   LCP    CLS    TBT
Home      /                        
State     /explore/nsw/            
Place     /places/nsw/<a place>/   
World     /world/japan/            
```

## Undo (Phase 3)

- `zz-aw-perf-hints.php`: delete the file.
- `aw-home.php` / `zz-aw-world-redirects.php`: restore from git
  (`git checkout -- public_html/wp-content/mu-plugins/aw-home.php public_html/wp-content/mu-plugins/zz-aw-world-redirects.php`).
  Both are read-path optimisations only — reverting restores the old (slower) behaviour with no content,
  routing, robots or ad difference.

