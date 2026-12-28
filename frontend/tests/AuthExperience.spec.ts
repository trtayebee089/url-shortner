import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import Login from '../app/pages/login.vue'
import Register from '../app/pages/register.vue'
import SocialAuthOptions from '../app/components/SocialAuthOptions.vue'
import Complete from '../app/pages/auth/complete.vue'

afterEach(() => vi.unstubAllGlobals())

const shell = { template: '<div><h1>{{ title }}</h1><slot/></div>', props: ['title', 'description'] }
function setup(query: Record<string, string> = {}, verified = false) {
  const request = vi.fn().mockResolvedValue({ verified })
  vi.stubGlobal('useSeoPage', vi.fn())
  vi.stubGlobal('useRoute', () => ({ query }))
  vi.stubGlobal('useCookie', () => ({ value: null }))
  vi.stubGlobal('useApi', () => ({ request }))
  vi.stubGlobal('useAuth', () => ({ login: vi.fn(), register: vi.fn() }))
  vi.stubGlobal('useRuntimeConfig', () => ({ public: { apiBase: 'https://api.247.bd/api/v1' } }))
  vi.stubGlobal('navigateTo', vi.fn().mockResolvedValue(undefined))
  const global = { components: { AuthShell: shell, SocialAuthOptions }, stubs: { NuxtLink: { template: '<a><slot/></a>' } } }
  return { request, global }
}

