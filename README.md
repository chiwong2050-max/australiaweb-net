# australiaweb.net (code only)

Australia Web (https://australiaweb.net) is a visitor guide to what is worth seeing in every Australian state and territory, plus a "world" section with places in other countries. It earns through Google AdSense (approved) and a few affiliate links, so changes here must be careful.

## What kind of site is it?
It is **WordPress 7.2 on PHP 8.3** (GeneratePress theme, no child theme) with a very large layer of **custom must-use plugins** (`wp-content/mu-plugins/`) and four small custom plugins. It is **not** a standalone PHP app. There is no build step, no composer, no npm.

Third-party plugins (Rank Math SEO, Directorist, GTranslate, Autoptimize, Cache Enabler, Redis Object Cache, Wordfence, etc.) are **not** in this repo. See `docs/PLUGINS.md`.

Scale: about 630,000 published places (`aw_place` posts), 154,000 areas, 204 states/regions, plus pages, events and gems. Hosted on one Hestia/nginx/PHP-FPM server with MariaDB, Redis (object cache) and Cloudflare in front.

## What is in this repo
This repo is a **snapshot of the code only**. It mirrors the live document root so a file path here equals the live path under `public_html/`.

| Path | What it is |
|---|---|
| `public_html/wp-content/mu-plugins/` | ~140 custom must-use plugins: home page + map, place template, world/country pages, events, trip list, SEO, robots, sitemaps, translations, speed, sign-in, claim/owner listings, AusStay stays feed, affiliate blocks, anti-spam. Files named `zz-catx-*`, `000-catx-*` and some `zz-*` are **shared copies used on many sister sites** (see "Shared files"). |
| `public_html/wp-content/plugins/aw-places/` | Registers the `aw_place` post type and the `aw_state`, `aw_area`, `aw_type` taxonomies (URLs under `/places/...`). |
| `public_html/wp-content/plugins/listing-claim/` | Shared "claim this listing" verification plugin. |
| `public_html/wp-content/plugins/localaus-footer/`, `localaus-hardening/` | Footer and hardening add-ons. |
| `public_html/*.js`, `og-card.php`, `wx.php`, `wx.js` | Front-end helpers at the site root (share buttons, local-first welcome, Aussie Loo link, OG card image, weather proxy). |
| `public_html/local-first/` | Per-country JSON used by the "local-first" welcome. |
| `public_html/claim-voice/` | Audio snippets used by the claim page. |
| `public_html/ads.txt`, `llms.txt`, `.htaccess` | Public root files. **ads.txt is protected.** |
| `public_html/wp-config.example.php`, `.user.ini.example`, `wp-content/mu-plugins/ausweb-indexnow.key.example` | Placeholder versions of files that hold secrets on the server. |
| `docs/` | `ARCHITECTURE.md` (how pages are built), `CRON.md` (scheduled jobs), `PLUGINS.md` (installed third-party plugins), `PROTECTED.md` (do-not-touch list). |

## What is deliberately NOT here
Database, uploads/media, caches, logs, backups, generated audio/chart pages (`aw-static/`), WordPress core, third-party plugins and themes, `wp-config.php`, any key/token/password file, and the per-site `private/` folder (translation files, AusStay SQLite feed, JSON config).

Server IP addresses in code are replaced by placeholders such as `{{MAIN_SERVER_IP}}` and `{{OVH2_ORIGIN_IP}}`. **Do not change or remove these.** The server admin fills them in when deploying.

## Local development
You do not need the live data. Install a plain WordPress 7.x with GeneratePress, copy `public_html/wp-content/mu-plugins` and the four plugins in, copy `wp-config.example.php` and fill in LOCAL values. Many features read data from tables and files that only exist on the live server (`aw_wiki`, `aw_geo`, `private/i18n/`, the AusStay SQLite file); they are written to hide quietly when that data is missing, so the site still loads. Test with PHP lint (`php -l`) and a local WP.

## Deploy
See `DEPLOY.md`. In short: push to `main` on GitHub, the server admin deploys it with a backup first and an UNDO script.
