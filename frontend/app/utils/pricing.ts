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
  // Keep the top cards concise while giving planned additions equal visibility.
  return [...rows.filter(row => featureStatus(row) === 'available').slice(0, 3), ...rows.filter(row => featureStatus(row) === 'upcoming').slice(0, 3)]
}
export function pricingDestination(plan: Plan) {
  if (plan.monthly_price === 0) return '/register'
  return plan.checkout_monthly ? `/dashboard/billing?plan=${plan.id}` : `/contact?plan=${encodeURIComponent(plan.name)}`
}
