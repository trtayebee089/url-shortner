<script setup lang="ts">
import type { TrackingConfig, TrackingEntry, TrackingProvider } from '~/types/tracking'
import { trackingProviders } from '~/types/tracking'
const props = withDefaults(defineProps<{ modelValue: TrackingConfig; limit?: number; admin?: boolean; disabled?: boolean }>(), { limit: 50, admin: false, disabled: false })
const emit = defineEmits<{ 'update:modelValue': [TrackingConfig] }>()
const providers = computed(() => trackingProviders.filter(provider => props.admin || provider.value !== 'google_tag_manager'))
const activeCount = computed(() => props.modelValue.enabled ? props.modelValue.entries.filter(entry => entry.enabled).length : 0)
function update(index: number, values: Partial<TrackingEntry>) { emit('update:modelValue', { ...props.modelValue, entries: props.modelValue.entries.map((entry, i) => i === index ? { ...entry, ...values } : entry) }) }
function add() { emit('update:modelValue', { ...props.modelValue, entries: [...props.modelValue.entries, { name: '', provider: 'meta', tag_id: '', enabled: true }] }) }
</script>
<template>
  <div class="tracking-editor">
    <label class="tracking-enable"><input type="checkbox" :checked="modelValue.enabled" :disabled="disabled" @change="emit('update:modelValue', { ...modelValue, enabled: ($event.target as HTMLInputElement).checked })">Enable advertising tracking</label>
    <p class="tracking-help">{{ activeCount }} / {{ limit }} active IDs. Each visitor chooses whether to allow advertising tracking. No partner scripts load before consent.</p>
    <p v-if="admin" class="tracking-help">Site tracking measures public pages and selected account/workspace actions. Admin screens, credentials, password-reset pages, and customer bio pages are excluded. Bio owners manage their own tracking.</p>
    <p v-else class="tracking-help">These IDs are used only on your published bio page. Your current package controls the number of active IDs.</p>
    <article v-for="(entry, index) in modelValue.entries" :key="index" class="tracking-entry">
      <div class="tracking-entry-top"><h3>Tracking ID {{ index + 1 }}</h3><button type="button" :disabled="disabled" :aria-label="`Remove tracking ID ${index + 1}`" @click="emit('update:modelValue', { ...modelValue, entries: modelValue.entries.filter((_, i) => i !== index) })">Remove</button></div>
      <div class="tracking-fields">
        <label><span>Name</span><input :value="entry.name" maxlength="80" required :disabled="disabled" :aria-label="`Tracking ${index + 1} name`" placeholder="e.g. Main advertising account" @input="update(index, { name: ($event.target as HTMLInputElement).value })"></label>
        <label><span>Platform</span><select :value="entry.provider" :disabled="disabled" :aria-label="`Tracking ${index + 1} platform`" @change="update(index, { provider: ($event.target as HTMLSelectElement).value as TrackingProvider, tag_id: '', conversion_label: '', conversion_event: '' })"><option v-for="provider in providers" :key="provider.value" :value="provider.value">{{ provider.label }}</option></select></label>
        <label class="tracking-wide"><span>Tracking ID</span><input :value="entry.tag_id" :placeholder="trackingProviders.find(provider => provider.value === entry.provider)?.placeholder" maxlength="80" required spellcheck="false" :disabled="disabled" :aria-label="`Tracking ${index + 1} ID`" @input="update(index, { tag_id: ($event.target as HTMLInputElement).value })"></label>
        <template v-if="entry.provider === 'google_ads'">
          <label><span>Conversion label (optional)</span><input :value="entry.conversion_label" maxlength="100" :disabled="disabled" @input="update(index, { conversion_label: ($event.target as HTMLInputElement).value })"></label>
          <label><span>Conversion action</span><select :value="entry.conversion_event || ''" :required="!!entry.conversion_label" :disabled="disabled" @change="update(index, { conversion_event: ($event.target as HTMLSelectElement).value })"><option value="">Select an action</option><option v-if="!admin" value="bio_link_click">Outbound bio link clicked</option><template v-if="admin"><option value="sign_up">Successful signup</option><option value="begin_checkout">Checkout started</option><option value="purchase">Verified payment</option><option value="select_plan">Subscription plan selected</option></template></select></label>
        </template>
      </div>
      <label class="tracking-enable"><input type="checkbox" :checked="entry.enabled" :disabled="disabled" @change="update(index, { enabled: ($event.target as HTMLInputElement).checked })">Active</label>
    </article>
    <button type="button" class="btn-secondary" :disabled="disabled || modelValue.entries.length >= 50" @click="add">+ Add tracking ID</button>
    <p class="tracking-help">Use IDs, not script snippets. <template v-if="admin">If you also use Tag Manager, avoid installing the same pixel both directly and through a container. Consented events are available in <code>adsDataLayer</code>; the first-party <code>dataLayer</code> contains sanitized app events.</template><template v-else>Google Ads conversion labels can measure outbound clicks on your published page.</template></p>
  </div>
</template>
<style scoped>
.tracking-enable{display:flex;align-items:center;gap:10px;font-size:13px;font-weight:600}.tracking-help{font-size:12px;line-height:1.6;color:#6b7166;margin:12px 0 20px}.tracking-entry{border:1px solid #dedfd5;border-radius:12px;padding:20px;margin-bottom:20px}.tracking-entry-top{display:flex;justify-content:space-between;gap:12px;margin-bottom:20px;font-size:14px;font-weight:600}.tracking-entry-top button{font-size:12px;color:#b42318}.tracking-fields{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:20px}.tracking-fields label{display:flex;flex-direction:column;gap:8px;font-size:12px;font-weight:600}.tracking-fields input,.tracking-fields select{min-width:0;width:100%;border:1px solid #dedfd5;background:white;border-radius:8px;padding:11px 12px;font:inherit;font-weight:400}.tracking-wide{grid-column:1/-1}.tracking-fields input:focus,.tracking-fields select:focus{outline:2px solid #6743aa;outline-offset:2px}@media(max-width:600px){.tracking-fields{grid-template-columns:1fr}.tracking-entry{padding:14px}}
</style>
