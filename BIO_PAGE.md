# Link-in-Bio beta: developer and operations guide

The beta extends the existing Laravel API and Nuxt dashboard. It adds one public profile per verified active account, without changing existing short-link URLs, authentication or subscriptions. All bio features are free. Implementation and test evidence are recorded in `docs/BIO-DELIVERY-REPORT.md` and `docs/BIO-IMPLEMENTATION-CHECKLIST.md`.

## Architecture and schema

Laravel owns usernames, validated drafts, immutable published revisions, outbound destinations, uploads, analytics and moderation. Nuxt provides the editor, shared `BioRenderer`, server-rendered public page, insights and branded PNG Open Graph images. No server fetches arbitrary user URLs. OG avatar fetching is restricted to a generated UUID filename on the configured API origin.

The additive migration `2026_11_03_000000_create_bio_pages.php` adds:

| Table | Responsibility |
| --- | --- |
| `bio_pages` | Unique account owner; username; generated, unique `lower(username)` normalized username; draft JSON/schema/version; published revision pointer; publication/suspension state. |
| `bio_page_revisions` | Immutable published snapshot, schema, per-page revision number and originating draft version. Both revision number and draft version are unique per page. |
| `bio_block_keys` | Stable block/social UUID registry. Removed keys are permanently retired for that page. |
| `bio_page_events` | Unique server-generated event UUID, page/revision/action, UTC occurrence, Dhaka date, daily visitor hash and bounded context. |
| `bio_page_daily_stats` | Views and clicks per page/day, plus last processing timestamp. |
| `bio_page_daily_visitors` | Unique page/date/hash with independent viewed/clicked flags. |
| `bio_block_daily_stats` | Outbound clicks per page/action/day. |
| `abuse_reports` extension | Optional page FK and report fingerprint. Short-code target is nullable; existing short-link reports remain supported. |

Normalized uniqueness is generated in the database, not inferred from a default collation. Application validation restricts usernames to ASCII before insertion. The registry is used instead of separate editable block rows because the complete draft/revision is an atomic JSON document.

## Document format

Schema version 1 uses this shape (UUIDs must be real and distinct):

```json
{
  "schema_version": 1,
  "profile": {
    "name": "Your name",
    "bio": "English and বাংলা",
    "avatar": null,
    "socials": []
  },
  "appearance": {
    "theme": "minimal",
    "background": "#f8fafc",
    "text": "#172033",
    "accent": "#6d28d9",
    "button": "#ffffff",
    "button_text": "#172033",
    "shape": "rounded",
    "font": "sans",
    "gradient": false
  },
  "blocks": []
}
```

A block contains `id` (UUID), `type`, `order` (0–49), `visible` and `data`. Link data is `{title,url,platform?}` (the optional icon is chosen by confirming a URL suggestion); heading/text data is `{text}`; a social row has `{label}` and renders the profile's visible social actions. A social action contains `{id,platform,url,visible}` and array position determines its order. Supported platforms are Facebook, Messenger, Instagram, TikTok, YouTube, WhatsApp and website.

Limits: 64 KB JSON, 50 blocks, 10 social actions, 60-character name, 160-character biography/link title/heading, 1,000-character text block. Unknown schema versions fail with 422. UUIDs normalize to lowercase. Backend validation is authoritative; the frontend also validates before saving. Text is escaped, and no HTML/CSS/JavaScript/iframe fields exist. Appearance accepts six-digit hex colors and fixed enum choices, with at least 4.5:1 text/background and button contrast. Themes/fonts are application configuration, not user-editable executable templates.

## Username and publication lifecycle

Usernames normalize to lowercase, are 3–30 characters, start/end with a letter or digit, and allow internal hyphens/underscores. Reserved routes/system names are blocked; `BIO_RESERVED_USERNAMES` adds comma-separated reservations. Usernames cannot be changed through the beta API. A unique user FK enforces one page/account. Conflicting claims return 409.

Saving requires `draft_version`. Laravel locks the page row, checks that version, validates the document, retires removed UUIDs and increments the version. Stale writes return 409 and the editor keeps unsaved content until the user explicitly reloads it. Uploads/removal also use this concurrency check.

Publishing requires a nonempty display name and at least one visible link or social action. The server locks the page row, validates the saved draft, reuses or creates the revision for that exact draft version, switches the revision pointer and sets `published`. Repeated publishing of the same saved version does not create another revision. Drafts do not mutate previous snapshots or live destinations. `BioPageRevision` rejects Eloquent updates; application code must never bypass this with direct revision-table updates.

Unpublish preserves the draft and revision history. Suspension records a reason/timestamp, blocks publishing and invalidates public access. Restore records another audit entry and returns to `unpublished`; the owner deliberately republishes. Disabled/deleted or unverified owners do not have publicly accessible bio pages.

