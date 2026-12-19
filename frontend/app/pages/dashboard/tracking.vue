<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { CustomerTracking, TrackingConfig } from '~/types/tracking'
definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoMeta({ title: 'Advertising tracking', robots: 'noindex, nofollow' })
const { request } = useApi()
const { data, pending, error, refresh } = await useAsyncData('customer-tracking', () => request<ApiEnvelope<CustomerTracking>>('tracking-settings'))
const form = ref<TrackingConfig>({ enabled: false, entries: [] })
watch(data, value => { if (value) form.value = { enabled: value.data.values.enabled, entries: value.data.values.entries.map(entry => ({ ...entry })) } }, { immediate: true })
const saving = ref(false), message = ref(''), failure = ref('')
async function save() {
  if (!data.value) return
  saving.value = true; message.value = ''; failure.value = ''
  try {
    const response = await request<ApiEnvelope<CustomerTracking>>('tracking-settings', { method: 'PUT', body: { ...form.value, version: data.value.data.version } })
    data.value = response; message.value = response.message || 'Tracking settings saved.'
  } catch (error: any) { failure.value = Object.values(error?.data?.errors || {}).flat().join(' ') || error?.data?.message || 'Unable to save tracking settings.' }
  finally { saving.value = false }
}
</script>
<template><div class="dashboard-page"><p class="workspace-kicker">UNDERSTAND YOUR AUDIENCE</p><h1 class="page-title">Advertising tracking</h1><p class="mt-3 text-text-secondary">Connect Meta, Google Ads, and TikTok to your published bio page.</p><LoadingState v-if="pending"/><p v-else-if="error" class="surface mt-6 p-6" role="alert">Unable to load tracking settings. <button @click="refresh()">Try again</button></p><form v-else-if="data" class="surface mt-7 max-w-4xl p-5 sm:p-8" @submit.prevent="save"><div class="mb-6 rounded-lg bg-surface2 p-4 text-sm"><strong>{{ data.data.plan_name }}</strong> · {{ data.data.limit }} active tracking IDs<NuxtLink to="/dashboard/billing" class="ml-3 text-brand">View packages →</NuxtLink></div><TrackingEditor v-model="form" :limit="data.data.limit" :disabled="saving"/><p v-if="failure" role="alert" class="mt-5 text-sm text-danger">{{ failure }}</p><p v-if="message" role="status" class="mt-5 text-sm text-success">{{ message }}</p><button class="btn-primary mt-6" :disabled="saving">{{ saving ? 'Saving…' : 'Save tracking settings' }}</button></form></div></template>

