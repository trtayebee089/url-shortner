<script setup lang="ts">
const columns = [
  { title: 'Explore', links: [['Link in bio', '/features/link-in-bio'], ['Short links', '/features/link-shortener'], ['Analytics', '/features/analytics'], ['QR codes', '/features/qr-codes'], ['Pricing', '/pricing']] },
  { title: 'Get inspired', links: [['Solutions', '/solutions'], ['Templates', '/templates'], ['Connections', '/integrations'], ['Resources', '/resources'], ['About 247URL', '/about']] },
  { title: 'Here to help', links: [['Help center', '/help'], ['Contact us', '/contact'], ['FAQs', '/faq'], ['Privacy', '/privacy'], ['Terms', '/terms']] },
]
</script>
<template><footer class="creator-footer"><div class="creator-wrap"><div class="footer-top"><div><AppLogo class="creator-logo" /><p>Everything you are.<br>One place to share it.</p></div><nav v-for="column in columns" :key="column.title" :aria-label="column.title"><h2>{{ column.title }}</h2><NuxtLink v-for="link in column.links" :key="link[0]" :to="link[1]">{{ link[0] }}</NuxtLink></nav></div><div class="footer-bottom"><span>© {{ new Date().getFullYear() }} 247URL</span><span>Made for your next big thing. <span aria-hidden="true">✳</span></span><a href="mailto:support@247.bd">support@247.bd ↗</a></div></div></footer></template>
