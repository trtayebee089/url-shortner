# Feature and route inventory

Scope is the 26 November Windows working tree based on `b38e91b`, including uncommitted files, and the separately observed 247.bd production environment. PASS means the scoped behavior in the verification column passed. PARTIAL means implementation or end-to-end proof is incomplete. FAIL identifies a verified defect. BLOCKED requires external access. NOT TESTED marks a present, unexercised path. NOT IMPLEMENTED means the implementation was absent from the inspected route/model surface. API paths in the feature table use the `/api/v1` prefix unless otherwise noted.

## Architecture

- Frontend manifest and the successful build resolve Nuxt 4.6.4, Vue 3, TypeScript and Tailwind. The audit brief's Nuxt 3 baseline reflects an older architecture. Marketing and public Bio use SSR. Account and admin route rules use private client shells and server-side authorization at the Laravel API.
- Backend is Laravel 12 and Sanctum on PHP 8.4. PHP 8.2 on the default shell failed the Composer platform check. Production observed PHP 8.4 and a database-queue scheduler target, while Docker Compose uses Redis. Checked-in MySQL and MariaDB connectors differ from the disposable SQLite used by primary CI.
- `Design Inspiration/` contains a separate design-reference package. The inspected Hostinger build targets `frontend/`. `deploy/` and `docs/` include release, smoke, acceptance and restore scripts and historical reports. They provide operational evidence for their recorded release dates. Running those scripts against production was outside this audit.

