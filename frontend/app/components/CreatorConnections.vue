<script setup lang="ts">
const search = ref('')
const connections = [
  { id:'social', title:'Instagram', icon:'◎', text:'Send visitors to your Instagram profile.', color:'#f0cee8' },
  { id:'tiktok', title:'TikTok', icon:'♪', text:'Put your TikTok profile a tap away.', color:'#dceac1' },
  { id:'video', title:'YouTube', icon:'▷', text:'Link to your channel or your newest video.', color:'#f2ba98' },
  { id:'facebook', title:'Facebook', icon:'f', text:'Help people find your Facebook page.', color:'#c4d7f4' },
  { id:'messaging', title:'WhatsApp', icon:'☏', text:'Create a contact link with your international number.', color:'#dceac1' },
  { id:'messenger', title:'Messenger', icon:'↯', text:'Give your audience a direct path to Messenger.', color:'#c5b5ec' },
  { id:'website', title:'Your website', icon:'↗', text:'Connect your portfolio, store or booking page.', color:'#f0e9da' },
]
const filtered = computed(()=>connections.filter(c=>`${c.title} ${c.text}`.toLowerCase().includes(search.value.toLowerCase())))
</script>
<template><div class="connections-directory"><label class="connections-search"><span class="sr-only">Search connections</span><input v-model="search" type="search" placeholder="Search connections" /></label><div class="connection-grid"><article v-for="c in filtered" :id="c.id" :key="c.id"><span :style="{background:c.color}" aria-hidden="true">{{ c.icon }}</span><small>PROFILE LINK</small><h2>{{ c.title }}</h2><p>{{ c.text }}</p><NuxtLink to="/dashboard/bio?section=content">Add to your page ↗</NuxtLink></article></div><p v-if="!filtered.length" role="status">No connections match your search.</p><p class="directory-note">These connections open external profile or website links. Account syncing, embedded players and automated messaging are not currently available.</p></div></template>
