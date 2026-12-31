<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'
import type { PublicSiteSettings } from '~/composables/useSiteSettings'
import type { TrackingConfig } from '~/types/tracking'

import { settingsGroups } from '~/composables/useAccess'
import type { SettingsSection as Section } from '~/composables/useAccess'

definePageMeta({ layout: 'admin', middleware: 'management' })
const route = useRoute()
const group = settingsGroups.find(item => item.id === String(route.params.group).toLowerCase())
if (!group) throw createError({ statusCode: 404, statusMessage: 'Settings page not found', fatal: true })
useSeoMeta({ title: `${group.label} · Settings` })
interface SectionData { values: Record<string, any>; version: number; configured_in_admin: boolean }
interface SettingsData { site: SectionData; branding: SectionData; stripe: SectionData; smtp: SectionData; tracking: SectionData; feed: SectionData; hosting: SectionData; followups: SectionData; followup_messages: { key: string; label: string; timed: boolean; sent: number }[]; public: PublicSiteSettings; stripe_webhook_url: string; feed_urls: { xml: string; csv: string } }
const { request } = useApi()
const publicSite = useSiteSettings()
const tabs: { id: Section; label: string; description: string }[] = [
  { id: 'site', label: 'Site details', description: 'Your site name, support contacts, and footer.' },
  { id: 'branding', label: 'Branding', description: 'The logo and favicon used throughout your site.' },
  { id: 'stripe', label: 'Stripe payments', description: 'Online payments and webhook credentials.' },
  { id: 'smtp', label: 'SMTP connection', description: 'The SMTP connection used for account emails.' },
  { id: 'tracking', label: 'Advertising and analytics tags', description: 'Connect Meta Pixel, Google Tag Manager, Google Ads and TikTok to your website and app events.' },
  { id: 'feed', label: 'Package product feed', description: 'Automatic XML and CSV product feeds of your current subscription packages.' },
  { id: 'hosting', label: 'Custom domains', description: 'Connects customers’ own domains to their pages through your Hostinger account.' },
  { id: 'followups', label: 'Follow-up emails', description: 'Once an hour, customers who stalled get one reminder each: email not confirmed, nothing created, page not published, checkout or payment not finished, plan ended.' },
]
const saved = ref<SettingsData | null>(null)
const forms = reactive<Record<Section, Record<string, any>>>({ site: {}, branding: {}, stripe: {}, smtp: {}, tracking: { enabled: false, entries: [] }, feed: {}, hosting: {}, followups: {} })
const trackingForm = computed<TrackingConfig>({ get: () => forms.tracking as TrackingConfig, set: value => { forms.tracking = value } })
const pending = ref(true), saving = ref(false), failure = ref(''), message = ref('')
const files = reactive<{ logo: File | null; favicon: File | null }>({ logo: null, favicon: null })
function accept(data: SettingsData, section?: Section) {
  saved.value = data
  for (const key of (section ? [section] : ['site', 'branding', 'stripe', 'smtp', 'tracking', 'feed', 'hosting', 'followups']) as Section[]) {
    forms[key] = { ...data[key].values }
    if (key === 'stripe') { forms.stripe.secret = ''; forms.stripe.webhook_secret = '' }
    if (key === 'smtp') forms.smtp.password = ''
    if (key === 'hosting') forms.hosting.api_token = ''
  }
  publicSite.value = data.public
}
function errorText(error: any) { return Object.values(error?.data?.errors || {}).flat().join(' ') || error?.data?.message || 'Unable to save settings. Please try again.' }
async function load() {
  pending.value = true; failure.value = ''
  try { accept((await request<ApiEnvelope<SettingsData>>('management/settings')).data) }
  catch (error) { failure.value = errorText(error) }
  finally { pending.value = false }
}
async function save(section: 'site' | 'stripe' | 'smtp' | 'tracking' | 'feed' | 'hosting' | 'followups') {
  if (!saved.value) return
  saving.value = true; failure.value = ''; message.value = ''
  try {
    const response = await request<ApiEnvelope<SettingsData>>(`management/settings/${section}`, { method: 'PUT', body: { ...forms[section], version: saved.value[section].version } })
    accept(response.data, section); message.value = response.message || 'Settings saved.'
  } catch (error) { failure.value = errorText(error) }
  finally { saving.value = false }
}
function selectImage(kind: 'logo' | 'favicon', event: Event) {
  files[kind] = (event.target as HTMLInputElement).files?.[0] || null
}
async function imageAction(kind: 'logo' | 'favicon', reset = false) {
  if (!saved.value || (!reset && !files[kind])) return
  const body = new FormData()
  body.set('version', String(saved.value.branding.version))
  if (!reset) body.set('image', files[kind]!)
  saving.value = true; failure.value = ''; message.value = ''
  try {
    const response = await request<ApiEnvelope<SettingsData>>(`management/settings/branding/${kind}`, { method: reset ? 'DELETE' : 'POST', body: reset ? { version: saved.value.branding.version } : body })
    accept(response.data, 'branding'); files[kind] = null; message.value = response.message || 'Branding saved.'
  } catch (error) { failure.value = errorText(error) }
  finally { saving.value = false }
}
const siteFields = [
  { key: 'name', label: 'Site name', type: 'text', max: 80, required: true },
  { key: 'tagline', label: 'Tagline', type: 'text', max: 240 },
  { key: 'support_email', label: 'Support email', type: 'email', max: 254, required: true },
  { key: 'abuse_email', label: 'Abuse reporting email', type: 'email', max: 254, required: true },
  { key: 'phone', label: 'Contact phone', type: 'tel', max: 60 },
  { key: 'copyright', label: 'Copyright name', type: 'text', max: 120, required: true },
]
const smtpFields = [
  { key: 'host', label: 'SMTP host', type: 'text', required: true },
  { key: 'port', label: 'Port', type: 'number', required: true },
  { key: 'username', label: 'Username', type: 'text' },
  { key: 'password', label: 'Password', type: 'password' },
  { key: 'from_address', label: 'From email address', type: 'email', required: true },
  { key: 'from_name', label: 'From name', type: 'text', required: true },
]
onMounted(load)
</script>

