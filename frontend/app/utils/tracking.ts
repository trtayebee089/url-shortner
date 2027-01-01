import type { CustomCode, TrackingConfig } from '~/types/tracking'

export const businessEvents = ['page_view', 'sign_up', 'select_plan', 'begin_checkout', 'purchase', 'create_short_link', 'bio_publish', 'bio_unpublish', 'bio_link_click', 'share', 'qr_download'] as const
export type BusinessEvent = typeof businessEvents[number]
export interface EcommerceData { currency?: string; value?: number; transaction_id?: string; items?: { item_id: string; quantity: number }[] }
export interface BehaviourEvent { event: BusinessEvent; event_id: string; event_source: '247bd'; page_type: string; page_path: string; ecommerce?: EcommerceData; [key: string]: string | number | boolean | EcommerceData | undefined }
const permittedFields = new Set(['plan_id', 'billing_interval', 'value', 'currency', 'transaction_id', 'block_type', 'position', 'method'])
const workspacePages = new Set(['/dashboard', '/dashboard/bio', '/dashboard/bio-insights', '/dashboard/share', '/dashboard/connections', '/dashboard/tracking', '/dashboard/links', '/dashboard/analytics', '/dashboard/billing'])

export function isMarketingPath(path: string) {
  return path === '/' || /^\/(features|solutions|for|templates|pricing|integrations|contact|about|faq|help|resources|terms|privacy)(\/|$)/.test(path)
}
export function isAdvertisingPath(path: string) {
  return isMarketingPath(path) || workspacePages.has(path) || ['/register', '/login'].includes(path)
}
export function safeTrackingLocation(path: string, search = '', hash = '') {
  if (hash) return false
  // Google adds gad_source, gad_campaignid and gbraid/wbraid to ad clicks; Tag Assistant adds gtm_debug to the page it previews.
  const allowed = /^(utm_(source|medium|campaign|term|content|id)|gclid|gbraid|wbraid|gad_source|gad_campaignid|gtm_debug|fbclid|ttclid|msclkid|plan|interval|checkout)$/
  return [...new URLSearchParams(search).keys()].every(key => allowed.test(key)) && (isAdvertisingPath(path) || /^\/@[A-Za-z0-9_.-]{3,30}$/.test(path))
}
/** Custom head/body code runs only on the site's own advertising pages, never on admin, credential or customer bio pages. */
export function customCodeAllowed(custom: CustomCode | null | undefined, path: string, search: string, consent: string | null | undefined) {
  if (!custom || (!custom.head && !custom.body)) return false
  if (!isAdvertisingPath(path) || !safeTrackingLocation(path, search)) return false
  return !custom.consent || consent === 'granted'
}
/** Origins the custom code needs: every https URL it mentions plus the extra domains the admin listed. */
export function customCodeOrigins(custom: CustomCode) {
  const origins = new Set<string>()
  for (const match of `${custom.head}\n${custom.body}`.matchAll(/https:\/\/([a-z0-9.-]+\.[a-z]{2,})(?::\d+)?/gi)) origins.add(`https://${match[1]!.toLowerCase()}`)
  for (const domain of custom.domains || []) if (/^(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}$/i.test(domain)) origins.add(`https://${domain.toLowerCase()}`)
  return [...origins]
}
/** Adds origins to the directives third-party tags need, leaving every other directive untouched. */
export function extendCsp(policy: string, origins: string[]) {
  if (!origins.length) return policy
  const extra = ` ${origins.join(' ')}`
  const wanted = new Set(['script-src', 'connect-src', 'img-src', 'frame-src'])
  return policy.split(';').map((directive) => {
    const name = directive.trim().split(/\s+/)[0] || ''
    return wanted.has(name) ? `${directive.trimEnd()}${extra}` : directive
  }).join(';')
}
export function pageContext(path: string) {
  if (path.startsWith('/@')) return { page_type: 'bio', page_path: '/@profile' }
  if (path.startsWith('/admin')) return { page_type: 'admin', page_path: '/admin' }
  if (path.startsWith('/dashboard')) return { page_type: 'workspace', page_path: workspacePages.has(path) ? path : '/dashboard/private' }
  if (['/login', '/register'].includes(path)) return { page_type: 'account', page_path: path }
  return { page_type: isMarketingPath(path) ? 'marketing' : 'private', page_path: isMarketingPath(path) ? path : '/private' }
}
export function makeBehaviourEvent(event: BusinessEvent, path: string, parameters: Record<string, unknown> = {}, eventId?: string): BehaviourEvent {
  const data: BehaviourEvent = { event, event_id: eventId || crypto.randomUUID(), event_source: '247bd', ...pageContext(path) }
  for (const [key, value] of Object.entries(parameters)) {
    if (!permittedFields.has(key)) continue
    if (typeof value === 'number' && Number.isFinite(value)) data[key] = value
    if (typeof value === 'string' && value.length <= 100 && /^[\w .:-]+$/.test(value)) data[key] = value
  }
  if (['select_plan', 'begin_checkout', 'purchase'].includes(event)) {
    const ecommerce: EcommerceData = {}
    if (typeof data.currency === 'string' && /^[A-Z]{3}$/.test(data.currency)) ecommerce.currency = data.currency
    if (typeof data.value === 'number' && data.value >= 0) ecommerce.value = data.value
    if (typeof data.transaction_id === 'string') ecommerce.transaction_id = data.transaction_id
    if (typeof data.plan_id === 'number' && Number.isInteger(data.plan_id) && data.plan_id > 0 && ['month', 'year', 'free'].includes(String(data.billing_interval))) ecommerce.items = [{ item_id: `247bd-plan-${data.plan_id}-${data.billing_interval}`, quantity: 1 }]
    if (Object.keys(ecommerce).length) data.ecommerce = ecommerce
  }
  return data
}
// Events worth holding a navigation for: losing one of these loses a conversion.
const conversionEvents = new Set<BusinessEvent>(['sign_up', 'select_plan', 'begin_checkout', 'purchase', 'create_short_link', 'bio_publish'])
const deliveries = new Set<Promise<void>>()
/**
 * Resolves once advertising tags have handled every conversion event recorded so far.
 * Await it before sending the browser to another document (Stripe, a full page load):
 * leaving in the same instant cancels the tags' requests and the event never arrives.
 * It resolves at once when nothing is pending, and never waits longer than 1.5 seconds.
 */
