<template>
  <div>
    <span class="rl-eyebrow">Find my size</span>
    <h1 class="display-4 mt-2 mb-3">Which bikes fit you</h1>
    <p class="text-secondary small mb-3">
      Each model is shown in the size that fits you best, based on your measurements, riding style and flexibility. Scores are
      a starting point: test ride a bike before you buy.
      <router-link to="/body-measurements">Change my measurements</router-link>
    </p>

    <div class="btn-group mb-4" role="group" aria-label="Type of bike">
      <button
        v-for="d in DISCIPLINES"
        :key="d.value"
        type="button"
        class="btn btn-sm"
        :class="{ 'discipline-btn--active': discipline === d.value }"
        :aria-pressed="discipline === d.value"
        @click="setDiscipline(d.value)"
      >
        {{ d.label }}
      </button>
    </div>

    <div v-if="needsMeasurements" class="alert alert-info">
      Add your height and inseam first (no account needed), then come back here.
      <router-link to="/body-measurements">Add measurements</router-link>
    </div>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <p v-else-if="loading" class="text-secondary">Loading…</p>
    <p v-else-if="!rows.length" class="text-secondary">No bikes with published geometry in this group yet.</p>
    <div v-if="!loading && !error && tips.length" class="border p-3 mb-3 small">
      <h2 class="h6 mb-2">Based on your answers</h2>
      <ul class="mb-0 ps-3">
        <li v-for="(t, i) in tips" :key="i" class="mb-1">{{ t }}</li>
      </ul>
    </div>
    <ol v-if="!loading && !error && !needsMeasurements && rows.length" class="list-group list-group-numbered">
      <li v-for="r in rows" :key="r.id" class="list-group-item">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
          <span class="me-2">
            <router-link :to="bikePath(r)" class="text-decoration-none">{{ r.brand }} {{ r.model }}</router-link>
            <span class="small text-secondary ms-1">size {{ r.frame_size ?? 'N/A' }}</span>
          </span>
          <span class="d-inline-flex align-items-center gap-2 flex-shrink-0">
            <FitVerdict :verdict="r.verdict" />
            <span class="ranking-badge" :title="'Fit score ' + formatScore(r.fit_score) + ' out of 100'">
              {{ formatScore(r.fit_score) }}
            </span>
          </span>
        </div>
        <ul v-if="r.reasons?.length" class="small text-secondary mb-0 mt-2 ps-3">
          <li v-for="(reason, i) in r.reasons" :key="i">{{ reason }}</li>
        </ul>
        <dl v-if="r.setup" class="row small mb-0 mt-2 pt-2 border-top gx-2">
          <dt class="col-6 col-md-3 mb-1">Stem</dt>
          <dd class="col-6 col-md-3 mb-1">{{ r.setup.stem_mm }} mm</dd>
          <dt class="col-6 col-md-3 mb-1">Spacers</dt>
          <dd class="col-6 col-md-3 mb-1">{{ r.setup.spacers_mm }} mm</dd>
          <dt class="col-6 col-md-3 mb-0">Saddle height</dt>
          <dd class="col-6 col-md-3 mb-0">{{ r.setup.saddle_height_mm }} mm</dd>
          <dt class="col-6 col-md-3 mb-0">Bar width</dt>
          <dd class="col-6 col-md-3 mb-0">{{ r.setup.bar_width_mm }} mm</dd>
          <template v-if="r.setup.saddle_setback_mm != null">
            <dt class="col-6 col-md-3 mb-0 mt-1">Saddle setback</dt>
            <dd class="col-6 col-md-3 mb-0 mt-1">{{ r.setup.saddle_setback_mm }} mm</dd>
          </template>
          <dt class="col-6 col-md-3 mb-0 mt-1">Crank length</dt>
          <dd class="col-6 col-md-3 mb-0 mt-1">{{ r.setup.crank_length_mm }} mm</dd>
        </dl>
        <ShopLinks v-if="r.offers?.length" :offers="r.offers" compact class="mt-2" />
      </li>
    </ol>

    <p v-if="!loading && !error && rows.length && guest" class="small text-secondary mt-3 mb-0">
      Using the measurements saved in this browser. <router-link to="/register">Create an account</router-link> to keep them.
    </p>

    <p v-if="!loading && !error && rows.length && !metaPremium" class="small text-secondary mt-3 mb-0">
      Want the stem length, spacers, saddle height, setback, bar width and crank length for each bike?
      <router-link to="/premium">Get your personal sizing report</router-link>.
    </p>

    <FitDisclaimer v-if="!loading && !error && rows.length" class="mt-3" />

    <p v-if="!loading && !error && rows.some((r) => r.offers?.length)" class="small text-secondary mt-3 mb-0">
      The shop buttons are links to retailers. We may earn a commission if you buy through them, at no extra cost to you. Rankings
      are never affected. <router-link to="/affiliate-disclosure">How this works</router-link>.
    </p>
  </div>
</template>

<script setup>
import { bikePath } from '@/utils/seo'
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import ShopLinks from '@/components/ShopLinks.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import { useAuthStore } from '@/stores/auth'
import { loadGuestMeasurements, measurementParams } from '@/utils/measurements'

const DISCIPLINES = [
  { value: 'road', label: 'Road' },
  { value: 'gravel', label: 'Gravel' },
  { value: 'mtb', label: 'Mountain' },
]

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const rows = ref([])
const metaPremium = ref(false)
const tips = ref([])
const loading = ref(true)
const error = ref('')
const needsMeasurements = ref(false)
const guest = ref(false)
const discipline = ref(DISCIPLINES.some((d) => d.value === route.query.type) ? route.query.type : 'road')

function formatScore(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  return Number.isFinite(n) ? String(Math.round(n)) : '—'
}

async function load() {
  loading.value = true
  error.value = ''
  needsMeasurements.value = false
  try {
    // Logged in: saved measurements. Guest (or logged in with nothing saved yet): the ones kept in this browser.
    const local = loadGuestMeasurements()
    let data
    try {
      if (!auth.user) throw Object.assign(new Error('guest'), { response: { status: 404 } })
      ;({ data } = await api.get('/api/ranking', { params: { discipline: discipline.value } }))
      guest.value = false
    } catch (e) {
      if (e.response?.status !== 404 || !local) throw e
      ;({ data } = await api.post('/api/ranking', { discipline: discipline.value, ...measurementParams(local) }))
      guest.value = true
    }
    rows.value = Array.isArray(data.data) ? data.data : []
    metaPremium.value = Boolean(data.meta?.premium)
    tips.value = Array.isArray(data.meta?.tips) ? data.meta.tips : []
  } catch (e) {
    if (e.response?.status === 404) needsMeasurements.value = true
    else error.value = e.response?.data?.error || 'Could not load the fit list'
  } finally {
    loading.value = false
  }
}

function setDiscipline(value) {
  if (value === discipline.value) return
  discipline.value = value
  router.replace({ query: { ...route.query, type: value } })
  load()
}

onMounted(load)
</script>

<style scoped>
/* The global .btn style is outlined; the chosen type is filled. */
.discipline-btn--active {
  background: var(--rl-ink) !important;
  color: var(--rl-accent) !important;
  border-color: var(--rl-ink) !important;
}
</style>