<template>
  <div>
    <p class="eyebrow">Settings</p><h1 class="page-title mt-2">{{ group!.label }}</h1>
    <p class="mt-2 max-w-2xl text-sm text-text-secondary">{{ group!.description }}</p>
    <LoadingState v-if="pending" class="mt-8" />
    <template v-else>
      <div v-if="failure" class="mt-6 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ failure }} <button v-if="!saved" class="ml-2 underline" @click="load">Try again</button></div>
      <p v-if="message" class="mt-6 rounded-xl border border-green-200 bg-green-50 p-4 text-sm text-green-800" role="status">{{ message }}</p>
      <div v-if="saved" class="mt-8 max-w-4xl space-y-6">
        <section v-for="active in group!.sections" :key="active" class="surface min-w-0 p-5 sm:p-8">
          <div class="flex flex-wrap items-center justify-between gap-3"><h2 class="text-xl font-semibold">{{ tabs.find(tab => tab.id === active)?.label }}</h2><span class="badge-brand">{{ saved[active].configured_in_admin ? 'Managed here' : 'Current defaults' }}</span></div>
          <p class="mt-2 text-sm text-text-secondary">{{ tabs.find(tab => tab.id === active)?.description }}</p>

          <form v-if="active === 'site'" class="mt-8 space-y-6" @submit.prevent="save('site')">
            <div class="grid gap-5 sm:grid-cols-2"><label v-for="field in siteFields" :key="field.key" class="settings-field"><span>{{ field.label }}</span><input v-model="forms.site[field.key]" :type="field.type" :maxlength="field.max" :required="field.required" :disabled="saving"></label></div>
            <label class="settings-field"><span>Contact address</span><textarea v-model="forms.site.address" rows="3" maxlength="500" :disabled="saving" /></label>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save site details' }}</button>
          </form>

          <div v-else-if="active === 'branding'" class="mt-8 space-y-6">
            <article v-for="kind in (['logo', 'favicon'] as const)" :key="kind" class="rounded-xl border border-border p-5">
              <h3 class="font-semibold">{{ kind === 'logo' ? 'Site logo' : 'Browser favicon' }}</h3>
              <p class="mt-1 text-xs text-text-muted">PNG, JPG, or WebP · up to 4 MB. {{ kind === 'logo' ? 'Transparent PNG works best.' : 'Square artwork works best; other shapes are padded.' }}</p>
              <div class="my-5 flex h-24 items-center rounded-lg border border-border bg-white p-4"><img :src="(kind === 'logo' ? saved.public.logo_url : saved.public.favicon_url) || (kind === 'logo' ? '/images/247bd-logo-v2-20261124.webp' : '/247bd-favicon-v2-20261124.png')" :alt="kind === 'logo' ? 'Current site logo' : 'Current favicon'" class="max-h-full max-w-[220px] object-contain"></div>
              <label class="settings-field"><span>{{ kind === 'logo' ? 'Choose logo' : 'Choose favicon' }}</span><input type="file" accept="image/png,image/jpeg,image/webp" :disabled="saving" @change="selectImage(kind, $event)"></label>
              <div class="mt-4 flex flex-wrap gap-3"><button class="btn-primary" :disabled="saving || !files[kind]" @click="imageAction(kind)">{{ saving ? 'Saving…' : `Upload ${kind}` }}</button><button class="btn-secondary" :disabled="saving || !saved.branding.values[kind]" @click="imageAction(kind, true)">Use default</button></div>
            </article>
          </div>

          <form v-else-if="active === 'stripe'" class="mt-8 space-y-6" autocomplete="off" @submit.prevent="save('stripe')">
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.stripe.enabled" type="checkbox" :disabled="saving">Enable Stripe payments</label>
            <p class="rounded-lg bg-surface2 p-4 text-sm text-text-secondary">Use matching test or live keys. Plan price IDs are managed under Plans. Leave secret fields blank to keep their existing values.</p>
            <label class="settings-field"><span>Publishable key</span><input v-model="forms.stripe.publishable_key" placeholder="pk_test_… or pk_live_…" maxlength="255" :disabled="saving" spellcheck="false"></label>
            <label v-for="field in [{ key: 'secret', label: 'Secret key' }, { key: 'webhook_secret', label: 'Webhook signing secret' }]" :key="field.key" class="settings-field"><span>{{ field.label }} <small class="font-normal text-text-muted">{{ saved.stripe.values[`${field.key}_configured`] ? '· Configured' : '· Not configured' }}</small></span><input v-model="forms.stripe[field.key]" type="password" autocomplete="new-password" :placeholder="saved.stripe.values[`${field.key}_configured`] ? 'Leave blank to keep current value' : 'Enter credential'" maxlength="255" :disabled="saving"></label>
            <div><p class="text-sm font-semibold">Webhook endpoint</p><p class="mt-2 break-all rounded-lg bg-surface2 p-3 font-mono text-xs">{{ saved.stripe_webhook_url }}</p><p class="mt-2 text-xs text-text-muted">Subscribe to customer.subscription.created, customer.subscription.updated, and customer.subscription.deleted in Stripe.</p></div>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save Stripe settings' }}</button>
          </form>

          <form v-else-if="active === 'hosting'" class="mt-8 space-y-6" autocomplete="off" @submit.prevent="save('hosting')">
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.hosting.enabled" type="checkbox" :disabled="saving">Let customers connect their own domain</label>
            <p class="rounded-lg bg-surface2 p-4 text-sm text-text-secondary">When a customer's DNS is in place, the site adds their domain to this website in your Hostinger account as a parked (alias) domain, and removes it when they disconnect. The token is stored encrypted and is never shown again. Anyone holding it can manage your Hostinger account, so create one only for this purpose and revoke it in hPanel if you stop using custom domains.</p>
            <label class="settings-field"><span>Hostinger API token <small class="font-normal text-text-muted">{{ saved.hosting.values.api_token_configured ? '✓ Configured' : '○ Not configured' }}</small></span><input v-model="forms.hosting.api_token" type="password" autocomplete="new-password" :placeholder="saved.hosting.values.api_token_configured ? 'Leave blank to keep current value' : 'Create one in hPanel → Account → API'" maxlength="500" :disabled="saving"></label>
            <label class="settings-field"><span>Hosting username</span><input v-model="forms.hosting.username" placeholder="u123456789" maxlength="64" :disabled="saving" spellcheck="false"></label>
            <label class="settings-field"><span>Website</span><input v-model="forms.hosting.website" placeholder="247.bd" maxlength="191" :disabled="saving" spellcheck="false"></label>
            <label class="settings-field"><span>DNS target shown to customers</span><input v-model="forms.hosting.dns_target" placeholder="Your website's IP address, or a host name" maxlength="191" :disabled="saving" spellcheck="false"><small class="mt-1 block text-xs font-normal text-text-muted">An IP address is shown as an A record; a host name as a CNAME record. Your website's IP address is in hPanel → Websites → Dashboard → Plan details.</small></label>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save custom domain settings' }}</button>
          </form>

          <form v-else-if="active === 'tracking'" class="mt-8 space-y-6" @submit.prevent="save('tracking')">
            <TrackingEditor v-model="trackingForm" admin :disabled="saving" />
            <details class="rounded-xl border border-border p-5"><summary class="cursor-pointer text-sm font-semibold">Available data-layer events</summary><p class="mt-3 text-xs text-text-muted">Successful actions are recorded without form values, passwords, tokens, emails, or customer-entered URLs. Login and logout are excluded. Signup is a lead; only a payment verified with Stripe counts as a paid subscription. Consent controls advertising delivery.</p><div class="mt-4 flex flex-wrap gap-2"><code v-for="event in ['page_view','sign_up','select_plan','begin_checkout','purchase','create_short_link','bio_publish','bio_unpublish','bio_link_click','share','qr_download']" :key="event" class="rounded bg-surface2 px-2 py-1 text-xs">{{ event }}</code></div></details>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save tracking settings' }}</button>
          </form>

          <form v-else-if="active === 'feed'" class="mt-8 space-y-6" @submit.prevent="save('feed')">
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.feed.enabled" type="checkbox" :disabled="saving">Enable package product feeds</label>
            <label class="flex items-center gap-3 text-sm"><input v-model="forms.feed.include_free" type="checkbox" :disabled="saving">Include free packages</label>
            <p class="rounded-lg bg-surface2 p-4 text-sm text-text-secondary">Feeds are generated from active, public plans on every request. Package names, monthly/yearly prices, images, currencies, and tracking allowances follow Plans automatically. Custom-price and private plans are omitted.</p>
            <div v-for="format in (['xml','csv'] as const)" :key="format"><h3 class="text-sm font-semibold">{{ format.toUpperCase() }} feed</h3><a :href="saved.feed_urls[format]" target="_blank" rel="noopener" class="mt-2 block break-all rounded-lg bg-surface2 p-3 font-mono text-xs text-brand">{{ saved.feed_urls[format] }}</a></div>
            <p class="text-xs text-text-muted">This is a native feed for 247.bd packages, using CTX-style catalog fields. Add package-specific product images in Plans. Catalog acceptance depends on the destination’s product and subscription rules; generating a feed does not submit it.</p>
            <NuxtLink to="/admin/plans" class="text-sm text-brand">Manage packages and images →</NuxtLink>
            <div><button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save feed settings' }}</button></div>
          </form>

          <form v-else-if="active === 'followups'" class="mt-8 space-y-6" @submit.prevent="save('followups')">
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.followups.enabled" type="checkbox" :disabled="saving">Send follow-up emails</label>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.followups.test_mode" type="checkbox" :disabled="saving">Test mode</label>
            <p class="rounded-lg bg-surface2 p-4 text-sm text-text-secondary">While test mode is on, nothing reaches a customer: every email is written for the real customer but delivered to the test address below, with the customer’s address in the subject. With no test address saved, nothing is sent. Turning test mode off emails only customers whose reminder became due in the last 48 hours, never a backlog.</p>
            <label class="settings-field max-w-md"><span>Test email address</span><input v-model="forms.followups.test_email" type="email" maxlength="254" placeholder="you@example.com" :disabled="saving"></label>
            <div>
              <h3 class="text-sm font-semibold">Messages and timing</h3>
              <p class="mt-1 text-xs text-text-muted">Days are counted from sign-up, from the page’s creation or publication, or from the unfinished checkout or payment. Each message is sent once. A later reminder of the same kind must be on a later day.</p>
              <div class="mt-4 divide-y divide-border rounded-lg border border-border">
                <div v-for="item in saved.followup_messages" :key="item.key" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                  <span class="min-w-0 flex-1">{{ item.label }} <small class="block text-xs text-text-muted">Sent {{ item.sent }} {{ item.sent === 1 ? 'time' : 'times' }}</small></span>
                  <label v-if="item.timed" class="flex items-center gap-2 text-xs text-text-secondary">Day <input v-model.number="forms.followups[`day_${item.key}`]" type="number" min="1" max="60" required class="w-20 rounded-lg border border-border bg-white px-2 py-1.5 text-sm" :aria-label="`Day of: ${item.label}`" :disabled="saving"></label>
                  <span v-else class="text-xs text-text-muted">{{ item.key === 'payment_failed' || item.key === 'plan_ended' ? 'When it happens' : 'Within the hour' }}</span>
                </div>
              </div>
            </div>
            <p class="text-xs text-text-muted">Customers who press “Stop these reminders” in an email, staff accounts and disabled accounts are never written to. Emails go out through the SMTP connection in Email (SMTP).</p>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save follow-up settings' }}</button>
          </form>

          <form v-else-if="active === 'smtp'" class="mt-8 space-y-6" autocomplete="off" @submit.prevent="save('smtp')">
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="forms.smtp.enabled" type="checkbox" :disabled="saving">Send account emails through SMTP</label>
            <p class="rounded-lg bg-surface2 p-4 text-sm text-text-secondary">Used for verification and password reset emails. Turning SMTP off records outgoing emails in the server log. No test email is sent when you save.</p>
            <div class="grid gap-5 sm:grid-cols-2"><label v-for="field in smtpFields" :key="field.key" class="settings-field"><span>{{ field.label }} <small v-if="field.key === 'password'" class="font-normal text-text-muted">{{ saved.smtp.values.password_configured ? '· Configured' : '· Not configured' }}</small></span><input v-model="forms.smtp[field.key]" :type="field.type" :required="field.required" :min="field.key === 'port' ? 1 : undefined" :max="field.key === 'port' ? 65535 : undefined" :maxlength="field.key === 'password' ? 1000 : 255" :autocomplete="field.type === 'password' ? 'new-password' : 'off'" :placeholder="field.key === 'password' && saved.smtp.values.password_configured ? 'Leave blank to keep current password' : undefined" :disabled="saving"></label></div>
            <label class="settings-field"><span>Encryption</span><select v-model="forms.smtp.encryption" :disabled="saving"><option value="tls">STARTTLS (usually port 587)</option><option value="ssl">SSL / TLS (usually port 465)</option><option value="none">None</option></select></label>
            <button class="btn-primary" :disabled="saving">{{ saving ? 'Saving…' : 'Save email settings' }}</button>
          </form>
        </section>
      </div>
    </template>
  </div>
</template>

<style scoped>
.settings-field { display: flex; flex-direction: column; gap: 8px; font-size: 13px; font-weight: 600; }
.settings-field input,.settings-field textarea,.settings-field select { width: 100%; min-width: 0; border: 1px solid #dedfd5; background: white; border-radius: 9px; padding: 11px 13px; font: inherit; font-weight: 400; }
.settings-field input:focus,.settings-field textarea:focus,.settings-field select:focus { outline: 2px solid #6743aa; outline-offset: 2px; }
.settings-field input:disabled { background: #f7f7ef; }
</style>