export function behaviourDelivered(): Promise<void> {
  return Promise.all([...deliveries]).then(() => undefined)
}
/** A verified purchase is reported once per browser, however often the confirmation page is reloaded. */
function purchaseAlreadyReported(id: string, remember: boolean) {
  try {
    const seen: string[] = JSON.parse(window.localStorage.getItem('247bd-purchases') || '[]')
    if (seen.includes(id)) return true
    if (remember) window.localStorage.setItem('247bd-purchases', JSON.stringify([...seen.slice(-19), id]))
  } catch { /* Storage is unavailable: the in-page guard below still applies. */ }
  return false
}
export function recordBehaviour(event: BusinessEvent, parameters: Record<string, unknown> = {}, eventId?: string) {
  if (typeof window === 'undefined' || !(businessEvents as readonly string[]).includes(event)) return
  const eventPath = window.location.pathname
  const data = makeBehaviourEvent(event, eventPath, parameters, eventId)
  const target = window as any
  target.__247BehaviourIds = target.__247BehaviourIds || new Set<string>()
  const identity = `${event}:${data.event_id}`
  if (target.__247BehaviourIds.has(identity)) return
  target.__247BehaviourIds.add(identity)
  target.dataLayer = target.dataLayer || []
  target.dataLayer.push(data)
  if (target.dataLayer.length > 500) target.dataLayer.splice(0, target.dataLayer.length - 500)
  const scope = window.location.pathname.startsWith('/@') ? `bio-${window.location.pathname.slice(2).split('/')[0]?.toLowerCase()}` : 'site'
  const cookie = document.cookie.split('; ').find(value => value.startsWith(`ad-consent-${scope}=`))?.split('=').slice(1).join('=')
  const advertised = event !== 'page_view' && !!cookie && decodeURIComponent(cookie).replace(/^"|"$/g, '') === 'granted' && !['admin', 'private'].includes(data.page_type)
  if (event === 'purchase' && purchaseAlreadyReported(data.event_id, advertised)) return
  let detail: Record<string, unknown> = data
  if (advertised) {
    target.__247PendingAds = target.__247PendingAds || {}
    target.__247PendingAds[scope] = [...(target.__247PendingAds[scope] || []).slice(-49), data]
    const tagManager = !!target.google_tag_manager
    if (conversionEvents.has(event) && (tagManager || target.fbq || target.ttq || target.gtag)) {
      let finish!: () => void
      const delivery = new Promise<void>((resolve) => { finish = resolve })
      // Tag Manager reports back through eventCallback when its tags have fired; pixels loaded directly get a short grace period.
      const timer = setTimeout(finish, tagManager ? 1500 : 400)
      if (tagManager) detail = { ...data, eventCallback: () => { clearTimeout(timer); setTimeout(finish, 150) }, eventTimeout: 1200 }
      deliveries.add(delivery)
      void delivery.then(() => deliveries.delete(delivery))
    }
  }
  window.dispatchEvent(new CustomEvent('247bd:behaviour', { detail }))
}
export function apiBehaviour(path: string, method: string, body: any, response: any): { event: BusinessEvent; parameters?: Record<string, unknown>; id?: string } | null {
  if (method === 'GET' && path === 'billing/receipt' && response?.data?.verified === true) {
    return { event: 'purchase', parameters: { transaction_id: response.data.event_id, value: response.data.value, currency: response.data.currency, plan_id: response.data.plan_id, billing_interval: response.data.billing_interval }, id: response.data.event_id }
  }
  if (method !== 'POST') return null
  if (path === 'auth/register') return { event: 'sign_up', parameters: { method: 'email' } }
  if (path === 'links') return { event: 'create_short_link' }
  if (path === 'bio-page/publish') return { event: 'bio_publish' }
  if (path === 'bio-page/unpublish') return { event: 'bio_unpublish' }
  if (path === 'billing/checkout') return { event: 'begin_checkout', parameters: { plan_id: body?.plan_id, billing_interval: body?.interval, value: response?.data?.tracking?.value, currency: response?.data?.tracking?.currency } }
  return null
}

