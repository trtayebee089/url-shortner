// Recognises requests that arrive on a customer's own domain. What is served there
// is decided in server/middleware/00-custom-domain.ts.
const cache = new Map<string, { username: string; expires: number }>()

export default defineNitroPlugin((nitroApp) => {
  nitroApp.hooks.hook('request', async (event) => {
    const config = useRuntimeConfig(event)
    const site = new URL(config.public.siteUrl)
    const url = getRequestURL(event)
    const host = url.hostname.toLowerCase()
    // The site's own host, raw addresses and malformed hosts are never custom domains.
    if (host === site.hostname || host === `www.${site.hostname}` || !/^(?=.{4,191}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/.test(host)) return

    let entry = cache.get(host)
    if (!entry || entry.expires < Date.now()) {
      let username = ''
      try {
        username = (await $fetch<{ data: { username: string } }>(`public/bio-domains/${host}`, { baseURL: config.apiBase, timeout: 4000 })).data.username
      } catch { /* Unknown host, or the lookup failed: treat as not connected for a minute. */ }
      if (cache.size > 5000) cache.clear()
      entry = { username, expires: Date.now() + 60_000 }
      cache.set(host, entry)
    }
    // An unknown host keeps today's behaviour: the normal site answers.
    if (!entry.username) return

    event.context.customDomain = { host, username: entry.username }
  })
})
