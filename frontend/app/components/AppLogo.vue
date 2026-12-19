<script setup lang="ts">
withDefaults(defineProps<{ size?: 'sm' | 'md' | 'lg'; inverse?: boolean }>(), { size: 'md', inverse: false })
const site = useSiteSettings()
</script>

<template>
  <NuxtLink to="/" class="app-logo" :class="{ 'app-logo-inverse': inverse }" :aria-label="`${site.name} home`">
    <BrandImage :size="size" />
  </NuxtLink>
</template>

<style>
.app-logo{display:inline-flex;align-items:center;flex-shrink:0;line-height:1;max-width:100%;vertical-align:middle}
.app-logo-inverse{background:#fffef9;border-radius:8px;padding:6px 10px}
</style>
