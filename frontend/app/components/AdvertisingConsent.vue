<script setup lang="ts">
import type { TrackingConfig } from '~/types/tracking'
import { businessEvents, makeBehaviourEvent, safeTrackingLocation, startAdvertising } from '~/utils/tracking'

// `custom`: the site has custom head/body code that waits for this visitor's consent.
const props = defineProps<{ config: TrackingConfig; scope: string; custom?: boolean }>()
const customCodeActive = useState('custom-code-active', () => false)
const consent = useCookie<string | null>(`ad-consent-${props.scope}`, { sameSite: 'lax', path: '/', maxAge: 60 * 60 * 24 * 180 })
const router = useRouter()
const mounted = ref(false), preferences = ref(false)
const available = computed(() => props.custom || (props.config.enabled && props.config.entries.some(entry => entry.enabled !== false)))
const eligible = computed(() => mounted.value && available.value && safeTrackingLocation(location.pathname, location.search, location.hash))
const prompt = computed(() => eligible.value && (!consent.value || preferences.value))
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
  if (runtime) stopNavigation = router.beforeEach((to, from) => {
    if (to.fullPath !== from.fullPath) { window.location.assign(to.fullPath); return false }
  })
}
function choose(value: 'granted' | 'denied') {
  consent.value = value; preferences.value = false
  if (value === 'denied' && (runtime || customCodeActive.value)) { runtime?.revoke(); void nextTick(() => window.location.reload()); return }
  // Custom code is written into the document by the server, so a granted choice needs a fresh one.
  if (value === 'granted' && props.custom && !customCodeActive.value) { void nextTick(() => window.location.reload()); return }
  start()
}
onMounted(() => { mounted.value = true; window.addEventListener('247bd:behaviour', onEvent); start() })
watch(() => [props.config, eligible.value], start, { deep: true })
onBeforeUnmount(() => { stopNavigation?.(); window.removeEventListener('247bd:behaviour', onEvent); runtime?.revoke() })
</script>
<template>
  <section v-if="prompt" class="ad-consent" aria-label="Advertising privacy choices">
    <div><h2>Advertising preferences</h2><p>Allow this page’s advertising partners to measure visits and actions? You can change your choice at any time.</p></div>
    <div class="ad-consent-actions"><button type="button" @click="choose('denied')">Decline</button><button type="button" class="ad-accept" @click="choose('granted')">Allow advertising</button></div>
  </section>
  <button v-else-if="eligible" type="button" class="ad-preferences" @click="preferences = true">Privacy choices</button>
</template>
<style scoped>
.ad-consent{position:fixed;z-index:1000;bottom:20px;left:20px;right:20px;max-width:860px;margin:auto;display:flex;gap:24px;align-items:center;padding:20px 24px;background:#fff;color:#252b22;border:1px solid #dedfd5;border-radius:16px;box-shadow:0 6px 35px #0002;font:14px/1.5 Inter,sans-serif}.ad-consent h2{font-size:15px;font-weight:700;margin:0 0 5px}.ad-consent p{font-size:12px;margin:0}.ad-consent-actions{display:flex;gap:10px;flex-shrink:0}.ad-consent button{border:1px solid #dedfd5;border-radius:8px;padding:10px 14px;font-size:12px;cursor:pointer}.ad-consent .ad-accept{background:#252b22;color:white}.ad-preferences{position:fixed;z-index:900;bottom:12px;left:12px;background:#fff;color:#252b22;border:1px solid #dedfd5;border-radius:8px;padding:7px 10px;font:11px Inter,sans-serif;box-shadow:0 2px 8px #0001}@media(max-width:600px){.ad-consent{left:12px;right:12px;bottom:12px;flex-direction:column;align-items:stretch;gap:14px;padding:18px}.ad-consent-actions button{flex:1}}
</style>
