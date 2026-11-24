<script setup lang="ts">
defineProps<{ mobile?: boolean }>()
const emit = defineEmits<{ close: [] }>()
const route = useRoute(), { user, logout } = useAuth(), { pages, home } = useAccess()
const { enabled: bioEnabled, load: loadBio } = useBioCapability()
onMounted(loadBio)
const groups = computed(() => [
 {label:'CREATE',items:[{to:'/dashboard',label:'Home',icon:'⌂'},...(bioEnabled.value ? [{to:'/dashboard/bio',label:'My page',icon:'▤'},{to:'/dashboard/bio?section=appearance',label:'Design',icon:'◒'},{to:'/dashboard/bio-insights',label:'Insights',icon:'⌁'},{to:'/dashboard/share',label:'Share & QR',icon:'▦'}]:[])]},
 {label:'GROW',items:[{to:'/dashboard/connections',label:'Connections',icon:'⊕'},{to:'/templates',label:'Templates',icon:'✳'}]},
 {label:'SHORT LINKS',items:[{to:'/dashboard/links',label:'All short links',icon:'↗'},{to:'/dashboard/analytics',label:'Link analytics',icon:'⌁'},{to:'/dashboard/domains',label:'Domains',icon:'◎'},{to:'/dashboard/api',label:'Developer API',icon:'⌘'}]},
 {label:'ACCOUNT',items:[{to:'/dashboard/billing',label:'Billing',icon:'▤'},{to:'/dashboard/settings',label:'Settings',icon:'⚙'},{to:'/help',label:'Help center',icon:'?'}]},
])
function active(to:string) { if(to.includes('?'))return route.path==='/dashboard/bio'&&route.query.section==='appearance';if(to==='/dashboard/bio')return route.path===to&&route.query.section!=='appearance';return to==='/dashboard'?route.path===to:route.path===to||route.path.startsWith(to+'/') }
const initials = computed(()=>user.value?.name?.split(/\s+/).map(v=>v[0]).slice(0,2).join('').toUpperCase()||'U')
</script>
<template><aside class="workspace-sidebar"><div class="workspace-brand"><AppLogo class="creator-logo" /><button v-if="mobile" aria-label="Close navigation" @click="emit('close')">×</button></div><div class="workspace-account"><span>{{ initials }}</span><div><strong>{{ user?.name || 'My workspace' }}</strong><small>Your creator workspace</small></div><span aria-hidden="true">⌄</span></div><nav aria-label="Dashboard navigation"><NuxtLink v-if="pages.length" :to="home" class="workspace-admin" @click="emit('close')">Administration ↗</NuxtLink><div v-for="group in groups" :key="group.label" class="workspace-nav-group"><p>{{ group.label }}</p><NuxtLink v-for="item in group.items" :key="item.to" :to="item.to" :class="{active:active(item.to)}" :aria-current="active(item.to)?'page':undefined" @click="emit('close')"><span aria-hidden="true">{{ item.icon }}</span>{{ item.label }}</NuxtLink></div></nav><div class="workspace-sidebar-bottom"><NuxtLink to="/dashboard/profile" @click="emit('close')"><span class="workspace-user-avatar">{{ initials }}</span><span><strong>{{ user?.name }}</strong><small>{{ user?.email }}</small></span></NuxtLink><button @click="logout">Sign out ↗</button></div></aside></template>
