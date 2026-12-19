# 247 BD pricing and comparison — 6 November 2026

Live: https://247.bd/pricing. Superadmin controls: https://247.bd/admin/plans.

## Product behavior

- Starter is free, Pro is USD 9/month and Premium is USD 19/month. The former Free and Business records were renamed, retaining IDs 1 and 3; Pro retains ID 2. The default plan retains its internal `free` slug. Only monthly offers are displayed; no annual discount or trial is invented.
- The page follows the visual structure reviewed at https://linktr.ee/s/pricing: neutral background, three rounded plan cards, highlighted Pro, pill buttons, detailed grouped comparison, FAQ and final signup section. 247 BD branding, copy, feature availability and prices are used.
- The comparison contains 16 capabilities across four groups. Shipped tools include bio pages, usernames, link/social blocks, short links/aliases, themes, draft/live preview/publish, QR sharing, page/link analytics and the short-link API.
- Branding removal, bio-page custom domains, email collection, social scheduling, digital products and AI tools are not implemented. Included future capabilities display UPCOMING. Excluded entries display a dash. The page clearly states that planned features are unavailable and have no promised release date.
- All existing available core capabilities remain represented across plans, matching current access. This release edits the public catalog and existing link limits; it does not introduce new entitlement enforcement or remove customer access.
- Superadmin can change prices, description, currency, visibility, order and link limits; add/remove/reorder comparison features; edit row labels, group, value and inclusion. Capability keys align rows across plans. The first available and upcoming included rows appear on the cards.
- Availability is derived on the server from PricingCatalog. Unknown custom keys remain UPCOMING. A client cannot promote an unimplemented feature by submitting an available status. Changing labels does not ship a feature.
- Existing management permission checks, auditing and free-default safeguards remain in place. Archived/private plans are omitted from public pricing. Existing subscription amounts remain recorded independently of catalog prices.
- Stripe remains disabled. Paid buttons lead to contact while checkout is unavailable; no free trial or working purchase flow is advertised. Existing Stripe mappings would be cleared when incompatible with the initialized price. No payment settings or credentials were changed.

## Verification

- 84 frontend tests in 13 suites pass; ESLint passes; Nuxt typecheck and production build pass. Existing Tailwind nesting warning and seven inherited low-severity dependency findings remain unchanged.
- 35 backend tests / 297 assertions pass across billing management, staff access and link APIs. New coverage checks price initialization, stable IDs/limits, subscription amount preservation, public feature status, malicious status input, duplicate/invalid keys, authorization, admin editing and comparison rendering.
- Production Node 22 build 01a1b004-1659-72d8-b41f-c743989df98d completed in 53.9 seconds.
- Live API returns Starter 0 / Pro 900 / Premium 1900 in USD cents and 16 comparison rows per plan. Live SSR HTML includes the requested prices and UPCOMING badges.
- Owner Google sign-in and superadmin Plans page verified in Chrome TR profile. Saved Pro feature label as 'Your personal bio page', verified it in public API and SSR HTML, then restored 'Personal bio page' through the same form. Both saves succeeded. An audit entry is expected for each save. Pro remains 900 cents.
- Desktop pricing and comparison screenshots saved. Local and live 390px responsive checks show stacked cards and a contained 342px comparison scroll region for a 670px table; the document body is 385px wide. Browser extension overlays affect the root scrollWidth, so no root-overflow metric is claimed. No live pricing browser error logs were observed.
- Unauthenticated JSON requests to management/plans and management/overview return 401. API health returns 200. The private CLI release helper returns 404 via its public URL.

## Deployment and recovery

Only six backend files were installed: Plan model, PricingCatalog service, InitializePricing command, BillingController, ManagementController, and an additive nullable JSON-column migration. Installed SHA-256 hashes were read back by the private CLI installer. It captured the prior plan rows and changed source files before installation and verified the full subscription-table digest remained unchanged.

Private backup: `/home/u246888667/domains/247.bd/pricing-release-20261106`, outside public_html. It contains `plans-before.json`, source before-images and installed.json. No account, page, short-link or analytics data was edited. The two permanent 247.bd scheduler/queue jobs remain unchanged. Temporary installation cron 2UmTGelOz4 was removed and its absence verified.

Clean frontend source plus private patch transport: `output/pricing-release-20261106/site`. Scoped patch copy: `output/pricing-release-20261106/backend-patch`. Source hashes and verification artifacts are in the release folder. Private PHP payloads are under scripts, not public assets. Do not upload the local.sqlite test database or replace the mixed PHP/Node web root with the source folder.

For rollback, redeploy the prior frontend source at `output/speed-release-20261105/site`, restore the matching controller/model before-images and refresh Laravel caches. Restore only plan catalog fields if required after reviewing any subsequent admin edits; preserve subscription records and customer data. The additive comparison column can remain. Do not rerun pricing:initialize after an administrator customizes the catalog; it is an explicit one-time release initializer, not an application startup task.

No Git commit or push, DNS change, payment activation or credential change was performed.
