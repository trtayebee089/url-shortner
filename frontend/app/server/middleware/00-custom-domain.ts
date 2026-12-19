// On a customer's own domain only their page is served; see server/plugins/custom-domain.ts.
// Named to run before the other middleware.
export default defineEventHandler(async (event) => {
  const custom = event.context.customDomain as { host: string; username: string } | undefined
  if (!custom) return
  const url = getRequestURL(event)
  const lower = url.pathname.toLowerCase().replace(/^\/%40/, '/@')
  const own = `/@${custom.username}`
  if (lower === '/' && ['GET', 'HEAD'].includes(event.method)) {
    // The domain's root shows the page itself: render the page's route and return it as this response.
    const page = await useNitroApp().localFetch(`${own}${url.search}`, { headers: { host: getRequestHeader(event, 'host') || custom.host, cookie: getRequestHeader(event, 'cookie') || '', 'user-agent': getRequestHeader(event, 'user-agent') || '', 'x-forwarded-proto': getRequestHeader(event, 'x-forwarded-proto') || '', 'x-forwarded-for': getRequestHeader(event, 'x-forwarded-for') || '' } })
    return sendWebResponse(event, page)
  }
  // The page itself, its share image and outbound links, plus the files the page loads.
  if (lower === own || lower.startsWith(`${own}/`) || lower.startsWith('/_') || lower.startsWith('/api/_') || /\.[a-z0-9]{2,5}$/.test(lower)) return
  // Everything else (sign-in, dashboard, pricing…) lives on the main site only.
  const site = new URL(useRuntimeConfig(event).public.siteUrl)
  return sendRedirect(event, `${site.origin}${url.pathname}${url.search}`, 302)
})
