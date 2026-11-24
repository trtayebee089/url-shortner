# Bio MVP implementation and release checklist

Updated 3 November 2026. Current evidence: [release readiness](RELEASE-READINESS-2026-11-03.md).

## Milestone 1 — Foundation
- [x] Database tables and additive migration applied on Hostinger MariaDB.
- [x] Normalized unique usernames and ownership/authorization enforcement.
- [x] Versioned draft document API and conflicting-write handling.
- [x] Automated authorization/claim-race tests; MariaDB shadow migration/unique-constraint preflight.

## Milestone 2 — Working product
- [x] Profile/avatar editor, blocks, social links and themes.
- [x] Live preview, draft save, publish, republish and unpublish.
- [x] Draft isolation, immutable published revisions and suspension guards.

## Milestone 3 — Public experience
- [x] Public /@username and mobile layouts.
- [x] QR, copy/share, attributed outbound redirects and query preservation.
- [x] Server-rendered metadata and actual PNG social previews with Bengali glyphs.
- [x] Raw and encoded @ image routing on Hostinger verified.

## Milestone 4 — Analytics and operations
- [x] Real views/clicks and database queue processing verified in production.
- [x] Owner analytics API/dashboard implemented and tested.
- [x] Public report, staff inspection, suspension, restoration and audit history tested live on isolated fixtures.
- [x] Permanent worker/scheduler configured with absolute PHP 8.4 and Artisan paths.

## Milestone 5 — Release readiness
- [x] 104 backend tests / 782 assertions pass on supported PHP 8.4.27.
- [x] 43 frontend tests, TypeScript, ESLint and production build pass.
- [x] Earlier full browser journey/shortener regressions and final live routing regressions pass.
- [x] Actual Gmail delivery, real verification link and verified HTTP login tested.
- [x] Android Chrome and iPhone Safari checks passed, confirmed by the owner in chat.
- [x] Dependency security review/remediation completed; residual unpatched build-only low advisory documented.
- [x] Fresh database/code/storage/environment backup restored into an isolated copy and verified.
- [x] Deployment, rollback, source packaging and current documentation reconciled.
- [x] Stale Git auto-deployment disabled; no Git commit or push performed.

The original local evidence remains in docs/bio-*.txt. The new evidence is in docs/release-*.txt/json and output/release-readiness-20261103. Physical-device results are owner attestation, not automated/emulated tests. See the current report for exact scope and the upstream low-severity advisory.
