import type { ApiEnvelope } from '../types/api'
import { safeCreatorIntent } from './creatorIntent'
import { behaviourDelivered } from './tracking'

export interface PlanChoice { plan_id: number; interval: 'month' | 'year' }
type ApiRequest = <T>(path: string, options?: any) => Promise<T>

/** The plan a visitor picked on the pricing page before signing in, read from their saved return address. */
export function planIntent(value: unknown): PlanChoice | null {
  const next = safeCreatorIntent(value)
  if (!next) return null
  const url = new URL(next, 'https://247.bd')
  const plan = url.searchParams.get('plan') || ''
  if (url.pathname !== '/dashboard/billing' || !/^[1-9]\d{0,8}$/.test(plan)) return null
  return { plan_id: Number(plan), interval: url.searchParams.get('interval') === 'year' ? 'year' : 'month' }
}

/** Starts Stripe checkout for a plan and leaves for Stripe. Throws when the API refuses the checkout. */
export async function openCheckout(request: ApiRequest, choice: PlanChoice) {
  const result = await request<ApiEnvelope<{ url: string }>>('billing/checkout', { method: 'POST', body: { plan_id: choice.plan_id, interval: choice.interval } })
  // begin_checkout was recorded by the request above: let the tags send it before the browser leaves for Stripe.
  await behaviourDelivered()
  await navigateTo(result.data.url, { external: true })
}

/**
 * Where a customer goes after signing in or signing up. One who picked a plan first goes straight to Stripe;
 * if checkout cannot start they land on the billing page, which explains why.
 */
export async function continueAfterAuth(request: ApiRequest, intent: { value: string | null }, fallback: string, options?: { replace?: boolean }) {
  const next = safeCreatorIntent(intent.value)
  const choice = planIntent(next)
  intent.value = null
  if (choice) {
    try { await openCheckout(request, choice); return } catch { /* fall through to the billing page */ }
  }
  await (options ? navigateTo(next || fallback, options) : navigateTo(next || fallback))
}
