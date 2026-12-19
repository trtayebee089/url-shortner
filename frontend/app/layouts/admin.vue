<script setup lang="ts">
useSeoMeta({ robots: 'noindex, nofollow' })
const route = useRoute()
const { user, logout } = useAuth()
const open = ref(false)
const { pages } = useAccess()
const isActive = (to: string) => to === '/admin' ? route.path === to : route.path === to || route.path.startsWith(`${to}/`)
const title = computed(() => pages.value.find(page => isActive(page.path))?.label || 'Administration')
const initials = computed(() => user.value?.name?.split(/\s+/).map(part => part[0]).slice(0, 2).join('').toUpperCase() || 'A')
useSeoMeta({ title: () => pages.value.flatMap(page => [...(page.children || []), page]).find(item => item.path === route.path)?.label || 'Administration' })
function escape(event: KeyboardEvent) { if (event.key === 'Escape') open.value = false }
onMounted(() => document.addEventListener('keydown', escape)); onBeforeUnmount(() => document.removeEventListener('keydown', escape))
watch(() => route.path, () => { open.value = false })
</script>
<template>
  <div class="creator-workspace admin-workspace">
    <button v-if="open" class="workspace-scrim" aria-label="Close navigation" @click="open=false" />
    <div :class="open ? 'workspace-mobile-sidebar' : 'workspace-desktop-sidebar'">
      <aside class="workspace-sidebar">
        <div class="workspace-brand"><div><AppLogo class="creator-logo" /><p class="admin-badge">Administration</p></div><button v-if="open" aria-label="Close navigation" @click="open=false">×</button></div>
        <nav aria-label="Administration">
          <div class="workspace-nav-group">
            <template v-for="page in pages" :key="page.path">
              <NuxtLink :to="page.children?.[0]?.path || page.path" :class="{ active: isActive(page.path) && !page.children, 'admin-parent-open': isActive(page.path) && page.children }" :aria-current="route.path===page.path ? 'page' : undefined" :aria-expanded="page.children ? isActive(page.path) : undefined"><WorkspaceIcon :name="page.icon" />{{ page.label }}<span v-if="page.children" class="admin-chevron" aria-hidden="true">⌄</span></NuxtLink>
              <div v-if="page.children && isActive(page.path)" class="admin-subnav" role="group" :aria-label="page.label">
                <NuxtLink v-for="child in page.children" :key="child.path" :to="child.path" :class="{ active: route.path===child.path }" :aria-current="route.path===child.path ? 'page' : undefined">{{ child.label }}</NuxtLink>
              </div>
            </template>
          </div>
          <div class="workspace-nav-group"><p>Workspace</p><NuxtLink to="/dashboard"><WorkspaceIcon name="back" />Customer workspace</NuxtLink></div>
        </nav>
        <div class="workspace-sidebar-bottom">
          <NuxtLink to="/dashboard/profile" title="Your profile"><span class="workspace-user-avatar">{{ initials }}</span><span><strong>{{ user?.name || 'Administrator' }}</strong><small>{{ user?.email }}</small></span></NuxtLink>
          <button type="button" aria-label="Sign out" title="Sign out" @click="logout"><WorkspaceIcon name="signout" /></button>
        </div>
      </aside>
    </div>
    <div class="workspace-content">
      <header class="workspace-topbar"><button type="button" class="workspace-nav-toggle" :aria-expanded="open" aria-label="Open navigation" @click="open=true">☰</button><span>{{ title }}</span><div><span class="admin-role">{{ user?.role.replaceAll('_', ' ') }}</span></div></header>
      <main id="admin-main"><div class="dashboard-page"><slot /></div></main>
    </div>
  </div>
</template>
