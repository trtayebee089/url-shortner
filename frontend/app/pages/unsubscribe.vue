<script setup lang="ts">
import type { ApiEnvelope } from '~/types/api'

useSeoPage('Email reminders', 'Stop or restart reminder emails from 247.bd.', '/unsubscribe', { noindex: true })
interface State { email: string; unsubscribed: boolean }
const route = useRoute()
const { request } = useApi()
const token = typeof route.query.t === 'string' ? route.query.t : ''
const state = ref<State | null>(null)
const pending = ref(true), saving = ref(false), invalid = ref(false), error = ref('')
// Opening the link only reads the current state. Nothing changes until the button is pressed.
async function load() {
  if (!token) { invalid.value = true; pending.value = false; return }
  try { state.value = (await request<ApiEnvelope<State>>('unsubscribe', { query: { t: token } })).data }
  catch { invalid.value = true }
  finally { pending.value = false }
}
async function set(subscribed: boolean) {
  saving.value = true; error.value = ''
  try { state.value = (await request<ApiEnvelope<State>>('unsubscribe', { method: 'POST', query: { t: token }, body: { subscribed } })).data }
  catch (e: any) { error.value = e?.status === 429 ? 'Please wait a moment and try again.' : 'Unable to save your choice. Please try again.' }
  finally { saving.value = false }
}
onMounted(load)
</script>

<template>
  <AuthShell title="Email reminders" description="Reminders about finishing your account setup, your page and your plan.">
    <LoadingState v-if="pending" />
    <div v-else-if="invalid" class="rounded-lg border border-brand-mid bg-brand-light p-5">
      <p class="font-medium text-text-primary">This link is not valid</p>
      <p class="mt-2 text-sm text-text-secondary">Open the link from one of our emails again, or contact support and we will stop the reminders for you.</p>
    </div>
    <div v-else-if="state">
      <div v-if="state.unsubscribed" class="rounded-lg border border-success-border bg-success-bg p-5" role="status">
        <p class="font-medium text-success">Reminders are off</p>
        <p class="mt-2 text-sm text-text-secondary">We will not send reminder emails to {{ state.email }}. You still get emails you ask for, such as password resets, receipts and invoices.</p>
      </div>
      <div v-else class="rounded-lg border border-brand-mid bg-brand-light p-5">
        <p class="text-sm text-text-secondary">Reminder emails are sent to <strong class="text-text-primary">{{ state.email }}</strong>. You can stop them here. Emails you ask for, such as password resets, receipts and invoices, are not affected.</p>
      </div>
      <p v-if="error" class="mt-4 field-error" role="alert">{{ error }}</p>
      <button v-if="state.unsubscribed" class="btn-secondary mt-5 w-full" :disabled="saving" @click="set(true)">{{ saving ? 'Saving…' : 'Turn reminders back on' }}</button>
      <button v-else class="btn-primary mt-5 w-full" :disabled="saving" @click="set(false)">{{ saving ? 'Saving…' : 'Stop reminder emails' }}</button>
    </div>
  </AuthShell>
</template>
