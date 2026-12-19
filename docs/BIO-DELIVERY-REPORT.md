# 247URL Link-in-Bio MVP — local delivery report

> Historical pre-deployment report. Its local-only statements describe the initial delivery. The MVP has since been deployed and verified; see [current release readiness](RELEASE-READINESS-2026-11-03.md) for the authoritative current status.

Date: 3 November 2026. All implementation changes remain local on the existing `main` checkout. No commit, push, deployment, production migration, production seeder, secret change or live hosting mutation was performed.

## Executive summary

The free Link-in-Bio beta is implemented in the existing Laravel/Nuxt application. A verified user can claim a username, edit a Bangla/English profile with links/socials, choose a theme, preview, save a versioned draft, publish, share/download QR, collect real queued views/clicks, inspect insights, republish and unpublish. Visitors can report profiles; permitted staff can inspect published content, suspend/restore and review audit history. The existing shortener remains available independently.

This is locally verified software for review, with explicit release checks below. Production behavior of the new module has not been claimed or tested by deploying it. The beta is disabled by default.

## Features implemented

- One account-owned page with a fixed, normalized, database-unique beta username and availability feedback.
- Three-step setup with actual saved-content/publication checklist; optional avatar/socials and three suggested links.
- Profile, social profiles and link/heading/text/social-row blocks, visibility, deletion confirmation, drag reorder and keyboard move controls.
- Split desktop editor and mobile Edit/Preview views, shared public renderer, save indicators, optimistic version conflicts and unsaved-navigation warnings.
- Four original themes; colors, solid/gradient backgrounds, button shapes, three bundled font choices and validated text contrast.
- Safe raster avatar upload/re-encoding, draft isolation, immutable revisions and idempotent publish; unpublish and suspension cannot be bypassed through stale snapshots.
- Server-rendered `/@username`, privacy-filtered public JSON, safe outbound actions, page metadata and actual branded PNG social images using the profile name/avatar, including Bengali glyphs.
- Copy/share with fallback, canonical profile QR SVG download, dashboard card and separate 7/30-day bio insights.
- Views, approximate visitor-days, clicks, engagement, daily series, top actions, referrers/devices, trusted optional country data, processing timestamps and empty/error states.
- Public reports with duplicate suppression; staff inspection, suspension, restoration to unpublished and moderation history.
- Server-controlled feature flag and shared `support@247.bd` support/abuse inbox as supplied by the owner.

No paid bio features, custom domains, external embeds, selling, teams, AI or integration catalogue were added.

## Backend changes

New application files:

```text
backend/app/Models/BioPage.php
backend/app/Models/BioPageRevision.php
backend/app/Policies/BioPagePolicy.php
backend/app/Services/BioDocument.php
backend/app/Services/BioPages.php
backend/app/Services/BioAnalytics.php
backend/app/Jobs/RecordBioEvent.php
backend/app/Http/Controllers/Api/V1/BioPageController.php
backend/app/Http/Controllers/Api/V1/BioPublicController.php
backend/app/Http/Controllers/Api/V1/BioAvatarController.php
backend/app/Http/Controllers/Api/V1/BioModerationController.php
backend/app/Console/Commands/PruneBioAnalytics.php
backend/config/bio.php
backend/database/migrations/2026_11_03_000000_create_bio_pages.php
backend/tests/Feature/BioPageTest.php
backend/tests/bio-e2e-helper.php
```

Extended existing files: `AbuseReportController`, `AdminController`, `AbuseReport`, `AppServiceProvider`, API/web/console routes, `backend/.env.example`, `backend/Dockerfile` and `backend/public/openapi.yaml`. The existing direct browser Bearer-token flow was preserved; outdated HTTP-only BFF wording in the architecture/OpenAPI documentation was corrected to match the source. Existing dirty billing/staff work was preserved; the list above is this implementation's scope, not a claim that every dirty file was authored in this task.

## Frontend changes

New files:

```text
frontend/app/components/BioDashboardCard.vue
frontend/app/components/BioEditorFields.vue
frontend/app/components/BioModerationPanel.vue
frontend/app/components/BioRenderer.vue
frontend/app/components/BioSocialIcon.vue
frontend/app/composables/useBioCapability.ts
frontend/app/types/bio.ts
frontend/app/utils/bio.ts
frontend/app/pages/dashboard/bio.vue
frontend/app/pages/dashboard/bio-insights.vue
frontend/app/pages/bio-public.vue
frontend/app/server/middleware/bio-outbound.ts
frontend/app/server/middleware/bio-og.ts
frontend/app/server/utils/bioOg.ts
frontend/app/server/assets/bio-fonts/{latin.woff,bengali.woff,LICENSE.txt}
frontend/tests/BioPage.spec.ts
frontend/e2e/bio.spec.ts
frontend/playwright.config.ts
frontend/scripts/bio-e2e-server.mjs
```

