import type { PublicSiteSettings } from '~/composables/useSiteSettings'

export default defineNuxtPlugin(async () => {
  const settings = useSiteSettings()
  const config = useRuntimeConfig()
  try {
    const response = await $fetch<{ data: PublicSiteSettings }>(`${(import.meta.server ? config.apiBase : config.public.apiBase).replace(/\/$/, '')}/site-settings`, { timeout: 3000, retry: 0, credentials: 'omit' })
    settings.value = response.data
  } catch {
    // Preserve usable branding and contact defaults if the API is unavailable.
  }
})
