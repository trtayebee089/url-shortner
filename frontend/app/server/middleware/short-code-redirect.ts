import { getRequestURL, sendRedirect, setResponseHeader } from 'h3'
import { getShortCodeRedirectTarget } from '../../utils/shortCodeRedirect'

export default defineEventHandler(async (event) => {
  const apiBase = useRuntimeConfig(event).apiBase
  const target = getShortCodeRedirectTarget(event.method, getRequestURL(event), apiBase)
  if (!target) return

  // Unknown codes stay on this site so visitors get the branded 404 page with a
  // real 404 status, instead of bouncing to the API host. If the check itself
  // fails, redirect as before: a working link must never break.
  const code = new URL(target).pathname.slice(1)
  try {
    const status = await $fetch<{ data: { state: string } }>(`${apiBase.replace(/\/$/, '')}/short-codes/${code}/status`, { timeout: 1500, retry: 0 })
    if (status?.data?.state === 'missing') return
  }
  catch {
    // Fall through to the redirect.
  }

  setResponseHeader(event, 'Cache-Control', 'private, no-store')
  return sendRedirect(event, target, 302)
})
