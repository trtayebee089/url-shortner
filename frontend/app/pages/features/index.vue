<script setup lang="ts">
import { featurePages } from '~/utils/creatorCatalog'
useSeoPage('Features', 'Create a bio page, customize your design, share QR codes and understand real clicks with 247.bd.', '/features', { breadcrumbs: [['Features', '/features']] })
</script>
<template><div class="creator-directory"><section class="directory-intro"><p class="creator-eyebrow">A LITTLE LINK. A WORLD OF POSSIBILITIES.</p><h1>Everything you need. <br>All in <em>one place.</em></h1><p>Create your page, make it yours, share it everywhere. Get to know what your audience loves.</p></section><section class="directory-body solution-grid"><NuxtLink v-for="f in featurePages" :key="f.slug" :to="`/features/${f.slug}`" :style="{background:f.color}"><span aria-hidden="true">{{ f.icon }}</span><h2>{{ f.title }}</h2><p>{{ f.description }}</p><b>Explore feature ↗</b></NuxtLink></section><CreatorCta /></div></template>
