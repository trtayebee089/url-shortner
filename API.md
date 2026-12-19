# API

The authoritative OpenAPI 3.1 document is [`backend/public/openapi.yaml`](backend/public/openapi.yaml). In production it can be served from `https://api.example.com/openapi.yaml` and imported into Swagger UI, Redoc, Postman, or an SDK generator.

All application endpoints are versioned below `/api/v1`. Authenticated calls use:

```http
Authorization: Bearer <sanctum-token>
Accept: application/json
```

Successful mutation responses use `{ "data": ..., "message": "..." }`. Laravel validation responses use status `422` with `message` and field-keyed `errors`. `401`, `403`, `404`, `410`, and `429` retain their standard meanings.

Core resources:

- `POST /auth/register`, `/auth/login`, `/auth/logout`
- `POST /auth/forgot-password`, `/auth/reset-password`
- `GET /auth/me`
- `POST /links` (anonymous when enabled; authenticated requests create an owned link)
- `GET /links`
- `GET|PATCH|DELETE /links/{id}`
- `GET /analytics?period=7d|30d|90d` (account-wide owned-link aggregates)
- `GET /links/{id}/analytics?period=7d|30d|90d`
- `GET /links/{id}/qr`
- `PATCH /profile`, `PUT /profile/password`
- `GET|POST /api-tokens`, `DELETE /api-tokens/{id}`
- `POST /abuse-reports`

Admin-only routes live under `/api/v1/admin` and require both Sanctum authentication and the `admin` role.

Browser traffic uses the public Laravel API base and the API's existing expiring Sanctum bearer-token contract. The Nuxt client stores the current login token in a Secure, SameSite=Strict first-party cookie and sends it only as an `Authorization: Bearer` header to the configured API origin. Integration tokens use `links:read`, `links:write`, and `analytics:read` only; those scoped tokens cannot manage profile credentials, mint more tokens, or access administration. Production CORS must list exact frontend origins and must not use a wildcard when credentials are enabled.

## Short-link analytics

Reporting dates and dashboard day and month counts use Asia/Dhaka. Period reports use retained click events, and the dashboard's lifetime click total includes archived clicks. The fields "click_history_limited" and "month_click_history_limited" indicate when a reporting window extends beyond retained event history.

The period field "unique_clicks" estimates distinct browser identities across the whole selected range. In an account report, the same identity is counted once across its links. The dashboard fields "unique_visitors" and "unique_visitors_period_days" use the most recent 90 calendar days or the shorter configured retention. The field "unidentified_visits" counts clicks without a deduplication key, including events collected before this change. Those clicks are included in click totals. Historical visitor identities cannot be reconstructed.

## Link-in-Bio beta API

The full request/response and lifecycle contracts are in [BIO_PAGE.md](BIO_PAGE.md#api-contracts). New owner routes are `GET|POST|PATCH /bio-page`, `POST /bio-page/publish`, `POST /bio-page/unpublish`, `POST|DELETE /bio-page/avatar`, `GET /bio-page/qr`, and `GET /bio-page/analytics?days=7|30`. All require an active verified account and the `account:manage` token ability. Stale draft versions and duplicate username claims return 409.

Discovery uses `GET /bio-capabilities`; availability uses `GET /bio-usernames/{username}/availability`. Public content/view routes are `GET /public/bio-pages/{username}` and `POST /public/bio-pages/{username}/views`; avatars use `GET /public/bio-avatars/{file}`. Public JSON excludes drafts and hidden actions.

`GET /@username/out/{blockKey}` is a main-host/API-host web route outside the versioned JSON namespace; it ignores visitor-supplied destinations. Staff can list/inspect pages, inspect history, and suspend/restore through `/admin/bio-pages`. Existing `/abuse-reports` accepts exactly one of `short_code` or `bio_username`, and staff report rows include `bio_username`. See the OpenAPI document for these additions.
