<script setup lang="ts">
useSeoMeta({robots:'noindex, nofollow'})
const open=ref(false),route=useRoute()
const title=computed(()=>route.path==='/dashboard'?'Your workspace':route.path==='/dashboard/bio'?(route.query.section==='appearance'?'Design your page':'My page'):route.path==='/dashboard/bio-insights'?'Page insights':route.path==='/dashboard/share'?'Share your world':'Your workspace')
watch(()=>route.fullPath,()=>{open.value=false})
function escape(e:KeyboardEvent){if(e.key==='Escape')open.value=false}
onMounted(()=>document.addEventListener('keydown',escape));onBeforeUnmount(()=>document.removeEventListener('keydown',escape))
</script>
<template><div class="creator-workspace"><div class="workspace-desktop-sidebar"><DashboardSidebar /></div><div v-if="open" class="workspace-scrim" @click="open=false"/><div v-if="open" class="workspace-mobile-sidebar"><DashboardSidebar mobile @close="open=false"/></div><div class="workspace-content"><header class="workspace-topbar"><button type="button" class="workspace-nav-toggle" :aria-expanded="open" aria-label="Open navigation" @click="open=true">☰</button><span>{{ title }}</span><div><NuxtLink to="/help">Help <span aria-hidden="true">↗</span></NuxtLink><NuxtLink to="/dashboard/share" class="workspace-share-button">Share <span aria-hidden="true">↗</span></NuxtLink></div></header><main id="workspace-main"><AccountNotices /><slot /></main></div></div></template>
