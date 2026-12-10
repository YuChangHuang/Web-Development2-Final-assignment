<template>
  <PageHeader :eyebrow="t('vc.eyebrow')" :title="t('vc.title')" :lead="t('vc.lead')" />
  <div class="row justify-content-center">
    <div class="col-12 col-xl-10">
      <p class="vc-privacy"><span class="vc-lock" aria-hidden="true">●</span> {{ t('vc.privacy') }}</p>

      <!-- 1 · bike -->
      <section class="vc-step">
        <h2 class="vc-h"><span class="vc-n">01</span> {{ t('vc.bike.title') }}</h2>
        <div v-if="auth.isLoggedIn" class="vc-mode mb-3" role="radiogroup" :aria-label="t('vc.bike.title')">
          <button type="button" role="radio" :aria-checked="mode === 'garage'" :class="{ on: mode === 'garage' }" @click="mode = 'garage'">{{ t('vc.bike.mine') }}</button>
          <button type="button" role="radio" :aria-checked="mode === 'manual'" :class="{ on: mode === 'manual' }" @click="mode = 'manual'">{{ t('vc.bike.manual') }}</button>
        </div>
        <template v-if="auth.isLoggedIn && mode === 'garage'">
          <div v-if="bikes.length" class="row g-3 align-items-end">
            <div class="col-md-6">
              <label for="vc-bike" class="form-label visually-hidden">{{ t('vc.bike.mine') }}</label>
              <select id="vc-bike" v-model.number="bikeId" class="form-select">
                <option v-for="b in bikes" :key="b.id" :value="b.id">{{ bikeLabel(b) }}</option>
              </select>
            </div>
            <div v-if="setup" class="col-md-6 vc-facts">
              <div>{{ setup.crank_source === 'parts' ? t('vc.bike.fromParts', { mm: setup.crank_mm }) : t('vc.bike.fromTypical', { mm: setup.crank_mm }) }}</div>
              <div>{{ t('vc.bike.seat', { deg: setup.seat_angle_deg }) }}</div>
            </div>
          </div>
          <p v-else-if="bikesLoaded">
            {{ t('vc.bike.none') }} <router-link to="/my-bikes">{{ t('vc.bike.add') }}</router-link> ·
            <a href="#" @click.prevent="mode = 'manual'">{{ t('vc.bike.orManual') }}</a>
          </p>
          <p class="form-text mb-0 mt-2">{{ t('vc.bike.noMeasure') }}</p>
        </template>
        <template v-else>
          <p v-if="!auth.isLoggedIn">
            <router-link :to="{ path: '/login', query: { redirect: '/video-check' } }">{{ t('nav.login') }}</router-link> · {{ t('vc.bike.guest') }}
          </p>
          <p v-else class="form-text mt-0">{{ t('vc.bike.manualLead') }}</p>
          <div class="row g-3">
            <div v-if="auth.isLoggedIn" class="col-sm-6 col-lg-4">
              <label for="vc-bname" class="form-label">{{ t('vc.bike.name') }}</label>
              <input id="vc-bname" v-model.trim="manual.name" type="text" maxlength="80" class="form-control" :placeholder="t('vc.bike.namePh')" />
            </div>
            <div class="col-sm-6 col-lg-4">
              <label for="vc-crank" class="form-label">{{ t('vc.bike.crank') }}</label>
              <select id="vc-crank" v-model.number="manual.crankPick" class="form-select">
                <option :value="0">{{ t('vc.bike.crankUnsure') }} (172.5 mm)</option>
                <option v-for="c in CRANKS" :key="c" :value="c">{{ c }} mm</option>
                <option :value="-1">{{ t('vc.bike.crankOther') }}</option>
              </select>
              <input
                v-if="manual.crankPick === -1"
                v-model.number="manual.crankOther"
                type="number" min="145" max="185" step="0.5" class="form-control mt-2"
                :aria-label="t('vc.bike.crank') + ' (mm)'" placeholder="mm"
              />
            </div>
            <div class="col-sm-6 col-lg-4">
              <label for="vc-sta" class="form-label">{{ t('vc.bike.seatManual') }}</label>
              <input id="vc-sta" v-model.number="manual.seat_angle_deg" type="number" min="68" max="80" step="0.1" class="form-control" placeholder="73.5" />
            </div>
            <template v-if="!auth.isLoggedIn">
              <div class="col-sm-6 col-lg-4">
                <label for="vc-height" class="form-label">{{ t('meas.fields.height_cm.label') + ' (cm)' }}</label>
                <input id="vc-height" v-model.number="guest.height_cm" type="number" min="140" max="210" class="form-control" placeholder="178" />
              </div>
              <div class="col-sm-6 col-lg-4">
                <label for="vc-inseam" class="form-label">{{ t('meas.fields.inseam_cm.label') + ' (cm)' }}</label>
                <input id="vc-inseam" v-model.number="guest.inseam_cm" type="number" min="60" max="105" step="0.5" class="form-control" placeholder="83.5" />
              </div>
            </template>
          </div>
          <p v-if="crankInvalid" class="form-text text-danger">{{ t('vc.bike.crankRange') }}</p>
          <p class="form-text">{{ t('vc.bike.crankHelp') }} {{ t('vc.bike.seatHelp') }}</p>
        </template>
      </section>

      <!-- 2 · film -->
      <section class="vc-step">
        <h2 class="vc-h"><span class="vc-n">02</span> {{ t('vc.film.title') }}</h2>
        <div class="row g-4">
          <div class="col-lg-6">
            <FilmingPlate />
          </div>
          <div class="col-lg-6">
            <ol class="vc-list">
              <li v-for="(s, i) in filmSteps" :key="i">{{ s }}</li>
            </ol>
            <p class="vc-warn">{{ t('vc.film.square') }}</p>
            <div class="form-check form-switch mt-3">
              <input id="vc-markers" v-model="markers" class="form-check-input" type="checkbox" role="switch" />
              <label class="form-check-label fw-semibold" for="vc-markers">{{ t('vc.film.markers') }}</label>
            </div>
            <p class="form-text">
              {{ t('vc.film.markersHelp') }}
              <router-link to="/video-check/markers">{{ t('vc.film.print') }} →</router-link>
            </p>
          </div>
        </div>
      </section>

      <!-- 3 · analyse -->
      <section class="vc-step">
        <h2 class="vc-h"><span class="vc-n">03</span> {{ t('vc.steps.analyse') }}</h2>
        <p v-if="!supported" class="alert alert-warning">{{ t('vc.upload.unsupported') }}</p>
        <div
          v-else-if="!busy"
          class="vc-drop"
          :class="{ 'vc-drop--over': over }"
          @dragover.prevent="over = true"
          @dragleave="over = false"
          @drop.prevent="onDrop"
        >
          <label class="btn btn-primary mb-2">
            {{ t('vc.upload.choose') }}
            <input type="file" accept="video/*" class="visually-hidden" data-test="video-input" @change="onPick" />
          </label>
          <div class="small text-muted">{{ t('vc.upload.drop') }}</div>
        </div>
        <div v-else class="vc-progress" role="status" aria-live="polite">
          <div class="mb-2">{{ progress == null ? t('vc.upload.loadingModel') : t('vc.upload.analysing', { pct: Math.round(progress * 100) }) }}</div>
          <div class="progress" style="height: 6px">
            <div class="progress-bar" :style="{ width: Math.round((progress ?? 0) * 100) + '%' }"></div>
          </div>
          <button type="button" class="btn btn-link btn-sm px-0 mt-2" @click="cancel">{{ t('vc.upload.cancel') }}</button>
        </div>
        <p v-if="error" class="alert alert-danger mt-3 mb-0">{{ error }}</p>
      </section>

      <!-- 4 · results -->
      <section v-if="advice && result" ref="resultsEl" class="vc-step" data-test="vc-results">
        <h2 class="vc-h"><span class="vc-n">04</span> {{ t('vc.result.title') }}</h2>
        <VideoFitResult :result="result" :advice="advice" :keyframes="keyframes" />
        <p v-if="savedId" class="vc-saved">{{ savedBike ? t('vc.result.saved', { bike: savedBike }) : t('vc.result.savedManual') }}</p>
        <p v-else-if="!auth.isLoggedIn" class="vc-saved">{{ t('vc.result.notSaved') }}</p>
        <button type="button" class="btn btn-outline-dark mt-2" @click="reset">{{ t('vc.result.again') }}</button>
      </section>

      <!-- earlier checks of this bike -->
      <section v-if="history.length && !useManual" class="vc-step">
        <h2 class="vc-h">{{ t('vc.result.history') }}</h2>
        <ul class="list-unstyled vc-history">
          <li v-for="h in history" :key="h.id" class="d-flex justify-content-between align-items-center gap-2">
            <button type="button" class="btn btn-link px-0 text-start" @click="openCheck(h.id)">
              {{ new Date(h.created_at.replace(' ', 'T')).toLocaleDateString(locale) }} · {{ t('vc.joint.knee') }} {{ h.knee_bottom != null ? Math.round(h.knee_bottom) + '°' : '–' }}
              · {{ t('vc.result.mode.' + h.mode) }}
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" @click="remove(h.id)">{{ t('vc.result.delete') }}</button>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, reactive, ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import PageHeader from '@/components/PageHeader.vue'
import FilmingPlate from '@/components/videoFit/FilmingPlate.vue'
import VideoFitResult from '@/components/videoFit/VideoFitResult.vue'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { track } from '@/utils/track'

