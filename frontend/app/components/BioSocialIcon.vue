<script setup lang="ts">
import type { Platform } from '~/types/bio'
defineProps<{ platform: Platform }>()
const paths: Record<Platform, string> = {
  facebook: 'M14 21v-8h3l.5-4H14V7c0-1 .3-2 2-2h2V1.5A24 24 0 0015 1c-3 0-5 2-5 5v3H7v4h3v8',
  messenger: 'M12 2C6 2 2 6 2 11c0 3 1 5 4 7v4l4-2h2c6 0 10-4 10-9S18 2 12 2zm-6 12 5-6 3 3 4-2-5 6-3-3-4 2z',
  instagram: 'M7 2h10a5 5 0 015 5v10a5 5 0 01-5 5H7a5 5 0 01-5-5V7a5 5 0 015-5zm5 5a5 5 0 100 10 5 5 0 000-10zm6-3v2',
  tiktok: 'M14 3v12a5 5 0 11-5-5v3a2 2 0 102 2V3h3c0 3 2 5 5 5v3c-2 0-4-1-5-2',
  youtube: 'M3 5h18v14H3V5zm7 4v6l6-3-6-3z',
  whatsapp: 'M5 19l-3 3 1-6a10 10 0 1110 6c-3 0-5-1-8-3zm3-12c0 5 4 9 9 9l1-3-3-1-1 2-4-4 2-1-1-3-3 1z',
  website: 'M12 2a10 10 0 100 20 10 10 0 000-20zm0 0c-5 6-5 14 0 20 5-6 5-14 0-20zM2 12h20',
}
</script>
<template><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path :d="paths[platform]" /></svg></template>