| Audience and feature | Frontend routes | Backend / persistence | Status and evidence |
| --- | --- | --- | --- |
| Visitor marketing | `/`, `/about`, `/features`, `/solutions`, `/templates`, `/integrations`, `/help`, `/faq`, `/terms`, `/privacy` | Nuxt SSR and catalog/content utilities. Site settings may supply branding. | PARTIAL. Primary routes returned live 200 HTML. Browser asset 429s interrupted the sweep. |
| Visitor catalog and resources | `/features/[slug]`, `/for/[audience]`, `/resources`, `/resources/[slug]` | Static catalogs and articles, no customer DB. Sitemap supplies concrete slugs in the appendix. | PARTIAL. Live resource index and sitemap 200. See per-slug HTTP evidence in tests. |
| Contact and support | `/contact` | `GET /site-settings`, platform settings. Mailto for support, no contact form. | FAIL canonical F10. Contacts render in production. Mailbox delivery BLOCKED. |
| Plans and package feeds | `/pricing`, `/feeds/packages.xml`, `/feeds/packages.csv` | `GET /plans`, `GET /package-feed.{format}`, plans. | PARTIAL. Live plans and both feeds returned 200. Browser pricing assets had 429s. |
| Customer registration and login | `/register`, `/login`, `/verify-email` | `/auth/register`, `/auth/login`, `/auth/logout`, `/auth/me`, verification notification and proof, signed `/email/verify/{id}/{hash}`. Users, tokens, verification queue/cache. | PARTIAL. Laravel tests PASS, and browser evidence is in TEST_RESULTS. Production inbox lifecycle is BLOCKED. |
| Customer password recovery and OAuth | `/forgot-password`, `/reset-password`, `/auth/complete`, OAuth buttons | `/auth/forgot-password`, `/auth/reset-password`, provider redirect/callback, `/auth/social/exchange` · users, social accounts, password resets, cache, tokens. | PARTIAL, local contracts PASS. Real provider and mail delivery blocked. OAuth credential finding F01. |
| Customer account | `/dashboard/profile`, `/dashboard/settings` | `PATCH /profile`, `PUT /profile/password` · users and tokens. | PARTIAL. Email re-verification, password/session change passed API tests. Account deletion/deactivation and session/device management UI NOT IMPLEMENTED. |
| Visitor shortener and redirects | Homepage form, `/{shortCode}` | `POST /links`, Laravel `/{shortCode}` · links, tags, cache, queue. | PARTIAL. Anonymous creation, case, reserved routes, query preservation, redirects and cache verified locally. Live missing-code handoff observed. Destination policy F12. |
| Customer link management | `/dashboard/links`, `/dashboard/links/create`, `/dashboard/links/[id]` | `/links`, `/links/{link}` · links, tags/pivot, plans, subscriptions. | PARTIAL. Local CRUD, disable/delete, case and ownership tests PASS. Search, sort and filters have source implementation. Restore, bulk actions, password protection and scheduled activation NOT IMPLEMENTED. Expiration implemented. |
| Customer short-link analytics | `/dashboard`, `/dashboard/analytics`, `/dashboard/links/[id]/analytics` | `/dashboard`, `/analytics`, `/links/{link}/analytics` · queue, links, raw clicks, daily stats and visitor keys. | PARTIAL. Local worker and analytics persist expected counts. F03–F05 affect visitor metric semantics and day boundaries. |
| Customer QR | Link detail, Bio share and editor | `/links/{link}/qr`, `/bio-page/qr` · links, Bio page. | PARTIAL. SVG and ownership tests. Separately see runtime decoding results. Custom logo and backend PNG option NOT IMPLEMENTED. |
| Customer Bio editor and sharing | `/dashboard/bio`, `/dashboard/share`, `/dashboard/connections` | Bio capability, username, Bio page/avatar/publication and QR APIs · users, revisions, identities, storage. | PARTIAL. API workflow PASS locally including versioning, editable blocks, themes and avatar storage. Browser run details in TEST_RESULTS. Connections uses existing Bio social fields. |
| Visitor public Bio and reporting | `/@username`, `/@username/out/{blockKey}`, `/@username/og.png` and encoded equivalents | Public page/view/avatars, outbound redirect, abuse report API · published revisions, Bio events, reports, cache. | PARTIAL. Capacity endpoint live 200 with enabled true. Local published revision, suspension, redirect and preview isolation exercised. |
| Customer Bio insights | `/dashboard/bio-insights` | `/bio-page/analytics`, public view and outbound · Bio raw events, daily, visitor and block totals. | PARTIAL. Local API PASS on privacy, idempotency, Dhaka and retention. Current production volume unverified. |
| Customer advertising tracking | `/dashboard/tracking`, advertising consent and Bio script integration | `GET/PUT /tracking-settings`, site settings and `/billing/receipt` · customer settings, plans, platform settings, checkout rows. | PARTIAL. Entitlement, scoping, receipt and public payload tests PASS. Real vendor events BLOCKED. |
| Customer API keys | `/dashboard/api` | `GET/POST /api-tokens`, `DELETE /api-tokens/{token}` · Sanctum tokens and users. | PARTIAL. Issuance, shallow scopes, listing, expiry policy, and revocation implemented. Tests cover scope and ownership. Per-token custom scope picker NOT IMPLEMENTED. |
| Customer branded domains | `/dashboard/domains` | Deployment-wide short URL configuration, no domain model or customer endpoints. | NOT IMPLEMENTED for self-service DNS ownership, domain assignment and TLS. Domain page describes the operator-configured capability. |
| Customer billing | `/dashboard/billing`, pricing entry | Plans, `/billing`, receipt, checkout, portal and Stripe webhook · plans, subscriptions, manual payments, checkout locks and event IDs. | PARTIAL. Local manual lifecycle, plan quotas, signed webhook and receipt tests PASS. The live catalogue advertised monthly checkout for Pro and Premium. Real Stripe sandbox checkout/portal, failure reconciliation, refunds and invoice history require staged provider checks. Refund management and an application invoice ledger are absent from the route surface. |
| Staff overview and customer support | `/admin`, `/admin/customers` | `/management/overview`, customers collection/detail/update/reset, `/admin/stats`, legacy users · users, links, payment and subscription aggregates, logs. | PARTIAL. Roles and account-state controls PASS local samples. Live authorized read/backend counts BLOCKED. No customer deletion API. |
| Staff accounts and roles | `/admin/users` | `/management/staff`, setup links, roles · users, staff roles, tokens, audit records. | PARTIAL. Local tests cover roles, ID/user restrictions, invite/setup and revocation. Live signed-in role matrix BLOCKED. |
| Staff billing operations | `/admin/plans`, `/admin/subscriptions`, `/admin/payments` | Management plan, assignment, cancellation, payment record and void APIs · plans, subscriptions, manual payment references, audit records. | PARTIAL. Local permission and manual lifecycle tests PASS. Sandbox payment transitions BLOCKED. |
| Staff moderation and audit | `/admin/moderation`, `/admin/audit` | `/admin/links`, reports, disable, Bio moderation/history, `/management/audit` · reports, targets and admin audit logs. | PARTIAL. Bio has suspension/restoration and history. Short links lack durable disable history and abuse report triage (F06). |
| Superadmin platform settings | `/admin/settings` | `/management/settings`, branding upload/reset, `/site-settings`, `/site-assets/{file}` · encrypted settings and image storage. | PARTIAL. Local access/redaction/upload PASS. Live write, branding propagation and provider testing out of scope for read-only production audit. |
| Operational surfaces | `/robots.txt`, `/sitemap.xml`, API `/up`, API `/openapi.yaml` | Nuxt Nitro, Laravel health, static OpenAPI · queued worker/prune commands. | PARTIAL. All sampled HTTP surfaces 200. Spec omissions F07 and operational proof F14. |

