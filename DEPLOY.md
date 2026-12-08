# DEPLOY.md

**Developers (Trae, Tezza) never deploy and never touch the server.** You push to `main`. The server admin (the australiaweb.net admin assistant) deploys from GitHub.

## Flow
1. Develop in Trae, `php -l` every PHP file you changed, commit with a clear message, push to `main`.
2. Tell the admin the commit id.
3. The admin:
   1. Reads the diff and checks it against `docs/PROTECTED.md` (AdSense, ads.txt, noindex rules, secrets). Anything that touches those is rejected.
   2. **Takes a backup** of every live file that will change into `/root/bk/aw-deploy-<date>/` and writes an `UNDO.sh` that restores them exactly. Database changes get a table dump first.
   3. Copies the changed files to the live `public_html/`, filling in the `{{...}}` placeholders from the admin's private list, keeping file owner/permissions.
   4. Clears page caches, runs smoke checks (home, a state page, a place page, a world page, /places/, sitemap, robots.txt, ads.txt, AdSense script present, no PHP errors, memory use).
   5. Reports the result. If anything is wrong: `bash /root/bk/aw-deploy-<date>/UNDO.sh`.
4. Heavy jobs on the main server are avoided from 1:30am to 3:10am Melbourne time.

## Rules
- New database tables or option changes must be written as idempotent code (check-then-create) inside the plugin, and listed in the commit message so the admin can back them up and undo them.
- Never add secrets to the repo. Secrets live in the server's `wp-config.php`, WordPress options, and `private/` files, all outside git.
- Do not edit the live site's files by hand or through the WordPress admin editor. Git is the source of truth. If the live server is ahead of git, the admin will tell you and refresh the snapshot first.
- Because ~25 files are shared with sister sites, a change to a shared file may need to be rolled out to those sites too. Say so in the commit message.
