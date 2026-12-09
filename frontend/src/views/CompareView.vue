<template>
  <PageHeader :eyebrow="t('cmp.eyebrow')" :title="t('footer.compareBikes')">
    <template #lead>
      <i18n-t keypath="cmp.lead" scope="global"><template #btn><strong>+ {{ t('nav.compare') }}</strong></template><template #cat><router-link to="/bikes">{{ t('cmp.catalogue') }}</router-link></template></i18n-t>
    </template>
  </PageHeader>

  <div class="cmp" :style="{ '--cols': cols }">
    <!-- Column heads: one slot per bike, like a product comparison page -->
    <div ref="slotsEl" class="cmp-cols cmp-slots">
      <div v-for="(it, i) in slots" :key="it ? it.brand + it.model : 'empty' + i" class="cmp-slot" :class="{ 'cmp-slot--empty': !it }">
        <template v-if="it">
          <button type="button" class="cmp-slot__x" :aria-label="t('cmp.remove', { name: `${it.brand} ${it.model}` })" @click="compare.removeAt(i)">×</button>
          <div class="cmp-slot__media">
            <img v-if="it.image_url" :src="it.image_url" :alt="`${it.brand} ${it.model} ${it.frame_size || ''}`" loading="lazy" decoding="async" />
          </div>
          <p class="cmp-slot__brand">{{ it.brand }}</p>
          <h2 class="cmp-slot__model">{{ it.model }}</h2>
          <p class="cmp-slot__year">{{ yearsLabel(it) || t('cmp.yearNa') }}</p>
          <div class="cmp-slot__sizes" role="group" :aria-label="t('cmp.frameSizeOf', { name: `${it.brand} ${it.model}` })">
            <button
              v-for="s in sizesFor(it)"
              :key="s.id"
              type="button"
              class="cmp-size"
              :class="{ 'is-on': s.id === it.id, 'is-you': yourSize[keyOf(it)]?.best_id === s.id }"
              :aria-pressed="s.id === it.id"
              :title="yourSize[keyOf(it)]?.best_id === s.id ? t('bike.yourSize') : null"
              @click="compare.setSize(i, s)"
            >{{ s.frame_size ?? '—' }}</button>
          </div>
          <p v-if="yourSize[keyOf(it)]?.best_id" class="cmp-slot__you">
            <span class="cmp-dot" aria-hidden="true" /> {{ t('cmp.yourSizeIs', { size: yourSize[keyOf(it)].best_size }) }}
          </p>
          <button type="button" class="cmp-slot__change" @click="openSearch(i)">{{ t('cmp.changeBike') }}</button>
        </template>
        <button v-else type="button" class="cmp-add" @click="openSearch(i)">
          <span class="cmp-add__plus" aria-hidden="true">+</span>
          <span class="cmp-add__text">{{ compare.count === 0 && i === 0 ? t('cmp.chooseBike') : t('search.addBike') }}</span>
          <span class="cmp-add__hint">{{ t('cmp.searchHint') }}</span>
        </button>
      </div>
    </div>

    <!-- Names stay on screen while you scroll the numbers -->
    <div v-if="showSticky && compare.count" class="cmp-sticky" aria-hidden="true">
      <div class="cmp-cols" :style="stickyBox">
        <div v-for="(it, i) in slots" :key="i" class="cmp-sticky__cell">
          <template v-if="it">
            <img v-if="it.image_url" :src="it.image_url" :alt="`${it.brand} ${it.model}`" />
            <span><b>{{ it.brand }}</b> {{ it.model }} · {{ it.frame_size }}</span>
          </template>
        </div>
      </div>
    </div>

    <div v-if="compare.count === 0" class="cmp-empty">
      <p class="cmp-empty__title">{{ t('cmp.startAny') }}</p>
      <p class="mb-3">{{ t('cmp.typeName') }}</p>
      <div class="d-flex flex-wrap gap-2">
        <button v-for="q in starters" :key="q.label" type="button" class="cmp-starter" @click="startWith(q)">{{ q.key ? t(q.label) : q.label }}</button>
      </div>
    </div>

    <p v-else-if="compare.count === 1" class="cmp-hint">{{ t('cmp.addMore') }}</p>

    <div v-if="err" class="alert alert-danger mt-3">{{ err }}</div>

    <template v-if="bikes.length">
      <!-- Plain-language summary of what changes against the first bike -->
      <section v-if="summaries.length" class="cmp-section">
        <h3 class="cmp-h">{{ t('cmp.whatChanges') }}</h3>
        <div class="cmp-cols">
          <div v-for="(s, i) in summaryCols" :key="i" class="cmp-cell cmp-cell--text">
            <template v-if="i === 0 && bikes[0]">
              <p class="cmp-muted mb-0">{{ t('cmp.reference') }}</p>
            </template>
            <ul v-else-if="s && s.length" class="cmp-summary">
              <li v-for="line in s" :key="line">{{ line }}</li>
            </ul>
            <p v-else-if="s" class="cmp-muted mb-0">{{ t('cmp.almostSame') }}</p>
          </div>
        </div>
      </section>

      <section v-if="bikes.length >= 1" class="cmp-section">
        <h3 class="cmp-h">{{ t('cmp.onTop') }}</h3>
        <GeometryOverlay :bikes="bikes.map((b) => ({ ...b, label: `${b.brand} ${b.model} ${b.frame_size ?? ''}`.trim() }))" />
      </section>

      <section class="cmp-section">
        <div class="cmp-tablehead">
          <h3 class="cmp-h mb-0">{{ t('cmp.geometry') }}</h3>
          <label v-if="bikes.length > 1" class="cmp-toggle">
            <input v-model="onlyDiff" type="checkbox" /> {{ t('cmp.onlyDiff') }}
          </label>
        </div>
        <div v-for="grp in groups" :key="grp.id" class="cmp-group">
          <p class="cmp-group__title">{{ grp.title }} <span>{{ grp.blurb }}</span></p>
          <div v-for="row in grp.rows" :key="row.key" class="cmp-row">
            <p class="cmp-row__label" :title="row.help">
              {{ row.label }}<template v-if="row.unit"> <span>{{ row.unit }}</span></template>
            </p>
            <div class="cmp-cols">
              <div v-for="(c, i) in row.cells" :key="i" class="cmp-cell">
                <template v-if="c">
                  <span class="cmp-num" :class="{ 'is-calc': c.calc, 'is-empty': c.v === null }">{{ formatValue(c.v, row) }}</span>
                  <span v-if="c.delta" class="cmp-delta" :class="c.deltaClass">{{ c.delta }}</span>
                </template>
              </div>
            </div>
          </div>
        </div>
        <p v-if="!groups.length" class="cmp-muted">{{ t('cmp.sameNumbers') }}</p>
        <p class="cmp-legend">
          <span class="cmp-num is-calc">58.2</span> {{ t('cmp.keyCalc') }} ·
          <span class="cmp-delta">+12</span> {{ t('cmp.keyDelta') }} · — {{ t('geo.keyNone') }}
        </p>
      </section>

      <section class="cmp-section">
        <h3 class="cmp-h">{{ t('cmp.howFits') }}</h3>
        <div v-if="fitById" class="cmp-cols">
          <div v-for="(b, i) in bikeCols" :key="i" class="cmp-cell cmp-cell--text">
            <template v-if="b && fitById[b.id]">
              <p class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <FitVerdict :verdict="fitById[b.id].verdict" />
                <span v-if="b.id === result.fit_analysis.best_fit_bike_id && bikes.length > 1" class="cmp-best">{{ t('cmp.bestFit') }}</span>
              </p>
              <ul v-if="fitById[b.id].reasons?.length" class="cmp-reasons">
                <li v-for="(r, k) in fitById[b.id].reasons" :key="k">{{ $srv(r) }}</li>
              </ul>
              <dl v-if="fitById[b.id].setup" class="cmp-setup">
                <div><dt>{{ t('parts.stem') }}</dt><dd>{{ fitById[b.id].setup.stem_mm }} mm</dd></div>
                <div><dt>{{ t('parts.spacers') }}</dt><dd>{{ fitById[b.id].setup.spacers_mm }} mm</dd></div>
                <div><dt>{{ t('parts.saddleHeight') }}</dt><dd>{{ fitById[b.id].setup.saddle_height_mm }} mm</dd></div>
                <div><dt>{{ t('parts.barWidth') }}</dt><dd>{{ fitById[b.id].setup.bar_width_mm }} mm</dd></div>
                <div v-if="fitById[b.id].setup.saddle_setback_mm != null"><dt>{{ t('parts.setback') }}</dt><dd>{{ fitById[b.id].setup.saddle_setback_mm }} mm</dd></div>
                <div><dt>{{ t('parts.crank') }}</dt><dd>{{ fitById[b.id].setup.crank_length_mm }} mm</dd></div>
              </dl>
            </template>
          </div>
        </div>
        <div v-else class="cmp-fitcta">
          <p class="mb-2">{{ t('cmp.addPrompt') }}</p>
          <router-link to="/body-measurements" class="btn btn-accent btn-sm">{{ t('cmp.addMy') }}</router-link>
          <span class="small text-secondary ms-2">{{ t('cmp.noAccount') }}</span>
        </div>
        <FitDisclaimer v-if="fitById" class="mt-3" />
        <p v-if="result?.fit_analysis?.upgrade_hint" class="small text-secondary mb-0 mt-2">
          {{ $srv(result.fit_analysis.upgrade_hint) }} <router-link to="/premium">{{ t('cmp.seeReport') }}</router-link>
        </p>
      </section>

      <section class="cmp-section">
        <h3 class="cmp-h">{{ t('bike.whereBuy') }}</h3>
        <div class="cmp-cols">
          <div v-for="(b, i) in bikeCols" :key="i" class="cmp-cell cmp-cell--text">
            <template v-if="b">
              <ShopLinks v-if="b.offers?.length" :offers="b.offers" source="compare" class="mb-2" />
              <p v-else class="cmp-muted small">{{ t('cmp.noShop') }}</p>
              <router-link :to="bikePath(b)" class="cmp-link">{{ t('cmp.fullGeo') }}</router-link>
            </template>
          </div>
        </div>
      </section>
    </template>
  </div>

  <BikeSearchPanel
    :open="searchOpen"
    :title="targetSlot < compare.count ? t('cmp.changeN', { n: targetSlot + 1 }) : t('cmp.chooseN', { n: targetSlot + 1 })"
    :initial="searchSeed"
    @close="searchOpen = false"
    @pick="onPick"
  />
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { bikePath } from '@/utils/seo'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import PageHeader from '@/components/PageHeader.vue'
import ShopLinks from '@/components/ShopLinks.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import GeometryOverlay from '@/components/GeometryOverlay.vue'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import BikeSearchPanel from '@/components/BikeSearchPanel.vue'
import { useAuthStore } from '@/stores/auth'
import { COMPARE_MAX, useCompareStore } from '@/stores/compare'
import { loadGuestMeasurements, measurementParams } from '@/utils/measurements'
import { cellValue, derived, formatValue, GEOMETRY_GROUPS, num } from '@/utils/geometry'
import { loadLookup, yearsLabel } from '@/utils/bikeSearch'
import { track } from '@/utils/track'

