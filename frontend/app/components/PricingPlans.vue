<script setup lang="ts">
import { computed, ref } from 'vue'
import type { Plan } from '~/types/billing'
import { money } from '~/utils/billing'
import { billedYearly, comparisonGroups, featureFor, planAmount, planCheckout, planIncluded, planSummary, pricingDestination, yearlySaving } from '~/utils/pricing'
import type { BillingInterval } from '~/utils/pricing'
import type { ApiEnvelope } from '~/types/api'
import { behaviourDelivered } from '~/utils/tracking'
const props = defineProps<{ plans: Plan[] }>()
const groups = computed(() => comparisonGroups(props.plans))
// The currency code is shown beside every price, so “$0.00” is never left unlabelled.
const interval = ref<BillingInterval>('month')
const hasYearly = computed(() => props.plans.some(plan => (plan.yearly_price ?? 0) > 0))
const bestSaving = computed(() => Math.max(0, ...props.plans.map(yearlySaving)))
const period = (plan: Plan) => billedYearly(plan, interval.value) ? 'year' : 'month'
const price = (plan: Plan) => { const amount = planAmount(plan, interval.value); return money(amount, plan.currency) }
const billingNote = (plan: Plan) => plan.monthly_price === 0 ? 'Free forever · no card needed.' : plan.monthly_price === null ? 'Let’s find the right fit.' : billedYearly(plan, interval.value) ? `Billed yearly${yearlySaving(plan) ? ` · save ${yearlySaving(plan)}%` : ''}` : 'Billed monthly'
const cta = (plan: Plan) => plan.monthly_price === 0 ? 'Get started free' : planCheckout(plan, interval.value) ? 'Choose ' + plan.name : 'Contact us about ' + plan.name
// A signed-in customer goes straight to Stripe; everyone else follows the link (sign in first, then billing).
const { request } = useApi()
const token = useCookie<string | null>('url_shortener_auth_token')
const opening = ref<number | null>(null)
const failure = ref<{ plan: number, message: string } | null>(null)
async function choose(event: MouseEvent, plan: Plan) {
  // A new-tab or modified click keeps the browser's own behaviour.
  if (event.button || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
  event.preventDefault()
  if (opening.value !== null) return
  if (!token.value || !plan.monthly_price || !planCheckout(plan, interval.value)) { await navigateTo(pricingDestination(plan, interval.value)); return }
  opening.value = plan.id
  failure.value = null
  try {
    const result = await request<ApiEnvelope<{ url: string }>>('billing/checkout', { method: 'POST', body: { plan_id: plan.id, interval: period(plan) } })
    // begin_checkout was recorded by the request above: let the tags send it before the browser leaves for Stripe.
    await behaviourDelivered()
    await navigateTo(result.data.url, { external: true })
  } catch (error: any) {
    if (error?.status === 401 || error?.statusCode === 401) { await navigateTo(pricingDestination(plan, interval.value), { external: true }); return }
    failure.value = { plan: plan.id, message: error?.data?.message || 'Checkout could not be started. Please try again.' }
    opening.value = null
  }
}
// Opening one card's full list opens them all, so the cards stay level and comparable.
const expanded = ref(false)
const summaryTitle = (index: number) => { const previous = props.plans[index - 1]; return previous && planSummary(props.plans[index]!, previous).some(row => !featureFor(previous, row.key)?.included) ? `Everything in ${previous.name}, plus:` : 'Your essentials, in one place:' }
const faqs = [
  ['Can I start for free?', 'Yes. Starter is free and includes the core tools to build, publish and share your bio page.'],
  ['What does UPCOMING mean?', 'The feature is planned for that plan and is not available yet. An UPCOMING badge is not a promise of a release date. Choose a plan based on the tools available today.'],
  ['Can I pay yearly?', 'Yes, where a plan shows a yearly price. Paying yearly costs less than twelve monthly payments, and you are billed once for the whole year.'],
  ['How do I pay for a paid plan?', 'Use the plan button to continue. You pay securely by card through Stripe. If a button says “Contact us” instead, message our team and we will set up your subscription.'],
  ['Will a pricing change affect my current subscription?', 'Your existing subscription keeps its recorded price for its current term. The team can explain any future renewal changes before you agree to them.'],
]
</script>
<template>
  <div class="pricing-content">
    <div v-if="!plans.length" class="pricing-empty">No public plans are available right now. <NuxtLink to="/contact">Contact us</NuxtLink>.</div>
    <div v-if="plans.length && hasYearly" class="pricing-interval" role="group" aria-label="Billing period"><button type="button" :aria-pressed="interval==='month'" @click="interval='month'">Monthly</button><button type="button" :aria-pressed="interval==='year'" @click="interval='year'">Yearly<span v-if="bestSaving"> · save {{ bestSaving }}%</span></button></div>
    <div v-if="plans.length" class="pricing-plan-grid" :style="{'--plan-count':plans.length}">
      <article v-for="(plan, index) in plans" :key="plan.id" class="pricing-plan" :class="{'pricing-plan-pro':plan.slug==='pro'}">
        <span v-if="plan.slug==='pro'" class="pricing-recommended">✦ Recommended</span>
        <header><h2>{{ plan.name }}</h2></header>
        <div class="pricing-plan-body">
          <p class="pricing-amount">{{ price(plan) }}<span v-if="plan.monthly_price!==null">{{ plan.currency }} / {{ period(plan) }}</span></p>
          <p class="pricing-billing-note">{{ billingNote(plan) }}</p>
          <p class="pricing-billing-note">{{ plan.tracking_limit ?? 0 }} active tracking {{ (plan.tracking_limit ?? 0) === 1 ? 'ID' : 'IDs' }}</p><p class="pricing-description">{{ plan.description }}</p>
          <a :href="pricingDestination(plan, interval)" data-track-event="select_plan" :data-plan-id="plan.id" :data-interval="period(plan)" class="pricing-plan-button" :aria-busy="opening===plan.id" @click="choose($event, plan)">{{ opening===plan.id ? 'Opening Stripe…' : cta(plan) }} <span aria-hidden="true">↗</span></a>
          <p v-if="failure?.plan===plan.id" class="pricing-plan-error" role="alert">{{ failure.message }} <NuxtLink to="/dashboard/billing">Open billing</NuxtLink></p>
          <div class="pricing-plan-features"><p>{{ summaryTitle(index) }}</p><ul v-if="planIncluded(plan).length"><li v-for="feature in planSummary(plan, plans[index-1])" :key="feature.key"><span>{{ feature.label }}</span><PricingFeatureValue :feature="feature"/></li></ul><ul v-else><li v-for="feature in plan.features" :key="feature">{{ feature }}</li></ul><details v-if="planIncluded(plan).length > planSummary(plan, plans[index-1]).length" class="pricing-plan-more" :open="expanded" @toggle="expanded = ($event.target as HTMLDetailsElement).open"><summary><span class="pricing-more-closed">Show all {{ planIncluded(plan).length }} features</span><span class="pricing-more-open">Hide the full list</span><span aria-hidden="true" class="pricing-more-icon">+</span></summary><ul><li v-for="feature in planIncluded(plan)" :key="feature.key"><span>{{ feature.label }}</span><PricingFeatureValue :feature="feature"/></li></ul></details></div>
          <a href="#compare-plans" class="pricing-details-link">See every feature ↓</a>
        </div>
      </article>
    </div>
    <p v-if="plans.length" class="pricing-honesty"><span class="pricing-upcoming">UPCOMING</span> Planned features aren’t available yet. Compare what’s live before choosing your plan.</p>
    <section v-if="plans.length" id="compare-plans" class="pricing-comparison" aria-labelledby="comparison-title">
      <div class="pricing-section-heading"><p class="creator-eyebrow">THE DETAILS MAKE THE DIFFERENCE</p><h2 id="comparison-title">Find your perfect fit.</h2><p>All the features. All in one place.</p></div>
      <p class="pricing-scroll-hint">Swipe across the table to compare plans →</p>
      <div class="pricing-table-scroll" role="region" aria-label="Plan feature comparison" tabindex="0"><table class="pricing-table"><caption class="sr-only">247.bd plan prices and feature availability</caption><thead><tr><th scope="col">Compare plans</th><th v-for="plan in plans" :key="plan.id" scope="col" :class="{'pricing-pro-column':plan.slug==='pro'}"><strong>{{ plan.name }}</strong><span>{{ price(plan) }}{{ plan.monthly_price!==null?' '+plan.currency+' / '+period(plan):'' }}</span><a :href="pricingDestination(plan, interval)" @click="choose($event, plan)">{{ opening===plan.id ? 'Opening Stripe…' : cta(plan) }} ↗</a></th></tr></thead><tbody v-for="group in groups" :key="group.name"><tr class="pricing-group"><th scope="colgroup" :colspan="plans.length+1">{{ group.name }}</th></tr><tr v-for="feature in group.features" :key="feature.key"><th scope="row">{{ feature.label }}</th><td v-for="plan in plans" :key="plan.id" :class="{'pricing-pro-column':plan.slug==='pro'}"><PricingFeatureValue :feature="featureFor(plan,feature.key)"/></td></tr></tbody></table></div>
      <p v-if="!groups.length" class="pricing-empty">The detailed comparison is being updated. See the plan highlights above.</p>
      <p class="pricing-table-note">✓ Available today <span>— Not included</span><span class="pricing-upcoming">UPCOMING</span> Planned addition · not available yet.</p>
    </section>
    <section class="pricing-faq" aria-labelledby="pricing-faq-title"><h2 id="pricing-faq-title">Good questions. <br>Clear answers.</h2><div><details v-for="[question,answer] in faqs" :key="question"><summary>{{ question }}<span aria-hidden="true">+</span></summary><p>{{ answer }}</p></details></div></section>
    <section class="pricing-final"><span aria-hidden="true">✳</span><h2>Your world. <br>Your next chapter.</h2><p>Put everything you share in one beautiful place.</p><NuxtLink to="/register" class="pricing-plan-button">Create your free page ↗</NuxtLink></section>
  </div>
</template>
