export default defineEventHandler((event) => {
  const config = useRuntimeConfig(event)
  const site = config.public.siteUrl.replace(/\/$/, '')
  // RFC 9116 requires an expiry; it rolls forward so the file never goes stale.
  const expires = new Date(Date.now() + 180 * 24 * 60 * 60 * 1000).toISOString()
  setResponseHeader(event, 'content-type', 'text/plain; charset=utf-8')
  setResponseHeader(event, 'Cache-Control', 'public, max-age=86400')
  return `Contact: mailto:${config.public.abuseEmail}\nExpires: ${expires}\nPreferred-Languages: en, bn\nCanonical: ${site}/.well-known/security.txt\nPolicy: ${site}/terms\n`
})
