# Speed optimization and favicon — 2026-11-05

Deployed to https://247.bd with Hostinger Node 22 / Nuxt. Build `01a1ab4c-53cb-71ae-b634-a9ea34e219f8` completed successfully in 59.3 seconds. Previous rollback source: `output/logo-release-20261105/site`. New clean source: `output/speed-release-20261105/site`. No backend, database, DNS or environment changes.

## Changes

- Compressed the three marketing photos to WebP and the shared logo to lossless WebP. Combined source image size fell from 278,602 to 170,510 bytes (38.8%). The hero portrait fell from 54,314 to 22,106 bytes (59.3%). Original assets are retained.
- Menu destinations prefetch on hover/focus instead of every visible navigation link. This reduces speculative downloads when opening the homepage and customer/admin panels.
- The illustrative homepage QR is a pre-rendered, lazy-loaded SVG. Interactive shortener QR code loads its component on demand.
- Concurrent auth checks share one request within the current Nuxt app. Signed-out visits skip the unnecessary auth/me request. Later checks still refresh permissions; late responses cannot restore a logged-out user.
- Concurrent bio-capability requests share one request, with bounded timeout and retry after a transient failure.
- Customer page summary renders as soon as its document loads, without waiting up to 10 additional seconds for analytics. Analytics failures preserve the editor link and provide a separate retry; metrics are only shown from real API results.
- Hidden short-link dashboard queries run when the short-link workspace is opened.
- Added an explicit private, no-store client-rendered rule for exact /dashboard, matching its child routes.
- Derived 64px favicon, 180px touch icon, ICO and SVG from the supplied 247BD-Favicon.png. Versioned favicon paths avoid the existing year-long icon cache.

## Verification

- Frontend: 81 tests in 12 files pass, ESLint passes, Nuxt typecheck and production build pass locally and on Hostinger.
- Added regression coverage for concurrent auth/capability requests, signed-out visits, logout during an auth request, transient capability failure and analytics-independent dashboard rendering. Existing shortener QR test waits for the async component.
- Browser: local authenticated customer dashboard loads; expanding the short-link section loads real API statistics. Live homepage artwork, existing signed-in customer dashboard and administration overview load. No browser error logs in the final check.
- Live WebP and SVG assets match local SHA-256 hashes. Hostinger CDN re-encodes the two PNG icons; decoded RGBA pixels and dimensions match exactly.
- Live /dashboard, /admin and /login return private, no-store headers.
- Three sequential HTTP samples from this computer: homepage median TTFB 202ms before and 172ms after; median full HTML response 249ms before and 223ms after. Login median TTFB 176ms before and 168ms after. These are small, location-specific HTTP samples, not browser paint measurements or a guarantee for every network.
- Head-linked compressed CSS/JS plus speculative assets total 138,185 bytes before and 139,089 bytes after. This total did not improve; the benefits are lighter images, less visibility-triggered route prefetching and fewer/shorter API loading dependencies. No Lighthouse, LCP or mobile speed score is claimed.

Evidence: `output/speed-release-20261105/` contains HTTP samples, asset byte comparisons, live asset verification, build/lint/test logs, changed-file manifest and live-home.png.

Existing build warning about Tailwind nesting and seven low-severity dependency advisories remain unchanged.
