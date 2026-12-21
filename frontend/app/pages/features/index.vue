<script setup lang="ts">
import { featurePages } from '~/utils/creatorCatalog'
useSeoPage('Link in bio features', 'Everything in 247.bd: a link in bio page, themes and templates, a URL shortener, QR codes, social links and analytics. Most of it is free.', '/features', { breadcrumbs: [['Features', '/features']] })
</script>
<template><div class="creator-directory"><section class="directory-intro"><p class="creator-eyebrow">A LITTLE LINK. A WORLD OF POSSIBILITIES.</p><h1>Everything you need. <br>All in <em>one place.</em></h1><p>Create your page, make it yours, share it everywhere. Get to know what your audience loves.</p></section><section class="directory-body solution-grid"><NuxtLink v-for="f in featurePages" :key="f.slug" :to="`/features/${f.slug}`" :style="{background:f.color}"><span aria-hidden="true">{{ f.icon }}</span><h2>{{ f.title }}</h2><p>{{ f.description }}</p><b>Explore feature ↗</b></NuxtLink></section><CreatorCta /></div></template>
