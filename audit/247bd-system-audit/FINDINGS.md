# 247.bd findings

Audit date 26 November 2026, Asia/Dhaka. Severity applies to the evidence stated. A repository finding does not establish deployment of the same code.

## F01 · P1 · OAuth client credential in Git history

**FAIL**, repository history. The staged deletion and ignore rule leave a Google OAuth client credential JSON in reachable commit `b38e91b`. A developer or system with access to that history could have retained the credential. Current credential validity and rotation are blocked on provider evidence. Expected outcome is a fresh credential held only in the approved secret store. Rotate and revoke at Google, review exposure and clone scope, then coordinate history cleanup. Verify production OAuth with the replacement, verify revocation in the provider console, and scan all refs and release artifacts without printing values.

## F02 · P2 · Dependency audit and formatting checks fail

**FAIL**, local gates. `composer audit --locked` returned 15 advisories across seven package families and the production-only lockfile returned 14 across six families. `npm audit --json` resolved one moderate package entry for `node-forge` via Nuxt/Nitro/listhen. Pint flagged seven files. The lockfiles and formatting differ from the current gates in `.github/workflows/ci.yml`. Backend CI fails on advisory output before its tests run, and Pint fails independently. Application reachability and deployed package parity remain unverified. Update compatible packages, triage each advisory by runtime exposure, and fix formatting in a dedicated change. Verify clean lockfile installs, both audits, Pint, tests, and deploy package provenance.

## F03 · P2 · Dashboard overstates unique visitors

**FAIL**, source and fixture arithmetic. `DashboardController::__invoke` sums `link_daily_stats.unique_clicks` as `unique_visitors`. `AnalyticsService::forUser` and `forLink` also sum daily counts across the selected period. `RecordLinkClick` deduplicates per link, visitor hash, and day. One visitor using two links on one day contributes two to the dashboard. Returning on another day contributes again. The UI label implies deduplication across the displayed scope. This can misstate campaign reach. Label the existing metric precisely, or design a privacy-reviewed scope-wide approximate count with a new metric version. Verify with one browser across links and days and reconcile API and UI.

## F04 · P2 · Short-link reporting uses UTC calendar days

**FAIL** against the requested Asia/Dhaka dashboard date semantics. `config/app.php` fixes UTC, `RecordLinkClick::handle` derives its date from the captured timestamp, and `AnalyticsService` and `DashboardController` use the application day/month. Bio uses an explicit Dhaka calendar. A redirect at 00:30 Dhaka is attributed to the previous UTC date, moving traffic out of the expected day and sometimes month. Keep raw timestamps in UTC, define one reporting-calendar policy for hashing, aggregation, series, and boundaries, and document what can be rebuilt from retained events. Verify fixtures at 17:59:59 and 18:00:00 UTC and across month/year rollover.

## F05 · P2 · Short-link totals include HEAD and automated traffic

**FAIL** if shown as visitor clicks. Laravel registers GET and HEAD for `/{shortCode}`. `RedirectController` calls `RedirectService::resolve` for both and the service dispatches an event for every resolved request. `RecordLinkClick` may label some user agents as bots, but still increments counters. Link checks and previews can inflate dashboard clicks. Define eligible counting semantics, exclude HEAD and identifiable previews from the human-like metric, and keep redirect request volume if required. Test GET, HEAD, bot/preview, unavailable links, repeat requests, and duplicate job delivery.

## F06 · P2 · Ordinary short-link moderation has no durable action history or report triage

**FAIL**, source. `AdminController::disable` changes `is_active`, invalidates cache, and writes a warning log. It has no database audit entry or reason. `AdminController::reports` lists reports, and the route table exposes no report assignment/status mutation or administrator short-link restore action. Reports can stay open after action, and operators cannot reconstruct the decision from the admin audit page. Add explicit authorized resolution, assignment, reason, and audited restore workflows. Verify allowed and denied roles, database history, refresh, and redirect/cache transitions.

## F07 · P2 · API specification omits shipped APIs

**FAIL**, route-to-spec comparison. The production OpenAPI file is reachable and the repository spec omits billing, management, public settings, feeds, and social flows present in `routes/api.php`. Several documented paths use a different parameter name from runtime. Integrators cannot rely on the spec as the definitive contract. Publish the missing API contracts with clear private/public scopes and generate a route/method coverage check. Validate the spec, run examples on disposable data, and bind the published spec to deployment provenance.

## F08 · P2 · Production static assets returned 429 during browser navigation

**FAIL** for the observed session. A mobile browser received HTTP 200 HTML on pricing and contact while several same-origin hashed JavaScript, CSS, and payload requests returned 429. Subsequent navigation hit browser HTTP load errors. Earlier direct GETs returned 200. The response evidence establishes asset throttling from this test location. Cloudflare/Hostinger rule identity and prevalence are unverified. Affected pages can render incomplete or fail hydration. Inspect edge events for the time window, resolve asset classification or thresholds, and verify a paced cold mobile and desktop journey from multiple networks.

