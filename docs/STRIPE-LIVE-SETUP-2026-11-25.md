# Stripe live setup — 25 November 2026

Stripe payments are enabled in the live 247.bd admin panel. The owner supplied and saved the live secret key through the browser. Secret fields render blank after saving to retain the encrypted saved value. The webhook field's Configured indicator means it is present; no credential is recorded in this report.

## Verified configuration

- Account: acct_1Nt5fcHeWHrWnSb6 (Opaltechventures / merchant Opal Tech Ventures LLC). Live account API authentication succeeded, charges_enabled and details_submitted are true.
- Webhook: we_1Ufaw6HeWHrWnSb60IRmXQJt, enabled, https://api.247.bd/api/v1/billing/stripe/webhook. Events: customer.subscription.created, customer.subscription.updated, customer.subscription.deleted. API version: 2025-02-24.acacia.
- Stored signing secret matches the secret revealed on this exact Stripe destination; comparison used SHA-256 without logging either secret.
- Pro: USD 9.00 per month; product prod_Vgz3DJD1wSKDO0, recurring price price_1Ufb5dHeWHrWnSb6JZVkBoVS.
- Premium: USD 19.00 per month; product prod_Vgz42QrgmbB7HW, recurring price price_1Ufb62HeWHrWnSb6gGH5iBn1.
- Price mappings were saved through the existing Plans UI, which validates active price, amount, currency and interval against Stripe. Yearly prices remain custom/unconfigured. Starter remains free.

## Verification results and limits

Both Pro and Premium opened real hosted Stripe checkout pages for the authenticated owner's account. Stripe Adaptive Pricing offered BDT conversion with USD available. No card details or payment were submitted. Both unpaid verification sessions were explicitly expired afterward, and their temporary local plan-selection locks were removed. The owner's plan remains Starter with no subscription.

The live webhook rejects unsigned requests with HTTP 400. A manually signed replay of a real Stripe checkout.session.expired event from the owner's verification checkout returned HTTP 200 and received=true. Repeating the same event returned HTTP 200 while keeping one stripe_events record. This checks deployed signature validation, processing and deduplication without inventing a Stripe event or changing financial/subscription state. This was a manual signed replay, not Stripe-origin delivery of a paid subscription. Paid checkout, automatic subscription-webhook delivery, renewal, cancellation and paid-conversion reporting still require actual transactions; none are claimed verified by the no-charge checks.

## Dedicated billing portal

The shared account's default portal displayed Seller Contacts. A separate non-default portal configuration was created for 247.bd: bpc_1UfcELHeWHrWnSb6UZHqKgO7. The account default and other sites' configurations were preserved.

The new configuration shows 247 BD subscription billing and returns to https://247.bd/dashboard/billing. It enables invoice history, payment-method updates, billing email/address updates, and cancellation at period end. Subscription plan updates are disabled to avoid exposing unrelated shared-account products. The rendered portal was verified from the site's Manage Stripe billing button.

BillingController now passes the configured services.stripe.portal_configuration_id when creating a portal session, while preserving the former default behavior if it is absent. The ID is stored in the existing encrypted Stripe settings payload and survives subsequent admin saves. A version increment prevents stale admin writes. No schema migration or frontend rebuild was needed.

Full backend suite passed: 123 tests, 956 assertions. The new regression covers explicit portal configuration and fallback behavior; HTTP is mocked and stray requests are blocked. Log: output/tracking-release-20261125/backend-stripe-portal-final.log.

The deployed BillingController was guarded against the previously deployed SHA-256 and verified after copying: 628394a662b1dad6268197ee2ae8b5e5af29aff0466ce5fcde5fa751ed0cb402. The prior controller and encrypted Stripe settings before-image remain private under /home/u246888667/domains/247.bd/tracking-release-20261125/backup. Clean scoped release source and manifest were updated under output/tracking-release-20261125.

No Git push was performed for this setup.
