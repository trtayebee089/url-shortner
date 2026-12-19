<script setup lang="ts">
import type { BioDocument } from '~/types/bio'
import { recordBehaviour } from '~/utils/tracking'
import BioSocialIcon from './BioSocialIcon.vue'
// `branding` is false only when the owner's plan removes the 247.bd badge.
const props = withDefaults(defineProps<{ document: BioDocument; username?: string; preview?: boolean; apiBase: string; direct?: boolean; branding?: boolean }>(), { branding: true, username: undefined })
function trackOutbound(event: MouseEvent) { if (props.preview) return; const link = (event.target as Element)?.closest('a'); if (link && link.getAttribute('href')?.startsWith(`/@${props.username}/out/`)) recordBehaviour('bio_link_click', { block_type: link.classList.contains('bio-link') ? 'link' : 'social' }) }
const initials = computed(() => props.document.profile.name.split(/\s+/).map(s => s[0]).slice(0, 2).join('') || '•')
const socials = computed(() => props.document.profile.socials.filter(s => s.visible))
const visible = computed(() => [...props.document.blocks].filter(b => b.visible).sort((a, b) => a.order - b.order))
const avatar = computed(() => props.document.profile.avatar ? `${props.apiBase}/public/bio-avatars/${props.document.profile.avatar.split('/').pop()}` : null)
const style = computed(() => {
  const a = props.document.appearance
  return { background: a.gradient ? `linear-gradient(145deg, ${a.background}, color-mix(in srgb, ${a.background} 85%, white))` : a.background, color: a.text, fontFamily: a.font === 'serif' ? 'Lora, "Noto Sans Bengali", serif' : a.font === 'bangla' ? '"Noto Sans Bengali", Inter, sans-serif' : 'Inter, "Noto Sans Bengali", sans-serif', '--bio-button': a.button, '--bio-button-text': a.button_text, '--bio-accent': a.accent, '--bio-radius': a.shape === 'pill' ? '999px' : a.shape === 'square' ? '6px' : '16px' }
})
// `direct` renders built-in example pages, which have no stored outbound redirects.
const href = (key: string, url?: string) => props.preview ? undefined : props.direct ? url : `/@${props.username}/out/${key}`
</script>
<template>
  <article class="bio-renderer" :class="{ 'bio-preview': preview }" :style="style" @click="trackOutbound">
    <div class="bio-inner">
      <header class="bio-header"><img v-if="avatar" :src="avatar" alt="" width="88" height="88" class="bio-avatar" /><span v-else class="bio-avatar bio-initials" aria-hidden="true">{{ initials }}</span><h1>{{ document.profile.name || 'Your name' }}</h1><p v-if="document.profile.bio" class="bio-bio">{{ document.profile.bio }}</p></header>
      <nav v-if="socials.length" class="bio-socials" aria-label="Social profiles"><a v-for="s in socials" :key="s.id" :href="href(s.id, s.url)" :aria-label="s.platform" :aria-disabled="preview || undefined"><BioSocialIcon :platform="s.platform" /></a></nav>
      <div class="bio-blocks"><template v-for="block in visible" :key="block.id"><a v-if="block.type === 'link'" :href="href(block.id, block.data.url)" class="bio-link" :aria-disabled="preview || undefined"><span class="flex items-center gap-3"><BioSocialIcon v-if="block.data.platform" :platform="block.data.platform" />{{ block.data.title || 'Link title' }}</span><span aria-hidden="true">↗</span></a><h2 v-else-if="block.type === 'heading'">{{ block.data.text }}</h2><p v-else-if="block.type === 'text'" class="bio-text">{{ block.data.text }}</p><nav v-else-if="block.type === 'social'" class="bio-socials" :aria-label="block.data.label || 'Social profiles'"><a v-for="s in socials" :key="s.id" :href="href(s.id, s.url)" :aria-label="s.platform" :aria-disabled="preview || undefined"><BioSocialIcon :platform="s.platform" /></a></nav><BioEmailForm v-else-if="block.type === 'email'" :title="block.data.title || ''" :button="block.data.button" :username="username" :api-base="apiBase" :preview="preview || direct" :owner="document.profile.name" /></template></div>
      <footer class="bio-footer"><a v-if="branding" href="/" :tabindex="preview ? -1 : undefined" class="bio-brand">Made with <BrandImage size="sm" /></a><slot name="report" /></footer>
    </div>
  </article>
</template>
<style>
.bio-renderer{min-height:100svh;width:100%;overflow-wrap:anywhere}.bio-preview{min-height:640px}.bio-inner{max-width:620px;margin:auto;padding:48px 22px 24px}.bio-header{text-align:center}.bio-avatar{display:flex;align-items:center;justify-content:center;width:88px;height:88px;border-radius:50%;object-fit:cover;margin:0 auto 18px;background:var(--bio-button);color:var(--bio-button-text)}.bio-initials{font-size:30px;font-weight:700}.bio-header h1{font-size:26px;font-weight:750;line-height:1.4}.bio-bio{margin:12px auto 0;max-width:440px;font-size:15px;line-height:1.7;white-space:pre-wrap}.bio-socials{display:flex;justify-content:center;flex-wrap:wrap;gap:8px;margin:20px 0}.bio-socials a{display:flex;width:44px;height:44px;align-items:center;justify-content:center;border-radius:50%;border:1px solid currentColor}.bio-blocks{display:grid;gap:14px;margin-top:26px}.bio-link{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:54px;padding:14px 20px;background:var(--bio-button);color:var(--bio-button-text);border:1px solid currentColor;border-radius:var(--bio-radius);font-size:15px;font-weight:600;text-decoration:none}.bio-link:hover{transform:translateY(-1px)}.bio-blocks h2{font-size:17px;font-weight:700;margin-top:16px}.bio-text{font-size:14px;white-space:pre-wrap;line-height:1.8}.bio-footer{display:flex;justify-content:center;gap:16px;flex-wrap:wrap;margin-top:48px;font-size:12px}.bio-footer button{text-decoration:underline}.bio-renderer a:focus-visible,.bio-renderer button:focus-visible{outline:3px solid var(--bio-accent);outline-offset:4px}.bio-preview a{pointer-events:none}.bio-preview .bio-inner{padding-top:36px}
</style>

<style>
.bio-brand{display:inline-flex;align-items:center;gap:8px;background:#fffef9;color:#252b22;border-radius:12px;padding:6px 12px;text-decoration:none}
</style>
