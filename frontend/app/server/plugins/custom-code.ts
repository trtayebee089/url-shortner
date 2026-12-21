import { customCodeAllowed, customCodeOrigins, extendCsp } from '../../utils/tracking'
import type { CustomCode } from '../../types/tracking'

// Writes the admin's custom tracking code into the document: head code first in <head>,
// body code right after the opening <body>.
//
// Server-rendered pages: the site-settings plugin decides per request and leaves the code
// in event.context. Workspace pages (/dashboard/…) are rendered in the browser only, so
// that plugin never runs for them on the server; the same decision is made here instead.
// Without this, sign-ups aside, every workspace action (checkout, purchase, publishing a
// page) happened on a page that had no tags to report it.
let cached: { custom: CustomCode | null; expires: number } | undefined

async function siteCustomCode(apiBase: string) {
  if (!cached || cached.expires < Date.now()) {
    try {
      const response = await $fetch<{ data: { custom_code?: CustomCode | null } }>(`${apiBase.replace(/\/$/, '')}/site-settings`, { timeout: 3000, retry: 0 })
      cached = { custom: response.data.custom_code || null, expires: Date.now() + 30_000 }
    } catch {
      // Keep the last known settings for a moment rather than hammering an unreachable API.
      cached = { custom: cached?.custom || null, expires: Date.now() + 5_000 }
    }
  }
  return cached.custom
}

export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('render:html', async (html, { event }) => {
    let code = event.context.customCode as { head?: string; body?: string } | undefined
    const url = getRequestURL(event)
    const path = url.pathname.toLowerCase()
    if (!code && (path === '/dashboard' || path.startsWith('/dashboard/'))) {
      const custom = await siteCustomCode(useRuntimeConfig(event).apiBase)
      const consent = (getCookie(event, 'ad-consent-site') || '').replace(/^"|"$/g, '')
      if (custom && customCodeAllowed(custom, path, url.search, consent)) {
        code = { head: custom.head, body: custom.body }
        const policy = event.node.res.getHeader('Content-Security-Policy')
        if (typeof policy === 'string') event.node.res.setHeader('Content-Security-Policy', extendCsp(policy, customCodeOrigins(custom)))
      }
    }
    if (!code) return
    // Tells the app the code is in this document, so it reloads on consent withdrawal and on navigation.
    html.head.unshift('<script>window.__247CustomCode=true</script>')
    if (code.head) html.head.unshift(code.head)
    if (code.body) html.bodyPrepend.unshift(code.body)
  })
})
