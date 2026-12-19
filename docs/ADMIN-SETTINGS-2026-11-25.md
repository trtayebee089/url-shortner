# Live header and administration settings — 25 November 2026

Settings is available to the signed-in superadmin at https://247.bd/admin/settings and in the existing admin sidebar.

- Site details: name, tagline, support/abuse email, phone, address and copyright. Public contact page, footer, title branding and default social metadata use these values.
- Branding: logo and favicon upload, image normalization, current-image previews and restoring the bundled default. Images are stored under persistent Laravel storage, served by an allowlisted public image route, and use unique filenames.
- Stripe: enabled toggle, publishable key, secret key, webhook signing secret and endpoint reference. Saved values feed the existing checkout and signature-verification configuration. Existing plan price configuration remains in Plans.
- Email: enabled toggle, SMTP host/port/encryption/username/password and sender identity. HTTP mail and queued jobs load saved configuration. Port 465 inheritance follows Laravel's implicit TLS inference. No stored override means the existing hosting configuration remains exactly unchanged.

Only superadmins can read or write the settings routes; staff-role editors cannot grant this capability. Sanctum token ability restrictions still apply. Settings payloads are encrypted in the database; read APIs return credential-presence indicators instead of secrets. Blank secret fields retain existing values. Audit logs store changed field names, not values. Each section uses version checks and transactional serialization to reject stale writes.

The header now uses a three-column desktop grid, inline SVG chevrons centered in each button, and the larger header-only logo variant (112px desktop, 96px small mobile). Live desktop measurement put the menu center within 0.01px of the header center; all four chevrons have zero vertical-center offset. Desktop dropdown interaction and the 390px mobile menu were verified without horizontal overflow. The existing responsive desktop cutoff remains 1050px.

## Release and verification

- Header build: `01a2116e-cb4f-70db-a92b-84d691b25bdb`; settings build: `01a21178-2c21-7046-b980-583c77e53322`. Both completed and published successfully.
- Current scoped frontend source: `output/settings-release-20261125/site`, derived from the previously deployed source. Backend manifest: `output/settings-release-20261125/manifest.json` (9 source files); deployed hashes verified.
- The new database table is additive. Private database/code backups are at `/home/u246888667/domains/247.bd/settings-release-20261125/backup`. No existing content, accounts, roles, payments or subscriptions were edited.
- Frontend typecheck, lint, 84 tests and local/hosted production builds passed. Eight settings tests cover permissions, scoped tokens, encryption, redaction, blank-secret retention, optimistic concurrency, Stripe key modes, runtime mail/Stripe configuration, inherited TLS selection, public field filtering, image re-encoding and fallback restoration. Full backend results are recorded in `output/settings-release-20261125/backend-tests-final.log`.
- Live owner browser verified the sidebar menu, all four sections, loaded logo/favicon previews, credential-presence labels and correct inherited SMTP encryption. Saved the existing site-detail values unchanged, then reloaded to prove persistence. Other settings sections remain inherited; no Stripe or SMTP credentials were saved and no email or payment was sent.
- API health, public settings, homepage/login/contact and admin shell returned 200. Anonymous management API requests using the JSON API contract returned 401. Public settings contain only the approved branding/contact fields. Readback confirms existing mail and Stripe runtime configuration unchanged.
- Screenshots: `output/header-alignment-20261125/live-header.jpg` and `output/settings-release-20261125/live-settings.jpg`.
- Header mobile layout was verified at a real 390px viewport in the in-app browser. The Chrome viewport override did not change the reported width during Settings testing, so no mobile Settings verification is claimed.

Actual Stripe payments/webhook delivery and SMTP delivery with newly saved credentials require the owner's real configuration and were not exercised. No Git commit or push was performed for these changes.

## Recovery

Restore the backed-up four modified backend files and rebuild autoload/config/routes if backend rollback is needed. The five added files and additive table can remain; preserve any saved configuration rather than dropping the table. Restore the previous frontend from `output/branding-v2-20261124/upload` for both changes, or `output/header-alignment-20261125/site` for Settings only. Do not restore the database snapshot as a routine UI rollback.