## API contracts

All JSON endpoints below use `/api/v1`. Responses follow existing `{data,message?}` conventions. Validation is 422, unauthenticated is 401, forbidden is 403, missing/unpublished is 404, stale/duplicate claim is 409, suspension is 410 on public surfaces, feature unavailability is 503, and throttling is 429.

Owner routes require Sanctum authentication, an active verified account and `account:manage`. Links-only integration tokens cannot access them. The policy separately verifies ownership.

| Method and path | Input/output |
| --- | --- |
| `GET /bio-capabilities` | `{data:{enabled:boolean}}`; server-controlled beta discovery for navigation. |
| `GET /bio-usernames/{username}/availability` | Validated normalized username and availability; invalid/reserved names return 422. |
| `GET /bio-page` | Owner page with saved draft/version, publication status, URL and whether it has a published revision; `data:null` when not created. |
| `POST /bio-page` | `{username}`; 201 on atomic claim, 409 on taken username/existing page. |
| `PATCH /bio-page` | `{draft_version,document}`; returns updated saved owner page. |
| `POST /bio-page/publish` | `{draft_version}`; returns published owner page. |
| `POST /bio-page/unpublish` | No body needed; preserves draft. |
| `POST /bio-page/avatar` | Multipart `avatar` and `draft_version`; returns `{avatar,draft_version}`. |
| `DELETE /bio-page/avatar` | `{draft_version}`; removes avatar from draft only. |
| `GET /bio-page/qr` | SVG attachment encoding canonical frontend URL; no PNG export. |
| `GET /bio-page/analytics?days=7` | `days` is 7 or 30; aggregates, series, top actions, source/device context, optional countries and last processing timestamp. |
| `GET /public/bio-pages/{username}` | Published username/revision/document/URL only. Hidden blocks/socials are excluded; no draft, owner email, moderation reason or internal IDs. |
| `POST /public/bio-pages/{username}/views` | Empty body; 202. Does not accept client ownership/IP/revision/destination. |
| `GET /public/bio-avatars/{uuid}.webp` | Validated generated asset name only; optional `?format=png` provides a GD-converted PNG for OG rendering. |
| `POST /abuse-reports` | Exactly one of `short_code` or `bio_username`; `reason`, optional `details` and `reporter_email`. Bio duplicates from the same hashed source/reason within an hour return 202; first report is 201. |
| `GET /admin/bio-pages?page=1` | Staff with `moderation.view`; paginated page states. |
| `GET /admin/bio-pages/{id}` | Staff-only published snapshot inspection, including when suspended. No draft. |
| `GET /admin/bio-pages/{id}/history?page=1` | Paginated moderation audit entries. |
| `PATCH /admin/bio-pages/{id}` | `moderation.manage`; `{action:"suspend"|"restore",reason}`. |

Staff routes additionally require the existing `admin` token ability and active verified staff permission checks. Existing `/admin/abuse-reports` now supplies `bio_username` for page reports. Numeric throttles were deliberately avoided for new routes: dedicated named limiter buckets prevent unrelated email-verification requests being consumed by bio traffic.

## Public routing and caching

- `GET /@username` is a Nuxt SSR page with a dedicated public layout and canonical/SEO/OG metadata.
- `GET /@username/og.png?v=revision` generates a branded 1200×630 PNG using the published name, avatar and bundled licensed Bengali/Latin fonts. Satori and resvg run only server-side.
- `GET /@username/out/{blockKey}` first matches the explicit Nuxt server middleware and hands off to the same Laravel route on the API host. Laravel checks the current page/account/revision/action, validates the stored destination, queues one event and sends the final 302. Query-supplied destinations are ignored. Ordinary destination query strings/fragments are preserved; arbitrary click-route query strings are not forwarded.
- Both Nginx examples quote the short-code regex quantifier and explicitly route `/@` ahead of the short-code fallback. Managed Node hosting uses the Nuxt handoff without needing a custom edge route. Existing case-sensitive single-segment short URLs retain their resolver.
- Public HTML and API responses use `no-store`. Published payloads are cached server-side by page/revision for at most 300 seconds. Every request first checks authoritative account/page state; unpublish/suspension/account disable cannot be bypassed by a cached snapshot. Account status/verification updates also invalidate the cached current revision. Publish/unpublish/moderation also forget relevant payloads. No negative username caching means first publication cannot be hidden by a stale cached 404.
- Only published profiles receive indexable metadata. Unavailable states and all dashboard screens are noindex. The existing static sitemap does not enumerate beta usernames.

CDN configuration must honor these no-store responses. Do not add blanket HTML SWR caching over `/@` without a moderation-aware invalidation design. Laravel uses the existing trusted-proxy policy; no client-supplied IP or geo field is accepted in analytics payloads.