function script(document: Document, url: string, key: string) {
  if (document.querySelector(`script[data-ad-sdk="${key}"]`)) return
  const element = document.createElement('script')
  element.async = true; element.src = url; element.dataset.adSdk = key
  document.head.appendChild(element)
}
export function startAdvertising(config: TrackingConfig, target: any = window, document: Document = window.document) {
  const entries = [...new Map(config.entries.filter(entry => entry.enabled !== false).map(entry => [`${entry.provider}:${entry.tag_id}`, entry])).values()]
  if (!config.enabled || !entries.length) return null
  const cleanUrl = `${target.location.origin}${target.location.pathname}`
  target.adsDataLayer = target.adsDataLayer || []
  // The Google loader consumes native Arguments command objects, as in its base snippet.
  // eslint-disable-next-line prefer-rest-params
  function gtag(..._args: any[]) { target.adsDataLayer.push(arguments) }
  target.gtag = gtag
  gtag('consent', 'default', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
  gtag('consent', 'update', { ad_storage: 'granted', analytics_storage: 'granted', ad_user_data: 'granted', ad_personalization: 'granted' })
  let googleLoaded = false
  const fired = new Set<string>()
  for (const entry of entries) {
    if (entry.provider === 'meta') {
      if (!target.fbq) {
        const fbq: any = (...args: any[]) => fbq.callMethod ? fbq.callMethod(...args) : fbq.queue.push(args)
        fbq.queue = []; fbq.loaded = true; fbq.version = '2.0'; fbq.push = fbq
        target.fbq = fbq; target._fbq = fbq
        script(document, 'https://connect.facebook.net/en_US/fbevents.js', 'meta')
      }
      target.fbq('set', 'autoConfig', false, entry.tag_id)
      target.fbq('init', entry.tag_id)
      target.fbq('trackSingle', entry.tag_id, 'PageView')
    } else if (entry.provider === 'google_ads') {
      if (!googleLoaded) { script(document, `https://www.googletagmanager.com/gtag/js?id=${entry.tag_id}&l=adsDataLayer`, 'google'); gtag('js', new Date()); googleLoaded = true }
      gtag('config', entry.tag_id, { send_page_view: false, allow_enhanced_conversions: false, page_location: cleanUrl })
      gtag('event', 'page_view', { send_to: entry.tag_id, page_location: cleanUrl })
    } else if (entry.provider === 'google_tag_manager') {
      target.adsDataLayer.push({ 'gtm.start': Date.now(), event: 'gtm.js' })
      script(document, `https://www.googletagmanager.com/gtm.js?id=${entry.tag_id}&l=adsDataLayer`, entry.tag_id)
    } else if (entry.provider === 'tiktok') {
      const methods = ['page', 'track', 'identify', 'instances', 'debug', 'on', 'off', 'once', 'ready', 'alias', 'group', 'enableCookie', 'disableCookie', 'holdConsent', 'revokeConsent', 'grantConsent']
      target.TiktokAnalyticsObject = 'ttq'
      const ttq: any = target.ttq = target.ttq || []
      const defer = (queue: any, method: string) => { queue[method] = (...args: any[]) => queue.push([method, ...args]) }
      ttq.methods = methods; ttq.setAndDefer = defer
      for (const method of methods) if (!ttq[method]) defer(ttq, method)
      ttq._i = ttq._i || {}; ttq._t = ttq._t || {}; ttq._o = ttq._o || {}
      ttq._i[entry.tag_id] = []; ttq._i[entry.tag_id]._u = 'https://analytics.tiktok.com/i18n/pixel/events.js'
      ttq._t[entry.tag_id] = Date.now(); ttq._o[entry.tag_id] = { autoConfig: false }
      for (const method of methods) defer(ttq._i[entry.tag_id], method)
      ttq.instance = (id: string) => ttq._i[id]
      script(document, `https://analytics.tiktok.com/i18n/pixel/events.js?sdkid=${entry.tag_id}&lib=ttq`, entry.tag_id)
      ttq.grantConsent(); ttq.instance(entry.tag_id).page()
    }
  }
  function send(data: BehaviourEvent) {
    if (!(businessEvents as readonly string[]).includes(data.event)) return
    if (data.page_type === 'admin' || data.page_type === 'private' || data.event === 'page_view') return
    const identity = `${data.event}:${data.event_id}`
    if (fired.has(identity)) return
    fired.add(identity)
    target.adsDataLayer.push(data)
    const { event, event_id, event_source: _source, page_path: _path, page_type: _type, ecommerce, ...properties } = data
    const googleProperties = { ...properties, ...ecommerce }
    for (const entry of entries) {
      if (entry.provider === 'meta') {
        const standard: Record<string, string> = { sign_up: 'CompleteRegistration', begin_checkout: 'InitiateCheckout', purchase: 'Purchase' }
        const metaProperties = { ...properties, ...(ecommerce?.items?.length ? { content_type: 'product', content_ids: ecommerce.items.map(item => item.item_id) } : {}) }
        target.fbq(standard[event] ? 'trackSingle' : 'trackSingleCustom', entry.tag_id, standard[event] || event, metaProperties, { eventID: event_id })
      } else if (entry.provider === 'google_ads') {
        gtag('event', event, { ...googleProperties, event_id, send_to: entry.tag_id, page_location: cleanUrl })
        if (entry.conversion_label && entry.conversion_event === event) gtag('event', 'conversion', { ...googleProperties, event_id, send_to: `${entry.tag_id}/${entry.conversion_label}`, page_location: cleanUrl })
      } else if (entry.provider === 'tiktok') {
        const standard: Record<string, string> = { sign_up: 'CompleteRegistration', begin_checkout: 'InitiateCheckout', purchase: 'CompletePayment' }
        const tiktokProperties = { ...properties, ...(ecommerce?.items?.length ? { contents: ecommerce.items.map(item => ({ content_id: item.item_id, content_type: 'product', quantity: 1 })) } : {}) }
        target.ttq.instance(entry.tag_id).track(standard[event] || event, tiktokProperties, { event_id })
      }
    }
  }
  function revoke() {
    target.fbq?.('consent', 'revoke'); target.ttq?.revokeConsent?.()
    gtag('consent', 'update', { ad_storage: 'denied', analytics_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied' })
  }
  return { send, revoke }
}
