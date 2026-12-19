<script setup lang="ts">
import type { WorkspaceIconName } from './WorkspaceIcon.vue'
defineProps<{ mobile?: boolean }>()
const emit = defineEmits<{ close: [] }>()
const route = useRoute(), { user, logout } = useAuth(), { pages, home } = useAccess()
const { enabled: bioEnabled, load: loadBio } = useBioCapability()
onMounted(loadBio)
type NavItem = { to: string; label: string; icon: WorkspaceIconName }
const groups = computed<{ label: string; items: NavItem[] }[]>(() => [
 {label:'Create',items:[{to:'/dashboard',label:'Home',icon:'home'},...(bioEnabled.value ? [{to:'/dashboard/bio',label:'My page',icon:'page'},{to:'/dashboard/bio?section=appearance',label:'Design',icon:'design'},{to:'/dashboard/bio-insights',label:'Insights',icon:'insights'},{to:'/dashboard/share',label:'Share & QR',icon:'share'}] as NavItem[]:[])]},
 {label:'Grow',items:[{to:'/dashboard/connections',label:'Connections',icon:'connections'},{to:'/dashboard/subscribers',label:'Subscribers',icon:'mail'},{to:'/dashboard/domains',label:'Custom domain',icon:'domains'},{to:'/dashboard/tracking',label:'Tracking',icon:'tracking'},{to:'/templates',label:'Templates',icon:'templates'}]},
 {label:'Short links',items:[{to:'/dashboard/links',label:'All short links',icon:'links'},{to:'/dashboard/analytics',label:'Link analytics',icon:'analytics'},{to:'/dashboard/api',label:'Developer API',icon:'api'}]},
 {label:'Account',items:[{to:'/dashboard/billing',label:'Billing',icon:'billing'},{to:'/dashboard/settings',label:'Settings',icon:'settings'},{to:'/help',label:'Help center',icon:'help'}]},
])
function active(to:string) { if(to.includes('?'))return route.path==='/dashboard/bio'&&route.query.section==='appearance';if(to==='/dashboard/bio')return route.path===to&&route.query.section!=='appearance';return to==='/dashboard'?route.path===to:route.path===to||route.path.startsWith(to+'/') }
const initials = computed(()=>user.value?.name?.split(/\s+/).map(v=>v[0]).slice(0,2).join('').toUpperCase()||'U')
</script>
<template>
  <aside class="workspace-sidebar">
    <div class="workspace-brand"><AppLogo class="creator-logo" /><button v-if="mobile" aria-label="Close navigation" @click="emit('close')">×</button></div>
    <nav aria-label="Dashboard navigation">
      <NuxtLink v-if="pages.length" :to="home" class="workspace-admin" @click="emit('close')"><WorkspaceIcon name="admin" />Administration<span aria-hidden="true">↗</span></NuxtLink>
      <div v-for="group in groups" :key="group.label" class="workspace-nav-group">
        <p>{{ group.label }}</p>
        <NuxtLink v-for="item in group.items" :key="item.to" :to="item.to" :class="{active:active(item.to)}" :aria-current="active(item.to)?'page':undefined" @click="emit('close')"><WorkspaceIcon :name="item.icon" />{{ item.label }}</NuxtLink>
      </div>
    </nav>
    <div class="workspace-sidebar-bottom">
      <NuxtLink to="/dashboard/profile" title="Your profile" @click="emit('close')"><span class="workspace-user-avatar">{{ initials }}</span><span><strong>{{ user?.name || 'My workspace' }}</strong><small>{{ user?.email }}</small></span></NuxtLink>
      <button type="button" aria-label="Sign out" title="Sign out" @click="logout"><WorkspaceIcon name="signout" /></button>
    </div>
  </aside>
</template>
