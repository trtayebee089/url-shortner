<script setup lang="ts">
const props = defineProps<{ error: { statusCode?: number; statusMessage?: string; message?: string } }>()
const handle = () => clearError({ redirect: '/' })
const missing = computed(() => props.error.statusCode === 404)
useHead({ title: missing.value ? 'Page not found' : 'Something went wrong', meta: [{ name: 'robots', content: 'noindex' }] })
const links = [['Features', '/features'], ['Templates', '/templates'], ['Pricing', '/pricing'], ['Help center', '/help'], ['Contact', '/contact']]
</script>
<template><div class="grid min-h-screen place-items-center bg-canvas px-5"><div class="w-full max-w-md text-center"><AppLogo class="justify-center"/><p class="mt-10 text-sm font-semibold text-brand">{{ error.statusCode||500 }}</p><h1 class="mt-2 text-3xl font-bold tracking-[-0.03em]">{{ missing?'Page not found':error.statusCode===429?'Too many requests':'Something went wrong' }}</h1><p class="mt-3 text-sm text-text-secondary">{{ missing?'This page or short link does not exist. Check the address, or start from one of the pages below.':error.statusCode===429?'Please wait a moment before trying again.':'The request could not be completed. No internal exception details are shown.' }}</p><button class="btn-primary mt-7" @click="handle">Return home</button><nav v-if="missing" class="mt-8 flex flex-wrap justify-center gap-x-5 gap-y-2 text-sm" aria-label="Helpful pages"><a v-for="link in links" :key="link[1]" :href="link[1]" class="text-brand underline">{{ link[0] }}</a></nav></div></div></template>