## Analytics and retention

One beacon after public-page mount requests a view. SSR, editor/staff previews and HEAD do not count. Authenticated owner views and known bots are excluded. A short server-cache window suppresses duplicate view beacons; it is not a globally exact session counter.

The dedicated outbound route records clicks on server-validated visible actions in the current revision. No browser click beacon is sent. A click whose destination is a normal short URL may also produce a separate ordinary shortener event, but it produces only one bio event.

Before dispatch, visitor IP + user agent + Dhaka date are HMAC-hashed using `BIO_ANALYTICS_HASH_KEY`. Only that hash, bounded referrer host/device, trusted optional country, UTC event time, Dhaka date and resource identifiers enter the queue. Raw IP/full referrer URLs do not. Missing/short hashing keys disable event ingestion and produce an explicit insights configuration warning.

`RecordBioEvent` runs on the existing `analytics` queue. A unique event UUID and database transaction make retry delivery idempotent. The aggregate row serializes page/day updates; visitor flags support click-before-view processing too. Engagement = visitor-days with both viewed and clicked / visitor-days with viewed, rather than clicks/views. Date-range visitors are labeled visitor-days. Events/day hashes default to 30-day retention (minimum 30, so both supported ranges remain available); daily/block totals remain. Breakdowns derive from bounded raw history. These metrics are approximate and best-effort during a queue outage; navigation continues even when dispatch fails.

The scheduler runs `bio:prune` daily at 02:45 Asia/Dhaka, separate from the queue worker. `last_updated` reflects the latest processed daily aggregate, not request time. `failed_jobs`, worker logs and queue age need normal operations monitoring.

## Avatar storage and hosting findings

Uploads accept decoded JPEG/PNG/WebP only, 32–4096 px per side, max 2 MB. GD crops/resizes to at most 512 px, strips metadata by re-encoding to WebP and stores a random UUID filename on the Laravel `local` disk under `bio-avatars/`. The configured disk root is `storage/app/private`. Only the constrained avatar API serves those images; no public storage symlink or arbitrary filesystem path is used.

Existing files remain when a draft avatar changes, so published and historic revisions keep their images. This beta does not automatically delete historical/orphan avatar assets. Include them in backups and monitor growth; a later cleanup must check all revision references before deleting anything.

Read-only Hostinger checks on 3 November 2026 confirmed:

- `247.bd` is a Node.js site; `api.247.bd` points at `/home/u246888667/domains/247.bd/public_html/api/public`.
- The deployed Laravel local disk is `storage/app/private`, and `api/storage/app/private` exists.
- API PHP is configured as 8.3.36, with GD, fileinfo, intl and mbstring enabled. WebP support and actual write/restore behavior still need a staging runtime smoke check.
- Separate every-minute database worker and scheduler crons already exist with the commands below. Their presence was verified; processing the new bio jobs on production was not tested.

Preserve `/home/u246888667/domains/247.bd/public_html/api/storage` across releases and include it in backups. Never replace that directory with an empty archive. A root Node deployment must not overwrite the nested API application/storage. The Compose example now shares a named backend-storage volume among PHP, queue and scheduler; Docker GD/WebP support is included. Container build/run was not tested because the local Docker engine was stopped.

## Environment and local setup

| Variable | Default / requirement |
| --- | --- |
| `BIO_PAGES_ENABLED` | `false`; server controls creation, owner operations, public pages and discovery. Set true only for a configured beta. |
| `BIO_ANALYTICS_HASH_KEY` | Empty by default; use a separately generated random secret of at least 32 characters. Never expose through Nuxt public config. |
| `BIO_PAGE_RAW_EVENT_RETENTION_DAYS` | 30; effective minimum 30. |
| `BIO_PAGE_CACHE_TTL` | 300 seconds; effective range 1–300. |
| `BIO_RESERVED_USERNAMES` | Empty extra reservations; comma-separated. |
| `NUXT_PUBLIC_SUPPORT_EMAIL` | `support@247.bd`, confirmed by the owner. |
| `NUXT_PUBLIC_ABUSE_EMAIL` | `support@247.bd`, shared monitored inbox. |

Reuse `APP_URL`, `FRONTEND_URL`, `NUXT_API_BASE`, `NUXT_PUBLIC_API_BASE`, `CORS_ALLOWED_ORIGINS`, DB/queue/cache settings and trusted-proxy settings. Secrets stay in the existing backend environment/configuration mechanism. After changing environment values, clear/rebuild Laravel configuration cache and restart relevant processes.

Use PHP 8.4+ with PDO, GD/WebP, mbstring, fileinfo, intl and sodium. Use the project's supported Node release (Node 22.22.3+ LTS is suitable; some current dependency tools require Node 24.15+ when using the Node 24 line).

