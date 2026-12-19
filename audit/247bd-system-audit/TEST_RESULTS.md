# Test results

## Environment

Windows PowerShell, Asia/Dhaka. Repo baseline `b38e91b` with pre-existing changes. Default PHP 8.2.12 failed Composer platform checking. Reused an available PHP 8.4.27 executable with SQLite and disposable test data. The unit run explicitly selected testing, SQLite memory, array cache/mail/session and synchronous queue. The queue-specific test deliberately selected a database-backed queue on the same isolated database. Playwright used its repo-provided harness to create a fresh SQLite file and local Node/Laravel servers. It kept all writes within disposable local fixtures. The 429 observation occurred on the actual production edge.

| Exact command or check | Result |
| --- | --- |
| `php artisan test --compact` using PATH PHP 8.2.12 | BLOCKED by Composer's PHP >=8.4 platform check. |
| `php artisan test --compact` using PHP 8.4.27 | PASS, 123 tests and 956 assertions in 46.84 s. Includes Auth, SocialAuth, Redirect, Analytics, ClickTrackingFlow, Link API, Staff, Billing, Bio, tracking and settings. |
| `php vendor/bin/pint --test` | FAIL on seven files. InitializePricing, AdvertisingTracking, PricingCatalog, shortener config, plan comparison migration, BillingManagementTest, and LinkApiTest. |
| `composer audit --locked` | FAIL, 15 advisories across seven packages. |
| `composer audit --locked --no-dev --format=json` | FAIL, 14 across six production packages. |
| `npm.cmd audit --json` | FAIL, one moderate package entry for transitive node-forge. |
| `npm.cmd test` under Node 22.23.4 | PASS, 14 files and 88 tests. |
| `npm.cmd run lint` under Node 22.23.4 | PASS, no errors emitted. |
| `npm.cmd run build` under Node 22.23.4 | PASS, includes Nuxt typecheck and production SSR build. Nitro output 9.83 MB and 3.54 MB gzip. These totals describe the built output, not a navigation payload. |
| `npm.cmd run test:bio:e2e` with `BIO_TEST_DEV=1`, PHP 8.4 and local Nginx | One pass, one failure. Concurrent case-insensitive Bio claims passed. Complete journey hit native registration navigation to `/register?` and failed its verification route assertion. |
| `npm.cmd run test:bio:e2e` against the fresh production build, PHP 8.4 and local Nginx | One pass, one failure. Same cold registration behavior and same successful two-process claim test. |
| `php artisan route:list --json` using PHP 8.4 | PASS, 94 route entries. Compared paths against OpenAPI with placeholder normalization. |
| `docker info --format '{{.ServerVersion}}'` | BLOCKED, local Docker daemon socket unavailable. Repository has no configured PHP static-analysis gate. |

The OpenAPI YAML parsed successfully. Its 38 path definitions contain 47 documented methods. All 47 matched a registered method after normalizing placeholder names. The complete route register found 42 versioned route entries missing a matching OpenAPI path.

A local HTTP sweep executed all 47 documented methods against the isolated Laravel process. Requests used empty JSON for write methods and disposable missing resource identifiers. Two public capability/availability routes returned 200, 35 protected routes returned 401, four missing Bio routes returned 404, and six public validation paths returned 422. No 405 or 5xx occurred in this sweep. Positive response payloads, state transitions and permissions were covered by the feature tests and focused browser probes where recorded. Complete positive response schema and deployed API coverage remain open.

## Disposable MariaDB verification

Windows MariaDB 10.4.32 ran on a separate loopback port with newly initialized data directories. These runs exercised clean installation rather than an upgrade from production data.

| Exact Artisan command | Configuration and result |
| --- | --- |
| `php artisan migrate --no-interaction` | Native `mariadb` driver with engine defaults failed at migration `2026_10_31_000000_create_billing_management_tables`, SQL 1067 on `subscriptions.ends_at`. Earlier migrations had applied. |
| `php artisan migrate --no-interaction` | Fresh disposable schemas with `explicit_defaults_for_timestamp=ON` migrated through all 14 migrations using both `mariadb` and `mysql` drivers. Each had 34 tables. |
| `php artisan test --compact --filter 'ClickTrackingFlowTest\|LinkApiTest\|BioPageTest'` | Native `mariadb` driver had 29 passes and one failure with 305 assertions. Short-code collation was `utf8mb4_unicode_ci` and the existing alias case test failed. `mysql` driver over the same MariaDB version had 30 passes and 309 assertions with `ascii_bin` short-code collation. |
| `php artisan migrate:rollback --step=1 --no-interaction` and `php artisan migrate --no-interaction` | Latest migration rolled back and reapplied successfully on both successful installation configurations. Live schema rollback, migration from deployed data and other rollback steps remain untested. |

## Production HTTP and browser evidence

Direct HTTPS requests returned 200 for home, about, features, pricing, resources, contact, FAQ, help, solutions, templates, integrations, signup, sign-in, recovery, reset, callback shell, terms, privacy, sitemap, robots and both feeds. Protected customer/admin UI entry paths returned private app shells. Verify-email without a session redirected to login. API health, plans, site settings, Bio capability, and OpenAPI returned 200. Anonymous account and management API requests returned 401. Allowed CORS preflight returned 204. A known-nonexistent code handed off on the main domain via 302 to the API host, where it returned 404. Later browser checks encountered asset 429s. Sample figures are in [Production readiness](PRODUCTION_READINESS.md).

