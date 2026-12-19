<script setup lang="ts">
withDefaults(defineProps<{ size?: 'sm' | 'md' | 'lg' | 'display'; decorative?: boolean }>(), { size: 'md', decorative: false })
const site = useSiteSettings()
</script>

<template>
  <img :src="site.logo_url || '/images/247bd-logo-v2-20261124.webp'" :alt="decorative ? '' : site.name" :width="site.logo_url ? undefined : 768" :height="site.logo_url ? undefined : 196" class="brand-image" :class="`brand-image-${size}`" decoding="async" />
</template>

<style>
.brand-image{display:block;object-fit:contain;flex-shrink:0;max-width:100%;height:auto}
.brand-image-sm{width:64px}.brand-image-md{width:88px}.brand-image-lg{width:112px}.brand-image-display{width:min(100%,620px)}
@media(max-width:480px){.brand-image-md{width:76px}.brand-image-lg{width:96px}}
</style>