const { t } = useI18n()

const auth = useAuthStore()
const compare = useCompareStore()
const route = useRoute()
const router = useRouter()

const result = ref(null)
const err = ref('')
const lookup = ref([])
const yourSize = ref({})
const onlyDiff = ref(false)
const searchOpen = ref(false)
const searchSeed = ref('')
const targetSlot = ref(0)
const slotsEl = ref(null)
const showSticky = ref(false)
/** Lines the sticky names up with the columns below. */
const stickyBox = ref({})
function measureSticky() {
  const r = slotsEl.value?.getBoundingClientRect()
  if (r) stickyBox.value = { marginLeft: `${r.left}px`, width: `${r.width}px` }
}

const starters = [
  { label: 'Specialized Tarmac', q: 'tarmac' },
  { label: 'Canyon Aeroad', q: 'aeroad' },
  { label: 'Trek Madone', q: 'madone' },
  { label: 'cmp.enduranceBikes', q: 'endurance', key: true },
  { label: 'cmp.gravelBikes', q: 'gravel', key: true },
]

const keyOf = (b) => `${b.brand}|${b.model}`

/** Filled columns plus one empty "Add a bike" column while there is room. */
const cols = computed(() => Math.min(COMPARE_MAX, Math.max(2, compare.count + (compare.count < COMPARE_MAX ? 1 : 0))))
const slots = computed(() => Array.from({ length: cols.value }, (_, i) => compare.items[i] ?? null))

