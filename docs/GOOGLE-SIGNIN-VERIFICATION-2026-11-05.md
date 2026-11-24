# Google sign-in verification — 5 November 2026

Google sign-in on https://247.bd is working. A real Google account sign-in completed through the live provider callback, authenticated the existing account, and opened its authorized administration and customer workspaces. Reloading both workspaces preserved the authenticated session.

## Verified live

1. Opened the real 247.bd login page and selected Continue with Google.
2. Google accepted the configured client and callback and displayed its account chooser.
3. Selected the same owner account used in previous release verification.
4. Google returned to `https://api.247.bd/api/v1/auth/google/callback`.
5. The application completed its browser-bound OAuth ticket exchange and landed on `/admin`, consistent with the account's existing superadmin role.
6. Reloaded `/admin` and confirmed authenticated access remained available.
7. Opened Customer workspace and confirmed the saved bio page and actual insights loaded.
8. Reloaded `/dashboard` and confirmed authenticated account controls remained available.

This was a live Google-provider round trip, not a mocked identity or a manually issued token. No roles, permissions, page content or billing configuration were edited. Signing in uses the application's normal social-account association and session-token behavior.

## Configuration findings

- The live authorization request already uses the supplied JSON's client ID and requests only `openid profile email`.
- The local backend client ID and secret already match the supplied JSON. Its callback is `http://localhost:8000/api/v1/auth/google/callback`, and the local frontend targets that API with frontend origin `http://localhost:3000`.
- The downloaded JSON's redirect list differs from the live API callback, but Google's current server-side client configuration accepted the actual live callback and completed sign-in.
- No production credential upload, callback rewrite, code deployment or Google Console change was needed.
- The credential JSON was treated as configuration data. Its secret was not printed or copied into documentation, frontend code or deployment artifacts.

## Automated verification

- Laravel SocialAuthTest: **11 tests passed, 150 assertions**. Includes new Google user creation, existing-account linking, Socialite token exchange and authenticated dashboard access, missing/invalid state, unverified email, provider failure and cancellation handling, plus Apple regressions.
- Frontend AuthExperience: **8 tests passed**, including provider navigation, OAuth ticket completion, safe callback errors and return to a selected template after authentication.
- A fresh Google account registration was not tested live; existing-account sign-in was verified live, and new-user behavior was covered by the backend tests.

## Credential source control

The supplied credential JSON was already committed in Git history (commit `b38e91b`, 1 October 2026). Added `**/client_secret_*.json` to `.gitignore` and staged only removal of that credential file from the index. The original local JSON remains on disk. No commit or push was performed.

Historical commits still contain the previous credential. Rotate its Google client secret if repository history has been shared or exposed; ignoring the current file does not remove historical copies. Rotation must be coordinated with the private server configuration so sign-in remains available.

Evidence: `output/google-signin-20261105/verification.json`, `live-google-signin.png`, `output/google-oauth-tests-20261105.txt`, and `output/google-frontend-auth-tests-20261105.txt`. The screenshot shows the authenticated live customer workspace after refresh; the profile summary was still loading at capture time and was observed fully loaded before that refresh.

Reference: https://developers.google.com/identity/protocols/oauth2/web-server
