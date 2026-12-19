# Dependency security review — 3 November 2026

## Remediation completed

- Composer before: league/commonmark had moderate and high advisories; symfony/mime had a moderate advisory. Updated commonmark 2.10.1 -> 2.10.7 and mime 7.4.19 -> 7.4.22 plus six compatible dependencies. Local and deployed production Composer audits have no advisories.
- PHP 8.4.27 is used locally and on Hostinger. Enabled the previously missing Sodium extension required by the existing JWT dependency. No security platform requirement was ignored.
- npm before: 45 affected dependency entries (43 moderate, 2 low). Updated Nuxt 3.21.11 -> 4.6.4, Vue/router and compatible dependency graph. Current audit: 7 low, 0 moderate/high/critical. The seven entries all inherit one deepmerge advisory through the Rollup build plugin.
- Upgraded glob to 14.0.3 and minimatch to 11.0.4. minimatch 11 removes makeRe, used by an upstream lint rule. A reproducible, version-sensitive postinstall patch keeps that rule working with the bounded minimatch API. Two integration tests prove forbidden imports remain rejected and public imports allowed in both ESM and CommonJS. Lint rules were not disabled.
- Test/build-only direct dependencies were removed from duplicate runtime dependency declarations. The existing devDependencies and required build tooling remain available during deployment.

## Residual advisory assessment

[GHSA-gcqx-w48m-w2h4](https://github.com/advisories/GHSA-gcqx-w48m-w2h4) affects deepmerge through 4.3.1. Upstream lists no patched version. It is pulled only by @rollup/plugin-node-resolve -> nitropack's build toolchain. npm explain confirmed that path; no deepmerge package or reference was found in the generated local server artifact. The application does not call it on public requests. Build inputs/configuration are repository-controlled; production serves the compiled Nitro output and no dev server is public. Treat any build using untrusted configuration as out of scope until an upstream fix is available. Do not claim zero npm findings or suppress the advisory. Re-audit on the next dependency update.

## Primary references

- [CommonMark HTML advisory](https://github.com/advisories/GHSA-97jj-33gv-5xf9)
- [CommonMark table parsing advisory](https://github.com/advisories/GHSA-3q6v-r5mr-hxv8)
- [Symfony MIME fix](https://symfony.com/blog/cve-2026-45070-email-header-injection-via-non-token-characters-in-mime-parameter-names)
- [Nuxt route-rule advisory](https://github.com/advisories/GHSA-vjh5-4x84-xrqp)
- [Nuxt development-server advisory](https://github.com/advisories/GHSA-648h-gw55-m2g7)
- [Minimatch advisory](https://github.com/advisories/GHSA-g3hv-75wg-m249)

## Validation and deployment

104 backend tests / 782 assertions on PHP 8.4.27. 43 frontend tests, TypeScript, ESLint and build passed on Node 22.23.4. Hostinger's Linux Node 22 build completed without engine warnings. Framework source layout remains app/ with explicit app/server and app/public directories.

Vendor dependencies were built and audited privately from the fresh backup. Only after success was vendor swapped into the API; original vendor and Composer metadata remain private for rollback. Configuration/routes rebuilt and queue workers signalled to restart. Frontend build: 01a1a11e-b364-738c-818d-53b214d7428d (46.8 seconds). Live profile, QR/social image, auth pages, API health, shortener redirect/query handling and private route headers verified after deployment.
