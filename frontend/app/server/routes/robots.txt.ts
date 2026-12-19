export default defineEventHandler((event) => {
  const siteUrl = new URL(useRuntimeConfig(event).public.siteUrl)
  setResponseHeader(event, 'content-type', 'text/plain; charset=utf-8')
  // Sign-in pages are left crawlable on purpose: they carry a noindex tag, which a
  // crawler can only obey if it is allowed to fetch the page.
  return `User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /dashboard\nDisallow: /api\nSitemap: ${new URL('/sitemap.xml', siteUrl).toString()}\n`
})