describe('authentication experience', () => {
  it('returns a verified customer to the selected template after login', async () => {
    const { global } = setup()
    const intent = { value: '/dashboard/bio?template=bloom&section=appearance' as string | null }
    vi.stubGlobal('useCookie', () => intent)
    vi.stubGlobal('useAuth', () => ({ login: vi.fn().mockResolvedValue({ data: { user: { email_verified_at: '2026-11-05' } } }) }))
    const wrapper = mount(Login, { global })
    await wrapper.get('form').trigger('submit')
    await flushPromises()
    expect(vi.mocked(navigateTo)).toHaveBeenCalledWith('/dashboard/bio?template=bloom&section=appearance')
    expect(intent.value).toBeNull()
  })
  it('sends a visitor who picked a plan straight to Stripe after signing in or registering', async () => {
    const { global, request } = setup()
    request.mockResolvedValue({ data: { url: 'https://checkout.stripe.com/c/pay' } })
    const intent = { value: '/dashboard/billing?plan=4&interval=year' as string | null }
    vi.stubGlobal('useCookie', () => intent)
    // Not yet verified: paying comes first, confirming the email address happens from the dashboard.
    vi.stubGlobal('useAuth', () => ({ login: vi.fn().mockResolvedValue({ data: { user: { email_verified_at: null } } }), register: vi.fn().mockResolvedValue({ data: { user: { email_verified_at: null } } }) }))
    for (const component of [Login, Register]) {
      intent.value = '/dashboard/billing?plan=4&interval=year'
      vi.mocked(navigateTo).mockClear(); request.mockClear()
      const wrapper = mount(component, { global })
      await flushPromises()
      await wrapper.get('form').trigger('submit')
      await flushPromises()
      expect(request).toHaveBeenCalledWith('billing/checkout', { method: 'POST', body: { plan_id: 4, interval: 'year' } })
      expect(vi.mocked(navigateTo)).toHaveBeenCalledWith('https://checkout.stripe.com/c/pay', { external: true })
      expect(intent.value).toBeNull()
    }
  })
  it('falls back to the billing page when checkout cannot start, and keeps plain sign-ups on email verification', async () => {
    const { global, request } = setup()
    request.mockRejectedValue({ data: { message: 'You already have a subscription.' } })
    const intent = { value: '/dashboard/billing?plan=2' as string | null }
    vi.stubGlobal('useCookie', () => intent)
    vi.stubGlobal('useAuth', () => ({ login: vi.fn().mockResolvedValue({ data: { user: { email_verified_at: '2026-11-05' } } }), register: vi.fn().mockResolvedValue({ data: { user: { email_verified_at: null } } }) }))
    const login = mount(Login, { global })
    await flushPromises()
    await login.get('form').trigger('submit')
    await flushPromises()
    expect(vi.mocked(navigateTo)).toHaveBeenCalledWith('/dashboard/billing?plan=2')

    vi.mocked(navigateTo).mockClear(); request.mockClear()
    const register = mount(Register, { global })
    await flushPromises()
    await register.get('form').trigger('submit')
    await flushPromises()
    expect(request).not.toHaveBeenCalled()
    expect(vi.mocked(navigateTo)).toHaveBeenCalledWith('/verify-email')
  })
  it('renders email and password forms with enabled social options', () => {
    const { global } = setup()
    for (const component of [Login, Register]) {
      const wrapper = mount(component, { global })
      expect(wrapper.find('input[type="email"]').exists()).toBe(true)
      expect(wrapper.find('input[type="password"]').exists()).toBe(true)
      expect(wrapper.text()).toContain('Continue with Google')
      expect(wrapper.text()).toContain('Continue with Apple')
      expect(wrapper.findAll('button').filter(button => button.text().includes('Continue with') && button.attributes('disabled') === undefined)).toHaveLength(2)
    }
  })

  it('puts the social options above the form and the reset link beside the remember checkbox', () => {
    const { global } = setup()
    for (const component of [Login, Register]) {
      const html = mount(component, { global }).html()
      expect(html.indexOf('Continue with Apple')).toBeLessThan(html.indexOf('<form'))
    }
    const row = mount(Login, { global }).get('input[type="checkbox"]').element.closest('div')
    expect(row?.textContent).toContain('Forgot password?')
  })

  it('starts each provider at the configured API origin and shows a loading state', async () => {
    setup()
    const navigate = vi.fn().mockReturnValue(new Promise(() => {}))
    vi.stubGlobal('navigateTo', navigate)
    const google = mount(SocialAuthOptions)
    await google.get('button').trigger('click')
    expect(google.text()).toContain('Connecting…')
    expect(google.findAll('button[disabled]')).toHaveLength(2)
    expect(navigate).toHaveBeenCalledWith('https://api.247.bd/api/v1/auth/google', { external: true })

    const apple = mount(SocialAuthOptions)
    await apple.findAll('button')[1]!.trigger('click')
    expect(navigate).toHaveBeenCalledWith('https://api.247.bd/api/v1/auth/apple/redirect', { external: true })
  })

  it('restores the social buttons and shows an error when navigation fails', async () => {
    setup()
    vi.stubGlobal('navigateTo', vi.fn().mockRejectedValue(new Error('offline')))
    const wrapper = mount(SocialAuthOptions)
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('Unable to start Google sign-in')
    expect(wrapper.findAll('button[disabled]')).toHaveLength(0)
  })

  it('exchanges the OAuth ticket through the normal auth composable', async () => {
    setup({ ticket: 't'.repeat(64) })
    const finishSocialLogin = vi.fn().mockResolvedValue({ data: { user: { email_verified_at: '2026-09-24' } } })
    vi.stubGlobal('useAuth', () => ({ finishSocialLogin }))
    const wrapper = mount(Complete, { global: { components: { AuthShell: shell }, stubs: { NuxtLink: true } } })
    await flushPromises()
    expect(finishSocialLogin).toHaveBeenCalledWith('t'.repeat(64))
    expect(vi.mocked(navigateTo)).toHaveBeenCalledWith('/dashboard', { replace: true })
    expect(wrapper.text()).toContain('Connecting your account')
  })

  it('shows verification success only after the backend consumes a real proof', async () => {
    const { global, request } = setup({ verified: '1', proof: 'a'.repeat(64) }, true)
    const wrapper = mount(Login, { global })
    await flushPromises()
    expect(request).toHaveBeenCalledWith('auth/email/verification-proof', { method: 'POST', body: { proof: 'a'.repeat(64) } })
    expect(wrapper.text()).toContain('Email verified successfully!')
  })

  it('does not show success for a plain or failed verification query', async () => {
    const plain = setup({ verified: '1' }, true)
    const plainWrapper = mount(Login, { global: plain.global })
    await flushPromises()
    expect(plain.request).not.toHaveBeenCalled()
    expect(plainWrapper.text()).not.toContain('Email verified successfully!')

    const failed = setup({ verified: '1', proof: 'b'.repeat(64) }, false)
    const failedWrapper = mount(Login, { global: failed.global })
    await flushPromises()
    expect(failedWrapper.text()).not.toContain('Email verified successfully!')
  })

  it('shows a safe error after a rejected provider callback', () => {
    const { global } = setup({ oauth_error: 'state' })
    const wrapper = mount(Login, { global })
    expect(wrapper.get('[role="alert"]').text()).toContain('sign-in request expired')
  })
})
