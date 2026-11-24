# Authentication response fix — 3 November 2026

Current runtime, dependency updates and Git auto-deployment state: [release-readiness report](RELEASE-READINESS-2026-11-03.md). Earlier paragraphs below record the deployment at that stage.
User reported long waits after submitting login/registration forms.

## Evidence

Public probes: login HTML 0.44s, API health 0.28s, guest auth/me 0.26s. A private PHP 8.4 probe on production measured DB select 76ms, bcrypt hashing 265ms, bcrypt check 230ms, registration excluding mail transport 310ms, actual HTTPS login 291ms (200), and authenticated dashboard endpoint 28ms (200). SMTP TCP connection was 2ms, but the old mailer had no configured transport timeout. SMTP authentication/delivery time was not measured and no test mail was sent. The disposable timing account and tokens were removed in finally.

Code confirmed registration/resend waited for the synchronous verification notification before responding. Login itself was fast in the server probe; the browser route awaited dashboard data and auth requests had no timeout. The user's exact long login wait was not reproduced by the server-side test.

## Changes

- A queued verification notification keeps SMTP outside the registration/resend request, retries failed deliveries, and skips an already verified recipient.
- SMTP transport timeout defaults to 10 seconds. Email verification and bcrypt cost remain unchanged.
- Auth login/register requests use a 15-second timeout with no automatic retries; user lookup uses 10 seconds.
- Dashboard renders its existing loading state immediately while fetching summary data, with a 10-second request timeout.
- Verification page/resend copy describes background delivery accurately. Registration error guidance avoids repeating a possibly successful signup after a network timeout.

## Validation

104 backend tests / 782 assertions passed, including queue persistence without mail sending during registration, worker delivery with signed URL, and skipping delivery after verification. 41 frontend tests passed; scoped ESLint passed. Production frontend build (including TypeScript) passed.

## Deployment

Four backend files staged with SHA-256 checks and private before-images under bio-release-20261103-r1/backup/auth-before. Existing database worker processes the default queue every minute; email delivery may begin up to a minute after submission. No migration or credential changes. No Git commit/push. Earlier direct-source release retained for rollback. Existing Git auto-deploy branch contains older source and must be reconciled before a Git redeploy.

Backend installation completed with config cache refreshed and worker restart signalled. Post-install private probe confirmed SMTP timeout=10, bcrypt cost=12, database queue, registration excluding transport=365ms (201), actual HTTPS login=352ms (200), dashboard=44ms (200), and temporary account/tokens removed. All temporary diagnostic/install cron jobs removed. Frontend build 01a1a0e2-a78b-722f-b41d-5d6b350707db completed successfully in 53.9 seconds. Live login form verified in Chrome and screenshot saved to output/hostinger-auth-20261103/live-login.png. Local built app restarted on 127.0.0.1:3017.
