const pendingCapabilities = new WeakMap<object, Promise<void>>()

export function useBioCapability() {
  const enabled = useState('bio-enabled', () => false)
  const loaded = useState('bio-capability-loaded', () => false)
  const { request } = useApi()
  const app = useNuxtApp()
  async function load() {
    if (loaded.value) return
    const pending = pendingCapabilities.get(app)
    if (pending) return pending
    const promise = (async () => {
      try { const result = await request<{ data: { enabled: boolean } }>('bio-capabilities', { timeout: 10000, retry: 0 }); enabled.value = result.data.enabled; loaded.value = true }
      catch { enabled.value = false }
    })()
    pendingCapabilities.set(app, promise)
    try { await promise }
    finally { if (pendingCapabilities.get(app) === promise) pendingCapabilities.delete(app) }
  }
  return { enabled, load }
}
