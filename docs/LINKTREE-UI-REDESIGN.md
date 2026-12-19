# 247URL frontend redesign — 3 November 2026

Requested: make the existing frontend visually similar to https://linktr.ee/.

The existing Nuxt application now has a bio-first homepage, a floating rounded navigation bar, large editorial typography, forest/lime hero, pink/purple/cream feature sections, original profile/editor/analytics illustrations, a live example theme selector, sharing/QR illustration, creator gallery, native accessible FAQ, and a retained functioning URL shortener. Shared navigation/footer and authentication layouts follow the same visual direction. Dashboard tools and customer public-page themes retain their existing functionality.

All demo profiles and analytics are labelled as illustrations. No Linktree logo, testimonials, customer counts or proprietary images were copied. Photographic assets are bundled locally from Unsplash:

- Creator portrait: https://images.unsplash.com/photo-1534528741775-53994a69daeb
- Plants: https://images.unsplash.com/photo-1497250681960-ef046c08a56e
- Microphone: https://images.unsplash.com/photo-1516280440614-37939bbacd81

Sources are available at the corresponding images.unsplash.com image endpoints. CSS/vector-like decorations and profile/editor/analytics drawings are original HTML/CSS/SVG. QR points to https://247.bd, rather than an imaginary user profile.

## Verification

41 existing frontend tests passed. TypeScript and scoped ESLint passed. Desktop and 390px mobile layouts reviewed in Chrome. Interactive theme switch updates the preview and aria-pressed state. Native FAQ expands. Mobile navigation opens with working links. No horizontal page overflow at 390px. Production build (including final TypeScript check) passed. Built app shortener verified from Chrome at the configured local origin 3017: created a short URL in the isolated SQLite backend, then displayed its QR code. Temporary preview port 3018 was not in the test API CORS allowlist; production configuration was unchanged. Sign-in layout visually checked.

## Publication

Use existing 247.bd Hostinger Node 22/Nuxt target, existing environment and backend. No database migration or backend source changes required. No Git commit or push. Existing Git auto-deployment points to older codex/superadmin-billing source; a Git redeploy may replace this direct-source release. Previous frontend source package retained in output/hostinger-bio-20261103-r1/site for rollback.

Hostinger build 01a1a0c5-1232-725f-90ec-fad735b41074 completed successfully in 1m08s. Live homepage renders the new content in Chrome, portrait asset serves image/jpeg 200, login returns 200, API health returns 200 and the bio-capability endpoint remains healthy. Live screenshot: output/hostinger-ui-20261103/live-homepage.png.
