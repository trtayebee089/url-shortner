<script setup lang="ts">
// Settings has no page of its own: it opens on its first section.
definePageMeta({ layout: 'admin', middleware: ['management', () => navigateTo('/admin/settings/appearance', { replace: true })] })
</script>
<template><div /></template>
