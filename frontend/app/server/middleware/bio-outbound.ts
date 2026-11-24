import { bioPathname } from '../../utils/bioRouting'

export default defineEventHandler((event) => {
  const match = bioPathname(getRequestURL(event)).match(/^\/@([a-zA-Z0-9_-]{3,30})\/out\/([a-fA-F0-9-]{36})\/?$/)
  if (!match || !['GET', 'HEAD'].includes(event.method)) return
  const target = new URL(useRuntimeConfig(event).apiBase)
  target.pathname = `/@${match[1]}/out/${match[2]}`
  target.search = ''
  setResponseHeader(event, 'Cache-Control', 'private, no-store')
  setResponseHeader(event, 'X-Robots-Tag', 'noindex, nofollow')
  return sendRedirect(event, target.toString(), 302)
})
