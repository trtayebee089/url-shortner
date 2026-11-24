# 247 logo update — 6 November 2026

Applied user-supplied `247-Logo.png` throughout the shared website branding and deployed to 247.bd.

- Updated BrandImage (header, footer, auth screens, customer/admin panels, templates, product previews and bio-page footer) and the default social-preview image.
- Original 6120×3670 transparent source is preserved. Website copies are 768×461 PNG and lossless WebP. Decoded WebP RGBA pixels match the resized source exactly. WebP is 61,358 bytes; versioned URLs avoid stale image caches.
- Four scoped frontend files only. No backend, database, pricing, account, page-document or payment-setting changes. The separately selected favicon remains configured.
- Nuxt typecheck/production build passed locally and on Hostinger. Deployment `01a1b03d-03fd-70b1-894c-5aa398b441e5` completed successfully in 54.4 seconds.
- Live browser checks verified loaded new logo in homepage header/footer/demo, authenticated customer dashboard and administration. No browser errors in final check.
- Live SSR checks verified new image and no old image reference in homepage, login, pricing, templates and published /@tr_tayebee. Live WebP SHA-256 matches the deployed local asset. Social-preview metadata uses the new PNG.
- Evidence: output/logo-v3-release-20261106, including live-home.png, live-admin.png, live-verification.json and manifest.json.
- Rollback source: output/pricing-release-20261106/site. Current clean source: output/logo-v3-release-20261106/site. No Git commit or push.
