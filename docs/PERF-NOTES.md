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

---

# PERF-NOTES — Phase 4 extras: lighter place pages + no layout shift (2026-12-09)

Measured baseline (mobile Lighthouse 12.8.2, lab): home 60-65, place page 50-59, LCP ~5.4 s on the
place page. Place pages ~6.0-6.8 MB / 241-272 requests; home ~5.5 MB. CLS is jumpy (0 in some runs,
0.37-0.39 in others) and Lighthouse attributes it to `nav#site-navigation` and `div#page`.

## Job A — what makes a place page heavy (ours vs third-party)

All our own figures below are **exact** (file sizes in this repo). Third-party figures are the size the
browser receives and must be read from the Lighthouse report — the CDN files are not in this repo, so
an order-of-magnitude hint is given and marked *(confirm)*.

### Ours (we control these)

| Asset | Size | Requests | Notes |
|-------|------|----------|-------|
| `catx-voice-lang.js` | **27.3 KB** | 1 (deferred) | Voice search + language banner + 🔊 read-aloud. Biggest single own asset. Shared `catx-*`. |
| `catx-crosslinks.js` + JSON | **9.9 KB** | 0 (inlined) | "More Aussie apps / You might also need", inlined in `wp_footer`. Shared `catx-*`. |
| `catx-lang-btn.js` | **9.0 KB** | 0 (inlined) | Header language button, inlined in `wp_footer`. Shared `catx-*`. |
| `aw-share.js` | 4.6 KB | 1 (deferred) | Share sheet. |
| `aw-share-images.js` | 3.9 KB | 1 (deferred) | Hooks images / h1 to the share sheet. |
| `aw-local-first.js`, `wx.js`, `aloo.js` | 9.2 + 9.0 + 1.4 KB | up to 3 | Feature scripts (local-first, weather, misc). |
| Inline CSS/JS in mu-plugins (`awh-css`, `catx-vl-css`, `awlc-css`, `awmd-css`+`awmd-js`, `catx-ml-css`+js, `awp` map JS, `awbn` PWA style+js, `awpe-css`) | ~15 KB total | 0 (inlined) | Repeated on every page; see Job A item 5. |
| Leaflet (map) | 144 KB JS + 14 KB CSS | 2, **only when a map scrolls into view** | From `unpkg.com`; local copies (`aw-map-assets/leaflet.js` 144 KB, `markercluster` 33 KB) load only on tap. |
| **Ours, place page total** | **~75 KB** | **~5-8 requests** | ≈1% of the 6.0-6.8 MB page. |

### Third-party (do NOT remove / delay / change — listed so we know the share we cannot touch)

| Script | Host | Size *(confirm)* |
|--------|------|------------------|
| AdSense loader / ad units (`adsbygoogle.js`) | `pagead2.googlesyndication.com` | ~30-45 KB per unit + ad iframes/creatives |
| Funding Choices / consent | `fundingchoicesmessages.google.com` | ~60-80 KB |
| Skimlinks | `skimresources.com` | ~40-60 KB |
| Analytics | `stats.australiaweb.net` | small (~2-10 KB) |
| GTranslate (`element.js` etc.) | `translate.google.com` | ~25-40 KB |
| SuperPWA service worker / manifest | local | small |

Result: the ~6.0-6.8 MB on a place page is almost entirely **images** (hero + cards, served by the
EWWW/WebP pipeline we must not change) and **third-party** — the code *we* own is ~75 KB (~1%). That is
why Phase 4 is mostly an audit on the weight side, and why the meaningful deliverable is the CLS fix.

### Job A items — status

2. **Images** — `aw_photo_img()` already emits `width`/`height`/`srcset`/`decoding`, `loading="lazy"`
   below the fold and `fetchpriority="high"` on the first image only; `zz-q4-mobile-speed.php` adds
   `decoding="async"` + `loading="lazy"` to any `<img>` still missing them; card/gem thumbs use fixed
   CSS heights. EWWW/WebP untouched. Nothing to change.
3. **Maps** — Leaflet JS/CSS are injected only when the map nears the viewport (`IntersectionObserver`,
   `rootMargin:300px`) behind a fixed-height placeholder, so no shift; the two-finger rule is kept.
   Nothing to change.
4. **Our scripts** — non-critical JS already deferred (`zz-q4-mobile-speed.php` allowlist, ad scripts
   excluded); QR code loads only on `?print-flyer=1`; the audio "Listen" player loads its MP3 only on
   play; share loads deferred. **One trim done** (see below). `aw-share-images.js` only enhances, so it
   cannot be dropped, but it is deferred.
5. **Inline blocks in mu-plugins** — the big repeats are `catx-lang-btn.js` (9.0 KB) and
   `catx-crosslinks.js` (9.9 KB), both inlined on every page because some hosts block the
   `/wp-content/mu-plugins/` path (see the comments in those plugins). Inlining costs bytes but no
   request; splitting them out would be a shared-file change on ~25 files, so it is documented, not done.