Mobile Chromium at 390 px loaded the homepage without page errors, broken images or scroll overflow in that sample. Pricing overflow was observed while its stylesheet and other assets were returning 429. Stable-asset reproduction is needed to identify a layout defect. Contact had no canonical tag. The desktop browser retest was interrupted by edge HTTP errors. Retries were restricted to ordinary navigation and then moved to the local environment.

## Workflow verification

| Workflow | Verification |
| --- | --- |
| A. Register, verify, login, logout and login again | API contracts pass on disposable users. Built and dev baseline browser tests fail if the form is clicked before hydration. A readiness-gated local browser follow-up is recorded below. Real inbox delivery blocked on an isolated mailbox. |
| B. Short link lifecycle | Laravel tests cover create, resolve, query/fragment, edit, alias, disable, expiry, delete and cache invalidation. The short-link worker fixture proves real local database queue processing. |
| C. Controlled analytics | Worker fixture compares 3 persisted records/aggregate/link count with 3 API clicks. F03–F05 describe metric and time boundaries. |
| D. QR generation and decoding | PASS for local browser SVG downloads and decoder checks. Physical device scanning pending. |
| E. Bio lifecycle | API tests cover claim, draft, update, immutable revision, publishing, public access, analytics, unpublish and suspension. Original browser journey stopped at registration. |
| F. Moderation | Local API tests cover reporting, privilege gates, short-link disable and Bio suspend/restore. Ordinary short-link moderation status/history incomplete. |
| G. Authorization | Multiple local customer, staff and scoped-token cases passed. Authenticated production role matrix needs dedicated test identities. |
| H. Billing | Local test doubles and signed fixtures verify signatures, idempotency, manual billing, owner receipt scope and plan limits. Real Stripe test credentials, mapped test prices and a staged webhook target are needed for full provider behavior. |
| I. Production routing | Sample front/API/invalid-code routing passed. Production active short-link and Bio destination and real OAuth callback need a scoped read-only fixture or staging synthetic account. |

## Readiness-gated browser follow-up

A separate Playwright Chromium/Edge run used the fresh built Nuxt output, PHP 8.4 and a new disposable database. It waited for Vue attachment before submitting the SSR registration form. The following checks passed.

- All 31 sitemap paths returned HTTP 200 locally, including each feature, audience and resource detail route.
- In a 390 px browser, registered, redeemed a helper-generated signed verification URL, signed in, opened the dashboard, signed out, confirmed old-token access returned 401, and signed in again. Mail transport was not exercised.
- Created an owned link, checked both redirect hops and query/fragment handling, edited the destination, disabled the link (410), re-enabled it (302), deleted it, and checked the final 404. External destinations were verified from the Location header.
- Opened the real short-link workspace and matched the dashboard's 4 clicks and 2 unique visitors against the API and SQLite. Four requests from one browser identity comprised two GETs and one HEAD on the first link, plus one GET on the second. Before draining, four analytics jobs were queued. The worker left raw, lifetime, daily, and daily unique values of 3/3/3/1 and 1/1/1/1.
- Downloaded the short-link SVG from its detail page and the Bio SVG from Share. Rasterized both files in Chromium and decoded them with ZXing. The short code decoded to `http://127.0.0.1:3017/AuditFixture` and resolved to the configured destination. The Bio code decoded to `http://127.0.0.1:3017/@auditbrowser` and opened a 200 page.
- Claimed and published a fixture with Bangla text, verified the visitor-facing page, resolved its outbound link and drained the worker. The Bio API reported one view and one outbound click in Asia/Dhaka and attributed the click to the fixture block. A visitor submitted a report. Staff suspended the page (public page 410), verified the `bio.suspend` audit entry and restored it. Other draft, update and unpublish transitions passed in the Laravel suite.
- Customer route smoke covered 14 signed-in dashboard screens at 390 px. Staff route smoke covered all nine admin screens at 1440 px. Each checked route retained its expected URL, displayed an H1 and showed no document-width overflow at the sampled width. The smoke does not provide a button-by-button accessibility or form audit.

## Reproduction

- Local cold registration: run the shipped Bio Playwright test with the documented harness and a fresh built Nuxt output. Watch for native navigation to `/register?` before the verification route. Compare the flow after waiting for Vue attachment.
- Analytics arithmetic: create two owned links, visit both from one browser on the same date, drain the database queue, and compare daily per-link visitor keys with the dashboard total. Inspect the source if repeating on a separate reporting day.
- Production assets: use paced browser navigation at 390 and 1440 px. Record main-document and asset responses plus edge request IDs for any observed 429s. Correlate with edge logs.

## Remaining coverage

Every endpoint is inventoried. Complete positive response contract replay, full customer/admin control-by-control browser checks, visual/keyboard accessibility, production MariaDB and Redis invariants, provider interaction, device scanning and distributed performance are pending. Checkout/portal tests need a Stripe test-mode account. Mail and social auth need isolated inbox and provider identities. Infrastructure proof needs private read-only monitoring and a staged restore target.