## Data and metric contracts

- Staff overview counts users with the customer role and labels accounts with `status=active` active customers. This is an account state, with no last-activity condition. Active subscriptions use active/trialing plus date windows. Expiring soon uses an upcoming seven-day bounds check. Monthly paid manual amounts are grouped by currency and hidden without payment-view permission. Stripe revenue and recent registration trend are absent from that view. The legacy stats endpoint counts all users and links, sums stored link clicks, and counts open reports. Production database reconciliation is BLOCKED.
- Short-code and alias indexes are unique. The migration sets binary collation for the MySQL driver. The isolated MariaDB driver run used case-insensitive collation and failed the alias case test. Bio username uniqueness uses a stored lowercased value and was tested with two API processes on SQLite. Subscription, manual payment and audit records have explicit FK behaviors. Production hard-delete and orphan semantics need a representative acceptance import and redacted query plans.
- Admin and dashboard shells run client-side by design. Browser protection is provided by route middleware, while API access is enforced on the server.

## Frontend public route expansion

The sitemap declares six feature routes, six audience routes and six resource articles.

- Feature slugs include link-in-bio, design, analytics, link-shortener, qr-codes, social-links.
- Audience slugs include creators, musicians, businesses, youtubers, podcasters, professionals.
- Resource slugs include link-tracking-strategy, how-url-shorteners-work, api-getting-started, utm-parameters-explained, understanding-click-analytics, link-security.
- Public dynamic routes include the short-code handoff, Bio profile, share image and outbound action. Availability depends on stored state.

## Laravel route register

Captured with artisan route:list --json on PHP 8.4. Each row is a route entry. The controller column omits namespaces.