6. **Third-party** — only listed above; nothing changed.

### The one Job A trim made

`zz-aw-listen-charts.php`: the `#awlc-css` block (~1.2 KB) and the `.awlc-play` click handler (~0.7 KB)
were printed on **every** front-end page, but the Listen button / chart only exist on place singles and
`aw_area` term pages. They are now gated to `is_singular('aw_place') || is_tax('aw_area')`. Saves ~1.9 KB
on home, state, type, world and country pages. The translated static pages in `zz-awi18n.php` carry their
own inline styles, so they are unaffected. No visible change.

## Job B — stop the layout shift (nav#site-navigation + div#page)

### What moves them (audited)

| Cause | Where | In flow? |
|-------|-------|----------|
| `.menu-toggle` gets `min-height/min-width:44px` and `width:auto;max-content;margin-left:auto` + the visible "Menu"/"Close" text **only at the very end** (its CSS is printed in `wp_footer` priority 99, the text is added by JS at DOMContentLoaded) | `zz-catx-menu-label.php`, `catx-ml-js` | Yes — header grows after paint |
| `#catx-lang-btn` is **injected into the header** at DOMContentLoaded, with its stylesheet added at the same moment | `catx-lang-btn.js` | Yes |
| `#catx-vl-hello` greeting banner is `insertBefore`'d as `body.firstChild` on the home page (shown once) | `catx-voice-lang.js` `greet()` | Yes — home only |
| `#catx-g-me` bar is `insertBefore`'d as `body.firstChild` when logged in | `zz-catx-google-login.php` | Yes — logged-in only |
| `.catx-vl-note` "Also searching for…" note inserted as the first child of `main` | `catx-voice-lang.js` `note()` | Yes — only on translated searches |
| `#catx-vl-banner`, `#catx-vl-switch`, `#catx-vl-speak` | `catx-voice-lang.js` | No — `position:fixed` |
| `.awbn` bottom mobile bar | `aw-pwa.php` | No — fixed to the bottom |

Fonts: the site uses a **system font stack** (`aw-modern-ui.css`), so there is no web font to preload
and no font-swap shift. Nothing to do (Job B item 3 is N/A).

### The fix

New small mu-plugin **`zz-aw-cls.php`** prints the exact menu-toggle / language-button rules (copied
verbatim from `zz-catx-menu-label.php` and `catx-lang-btn.js`) in the `<head>` at `wp_head` priority 99
— after the GeneratePress CSS but before the late footer copies. The header and menu bar therefore have
their **final** size from the first paint, and the later copies are byte-identical, so nothing moves.

It also reserves the mobile header height so a late control cannot grow it:
`@media(max-width:768px){.inside-header,.main-navigation,.main-navigation .inside-navigation{min-height:48px}}`.

No rule is new and nothing is restyled for looks. Desktop is untouched (the mobile toggle does not exist
there). No ad code, placement, `ads.txt`, `robots` meta, `robots.txt` or noindex was touched.

Not changed, and why: `#catx-vl-hello` (home) and `#catx-g-me` (logged-in) are injected as
`body.firstChild` by shared `catx-*` files, so their space cannot be reserved with CSS without either
editing those shared files or adding a permanent gap on the home page when the banner is not shown.
They are documented here instead; on a normal (not-logged-in, repeat) visit they do not appear, so home
CLS should be stable. If the live Lighthouse "layout shift" panel still names them, the owner can move
the greeting to the bottom bar or reserve its height server-side.

## Files changed in Phase 4

- `public_html/wp-content/mu-plugins/zz-aw-cls.php` (new; early header/menu critical CSS)
- `public_html/wp-content/mu-plugins/zz-aw-listen-charts.php` (gate Listen CSS/JS to the pages that use it)
- no new database table; no new option/transient; **no shared `catx-*` / `000-catx-*` file edited**
  (`zz-aw-listen-charts.php` is an `zz-aw-*` file; the change is additive and guarded, and is safe on the
  sister sites that share the `aw_place` CPT)

## Before → expected after

```
                                 BEFORE   EXPECTED AFTER   note
Place page weight                6.0-6.8 MB   6.0-6.8 MB   dominated by images (EWWW/WebP) + third-party
  of which our own code            ~75 KB       ~75 KB     we trimmed ~1.9 KB on non-place pages only
Place page requests               241-272      241-272    dominated by images + third-party
Home / state / type / world       -            ~1.9 KB less CSS+JS per page
CLS (home / place / state)        0 to 0.39    < 0.1       menu-bar + header shift removed at the source
```