Extended existing files: dashboard sidebar/overview, staff moderation screen, contact page, server security headers, Nuxt config, package manifest/lock, frontend environment example, `.gitignore` and Vitest config. New dependencies provide bundled Inter/Lora/Noto Sans Bengali fonts, server-only Satori/resvg and Playwright. Satori's vulnerable upstream fflate pin is constrained to patched compatible 0.7.x through a scoped override and exercised by real OG generation.

Documentation/config changes: README, architecture, API/security guides, new `BIO_PAGE.md`, this report/checklist/evidence, OpenAPI, both Nginx examples and persistent backend storage in Compose.

## Database and API delivery

One additive migration creates seven bio tables (pages, revisions, UUID registry, events, daily totals, daily visitors, block totals) and extends abuse reports. It was applied to isolated SQLite databases in automated tests; production/MySQL data was not touched.

`BIO_PAGE.md` documents the complete document format and API contracts. Owner endpoints cover read/claim/save/publish/unpublish/avatar/QR/analytics. Public endpoints cover capability discovery, username availability, published content, view intake and generated avatar assets. Staff endpoints cover list/inspect/history/moderation; existing reports accept page targets. The OpenAPI YAML now includes these surfaces and parses successfully with unique operation IDs.

New frontend routes are `/dashboard/bio`, `/dashboard/bio-insights` and `/@username`. Server middleware handles `/@username/out/{blockKey}` and `/@username/og.png`. Laravel owns the final outbound response.

## Routing and analytics behavior

Both Nginx examples explicitly route `/@` ahead of the constrained short-code fallback. Actual Nginx testing discovered and corrected an existing unquoted `{3,64}` regex quantifier in both examples. The managed Node path performs an explicit API-host handoff without changing ordinary short codes. The tested edge path preserves case-sensitive aliases and destination query strings.

Public output always comes from a published revision. Every outbound action checks the current account/publication/moderation state and resolves a visible action from that revision. No destination query parameter is trusted. Confirmed platform suggestions can add a title/icon without fetching the target. Public outbound requests skip sessions/cookie middleware just like ordinary short redirects.

Bio analytics have separate tables and event attribution. Daily keyed hashes are created before queueing; no raw IP or full referrer URL is persisted. Unique event IDs and aggregate transactions prevent retry double counting. Views exclude SSR/private previews/owners/HEAD/known bots, and duplicate beacons are briefly suppressed. Engagement uses daily visitors with both a view and click, not clicks divided by views. Date ranges label approximate uniqueness as visitor-days.

## Queue, scheduler and storage

Jobs use the existing `analytics` queue. `bio:prune` runs at 02:45 Asia/Dhaka and preserves daily/block totals. The existing worker and scheduler remain separate.

Read-only Hostinger checks confirmed the API document root, PHP 8.3.36/GD configuration, private disk directory, and existing every-minute worker/scheduler crons. The worker command includes `--queue=analytics,default`. This confirms configured infrastructure, not actual processing of new bio events in production.

Avatars use the Laravel local disk under persistent `storage/app/private/bio-avatars`, with constrained generated-asset routes. No public storage symlink is required. Files from prior published revisions are intentionally retained. Compose shares backend storage and includes GD/WebP support; the production guide requires retaining/backing up the real Laravel storage directory across releases. The actual Hostinger filesystem write/restore and WebP runtime tests remain release checks.

## Security controls

Ownership and account-management token ability checks; active/verified accounts; database username constraints; row locks and version conflicts; validated immutable publication; retired UUIDs; typed/size-bounded plain-text documents; URL/blocklist checks; no arbitrary HTML, fetches or redirects; raster decoding/re-encoding and path validation; dedicated analytics secret; named rate limits; report deduplication; staff permissions/audit logs; public response filtering; no-store public HTML and authoritative state checks before cached data; and a server-controlled beta withdrawal flag.

The new named limiter buckets were verified during a simultaneous-claim test after numeric throttles were found to interfere with email-verification limits. Existing short-link reporting response behavior was preserved.