/** Result bikes in tray order (the API answer can lag one change behind). */
const bikes = computed(() => {
  const byId = new Map((result.value?.bikes ?? []).map((b) => [Number(b.id), b]))
  return compare.items.map((it) => byId.get(it.id)).filter(Boolean)
})
const bikeCols = computed(() => slots.value.map((it) => (it ? (result.value?.bikes ?? []).find((b) => Number(b.id) === it.id) ?? null : null)))

function sizesFor(it) {
  const m = lookup.value.find((x) => x.brand === it.brand && x.model === it.model)
  return m?.sizes ?? [{ id: it.id, frame_size: it.frame_size }]
}

const fitById = computed(() => {
  const list = result.value?.fit_analysis?.bikes
  if (!list) return null
  return Object.fromEntries(list.map((f) => [Number(f.bike_id), f]))
})

/* ---------- geometry rows ---------- */
const EPS = { '°': 0.05, mm: 0.5, '': 0.005 }
const groups = computed(() => {
  const cells = bikeCols.value.map((b) => (b ? { b, d: derived(b) } : null))
  const first = cells[0]
  return GEOMETRY_GROUPS.map((grp) => ({
    ...grp,
    rows: grp.rows
      .map((row) => {
        const vals = cells.map((c) => (c ? cellValue(c.b, row, c.d) : null))
        const base = vals[0]?.v ?? null
        const rowCells = vals.map((c, i) => {
          if (!c) return null
          let delta = ''
          let deltaClass = ''
          if (i > 0 && base !== null && c.v !== null) {
            const dv = c.v - base
            const shown = row.digits ? Number(dv.toFixed(Math.min(row.digits, 1))) : Math.round(dv)
            if (Math.abs(dv) > (EPS[row.unit] ?? 0.5) && shown !== 0) {
              delta = (shown > 0 ? '+' : '−') + Math.abs(shown)
              deltaClass = 'is-diff'
            } else {
              delta = '='
              deltaClass = 'is-same'
            }
          }
          return { ...c, delta, deltaClass }
        })
        const present = vals.filter((c) => c && c.v !== null)
        const differs = present.length > 1 && present.some((c) => Math.abs(c.v - present[0].v) > (EPS[row.unit] ?? 0.5))
        return { ...row, cells: rowCells, hasData: present.length > 0, differs }
      })
      .filter((r) => r.hasData && (!onlyDiff.value || r.differs)),
  })).filter((g) => g.rows.length)
})

