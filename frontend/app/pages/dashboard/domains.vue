<script setup lang="ts">
definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoPage('Custom domain', 'Show your 247.bd page on a domain you own.', '/dashboard/domains')
interface Domain { name: string; status: 'pending' | 'active'; txt_record: string | null; last_error: string | null; activated_at: string | null }
interface Result { data: { allowed: boolean; available: boolean; has_page: boolean; username: string | null; domain: Domain | null; dns: { target: string; type: 'A' | 'CNAME' } }; message?: string }
const { request } = useApi(), { show } = useToast()
const name = ref(''), busy = ref(''), failure = ref('')
const { data, pending, error, refresh } = await useAsyncData('bio-domain', () => request<Result>('bio-page/domain'))
const state = computed(() => data.value?.data)
const domain = computed(() => state.value?.domain)
// Names are shown in full: DNS providers differ on whether they want "links" or "links.example.com".
const records = computed(() => {
  if (!domain.value || !state.value) return []
  const rows: { type: string; host: string; value: string }[] = [{ type: state.value.dns.type, host: domain.value.name, value: state.value.dns.target }]
  if (domain.value.txt_record) rows.push({ type: 'TXT', host: domain.value.name, value: domain.value.txt_record })
  return rows
})
async function run(action: 'add' | 'check' | 'remove') {
  if (action === 'remove' && !confirm(`Disconnect ${domain.value?.name}? Your page stays available at its 247.bd address.`)) return
  busy.value = action; failure.value = ''
  try {
    const result = await request<Result>(action === 'check' ? 'bio-page/domain/check' : 'bio-page/domain', { method: action === 'remove' ? 'DELETE' : 'POST', body: action === 'add' ? { domain: name.value } : undefined })
    data.value = result; if (result.message) show(result.message); if (action !== 'check') name.value = ''
  } catch (e: any) {
    if (e?.data?.data) data.value = e.data
    failure.value = e?.data?.errors?.domain?.[0] || e?.data?.message || 'Something went wrong. Please try again.'
  } finally { busy.value = '' }
}
</script>
<template>
  <div class="dashboard-page max-w-[840px]">
    <h1 class="page-title">Custom domain</h1>
    <p class="mt-1 text-sm text-text-secondary">Show your page on a domain you own, such as <span class="font-medium">links.yourname.com</span>.</p>
    <LoadingState v-if="pending && !data" />
    <p v-else-if="error" class="surface mt-7 p-6" role="alert">Unable to load your domain. <button class="text-brand" @click="refresh()">Try again</button></p>
    <template v-else-if="state">
      <section v-if="!state.allowed" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">Custom domains are a paid feature</h2><p class="mt-1 text-sm text-text-secondary">Your current plan does not include a custom domain.<template v-if="domain"> {{ domain.name }} is paused and shows the main site until you upgrade.</template></p><div class="mt-4 flex flex-wrap gap-2"><NuxtLink to="/dashboard/billing" class="btn-primary">See plans</NuxtLink><button v-if="domain" class="btn-secondary" :disabled="!!busy" @click="run('remove')">Disconnect {{ domain.name }}</button></div></section>
      <section v-else-if="!state.available && !domain" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">Not available yet</h2><p class="mt-1 text-sm text-text-secondary">Custom domains are being set up. Please check back soon.</p></section>
      <section v-else-if="!state.has_page" class="surface mt-7 p-5 sm:p-6"><h2 class="text-sm font-semibold">Create your page first</h2><p class="mt-1 text-sm text-text-secondary">A custom domain shows your published page.</p><NuxtLink to="/dashboard/bio" class="btn-primary mt-4">Go to My page</NuxtLink></section>
      <section v-else-if="!domain" class="surface mt-7 p-5 sm:p-6">
        <h2 class="text-sm font-semibold">Connect a domain</h2>
        <p class="mt-1 text-xs text-text-muted">Use a domain or subdomain you already own. You will get the DNS records to set in the next step.</p>
        <form class="mt-4 flex flex-col gap-3 sm:flex-row" @submit.prevent="run('add')"><label class="flex-1"><span class="sr-only">Domain</span><input v-model="name" class="input" required maxlength="191" placeholder="links.yourname.com" autocapitalize="none" spellcheck="false"></label><button class="btn-primary" :disabled="busy === 'add'">{{ busy === 'add' ? 'Adding…' : 'Add domain' }}</button></form>
      </section>
      <section v-else class="surface mt-7 p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="break-all text-sm font-semibold">{{ domain.name }}</h2><span class="rounded-full px-2.5 py-1 text-xs font-semibold" :class="domain.status === 'active' ? 'bg-success-bg text-success' : 'bg-warning-bg text-warning'">{{ domain.status === 'active' ? 'Connected' : 'Waiting for DNS' }}</span></div>
        <p v-if="domain.status === 'active'" class="mt-3 text-sm text-text-secondary">Your page is shown at <a class="text-brand underline" :href="`https://${domain.name}`" target="_blank" rel="noopener">{{ domain.name }}</a>. Secure browsing (HTTPS) can take up to a few hours to start on a new domain. Keep the DNS records below in place.</p>
        <p v-else class="mt-3 text-sm text-text-secondary">Add these records where you manage this domain's DNS (your registrar or DNS provider), then check the connection. DNS changes can take up to an hour to spread. If your provider asks for a short name, use the part before your main domain, or @ when there is none.</p>
        <div class="mt-4 overflow-x-auto rounded-lg border border-border"><table class="admin-table"><thead><tr><th>Type</th><th>Name</th><th>Value</th><th><span class="sr-only">Copy</span></th></tr></thead><tbody><tr v-for="record in records" :key="record.type"><td>{{ record.type }}</td><td>{{ record.host }}</td><td class="break-all font-mono text-xs">{{ record.value }}</td><td class="text-right"><CopyButton :text="record.value" /></td></tr></tbody></table></div>
        <p v-if="domain.last_error && domain.status !== 'active'" class="mt-3 text-sm text-warning" role="status">{{ domain.last_error }}</p>
        <p v-if="failure" class="mt-3 field-error" role="alert">{{ failure }}</p>
        <div class="mt-5 flex flex-wrap gap-2"><button v-if="domain.status !== 'active'" class="btn-primary" :disabled="!!busy || !state.available" @click="run('check')">{{ busy === 'check' ? 'Checking…' : 'Check connection' }}</button><button class="btn-secondary" :disabled="!!busy" @click="run('remove')">{{ busy === 'remove' ? 'Removing…' : 'Disconnect' }}</button></div>
      </section>
      <p v-if="failure && !domain" class="mt-3 field-error" role="alert">{{ failure }}</p>
    </template>
  </div>
</template>
