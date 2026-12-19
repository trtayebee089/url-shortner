import type { FetchOptions } from 'ofetch'
import { apiBehaviour, recordBehaviour } from '~/utils/tracking'

export function useApi() {
  const { $api } = useNuxtApp()

  async function request<T>(path: string, options: FetchOptions<'json'> = {}): Promise<T> {
    const cleanPath = path.replace(/^\//, '')
    const response = await $api<T>(cleanPath, options)
    if (import.meta.client) {
      const event = apiBehaviour(cleanPath, String(options.method || 'GET').toUpperCase(), options.body, response)
      if (event) recordBehaviour(event.event, event.parameters, event.id)
    }
    return response
  }

  async function requestBlob(path: string, options: FetchOptions<'blob'> = {}): Promise<Blob> {
    const blob = await $api<Blob, 'blob'>(path.replace(/^\//, ''), { ...options, responseType: 'blob' })
    if (import.meta.client && /^(bio-page\/qr|links\/[^/]+\/qr)$/.test(path.replace(/^\//, ''))) recordBehaviour('qr_download')
    return blob
  }

  return { request, requestBlob }
}