```powershell
cd backend
php artisan migrate
php artisan test
php vendor/bin/pint --test

cd ../frontend
npm ci
npm run test
npm run typecheck
npm run lint
npm run build
npx playwright install chromium
npm run test:bio:e2e
```

The E2E harness creates a fresh OS-temporary SQLite database, random test-only secrets, two independent PHP API processes on ports 8017/8018 and the built Nuxt server on 3017. It uses database queues and explicitly drains them. The helper refuses any environment other than `testing` and any database outside its `247bio-e2e-` temporary path. No production seeders or environment files are used. `BIO_TEST_PHP` selects an alternate local PHP executable. Test artifacts and ephemeral environment material remain ignored under `frontend/test-results/`.

## Production deployment requirements — not executed

1. Review the complete local diff, including existing unrelated billing/staff changes. Back up the database and persistent Laravel storage. Rehearse the migration on a staging MySQL 8 copy; local automated DB tests used SQLite.
2. Keep the beta disabled. Install backend dependencies for the target runtime and apply the additive migration through the normal release process. Do not run seeders or destructive rollback commands against production.
3. Configure the dedicated hash key and persistent writable local disk. Test a real upload/read/replace, queue drain and restore on staging. Confirm WebP functions in the web and CLI runtimes.
4. Run `npm ci` and `npm run build` on the target Linux environment. Do not upload the Windows-built `.output` directory: resvg has platform-specific native binaries. Configure API/site URLs and exact CORS/CSP asset origins. Nginx examples allow API-host images and `/@` routes, with a 3 MB edge body limit for 2 MB multipart uploads.
5. Preserve the existing crons. The checked account currently has:

   ```cron
   * * * * * /opt/alt/php84/usr/bin/php /home/u246888667/domains/247.bd/public_html/api/artisan queue:work database --queue=analytics,default --stop-when-empty --max-time=50 --timeout=45 --tries=3
   * * * * * /opt/alt/php84/usr/bin/php /home/u246888667/domains/247.bd/public_html/api/artisan schedule:run >> /dev/null 2>&1
   ```

   Keep timeout below database retry-after (90 seconds by default). If switching to a supervised worker, replace the drain cron instead of running competing worker strategies. Check `queue:failed`, `jobs`, `failed_jobs`, queue latency and processed `bio_page_*` aggregates. `schedule:run` does not drain jobs.
6. Rebuild configuration/route caches, restart workers and the frontend through the normal deployment process, then enable the beta for internal accounts and run the full journey. Production routing, SMTP delivery, MySQL migration and real device performance remain release checks.
7. Roll back application artifacts or set `BIO_PAGES_ENABLED=false` and refresh config/workers to withdraw beta access. Preserve populated bio tables, revisions and assets. Existing short links remain independent.

## Troubleshooting

- **Feature absent:** inspect `/api/v1/bio-capabilities`; update the backend flag/config cache, then reload navigation.
- **409 saving:** another tab or upload changed the version. Copy unsaved text if needed and use Reload saved draft; never retry with an invented version.
- **403 publishing:** verify account activity/email, token ability and suspension. Staff must restore suspended pages; owners cannot bypass it.
- **404 public page after publish:** check canonical frontend/API URLs, `/@` routing and account status. Public state is deliberately checked from the database before using cached content.
- **Images fail:** check GD/WebP, the persistent local-disk path, API asset response and both Nuxt/edge `img-src` policies. SVG uploads are intentionally rejected.
- **No analytics:** check the dedicated hash key and configuration warning first, then the database worker/cron and failed jobs. A growing zero-attempt jobs table means no consumer is draining the queue.
- **OG image fails after a Linux release:** rebuild/install platform-native resvg dependencies on Linux and confirm bundled server fonts. The generator has no external font/metadata network dependency.
- **Unexpected old configuration/tests:** clear stale local Laravel configuration cache. Do not copy a cached config file between environments.

No new paid features, custom domains, arbitrary embeds, external OAuth integrations, commerce or AI are included.

### Optional actual-Nginx test mode

Set `BIO_TEST_NGINX` to an installed Nginx executable before `npm run test:bio:e2e`. The harness syntax-checks and starts an adapted copy of `deploy/nginx/local.conf` on loopback port 8019, substituting only local ports/upstreams and the test API CSP origin. This adds real edge SSR/avatar, outbound, login, dashboard and case-sensitive/query-preserving short-link assertions. The normal test mode exercises managed Node directly. A portable Windows Nginx 1.30.6 binary was used locally; production Linux TLS/PHP-FPM remains a staging release check.

Current release evidence and isolated restore results: [Release readiness](docs/RELEASE-READINESS-2026-11-03.md). Git auto-deployment is disabled until the reviewed source is deliberately committed and pushed by the owner.