/* ---------- plain-language differences against bike 1 ---------- */
function mm(v) {
  return `${Math.abs(Math.round(v))} mm`
}
function summarise(a, b) {
  const out = []
  const da = derived(a)
  const db = derived(b)
  const val = (bike, d, k) => num(bike[k]) ?? d[k] ?? null
  const dStack = val(b, db, 'stack_mm') !== null && val(a, da, 'stack_mm') !== null ? val(b, db, 'stack_mm') - val(a, da, 'stack_mm') : null
  const dReach = val(b, db, 'reach_mm') !== null && val(a, da, 'reach_mm') !== null ? val(b, db, 'reach_mm') - val(a, da, 'reach_mm') : null
  const front = []
  if (dStack !== null && Math.abs(dStack) >= 5) front.push(t(dStack > 0 ? 'cmp.sum.higher' : 'cmp.sum.lower', { d: mm(dStack) }))
  if (dReach !== null && Math.abs(dReach) >= 4) front.push(t(dReach > 0 ? 'cmp.sum.further' : 'cmp.sum.closer', { d: mm(dReach) }))
  const posKey = dStack !== null && dStack < -4 && (dReach ?? 0) > 3 ? 'cmp.sum.stretched' : dStack !== null && dStack > 4 && (dReach ?? 0) < -3 ? 'cmp.sum.upright' : ''
  if (front.length) out.push(t('cmp.sum.bars', { parts: front.join(t('cmp.sum.and')), pos: posKey ? t(posKey) : '' }))
  else if (dStack !== null && dReach !== null) out.push(t('cmp.sum.same'))
  const tA = val(a, da, 'trail_mm')
  const tB = val(b, db, 'trail_mm')
  if (tA !== null && tB !== null && Math.abs(tB - tA) >= 3) out.push(t(tB > tA ? 'cmp.sum.calmer' : 'cmp.sum.quicker', { b: Math.round(tB), a: Math.round(tA) }))
  const wA = val(a, da, 'wheelbase_mm')
  const wB = val(b, db, 'wheelbase_mm')
  if (wA !== null && wB !== null && Math.abs(wB - wA) >= 10) out.push(t(wB > wA ? 'cmp.sum.longer' : 'cmp.sum.shorter', { d: mm(wB - wA) }))
  const cA = num(a.tyre_max_mm)
  const cB = num(b.tyre_max_mm)
  if (cA !== null && cB !== null && Math.abs(cB - cA) >= 2) out.push(t(cB > cA ? 'cmp.sum.wider' : 'cmp.sum.narrower', { d: mm(cB - cA), b: cB, a: cA }))
  return out
}
const summaryCols = computed(() => {
  const bc = bikeCols.value
  if (!bc[0]) return []
  return bc.map((b, i) => (i === 0 ? [] : b ? summarise(bc[0], b) : null))
})
const summaries = computed(() => (bikes.value.length > 1 ? summaryCols.value : []))

