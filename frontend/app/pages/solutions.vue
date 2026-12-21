<script setup lang="ts">
import { audiences } from '~/utils/creatorCatalog'
useSeoPage('Link in bio for creators and businesses', 'Explore 247.bd bio pages for creators, musicians, small businesses, YouTubers, podcasters and professionals.', '/solutions', { breadcrumbs: [['Solutions', '/solutions']] })
</script>
<template><div class="creator-directory"><section class="directory-intro"><p class="creator-eyebrow">MANY PASSIONS. ONE HOME.</p><h1>Whatever you do, <br>make it <em>yours.</em></h1><p>There’s more to you than one link. Give it all a place to live.</p></section><section class="directory-body solution-grid"><NuxtLink v-for="a in audiences" :key="a.slug" :to="`/for/${a.slug}`" :style="{background:a.color}"><span aria-hidden="true">{{ a.icon }}</span><h2>247.bd for {{ a.title.toLowerCase() }}</h2><p>{{ a.description }}</p><b>Explore ↗</b></NuxtLink></section><CreatorCta /></div></template>
