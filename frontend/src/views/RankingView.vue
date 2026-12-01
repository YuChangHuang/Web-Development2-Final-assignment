<template>
  <PageHeader eyebrow="Step 02 · Your results" title="Which bikes fit you">
    <template #lead>
      Each model is shown in the size that fits you best, based on your measurements, riding style and flexibility. Scores are
      a starting point: test ride a bike before you buy.
      <router-link to="/body-measurements">Change my measurements</router-link>
    </template>
    <div class="rk-bar" role="group" aria-label="Type of bike">
      <button
        v-for="d in DISCIPLINES"
        :key="d.value"
        type="button"
        class="rl-chip"
        :class="{ 'rl-chip--on': discipline === d.value }"
        :aria-pressed="discipline === d.value"
        @click="setDiscipline(d.value)"
      >
        {{ d.label }}
      </button>
      <span v-if="rows.length && !loading" class="rk-bar__count">{{ rows.length }} matches · best first</span>
    </div>
  </PageHeader>
  <div>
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
    <ol v-if="!loading && !error && !needsMeasurements && rows.length" class="rk-list">
      <li v-for="(r, i) in rows" :key="r.id" class="rk-row" :class="{ 'rk-row--top': i === 0 }">
        <span class="rk-row__rank">{{ String(i + 1).padStart(2, '0') }}</span>
        <div class="rk-row__main">
          <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap">
            <div class="min-w-0">
              <span class="rk-row__brand">{{ r.brand }}</span>
              <router-link :to="bikePath(r)" class="rk-row__model">{{ r.model }}</router-link>
            </div>
            <div class="d-inline-flex align-items-center gap-3 flex-shrink-0">
              <span class="rk-size" title="Best size for you">
                <span class="rk-size__k">Size</span>
                <span class="rk-size__v">{{ r.frame_size ?? 'N/A' }}</span>
              </span>
              <span class="rk-score" :title="'Fit score ' + formatScore(r.fit_score) + ' out of 100'">
                <span class="rk-score__v">{{ formatScore(r.fit_score) }}</span>
                <span class="rk-score__k">/ 100</span>
              </span>
            </div>
          </div>
          <div class="mt-2"><FitVerdict :verdict="r.verdict" /></div>
          <ul v-if="r.reasons?.length" class="rk-reasons">
            <li v-for="(reason, j) in r.reasons" :key="j">{{ reason }}</li>
          </ul>
          <dl v-if="r.setup" class="rk-setup">
            <div><dt>Stem</dt><dd>{{ r.setup.stem_mm }} mm</dd></div>
            <div><dt>Spacers</dt><dd>{{ r.setup.spacers_mm }} mm</dd></div>
            <div><dt>Saddle height</dt><dd>{{ r.setup.saddle_height_mm }} mm</dd></div>
            <div><dt>Bar width</dt><dd>{{ r.setup.bar_width_mm }} mm</dd></div>
            <div v-if="r.setup.saddle_setback_mm != null"><dt>Setback</dt><dd>{{ r.setup.saddle_setback_mm }} mm</dd></div>
            <div><dt>Crank</dt><dd>{{ r.setup.crank_length_mm }} mm</dd></div>
          </dl>
          <ShopLinks v-if="r.offers?.length" :offers="r.offers" source="ranking" compact class="mt-3" />
        </div>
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
import { track } from '@/utils/track'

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
    if (rows.value.length) track('fit_result', { from: 'ranking' })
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
.rk-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  padding-top: 20px;
  border-top: 1px solid var(--rl-line-dark);
}
.rk-bar__count {
  margin-left: auto;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.rk-list {
  list-style: none;
  margin: 0;
  padding: 0;
  border-top: 2px solid var(--rl-ink);
}
.rk-row {
  display: grid;
  grid-template-columns: 64px 1fr;
  gap: 8px 20px;
  padding: 24px 0;
  border-bottom: 1px solid var(--rl-line);
}
.rk-row__rank {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  font-size: 44px;
  line-height: 0.9;
  color: var(--rl-line);
}
.rk-row--top .rk-row__rank {
  color: var(--rl-ink);
  text-decoration: underline;
  text-decoration-color: var(--rl-accent);
  text-decoration-thickness: 6px;
  text-underline-offset: 6px;
}
.rk-row__main {
  min-width: 0;
}
.rk-row__brand {
  display: block;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.rk-row__model {
  display: inline-block;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(26px, 3vw, 36px);
  line-height: 1;
  color: var(--rl-ink);
  text-decoration: none;
}
.rk-row__model:hover {
  text-decoration: underline;
  text-decoration-thickness: 2px;
}
.rk-size {
  display: inline-flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-width: 68px;
  padding: 6px 10px;
  background: var(--rl-ink);
  color: #fff;
}
.rk-size__k,
.rk-score__k {
  font-family: var(--rl-font-mono);
  font-size: 10px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.rk-size__v {
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: 28px;
  line-height: 1;
  color: var(--rl-accent);
}
.rk-score {
  display: inline-flex;
  align-items: baseline;
  gap: 4px;
}
.rk-score__v {
  font-family: var(--rl-font-mono);
  font-weight: 700;
  font-size: 26px;
}
.rk-score__k {
  color: var(--rl-muted-2);
}
.rk-reasons {
  margin: 10px 0 0;
  padding-left: 18px;
  font-size: 14px;
  color: var(--rl-muted);
}
.rk-setup {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
  margin: 14px 0 0;
  background: var(--rl-mist);
}
.rk-setup div {
  padding: 10px 12px;
}
.rk-setup dt {
  font-family: var(--rl-font-mono);
  font-size: 10px;
  font-weight: 400;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.rk-setup dd {
  margin: 2px 0 0;
  font-family: var(--rl-font-mono);
  font-weight: 700;
  font-size: 15px;
}
@media (max-width: 575.98px) {
  .rk-row {
    grid-template-columns: 1fr;
  }
  .rk-row__rank {
    font-size: 32px;
  }
}
</style>
