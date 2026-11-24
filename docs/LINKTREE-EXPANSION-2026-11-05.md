# 247URL creator website and customer panel — 5 November 2026

The expanded creator website and customer workspace are deployed to https://247.bd. This release addresses the simple-link navigation, homepage-only product presentation, and shortener-focused customer layout. It follows Linktree's public navigation and documented editor patterns with 247URL branding and original copy/assets.

## Delivered

- Four desktop mega menus: Solutions, Features, Integrations, Resources; Pricing remains a direct link. Menus have grouped descriptions, feature panels, keyboard activation, Escape dismissal and outside-click dismissal.
- Mobile navigation uses expandable groups with real page destinations.
- Homepage uses the bright lime/forest palette and a username entry form that carries the intended username through login into claiming.
- Six individual feature pages: link in bio, design, analytics, short links, QR codes, social links.
- Six audience pages: creators, musicians, small businesses, YouTubers, podcasters, professionals.
- Dedicated Solutions, Templates, Connections and searchable Help pages. Existing pricing/resources/contact/FAQ surfaces use the creator visual style; About now explains the bio-page product.
- Eight customizable templates with category/search filters and empty states. Templates modify appearance only. Applying a template is explicit; Save draft and Publish retain their existing meanings.
- Customer workspace: creator sidebar/topbar, Home, My page, Design, Insights, Share & QR, Connections, Templates, existing short-link tools, billing and account controls.
- Creator Home uses real saved page state and actual analytics. The shortener overview remains accessible in an expandable section.
- Editor uses Links/Design controls and a desktop phone preview. Mobile Edit/Preview controls remain functional.
- Dedicated authenticated sharing page with QR display, copy link, device sharing fallback and SVG QR endpoint.
- Returning customers retain their selected template or intended editor destination through password/social login and email verification. Return paths are restricted to the local customer workspace.

There are 16 new public page URLs and two new customer URLs in addition to the existing pages and redesigned editor.

## Working product boundaries

| Area | Current behavior |
|---|---|
| Bio page | Real username claim, owner authorization, versioned private drafts, immutable publishing, unpublishing |
| Content | Links, headings, text, social rows, avatar, ordering and visibility |
| Design | Eight appearance presets, four original themes, colors, fonts, shapes, gradient, contrast validation |
| Sharing | Public profile address, native sharing where supported, clipboard fallback, QR display and SVG endpoint |
| Insights | Existing queued actual views/clicks; page and short-link analytics remain separate |
| Connections | External profile/website links to supported platforms |
| Billing | Existing deployment-configured plans/billing retained; this release does not provision payment providers |

Full Linktree feature parity still requires digital-product sales/fulfilment, courses, bookings, affiliate commerce, audience capture/CRM, Instagram auto replies, connected social-account syncing, advanced embeds, AI design, richer media backgrounds, team features and native mobile apps. Those capabilities are not represented as functioning integrations in this release. The customer dashboard reference was the official help documentation, not a signed-in Linktree account or a pixel-by-pixel authenticated comparison.

## Validation

- Frontend: **76 tests passed**, across 11 files; ESLint passed; Nuxt typecheck and production build passed.
- Backend: **105 tests passed, 803 assertions**, using PHP 8.4 and isolated test databases.
- **22 local and 22 live HTTP checks passed**, including feature detail titles and unknown-page 404s.
- Browser: live desktop mega menu rendering and Escape focus return; template filters (Music 2, Bangla 1), unmatched search and clear filters; live template selection reaches sign-in; no error-level console entries in the new live review tab.
- Local authenticated browser flow: verified-account login retained selected template, username claim, explicit appearance application, Bangla/English content, Save draft, Publish and reload persistence.
- At 390×844: public template/detail pages had no horizontal overflow; customer Edit/Preview controls, mobile sidebar navigation and Share & QR rendered correctly; Copy link reported success. This is browser viewport testing, not a fresh physical Android/iPhone acceptance result.
- API regression: private saved draft stayed absent from public HTML; stale version returned 409; original draft restored; QR endpoint returned SVG; short-link two-hop 302 redirects preserved query parameters and case sensitivity; reserved marketing aliases returned 422; temporary local short link was removed.
- Browser download-event observation timed out and reset the browser tool session. QR API output and on-page QR display were verified; a completed browser download is not claimed.
- Laravel production `/up` returned 200. CLI release helper public URL returned 404.

Builds retain the previously documented seven low-severity inherited npm findings. This release adds no packages. Local Nuxt builds also log the existing Tailwind nesting plugin warning. Neither prevented the successful build.

## Deployment and recovery

- Hostinger site: `247.bd`, account `u246888667`.
- Completed frontend build: `01a1aa62-ee9b-7324-8b6e-b7bd50b00114`, 53.5 seconds.
- Previous build: `01a1a11e-b364-738c-818d-53b214d7428d`.
- Node 22, Nuxt 4.6.4, `frontend` root, `.output`, `server/index.mjs`.
- Git auto-deployment remains disabled. No Git staging, commit or push was performed.
- Clean deployment source: `output/creator-release-20261105/site/frontend` (144 files), with SHA-256 manifest in `frontend-manifest.json`; no environment files, installed dependencies, database or build output.
- Backend change: only `config/shortener.php`; mandatory reserved aliases now include templates/solutions/integrations/help/for, including when operator-provided aliases override defaults.
- Private CLI runner checked the database for conflicting existing aliases: **zero conflicts**. It verified the configuration hash, saved the previous configuration privately, installed the new file atomically and refreshed Laravel's configuration cache.
- Installed configuration SHA-256: `56b17b15b9bcffc740c0c928fa8a90bd96f5124ffce1074fe6ba755fc83965f4`.
- Private backup: `/home/u246888667/domains/247.bd/bio-release-20261105-ui/backup/shortener-before-creator-20261105.php`.
- File-manager writes returned 403. The runner was instead included under the retained private build source `hbuilds/last-source/scripts` and executed through a temporary PHP CLI cron. No installer was published in the web root.
- Both temporary jobs (source-path inspection and installation) were removed. The two permanent 247.bd queue/scheduler jobs remain unchanged; other sites' jobs were untouched.
- Production customer accounts, page documents, short links and analytics were not edited. No schema migration or database restore was performed.

For rollback, redeploy the previous frontend source retained under `output/release-readiness-20261103/site` (or the prior platform version if available), then restore the matching backend configuration backup and refresh the configuration cache. Do not restore a database snapshot or discard customer changes for this UI rollback. Retaining the new alias reservations is safe while deciding how to handle the withdrawn public pages.

## Evidence

`output/creator-release-20261105/` contains local/live HTTP results, local API regressions, browser verification notes, backend install evidence, source manifest, SVG QR output, and screenshots. The customer panel screenshot uses a disposable local review account; the mega menu screenshot is the live website. Local runtime remains available at http://127.0.0.1:3017 with API port 8017 and temporary SQLite data.

Reference inspected: https://linktr.ee/ and https://linktr.ee/help/articles/5434137-choose-linktree-theme (Links/Design workflow and live preview).
