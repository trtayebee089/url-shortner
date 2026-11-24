<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { Plan } from '~/types/billing'
import '~/assets/css/pricing.css'
useSeoPage('Pricing', 'Compare Starter, Pro and Premium. Start free, or choose a monthly 247 BD plan. See available and upcoming features side by side.', '/pricing')
const { request } = useApi()
const { data, pending, error, refresh } = await useAsyncData('public-plans', () => request<ApiEnvelope<Plan[]>>('plans', { timeout: 10000, retry: 0 }))
</script>
<template><div class="pricing-page"><section class="pricing-intro"><h1>Pick your plan.<br class="pricing-mobile-break"> Make it yours.</h1><p>A little space for you. A whole world of possibilities.</p></section><div v-if="pending" class="container-shell py-12"><LoadingState/></div><div v-else-if="error" role="alert" class="pricing-empty">Pricing is temporarily unavailable. <button @click="refresh()">Try again</button></div><PricingPlans v-else :plans="data?.data || []"/></div></template>
