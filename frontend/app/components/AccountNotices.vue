<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import type { ApiEnvelope } from '../types/api'
import type { PendingCheckout } from '../types/billing'
import { money } from '../utils/billing'
import { openCheckout } from '../utils/planCheckout'

// Shown at the top of every workspace page: an unconfirmed email address, and a plan that was chosen but not paid for.
const { user, fetchUser } = useAuth()
const { request } = useApi()
const route = useRoute()
const pending = ref<PendingCheckout | null>(null)
const busy = ref('')
const note = ref('')
const failure = ref('')
const unverified = computed(() => Boolean(user.value && !user.value.email_verified_at))
// Stripe confirms a payment a few seconds after sending the customer back, so a just-paid checkout can still look unfinished.
const justPaid = ref(false)

onMounted(async () => {
  try {
    if (route.query.checkout === 'success') window.sessionStorage.setItem('checkout-paid', '1')
    justPaid.value = window.sessionStorage.getItem('checkout-paid') === '1'
  } catch { justPaid.value = route.query.checkout === 'success' }
  if (justPaid.value) return
  try { pending.value = (await request<ApiEnvelope<{ pending_checkout?: PendingCheckout | null }>>('billing', { timeout: 10000, retry: 0 })).data.pending_checkout || null } catch { pending.value = null }
})

async function run(name: string, action: () => Promise<void>, message: string) {
  if (busy.value) return
  busy.value = name; failure.value = ''; note.value = ''
  try { await action() } catch (e: any) { failure.value = e?.status === 429 ? 'Please wait a moment before trying again.' : e?.data?.message || message } finally { if (name !== 'pay' || failure.value) busy.value = '' }
}
const resend = () => run('resend', async () => { await request('auth/email/verification-notification', { method: 'POST' }); note.value = 'A new confirmation email is on its way.' }, 'The email could not be sent. Please try again.')
const recheck = () => run('recheck', async () => {
  const current = await fetchUser()
  if (current?.email_verified_at) window.location.reload()
  else note.value = 'Your email is not confirmed yet. Open the link in the email we sent, then try again.'
}, 'We could not check your account. Please try again.')
const pay = () => run('pay', () => openCheckout(request, pending.value!), 'Checkout could not be started. Please try again.')
const stayFree = () => run('dismiss', async () => { await request('billing/checkout', { method: 'DELETE' }); pending.value = null }, 'That could not be saved. Please try again.')
</script>
<template>
  <div v-if="unverified || pending" class="account-notices">
    <section v-if="unverified" class="account-notice" data-kind="verify" role="status">
      <div><h2>Confirm your email address</h2><p>We sent a confirmation link to <strong>{{ user?.email }}</strong>. Your page and links unlock once it is confirmed.</p></div>
      <div class="account-notice-actions"><button type="button" class="btn-primary" :disabled="Boolean(busy)" @click="resend">{{ busy === 'resend' ? 'Sending…' : 'Resend email' }}</button><button type="button" class="btn-secondary" :disabled="Boolean(busy)" @click="recheck">{{ busy === 'recheck' ? 'Checking…' : 'I’ve confirmed' }}</button></div>
    </section>
    <section v-if="pending" class="account-notice" data-kind="payment" role="status">
      <div><h2>Finish upgrading to {{ pending.plan_name }}</h2><p>You chose {{ pending.plan_name }}<template v-if="pending.amount"> at {{ money(pending.amount, pending.currency) }} a {{ pending.interval }}</template>, but the payment was not completed. You are on the free plan until it is.</p></div>
      <div class="account-notice-actions"><button type="button" class="btn-primary" :disabled="Boolean(busy)" @click="pay">{{ busy === 'pay' ? 'Opening Stripe…' : 'Complete payment' }}</button><button type="button" class="btn-secondary" :disabled="Boolean(busy)" @click="stayFree">Stay on the free plan</button></div>
    </section>
    <p v-if="note" class="account-notice-note" role="status">{{ note }}</p>
    <p v-if="failure" class="account-notice-note" data-tone="error" role="alert">{{ failure }}</p>
  </div>
</template>