/* ---------- data loading ---------- */
let reqSeq = 0
async function fetchData() {
  const ids = compare.ids
  err.value = ''
  if (!ids.length) {
    result.value = null
    return
  }
  const seq = ++reqSeq
  try {
    let data
    if (ids.length === 1) {
      ;({ data } = await api.get(`/api/bikes/${ids[0]}`))
      data = { bikes: [data] }
    } else {
      // Guests send the measurements kept in this browser so they also see how each bike fits.
      const local = auth.user ? null : loadGuestMeasurements()
      ;({ data } = await api.get('/api/compare', { params: { ids: ids.join(','), ...measurementParams(local) } }))
    }
    if (seq === reqSeq) result.value = data
  } catch (e) {
    if (seq === reqSeq) err.value = e.response?.data?.error || t('cmp.loadFailed')
  }
}

/** The size that fits the rider, per model; switches bikes added without a size choice to it. */
async function loadYourSizes() {
  const local = loadGuestMeasurements()
  if (!auth.user && !local) return
  for (const [i, it] of compare.items.entries()) {
    const key = keyOf(it)
    if (!(key in yourSize.value)) {
      yourSize.value[key] = null
      try {
        let data
        try {
          if (!auth.user) throw Object.assign(new Error('guest'), { response: { status: 404 } })
          ;({ data } = await api.get(`/api/fit/bike/${it.id}`))
        } catch (e) {
          if (e.response?.status !== 404 || !local) throw e
          ;({ data } = await api.post(`/api/fit/bike/${it.id}`, measurementParams(local)))
        }
        yourSize.value[key] = data.data?.best_id ? { best_id: Number(data.data.best_id), best_size: data.data.best_size } : null
      } catch {
        yourSize.value[key] = null
      }
    }
    const ys = yourSize.value[key]
    const live = compare.items[i]
    if (ys && live && live.auto && keyOf(live) === key && live.id !== ys.best_id) {
      compare.setSize(i, { id: ys.best_id, frame_size: ys.best_size })
    }
  }
}

