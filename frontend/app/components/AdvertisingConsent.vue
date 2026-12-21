<script setup lang="ts">
import type { TrackingConfig } from '~/types/tracking'
import { behaviourDelivered, businessEvents, makeBehaviourEvent, safeTrackingLocation, startAdvertising } from '~/utils/tracking'

// `custom`: the site has custom head/body code that waits for this visitor's consent.
const props = defineProps<{ config: TrackingConfig; scope: string; custom?: boolean }>()
const customCodeActive = useState('custom-code-active', () => false)
const consent = useCookie<string | null>(`ad-consent-${props.scope}`, { sameSite: 'lax', path: '/', maxAge: 60 * 60 * 24 * 180 })
const router = useRouter()
const mounted = ref(false), preferences = ref(false)
// The banner opens by itself once the page has finished loading, so it never competes with the first paint.
const loaded = ref(false)
const ownSite = props.scope === 'site'
const available = computed(() => props.custom || (props.config.enabled && props.config.entries.some(entry => entry.enabled !== false)))
const eligible = computed(() => mounted.value && available.value && safeTrackingLocation(location.pathname, location.search, location.hash))
const prompt = computed(() => eligible.value && (preferences.value || (!consent.value && loaded.value)))
let runtime: ReturnType<typeof startAdvertising> = null
let stopNavigation: (() => void) | undefined
const onEvent = (event: Event) => {
  const data = (event as CustomEvent).detail
  if (runtime && consent.value === 'granted' && eligible.value && data && businessEvents.includes(data.event)) {
    runtime?.send(makeBehaviourEvent(data.event, location.pathname, data, typeof data.event_id === 'string' && /^[a-zA-Z0-9-]{1,100}$/.test(data.event_id) ? data.event_id : undefined))
    const pending = (window as any).__247PendingAds
    if (pending?.[props.scope]) pending[props.scope] = pending[props.scope].filter((item: any) => item.event_id !== data.event_id)
  }
}
function start() {
  if (!eligible.value || consent.value !== 'granted' || runtime) return
  runtime = startAdvertising(props.config)
  if (runtime) {
    const pending = (window as any).__247PendingAds
    for (const data of pending?.[props.scope] || []) runtime.send(data)
    if (pending) pending[props.scope] = []
  }
  // A new document prevents SDKs from following private routes or another bio owner.
  if (runtime) stopNavigation = router.beforeEach(async (to, from) => {
    if (to.fullPath !== from.fullPath) { await behaviourDelivered(); window.location.assign(to.fullPath); return false }
  })
}
function choose(value: 'granted' | 'denied') {
  consent.value = value; preferences.value = false
  if (value === 'denied' && (runtime || customCodeActive.value)) { runtime?.revoke(); void nextTick(() => window.location.reload()); return }
  // Custom code is written into the document by the server, so a granted choice needs a fresh one.
  if (value === 'granted' && props.custom && !customCodeActive.value) { void nextTick(() => window.location.reload()); return }
  start()
}
const onLoaded = () => { loaded.value = true }
onMounted(() => {
  mounted.value = true; window.addEventListener('247bd:behaviour', onEvent); start()
  if (document.readyState === 'complete') onLoaded()
  else window.addEventListener('load', onLoaded, { once: true })
})
watch(() => [props.config, eligible.value], start, { deep: true })
onBeforeUnmount(() => { stopNavigation?.(); window.removeEventListener('load', onLoaded); window.removeEventListener('247bd:behaviour', onEvent); runtime?.revoke() })
</script>
<template>
  <section v-if="prompt" class="ad-consent" aria-label="Advertising privacy choices">
    <!-- On the main site the tags are ours; on a customer's page they belong to that page's owner. -->
    <div v-if="ownSite"><h2><span aria-hidden="true">🍪</span> Help us keep 247.bd free</h2><p>We use cookies to see which ads bring people to 247.bd, so we can keep the free plan free. No data is sold. You can change this any time under Privacy choices.</p></div>
    <div v-else><h2>Advertising preferences</h2><p>Allow this page’s advertising partners to measure visits and actions? You can change your choice at any time under Privacy choices.</p></div>
    <!-- Decline stays as visible and as easy to press as Accept: an equal, free choice. -->
    <div class="ad-consent-actions"><button type="button" @click="choose('denied')">Decline</button><button type="button" class="ad-accept" @click="choose('granted')">Accept</button></div>
  </section>
  <button v-else-if="eligible && consent" type="button" class="ad-preferences" @click="preferences = true">Privacy choices</button>
</template>
<style scoped>
.ad-consent { position: fixed; left: 20px; right: 20px; bottom: 24px; z-index: 1000; max-width: 640px; margin: auto; display: flex; align-items: center; gap: 20px; padding: 22px 24px; background: #244f3a; color: #fff8f7; border: 0; border-radius: 20px; box-shadow: 0 12px 48px rgba(0, 0, 0, .35); font: 14px/1.5 Inter, sans-serif; animation: ad-consent-up .35s ease-out; }
.ad-consent h2 { margin: 0 0 5px; font-size: 17px; font-weight: 700; color: #d8ee96; }
.ad-consent p { margin: 0; font-size: 13.5px; line-height: 1.5; opacity: .95; }
.ad-consent-actions { flex-shrink: 0; display: flex; gap: 10px; }
.ad-consent button { cursor: pointer; padding: 12px 18px; font-size: 14px; font-weight: 600; border-radius: 999px; background: transparent; color: #fff8f7; border: 1px solid rgba(255, 248, 247, .5); }
.ad-consent .ad-accept { background: #d8ee96; color: #244f3a; border-color: #d8ee96; }
.ad-consent button:focus-visible { outline: 2px solid #d8ee96; outline-offset: 2px; }
.ad-preferences { position: fixed; z-index: 900; bottom: 12px; left: 12px; background: #fff; color: #252b22; border: 1px solid #dedfd5; border-radius: 8px; padding: 7px 10px; font: 11px Inter, sans-serif; box-shadow: 0 2px 8px #0001; }
@keyframes ad-consent-up { from { transform: translateY(24px); opacity: 0; } to { transform: none; opacity: 1; } }
/* Phones: text above two equal, full-width buttons, with Accept on the left as in the brief. */
@media (max-width: 640px) {
  .ad-consent { flex-direction: column; align-items: stretch; left: 12px; right: 12px; bottom: 12px; }
  .ad-consent-actions { flex-direction: row-reverse; }
  .ad-consent-actions button { flex: 1; }
}
@media (prefers-reduced-motion: reduce) { .ad-consent { animation: none; } }
</style>