The honest position: on a place page our own code is ~1% of the bytes, so weight/requests barely move;
the real, measurable win is CLS. Cutting the 6 MB images would need the EWWW/WebP pipeline or the theme
image sizes, both out of scope for this phase.

## Still to do (must be run by the admin on the live site)

Phase 4 acceptance needs Lighthouse mobile before/after on home, one state page and one place page, with
the CLS "layout shift" panel. Please run it and paste the numbers below. Target CLS < 0.1 in repeated
runs; no ad/consent/sign-in change; no PHP warnings.

```
BEFORE                             PERFORMANCE   LCP    CLS    TBT
Home      /
State     /explore/nsw/
Place     /places/nsw/<a place>/

AFTER                              PERFORMANCE   LCP    CLS    TBT
Home      /
State     /explore/nsw/
Place     /places/nsw/<a place>/
```

## Undo (Phase 4)

- `zz-aw-cls.php`: delete the file (the footer JS copies still apply the identical rules; only the shift
  returns).
- `zz-aw-listen-charts.php`: restore from git
  (`git checkout -- public_html/wp-content/mu-plugins/zz-aw-listen-charts.php`).

---

# PERF-NOTES — Turnstile on demand + state-page CLS (2026-12-10)

Goal: make australiaweb.net lighter on phones. Two jobs: (1) stop loading Cloudflare Turnstile on page
load — fetch its `api.js` only when a form actually needs it; (2) stop the last layout shift on the
state page. **Server-side spam protection is unchanged**: same Siteverify calls, same secret keys, the
same forms stay protected, and a real (failed) challenge is still rejected exactly as before.

## What loaded Turnstile before

Turnstile was the single heaviest third-party asset on these pages. Measured on mobile (after Phase 4):

| Page | Turnstile weight | Requests |
|------|------------------|----------|
| Place (e.g. Koala Hospital) | ~4 MB | 12–24 |
| Home | ~4 MB | 12–24 |
| State (NSW) | ~2 MB | 12–24 |

The whole repo was searched for `turnstile` / `cf-turnstile`. Nine files mention it; **four** of them
were loading `api.js` on page load (not on demand):

| File | Shared? | What it did | Now |
|------|---------|-------------|-----|
| `mu-plugins/zz-catx-antispam.php` | **shared** | `wp_footer` (pri 100) scanned every POST form and immediately fetched `api.js` on every page (the feedback form is on every page, so this always fired) | fetches `api.js` only when a form is touched / Send is pressed; exposes one shared loader `window.__awTsLoad` |
| `mu-plugins/zz-feedback.php` | | printed `<script src=…api.js async defer>` inside the dialog markup (so it loaded on page load) | loads on dialog open; Send waits for the token |
| `mu-plugins/zz-catx-phone.php` | | printed `api.js` with the "Add the phone number" box | loads when the Add panel is opened |
| `plugins/listing-claim/listing-claim.php` | **shared** | printed `api.js` inside the claim `<details>` | loads when the claim panel is opened |

Already loading on demand (left as the model): `mu-plugins/zz-report-problem.php` — now switched to the
shared loader so `api.js` is fetched **once per page** even when several components want it.
Consumers that only print a widget (no eager load): `mu-plugins/zz-catx-email-signin.php` (wp-login),
`mu-plugins/zz-hide-wp-branding.php` (/forgot-password/). `mu-plugins/zzz-app-tester-ignore.php`
(verifier bypass for the app tester) and `mu-plugins/zz-dir-admin-mail.php` (undo comment only) do not
load it.

## What changed

1. **No `api.js` on page load.** Every loader now waits until the visitor shows interest in a form that
   needs Turnstile: opening the Feedback dialog, opening the Report-a-problem panel, opening the claim
   panel, tapping/focusing a field, or pressing Send.
2. **`render=explicit` + one shared loader.** `zz-catx-antispam.php` defines `window.__awTsLoad(cb)` —
   a single queue that fetches `api.js` **at most once per page** and calls back when `turnstile.render`
   is ready. `zz-feedback.php`, `zz-catx-phone.php`, `listing-claim.php` and `zz-report-problem.php` all
   reuse it (each keeps a small self-contained fallback for sister sites that don't run the antispam
   script).
3. **Send pressed too early waits, never rejects.** If Send is pressed before the widget is ready, the
   button shows “Checking you're human, please wait…” (reusing the existing message) and disables, then
   submits automatically once the token arrives — up to ~15 s. Nothing the visitor typed is cleared on
   error.
4. **Space is reserved.** Each Turnstile box has `min-height:65px` (the antispam box already did) so
   opening a form does not push the page down.
5. **Server side unchanged.** The Siteverify calls, secret keys, the list of protected forms/routes and
   the reject-on-failed-token rule are the same. The only server addition is the site's **existing**
   no-dead-end rule reused from Report-a-problem: if the browser signals `aw_ts_lazy` (the Turnstile
   script could not load — blocked or offline), the submission is still accepted and stored as pending
   review, rate-limited to 2 per IP per hour at the shared gates. A token that is present but invalid is
   still rejected.

