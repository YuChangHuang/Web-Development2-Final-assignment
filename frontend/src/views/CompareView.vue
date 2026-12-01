<template>
  <PageHeader eyebrow="Tool · Side by side" title="Compare bikes">
    <template #lead>Pick 2–3 bikes from the catalogue. Add your <router-link to="/body-measurements">body measurements</router-link>
      (no account needed) to see how each one fits you.</template>
  </PageHeader>
  <div>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <span v-for="b in selected" :key="b.key" class="badge bg-dark text-white p-2 fw-normal d-inline-flex align-items-center gap-2">
        {{ b.brand }} {{ b.model }}
        <select
          v-if="b.sizes.length > 1"
          v-model.number="b.id"
          class="form-select form-select-sm compare-size-select"
          :aria-label="'Frame size for ' + b.brand + ' ' + b.model"
        >
          <option v-for="s in b.sizes" :key="s.id" :value="s.id">Size {{ s.frame_size ?? 'N/A' }}</option>
        </select>
        <button type="button" class="btn btn-sm btn-link text-white p-0 text-decoration-none" @click="remove(b.key)">
          ×
        </button>
      </span>
    </div>

    <div class="card mb-3">
      <div class="card-body">
        <p class="small text-secondary mb-2">Add from catalogue (tap up to 3)</p>
        <div class="list-group list-group-flush overflow-auto compare-catalog-list">
          <button
            v-for="b in catalogue"
            :key="b.id"
            type="button"
            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between gap-2 text-start"
            :class="{ 'compare-catalog-picked': isPicked(b) }"
            :aria-pressed="isPicked(b)"
            @click="togglePick(b)"
          >
            <span>{{ b.brand }} {{ b.model }}</span>
            <span v-if="isPicked(b)" class="flex-shrink-0 small fw-semibold" aria-hidden="true">✓</span>
          </button>
        </div>
      </div>
    </div>

    <button type="button" class="btn btn-primary btn-sm" :disabled="selected.length < 2" @click="runCompare">Compare</button>

    <div v-if="err" class="alert alert-danger mt-3">{{ err }}</div>

    <div v-if="result" class="mt-4">
      <div class="row g-3 mb-4">
        <div v-for="bike in result.bikes" :key="bike.id" class="col-md-4 min-w-0">
          <div class="card comparison-card h-100 overflow-hidden">
            <div class="ratio ratio-4x3 bg-white border-bottom overflow-hidden">
              <div v-if="bike.image_url" class="compare-thumb-frame">
                <img :src="bike.image_url" :alt="bike.brand + ' ' + bike.model" class="compare-thumb" loading="lazy" decoding="async" />
              </div>
            </div>
            <div class="card-body">
              <p class="small text-secondary text-uppercase mb-1">{{ bike.category }}</p>
              <h2 class="h5 card-title">{{ bike.brand }} {{ bike.model }}</h2>
              <p class="small text-secondary mb-1">Size {{ bike.frame_size ?? 'N/A' }}</p>
              <ShopLinks v-if="bike.offers?.length" :offers="bike.offers" source="compare" class="mb-2" />
              <router-link :to="bikePath(bike)" class="small">View details →</router-link>
            </div>
          </div>
        </div>
      </div>

      <section class="mb-4">
        <h2 class="h6 text-uppercase text-secondary mb-2">Overlay</h2>
        <GeometryOverlay
          :bikes="result.bikes.map((b) => ({ ...b, label: `${b.brand} ${b.model} ${b.frame_size ?? ''}`.trim() }))"
        />
      </section>

      <div class="table-responsive border mb-4">
        <table class="table table-bordered mb-0">
          <thead>
            <tr>
              <th scope="col">Specification</th>
              <th v-for="bike in result.bikes" :key="bike.id" scope="col" class="text-nowrap">
                {{ bike.brand }} {{ bike.model }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in specRows" :key="row.key">
              <th scope="row">{{ row.label }}</th>
              <td v-for="bike in result.bikes" :key="bike.id + row.key">{{ formatSpec(bike[row.key], row.key) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div
        v-if="result.differences && Object.keys(result.differences).length > 0"
        class="alert alert-secondary small mb-4"
      >
        <strong class="d-block mb-1">Difference (first bike − second)</strong>
        <span class="me-3">Δ Stack: {{ formatDiff(result.differences.stack_mm, 'mm') }}</span>
        <span class="me-3">Δ Reach: {{ formatDiff(result.differences.reach_mm, 'mm') }}</span>
        <span class="me-3">Δ Head: {{ formatDiff(result.differences.head_tube_angle, 'deg') }}</span>
        <span>Δ Seat: {{ formatDiff(result.differences.seat_tube_angle, 'deg') }}</span>
      </div>

      <div v-if="result.fit_hint && !result.fit_analysis" class="alert alert-info small mb-0">{{ result.fit_hint }}</div>

      <div v-if="result.fit_analysis" class="card mt-3">
        <div class="card-body">
          <h3 class="h6">How each bike fits you</h3>
          <div class="row small g-3">
            <div v-for="f in result.fit_analysis.bikes" :key="f.bike_id" class="col-md-4">
              <div class="border p-3 h-100" :class="{ 'compare-best-fit': f.bike_id === result.fit_analysis.best_fit_bike_id }">
                <p class="fw-medium mb-2">{{ bikeLabel(f.bike_id) }}</p>
                <p class="mb-2 d-flex align-items-center gap-2 flex-wrap">
                  <FitVerdict :verdict="f.verdict" />
                  <span v-if="f.fit_score !== null" class="ranking-badge">{{ formatScore(f.fit_score) }}</span>
                  <span v-if="f.bike_id === result.fit_analysis.best_fit_bike_id" class="small fw-semibold">Best fit</span>
                </p>
                <ul v-if="f.reasons?.length" class="mb-0 ps-3 text-secondary">
                  <li v-for="(reason, i) in f.reasons" :key="i">{{ reason }}</li>
                </ul>
                <dl v-if="f.setup" class="row mb-0 mt-2 pt-2 border-top">
                  <dt class="col-7">Stem</dt>
                  <dd class="col-5 mb-1">{{ f.setup.stem_mm }} mm</dd>
                  <dt class="col-7">Spacers</dt>
                  <dd class="col-5 mb-1">{{ f.setup.spacers_mm }} mm</dd>
                  <dt class="col-7">Saddle height</dt>
                  <dd class="col-5 mb-1">{{ f.setup.saddle_height_mm }} mm</dd>
                  <dt class="col-7">Bar width</dt>
                  <dd class="col-5 mb-1">{{ f.setup.bar_width_mm }} mm</dd>
                  <template v-if="f.setup.saddle_setback_mm != null">
                    <dt class="col-7">Saddle setback</dt>
                    <dd class="col-5 mb-1">{{ f.setup.saddle_setback_mm }} mm</dd>
                  </template>
                  <dt class="col-7">Crank length</dt>
                  <dd class="col-5 mb-0">{{ f.setup.crank_length_mm }} mm</dd>
                </dl>
              </div>
            </div>
          </div>
          <FitDisclaimer class="mt-3" />
          <p v-if="result.fit_analysis.upgrade_hint" class="small text-secondary mb-0 mt-3">
            {{ result.fit_analysis.upgrade_hint }} <router-link to="/premium">See the report</router-link>
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { bikePath } from '@/utils/seo'
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api/client'
import ShopLinks from '@/components/ShopLinks.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import GeometryOverlay from '@/components/GeometryOverlay.vue'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import { useAuthStore } from '@/stores/auth'
import { loadGuestMeasurements, measurementParams } from '@/utils/measurements'

const auth = useAuthStore()
const route = useRoute()

const SPEC_KEYS = [
  { key: 'stack_mm', label: 'Stack (mm)' },
  { key: 'reach_mm', label: 'Reach (mm)' },
  { key: 'head_tube_angle', label: 'Head angle (°)' },
  { key: 'seat_tube_angle', label: 'Seat angle (°)' },
  { key: 'chainstay_length_mm', label: 'Chainstay (mm)' },
  { key: 'wheelbase_mm', label: 'Wheelbase (mm)' },
]

const catalogue = ref([])
const selected = ref([])
const result = ref(null)
const err = ref('')

const specRows = computed(() => SPEC_KEYS)

function bikeLabel(id) {
  const b = result.value?.bikes?.find((x) => x.id === id)
  return b ? `${b.brand} ${b.model} (size ${b.frame_size ?? 'N/A'})` : ''
}

onMounted(async () => {
  const { data } = await api.get('/api/bikes', { params: { per_page: 24, unique_model: 1 } })
  catalogue.value = data.data
  // /compare?ids=12,34 (links from the size guides): pick those sizes and compare straight away.
  const ids = String(route.query.ids ?? '')
    .split(',')
    .map((x) => parseInt(x, 10))
    .filter((x) => Number.isFinite(x) && x > 0)
    .slice(0, 3)
  if (ids.length < 2) return
  for (const id of ids) {
    try {
      const { data: b } = await api.get(`/api/bikes/${id}`)
      const key = modelKey(b)
      if (selected.value.some((x) => x.key === key)) continue
      selected.value.push({ key, brand: b.brand, model: b.model, id: b.id, sizes: [] })
      loadSizes(key)
    } catch {
      /* skip unknown ids */
    }
  }
  if (selected.value.length >= 2) runCompare()
})

const modelKey = (b) => `${b.brand}|${b.model}`

function isPicked(b) {
  return selected.value.some((x) => x.key === modelKey(b))
}

/** Picking a model starts with its first size; the frame size can then be changed in the chip. */
function togglePick(b) {
  const key = modelKey(b)
  const i = selected.value.findIndex((x) => x.key === key)
  if (i >= 0) {
    selected.value.splice(i, 1)
    return
  }
  if (selected.value.length >= 3) return
  selected.value.push({ key, brand: b.brand, model: b.model, id: b.id, sizes: [] })
  loadSizes(key)
}

async function loadSizes(key) {
  const item = selected.value.find((x) => x.key === key)
  if (!item) return
  try {
    const { data } = await api.get('/api/bikes', {
      params: { brand: item.brand, model: item.model, per_page: 50, sort: 'id', order: 'ASC' },
    })
    const rows = Array.isArray(data.data) ? data.data : []
    const live = selected.value.find((x) => x.key === key)
    if (live) live.sizes = rows.map((r) => ({ id: r.id, frame_size: r.frame_size }))
  } catch {
    /* size picker is optional; compare still works with the first size */
  }
}

function remove(key) {
  selected.value = selected.value.filter((x) => x.key !== key)
}

function formatSpec(v, key) {
  if (v === null || v === undefined) return 'N/A'
  const n = Number(v)
  if (!Number.isFinite(n)) return String(v)
  if (key === 'head_tube_angle' || key === 'seat_tube_angle') return n.toFixed(1)
  if (key === 'stack_mm' || key === 'reach_mm' || key === 'chainstay_length_mm' || key === 'wheelbase_mm') {
    return String(Math.round(n))
  }
  return String(v)
}

/** kind: mm = integer mm; deg = one decimal for angle deltas */
function formatDiff(v, kind) {
  if (v === null || v === undefined) return 'N/A'
  let n = Number(v)
  if (!Number.isFinite(n)) return 'N/A'
  if (kind === 'mm') {
    n = Math.round(n)
    if (n === 0) return '0 mm'
    return (n > 0 ? `+${n}` : String(n)) + ' mm'
  }
  n = Math.round(n * 10) / 10
  if (n === 0 || Object.is(n, -0)) return '0°'
  const s = n.toFixed(1)
  return (n > 0 ? `+${s}` : s) + '°'
}

function formatScore(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return String(Math.round(n))
}

async function runCompare() {
  err.value = ''
  result.value = null
  const ids = selected.value.map((x) => x.id).join(',')
  try {
    // Guests send the measurements kept in this browser so they also see how each bike fits.
    const local = auth.user ? null : loadGuestMeasurements()
    const { data } = await api.get('/api/compare', { params: { ids, ...measurementParams(local) } })
    result.value = data
  } catch (e) {
    err.value = e.response?.data?.error || 'Compare failed'
  }
}
</script>

<style scoped>
.compare-best-fit {
  border-color: var(--text-dark) !important;
  border-width: 2px !important;
}
.compare-size-select {
  width: auto;
  min-width: 6.5rem;
  padding-top: 0.1rem;
  padding-bottom: 0.1rem;
}
.compare-catalog-list {
  max-height: min(50vh, 22rem);
}
/* Picked rows: match dark badges / Compare button (no Bootstrap primary blue) */
.list-group-item.compare-catalog-picked {
  background-color: #212529;
  color: #fff;
  border-color: rgba(0, 0, 0, 0.08);
}
.list-group-item.compare-catalog-picked:hover,
.list-group-item.compare-catalog-picked:focus {
  background-color: #343a40;
  color: #fff;
}
.list-group-item.compare-catalog-picked:focus-visible {
  box-shadow: inset 0 0 0 2px rgba(255, 255, 255, 0.35);
  z-index: 1;
}
.compare-thumb-frame {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 8px;
  box-sizing: border-box;
  overflow: hidden;
  background: #fff;
}
.compare-thumb {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  object-position: center;
  display: block;
}
</style>
