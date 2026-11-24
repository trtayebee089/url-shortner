// Only the local customer workspace is a valid return destination.
export function safeCreatorIntent(value: unknown): string | null {
  if (typeof value !== 'string' || value.length > 1000 || value.includes('\\') || [...value].some(c => c.charCodeAt(0) <= 32 || c.charCodeAt(0) === 127)) return null
  try {
    const url = new URL(value, 'https://247.bd')
    if (url.origin !== 'https://247.bd' || !value.startsWith('/') || value.startsWith('//')) return null
    if (url.pathname !== '/dashboard' && !url.pathname.startsWith('/dashboard/')) return null
    return url.pathname + url.search
  } catch { return null }
}
