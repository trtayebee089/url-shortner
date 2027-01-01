import { describe, it, expect, vi, afterEach } from 'vitest'
import { behaviourDelivered, apiBehaviour, customCodeAllowed, customCodeOrigins, extendCsp, isAdvertisingPath, makeBehaviourEvent, recordBehaviour, safeTrackingLocation, startAdvertising } from '../app/utils/tracking'

afterEach(() => { document.head.querySelectorAll('[data-ad-sdk]').forEach(element => element.remove()); for (const cookie of document.cookie.split('; ')) document.cookie = cookie.split('=')[0] + '=; Max-Age=0; path=/'; window.history.replaceState({}, '', '/'); vi.restoreAllMocks() })
describe('advertising boundaries and real app events', () => {
  it('excludes credentials, admin, tokens, private URLs, and unknown query parameters', () => {
    expect(isAdvertisingPath('/admin/settings')).toBe(false)
    expect(isAdvertisingPath('/reset-password')).toBe(false)
    expect(isAdvertisingPath('/dashboard/api')).toBe(false)
    expect(isAdvertisingPath('/dashboard/billing')).toBe(true)
    expect(safeTrackingLocation('/pricing', '?utm_source=google')).toBe(true)
    expect(safeTrackingLocation('/pricing', '?gad_source=1&gad_campaignid=123&gclid=abc&gbraid=def&wbraid=ghi')).toBe(true)
    expect(safeTrackingLocation('/register', '?gtm_debug=1712345678901')).toBe(true)
    expect(safeTrackingLocation('/pricing', '?email=private@example.test')).toBe(false)
    expect(safeTrackingLocation('/auth/complete', '?ticket=secret')).toBe(false)
    expect(safeTrackingLocation('/@publicuser')).toBe(true)
    expect(safeTrackingLocation('/login', '', '#secret')).toBe(false)
    const event = makeBehaviourEvent('sign_up', '/register', { email: 'private@example.test', password: 'secret', token: 'token', destination_url: 'https://private.test', plan_id: 2 })
    expect(event.plan_id).toBe(2)
    expect(JSON.stringify(event)).not.toMatch(/private@example|secret|destination_url|token/)
    expect(makeBehaviourEvent('page_view', '/dashboard/links/982').page_path).toBe('/dashboard/private')
    expect(makeBehaviourEvent('select_plan', '/pricing', { plan_id: 2, billing_interval: 'month' }).ecommerce?.items?.[0]?.item_id).toBe('247bd-plan-2-month')
  })
  it('limits custom head and body code to advertising pages and to the visitor consent the admin chose', () => {
    const custom = { head: "<script>j.src='https://data.example.test/gtm.js?id='+i</script>", body: '<noscript><iframe src="https://data.example.test/ns.html"></iframe></noscript>', consent: true, domains: ['CDN.partner.test', '*.tags.test', 'https://bad.test/x'] }
    expect(customCodeAllowed(null, '/pricing', '', 'granted')).toBe(false)
    expect(customCodeAllowed({ ...custom, head: '', body: '' }, '/pricing', '', 'granted')).toBe(false)
    expect(customCodeAllowed(custom, '/pricing', '', null)).toBe(false)
    expect(customCodeAllowed(custom, '/pricing', '', 'denied')).toBe(false)
    expect(customCodeAllowed(custom, '/pricing', '?utm_source=google', 'granted')).toBe(true)
    expect(customCodeAllowed({ ...custom, consent: false }, '/', '', null)).toBe(true)
    for (const path of ['/admin/settings/tracking', '/reset-password', '/dashboard/api', '/@someone', '/auth/complete']) expect(customCodeAllowed({ ...custom, consent: false }, path, '', 'granted')).toBe(false)
    expect(customCodeAllowed({ ...custom, consent: false }, '/pricing', '?email=private@example.test', 'granted')).toBe(false)
    expect(customCodeOrigins(custom)).toEqual(['https://data.example.test', 'https://cdn.partner.test', 'https://*.tags.test'])
    const policy = "default-src 'self'; img-src 'self' data:; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-src 'self'; form-action 'self'"
    const extended = extendCsp(policy, ['https://data.example.test'])
    expect(extended).toContain("script-src 'self' 'unsafe-inline' https://data.example.test;")
    expect(extended).toContain("frame-src 'self' https://data.example.test;")
    expect(extended).toContain("img-src 'self' data: https://data.example.test;")
    expect(extended).toContain("default-src 'self';")
    expect(extended.endsWith("form-action 'self'")).toBe(true)
    expect(extendCsp(policy, [])).toBe(policy)
  })
  it('queues only already-consented actions and isolates customer bio consent from site consent', () => {
    const target = window as any
    target.__247PendingAds = {}; target.__247BehaviourIds = new Set(); target.dataLayer = []
    window.history.replaceState({}, '', '/pricing')
    recordBehaviour('login' as any, {}, 'excluded-login')
    recordBehaviour('logout' as any, {}, 'excluded-logout')
    expect(target.dataLayer).toHaveLength(0)
    recordBehaviour('select_plan', { method: 'social', email: 'private@example.test' }, 'login-before-consent')
    expect(target.__247PendingAds.site).toBeUndefined()
    document.cookie = 'ad-consent-site=granted; path=/'
    recordBehaviour('select_plan', { method: 'social', email: 'private@example.test' }, 'login-after-consent')
    expect(target.__247PendingAds.site).toHaveLength(1)
    expect(target.__247PendingAds.site[0].page_path).toBe('/pricing')
    expect(JSON.stringify(target.dataLayer)).not.toMatch(/secret|private@example/)
    window.history.replaceState({}, '', '/@person')
    recordBehaviour('bio_link_click', {}, 'bio-not-consented')
    expect(target.__247PendingAds.site).toHaveLength(1)
    expect(target.__247PendingAds['bio-person']).toBeUndefined()
    document.cookie = 'ad-consent-bio-person=granted; path=/'
    recordBehaviour('bio_link_click', {}, 'bio-consented')
    expect(target.__247PendingAds['bio-person']).toHaveLength(1)
    expect(target.__247PendingAds.site).toHaveLength(1)
  })
  it('holds navigation until Tag Manager confirms a conversion event, and reports a purchase once per browser', async () => {
    const target = window as any
    target.__247PendingAds = {}; target.__247BehaviourIds = new Set(); target.dataLayer = []
    window.localStorage.clear()
    window.history.replaceState({}, '', '/dashboard/billing')
    const seen: any[] = []
    const listener = (event: Event) => seen.push((event as CustomEvent).detail)
    window.addEventListener('247bd:behaviour', listener)
    try {
      // Without consent nothing is advertised, so there is nothing to wait for.
      recordBehaviour('begin_checkout', { plan_id: 2, billing_interval: 'month', value: 9, currency: 'USD' }, 'checkout-no-consent')
      expect(seen[0].eventCallback).toBeUndefined()
      await expect(Promise.race([behaviourDelivered().then(() => 'done'), new Promise(resolve => setTimeout(() => resolve('waiting'), 20))])).resolves.toBe('done')

      document.cookie = 'ad-consent-site=granted; path=/'
      target.google_tag_manager = {}
      recordBehaviour('begin_checkout', { plan_id: 2, billing_interval: 'month', value: 9, currency: 'USD' }, 'checkout-1')
      const detail = seen[1]
      expect(detail).toMatchObject({ event: 'begin_checkout', event_id: 'checkout-1', ecommerce: { value: 9, currency: 'USD' } })
      expect(typeof detail.eventCallback).toBe('function')
      // The stored copies carry data only, never the callback.
      expect(target.__247PendingAds.site.at(-1).eventCallback).toBeUndefined()
      expect(target.dataLayer.at(-1).eventCallback).toBeUndefined()
      let delivered = false
      void behaviourDelivered().then(() => { delivered = true })
      await new Promise(resolve => setTimeout(resolve, 30))
      expect(delivered).toBe(false)
      detail.eventCallback('GTM-TEST')
      await new Promise(resolve => setTimeout(resolve, 250))
      expect(delivered).toBe(true)

      // A reload of the confirmation page asks for the same receipt again: it must not become a second purchase.
      recordBehaviour('purchase', { transaction_id: 'receipt-1', value: 9, currency: 'USD' }, 'receipt-1')
      expect(seen.filter(item => item.event === 'purchase')).toHaveLength(1)
      seen.at(-1).eventCallback('GTM-TEST')
      target.__247BehaviourIds = new Set()
      recordBehaviour('purchase', { transaction_id: 'receipt-1', value: 9, currency: 'USD' }, 'receipt-1')
      expect(seen.filter(item => item.event === 'purchase')).toHaveLength(1)
      recordBehaviour('purchase', { transaction_id: 'receipt-2', value: 19, currency: 'USD' }, 'receipt-2')
      expect(seen.filter(item => item.event === 'purchase')).toHaveLength(2)
      seen.at(-1).eventCallback('GTM-TEST')
    } finally {
      window.removeEventListener('247bd:behaviour', listener)
      delete target.google_tag_manager
      window.localStorage.clear()
    }
  })

  it('maps successful API actions and never infers a purchase from a success flag', () => {
    expect(apiBehaviour('auth/register', 'POST', {}, {}).event).toBe('sign_up')
    expect(apiBehaviour('links', 'POST', { destination_url: 'private' }, {}).parameters).toBeUndefined()
    expect(apiBehaviour('billing/receipt', 'GET', {}, { data: null })).toBeNull()
    expect(apiBehaviour('billing/receipt', 'GET', {}, { data: { checkout: 'success' } })).toBeNull()
    expect(apiBehaviour('billing/receipt', 'GET', {}, { data: { verified: true, value: 19.99, currency: 'USD', event_id: 'verified-payment' } })).toMatchObject({ event: 'purchase', id: 'verified-payment', parameters: { value: 19.99 } })
    for (const path of ['auth/login', 'auth/social/exchange', 'auth/logout']) expect(apiBehaviour(path, 'POST', {}, {})).toBeNull()
    expect(apiBehaviour('management/plans', 'POST', {}, {})).toBeNull()
  })
  it('does not load a disabled config; routes consented events to explicit IDs exactly once', () => {
    const append = document.head.appendChild.bind(document.head)
    vi.spyOn(document.head, 'appendChild').mockImplementation((element: any) => { if (element.tagName === 'SCRIPT') element.type = 'application/json'; return append(element) })
    const target: any = { location: { origin: 'https://247.test', pathname: '/pricing' } }
    expect(startAdvertising({ enabled: false, entries: [] }, target, document)).toBeNull()
    expect(document.querySelectorAll('[data-ad-sdk]').length).toBe(0)
    const config: any = { enabled: true, entries: [
      { provider: 'meta', tag_id: '1234567890123' },
      { provider: 'meta', tag_id: '1234567890123' },
      { provider: 'google_ads', tag_id: 'AW-1234567', conversion_label: 'label123', conversion_event: 'purchase' },
      { provider: 'tiktok', tag_id: 'C1234567890ABCDEF' },
    ] }
    const runtime = startAdvertising(config, target, document)!
    expect(document.querySelectorAll('[data-ad-sdk]').length).toBe(3)
    expect(target.fbq.queue.filter((args: any[]) => args[0] === 'trackSingle' && args[2] === 'PageView')).toHaveLength(1)
    const purchase = makeBehaviourEvent('purchase', '/dashboard/billing', { value: 19.99, currency: 'USD', transaction_id: 'verified-payment' }, 'verified-payment')
    runtime.send(purchase); runtime.send(purchase)
    expect(target.fbq.queue.filter((args: any[]) => args[2] === 'Purchase')).toHaveLength(1)
    const conversions = target.adsDataLayer.filter((args: any) => args[0] === 'event' && args[1] === 'conversion')
    expect(conversions).toHaveLength(1)
    expect(conversions[0][2].send_to).toBe('AW-1234567/label123')
    expect(target.ttq._i.C1234567890ABCDEF.filter((args: any[]) => args[0] === 'track' && args[1] === 'CompletePayment')).toHaveLength(1)
    runtime.send(makeBehaviourEvent('page_view', '/admin/users', {}, 'private-event'))
    expect(target.fbq.queue.filter((args: any[]) => args[2] === 'login')).toHaveLength(0)
    runtime.revoke()
    expect(target.fbq.queue.at(-1)).toEqual(['consent', 'revoke'])
  })
})
