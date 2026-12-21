<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { Plan } from '~/types/billing'
import '~/assets/css/pricing.css'
useSeoPage('Pricing: free and paid plans', 'Start free, or choose a 247.bd plan from $3 a month. Pay monthly or save with yearly billing. Compare what each plan includes side by side.', '/pricing', { breadcrumbs: [['Pricing', '/pricing']] })
const { request } = useApi()
const { data, pending, error, refresh } = await useAsyncData('public-plans', () => request<ApiEnvelope<Plan[]>>('plans', { timeout: 10000, retry: 0 }))
const site = useSiteSettings(), config = useRuntimeConfig()
useHead(() => {
  const offers = (data.value?.data || []).filter(plan => plan.monthly_price !== null).map(plan => ({ '@type': 'Offer', name: plan.name, price: ((plan.monthly_price || 0) / 100).toFixed(2), priceCurrency: plan.currency, description: plan.monthly_price ? `Per month${plan.yearly_price ? `, or ${(plan.yearly_price / 100).toFixed(2)} ${plan.currency} per year` : ''}` : 'Free', url: new URL('/pricing', config.public.siteUrl).toString() }))
  return offers.length ? { script: [{ key: 'pricing-schema', type: 'application/ld+json', innerHTML: JSON.stringify({ '@context': 'https://schema.org', '@type': 'SoftwareApplication', name: site.value.name, applicationCategory: 'BusinessApplication', operatingSystem: 'Web', description: 'Link in bio pages, short links, QR codes and analytics.', offers }) }] } : {}
})
</script>
<template><div class="pricing-page"><section class="pricing-intro"><h1>Pick your plan. <br class="pricing-mobile-break"> Make it yours.</h1><p>A little space for you. A whole world of possibilities.</p></section><div v-if="pending" class="container-shell py-12"><LoadingState/></div><div v-else-if="error" role="alert" class="pricing-empty">Pricing is temporarily unavailable. <button @click="refresh()">Try again</button></div><PricingPlans v-else :plans="data?.data || []"/></div></template>