## Confirmed validation results

| Check | Result and evidence |
| --- | --- |
| Backend feature/regression suite | 102 passed (774 assertions); latest output in `bio-full-backend.txt`. Includes existing auth, links, aliases, query preservation, disabled/expired links, QR, analytics, billing and staff tests. |
| Backend formatting | Pint passed (`bio-pint.txt`). |
| Frontend tests | 38 passed across 8 files (`bio-frontend-tests.txt`). |
| TypeScript | Passed (`bio-types.txt`). |
| ESLint | Passed (`bio-lint.txt`). |
| Production build | Passed (`bio-build.txt`); Nuxt/Nitro node-server build. |
| Playwright | Two comprehensive tests passed (`bio-e2e.txt`, machine-readable `frontend/test-results/bio-report.json`). |
| OpenAPI | YAML parsed successfully; 38 paths and unique operation IDs. |
| Diff whitespace | `git diff --check` passed. |

Baseline results initially had 87 backend passes/two failures, 31 frontend passes, and passing formatting/types/lint/build. A stale local Laravel configuration cache caused the baseline backend failures; clearing the local generated cache restored the expected test environment. No unrelated business logic was changed to suppress those failures.

The full browser journey covers real registration, signed email verification with local log mail, login, username availability/claim, Bangla profile, three links, social action, raster avatar, persisted drafts, an actual stale-version conflict/reload, theme selection, publishing, clipboard sharing, QR download, incognito SSR, avatar/PNG OG generation, outbound redirects, explicit database-queue drain, insights, draft isolation, republishing, responsive checks, reporting, staff inspection/suspension/history/restoration, unpublish, unavailable actions, and ordinary short-link regression. The second test sends competing case-variant claims to two independent PHP processes and verifies exactly one 201 and one 409.

