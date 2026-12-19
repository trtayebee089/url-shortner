# Advertising tracking and subscription funnel â€” 2026-11-25

247.bd has global admin tracking settings and package-limited customer bio tracking for multiple Meta Pixels, Google Ads tags, and TikTok Pixels. Superadmins may also configure a Google Tag Manager container. Customer settings cannot insert script snippets or GTM containers.

## Subscription acquisition

Login, social-login exchange, and logout do not emit business events, enter either data layer, or create conversions. Successful signup is a lead, plan selection and checkout are funnel actions, and purchase requires an authenticated server-verified Stripe payment with actual amount/currency and an opaque transaction identifier. A checkout success URL alone never creates a purchase event. Admin Google Ads conversion choices are signup, plan selection, checkout, and verified payment. Customer Google Ads conversion labels measure outbound bio clicks only.

Other sanitized behavior events support audience analysis: page_view, create_short_link, bio_publish, bio_unpublish, bio_link_click, share, qr_download. No form values, email addresses, passwords, authentication tickets, or customer-entered destination URLs are passed. Advertising delivery requires per-scope visitor consent. Customer bio IDs apply only to their own published bio page. Private/admin routes do not load advertising SDKs.

## Management and feeds

Admin: https://247.bd/admin/settings (Tracking & data / CTX Feed). Customer: https://247.bd/dashboard/tracking. Plan editor supports automatic limits (Starter 1, Pro 5, Premium 20) and explicit overrides. Current plan entitlement is enforced server-side, including downgrades and expired subscriptions.

Native package feeds: https://247.bd/feeds/packages.xml and https://247.bd/feeds/packages.csv. These are automatically generated from active public plans and actual prices, with stable monthly/yearly item IDs. Quote-only prices are omitted. This is a native CTX-style feed, not a WooCommerce plugin installation. No feed has been submitted to an advertising account.

## Release and verification

Frontend build: 01a211a2-e5c0-70ed-bebb-0948410b88a2. Clean source: output/tracking-release-20261125/site. Backend installed with an additive migration and hash-guarded file copies. Private database/code rollback evidence remains in /home/u246888667/domains/247.bd/tracking-release-20261125/backup. The final conversion validator refinement was also backed up and SHA-256 verified.

Verification passed: 122 backend tests (948 assertions), 88 frontend tests, lint, hosted typecheck and production build. Live admin event-list verification confirmed the login/logout exclusion. Both public feed routes returned HTTP 200. Logs are recorded under output/tracking-release-20261125. Advertising SDK routing is tested with mocked SDKs; no fabricated vendor IDs were configured. Actual ad-platform event reception still requires real IDs/conversion labels and a consenting visitor. No payment or SMTP message was executed during verification. Existing user edits in their original admin tab were preserved.
