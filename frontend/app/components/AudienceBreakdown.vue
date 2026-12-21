<script setup lang="ts">
// Devices and countries for a page or a set of links. Rows arrive as raw labels
// ("mobile", "BD") with counts; this turns them into named, comparable figures.
interface Row { label: string | null; value: number }
const props = withDefaults(defineProps<{ devices: Row[]; countries?: Row[] | null; unit?: string }>(), { countries: null, unit: 'visits' })

const deviceKinds = [
  { key: 'mobile', name: 'Phone', icon: 'M8 3h8a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H8a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM11 18h2' },
  { key: 'desktop', name: 'Desktop', icon: 'M4 5h16a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1zM9 20h6M12 16v4' },
  { key: 'tablet', name: 'Tablet', icon: 'M6 3h12a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zM11 18h2' },
]
const share = (value: number, total: number) => total ? Math.round(value / total * 100) : 0
const deviceTotal = computed(() => props.devices.reduce((sum, row) => sum + row.value, 0))
const deviceCards = computed(() => {
  const count = (key: string) => props.devices.filter(row => (row.label || '').toLowerCase() === key).reduce((sum, row) => sum + row.value, 0)
  const cards = deviceKinds.map(kind => ({ ...kind, value: count(kind.key) }))
  // Bots, unknown agents and anything unclassified are shown together, and only when present.
  const other = deviceTotal.value - cards.reduce((sum, card) => sum + card.value, 0)
  if (other > 0) cards.push({ key: 'other', name: 'Other', icon: 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 8v5M12 16h.01', value: other })
  return cards.map(card => ({ ...card, percent: share(card.value, deviceTotal.value) }))
})

let regionNames: Intl.DisplayNames | undefined
try { regionNames = new Intl.DisplayNames(['en'], { type: 'region' }) } catch { /* Very old browsers: the code is shown instead. */ }
function countryName(code: string | null) {
  if (!code || !/^[A-Z]{2}$/.test(code) || ['XX', 'T1', 'ZZ'].includes(code)) return 'Unknown'
  try { const name = regionNames?.of(code); return name && name !== code ? name : code } catch { return code }
}
const countryRows = computed(() => {
  const totals = new Map<string, number>()
  for (const row of props.countries || []) {
    const name = countryName(row.label)
    totals.set(name, (totals.get(name) || 0) + row.value)
  }
  const all = [...totals].map(([name, value]) => ({ name, value })).sort((a, b) => (a.name === 'Unknown' ? 1 : 0) - (b.name === 'Unknown' ? 1 : 0) || b.value - a.value)
  const total = all.reduce((sum, row) => sum + row.value, 0)
  const top = all[0]?.value || 1
  return all.slice(0, 10).map(row => ({ ...row, percent: share(row.value, total), width: Math.max(3, Math.round(row.value / top * 100)) }))
})
const knownCountries = computed(() => countryRows.value.some(row => row.name !== 'Unknown'))
</script>

<template>
  <div class="grid gap-5 lg:grid-cols-2">
    <section class="surface p-5">
      <h2 class="text-sm font-semibold">Devices</h2>
      <p class="mt-1 text-xs text-text-muted">Which devices people used, by {{ unit }}.</p>
      <p v-if="!deviceTotal" class="mt-4 text-sm text-text-muted">No device data in this range yet.</p>
      <div v-else class="mt-4 grid grid-cols-2 gap-3" :class="deviceCards.length > 3 ? 'sm:grid-cols-4' : 'sm:grid-cols-3'">
        <div v-for="card in deviceCards" :key="card.key" class="rounded-lg border border-border p-3">
          <div class="flex items-center gap-2 text-xs text-text-secondary"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path :d="card.icon" /></svg>{{ card.name }}</div>
          <p class="mt-2 text-2xl font-bold tracking-[-0.03em]">{{ card.value.toLocaleString() }}</p>
          <p class="text-xs text-text-muted">{{ card.percent }}% of {{ unit }}</p>
          <span class="mt-2 block h-1.5 overflow-hidden rounded-full bg-surface2"><span class="block h-full rounded-full bg-brand" :style="{ width: `${card.percent}%` }" /></span>
        </div>
      </div>
    </section>
    <section class="surface p-5">
      <h2 class="text-sm font-semibold">Countries</h2>
      <p class="mt-1 text-xs text-text-muted">Where your visitors are, by {{ unit }}. Only the country is recorded, never an IP address.</p>
      <p v-if="countries === null" class="mt-4 text-sm text-text-muted">Country reporting is not switched on for this site yet.</p>
      <p v-else-if="!countryRows.length" class="mt-4 text-sm text-text-muted">No country data in this range yet.</p>
      <template v-else>
        <div class="mt-4 grid gap-3">
          <div v-for="row in countryRows" :key="row.name" class="flex items-center gap-3">
            <span class="w-32 truncate text-xs text-text-secondary" :title="row.name">{{ row.name }}</span>
            <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface2"><span class="block h-full rounded-full bg-brand" :style="{ width: `${row.width}%` }" /></span>
            <strong class="w-12 text-right text-xs">{{ row.value.toLocaleString() }}</strong>
            <span class="w-9 text-right text-xs text-text-muted">{{ row.percent }}%</span>
          </div>
        </div>
        <p v-if="!knownCountries" class="mt-4 text-xs text-text-muted">Earlier activity was recorded before country reporting was switched on. New visits will show their country.</p>
      </template>
    </section>
  </div>
</template>