const { t, tm, rt, locale } = useI18n()
const auth = useAuthStore()
const CRANKS = [160, 165, 167.5, 170, 172.5, 175]

const supported = typeof WebAssembly === 'object' && typeof document !== 'undefined'
const bikes = ref([])
const bikesLoaded = ref(false)
const bikeId = ref(null)
const setup = ref(null)
const mode = ref('garage')
const manual = reactive({ name: '', crankPick: 0, crankOther: null, seat_angle_deg: null })
const guest = reactive({ height_cm: null, inseam_cm: null })
const markers = ref(false)
const busy = ref(false)
const over = ref(false)
const progress = ref(null)
const error = ref('')
const result = ref(null)
const advice = ref(null)
const keyframes = ref(null)
const savedId = ref(null)
const savedBike = ref('')
const history = ref([])
const resultsEl = ref(null)
let controller = null

const filmSteps = computed(() => (tm('vc.film.items') || []).map((s) => rt(s)))
const useManual = computed(() => !auth.isLoggedIn || mode.value === 'manual')
const crankInvalid = computed(() => manual.crankPick === -1 && manual.crankOther != null && manual.crankOther !== '' && !(manual.crankOther >= 145 && manual.crankOther <= 185))
const manualCrank = computed(() => {
  if (manual.crankPick > 0) return manual.crankPick
  if (manual.crankPick === -1 && manual.crankOther >= 145 && manual.crankOther <= 185) return manual.crankOther
  return 172.5
})
const crankMm = computed(() => (useManual.value ? manualCrank.value : setup.value?.crank_mm) || 172.5)
const savedHeight = ref(null)
// stature sets the expected marker size in pixels, so it must never be empty
const heightCm = computed(() => (auth.isLoggedIn ? savedHeight.value : guest.height_cm) || 178)

