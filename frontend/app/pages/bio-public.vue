<script setup lang="ts">
import { setResponseHeader, setResponseStatus } from 'h3'
import type { PublicBio } from '~/types/bio'
import { demoBioPage } from '~/utils/bioDemo'
definePageMeta({ path: '/@:username', layout: false })
const route = useRoute(), config = useRuntimeConfig(), { request } = useApi()
const username = String(route.params.username)
const { data, error } = await useAsyncData(`public-bio-${username}`, () => $fetch<{ data: PublicBio }>(`public/bio-pages/${encodeURIComponent(username)}`, { baseURL: import.meta.server ? config.apiBase : config.public.apiBase }))
// Home-page example addresses fall back to a built-in page when no real profile owns them.
const demoDocument = demoBioPage(username)
const demo = computed(() => !data.value?.data && Boolean(demoDocument))
const page = computed<PublicBio | undefined>(() => data.value?.data || (demoDocument ? { username: username.toLowerCase(), revision: 1, document: demoDocument, url: '' } : undefined))
const status = computed(() => (error.value as any)?.statusCode || (error.value as any)?.response?.status || 404)
if (import.meta.server) { const event = useRequestEvent(); if (event) { setResponseHeader(event, 'Cache-Control', 'no-store'); if (!page.value) { setResponseStatus(event, status.value); setResponseHeader(event, 'X-Robots-Tag', 'noindex, nofollow') } } }
const canonical = `${config.public.siteUrl.replace(/\/$/,'')}/@${username.toLowerCase()}`
useHead(() => ({ title: page.value?.document.profile.name ? `${page.value.document.profile.name} | 247.bd` : 'Page unavailable | 247.bd', titleTemplate: '%s', link: page.value ? [{rel:'canonical',href:canonical}] : [],
  // Tells search and answer engines this is a person's or brand's profile page.
  script: page.value && !demo.value ? [{ key: 'profile-schema', type: 'application/ld+json', innerHTML: JSON.stringify({ '@context': 'https://schema.org', '@type': 'ProfilePage', url: canonical, name: page.value.document.profile.name, description: page.value.document.profile.bio || undefined, mainEntity: { '@type': 'Thing', name: page.value.document.profile.name, alternateName: `@${page.value.username}`, description: page.value.document.profile.bio || undefined, url: canonical } }) }] : [] }))
useSeoMeta({ description: () => page.value?.document.profile.bio || 'Find all my links on 247.bd.', robots: () => page.value && !demo.value ? 'index, follow' : 'noindex, nofollow', ogTitle: () => page.value?.document.profile.name || '247.bd', ogDescription: () => page.value?.document.profile.bio, ogType: 'profile', ogUrl: canonical, ogImage: () => page.value && !demo.value ? `${canonical}/og.png?v=${page.value.revision}` : undefined, twitterCard: 'summary_large_image' })
const reportOpen = ref(false), reason = ref('spam'), details = ref(''), reportStatus = ref(''), reporting = ref(false)
async function report() { reporting.value=true; reportStatus.value=''; try { const r=await request<{message:string}>('abuse-reports',{method:'POST',body:{bio_username:username,reason:reason.value,details:details.value}});reportStatus.value=r.message;reportOpen.value=false } catch {reportStatus.value='Unable to send report. Please try again shortly.'}finally{reporting.value=false} }
onMounted(() => { if(page.value && !demo.value) request(`public/bio-pages/${encodeURIComponent(username)}/views`,{method:'POST'}).catch(()=>{}) })
</script>
<template>
  <div v-if="page"><AdvertisingConsent v-if="page.tracking" :config="page.tracking" :scope="`bio-${page.username.toLowerCase()}`" /><BioRenderer :document="page.document" :username="page.username" :branding="page.branding !== false" :api-base="config.public.apiBase.replace(/\/$/,'')" :direct="demo"><template #report><button v-if="!demo" @click="reportOpen=true">Report page</button><a v-else href="/register" class="underline">Example page · make your own free</a></template></BioRenderer><AdminDialog v-if="reportOpen" title="Report this page" @close="reportOpen=false"><form class="grid gap-3" @submit.prevent="report"><label for="report-reason">Reason</label><select id="report-reason" v-model="reason" class="rounded border p-2"><option v-for="r in ['spam','phishing','malware','illegal','other']" :key="r">{{ r }}</option></select><label for="report-details">Details (optional)</label><textarea id="report-details" v-model="details" maxlength="2000" rows="3" class="rounded border p-2" /><div class="flex gap-2"><button class="btn-primary" :disabled="reporting">Send report</button><button type="button" class="btn-secondary" @click="reportOpen=false">Cancel</button></div></form></AdminDialog><p v-if="reportStatus" role="status" class="fixed bottom-4 left-4 right-4 mx-auto max-w-md rounded-lg border bg-white p-4 text-sm text-slate-900 shadow">{{ reportStatus }}</p></div>
  <main v-else class="flex min-h-screen items-center justify-center bg-slate-50 p-6"><div class="max-w-md text-center"><AppLogo size="lg" /><h1 class="mt-5 text-2xl font-semibold">{{ status===410?'This page is unavailable':status>=500?'Temporarily unavailable':'Page not found' }}</h1><p class="mt-3 text-sm text-slate-600">{{ status>=500?'Please try again later.':'This page may be unpublished or no longer available.' }}</p><a href="/" class="btn-primary mt-6">Visit 247.bd</a></div></main>
</template>

