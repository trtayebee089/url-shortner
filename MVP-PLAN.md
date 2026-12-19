# 247.bd — Link-in-bio MVP implementation plan

Implementation status, 3 November 2026: all five MVP milestones are implemented and the six follow-up release checks have been completed. See [current release readiness](docs/RELEASE-READINESS-2026-11-03.md) for evidence and residual dependency notes; the audit/stack descriptions below record the initial planning baseline.
Date: 3 November 2026  
Status: Original planning baseline. Local implementation and validation are now recorded in [the delivery report](docs/BIO-DELIVERY-REPORT.md); no deployment performed.

## 1. What to build first

Build the core Linktree experience on the existing Nuxt + Laravel application: a user claims `247.bd/@username`, adds their profile and links, chooses a design, publishes, shares a QR code, and sees visits and clicks.

Start with a free beta for Bangladesh-based creators, freelancers, and small Facebook/WhatsApp businesses. Keep the shortener available as a separate tool. Use 247.bd as the product name in the new experience, with original visual assets and copy. Replicate the useful workflow rather than the entire competitor catalogue.

**First development milestone:** a verified user can publish a page containing a name, bio, and three links; another person can open it on mobile and follow those links. Build this complete flow before expanding the editor.

The supplied [Audit report.md](<Audit report.md>) is the product research input. This plan narrows its MVP and checks its architectural assumptions against the local source. Linktree's [public product page](https://linktr.ee/) also confirms the central create/customize → share URL/QR → analyze workflow. Competitor prices and payment eligibility are not dependencies of this plan.

## 2. What the repository changes about the audit

| Finding from source inspection | Consequence for the plan |
| --- | --- |
| Nuxt 3/Vue frontend and Laravel 12 backend are present, along with social auth, short links, rate limits, QR and queued analytics. | Extend this application; no rewrite. Source presence does not prove production configuration or runtime health. |
| `backend/routes/api.php` already exposes billing, management, moderation and staff APIs; billing migrations and `StripeBillingService` exist. | Reuse the existing account and administration foundation. Do not estimate billing as a new module or assume turning Stripe on is sufficient for launch. |
| Analytics use `link_clicks`, `link_daily_stats`, `link_daily_visitors` and `RecordLinkClick`; there is no generic `analytics_events` module to extend as suggested in the audit. | Add page-specific analytics with explicit attribution and reuse suitable hashing, queue and aggregation patterns. |
| `Plan.features` is seeded as a list of display strings. | It is not an authorization system. If paid bio features are added later, introduce validated entitlement keys separately. |
| Nginx examples and `frontend/app/server/middleware/short-code-redirect.ts` handle short-code routing. | Verify bio routes through both supported hosting paths. Preserve case-sensitive existing short URLs. |
| `QrCodeService` accepts a URL and currently generates SVG. | Reuse it for profile QR. PNG is an additional export, not something already verified. |
| The contact page still contains `support@example.com` and `abuse@example.com`; abuse records currently target links. | Obtain monitored contacts and extend reporting/moderation to bio pages before public beta. |

The production dashboard, live database, workers, SMTP, storage and deployed host routing have not been tested for this plan. Phase 0 resolves these uncertainties in staging.

## 3. Scope decisions for the first release

These are recommended defaults so implementation can begin without waiting for every future product decision.

| Area | MVP decision and acceptance boundary |
| --- | --- |
| URL and ownership | One page per account at `247.bd/@username`. Lowercase ASCII username, 3–30 characters, letters/numbers with internal hyphens or underscores; case-insensitive unique index and reserved names. Username stays fixed in beta; support can handle exceptional changes later. |
| Profile | Display name up to 60 characters, bio up to 160, avatar with initials fallback. Bangla text works in profile, titles and buttons from day one. |
| Content | Link buttons, section headings, short plain-text blocks, and a social-icon row. Create/edit/delete, visibility toggle, drag reorder and keyboard move-up/down. Maximum 50 content blocks and 10 social links per page for beta. |
| Local usefulness | Facebook, Messenger, Instagram, TikTok, YouTube, WhatsApp and website links. WhatsApp helper converts a validated international number into an HTTPS `wa.me` link. Other providers remain normal links. |
| URL detection | Suggest an icon/title for recognized URLs; user confirms. No account connection, automatic scraping, external metadata fetch or iframe required. |
| Editor | Desktop settings beside a live phone preview; mobile Edit/Preview tabs. Content and Appearance sections, saved draft indicator, explicit Save draft, Publish/Update and Unpublish. |
| Appearance | Four polished themes, accessible color overrides, three bundled font choices including Bangla support, three button shapes, solid or gradient backgrounds. Persistent 247.bd footer. |
| Onboarding | Three steps: claim username → add profile and links → choose theme and publish. Skippable avatar/socials. Existing users enter from a new Bio Page dashboard item. Checklist derives from saved content and publication state. |
| Sharing | Copy public URL, native share where supported, profile QR SVG download, default SEO title/description, canonical URL and a branded OG image with name/avatar. |
| Analytics | Views, approximate daily unique visitors, outbound clicks, engagement rate, top links, referrer/device breakdown and 7/30-day ranges. Country only when trusted geo data is configured. Empty states and last-updated indicator. |
| Operations | Page abuse report, staff suspension and restore, audit log, upload limits, public rate limits, feature flag and tested shortener regressions. |
| Commercial release | Free bio beta. Preserve existing shortener subscriptions and billing behavior; do not advertise paid bio capabilities until implemented and tested. |

