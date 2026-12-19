# 247.bd production audit

**Overall readiness is partial.** The public site and API were reachable on 26 November 2026. Local tests verified core short-link CRUD, redirect behavior, persisted click processing, permissions, Bio revision controls and billing foundations. Current production worker throughput, signed-in journeys, vendor callbacks, and recovery need further evidence before approving a broader release.

| Severity | Verified findings |
| --- | ---: |
| P0 | 0 |
| P1 | 1 |
| P2 | 14 |
| P3 | 1 |

The highest priority is the Google OAuth client credential in reachable Git history. Its current validity remains unverified. Other findings include inaccurate short-link visitor labels, UTC day boundaries, asset 429s during mobile navigation, a cold registration failure, and two database compatibility failures on an isolated MariaDB setup. Asset throttling was observed from one network. Edge rule attribution and deployed database parity are open.

Production TLS, HTTP-to-HTTPS redirects, Nuxt SSR, Laravel API health, public pricing/feeds, CORS, anonymous authorization denial, and a sampled scheduler run were verified. The 123-test Laravel suite and 88-test Vitest suite passed on their primary configurations. A local browser run reconciled four short-link requests from the database queue to the dashboard, decoded both QR formats, and verified Bio moderation. The baseline browser suite reproduced the registration timing failure and verified the concurrent Bio username claim.

Start by rotating and revoking the historical credential, investigating the asset rate-limit window, fixing cold registration readiness, and restoring traceable release gates. Follow with the click metric and timezone changes, then verify recent production queue activity with redacted database evidence.

Authenticated production customer and staff actions, live OAuth callbacks and inbox delivery, actual Stripe sandbox checkout, production database invariants and recent restores remain blocked or unverified. This audit used a working tree with pre-existing modifications and a separately observed archive deployment. Evidence is scoped to what each environment demonstrated.

[Feature inventory](FEATURE_INVENTORY.md) · [Findings](FINDINGS.md) · [Analytics](ANALYTICS_AUDIT.md) · [Security](SECURITY_AUDIT.md) · [Production readiness](PRODUCTION_READINESS.md) · [Test results](TEST_RESULTS.md) · [Remediation plan](REMEDIATION_PLAN.md)
