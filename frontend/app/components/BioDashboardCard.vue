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
const completed=computed(()=>steps.value.filter(step=>step.done).length)
</script>
<template><section v-if="enabled" class="creator-overview"><p v-if="loading" role="status">Loading your page…</p><div v-else-if="error" role="alert"><p>{{ error }}</p><button class="btn-secondary mt-3" @click="fetchPage">Try again</button></div><template v-else><div class="workspace-page-summary"><div class="workspace-page-icon" aria-hidden="true">✳</div><div><p class="workspace-kicker">MY 247.bd PAGE</p><div class="workspace-page-heading"><h2>{{ page ? page.draft_document.profile.name || `@${page.username}` : 'Your world deserves a home.' }}</h2><span v-if="page" class="workspace-status" :data-status="page.status">{{ page.status }}</span></div><a v-if="page && page.status==='published'" :href="page.url" target="_blank" rel="noopener" class="workspace-page-url">{{ page.url.replace(/^https?:\/\//,'') }} <span aria-hidden="true">↗</span><span class="sr-only">(opens in a new tab)</span></a><p v-else>{{ page ? page.url.replace(/^https?:\/\//,'') : 'Bring your content, links and socials together.' }}</p></div><div class="workspace-page-actions"><CopyButton v-if="page && page.status==='published'" :text="page.url" label="Copy link" /><NuxtLink to="/dashboard/bio" class="btn-primary">{{ page?'Edit your page':'Create your page' }} ↗</NuxtLink></div></div><div class="workspace-setup-heading"><h2>{{ completed===steps.length ? 'Your page is set up' : 'Finish setting up your page' }}</h2><span>{{ completed }} of {{ steps.length }} done</span></div><div class="workspace-setup-cards"><NuxtLink v-for="(step,i) in steps" :key="step.title" :to="step.to" :class="{done:step.done}"><span>{{ step.done?'✓':i+1 }}</span><h3>{{ step.title }}<span v-if="step.done" class="sr-only"> (done)</span></h3><p>{{ step.text }}</p><b aria-hidden="true">↗</b></NuxtLink></div><p v-if="insightsError" role="status">{{ insightsError }} <button class="text-brand" @click="fetchInsights">Retry insights</button></p><div v-if="totals" class="workspace-page-metrics"><div><small>Page views</small><strong>{{ totals.views.toLocaleString() }}</strong></div><div><small>Link clicks</small><strong>{{ totals.clicks.toLocaleString() }}</strong></div><div><small>Engagement</small><strong>{{ totals.engagement_rate }}%</strong></div><NuxtLink to="/dashboard/bio-insights">View insights ↗<small>Last 7 days · actual page activity</small></NuxtLink></div></template></section></template>
