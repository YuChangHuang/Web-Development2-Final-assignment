<template>
  <div>
    <h1 class="h2 mb-3">Compare bikes</h1>
    <p class="text-secondary mb-4">
      Pick 2–3 bikes from the catalogue. Log in with body measurements for basic fit scores; premium adds detailed stack
      and reach notes. After you save measurements on Body measurements, click <strong>Compare</strong> again here.
    </p>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <span v-for="b in selected" :key="b.id" class="badge bg-dark text-white p-2 fw-normal">
        {{ b.brand }} {{ b.model }}
        <button type="button" class="btn btn-sm btn-link text-white p-0 ms-1 text-decoration-none" @click="remove(b.id)">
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
            :class="{ 'compare-catalog-picked': isPicked(b.id) }"
            :aria-pressed="isPicked(b.id)"
            @click="togglePick(b)"
          >
            <span>{{ b.brand }} {{ b.model }}</span>
            <span v-if="isPicked(b.id)" class="flex-shrink-0 small fw-semibold" aria-hidden="true">✓</span>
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
                <img :src="bike.image_url" :alt="bike.brand + ' ' + bike.model" class="compare-thumb" />
              </div>
            </div>
            <div class="card-body">
              <p class="small text-secondary text-uppercase mb-1">{{ bike.category }}</p>
              <h2 class="h5 card-title">{{ bike.brand }} {{ bike.model }}</h2>
              <router-link :to="'/bikes/' + bike.id" class="small">View details →</router-link>
            </div>
          </div>
        </div>
      </div>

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
        <span class="me-3">Δ Stack: {{ formatDiff(result.differences.stack_mm, 'mm') }} mm</span>
        <span class="me-3">Δ Reach: {{ formatDiff(result.differences.reach_mm, 'mm') }} mm</span>
        <span class="me-3">Δ Head: {{ formatDiff(result.differences.head_tube_angle, 'deg') }}°</span>
        <span>Δ Seat: {{ formatDiff(result.differences.seat_tube_angle, 'deg') }}°</span>
      </div>

      <div v-if="result.fit_hint && !result.fit_analysis" class="alert alert-info small mb-0">{{ result.fit_hint }}</div>

      <div v-if="result.fit_analysis" class="card mt-3">
        <div class="card-body">
          <h3 class="h6">Fit comparison</h3>
          <p v-if="result.fit_analysis.three_bikes_note" class="small text-secondary mb-2">
            {{ result.fit_analysis.three_bikes_note }}
          </p>
          <p class="small mb-2">
            <strong>{{ labelBike(1) }}</strong> score:
            <span class="ranking-badge">{{ formatScore(result.fit_analysis.bike1_fit_score) }}</span>
            &nbsp;·&nbsp;
            <strong>{{ labelBike(2) }}</strong> score:
            <span class="ranking-badge">{{ formatScore(result.fit_analysis.bike2_fit_score) }}</span>
          </p>
          <p v-if="result.fit_analysis.better_fit" class="small mb-2">
            Better match for your measurements:
            <strong>{{ betterFitLabel }}</strong>
          </p>
          <template v-if="result.fit_analysis.advanced">
            <p class="small text-secondary mb-2">Premium detail — stack / reach vs your ideal</p>
            <div class="row small g-3">
              <div class="col-md-6 border p-3 bg-light">
                <p class="fw-medium mb-2">{{ labelBike(1) }}</p>
                <dl class="row mb-0 small">
                  <dt class="col-7">Ideal stack (mm)</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike1.ideal_stack_mm, 1) }}</dd>
                  <dt class="col-7">Ideal reach (mm)</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike1.ideal_reach_mm, 1) }}</dd>
                  <dt class="col-7">Stack delta</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike1.stack_delta_mm, 1) }}</dd>
                  <dt class="col-7">Reach delta</dt>
                  <dd class="col-5 mb-0">{{ formatNum(result.fit_analysis.advanced.bike1.reach_delta_mm, 1) }}</dd>
                </dl>
                <ul v-if="result.fit_analysis.advanced.bike1.notes?.length" class="mb-0 mt-2 ps-3">
                  <li v-for="(note, i) in result.fit_analysis.advanced.bike1.notes" :key="'n1' + i">{{ note }}</li>
                </ul>
              </div>
              <div class="col-md-6 border p-3 bg-light">
                <p class="fw-medium mb-2">{{ labelBike(2) }}</p>
                <dl class="row mb-0 small">
                  <dt class="col-7">Ideal stack (mm)</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike2.ideal_stack_mm, 1) }}</dd>
                  <dt class="col-7">Ideal reach (mm)</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike2.ideal_reach_mm, 1) }}</dd>
                  <dt class="col-7">Stack delta</dt>
                  <dd class="col-5 mb-1">{{ formatNum(result.fit_analysis.advanced.bike2.stack_delta_mm, 1) }}</dd>
                  <dt class="col-7">Reach delta</dt>
                  <dd class="col-5 mb-0">{{ formatNum(result.fit_analysis.advanced.bike2.reach_delta_mm, 1) }}</dd>
                </dl>
                <ul v-if="result.fit_analysis.advanced.bike2.notes?.length" class="mb-0 mt-2 ps-3">
                  <li v-for="(note, i) in result.fit_analysis.advanced.bike2.notes" :key="'n2' + i">{{ note }}</li>
                </ul>
              </div>
            </div>
          </template>
          <p v-else-if="result.fit_analysis.advanced_locked" class="small text-secondary mb-0">
            {{ result.fit_analysis.upgrade_hint }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import api from '@/api/client'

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

const betterFitLabel = computed(() => {
  const bf = result.value?.fit_analysis?.better_fit
  if (!bf || !result.value?.bikes?.length) return ''
  const idx = bf === 'bike1' ? 0 : 1
  const b = result.value.bikes[idx]
  return b ? `${b.brand} ${b.model}` : bf
})

onMounted(async () => {
  const { data } = await api.get('/api/bikes', { params: { per_page: 24, unique_model: 1 } })
  catalogue.value = data.data
})

function isPicked(id) {
  return selected.value.some((x) => x.id === id)
}

function togglePick(b) {
  const i = selected.value.findIndex((x) => x.id === b.id)
  if (i >= 0) selected.value.splice(i, 1)
  else if (selected.value.length < 3) selected.value.push(b)
}

function remove(id) {
  selected.value = selected.value.filter((x) => x.id !== id)
}

function formatSpec(v, key) {
  if (v === null || v === undefined) return '—'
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
  if (v === null || v === undefined) return '—'
  let n = Number(v)
  if (!Number.isFinite(n)) return '—'
  if (kind === 'mm') {
    n = Math.round(n)
    if (n === 0) return '0'
    return n > 0 ? `+${n}` : String(n)
  }
  n = Math.round(n * 10) / 10
  if (n === 0 || Object.is(n, -0)) return '0'
  const s = n.toFixed(1)
  return n > 0 ? `+${s}` : s
}

function formatScore(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return (Math.round(n * 10) / 10).toFixed(1)
}

function formatNum(v, decimals) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return decimals === 0 ? String(Math.round(n)) : n.toFixed(decimals)
}

function labelBike(n) {
  const b = result.value?.bikes?.[n - 1]
  return b ? `${b.brand} ${b.model}` : `Bike ${n}`
}

async function runCompare() {
  err.value = ''
  result.value = null
  const ids = selected.value.map((x) => x.id).join(',')
  try {
    const { data } = await api.get('/api/compare', { params: { ids } })
    result.value = data
  } catch (e) {
    err.value = e.response?.data?.error || 'Compare failed'
  }
}
</script>

<style scoped>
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
