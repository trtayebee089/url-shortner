import type { PublicSiteSettings } from '~/composables/useSiteSettings'
import { behaviourDelivered, customCodeAllowed, customCodeOrigins, extendCsp } from '~/utils/tracking'

export default defineNuxtPlugin(async () => {
  const settings = useSiteSettings()
  const config = useRuntimeConfig()
  // True when the server put the admin's custom head/body code into this document.
  const customCodeActive = useState('custom-code-active', () => false)
  try {
    const response = await $fetch<{ data: PublicSiteSettings }>(`${(import.meta.server ? config.apiBase : config.public.apiBase).replace(/\/$/, '')}/site-settings`, { timeout: 3000, retry: 0, credentials: 'omit' })
    settings.value = response.data
  } catch {
    // Preserve usable branding and contact defaults if the API is unavailable.
  }
  if (import.meta.server) {
    const event = useRequestEvent()
    const custom = settings.value.custom_code
    const url = useRequestURL()
    if (event && custom && customCodeAllowed(custom, url.pathname.toLowerCase(), url.search, useCookie<string | null>('ad-consent-site').value)) {
      // The Nitro render hook writes this into <head> and right after <body>.
      event.context.customCode = { head: custom.head, body: custom.body }
      const policy = event.node.res.getHeader('Content-Security-Policy')
      if (typeof policy === 'string') event.node.res.setHeader('Content-Security-Policy', extendCsp(policy, customCodeOrigins(custom)))
      customCodeActive.value = true
    }
    // The code itself travels in the HTML, not a second time in the page payload.
    if (custom) settings.value = { ...settings.value, custom_code: { ...custom, head: custom.head ? '1' : '', body: custom.body ? '1' : '' } }
  } else {
    // Workspace pages are not server-rendered, so the server marks the document instead of the page state.
    if ((window as any).__247CustomCode) customCodeActive.value = true
  }
  if (import.meta.client && customCodeActive.value) {
    // A new document keeps third-party tags from following visitors into private or admin routes.
    useRouter().beforeEach(async (to, from) => {
      if (to.fullPath !== from.fullPath) {
        // Leaving this document cancels tag requests still in flight, so a just-recorded sign-up or plan choice is sent first.
        await behaviourDelivered()
        window.location.assign(to.fullPath)
        return false
      }
    })
  }
})