**Deferred from the audit's MVP:** 8–12 themes, six-step onboarding, universal embeds, full design undo/redo, custom PNG QR exports and working Pro checkout as a bio-beta prerequisite. These increase scope without proving whether users can publish and share a useful page.

**Also deferred:** custom domains/subdomains, collections, scheduling, animations, audience forms, pixels/GTM, OAuth feeds, email integrations, local subscription payments, products/orders/payouts, AI, MCP, teams, wallet passes, and a fully translated Bangla dashboard. Local payments should be the first monetization investigation after beta; selling requires a separate product plan.

## 4. User experience and screens

1. **Dashboard:** existing short-link workspace plus a Bio Page card showing draft/published state, public URL, Edit, Share and recent totals.
2. **Setup:** claim username with availability feedback, then profile/links, then theme. Account verification remains required for owner APIs and publishing.
3. **Editor:** profile section, social links, ordered content cards, appearance controls and live preview using the same renderer as the public page. Warn before leaving with unsaved edits.
4. **Share:** copy URL, QR download and an instruction to add the URL to Instagram/Facebook/TikTok bios.
5. **Insights:** date range, views, visitors, clicks, engagement, top buttons and traffic sources. Explain approximate uniqueness and delayed processing.
6. **Public page:** avatar, name, bio, socials, headings/text/buttons, 247.bd footer and Report page. No dashboard chrome. Clear unavailable state for unpublished or suspended pages.

The live preview is private and never records public analytics. Publishing requires at least one valid outbound link; the three-link checklist is a suggestion, not a publishing gate.

## 5. Architecture and data contracts

### Rendering, routing and draft isolation

- Laravel owns page permissions, validation, drafts, publication and moderation. Nuxt server-renders published pages with a dedicated public layout.
- Add an explicit `/@username` route and `/@username/out/{blockKey}` click route before any general short-code fallback. Test actual route matching on Nginx and the managed Node fallback; do not depend only on development routing.
- Save a validated, versioned draft document on `bio_pages`. Publish creates an immutable revision and atomically switches `published_revision_id`. The public API returns only that revision, never draft data or owner fields.
- Include an expected draft version on writes; reject stale saves with 409 rather than overwriting another tab. Publish is idempotent for the same draft version.
- Snapshot profile, theme settings, block order, visibility and destinations together. Editing a draft destination must not change the published page or its outbound redirect until Update is pressed.
- Keep HTML responses revalidated for beta. Cache published JSON by page/revision with bounded TTL; invalidate username lookup, negative lookup and public content on publish, unpublish, suspension and restore. Click endpoints check current publication/moderation state independently of stale HTML.

### Proposed minimum schema

| Table/change | Purpose and key constraints |
| --- | --- |
| `bio_pages` | Unique `user_id`, unique normalized `username`, draft document JSON with schema version, draft version, published revision pointer, suspended status/reason, timestamps. Owner deletion/account disable must make the public page unavailable. |
| `bio_page_revisions` | Page ID, revision number, immutable published document JSON, published timestamp. Stable UUID keys identify blocks across revisions; deleted block keys are never reused. Composite unique page/revision. |
| `bio_page_events` | Unique server event UUID, page ID, revision ID, optional block key, event type, occurrence time, daily visitor hash and bounded context. Raw retention defaults to 30 days. No raw IP or full referrer URL. |
| `bio_page_daily_stats` | Unique page/date and aggregate views/clicks; block aggregates in a companion table keyed by page/block/date. No summing link-wide counts to infer page clicks. |
| `bio_page_daily_visitors` | Atomic page/date/hash uniqueness and flags for visited/clicked, supporting approximate daily visitors and engaged visitors. Prune with raw-event retention. |
| `abuse_reports` extension | Nullable page reference alongside existing link references; validate exactly one supported target. Existing link reports keep working. |

Theme presets start as versioned application configuration rather than a new editable theme database. Checklist progress is derived; only optional dismissal state needs persistence. No empty integration, product, domain or order tables in MVP.

