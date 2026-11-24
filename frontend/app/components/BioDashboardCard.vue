<script setup lang="ts">
import type { BioPage, BioInsights } from '~/types/bio'
const {enabled,load}=useBioCapability(), {request}=useApi()
const page=ref<BioPage|null>(null), totals=ref<BioInsights|null>(null), loading=ref(true), error=ref('')
const insightsError = ref('')
async function fetchInsights() {
  insightsError.value = ''
  try { totals.value = (await request<{data:BioInsights}>('bio-page/analytics',{timeout:10000,retry:0})).data }
  catch { insightsError.value = 'Insights could not be loaded. You can still edit your page.' }
}
async function fetchPage() {
  loading.value = true; error.value = ''; totals.value = null; insightsError.value = ''
  try {
    await load()
    if (!enabled.value) return
    page.value = (await request<{data:BioPage|null}>('bio-page',{timeout:10000,retry:0})).data
    if (page.value) void fetchInsights()
  } catch { error.value = 'Your page summary could not be loaded.' }
  finally { loading.value = false }
}
onMounted(fetchPage)
const steps=computed(()=>[{title:'Make it yours',text:'Add your name, bio and favorite links.',to:'/dashboard/bio',done:!!page.value?.draft_document.profile.name},{title:'Find your look',text:'Choose a template and customize your design.',to:'/dashboard/bio?section=appearance',done:!!page.value&&page.value.draft_document.appearance.theme!=='minimal'},{title:'Share your world',text:'Publish your page and share it everywhere.',to:'/dashboard/share',done:page.value?.status==='published'}])
</script>
<template><section v-if="enabled" class="creator-overview"><p v-if="loading" role="status">Loading your page…</p><div v-else-if="error" role="alert"><p>{{ error }}</p><button class="btn-secondary mt-3" @click="fetchPage">Try again</button></div><template v-else><div class="workspace-page-summary"><div class="workspace-page-icon" aria-hidden="true">✳</div><div><p class="workspace-kicker">MY 247URL PAGE</p><h2>{{ page ? page.draft_document.profile.name || `@${page.username}` : 'Your world deserves a home.' }}</h2><p>{{ page ? page.url : 'Bring your content, links and socials together.' }}</p><span v-if="page" class="workspace-status">{{ page.status }}</span></div><NuxtLink to="/dashboard/bio" class="btn-primary">{{ page?'Edit your page':'Create your page' }} ↗</NuxtLink></div><div class="workspace-setup-cards"><NuxtLink v-for="(step,i) in steps" :key="step.title" :to="step.to"><span>{{ step.done?'✓':`0${i+1}` }}</span><h3>{{ step.title }}</h3><p>{{ step.text }}</p><b aria-hidden="true">↗</b></NuxtLink></div><p v-if="insightsError" role="status">{{ insightsError }} <button class="text-brand" @click="fetchInsights">Retry insights</button></p><div v-if="totals" class="workspace-page-metrics"><div><small>Page views</small><strong>{{ totals.views.toLocaleString() }}</strong></div><div><small>Link clicks</small><strong>{{ totals.clicks.toLocaleString() }}</strong></div><div><small>Engagement</small><strong>{{ totals.engagement_rate }}%</strong></div><NuxtLink to="/dashboard/bio-insights">View insights ↗<small>Last 7 days · actual page activity</small></NuxtLink></div></template></section></template>
