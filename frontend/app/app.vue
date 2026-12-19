<script setup lang="ts">
import { isAdvertisingPath } from '~/utils/tracking'
const site = useSiteSettings()
const route = useRoute()
const advertising = computed(() => isAdvertisingPath(route.path) ? site.value.tracking : { enabled: false, entries: [] })
const customConsent = computed(() => isAdvertisingPath(route.path) && !!site.value.custom_code?.consent && !!(site.value.custom_code.head || site.value.custom_code.body))
const siteUrl = useRuntimeConfig().public.siteUrl.replace(/\/$/, '')
useHead(() => ({
  script: [{ key: 'site-schema', type: 'application/ld+json', innerHTML: JSON.stringify([
    { '@context': 'https://schema.org', '@type': 'Organization', name: site.value.name, legalName: site.value.copyright || site.value.name, url: siteUrl, logo: `${siteUrl}/images/247bd-logo-v2-20261124.png`, email: site.value.support_email, ...(site.value.phone ? { telephone: site.value.phone } : {}), ...(site.value.address ? { address: site.value.address } : {}) },
    { '@context': 'https://schema.org', '@type': 'WebSite', name: site.value.name, url: siteUrl },
  ]) }],
  titleTemplate: `%s · ${site.value.name}`,
  link: site.value.favicon_url ? [
    { key: 'site-favicon', rel: 'icon', type: 'image/png', href: site.value.favicon_url },
    { key: 'site-touch-icon', rel: 'apple-touch-icon', href: site.value.favicon_url },
  ] : [],
}))
</script>
<template>
  <NuxtRouteAnnouncer />
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
  <AppToast />
  <AdvertisingConsent :config="advertising" scope="site" :custom="customConsent" />
</template>