watch(
  () => compare.ids.join(','),
  (ids) => {
    const q = ids ? { ids } : {}
    if ((route.query.ids ?? '') !== (ids || '')) router.replace({ query: q })
    fetchData()
    loadYourSizes()
  },
)

function openSearch(i) {
  targetSlot.value = Math.min(i, compare.count)
  searchSeed.value = ''
  searchOpen.value = true
}
function startWith(q) {
  targetSlot.value = 0
  searchSeed.value = q.q
  searchOpen.value = true
}
function onPick({ model, size }) {
  compare.add({ ...model, id: size.id, frame_size: size.frame_size }, targetSlot.value)
  track('compare_add', { from: 'search' })
  searchOpen.value = false
}

let observer = null
onMounted(async () => {
  // /compare?ids=12,34 (shared links, size guides): those bikes replace the tray.
  const ids = String(route.query.ids ?? '')
    .split(',')
    .map((x) => parseInt(x, 10))
    .filter((x) => Number.isFinite(x) && x > 0)
    .slice(0, COMPARE_MAX)
  if (ids.length && ids.join(',') !== compare.ids.join(',')) {
    const items = []
    for (const id of ids) {
      try {
        const { data: b } = await api.get(`/api/bikes/${id}`)
        if (!items.some((x) => keyOf(x) === keyOf(b))) {
          items.push({ id: Number(b.id), brand: b.brand, model: b.model, year: b.year, year_to: b.year_to, frame_size: b.frame_size, image_url: b.image_url, auto: false })
        }
      } catch {
        /* skip unknown ids */
      }
    }
    if (items.length) compare.replace(items)
  } else if (!ids.length && compare.count) {
    router.replace({ query: { ids: compare.ids.join(',') } })
  }
  fetchData()
  loadYourSizes()
  loadLookup()
    .then((m) => (lookup.value = m))
    .catch(() => {})
  if ('IntersectionObserver' in window && slotsEl.value) {
    observer = new IntersectionObserver(([e]) => {
      showSticky.value = !e.isIntersecting && e.boundingClientRect.top < 0
      if (showSticky.value) measureSticky()
    })
    observer.observe(slotsEl.value)
  }
})
window.addEventListener('resize', measureSticky)
onBeforeUnmount(() => {
  observer?.disconnect()
  window.removeEventListener('resize', measureSticky)
})
</script>

<style scoped>
.cmp {
  --cols: 3;
  --gap: clamp(8px, 2vw, 24px);
}
.cmp-cols {
  display: grid;
  grid-template-columns: repeat(var(--cols), minmax(0, 1fr));
  gap: var(--gap);
}

