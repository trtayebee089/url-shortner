<script setup lang="ts">
import type { Plan } from '~/types/billing'
import { money } from '~/utils/billing'
import { comparisonGroups, featureFor, planHighlights, pricingDestination } from '~/utils/pricing'
const props = defineProps<{ plans: Plan[] }>()
const groups = computed(() => comparisonGroups(props.plans))
const faqs = [
  ['Can I start for free?', 'Yes. Starter is free and includes the core tools to build, publish and share your bio page.'],
  ['What does UPCOMING mean?', 'The feature is planned for that plan and is not available yet. An UPCOMING badge is not a promise of a release date. Choose a plan based on the tools available today.'],
  ['How do paid plans work?', 'Use the plan button to continue. When online checkout is unavailable, contact our team to arrange a subscription and confirm the features you need.'],
  ['Will a pricing change affect my current subscription?', 'Your existing subscription keeps its recorded price for its current term. The team can explain any future renewal changes before you agree to them.'],
]
</script>
<template>
  <div class="pricing-content">
    <div v-if="!plans.length" class="pricing-empty">No public plans are available right now. <NuxtLink to="/contact">Contact us</NuxtLink>.</div>
    <div v-else class="pricing-plan-grid" :style="{'--plan-count':plans.length}">
      <article v-for="plan in plans" :key="plan.id" class="pricing-plan" :class="{'pricing-plan-pro':plan.slug==='pro'}">
        <span v-if="plan.slug==='pro'" class="pricing-recommended">✦ Recommended</span>
        <header><h2>{{ plan.name }}</h2></header>
        <div class="pricing-plan-body">
          <p class="pricing-amount">{{ money(plan.monthly_price,plan.currency) }}<span v-if="plan.monthly_price!==null">/ month</span></p>
          <p class="pricing-billing-note">{{ plan.monthly_price===0?'Free to get started.':plan.monthly_price===null?'Let’s find the right fit.':'Billed monthly · '+plan.currency }}</p>
          <p class="pricing-description">{{ plan.description }}</p>
          <NuxtLink :to="pricingDestination(plan)" class="pricing-plan-button">{{ plan.monthly_price===0?'Get started free':plan.checkout_monthly?'Choose '+plan.name:'Contact us about '+plan.name }} <span aria-hidden="true">↗</span></NuxtLink>
          <div class="pricing-plan-features"><p>{{ plan.monthly_price===0?'Your essentials, in one place:':'Available now, and what’s next:' }}</p><ul v-if="planHighlights(plan).length"><li v-for="feature in planHighlights(plan)" :key="feature.key"><span>{{ feature.label }}</span><PricingFeatureValue :feature="feature"/></li></ul><ul v-else><li v-for="feature in plan.features" :key="feature">{{ feature }}</li></ul></div>
          <a href="#compare-plans" class="pricing-details-link">See every feature ↓</a>
        </div>
      </article>
    </div>
    <p v-if="plans.length" class="pricing-honesty"><span class="pricing-upcoming">UPCOMING</span> Planned features aren’t available yet. Compare what’s live before choosing your plan.</p>
    <section v-if="plans.length" id="compare-plans" class="pricing-comparison" aria-labelledby="comparison-title">
      <div class="pricing-section-heading"><p class="creator-eyebrow">THE DETAILS MAKE THE DIFFERENCE</p><h2 id="comparison-title">Find your perfect fit.</h2><p>All the features. All in one place.</p></div>
      <p class="pricing-scroll-hint">Swipe across the table to compare plans →</p>
      <div class="pricing-table-scroll" role="region" aria-label="Plan feature comparison" tabindex="0"><table class="pricing-table"><caption class="sr-only">247 BD monthly plan prices and feature availability</caption><thead><tr><th scope="col">Compare plans</th><th v-for="plan in plans" :key="plan.id" scope="col" :class="{'pricing-pro-column':plan.slug==='pro'}"><strong>{{ plan.name }}</strong><span>{{ money(plan.monthly_price,plan.currency) }}{{ plan.monthly_price!==null?' / month':'' }}</span><NuxtLink :to="pricingDestination(plan)">{{ plan.monthly_price===0?'Start free':'Choose '+plan.name }} ↗</NuxtLink></th></tr></thead><tbody v-for="group in groups" :key="group.name"><tr class="pricing-group"><th scope="colgroup" :colspan="plans.length+1">{{ group.name }}</th></tr><tr v-for="feature in group.features" :key="feature.key"><th scope="row">{{ feature.label }}</th><td v-for="plan in plans" :key="plan.id" :class="{'pricing-pro-column':plan.slug==='pro'}"><PricingFeatureValue :feature="featureFor(plan,feature.key)"/></td></tr></tbody></table></div>
      <p v-if="!groups.length" class="pricing-empty">The detailed comparison is being updated. See the plan highlights above.</p>
      <p class="pricing-table-note">✓ Available today <span>— Not included</span><span class="pricing-upcoming">UPCOMING</span> Planned addition · not available yet.</p>
    </section>
    <section class="pricing-faq" aria-labelledby="pricing-faq-title"><h2 id="pricing-faq-title">Good questions.<br>Clear answers.</h2><div><details v-for="[question,answer] in faqs" :key="question"><summary>{{ question }}<span aria-hidden="true">+</span></summary><p>{{ answer }}</p></details></div></section>
    <section class="pricing-final"><span aria-hidden="true">✳</span><h2>Your world.<br>Your next chapter.</h2><p>Put everything you share in one beautiful place.</p><NuxtLink to="/register" class="pricing-plan-button">Create your free page ↗</NuxtLink></section>
  </div>
</template>
