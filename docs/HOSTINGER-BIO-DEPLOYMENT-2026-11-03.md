# Hostinger bio deployment — 3 November 2026

Current runtime, dependency updates and Git auto-deployment state: [release-readiness report](RELEASE-READINESS-2026-11-03.md). Earlier paragraphs below record the deployment at that stage.
User authorized running locally and deploying to Hostinger. Git commit/push remains unused.

- Local built application running at http://127.0.0.1:3017 with isolated SQLite, private random test keys and log mail.
- Live targets confirmed: 247.bd Node frontend; api.247.bd Laravel under public_html/api/public.
- Release staged privately outside public_html at /home/u246888667/domains/247.bd/bio-release-20261103-r1.
- Backend payload: 22 allowlisted files, hashes, CLI-only runner and Composer executable. No environment or credentials included.
- Prepare command scheduled temporarily to back up database, changed code, environment and storage; test PHP/GD/WebP and real migration in disposable prefixed shadow tables. Production application code and feature flag are unchanged during preparation.
- Frontend source staged without dependencies, build output, tests, secrets or environment files for a native Linux Node 22 build.

Deployment status: COMPLETE — live, verified and temporary test data removed.

## Server preflight confirmed
PHP 8.3.36, MariaDB 11.8.9, WebP round trip, source parsing, disposable shadow migration and generated normalized-username uniqueness passed. Database/environment/storage/code backups created privately. Temporary prepare cron removed. Backend install cron scheduled; schema migration runs before source replacement and the beta stays disabled. A complete API archive is also taken before frontend publication.

## Runtime correction
The additive production migration succeeded. Composer regeneration exposed that the existing installed dependency set requires PHP >=8.4, although the old deployment was running 8.3 without a generated platform check. API service was temporarily affected. The 247.bd parent PHP selector (inherited by api.247.bd) was moved to PHP 8.4.27; API health returned 200 after restoring the existing installed autoload mappings and rebuilding configuration/routes. Existing installed dev-provider mappings were retained to match the deployed vendor tree; no packages were added. Worker and scheduler cron commands now explicitly use /opt/alt/php84/usr/bin/php. Database/storage/environment/code backups remain private.

Frontend Linux build started: 01a1a07e-ea9c-723d-9e9b-1d902f9553ff. No Git commit or push used.

## Frontend publication and beta flag
Linux Node 22 build 01a1a07e-ea9c-723d-9e9b-1d902f9553ff completed successfully in 1m33s. Existing API directory survived publication and /up returned 200. /contact uses support@247.bd with no placeholder email. Beta enabled via the CLI-only release runner and Laravel configuration rebuilt; /api/v1/bio-capabilities returns enabled=true. Missing public profiles return the controlled SSR 404 state. Temporary install/enable crons removed. Live owner/public/queue smoke verification is in progress.

Existing Git auto-deployment remains enabled on codex/superadmin-billing (the previous source). This release was deployed directly from the local source package without committing or pushing; pushing/redeploying older Git source may replace it. Update that branch deliberately before using Git redeployment.

## Final frontend release

Build 01a1a089-2e57-7187-98a4-32c4568cdc42 completed in 1m21s. Hostinger encodes the @ marker for image requests; the frontend now normalizes that marker without decoding encoded path separators. The internal Nuxt error route is excluded from short-link redirects. Both /@username/og.png and /%40username/og.png return PNG 200. The generated image was visually checked: avatar, Latin title and Bengali bio render correctly.

Local verification after routing changes: 41 frontend tests passed, TypeScript and lint passed, production build passed. Both local application ports 3017/8017 are listening; homepage responds 200.

## Live smoke verification

An isolated disposable deployment account exercised the actual Laravel owner API: username claim, versioned draft save, PNG avatar upload/re-encoding, publish and SVG QR. Its public page rendered in Chrome with the uploaded avatar. Redirect chain verified main site -> API -> intended external destination, without following the external destination. Main site, API health, and bio capability all return 200; beta capability is enabled. Social preview image returns image/png 200 for raw and encoded @ paths. Support contact is support@247.bd.

Owner API smoke used a temporary scoped token, revoked immediately. No email was sent. SMTP delivery and a real user's browser login were not tested.

## Backup and rollback

Private backups are under /home/u246888667/domains/247.bd/bio-release-20261103-r1/backup, outside public_html. They include database snapshot, original environment, changed code, storage, and api-complete.zip. Keep these files private. For a feature rollback, first set BIO_PAGES_ENABLED=false and rebuild Laravel configuration; restore matching frontend/backend code if needed. Preserve current database/storage and take another backup before restoration. The schema migration is additive; do not drop bio tables containing user data as a routine rollback. Retain PHP 8.4 for the installed dependency set.

Do not rerun old billing/staff shell scripts unchanged: their /usr/bin/php path may select an incompatible runtime. Use /opt/alt/php84/usr/bin/php for this site's Laravel commands.

## Queue and scheduler verified

The managed cron did not execute the shell-prefixed `cd ... && php artisan ...` commands. Replacing them with direct absolute PHP and Artisan paths fixed processing. All 30 queued analytics jobs completed, including four bio test events. The isolated profile summary showed 3 views, 1 click, 2 visitor-days, 50% engagement, zero pending analytics jobs and zero failed jobs. Existing short-link analytics jobs also drained successfully. Scheduler output confirms links:expire and queue:monitor completed.

Permanent cron jobs (every minute):

- b4meYXSM42: `/opt/alt/php84/usr/bin/php /home/u246888667/domains/247.bd/public_html/api/artisan queue:work database --queue=analytics,default --stop-when-empty --max-time=50 --timeout=45 --tries=3 -v`
- YMHs843gDk: `/opt/alt/php84/usr/bin/php /home/u246888667/domains/247.bd/public_html/api/artisan schedule:run`

Temporary diagnostic and cleanup crons removed. The guarded cleanup confirmed removal of the isolated account, page and avatar. Both public frontend/API profile requests return 404 after cleanup; main homepage remains 200. No deployment test account or active token remains.