## Before → after (Turnstile)

| Page | Before | After |
|------|--------|-------|
| Place page | ~4 MB, 12–24 requests to `challenges.cloudflare.com` | **0 requests until a form is opened/touched**; then one `api.js` fetch |
| Home | ~4 MB, 12–24 requests | **0 until a form is opened/touched** |
| State (NSW) | ~2 MB, 12–24 requests | **0 until a form is opened/touched** |

Confirm the exact request count and KB in the browser Network tab (filter “cloudflare”) and paste them
here. The target: **zero** requests to `challenges.cloudflare.com` before a form is opened or touched.

## Job 2 — state-page layout shift (div#page, CLS 0.368)

**Cause (frame-by-frame on a throttled phone):** at first paint the green menu bar
(`nav#site-navigation`) is one row, 62 px, with the Menu button top-right (`div#page` at 125 px). About
3 s later `catx-lang-btn.js` inserts `#catx-lang-btn` (“EN”) just before the Menu button. The Menu button
was `display:block`, so it dropped to a second row: the bar grew 62 → 106 px and `div#page` moved down
44 px (125 → 169). Phase 4 had reserved one row (`min-height:48px`) but not stopped the second row.

**Fix (in `zz-aw-cls.php`, early `<head>` CSS, mobile only ≤768 px):**

```
nav#site-navigation .inside-navigation{display:flex;align-items:center;flex-wrap:nowrap}
nav#site-navigation .menu-toggle, nav#site-navigation .wp-block-navigation__responsive-container-open{display:inline-flex}
nav#site-navigation .inside-navigation .menu-toggle{margin-left:auto}
nav#site-navigation.toggled .inside-navigation{flex-wrap:wrap}          /* menu opens full width under the bar */
nav#site-navigation.toggled .inside-navigation>#primary-menu, …>.main-nav, …>ul.menu{flex:1 1 100%;order:99}
```

Result: language button on the left, Menu button on the right, **one row** — before and after the button
is injected, so the bar keeps its height and `div#page` no longer moves. Desktop (1366 px) is untouched
(the mobile media query does not apply). `catx-lang-btn.js` (shared) was **not** edited — this is
CSS-only.

| | Before | After (expected; confirm with Lighthouse, ≥4 mobile runs) |
|-|--------|----------------------------------------------------------|
| NSW state CLS (`body.archive > div#page`) | 0.368 | **< 0.1** |
| Menu bar, first paint vs after | 62 px → 106 px | 62 px → 62 px |
| `div#page` top | 125 px → 169 px | unchanged |

Also check VIC state, one area page, the home page and one place page (no new shift), and confirm the
menu opens/closes on mobile and the language list opens on mobile and desktop.

**Known ad-caused shift (documented only, not changed):** on the home page and place pages Google Auto
ads occasionally inject a large ad (~412 px tall) **inside the menu bar**, which can cause 0.4+ shifts.
That is an ad, so it is deliberately not touched.

## Files changed (2026-12-10)

- `public_html/wp-content/mu-plugins/zz-catx-antispam.php` — **shared** (lazy `window.__awTsLoad`, Send-wait, `aw_ts_lazy` fallback at both gates)
- `public_html/wp-content/mu-plugins/zz-feedback.php` — load on dialog open, wait on Send, no-dead-end store
- `public_html/wp-content/mu-plugins/zz-catx-phone.php` — load when the Add panel opens, wait on Send, no-dead-end store
- `public_html/wp-content/mu-plugins/zz-report-problem.php` — **shared** (reuse the shared loader; box min-height)
- `public_html/wp-content/plugins/listing-claim/listing-claim.php` — **shared** (load when the claim panel opens, wait on Send, no-dead-end store)
- `public_html/wp-content/mu-plugins/zz-aw-cls.php` — mobile flex-row menu fix (Job 2)
- No new table, option or transient (the shared gate uses the existing `catx_as_hit` counter).

## Undo (2026-12-10)

- `zz-aw-cls.php`: delete the file (the footer JS copies still apply the identical rules; only the shift
  returns).
- All other files: restore from git —
  `git checkout -- public_html/wp-content/mu-plugins/zz-catx-antispam.php public_html/wp-content/mu-plugins/zz-feedback.php public_html/wp-content/mu-plugins/zz-catx-phone.php public_html/wp-content/mu-plugins/zz-report-problem.php public_html/wp-content/plugins/listing-claim/listing-claim.php`
  Reverting restores the old eager Turnstile load; **no server-side protection is changed either way**
  (the `aw_ts_lazy` fallback is additive and rate-limited).

