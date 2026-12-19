# Production readiness

Audit date 26 November 2026, Asia/Dhaka.

| Area | Evidence and status |
| --- | --- |
| Reachability and routing | PASS for sampled HTTP endpoints. Both hostnames returned HTTPS. Plain HTTP returned 301 to HTTPS. Production homepage returned Nuxt HTML, API health and plans returned 200, allowed preflight 204 and protected access 401. A non-existent code traced the main-to-API 302 routing path. Active production link creation, clicking and live queue verification require a staging or authorized synthetic environment. |
| Edge and TLS | Hostinger reported active lifetime certificates, HTTPS redirect enabled, expiration 18 February 2027 for both origins. Hostinger CDN is enabled on the frontend only, in addition to the observed public Cloudflare edge. The server cache setting was off for both in Hostinger. A browser session saw asset 429s. Edge rule attribution and multi-location repeatability are open. |
| Frontend release | Hostinger reports completed Node 22 Nuxt build `01a211a2-e5c0-70ed-bebb-0948410b88a2` on 25 November around 13:38 Dhaka. Archive source, no linked commit. No application server changes were made during the audit. |
| Backend runtime | Hostinger identifies the Laravel API subdomain rooted in API `public/`. Responses show LiteSpeed behind Cloudflare. The Hostinger parent PHP selector reports 8.4.28 and both cron entries explicitly select PHP 8.4. Docker/Nginx examples are separate deployment topologies. |
| Scheduler | PASS for sampled execution. Hostinger readback shows direct PHP 8.4 `schedule:run` every minute. Last output at 14:25 Dhaka included `links:expire` and `queue:monitor database:analytics` completing. The observed interval did not prove daily prune completion. |
| Worker | PARTIAL. Cron calls `queue:work database --queue=analytics,default --stop-when-empty --max-time=50 --timeout=45 --tries=3 -v` every minute. Last worker output was empty. Historical evidence confirms prior processing. Current successful job samples, queue age, failures and production retry-after need read-only database or observability evidence. |
| Database and cache | Laravel migrations establish scoped unique keys, indexed event timestamps and cascades. The primary suite used SQLite. An isolated MariaDB 10.4.32 run surfaced a timestamp-dependent migration failure and case-insensitive short-code collation under the native MariaDB driver. Historical release docs record MariaDB 11.8.9. Current live engine/version, collation, Redis status, locks, orphan/duplicate checks and large query plans need active application-scoped telemetry. See F15 and F16. |
| Backup and recovery | PARTIAL. The prior 3 November release report records a private restore of files and 32 database tables. For the current release, backup schedule, retention, stored version, RPO/RTO, and restore evidence require private read-access or a staged recovery test. |
| Monitoring and logs | Laravel generates request IDs for correlated entries, records dispatch/job failures and includes a health endpoint. Hostinger exposes cron output and the frontend runtime log endpoint. That frontend endpoint returned a limited error/warning sample without establishing where the 429s originated. External alerts, log centralization, error budget, trend of failed jobs and alert routing remain unverified. Workload sampling should cover both queues and failed-job signals. |
| Release safety | CI declares PHP 8.4 and Node 22, runs SQLite and has no built browser or MySQL/MariaDB job. Runtime current source parity, online migration safety, zero-downtime deploy, storage lifecycle, rollback and database restore need acceptance evidence. |

### Measurements

Single Dhaka workstation sample. Curl measured homepage TTFB 2.41 s and 24,167 bytes uncompressed, pricing 2.50 s and 41,375 bytes, API plans 0.238 s and 8,359 bytes, API health 0.900 s and 1,833 bytes, and auth/me 0.236 s and 30 bytes. Dashboard and admin shell TTFB were about 0.56 s and 0.54 s. A mobile Edge browser recorded homepage navigation response start at 1.15 s, pricing at 0.61 s and contact at 0.27 s before throttling interfered. These figures are point observations. Signed-in UI timing, production Bio Web Vitals, server query timing, redirect cache hit rate, p95/p99 and queue latency are unverified.

### Source and scope

See [tests](TEST_RESULTS.md) and the [previous release-readiness report](../../docs/RELEASE-READINESS-2026-11-03.md). Current public surfaces [247.bd](https://247.bd/) and [API health](https://api.247.bd/up).