### API outline

All paths below are proposed under `/api/v1`, unless stated otherwise.

| Surface | Proposed operations |
| --- | --- |
| Owner page | `GET/POST /bio-page`, `PATCH /bio-page` for validated draft with expected version |
| Publication | `POST /bio-page/publish`, `POST /bio-page/unpublish` |
| Setup and assets | `GET /bio-usernames/{username}/availability`, `POST/DELETE /bio-page/avatar`, `GET /bio-page/qr` |
| Analytics | `GET /bio-page/analytics?from=...&to=...` with bounded ranges |
| Published content | `GET /public/bio-pages/{username}`; published fields only |
| Views | `POST /public/bio-pages/{username}/views`; bounded payload and rate limits |
| Outbound navigation | Public main-host `GET /@username/out/{blockKey}` forwards to a Laravel-owned validated redirect action |
| Moderation | Extend existing abuse-report and staff moderation APIs for page report/suspend/restore |

Use current Sanctum, active-account, verified-account and staff-permission patterns. Do not let an existing links-only API token edit bio pages; use account management authorization initially and reserve explicit bio scopes for a later API release.

### Redirects and analytics: reuse without incorrect attribution

The audit proposes sending every bio button through an ordinary short URL. That alone cannot distinguish a click from a bio page from the same short link shared elsewhere, and sharing mutable link records also breaks draft isolation.

For MVP, use a dedicated bio outbound endpoint. Resolve the block from the current published revision; never accept a destination supplied by the visitor. Reuse/extract the existing URL validation, safe redirect behavior, daily keyed hashing and queue patterns, then dispatch a page/block event. Keep ordinary short-link analytics separate. Linking to an existing short URL is allowed as a normal destination, but its own click must not be added a second time to bio totals.

- One browser beacon after the public page mounts records a view; SSR fetching and owner preview do not record views. Ignore HEAD requests and known bots where practical.
- The outbound request records one click; no duplicate client-side click beacon. Include social-icon outbound actions in totals and top links with clear labels.
- Queue retries deduplicate by event UUID in the same transaction as aggregates. This does not pretend to eliminate bot traffic or deliberate repeat visits.
- **Engagement rate:** approximate daily visitors who viewed and clicked divided by approximate daily visitors who viewed, using the same page/date/hash boundary. Across a range, label this as visitor-days rather than globally unique people. Show total clicks separately; total clicks/views can exceed 100% and must not be mislabeled conversion.
- Store event times in UTC; group dashboard days consistently in Asia/Dhaka. Reuse trusted proxy policy and keyed daily hashing, hashing before dispatch. Do not trust IP/country fields in the browser payload.
- Queue failure must not block navigation. Display delayed analytics honestly; verify either supervised workers or the documented database-queue cron plus scheduler on the actual host.

## 6. Implementation backlog and delivery sequence

Estimate: **24–35 focused developer days**, approximately **5–7 working weeks for one full-time developer**, assuming the existing app runs and staging access is available. This is a planning estimate including integration/QA, not a delivery commitment; hosting repairs or scope additions require re-estimation.

| Phase / ticket | Work and dependency | Completion evidence | Estimate |
| --- | --- | --- | --- |
| 0 / BIO-01 | Establish staging baseline, run existing checks, inspect actual edge routing, queue, mail and storage. Confirm monitored support/abuse addresses and capture mobile editor/public-page wireframes. | Baseline failures documented; test accounts work; hosting route map and wireframes recorded. | 2–3 days |
| 1 / BIO-02 | Add page/revision schema, owner policy, username validation and collision handling. Depends on BIO-01. | Concurrent claims have one winner; another owner cannot read or write draft; stale saves return 409. | 2–3 days |
| 1 / BIO-03 | Minimal editor, shared renderer, SSR public route, publish/unpublish and outbound endpoint with destination validation. Depends on BIO-02. | Verified user publishes name/bio/three links; incognito visitor follows them; draft edits remain private; existing short codes still resolve. | 3–4 days |
| 2 / BIO-04 | Complete block/social editing, reorder with keyboard support, version conflict UI and mobile layout. Depends on BIO-03. | Reload restores draft; Save/Publish states clear; order/visibility match public revision. | 3–4 days |
| 2 / BIO-05 | Avatar pipeline, four themes and accessible appearance controls. Depends on BIO-03; finalize with BIO-04. | Validated image renders in preview/public page; theme parity and Bangla text checked on mobile. | 3–4 days |
| 3 / BIO-06 | Three-step setup, checklist, dashboard card and share/QR interface. Depends on BIO-04/05. | New and existing users finish setup; copied URL and scanned QR open the correct page. | 2–3 days |
| 3 / BIO-07 | Page events, idempotent aggregation, insights and retention job. Depends on BIO-03; integrate with BIO-06. | Controlled page visits/clicks produce expected page/block totals after worker processing; short-link traffic remains separate. | 3–4 days |
| 4 / BIO-08 | Metadata, OG image, sitemap rules, reporting/moderation, cache invalidation and public error states. Depends on BIO-05/07. | Social preview works; report reaches staff; suspension/unpublish revoke content and outbound actions. | 3–5 days |
| 4 / BIO-09 | Full staging journey, regression/security/accessibility checks, measured mobile performance, beta feedback and release runbook. Depends on all above. | Launch checklist passes; controlled beta release and recovery procedure documented. | 3–5 days |