## F09 · P2 · Production frontend archive lacks a Git commit association

**FAIL**, deployment traceability. The latest Hostinger frontend build completed from an archive and has no linked commit or Git auto-deployment. The working tree contains extensive edits and untracked files relative to `b38e91b`. There is no verified byte-for-byte mapping from the current source tree to the active frontend and backend artifacts. This hinders release review and coordinated rollback. Record a commit, lockfile digests, build ID, migration versions, and deploy artifact hashes for both apps. Verify provenance during a staged deployment and rollback rehearsal.

## F10 · P3 · Contact canonical link is missing

**FAIL**, production HTML and source. `frontend/app/pages/contact.vue` sets a title and description directly and skips the canonical/OG helper. A rendered contact page returned 200 with a title and no canonical tag. This weakens URL consolidation and social metadata. Use the shared SEO helper and test SSR HTML for exactly one absolute production canonical and corresponding OG URL.

## F11 · P2 · Browser suite is outside CI and registration can race hydration

**FAIL** on both dev-mode and fresh production-build Playwright runs. The first journey clicked an SSR-rendered register form before its handler took effect and navigated to `/register?`. The separate two-process username claim test passed. A readiness-gated browser run passed account creation through sign-out and sign-in again. The current CI runs Vitest and build without Playwright. Registration and subsequent Bio/moderation regressions can evade the release gate. Make readiness observable, prevent premature native submits, and gate CI on the built SSR browser journey. Verify cold and warm navigation, slow CPU/network, and the real registration API request.

## F12 · P2 · Redirect destination screening lacks a private-address policy

**FAIL** against the requested destination policy, source only. `SafeHttpUrl` checks HTTP(S), host syntax and embedded credentials. `ConfiguredUrlSafetyProvider` uses an operator denylist and one configured short host. It has no built-in class-based check for loopback, private, or link-local destinations. `RedirectService` directs the visitor browser to the stored URL. Impacts include links to inappropriate local destinations and inconsistent policy between creation and resolution. Define one destination policy, apply it consistently to create/update and legacy redirect behavior, then exercise permitted and disallowed categories in defensive validation tests.

## F13 · P2 · Auth bearer token is accessible to same-origin JavaScript

**FAIL** against strong session isolation, source design. `useAuth.ts` creates the session cookie in browser code and `useApi.ts` reads it to create an Authorization header. Nuxt also supports loading advertising/tag-manager scripts on eligible routes. The browser token is accessible to code executing in the application origin. No token exposure incident was observed. Isolate authentication in a same-origin backend-for-frontend or use an HttpOnly session with CSRF controls and limit third-party script scope on private routes. Verify expiry, logout, role revocation, cookie flags, and script isolation.

## F14 · P2 · Release pipeline lacks current operational acceptance proof

**FAIL**, evidence coverage. Hostinger showed a configured every-minute worker and successful scheduler output, but the latest worker output was empty. The connector surfaced no scoped database read, backlog or recovery proof. CI also uses SQLite and has no deployed-environment smoke, MySQL/MariaDB job, or backup restore validation. Prior release evidence establishes earlier recovery and job processing. Present release operational readiness is blocked on present-day read-only telemetry and a staging acceptance run. Add a private synthetic journey with measurable worker, scheduler and backup signals. Verify recent successful events, bounded queue age, failed-job counts, and a restore to an isolated target.

## F15 · P2 · Billing migration depends on database timestamp settings

**FAIL** on MariaDB 10.4.32 with its observed default setting and PASS with explicit timestamp defaults enabled. Migration `2026_10_31_000000_create_billing_management_tables.php` creates required timestamp columns `starts_at` and `ends_at` without explicit defaults. The default-settings run stopped with SQL 1067 on `ends_at` after creating the earlier `plans` table. A clean isolated run with `explicit_defaults_for_timestamp=ON` applied all migrations. A restore or environment bootstrap using the former setting can leave a partially applied migration. Declare and check the supported database settings or use portable required date-time columns with an explicit UTC policy. Verify clean install, failed partial migration handling, and restore on the supported production engine/configuration.

## F16 · P2 · Native MariaDB connection changes short-code case sensitivity

**FAIL** on fresh MariaDB 10.4.32 using Laravel's `mariadb` driver and a case-insensitive default collation. Migration `2026_09_19_102940_create_url_shortener_tables.php` only requests `ascii_bin` when Laravel reports the `mysql` driver. The sampled `mariadb` install used `utf8mb4_unicode_ci` for short codes. The existing alias case test returned 422 on the second differently cased alias where it expected 201. The `mysql` driver against the same database version used `ascii_bin` and passed the alias case test. The native driver can break documented case distinction and creates a mismatch between application cache keys and database equality. Set the intended collation for all supported drivers in fresh and existing schemas after verifying deployed collation and migration safety. Check both codes resolve independently, and confirm behavior with cache cold and warm.