The Nginx-enabled run syntax-checked and executed an adapted copy of `deploy/nginx/local.conf` with local ports/upstreams. It exercised actual browser SSR/avatar loading plus outbound precedence, login, dashboard noindex, case-sensitive short links and query preservation. Both Nginx and managed Node paths ran against the built Nuxt server; production TLS/FPM and Hostinger edge deployment were not changed or live-tested. The portable test Nginx binary came from the [official Nginx download page](https://nginx.org/en/download.html).

## Browser and performance evidence

Screenshots in `frontend/test-results/` show public pages and editor views at 360, 390, 768, 1024 and 1440 px. Automated overflow assertions passed at all five widths. Bengali public text, editor preview and generated OG image were visually inspected; an OG font-family collision found during visual QA was fixed before delivery.

The latest measured mobile result is recorded as `BIO_MOBILE_PERFORMANCE` in `bio-e2e.txt`. The final Nginx-enabled run measured **LCP 1.116 seconds and CLS 0.000626**, within the requested 2.5 s / 0.1 targets. Conditions: Chromium, cold browser context, 390×844, 150 ms configured latency, 1.6 Mbps download, 750 Kbps upload and 4× CPU slowdown against the local built server. These are lab measurements, not production field data or a throughput guarantee.

The browser test asserts no uncaught page errors on the owner journey. Public SSR HTML contains profile/button content without client JavaScript. Real queue processing is exercised rather than substituted analytics numbers. OS-temporary test databases and ignored artifacts are separate from real user data. Test servers are stopped by the harness.

## Release checks and remaining limitations

1. Rehearse migrations/concurrent publishing on staging MySQL 8. Local database tests and multi-process race tests used SQLite.
2. Re-run backend checks using the supported PHP 8.3+ runtime. Local PATH currently selects PHP 8.2.12 with existing vendor dependencies; Hostinger was read-only-confirmed to use PHP 8.3.36. Local Node is 24.14; some existing tool dependencies warn that the Node 24 line requires 24.15+. Use an appropriate supported LTS runtime for release builds.
3. Run Linux `npm ci`/build for native resvg; do not deploy Windows `.output`. Verify production TLS, `/@` edge routing, exact origins/CSP, persistent writable storage, WebP support, backups/restore and actual new-job processing after a future authorized deployment.
4. Production SMTP delivery, real-device/network metrics and a pilot-user usability study were not performed. The support/abuse address is owner-supplied; no external email was sent by this implementation task.
5. `npm audit --omit=dev` reports **18 moderate and 2 low**, no high/critical findings, in the remaining frontend dependency tree. The introduced Satori/fflate finding was fixed. Broader Nuxt/build-tool advisories need separate dependency remediation; no forced/major framework upgrade was applied under this feature task.
6. Historical/orphan avatars are retained to preserve revisions; there is no automatic storage cleanup. Monitor/back up storage. No PNG QR export or deferred product features were added.
7. Enable `BIO_PAGES_ENABLED` only after those environment checks. No live database migrations or beta enablement have been performed.

## Review and optional Git commands

The checkout already contained substantial uncommitted billing/staff changes. Do not use `git add .` without reviewing them. The following are commands for the owner to run; none of the commit/push commands were executed:

```powershell
Set-Location 'D:\00-SCRAPE-PROJECTS\00-247-URL-SHORTENER'
git status --short
git diff --stat
git diff --check
git diff -- backend/routes/api.php backend/routes/web.php frontend/nuxt.config.ts
git ls-files --others --exclude-standard
git switch -c codex/link-in-bio-mvp
```

Stage new feature files explicitly:

```powershell
git add -- BIO_PAGE.md docs/BIO-DELIVERY-REPORT.md docs/BIO-IMPLEMENTATION-CHECKLIST.md
git add -- backend/config/bio.php backend/database/migrations/2026_11_03_000000_create_bio_pages.php
git add -- backend/app/Models/BioPage.php backend/app/Models/BioPageRevision.php backend/app/Policies/BioPagePolicy.php
git add -- 'backend/app/Services/Bio*.php' backend/app/Jobs/RecordBioEvent.php backend/app/Console/Commands/PruneBioAnalytics.php
git add -- 'backend/app/Http/Controllers/Api/V1/Bio*.php' backend/tests/Feature/BioPageTest.php backend/tests/bio-e2e-helper.php
git add -- 'frontend/app/components/Bio*.vue' frontend/app/composables/useBioCapability.ts frontend/app/types/bio.ts frontend/app/utils/bio.ts
git add -- frontend/app/pages/bio-public.vue frontend/app/pages/dashboard/bio.vue frontend/app/pages/dashboard/bio-insights.vue
git add -- frontend/app/server/middleware/bio-outbound.ts frontend/app/server/middleware/bio-og.ts frontend/app/server/utils/bioOg.ts frontend/app/server/assets/bio-fonts
git add -- frontend/tests/BioPage.spec.ts frontend/e2e/bio.spec.ts frontend/playwright.config.ts frontend/scripts/bio-e2e-server.mjs
```

Review and selectively stage the tracked integration/documentation changes. Several are shared with earlier work, so choose the required hunks:

```powershell
git add -p -- README.md ARCHITECTURE.md API.md SECURITY.md docker-compose.yml
git add -p -- backend/.env.example backend/Dockerfile backend/public/openapi.yaml backend/routes/api.php backend/routes/web.php backend/routes/console.php
git add -p -- backend/app/Http/Controllers/Api/V1/AbuseReportController.php backend/app/Http/Controllers/Api/V1/AdminController.php backend/app/Models/AbuseReport.php backend/app/Providers/AppServiceProvider.php
git add -p -- deploy/nginx/local.conf deploy/nginx/production.conf.example
git add -p -- frontend/.env.example frontend/.gitignore frontend/nuxt.config.ts frontend/package.json frontend/package-lock.json frontend/vitest.config.ts
git add -p -- frontend/app/components/DashboardSidebar.vue frontend/app/pages/dashboard/index.vue frontend/app/pages/contact.vue frontend/app/server/middleware/security.ts
```

The pre-existing, currently untracked `frontend/app/pages/admin/moderation.vue` also has the bio panel integration. Review that file and its prior staff dependencies before explicitly staging it. The implementation reuses existing `AdminDialog`, staff permission/admin layout utilities and prior billing/staff routes; include those prior changes in the same release or ensure they are already present in the target branch. The feature should not be cherry-picked while omitting those dependencies.

After reviewing/staging all intended dependencies:

```powershell
git diff --cached --check
git diff --cached --stat
git diff --cached
git commit -m "Add free Link-in-Bio beta with publishing and analytics"
git push -u origin codex/link-in-bio-mvp
```

No `.env`, OAuth credential JSON, private keys or ignored `frontend/test-results/bio-env.json` should be staged. Raw validation logs are available locally under `docs/bio-*.txt`; stage them only if the repository's evidence policy calls for it.
