import type { Plan, PricingFeature } from '../types/billing'

export function comparisonGroups(plans: Plan[]) {
  const rows = new Map<string, PricingFeature>()
  for (const plan of plans) for (const row of plan.comparison_features || []) if (!rows.has(row.key)) rows.set(row.key, row)
  const groups = new Map<string, PricingFeature[]>()
  for (const row of rows.values()) groups.set(row.group, [...(groups.get(row.group) || []), row])
  return [...groups].map(([name, features]) => ({ name, features }))
}
export function featureFor(plan: Plan, key: string) { return plan.comparison_features?.find(row => row.key === key) }
export function featureStatus(feature?: PricingFeature) {
  if (!feature?.included) return 'unavailable'
  return feature.status === 'available' ? 'available' : 'upcoming'
}
export function planHighlights(plan: Plan) {
  const rows = (plan.comparison_features || []).filter(row => row.included)
  // Lead with what is live today, so a card never undersells the table below it.
  return [...rows.filter(row => featureStatus(row) === 'available').slice(0, 6), ...rows.filter(row => featureStatus(row) === 'upcoming').slice(0, 3)]
}
export type BillingInterval = 'month' | 'year'
/** A plan is only billed yearly when it has a yearly price; otherwise it falls back to monthly. */
export function billedYearly(plan: Plan, interval: BillingInterval) {
  return interval === 'year' && (plan.yearly_price ?? 0) > 0
}
export function planAmount(plan: Plan, interval: BillingInterval) {
  return billedYearly(plan, interval) ? plan.yearly_price : plan.monthly_price
}
/** Whole-percent saving of the yearly price against twelve monthly payments. */
export function yearlySaving(plan: Plan) {
  if (!plan.monthly_price || !plan.yearly_price) return 0
  return Math.max(0, Math.round((1 - plan.yearly_price / (plan.monthly_price * 12)) * 100))
}
export function planCheckout(plan: Plan, interval: BillingInterval) {
  return Boolean(billedYearly(plan, interval) ? plan.checkout_yearly : plan.checkout_monthly)
}
export function pricingDestination(plan: Plan, interval: BillingInterval = 'month') {
  if (plan.monthly_price === 0) return '/register'
  if (!planCheckout(plan, interval)) return `/contact?plan=${encodeURIComponent(plan.name)}`
  return `/dashboard/billing?plan=${plan.id}${billedYearly(plan, interval) ? '&interval=year' : ''}`
}
