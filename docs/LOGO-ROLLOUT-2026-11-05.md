# Supplied 247 BD logo rollout

Published to https://247.bd on 2026-11-05. Hostinger build `01a1ab3a-516b-720f-8b45-820efb3bc465` completed and published successfully.

## Source and implementation

- Source: repository-root `247BD-Logo.png`, supplied by the owner. Its artwork, green colors, complete composition and transparency are preserved. The source file is unchanged.
- Web copy: `frontend/app/public/images/247bd-logo.png`, resized to 512 × 290 (50,222 bytes versus the 1,306,678-byte source).
- `BrandImage.vue` owns the image and its responsive sizes. `AppLogo.vue` wraps it in the accessible home link. A light backing preserves contrast in profile footers and inverse contexts.
- Public header/footer, authentication screens, customer desktop/mobile sidebar, admin sidebar, homepage phone preview, creator examples, template examples, product previews, unavailable-profile page, profile footer, browser favicon and Apple touch icon use the supplied artwork.
- Page-title branding and default marketing social-preview images also use 247 BD. This task does not rename all historical product copy or change customer-created content.

## Verification

- Frontend ESLint passed. Existing frontend suite: 76 tests passed across 11 files. Final Nuxt typecheck and production build passed.
- Actual local customer desktop/mobile sidebar, login screen and published bio-page footer rendered the new logo without horizontal overflow.
- Actual production Google owner sign-in reached Administration; the admin and customer sidebar logos loaded correctly. No account, profile, subscription or link content was edited.
- Production desktop homepage rendered the new logo in its navigation and sample phone. Live customer mobile navigation was checked at 390 × 844. Homepage DOM at width 390 reported no horizontal overflow and all logo images loaded. The browser tool produced a malformed mobile-home screenshot, so that capture was discarded rather than presented as evidence.
- Eleven live HTTP checks returned 200, covering five public pages, logo/icon assets and the client-rendered admin/customer shells. Authenticated shell logos were separately verified in the browser.
- CDN-served logo dimensions are 512 × 290; decoded RGBA pixels match the local prepared PNG exactly. Encoded bytes differ because Hostinger re-encodes PNG responses.

## Release and recovery

The scoped deployment source is `output/logo-release-20261105/site`, built from the previous deployed creator-release source with 22 branding files overlaid. It contains no installed dependencies, build output or environment files. `logo-files.json` records SHA-256 hashes of the overlaid files; `live-http.json` records live HTTP results. The backend, database, hosting environment variables and Git auto-deployment settings were not changed. No Git commit or push was made.

Previous production build: `01a1aa62-ee9b-7324-8b6e-b7bd50b00114`. Previous source: `output/creator-release-20261105/site`; redeploy that source to restore the prior frontend without restoring any database.

Browser evidence is in `output/logo-release-20261105/`: `live-home.png`, `live-admin.png`, `live-customer.png`, `live-customer-mobile.png`, plus local login/customer/profile captures.
