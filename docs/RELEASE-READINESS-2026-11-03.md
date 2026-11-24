# 247URL release readiness — 3 November 2026

## Six requested tasks

| Task | Result |
| --- | --- |
| Real signup/email/verification/login | PASS: actual signup 201 in 824ms; email from support@247.bd arrived in Gmail Inbox; the delivered signed link verified the account; verified HTTP login 200 in 337ms. |
| Live moderation journey | PASS: report 201; staff inspection/list 200; suspended page/outbound 410; restore left page unpublished (404); two audit entries; deliberate republish returned 200. |
| Physical-device testing | PASS by owner confirmation in this chat: Android Chrome and iPhone Safari. Checked text/avatar, no horizontal scrolling, links/return, sharing and Bio Page editor Edit/Preview. Device/browser versions were not supplied. |
| Dependency security review | COMPLETE: deployed Composer audit clean; npm has no moderate/high/critical findings. One upstream low build-only advisory appears as seven inherited package findings; reachability/mitigations documented separately. |
| Backup restoration rehearsal | PASS: a fresh backup restored into private files and rr1103_ MariaDB tables; all 32 tables' row counts matched, 9,691 files and 60 storage files passed hash/CRC checks; environment restored privately. Shadow SQL tables removed. Live data was not overwritten. |
| Release housekeeping | COMPLETE: current docs/checklist reconciled; stale Git auto-deploy removed and verified absent; versioned source package/manifest retained locally. No Git commit or push, respecting the original instruction. |

## Supported release and checks

Frontend Nuxt 4.6.4/Vue 3, Node 22; backend Laravel 12/PHP 8.4.27/MariaDB. Hostinger build 01a1a11e-b364-738c-818d-53b214d7428d completed in 46.8 seconds. PHP Sodium enabled. Existing account data, environment secrets and authentication architecture preserved.

104 backend tests / 782 assertions pass on PHP 8.4.27. 43 frontend tests, TypeScript, ESLint and production build pass. The frontend remains running locally at http://127.0.0.1:3017, using isolated SQLite and PHP 8.4.27 for its test backend.

Final live checks: verified login, short-link creation, frontend/API redirects, preserved destination/incoming queries, case-sensitive aliases, QR SVG, public view ingestion, bio outbound redirects, owner analytics API, and no-store/noindex headers for a case-variant login path. Public profile and raw/encoded @ social image paths returned 200 after the framework update. Login and registration forms rendered in Chrome. Normal queue processing confirmed 2 views and 1 click, with zero pending analytics jobs and zero failed jobs. Final fixture cleanup completed: the test account/profile/avatar/report/audit rows were removed; frontend and API public profile requests return 404, while homepage/API health remain 200. Temporary moderator credentials and owner tokens were revoked, the temporary short link was deleted, and all temporary cron jobs were removed.

## Backups and rollback

Private server directory: /home/u246888667/domains/247.bd/bio-release-20261103-r1/backup/release-readiness. database.sql, api.zip and restored-api contain sensitive production data/credentials and must remain private. No backup data was downloaded to this workspace. Checksums and sanitized results are under output/release-readiness-20261103.

Database backup SHA-256: 8732962849bd012b75bd52cafd0885bb9b594d20c579c632b73ecb308262ae52.
API archive SHA-256: dc8ba1401f96dc89e7b225274cbfa596a7064a36e79007d03ca814e6032e6368.

Original vendor is retained as vendor-before-security alongside composer-before-security.json/.lock. Roll back code/dependencies as a matching set, refresh caches and restart workers; keep PHP 8.4 and Sodium. Frontend previous builds/source packages are retained. For a feature withdrawal set BIO_PAGES_ENABLED=false and rebuild config. Do not drop bio tables or restore a database over new user data as a routine rollback; take a fresh backup and scope any data recovery deliberately.

## Git and future deployments

The old automatic deployment pointed to trtayebee089/url-shortner, codex/superadmin-billing. It was removed without altering live files. hPanel's deployment status confirms gitAutoDeployment=null. Direct source deployment is the current release mechanism. The prior settings are recorded in output/release-readiness-20261103/git-auto-deploy-before.json; do not re-enable that old source. The owner can review the local changes and deliberately commit/push a complete release later, then reconnect automatic deployment to that matching branch.

## Evidence

- docs/release-backend-tests.txt
- docs/release-frontend-tests.txt, release-types.txt, release-frontend-lint.txt, release-frontend-build.txt
- docs/release-composer-audit-after.json, release-npm-audit-after.json
- docs/DEPENDENCY-SECURITY-REVIEW-2026-11-03.md
- output/release-readiness-20261103/{signup-inbox-results,moderation-results,physical-device-results,restore-results,backend-security-results,final-regression-results}.json
- output/release-readiness-20261103/live-profile.png and live-og.png

Physical-device results are owner attestation; they are not represented as agent-controlled or emulated physical tests. Email was delivered to an isolated plus-alias in the owner's Gmail; no other person was contacted. The test moderator was deleted and its token revoked immediately after moderation. The shortener regression fixture was removed in finally.

Source review package: output/release-readiness-20261103/review-source-20261103.zip, with source-manifest.json and source-package.json alongside it. This package excludes dependencies/build output, credentials, databases, nested archives and production backups. It is a review/source-recovery artifact, not a ready-to-upload replacement for the mixed Node/PHP web root. Use the documented separate frontend/backend deployment procedures.