| Method | Path | Handler | OpenAPI path match |
| --- | --- | --- | --- |
| GET, HEAD | `/@{username}/out/{blockKey}` | BioPublicController@outbound | Yes |
| POST | `/api/v1/abuse-reports` | AbuseReportController@store | Yes |
| GET, HEAD | `/api/v1/admin/abuse-reports` | AdminController@reports | Yes |
| GET, HEAD | `/api/v1/admin/bio-pages` | BioModerationController@index | Yes |
| GET, HEAD | `/api/v1/admin/bio-pages/{bioPage}` | BioModerationController@show | Parameter differs |
| PATCH | `/api/v1/admin/bio-pages/{bioPage}` | BioModerationController@update | Parameter differs |
| GET, HEAD | `/api/v1/admin/bio-pages/{bioPage}/history` | BioModerationController@history | Parameter differs |
| GET, HEAD | `/api/v1/admin/links` | AdminController@links | Yes |
| POST | `/api/v1/admin/links/{link}/disable` | AdminController@disable | Parameter differs |
| GET, HEAD | `/api/v1/admin/stats` | AdminController@stats | Yes |
| GET, HEAD | `/api/v1/admin/users` | AdminController@users | Yes |
| GET, HEAD | `/api/v1/analytics` | AnalyticsController@index | Yes |
| GET, HEAD | `/api/v1/api-tokens` | ApiTokenController@index | Yes |
| POST | `/api/v1/api-tokens` | ApiTokenController@store | Yes |
| DELETE | `/api/v1/api-tokens/{token}` | ApiTokenController@destroy | Yes |
| POST | `/api/v1/auth/email/verification-notification` | AuthController@resendVerification | Yes |
| POST | `/api/v1/auth/email/verification-proof` | VerificationController@consumeProof | Missing |
| POST | `/api/v1/auth/forgot-password` | AuthController@forgotPassword | Yes |
| GET, HEAD | `/api/v1/auth/google` | SocialAuthController@redirect | Missing |
| POST | `/api/v1/auth/login` | AuthController@login | Yes |
| POST | `/api/v1/auth/logout` | AuthController@logout | Yes |
| GET, HEAD | `/api/v1/auth/me` | AuthController@me | Yes |
| POST | `/api/v1/auth/register` | AuthController@register | Yes |
| POST | `/api/v1/auth/reset-password` | AuthController@resetPassword | Yes |
| POST | `/api/v1/auth/social/exchange` | SocialAuthController@exchange | Missing |
| GET, POST, HEAD | `/api/v1/auth/{provider}/callback` | SocialAuthController@callback | Missing |
| GET, HEAD | `/api/v1/auth/{provider}/redirect` | SocialAuthController@redirect | Missing |
| GET, HEAD | `/api/v1/billing` | BillingController@show | Missing |
| POST | `/api/v1/billing/checkout` | BillingController@checkout | Missing |
| POST | `/api/v1/billing/portal` | BillingController@portal | Missing |
| GET, HEAD | `/api/v1/billing/receipt` | BillingController@receipt | Missing |
| POST | `/api/v1/billing/stripe/webhook` | BillingController@webhook | Missing |
| GET, HEAD | `/api/v1/bio-capabilities` | Closure | Yes |
| GET, HEAD | `/api/v1/bio-page` | BioPageController@show | Yes |
| POST | `/api/v1/bio-page` | BioPageController@store | Yes |
| PATCH | `/api/v1/bio-page` | BioPageController@update | Yes |
| GET, HEAD | `/api/v1/bio-page/analytics` | BioPageController@analytics | Yes |
| POST | `/api/v1/bio-page/avatar` | BioAvatarController@store | Yes |
| DELETE | `/api/v1/bio-page/avatar` | BioAvatarController@destroy | Yes |
| POST | `/api/v1/bio-page/publish` | BioPageController@publish | Yes |
| GET, HEAD | `/api/v1/bio-page/qr` | BioPageController@qr | Yes |
| POST | `/api/v1/bio-page/unpublish` | BioPageController@unpublish | Yes |
| GET, HEAD | `/api/v1/bio-usernames/{username}/availability` | BioPageController@availability | Yes |
| GET, HEAD | `/api/v1/dashboard` | DashboardController | Yes |
| POST | `/api/v1/links` | LinkController@store | Yes |
| GET, HEAD | `/api/v1/links` | LinkController@index | Yes |
| GET, HEAD | `/api/v1/links/{link}` | LinkController@show | Parameter differs |
| PUT, PATCH | `/api/v1/links/{link}` | LinkController@update | Parameter differs |
| DELETE | `/api/v1/links/{link}` | LinkController@destroy | Parameter differs |
| GET, HEAD | `/api/v1/links/{link}/analytics` | AnalyticsController@show | Parameter differs |
| GET, HEAD | `/api/v1/links/{link}/qr` | QrCodeController | Parameter differs |
| GET, HEAD | `/api/v1/management/audit` | ManagementController@audit | Missing |
| GET, HEAD | `/api/v1/management/customers` | ManagementController@customers | Missing |
| GET, HEAD | `/api/v1/management/customers/{user}` | ManagementController@customer | Missing |
| PATCH | `/api/v1/management/customers/{user}` | ManagementController@updateCustomer | Missing |
| POST | `/api/v1/management/customers/{user}/password-reset` | ManagementController@resetPassword | Missing |
| GET, HEAD | `/api/v1/management/overview` | ManagementController@overview | Missing |
| GET, HEAD | `/api/v1/management/payments` | ManagementController@payments | Missing |
| POST | `/api/v1/management/payments` | ManagementController@recordPayment | Missing |
| POST | `/api/v1/management/payments/{payment}/void` | ManagementController@voidPayment | Missing |
| GET, HEAD | `/api/v1/management/plans` | ManagementController@plans | Missing |
| POST | `/api/v1/management/plans` | ManagementController@savePlan | Missing |
| PUT | `/api/v1/management/plans/{plan}` | ManagementController@savePlan | Missing |
| GET, HEAD | `/api/v1/management/roles` | StaffAccessController@roles | Missing |
| POST | `/api/v1/management/roles` | StaffAccessController@saveRole | Missing |
| PUT | `/api/v1/management/roles/{role}` | StaffAccessController@saveRole | Missing |
| GET, HEAD | `/api/v1/management/settings` | PlatformSettingsController@index | Missing |
| POST | `/api/v1/management/settings/branding/{kind}` | PlatformSettingsController@upload | Missing |
| DELETE | `/api/v1/management/settings/branding/{kind}` | PlatformSettingsController@resetImage | Missing |
| PUT | `/api/v1/management/settings/{section}` | PlatformSettingsController@update | Missing |
| GET, HEAD | `/api/v1/management/staff` | StaffAccessController@index | Missing |
| POST | `/api/v1/management/staff` | StaffAccessController@create | Missing |
| PATCH | `/api/v1/management/staff/{user}` | StaffAccessController@update | Missing |
| POST | `/api/v1/management/staff/{user}/setup` | StaffAccessController@setup | Missing |
| GET, HEAD | `/api/v1/management/subscriptions` | ManagementController@subscriptions | Missing |
| POST | `/api/v1/management/subscriptions` | ManagementController@assign | Missing |
| POST | `/api/v1/management/subscriptions/{subscription}/cancel` | ManagementController@cancel | Missing |
| GET, HEAD | `/api/v1/package-feed.{format}` | PackageFeedController@show | Missing |
| GET, HEAD | `/api/v1/plans` | BillingController@plans | Missing |
| PATCH | `/api/v1/profile` | ProfileController@update | Yes |
| PUT | `/api/v1/profile/password` | ProfileController@password | Yes |
| GET, HEAD | `/api/v1/public/bio-avatars/{file}` | BioAvatarController@image | Yes |
| GET, HEAD | `/api/v1/public/bio-pages/{username}` | BioPublicController@show | Yes |
| POST | `/api/v1/public/bio-pages/{username}/views` | BioPublicController@view | Yes |
| GET, HEAD | `/api/v1/site-assets/{file}` | PlatformSettingsController@image | Missing |
| GET, HEAD | `/api/v1/site-settings` | PlatformSettingsController@publicSettings | Missing |
| GET, HEAD | `/api/v1/tracking-settings` | CustomerTrackingController@show | Missing |
| PUT | `/api/v1/tracking-settings` | CustomerTrackingController@update | Missing |
| GET, HEAD | `/email/verify/{id}/{hash}` | VerificationController | Outside spec |
| GET, HEAD | `/sanctum/csrf-cookie` | CsrfCookieController@show | Outside spec |
| GET, HEAD | `/storage/{path}` | Closure | Outside spec |
| PUT | `/storage/{path}` | Closure | Outside spec |
| GET, HEAD | `/up` | Closure | Outside spec |
| GET, HEAD | `/{shortCode}` | RedirectController | Outside spec |

The runtime listed 94 route entries, including 87 under /api/v1. 42 versioned route entries have no matching OpenAPI path after normalizing placeholder names. A path match does not establish method, schema or authorization parity.