/* ----- slots ----- */
.cmp-slots {
  margin-bottom: 8px;
}
.cmp-slot {
  position: relative;
  text-align: center;
  min-width: 0;
  padding-bottom: 8px;
}
.cmp-slot__x {
  position: absolute;
  top: 4px;
  right: 4px;
  z-index: 1;
  width: 32px;
  height: 32px;
  border: 1px solid var(--rl-line);
  background: var(--rl-paper);
  font-size: 1.25rem;
  line-height: 1;
}
.cmp-slot__x:hover {
  border-color: var(--rl-ink);
}
.cmp-slot__media {
  aspect-ratio: 16 / 10;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 12px;
  border-bottom: 1px solid var(--rl-line);
}
.cmp-slot__media img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}
.cmp-slot__brand {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: var(--rl-muted-2);
  margin: 0;
}
.cmp-slot__model {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: clamp(1.1rem, 2.6vw, 1.9rem);
  line-height: 1;
  margin: 2px 0 4px;
  overflow-wrap: anywhere;
}
.cmp-slot__year {
  font-size: 0.85rem;
  color: var(--rl-muted-2);
  margin-bottom: 10px;
}
.cmp-slot__sizes {
  display: flex;
  flex-wrap: wrap;
  justify-content: center;
  gap: 4px;
}
.cmp-size {
  position: relative;
  min-width: 40px;
  height: 34px;
  padding: 0 8px;
  border: 1px solid var(--rl-line);
  background: var(--rl-paper);
  font-family: var(--rl-font-mono);
  font-size: 12px;
}
.cmp-size:hover {
  border-color: var(--rl-ink);
}
.cmp-size.is-on {
  background: var(--rl-ink);
  border-color: var(--rl-ink);
  color: var(--rl-accent);
}
.cmp-size.is-you::after {
  content: '';
  position: absolute;
  top: -4px;
  right: -4px;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--rl-accent);
  border: 1px solid var(--rl-ink);
}
.cmp-dot {
  display: inline-block;
  width: 9px;
  height: 9px;
  border-radius: 50%;
  background: var(--rl-accent);
  border: 1px solid var(--rl-ink);
  vertical-align: 1px;
}
.cmp-slot__you {
  font-size: 0.8rem;
  margin: 8px 0 0;
}
.cmp-slot__change {
  margin-top: 8px;
  border: 0;
  background: none;
  font-size: 0.85rem;
  text-decoration: underline;
  text-underline-offset: 3px;
}
.cmp-add {
  width: 100%;
  height: 100%;
  min-height: 240px;
  border: 2px dashed var(--rl-line);
  background: var(--rl-mist);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 16px 8px;
  transition: border-color 0.15s;
}
.cmp-add:hover,
.cmp-add:focus-visible {
  border-color: var(--rl-ink);
}
.cmp-add__plus {
  width: 52px;
  height: 52px;
  display: grid;
  place-items: center;
  background: var(--rl-ink);
  color: var(--rl-accent);
  font-size: 2rem;
  line-height: 1;
}
.cmp-add__text {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: 1.3rem;
}
.cmp-add__hint {
  font-size: 0.8rem;
  color: var(--rl-muted-2);
}

/* ----- sticky names ----- */
.cmp-sticky {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 30;
  background: var(--rl-night);
  color: var(--rl-on-dark);
  border-bottom: 2px solid var(--rl-accent);
  padding: 8px 0;
}
.cmp-sticky > .cmp-cols {
  position: relative;
}
.cmp-cell--text :deep(.fit-verdict) {
  white-space: normal;
  max-width: 100%;
}
.cmp-sticky__cell {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 0.8rem;
  min-width: 0;
}
.cmp-sticky__cell img {
  width: 48px;
  height: 30px;
  object-fit: contain;
  background: #fff;
  flex-shrink: 0;
}
.cmp-sticky__cell span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

