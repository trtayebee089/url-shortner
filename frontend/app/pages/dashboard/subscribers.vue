<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoPage('Subscribers', 'Email addresses collected from your 247.bd page.', '/dashboard/subscribers')
interface Subscriber { id: number; email: string; subscribed_at: string }
interface Result { data: { data: Subscriber[]; current_page: number; last_page: number; total: number } | null; meta: { allowed: boolean; has_page: boolean; webhook_url: string | null } }
const { request, requestBlob } = useApi(), { show } = useToast()
const page = ref(1), webhook = ref(''), failure = ref(''), busy = ref(''), exportFailure = ref('')
const { data, pending, error, refresh } = await useAsyncData('bio-subscribers', () => request<Result>('bio-page/subscribers', { query: { page: page.value } }), { watch: [page] })
watch(() => data.value?.meta.webhook_url, value => { webhook.value = value || '' }, { immediate: true })
const list = computed(() => data.value?.data)
const date = (value: string) => new Intl.DateTimeFormat('en', { dateStyle: 'medium' }).format(new Date(value.replace(' ', 'T') + 'Z'))
async function download(format: 'csv' | 'xlsx') {
  busy.value = format; exportFailure.value = ''
  try {
    const blob = await requestBlob('bio-page/subscribers/export', { query: { format } })
    const url = URL.createObjectURL(blob), anchor = document.createElement('a')
    anchor.href = url; anchor.download = `subscribers-${new Date().toISOString().slice(0, 10)}.${format}`; anchor.click()
    setTimeout(() => URL.revokeObjectURL(url), 1000)
  } catch { exportFailure.value = 'Unable to export subscribers. Please try again.' } finally { busy.value = '' }
}
async function remove(subscriber: Subscriber) {
  if (!confirm(`Remove ${subscriber.email} from your list?`)) return
  await request(`bio-page/subscribers/${subscriber.id}`, { method: 'DELETE' }); show('Subscriber removed.'); await refresh()
}
async function saveWebhook() {
  busy.value = 'webhook'; failure.value = ''
  try { const result = await request<{ message: string }>('bio-page/subscribers/webhook', { method: 'PUT', body: { webhook_url: webhook.value.trim() || null } }); show(result.message) } catch (e: any) { failure.value = e?.data?.errors?.webhook_url?.[0] || e?.data?.message || 'Unable to save the webhook.' } finally { busy.value = '' }
}
</script>
<template>
  <div class="dashboard-page max-w-[900px]">
    <h1 class="page-title">Subscribers</h1>
    <p class="mt-1 text-sm text-text-secondary">People who joined your email list from your page.</p>
    <LoadingState v-if="pending && !data" />
    <p v-else-if="error" class="surface mt-7 p-6" role="alert">Unable to load subscribers. <button class="text-brand" @click="refresh()">Try again</button></p>
    <template v-else-if="data">
      <section v-if="!data.meta.allowed" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">Email collection is a paid feature</h2><p class="mt-1 text-sm text-text-secondary">Your current plan does not include email collection. Sign-up forms are hidden from your page until you upgrade. Addresses you already collected stay here and can still be exported.</p><NuxtLink to="/dashboard/billing" class="btn-primary mt-4">See plans</NuxtLink></section>
      <section v-else-if="!data.meta.has_page" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">Create your page first</h2><p class="mt-1 text-sm text-text-secondary">Add an email sign-up block to your page to start collecting subscribers.</p><NuxtLink to="/dashboard/bio" class="btn-primary mt-4">Go to My page</NuxtLink></section>
      <section v-else-if="!list?.total" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">No subscribers yet</h2><p class="mt-1 text-sm text-text-secondary">In My page, choose “+ Email sign-up”, then publish. New subscribers appear here.</p><NuxtLink to="/dashboard/bio" class="btn-secondary mt-4">Edit my page</NuxtLink></section>
      <section v-if="list?.total" class="mt-7">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3"><h2 class="text-sm font-semibold">{{ list.total }} {{ list.total === 1 ? 'subscriber' : 'subscribers' }}</h2><div class="flex gap-2"><button class="btn-secondary" :disabled="!!busy" @click="download('csv')">{{ busy === 'csv' ? 'Exporting…' : 'Export CSV' }}</button><button class="btn-secondary" :disabled="!!busy" @click="download('xlsx')">{{ busy === 'xlsx' ? 'Exporting…' : 'Export Excel' }}</button></div></div>
        <p v-if="exportFailure" class="mb-3 text-sm text-danger" role="alert">{{ exportFailure }}</p>
        <div class="surface overflow-x-auto"><table class="admin-table"><thead><tr><th>Email</th><th>Joined</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody><tr v-for="subscriber in list.data" :key="subscriber.id"><td class="break-all">{{ subscriber.email }}</td><td>{{ date(subscriber.subscribed_at) }}</td><td class="text-right"><button class="text-danger" @click="remove(subscriber)">Remove</button></td></tr></tbody></table><AdminPagination :current="list.current_page" :last="list.last_page" :total="list.total" :pending="pending" @change="page = $event" /></div>
      </section>
      <section v-if="data.meta.allowed && data.meta.has_page" class="surface mt-5 p-5 sm:p-6">
        <h2 class="text-sm font-semibold">Send new subscribers to another tool</h2>
        <p class="mt-1 text-xs text-text-muted">Paste a webhook address from Zapier, Make or your own system. Each new subscriber is posted to it as JSON with their email, your page name and the time. Leave empty to turn this off.</p>
        <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="saveWebhook"><label class="flex-1"><span class="sr-only">Webhook address</span><input v-model="webhook" class="input" type="url" maxlength="2048" placeholder="https://hooks.example.com/…"></label><button class="btn-primary" :disabled="busy === 'webhook'">{{ busy === 'webhook' ? 'Saving…' : 'Save' }}</button></form>
        <p v-if="failure" class="mt-3 field-error" role="alert">{{ failure }}</p>
      </section>
    </template>
  </div>
</template>
