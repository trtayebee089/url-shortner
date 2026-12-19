import type { H3Event } from 'h3'
export async function packageFeed(event: H3Event, format: 'xml' | 'csv') {
  const config = useRuntimeConfig(event)
  const response = await $fetch.raw<string>(`${config.apiBase.replace(/\/$/, '')}/package-feed.${format}`, { responseType: 'text', ignoreResponseError: true, timeout: 10000, retry: 0 })
  if (response.status !== 200) throw createError({ statusCode: response.status, statusMessage: 'Package feed unavailable' })
  const etag = response.headers.get('etag')
  setResponseHeader(event, 'Cache-Control', 'no-cache')
  setResponseHeader(event, 'X-Robots-Tag', 'noindex')
  if (etag) setResponseHeader(event, 'ETag', etag)
  if (etag && getRequestHeader(event, 'if-none-match') === etag) { setResponseStatus(event, 304); return '' }
  setResponseHeader(event, 'Content-Type', format === 'xml' ? 'application/xml; charset=UTF-8' : 'text/csv; charset=UTF-8')
  return response._data || ''
}