/* ----- sections ----- */
.cmp-empty {
  border: 1px solid var(--rl-line);
  padding: 20px;
  margin-top: 16px;
}
.cmp-empty__title {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: 1.4rem;
  margin-bottom: 4px;
}
.cmp-starter {
  border: 1px solid var(--rl-ink);
  background: var(--rl-paper);
  padding: 6px 12px;
  font-size: 0.9rem;
}
.cmp-starter:hover {
  background: var(--rl-accent);
}
.cmp-hint {
  text-align: center;
  color: var(--rl-muted-2);
  margin: 16px 0 0;
}
.cmp-section {
  margin-top: 40px;
}
.cmp-h {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.14em;
  border-bottom: 2px solid var(--rl-ink);
  padding-bottom: 8px;
  margin-bottom: 16px;
  font-weight: 700;
}
.cmp-tablehead {
  display: flex;
  justify-content: space-between;
  align-items: flex-end;
  gap: 12px;
  border-bottom: 2px solid var(--rl-ink);
  padding-bottom: 8px;
}
.cmp-tablehead .cmp-h {
  border: 0;
  padding: 0;
}
.cmp-toggle {
  font-size: 0.85rem;
  display: inline-flex;
  gap: 6px;
  align-items: center;
  cursor: pointer;
}
.cmp-toggle input {
  accent-color: var(--rl-ink);
  width: 16px;
  height: 16px;
}
.cmp-group {
  margin-top: 20px;
}
.cmp-group__title {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: 1.25rem;
  margin-bottom: 0;
}
.cmp-group__title span {
  font-family: var(--rl-font-body);
  font-style: normal;
  font-weight: 400;
  text-transform: none;
  font-size: 0.85rem;
  color: var(--rl-muted-2);
  margin-left: 6px;
}
/* Apple-style rows: label across the top, one value per bike below it */
.cmp-row {
  border-bottom: 1px solid var(--rl-line);
  padding: 10px 0 12px;
}
.cmp-row__label {
  font-size: 0.8rem;
  color: var(--rl-muted-2);
  margin-bottom: 4px;
  text-align: center;
}
.cmp-row__label span {
  font-family: var(--rl-font-mono);
  font-size: 11px;
}
.cmp-cell {
  text-align: center;
  min-width: 0;
}
.cmp-cell--text {
  text-align: left;
  font-size: 0.9rem;
}
.cmp-num {
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: clamp(1.2rem, 2.4vw, 1.6rem);
  line-height: 1.1;
}
.cmp-num.is-calc {
  text-decoration: underline dotted;
  text-underline-offset: 4px;
  text-decoration-thickness: 2px;
}
.cmp-num.is-empty {
  color: var(--rl-line);
}
.cmp-delta {
  display: inline-block;
  margin-left: 6px;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  padding: 1px 5px;
  vertical-align: 4px;
  background: var(--rl-mist);
}
.cmp-delta.is-diff {
  background: var(--rl-accent);
  color: var(--rl-ink);
}
.cmp-delta.is-same {
  color: var(--rl-muted-2);
  background: transparent;
}
.cmp-legend {
  font-size: 0.8rem;
  color: var(--rl-muted-2);
  margin-top: 12px;
}
.cmp-legend .cmp-num {
  font-size: 0.95rem;
}
.cmp-muted {
  color: var(--rl-muted-2);
}
.cmp-summary {
  padding-left: 1.1em;
  margin: 0;
}
.cmp-summary li + li {
  margin-top: 4px;
}
.cmp-best {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  text-transform: uppercase;
  background: var(--rl-ink);
  color: var(--rl-accent);
  padding: 2px 6px;
}
.cmp-reasons {
  padding-left: 1.1em;
  color: var(--rl-muted);
  font-size: 0.85rem;
}
.cmp-setup {
  margin: 8px 0 0;
  border-top: 1px solid var(--rl-line);
  padding-top: 8px;
  font-size: 0.85rem;
}
.cmp-setup div {
  display: flex;
  justify-content: space-between;
  gap: 8px;
}
.cmp-setup dt {
  font-weight: 400;
  color: var(--rl-muted-2);
}
.cmp-setup dd {
  margin: 0;
  font-family: var(--rl-font-mono);
}
.cmp-fitcta {
  background: var(--rl-mist);
  padding: 16px 20px;
}
.cmp-link {
  font-size: 0.9rem;
}

@media (max-width: 575.98px) {
  .cmp-add {
    min-height: 180px;
  }
  .cmp-add__hint {
    display: none;
  }
  .cmp-size {
    min-width: 34px;
    height: 30px;
    padding: 0 5px;
    font-size: 11px;
  }
  .cmp-delta {
    display: block;
    width: fit-content;
    margin: 2px auto 0;
  }
  .cmp-cell--text {
    font-size: 0.8rem;
  }
  .cmp-sticky__cell img {
    display: none;
  }
}
</style>
