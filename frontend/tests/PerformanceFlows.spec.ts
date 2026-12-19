import { ref, computed, onMounted } from 'vue'
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { useAuth } from '../app/composables/useAuth'
import { useBioCapability } from '../app/composables/useBioCapability'
import BioDashboardCard from '../app/components/BioDashboardCard.vue'

afterEach(() => vi.unstubAllGlobals())
function setup(tokenValue: string | null = 'test-token') {
  const states = new Map<string, ReturnType<typeof ref>>()
  const app = {}, token = ref(tokenValue), request = vi.fn()
  vi.stubGlobal('useNuxtApp', () => app)
  vi.stubGlobal('useState', (key: string, init: () => unknown) => {
    if (!states.has(key)) states.set(key, ref(init()))
    return states.get(key)
  })
  vi.stubGlobal('useCookie', () => token)
  vi.stubGlobal('useApi', () => ({ request }))
  return { token, request }
}
describe('fast application loading', () => {
  it('does not call auth/me for a signed-out visitor', async () => {
    const { request } = setup(null)
    expect(await useAuth().fetchUser()).toBeNull()
    expect(request).not.toHaveBeenCalled()
  })
  it('shares concurrent authentication checks but refreshes subsequent checks', async () => {
    const { request } = setup()
    let finish!: (value: unknown) => void
    request.mockReturnValueOnce(new Promise(resolve => { finish = resolve }))
    const a = useAuth(), b = useAuth(), first = a.fetchUser(), second = b.fetchUser()
    expect(request).toHaveBeenCalledTimes(1)
    finish({ data: { id: 1 } })
    await Promise.all([first, second])
    request.mockResolvedValueOnce({ data: { id: 1 } })
    await a.fetchUser()
    expect(request).toHaveBeenCalledTimes(2)
  })
  it('does not restore a logged-out user from a late response', async () => {
    const { request, token } = setup()
    let finish!: (value: unknown) => void
    request.mockReturnValueOnce(new Promise(resolve => { finish = resolve }))
    const auth = useAuth(), result = auth.fetchUser()
    token.value = null
    finish({ data: { id: 1 } })
    await result
    expect(auth.user.value).toBeNull()
  })
  it('shares capability checks and retries after transient failure', async () => {
    const { request } = setup()
    request.mockRejectedValueOnce(new Error('offline'))
    await Promise.all([useBioCapability().load(), useBioCapability().load()])
    expect(request).toHaveBeenCalledTimes(1)
    request.mockResolvedValueOnce({ data: { enabled: true } })
    const capability = useBioCapability()
    await capability.load()
    expect(capability.enabled.value).toBe(true)
    await capability.load()
    expect(request).toHaveBeenCalledTimes(2)
  })
  it('shows the page editor while analytics is pending or unavailable', async () => {
    const { request } = setup()
    vi.stubGlobal('ref', ref); vi.stubGlobal('computed', computed); vi.stubGlobal('onMounted', onMounted)
    vi.stubGlobal('useBioCapability', () => ({ enabled: ref(true), load: vi.fn().mockResolvedValue(undefined) }))
    let fail!: (error: Error) => void
    request.mockResolvedValueOnce({ data: { username: 'creator', url: 'https://247.bd/@creator', status: 'published', draft_document: { profile: { name: 'Creator' }, appearance: { theme: 'minimal' } } } })
    request.mockReturnValueOnce(new Promise((_resolve, reject) => { fail = reject }))
    const wrapper = mount(BioDashboardCard, { global: { stubs: { NuxtLink: { template: '<a><slot/></a>' } } } })
    await flushPromises()
    expect(wrapper.text()).toContain('Edit your page')
    expect(wrapper.text()).not.toContain('Loading your page')
    fail(new Error('offline')); await flushPromises()
    expect(wrapper.text()).toContain('Edit your page')
    expect(wrapper.text()).toContain('Retry insights')
    expect(wrapper.find('.workspace-page-metrics').exists()).toBe(false)
  })
})
