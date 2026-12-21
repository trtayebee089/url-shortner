<script setup lang="ts">
const site = useSiteSettings()
const columns = [
  { title: 'Explore', links: [['All features', '/features'], ['Link in bio', '/features/link-in-bio'], ['Design & themes', '/features/design'], ['Social links', '/features/social-links'], ['Short links', '/features/link-shortener'], ['Analytics', '/features/analytics'], ['QR codes', '/features/qr-codes'], ['Pricing', '/pricing']] },
  { title: 'Get inspired', links: [['Solutions', '/solutions'], ['Templates', '/templates'], ['Connections', '/integrations'], ['Guides', '/resources'], ['247.bd vs Linktree', '/resources/247bd-vs-linktree'], ['247.bd vs Bitly', '/resources/247bd-vs-bitly'], ['About 247.bd', '/about']] },
  { title: 'Here to help', links: [['Help center', '/help'], ['Contact us', '/contact'], ['FAQs', '/faq'], ['Privacy', '/privacy'], ['Terms', '/terms']] },
]
</script>
<template><footer class="creator-footer"><div class="creator-wrap"><div class="footer-top"><div><AppLogo class="creator-logo" /><p>{{ site.tagline }}</p></div><nav v-for="column in columns" :key="column.title" :aria-label="column.title"><h2>{{ column.title }}</h2><NuxtLink v-for="link in column.links" :key="link[0]" :to="link[1]">{{ link[0] }}</NuxtLink></nav></div><div class="footer-bottom"><span>© {{ new Date().getFullYear() }} {{ site.copyright }}</span><span>Made for your next big thing. <span aria-hidden="true">✳</span></span><a :href="`mailto:${site.support_email}`">{{ site.support_email }} ↗</a></div></div></footer></template>
