<script setup lang="ts">
import type { PricingFeature } from '~/types/billing'
import { featureStatus } from '~/utils/pricing'
defineProps<{ feature?: PricingFeature }>()
</script>
<template><span v-if="featureStatus(feature)==='unavailable'" class="pricing-unavailable"><span aria-hidden="true">—</span><span class="sr-only">Not included</span></span><span v-else-if="featureStatus(feature)==='upcoming'" class="pricing-cell-content"><span v-if="feature?.value">{{ feature.value }}</span><span class="pricing-upcoming">UPCOMING</span></span><span v-else class="pricing-cell-content"><span v-if="feature?.value">{{ feature.value }}</span><template v-else><span class="pricing-check" aria-hidden="true">✓</span><span class="sr-only">Included</span></template></span></template>