function bikeLabel(b) {
  const name = [b.bike?.brand, b.bike?.model, b.bike?.frame_size].filter(Boolean).join(' ')
  return b.nickname ? `${b.nickname}${name ? ' · ' + name : ''}` : name || '#' + b.id
}

onMounted(async () => {
  if (!auth.isLoggedIn) return
  api.get('/api/body-measurements/me').then(({ data }) => (savedHeight.value = Number(data?.height_cm) || null)).catch(() => {})
  try {
    const { data } = await api.get('/api/my-bikes')
    bikes.value = data.data || data
    if (bikes.value.length) bikeId.value = bikes.value[0].id
    else mode.value = 'manual'
  } finally {
    bikesLoaded.value = true
  }
})

watch(bikeId, async (id) => {
  setup.value = null
  history.value = []
  if (!id) return
  const [s, h] = await Promise.all([
    api.get('/api/video-checks/setup', { params: { my_bike_id: id } }),
    api.get('/api/video-checks', { params: { my_bike_id: id } }),
  ])
  setup.value = s.data
  history.value = h.data.data
})

function onPick(e) {
  const f = e.target.files?.[0]
  e.target.value = ''
  if (f) run(f)
}
function onDrop(e) {
  over.value = false
  const f = e.dataTransfer?.files?.[0]
  if (f && f.type.startsWith('video/')) run(f)
}

function loadVideo(file) {
  return new Promise((resolve, reject) => {
    const v = document.createElement('video')
    v.muted = true
    v.playsInline = true
    v.preload = 'auto'
    v.onloadeddata = () => resolve(v)
    v.onerror = () => reject(new Error('video'))
    v.src = URL.createObjectURL(file)
  })
}

