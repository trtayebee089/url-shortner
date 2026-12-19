<script setup lang="ts">
// Email sign-up block on a public bio page. In the editor preview it is shown but cannot be submitted.
const props = defineProps<{ title: string; button?: string; username?: string; apiBase: string; preview?: boolean; owner?: string }>()
const email = ref(''), website = ref(''), state = ref<'idle' | 'sending' | 'done' | 'failed'>('idle'), message = ref('')
async function submit() {
  if (props.preview || !props.username || state.value === 'sending') return
  state.value = 'sending'; message.value = ''
  try {
    await $fetch(`${props.apiBase}/public/bio-pages/${encodeURIComponent(props.username)}/subscribers`, { method: 'POST', body: { email: email.value, website: website.value } })
    state.value = 'done'; email.value = ''
  } catch (error: any) {
    state.value = 'failed'
    message.value = error?.status === 429 ? 'Too many attempts. Please try again in a minute.' : error?.data?.errors?.email?.[0] || 'Could not subscribe. Please try again.'
  }
}
</script>
<template>
  <form class="bio-email" @submit.prevent="submit">
    <p class="bio-email-title">{{ title || 'Join my email list' }}</p>
    <p v-if="state === 'done'" class="bio-email-done" role="status">Thanks for subscribing.</p>
    <template v-else>
      <div class="bio-email-row">
        <label class="sr-only" :for="`bio-email-${$.uid}`">Email address</label>
        <input :id="`bio-email-${$.uid}`" v-model="email" type="email" required maxlength="191" autocomplete="email" placeholder="you@example.com" :disabled="preview">
        <!-- Hidden from people; bots that fill it are ignored. -->
        <input v-model="website" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="bio-email-trap">
        <button :disabled="preview || state === 'sending'">{{ state === 'sending' ? 'Sending…' : button || 'Subscribe' }}</button>
      </div>
      <p v-if="message" class="bio-email-note" role="alert">{{ message }}</p>
      <p v-else class="bio-email-note">By subscribing you agree to receive emails from {{ owner || 'this creator' }}.</p>
    </template>
  </form>
</template>
<style>
.bio-email{padding:18px 20px;border:1px solid currentColor;border-radius:min(var(--bio-radius),18px);text-align:left}.bio-email-title{font-size:15px;font-weight:700}.bio-email-row{display:flex;gap:8px;margin-top:12px;flex-wrap:wrap}.bio-email-row input[type=email]{flex:1 1 180px;min-width:0;min-height:44px;padding:10px 14px;border:1px solid #cbd5e1;border-radius:var(--bio-radius);background:#fff;color:#172033;font-size:15px}.bio-email-row button{min-height:44px;padding:10px 20px;border:1px solid currentColor;border-radius:var(--bio-radius);background:var(--bio-button);color:var(--bio-button-text);font-size:15px;font-weight:600}.bio-email-row button:disabled{opacity:.6}.bio-email-trap{position:absolute;left:-9999px;width:1px;height:1px;opacity:0}.bio-email-note{margin-top:10px;font-size:12px;opacity:.75}.bio-email-done{margin-top:12px;font-size:15px;font-weight:600}
</style>
