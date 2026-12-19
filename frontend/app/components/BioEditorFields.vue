<script setup lang="ts">
import type { BioAppearance, BioBlock, BioDocument, BioSocial } from '~/types/bio'
import { contrastRatio, platforms, themes, urlSuggestion, whatsappUrl } from '../utils/bio'
import { templates } from '../utils/creatorCatalog'
const doc = defineModel<BioDocument>({ required: true })
const section = defineModel<string>('section', { default: 'content' })
const dragging = ref<number | null>(null), phone = ref(''), failure = ref('')
const emit = defineEmits<{ avatar: [file: File]; removeAvatar: [] }>()
// Email sign-up is offered only when the owner's plan includes it.
const props = defineProps<{ emailCollection?: boolean }>()
const blockTypes = computed(() => (['link', 'heading', 'text', 'social', ...(props.emailCollection ? ['email'] : [])] as BioBlock['type'][]))
const blockNames: Record<BioBlock['type'], string> = { link: 'link', heading: 'heading', text: 'text', social: 'Social row', email: 'Email sign-up' }
function add(type: BioBlock['type']) {
  if (doc.value.blocks.length >= 50) return
  doc.value.blocks.push({ id: crypto.randomUUID(), type, order: doc.value.blocks.length, visible: true, data: type === 'link' ? { title: '', url: '' } : type === 'social' ? { label: 'Social profiles' } : type === 'email' ? { title: 'Join my email list', button: 'Subscribe' } : { text: '' } })
}
function reorder(from: number, to: number) {
  if (to < 0 || to >= doc.value.blocks.length) return
  const [item] = doc.value.blocks.splice(from, 1)
  if (item) doc.value.blocks.splice(to, 0, item)
  doc.value.blocks.forEach((b, i) => { b.order = i })
  dragging.value = null
}
function suggest(block: BioBlock) { const suggestion = urlSuggestion(block.data.url || ''); if (suggestion) { block.data.title = suggestion.title; block.data.platform = suggestion.platform } }
function remove(index: number) {
  if (!window.confirm('Delete this block from your draft? Publish to update the live page.')) return
  doc.value.blocks.splice(index, 1); doc.value.blocks.forEach((b, i) => { b.order = i })
}
function social() {
  if (doc.value.profile.socials.length < 10) doc.value.profile.socials.push({ id: crypto.randomUUID(), platform: 'website', url: '', visible: true })
}
function moveSocial(from: number, to: number) {
  if (to < 0 || to >= doc.value.profile.socials.length) return
  const [s] = doc.value.profile.socials.splice(from, 1)
  if (s) doc.value.profile.socials.splice(to, 0, s)
}
function applyPhone(s: BioSocial) { try { s.url = whatsappUrl(phone.value); failure.value = '' } catch (e) { failure.value = (e as Error).message } }
function chooseTheme(theme: BioAppearance['theme']) { doc.value.appearance = { ...themes[theme] } }
function upload(e: Event) { const f = (e.target as HTMLInputElement).files?.[0]; if (f) emit('avatar', f) }
const contrast = computed(() => Math.min(contrastRatio(doc.value.appearance.background, doc.value.appearance.text), contrastRatio(doc.value.appearance.button, doc.value.appearance.button_text)))
</script>
<template>
  <div class="bio-fields">
    <div class="workspace-editor-tabs" role="group" aria-label="Editor sections"><button v-for="tab in ['content','appearance']" :id="`bio-tab-${tab}`" :key="tab" :aria-pressed="section===tab" :aria-controls="`bio-panel-${tab}`" @click="section=tab">{{ tab==='content'?'Links':'Design' }} <span aria-hidden="true">{{ tab==='content'?'↗':'◒' }}</span></button></div>
    <div v-if="section==='content'" id="bio-panel-content" role="tabpanel" aria-labelledby="bio-tab-content" class="space-y-6 pt-5">
      <section class="space-y-3"><h2 class="font-semibold">Profile</h2><label>Display name<input v-model="doc.profile.name" data-testid="bio-name" maxlength="60" autocomplete="name" /></label><label>Biography<textarea v-model="doc.profile.bio" data-testid="bio-bio" maxlength="160" rows="3" /><span class="text-xs text-text-muted">{{ doc.profile.bio.length }}/160 · English and বাংলা supported</span></label><label>Profile photo<input type="file" accept="image/jpeg,image/png,image/webp" @change="upload" /><span class="text-xs text-text-muted">JPEG, PNG or WebP · up to 2 MB</span></label><button v-if="doc.profile.avatar" class="text-sm text-danger" @click="emit('removeAvatar')">Remove photo</button></section>
      <section class="space-y-3"><div class="flex justify-between"><h2 class="font-semibold">Social profiles</h2><button class="text-sm text-brand" :disabled="doc.profile.socials.length>=10" @click="social">+ Add social</button></div><div v-for="(s,i) in doc.profile.socials" :key="s.id" class="rounded-lg border border-border p-3 space-y-2"><div class="flex gap-2"><select v-model="s.platform" :aria-label="`Social platform ${i+1}`"><option v-for="p in platforms" :key="p" :value="p">{{ p }}</option></select><label class="!flex !flex-row items-center gap-2 text-xs"><input v-model="s.visible" type="checkbox" /> Visible</label></div><label v-if="s.platform!=='whatsapp'">Profile URL<input v-model="s.url" type="url" placeholder="https://" /></label><template v-else><label>International phone number<input v-model="phone" type="tel" placeholder="+8801712345678" /></label><button class="btn-secondary text-xs" @click="applyPhone(s)">Use WhatsApp number</button><p class="text-xs break-all">{{ s.url }}</p></template><div class="flex gap-3 text-xs"><button :disabled="i===0" aria-label="Move social up" @click="moveSocial(i,i-1)">↑ Move up</button><button :disabled="i===doc.profile.socials.length-1" aria-label="Move social down" @click="moveSocial(i,i+1)">↓ Move down</button><button class="text-danger" @click="doc.profile.socials.splice(i,1)">Remove social</button></div></div></section>
      <section class="space-y-3"><h2 class="font-semibold">Content <span class="text-xs font-normal text-text-muted">{{ doc.blocks.length }}/50</span></h2><div v-for="(b,i) in doc.blocks" :key="b.id" class="rounded-lg border border-border bg-surface p-4 space-y-3" draggable="true" @dragstart="dragging=i" @dragover.prevent @drop.prevent="dragging!==null && reorder(dragging,i)"><div class="flex items-center gap-2"><span aria-hidden="true" class="text-text-muted">⠿</span><span class="text-xs font-semibold uppercase">{{ b.type }}</span><label class="ml-auto !flex !flex-row items-center gap-2 text-xs"><input v-model="b.visible" type="checkbox" /> Visible</label></div><template v-if="b.type==='link'"><label>Link title<input v-model="b.data.title" maxlength="160" /></label><label>Destination URL<input v-model="b.data.url" type="url" placeholder="https://example.com" /></label><button v-if="urlSuggestion(b.data.url||'')" class="flex items-center gap-2 text-xs text-brand" data-testid="bio-apply-suggestion" @click="suggest(b)"><BioSocialIcon :platform="urlSuggestion(b.data.url||'')!.platform" /> Use suggested title and icon: {{ urlSuggestion(b.data.url||'')?.title }}</button></template><label v-else-if="b.type==='heading'">Section heading<input v-model="b.data.text" maxlength="160" /></label><label v-else-if="b.type==='text'">Text<textarea v-model="b.data.text" maxlength="1000" rows="3" /></label><template v-else-if="b.type==='email'"><label>Invitation<input v-model="b.data.title" maxlength="120" placeholder="Join my email list" /></label><label>Button text<input v-model="b.data.button" maxlength="30" placeholder="Subscribe" /></label><p class="text-xs text-text-secondary">Visitors type their email here. See who joined under <NuxtLink to="/dashboard/subscribers" class="text-brand">Subscribers</NuxtLink>.</p></template><p v-else class="text-xs text-text-secondary">Shows your visible social profiles at this position.</p><div class="flex flex-wrap gap-4 text-xs"><button :disabled="i===0" aria-label="Move block up" @click="reorder(i,i-1)">↑ Move up</button><button :disabled="i===doc.blocks.length-1" aria-label="Move block down" @click="reorder(i,i+1)">↓ Move down</button><button class="ml-auto text-danger" aria-label="Delete block" @click="remove(i)">Delete</button></div></div><div class="flex flex-wrap gap-2"><button v-for="type in blockTypes" :key="type" :disabled="doc.blocks.length>=50" class="btn-secondary text-xs capitalize" @click="add(type)">+ {{ blockNames[type] }}</button></div></section>
    </div>
    <div v-else id="bio-panel-appearance" role="tabpanel" aria-labelledby="bio-tab-appearance" class="space-y-5 pt-5"><div><p class="workspace-kicker">START WITH A LOOK</p><h2 class="font-semibold text-xl mt-2">Make it yours.</h2><p class="text-xs text-text-muted mt-2">Choose a template, then fine-tune the details. Your content stays in place.</p></div><div class="workspace-theme-grid"><button v-for="t in templates" :key="t.slug" :aria-label="`Apply ${t.name} template`" :aria-pressed="JSON.stringify(doc.appearance)===JSON.stringify(t.appearance)" :style="{background:t.appearance.background,color:t.appearance.text}" @click="doc.appearance={...t.appearance}"><span aria-hidden="true">✳</span><b :style="{background:t.appearance.button,color:t.appearance.button_text}">Your link ↗</b><strong>{{ t.name }}</strong></button></div><details><summary class="cursor-pointer text-sm font-medium">Original themes</summary><div class="grid grid-cols-2 gap-3 mt-3"><button v-for="(t,name) in themes" :key="name" class="rounded-xl border-2 p-4 text-left capitalize" :class="doc.appearance.theme===name?'border-brand':'border-transparent'" :style="{background:t.background,color:t.text}" @click="chooseTheme(name)">{{ name }}</button></div></details><h3 class="font-semibold pt-4">Custom colors</h3><div class="grid grid-cols-2 gap-4"><label v-for="key in (['background','text','accent','button','button_text'] as const)" :key="key" class="capitalize">{{ key.replace('_',' ') }}<input v-model="doc.appearance[key]" type="color" class="!h-10 !w-full" /></label></div><p v-if="contrast<4.5" role="alert" class="rounded bg-warning-bg p-3 text-xs text-warning">Low contrast: choose colors with at least 4.5:1 contrast for readable text.</p><label>Button shape<select v-model="doc.appearance.shape"><option value="rounded">Rounded</option><option value="square">Soft square</option><option value="pill">Pill</option></select></label><label>Font<select v-model="doc.appearance.font"><option value="sans">Inter</option><option value="serif">Lora</option><option value="bangla">Noto Sans Bengali · বাংলা</option></select></label><label class="!flex !flex-row items-center gap-2"><input v-model="doc.appearance.gradient" type="checkbox" /> Gradient background</label></div>
    <p v-if="failure" role="alert" class="mt-3 text-sm text-danger">{{ failure }}</p>
  </div>
</template>
<style>
.bio-fields label{display:grid;gap:6px;font-size:13px;color:var(--color-text-secondary,#475569)}.bio-fields input:not([type=checkbox]):not([type=color]),.bio-fields textarea,.bio-fields select{width:100%;min-width:0;border:1px solid #e2e8f0;border-radius:7px;padding:9px 11px;background:white;color:#172033}.bio-fields input[type=checkbox]{width:16px;height:16px;accent-color:#6d28d9}.bio-fields button{min-height:32px}.bio-fields button:disabled{opacity:.4}.bio-fields input:focus,.bio-fields select:focus,.bio-fields textarea:focus{outline:2px solid #a78bfa;outline-offset:1px}
</style>