async function run(file) {
  error.value = ''
  result.value = null
  advice.value = null
  keyframes.value = null
  savedId.value = null
  busy.value = true
  progress.value = null
  controller = new AbortController()
  let video = null
  try {
    const { analyseVideo } = await import('@/utils/videoFit/analyse.js')
    video = await loadVideo(file)
    if (new URLSearchParams(location.search).has('debug')) window.__videoFitDebug = true
    track('video_check_start', { markers: markers.value })
    const r = await analyseVideo(video, {
      crankMm: crankMm.value,
      markers: markers.value,
      heightCm: heightCm.value,
      signal: controller.signal,
      onProgress: (p) => (progress.value = p),
    })
    const { keyframes: kf, ...stored } = r
    if (new URLSearchParams(location.search).has('debug')) window.__videoFit = stored
    keyframes.value = kf
    const body = { result: stored }
    if (!useManual.value && bikeId.value) body.my_bike_id = bikeId.value
    if (useManual.value) {
      body.bike = { crank_mm: manualCrank.value, seat_angle_deg: manual.seat_angle_deg || null, name: manual.name || null }
    }
    if (!auth.isLoggedIn && guest.height_cm && guest.inseam_cm) body.measurements = { height_cm: guest.height_cm, inseam_cm: guest.inseam_cm }
    const { data } = await api.post('/api/video-checks', body)
    advice.value = data.advice
    // the server may rescale distances to the bike's own crank; show what it stored
    result.value = data.bike ? { ...stored, crank_mm: data.bike.crank_mm } : stored
    savedId.value = data.id
    savedBike.value = data.bike?.manual ? '' : data.bike?.name || ''
    if (data.id && body.my_bike_id) history.value = (await api.get('/api/video-checks', { params: { my_bike_id: bikeId.value } })).data.data
    if (data.id) result.value = (await api.get('/api/video-checks/' + data.id)).data.result
    track('video_check_done', { quality: stored.quality?.ok ? 'ok' : 'low' })
    await nextTick()
    resultsEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
  } catch (e) {
    if (e?.name !== 'AbortError') {
      console.error(e)
      error.value = e?.response?.data?.error || t('vc.upload.failed')
    }
  } finally {
    busy.value = false
    if (video) URL.revokeObjectURL(video.src)
  }
}

function cancel() {
  controller?.abort()
}
function reset() {
  result.value = null
  advice.value = null
  keyframes.value = null
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

async function openCheck(id) {
  const { data } = await api.get('/api/video-checks/' + id)
  result.value = data.result
  advice.value = data.advice
  keyframes.value = null
  savedId.value = null
  await nextTick()
  resultsEl.value?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}
async function remove(id) {
  await api.delete('/api/video-checks/' + id)
  history.value = history.value.filter((h) => h.id !== id)
}
</script>

<style scoped>
.vc-privacy {
  font-family: var(--rl-font-mono);
  font-size: 0.8rem;
  background: var(--rl-mist);
  padding: 0.75rem 1rem;
  margin: 1.5rem 0 0;
}
.vc-lock { color: #3c8f2f; }
.vc-step { padding: 2rem 0; border-bottom: 1px solid var(--rl-line); }
.vc-h {
  font-family: var(--rl-font-display);
  text-transform: uppercase;
  font-size: 1.7rem;
  letter-spacing: 0.02em;
  margin-bottom: 1rem;
}
.vc-n {
  font-family: var(--rl-font-mono);
  font-size: 0.85rem;
  background: var(--rl-accent);
  padding: 0.15rem 0.4rem;
  vertical-align: middle;
  margin-right: 0.4rem;
}
.vc-mode { display: inline-flex; border: 1px solid var(--rl-ink); }
.vc-mode button { background: transparent; border: 0; padding: 0.45rem 1rem; font-size: 0.9rem; color: var(--rl-ink); }
.vc-mode button + button { border-left: 1px solid var(--rl-ink); }
.vc-mode button.on { background: var(--rl-ink); color: #fff; }
.vc-facts { font-family: var(--rl-font-mono); font-size: 0.8rem; color: var(--rl-muted); }
.vc-list { padding-left: 1.2rem; }
.vc-list li { margin-bottom: 0.5rem; }
.vc-warn { border-left: 3px solid var(--rl-ink); padding-left: 0.75rem; font-weight: 600; }
.vc-drop {
  border: 2px dashed var(--rl-line);
  padding: 2.5rem 1rem;
  text-align: center;
  background: var(--rl-paper);
}
.vc-drop--over { border-color: var(--rl-ink); background: var(--rl-mist); }
.vc-progress { padding: 1.5rem; background: var(--rl-mist); }
.vc-progress .progress-bar { background: var(--rl-ink); }
.vc-saved { margin-top: 1.25rem; font-size: 0.9rem; }
.vc-history li { border-bottom: 1px solid var(--rl-line); }
</style>
