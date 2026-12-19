<script setup lang="ts">
import { navigation } from '~/utils/creatorCatalog'
const menu = ref<string | null>(null), mobile = ref(false), root = ref<HTMLElement | null>(null)
const route = useRoute(), { user, fetchUser } = useAuth()
const authToken = useCookie<string | null>('url_shortener_auth_token')
const current = computed(() => navigation.find(group => group.label === menu.value))
function close() { menu.value = null; mobile.value = false }
function outside(event: PointerEvent) { if (!root.value?.contains(event.target as Node)) close() }
function escape(event: KeyboardEvent) { if (event.key === 'Escape') { const button = root.value?.querySelector<HTMLButtonElement>('button[aria-expanded="true"]'); close(); button?.focus() } }
function focusMenu(label: string) { menu.value = label; nextTick(() => root.value?.querySelector<HTMLAnchorElement>('.mega-menu a')?.focus()) }
watch(() => route.fullPath, close)
onMounted(() => { document.addEventListener('pointerdown', outside); document.addEventListener('keydown', escape); if (authToken.value && !user.value) fetchUser() })
onBeforeUnmount(() => { document.removeEventListener('pointerdown', outside); document.removeEventListener('keydown', escape) })
</script>
<template>
  <header ref="root" class="creator-header" :class="{ 'on-home': route.path === '/' }">
    <div class="creator-nav"><AppLogo class="creator-logo" size="lg" />
      <nav class="creator-desktop-nav" aria-label="Main navigation"><button v-for="group in navigation" :key="group.label" type="button" :aria-expanded="menu === group.label" :aria-controls="`mega-${group.label}`" @click="menu = menu === group.label ? null : group.label" @keydown.down.prevent="focusMenu(group.label)">{{ group.label }} <svg class="nav-chevron" aria-hidden="true" width="12" height="12" viewBox="0 0 16 16" fill="none"><path d="m4 6 4 4 4-4" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" /></svg></button><NuxtLink to="/pricing">Pricing</NuxtLink></nav>
      <div class="creator-nav-actions"><NuxtLink v-if="!user" to="/login" class="creator-login">Log in</NuxtLink><NuxtLink :to="user ? '/dashboard' : '/register'" class="creator-signup">{{ user ? 'My workspace' : 'Sign up free' }}</NuxtLink></div><button type="button" class="creator-menu-button" :aria-expanded="mobile" aria-controls="mobile-navigation" :aria-label="mobile ? 'Close menu' : 'Open menu'" @click="mobile = !mobile; menu = null">{{ mobile ? '×' : '☰' }}</button></div>
    <div v-if="current" :id="`mega-${current.label}`" class="mega-menu" :aria-label="`${current.label} navigation`"><div v-for="column in current.columns" :key="column.title" class="mega-column"><p>{{ column.title }}</p><NuxtLink v-for="item in column.items" :key="item.to" :to="item.to" class="mega-item"><span class="mega-icon" aria-hidden="true">{{ item.icon }}</span><span><strong>{{ item.title }}</strong><small>{{ item.description }}</small></span><span class="mega-arrow" aria-hidden="true">↗</span></NuxtLink></div><NuxtLink :to="current.feature.to" class="mega-feature" :style="{ background: current.feature.color }"><span class="mega-feature-art" aria-hidden="true">{{ current.feature.icon }}</span><small>MADE FOR YOUR NEXT CHAPTER</small><strong>{{ current.feature.title }}</strong><span>{{ current.feature.description }}</span><b>Take a look ↗</b></NuxtLink></div>
    <nav v-if="mobile" id="mobile-navigation" class="creator-mobile-nav" aria-label="Mobile navigation"><div v-for="group in navigation" :key="group.label"><button type="button" :aria-expanded="menu === group.label" :aria-controls="`mobile-${group.label}`" @click="menu = menu === group.label ? null : group.label">{{ group.label }} <span>{{ menu === group.label ? '−' : '+' }}</span></button><div v-if="menu === group.label" :id="`mobile-${group.label}`"><template v-for="column in group.columns" :key="column.title"><p>{{ column.title }}</p><NuxtLink v-for="item in column.items" :key="item.to" :to="item.to">{{ item.title }}</NuxtLink></template></div></div><NuxtLink to="/pricing">Pricing</NuxtLink><NuxtLink v-if="!user" to="/login">Log in</NuxtLink><NuxtLink :to="user ? '/dashboard' : '/register'">{{ user ? 'My workspace' : 'Sign up free' }} ↗</NuxtLink></nav>
  </header>
</template>

<style scoped>
.creator-desktop-nav button,
.creator-desktop-nav > a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  line-height: 1.5;
  white-space: nowrap;
}
.nav-chevron { display: block; flex-shrink: 0; transition: transform 150ms ease; }
button[aria-expanded="true"] .nav-chevron { transform: rotate(180deg); }
@media (min-width: 1051px) {
  .creator-nav {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    column-gap: 20px;
    padding-inline: 32px;
  }
  .creator-desktop-nav { justify-self: center; margin-left: 0; }
  .creator-nav-actions { justify-self: end; }
}
</style>
