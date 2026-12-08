# Scheduled jobs that feed this site (all run on the server, none are in git)
Times are server time (UTC on the box; Melbourne is UTC+11 in summer). The admin owns these. Developers must not assume they can add cron jobs; ask the admin.

| Job | When | What it does |
|---|---|---|
| WordPress cron | every 5 min (`wp-cron.php`, run as the site user, low priority) | `DISABLE_WP_CRON` is true so only this runs scheduled WordPress tasks |
| AusStay feed rebuild | 05:30 and 17:30 | Rebuilds `private/aw-as-feed.sqlite` from AusStay's database |
| Real-URL translation refresh | 01:00, 07:00, 19:00 + 03:20 | Rebuilds the `/<lang>/` translated page files (`private/i18n`) |
| Free machine-translation lane | every 15 min | Translates queued pages (australiaweb.net, ausstay.app, localaus.xyz) |
| World places import | hourly | Adds overseas places from OpenStreetMap (weekly refresh) |
| Area wiki refresh | daily 17:20 | Refreshes `area_wiki` text from free sources |
| Thin-page re-score | daily 19:40 | Re-scores thin listings (`zz-rx-rich`) |
| Page warm | 01:15, 05:15, 09:15, 21:15 (+ build 20:30) | Visits key pages so the cache is warm |
| Cache prune / Cloudflare purge | 10:00 daily / every 5 min | Cleans page cache, purges changed URLs at Cloudflare |
| Listen charts | nightly + hourly | Builds `aw-static/` audio and chart pages |
| Backups | nightly (separate jobs) | Backups to a second server; do not rely on git for data |

Rule: no heavy jobs on the main server between 1:30am and 3:10am Melbourne time.