**Start with BIO-01 → BIO-02 → BIO-03.** Do not implement integrations or paid plans before this first publish-and-open milestone works end to end.

## 7. Quality and release gates

### Functional and security checks

- Test registration/verification → setup → save → publish → incognito view → click → processed analytics → update → unpublish. Repeat as an existing shortener user and on mobile.
- Test cross-account access, invalid token abilities, duplicate username claims, encoded/uppercase username routes, stale drafts, empty drafts, deleted blocks and unsupported document versions.
- Validate only HTTP/HTTPS destinations through the current URL/blocklist rules. Reject JavaScript/data URLs, control characters and unsafe payloads. Render text as text; no arbitrary HTML, CSS, JavaScript or remote embed execution.
- Avatars: JPEG/PNG/WebP only, maximum 2 MB, bounded dimensions, decode/re-encode and strip metadata, random storage names; no SVG uploads or server-side fetch of arbitrary image URLs. Configure storage and CSP for the chosen asset origin.
- Limit public ingestion/reporting, cap documents and blocks, and provide staff suspension with audit history. Suspended owners/pages cannot bypass controls by publishing again.
- Exercise cache warm/cold paths, first publication after cached 404, rapid update/unpublish, account disable, avatar replacement and OG refresh. Anonymous responses must never contain a draft or account token.
- Test queue retries, duplicate delivery, unavailable worker, daily rollover and analytics pruning. Monitor failed jobs/queue age and do not report unprocessed events as current totals.
- Regression-test custom aliases, query preservation, disabled/expired redirects, QR, auth, existing billing and staff permissions. Run the existing backend and frontend checks; this planning task has not run them.

### UX and performance targets

- Works at 360 px width with no horizontal scroll, keyboard-operable controls, visible focus, useful labels, readable Bangla and sufficient contrast across preset themes.
- Target mobile LCP ≤2.5 seconds and CLS ≤0.1 on representative published pages under a documented throttled 4G test. Record cold/warm results; the audit's undefined “under one second” is not a release promise.
- Public HTML includes title/bio/buttons without client JavaScript. Drafts, owner screens and unavailable pages are not indexed. OG URLs are absolute and revision-versioned; images must be publicly accessible without auth.
- Target 4 of 5 pilot users publishing without help within five minutes after account verification. Observe failures and fix the flow before adding features.

### Rollout and recovery

1. Ship additive migrations and compatible backend changes first, then the feature-flagged frontend. Back up and rehearse migrations against a staging copy; do not run production seeders.
2. Enable for internal accounts, then invite 10–20 pilot users. Check publishing failures, public availability, queue processing, reports and support feedback daily during the pilot.
3. Open the free beta after release gates pass and monitored support/abuse contacts, mail, backups and workers are confirmed.
4. Recovery: disable bio publishing/access with the feature flag and return a controlled unavailable page; roll back application artifacts without dropping populated tables. Keep existing shortener routes operational. Document who handles reports and production recovery.

## 8. After beta: expand based on evidence

Track setup started, first published, first share action and returning editor activity. Initial hypotheses: at least 60% of verified users who start setup publish within 24 hours, and at least 30% of publishing pilot users return to edit or inspect results within 14 days. Record denominators and sample size; these are product targets, not current performance claims.

Prioritize the next release from observed demand:

1. **Business growth:** local BDT subscription checkout using one approved merchant provider, explicit bio entitlements, branding removal and premium designs. Verify provider onboarding, payment confirmation, expiry and refunds before advertising checkout.
2. **Distribution:** custom domains with proven hosting/TLS support, then safe allow-listed YouTube/Spotify embeds and link scheduling/collections.
3. **Audience:** opt-in contact capture, consent/export/deletion and one mailing integration; add advertising pixels only with defined privacy/consent behavior.
4. **Commerce and automation:** selling, payouts, platform OAuth, AI and teams as independently scoped projects.

Before BIO-01 closes, record the actual staging/deployment route, working support/abuse addresses, avatar storage choice and owner of beta feedback. The URL, free-beta scope, fixed beta username and 247.bd naming above are recommendations to implement unless product direction changes.
