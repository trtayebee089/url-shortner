import { isAdvertisingPath } from '../../utils/tracking'

export default defineEventHandler((event) => {
  const url = getRequestURL(event)
  const path = url.pathname.toLowerCase()
  const config = useRuntimeConfig(event)
  const site = new URL(config.public.siteUrl)
  // One public host: www.247.bd permanently redirects to 247.bd.
  if (url.hostname === `www.${site.hostname}`) {
    return sendRedirect(event, `${site.origin}${url.pathname}${url.search}`, 301)
  }
  // Never on a customer's own domain: includeSubDomains would force HTTPS on every site they run under it.
  if (site.protocol === 'https:' && !event.context.customDomain) {
    setResponseHeader(event, 'Strict-Transport-Security', 'max-age=31536000; includeSubDomains')
  }
  const apiOrigin = new URL(config.public.apiBase).origin
  const advertisingPage = isAdvertisingPath(path) || /^\/@[a-z0-9_.-]{3,30}$/.test(path)
  // googleads.g.doubleclick.net serves the Google Ads remarketing request as a script. The two CDN entries are
  // limited to the one package Meta's Tag Manager template loads (jsDelivr first, unpkg as its fallback).
  const adScripts = advertisingPage ? ' https://connect.facebook.net https://www.googletagmanager.com https://www.googleadservices.com https://www.google.com https://googleads.g.doubleclick.net https://cdn.jsdelivr.net/npm/meta-capi-param-builder-clientjs/ https://unpkg.com/meta-capi-param-builder-clientjs/ https://analytics.tiktok.com' : ''
  const adConnections = advertisingPage ? ' https://www.facebook.com https://connect.facebook.net https://www.googletagmanager.com https://www.googleadservices.com https://www.google.com https://googleads.g.doubleclick.net https://ad.doubleclick.net https://pagead2.googlesyndication.com https://*.google-analytics.com https://analytics.tiktok.com https://*.tiktok.com' : ''

  setResponseHeader(event, 'X-Content-Type-Options', 'nosniff')
  setResponseHeader(event, 'X-Frame-Options', 'DENY')
  setResponseHeader(event, 'Referrer-Policy', path === '/reset-password' ? 'no-referrer' : 'strict-origin-when-cross-origin')
  setResponseHeader(event, 'Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
  setResponseHeader(event, 'Content-Security-Policy', `default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: ${apiOrigin}${adConnections}; font-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline' https://static.cloudflareinsights.com${adScripts}; connect-src 'self' ${apiOrigin} https://cloudflareinsights.com${adConnections}; frame-src 'self'${advertisingPage ? ' https://www.googletagmanager.com' : ''}`)

  if (path.startsWith('/@')) { setResponseHeader(event, 'Cache-Control', 'no-store') }
  if (path.startsWith('/api/')) {
    setResponseHeader(event, 'Cache-Control', 'private, no-store')
  }
  if (/^\/(admin(?:\/|$)|dashboard(?:\/|$)|login$|register$|forgot-password$|reset-password$|verify-email$|unsubscribe$)/.test(path)) {
    setResponseHeader(event, 'X-Robots-Tag', 'noindex, nofollow')
    setResponseHeader(event, 'Cache-Control', 'private, no-store, max-age=0')
  }

})
