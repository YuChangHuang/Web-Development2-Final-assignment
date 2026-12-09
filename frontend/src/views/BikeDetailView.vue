<template>
  <PageHeader
    v-if="bike"
    :eyebrow="`${catName(bike.category)} · ${bikeYears(bike) || t('bike.yearNa')} · ${bike.wheel_size || t('bike.geometry')}`"
  >
    <template #title>
      <span class="bd-brand">{{ bike.brand }}</span>
      {{ bike.model }}
    </template>
    <template #aside>
      <router-link to="/bikes" class="bd-back">{{ t('bike.allBikes') }}</router-link>
    </template>
  </PageHeader>
  <div>
    <p v-if="loading" class="text-secondary">{{ t('common.loading') }}</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <article v-else-if="bike">
      <div class="row g-4 g-lg-5">
        <div class="col-lg-7 min-w-0">
          <div class="bd-media" :class="{ 'bd-media--xray': heroSrc?.includes('/illustrations/') }">
            <span class="bd-media__tag">{{ t('bike.size', { size: bike.frame_size ?? '—' }) }}</span>
            <img
              v-if="heroSrc"
              :src="heroSrc"
              :alt="heroAlt"
              class="bd-media__img"
              fetchpriority="high"
              decoding="async"
            />
          </div>
          <p v-if="heroSource" class="bd-photo-credit">
            <a :href="heroSource" target="_blank" rel="noopener nofollow">{{ t('bike.photoSource') }}</a>
          </p>
        </div>
        <div class="col-lg-5">
          <div class="bike-size-row">
            <span class="bd-label">{{ t('bike.frameSize') }}</span>
            <div
              v-if="hasMultipleSizes"
              class="d-flex flex-wrap gap-1 mt-2 bike-size-buttons"
              role="group"
              :aria-label="t('bike.frameSize')"
            >
              <button
                v-for="opt in sizeOptions"
                :key="opt.id"
                type="button"
                class="bike-size-btn"
                :class="isSizeActive(opt.id) ? 'bike-size-btn--selected' : ''"
                :aria-pressed="isSizeActive(opt.id)"
                @click="selectSize(opt.id)"
              >
                {{ opt.frame_size ?? '—' }}
              </button>
            </div>
            <p v-else class="bd-single">{{ bike.frame_size ?? '—' }}</p>
            <p v-if="hasMultipleSizes" class="small text-secondary mt-2 mb-0">
              {{ t('bike.tapSize') }}
            </p>
            <div v-if="versions.length" class="bd-versions">
              <span class="bd-label" id="bd-version-label">{{ t('bike.version') }}</span>
              <p class="small text-secondary mt-1 mb-2">{{ t('bike.versionHint') }}</p>
              <div class="bd-versions__row" role="radiogroup" aria-labelledby="bd-version-label">
                <button
                  v-for="v in versions"
                  :key="v.build_key"
                  type="button"
                  role="radio"
                  class="bd-version"
                  :class="{ 'bd-version--on': selectedVersionKey === v.build_key }"
                  :aria-checked="selectedVersionKey === v.build_key"
                  @click="selectedVersionKey = v.build_key"
                >
                  <img
                    v-if="versionThumb(v)"
                    :src="versionThumb(v)"
                    :alt="t('bike.photoOf', { name: `${bike.brand} ${v.build_name}` })"
                    width="120"
                    height="80"
                    loading="lazy"
                    decoding="async"
                  />
                  <span>{{ v.build_name }}</span>
                </button>
              </div>
              <p v-if="selectedVersion && !selectedVersion.image_url" class="small text-secondary mt-2 mb-0">
                {{ t('bike.modelPhoto') }}
              </p>
            </div>
            <div class="bd-compare">
              <CompareButton :bike="bike" exact variant="detail" />
              <router-link v-if="compare.count" :to="{ path: '/compare', query: { ids: compare.ids.join(',') } }" class="bd-compare__open">
                {{ t('cmp.open') }} ({{ compare.count }}) →
              </router-link>
            </div>
          </div>
          <section class="bd-fit" aria-live="polite">
            <span class="bd-label">{{ t('bike.yourSize') }}</span>
            <p v-if="fitLoading" class="small text-secondary mt-2 mb-0">{{ t('bike.working') }}</p>
            <template v-else-if="fit && fit.best_id">
              <div class="bd-fit__result">
                <span class="bd-fit__size">{{ fit.best_size }}</span>
                <FitVerdict :verdict="fit.best_verdict" />
              </div>
              <p class="small mb-2">
                <template v-if="isSizeActive(fit.best_id)">{{ t('bike.bestHere') }}</template>
                <template v-else>
                  {{ t('bike.lookingAt', { size: bike.frame_size }) }}
                  <button type="button" class="btn-link-inline" @click="selectSize(fit.best_id)">
                    {{ t('bike.showSize', { size: fit.best_size }) }}
                  </button>
                </template>
              </p>
              <ul v-if="bestReasons.length" class="bd-fit__reasons small text-secondary">
                <li v-for="r in bestReasons" :key="r">{{ $srv(r) }}</li>
              </ul>
              <p class="small mb-0">
                <router-link :to="{ path: '/premium' }">{{ t('bike.getSetup') }}</router-link>
                · <button type="button" class="btn-link-inline" @click="editMeasurements">{{ t('bike.changeMeasurements') }}</button>
              </p>
            </template>
            <template v-else-if="fit">
              <i18n-t keypath="bike.noScore" tag="p" class="small mt-2 mb-0" scope="global"><template #link><router-link to="/ranking">{{ t('bike.sizeFinder') }}</router-link></template></i18n-t>
            </template>
            <form v-else class="bd-fit__form" @submit.prevent="submitQuickFit">
              <p class="small text-secondary mt-1 mb-2">{{ t('bike.enterPrompt') }}</p>
              <div class="d-flex gap-2 align-items-end flex-wrap">
                <label class="bd-fit__field">
                  <span>{{ t('common.heightCm') }}</span>
                  <input v-model.number="quick.height_cm" type="number" inputmode="decimal" min="120" max="220" required class="form-control" />
                </label>
                <label class="bd-fit__field">
                  <span>{{ t('common.inseamCm') }}</span>
                  <input v-model.number="quick.inseam_cm" type="number" inputmode="decimal" min="50" max="110" required class="form-control" />
                </label>
                <button type="submit" class="btn btn-accent">{{ t('bike.showMySize') }}</button>
              </div>
              <p v-if="quickError" class="small text-danger mt-2 mb-0">{{ quickError }}</p>
              <p class="small text-secondary mt-2 mb-0">
                {{ t('bike.notSureInseam') }} <router-link to="/body-measurements">{{ t('bike.seeGuide') }}</router-link>.
              </p>
            </form>
          </section>
          <div v-if="offers.length" class="bd-buy">
            <h2 class="bd-label mb-2">{{ t('bike.whereBuy') }}</h2>
            <ShopLinks :offers="offers" source="detail" />
          </div>
          <dl class="bd-specs" :aria-label="t('bike.keyNumbers', { size: bike.frame_size ?? '' })">
            <div v-for="row in specs" :key="row.label" class="bd-specs__tile" :class="{ 'is-calc': row.calc }">
              <dt>{{ row.label }}</dt>
              <dd>{{ row.value }}<small v-if="row.unit">{{ row.unit }}</small></dd>
            </div>
          </dl>
          <p class="bd-specs__more small text-secondary">
            {{ t('bike.size', { size: bike.frame_size }) }}. <a href="#geometry" @click.prevent="scrollToChart">{{ t('bike.fullChart') }}</a>
          </p>
          <router-link :to="{ path: '/ranking', query: { type: discipline } }" class="btn btn-outline-dark w-100 mt-3">
            {{ t('bike.compareAll.' + discipline) }}
          </router-link>
          <FitFeedback
            v-if="sizeOptions.length"
            :key="bike.brand + bike.model"
            :model="bike.model"
            :sizes="sizeOptions"
            :predicted-id="fit?.best_id ?? null"
          />
          <p v-if="bike.data_note" class="small text-secondary mt-3 mb-1">{{ t('bike.note') }} {{ bike.data_note }}</p>
          <p class="small text-secondary mt-2 mb-0">
            {{ t('bike.dash') }}
            <template v-if="safeSourceUrl">
              {{ t('bike.source') }}
              <a :href="safeSourceUrl" target="_blank" rel="noopener nofollow">{{ sourceHost }}</a><template v-if="checkedOn">,
                {{ t('bike.checked', { date: checkedOn }) }}</template>.
            </template>
            <template v-if="detailSourceUrl && detailSourceUrl !== safeSourceUrl">
              {{ t('bike.chartFrom') }} <a :href="detailSourceUrl" target="_blank" rel="noopener nofollow">{{ hostOf(detailSourceUrl) }}</a>.
            </template>
            {{ t('bike.changeYears') }}
          </p>
        </div>
      </div>
      <section v-if="variants.length" id="geometry" class="bd-all">
        <span class="rl-eyebrow">{{ t('bike.chartEyebrow') }}</span>
        <h2 class="bd-all__title">{{ t('bike.everyNumber', { name: title }) }}</h2>
        <p class="bd-all__lede">
          {{ t('bike.pointRow') }}
        </p>
        <GeometryChart
          :variants="variants"
          :selected-id="bike.id"
          :your-id="fit?.best_id ?? null"
          @select="selectSize"
        />
        <i18n-t keypath="bike.notSure" tag="p" class="small text-secondary mt-3 mb-0" scope="global">
          <template #guide><router-link :to="`/size-guide/${slugify(bike.brand + ' ' + bike.model)}`">{{ t('bike.guideLink', { name: title }) }}</router-link></template>
          <template #find><router-link to="/ranking">{{ t('bike.findLink') }}</router-link></template>
        </i18n-t>
      </section>
    </article>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, ref, watch } from 'vue'
import { bikeYears } from '@/utils/catalogueBikeLabel'
import { bikePath, setPageMeta, slugify } from '@/utils/seo'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import ShopLinks from '@/components/ShopLinks.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import FitFeedback from '@/components/FitFeedback.vue'
import GeometryChart from '@/components/GeometryChart.vue'
import { cellValue, derived, formatValue, GEOMETRY_GROUPS } from '@/utils/geometry'
import { useAuthStore } from '@/stores/auth'
import { checkMeasurements, loadGuestMeasurements, measurementParams, saveGuestMeasurements } from '@/utils/measurements'
import { track } from '@/utils/track'
import CompareButton from '@/components/CompareButton.vue'
import { useCompareStore } from '@/stores/compare'
import { localeTag } from '@/i18n'

const { t, te, locale } = useI18n()

const route = useRoute()
const router = useRouter()
const bike = ref(null)
const variants = ref([])
/** Shop links are per brand + model, so they stay the same when the size changes. */
const offers = ref([])
const sizeOptions = ref([])
const loading = ref(true)
const error = ref('')
/** Avoid full-page t('common.loading') when switching size in-place (router.replace). */
const skipLoadingOnce = ref(false)

const auth = useAuthStore()
const compare = useCompareStore()
/** Which size of this model fits the visitor: {best_id, best_size, best_verdict, sizes}. */
const fit = ref(null)
const fitLoading = ref(false)
const quick = ref({ height_cm: null, inseam_cm: null })
const quickError = ref('')

const discipline = computed(() => {
  const c = bike.value?.category
  return c === 'gravel' || c === 'mtb' ? c : 'road'
})
const catName = (c) => (c && te(`common.category.${c}`) ? t(`common.category.${c}`) : c)

const bestReasons = computed(() => {
  const best = fit.value?.sizes?.find((s) => Number(s.id) === Number(fit.value.best_id))
  return (best?.reasons ?? []).slice(0, 2)
})

/** Saved measurements when logged in, else the ones kept in this browser. Quietly does nothing without either. */
async function loadFit(entered = null) {
  const id = bike.value?.id
  if (!id) return
  const local = entered ?? loadGuestMeasurements()
  if (!auth.user && !local) {
    fit.value = null
    return
  }
  fitLoading.value = true
  try {
    let data
    try {
      if (!auth.user) throw Object.assign(new Error('guest'), { response: { status: 404 } })
      ;({ data } = await api.get(`/api/fit/bike/${id}`))
    } catch (e) {
      if (e.response?.status !== 404 || !local) throw e
      ;({ data } = await api.post(`/api/fit/bike/${id}`, measurementParams(local)))
    }
    fit.value = data.data ?? null
    if (fit.value?.best_id) track('fit_result', { page: 'detail', bike: id })
  } catch {
    fit.value = null
  } finally {
    fitLoading.value = false
  }
}

async function submitQuickFit() {
  quickError.value = ''
  const m = { ...(loadGuestMeasurements() ?? {}), height_cm: quick.value.height_cm, inseam_cm: quick.value.inseam_cm }
  const { errors } = checkMeasurements(m)
  const first = errors.height_cm || errors.inseam_cm
  if (first) {
    quickError.value = first
    return
  }
  // Use what was typed even when the browser refuses to store it (private mode, full storage).
  saveGuestMeasurements(m)
  track('measurements_entered', { page: 'detail' })
  await loadFit(auth.user ? null : m)
}

function editMeasurements() {
  const local = loadGuestMeasurements()
  quick.value = { height_cm: local?.height_cm ?? null, inseam_cm: local?.inseam_cm ?? null }
  if (auth.user) {
    router.push('/body-measurements')
    return
  }
  fit.value = null
}

const hasMultipleSizes = computed(() => sizeOptions.value.length > 1)

function isSizeActive(optId) {
  return String(bike.value?.id) === String(optId)
}

const title = computed(() => (bike.value ? `${bike.value.brand} ${bike.value.model}` : ''))

/** Key numbers of the selected size, shown beside the photo. The full chart is further down. */
const KEY_ROWS = ['stack_mm', 'reach_mm', 'str', 'top_tube_eff_mm', 'head_tube_angle', 'seat_tube_angle', 'trail_mm', 'wheelbase_mm', 'tyre_max_mm']
const specs = computed(() => {
  if (!bike.value) return []
  const b = bike.value
  const d = derived(b)
  const all = GEOMETRY_GROUPS.flatMap((g) => g.rows)
  return KEY_ROWS.map((k) => all.find((r) => r.key === k))
    .map((row) => {
      const c = cellValue(b, row, d)
      return { label: row.label, unit: row.unit, value: c.v === null ? null : formatValue(c.v, row), calc: c.calc }
    })
    .filter((r) => r.value !== null)
})

/** Only link to http(s) sources. */
const safeSourceUrl = computed(() => {
  const u = bike.value?.source_url
  return typeof u === 'string' && /^https?:\/\//i.test(u) ? u : null
})

const checkedOn = computed(() => {
  const d = bike.value?.checked_on
  if (!d) return ''
  const date = new Date(d + 'T00:00:00')
  return Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString(localeTag(), { day: 'numeric', month: 'short', year: 'numeric' })
})

const sourceHost = computed(() => {
  try {
    return new URL(safeSourceUrl.value).hostname.replace(/^www\./, '')
  } catch {
    return 'link'
  }
})

const detailSourceUrl = computed(() => {
  const u = bike.value?.detail_source_url
  return typeof u === 'string' && /^https?:\/\//i.test(u) ? u : null
})
function hostOf(u) {
  try {
    return new URL(u).hostname.replace(/^www\./, '')
  } catch {
    return 'link'
  }
}
function scrollToChart() {
  document.getElementById('geometry')?.scrollIntoView({ behavior: 'smooth', block: 'start' })
}

function normalizeSizeOptions(raw) {
  if (!Array.isArray(raw)) return []
  const byId = new Map()
  for (const o of raw) {
    if (o == null || o.id == null) continue
    const id = Number(o.id)
    if (!Number.isFinite(id)) continue
    byId.set(id, { id, frame_size: o.frame_size ?? null })
  }
  return [...byId.values()].sort((a, b) => a.id - b.id)
}

async function fetchVariantsFromCatalog(brand, model) {
  if (!brand || !model) return []
  try {
    const { data } = await api.get('/api/bikes', {
      params: {
        brand,
        model,
        per_page: 50,
        page: 1,
        sort: 'id',
        order: 'ASC',
      },
    })
    return Array.isArray(data.data) ? data.data : []
  } catch {
    return []
  }
}

const versions = ref([])
const selectedVersionKey = ref('')

function applyBikePayload(data) {
  const { variants: vApi, size_options: _so, offers: offersApi, versions: vers, ...rest } = data
  bike.value = rest
  offers.value = Array.isArray(offersApi) ? offersApi : []
  if (Array.isArray(vers)) {
    versions.value = vers
    if (!vers.some((v) => v.build_key === selectedVersionKey.value)) {
      selectedVersionKey.value = vers.find((v) => v.image_url)?.build_key || ''
    }
  }
  let list = Array.isArray(vApi) && vApi.length ? [...vApi] : []
  return list
}

const selectedVersion = computed(() => versions.value.find((v) => v.build_key === selectedVersionKey.value) || null)
const heroSrc = computed(() => selectedVersion.value?.image_url || bike.value?.image_url || '')
const heroSource = computed(() => (selectedVersion.value?.image_url ? selectedVersion.value.image_source : '') || '')
const heroAlt = computed(() => {
  const b = bike.value
  if (!b) return ''
  if (selectedVersion.value?.image_url) return t('bike.photoOf', { name: `${b.brand} ${selectedVersion.value.build_name}` })
  return `${b.brand} ${b.model}`
})
function versionThumb(v) {
  return v.image_url || bike.value?.image_url || ''
}

async function loadBike() {
  if (!skipLoadingOnce.value) {
    loading.value = true
  } else {
    skipLoadingOnce.value = false
  }
  error.value = ''
  try {
    const { data } = await api.get(`/api/bikes/${bikeId.value}`)
    let list = applyBikePayload(data)
    if (list.length <= 1 && bike.value?.brand && bike.value?.model) {
      const rows = await fetchVariantsFromCatalog(bike.value.brand, bike.value.model)
      if (rows.length > list.length) {
        list = rows
      }
    }
    variants.value = list
    sizeOptions.value = normalizeSizeOptions(list.map((v) => ({ id: v.id, frame_size: v.frame_size })))
  } catch (e) {
    bike.value = null
    variants.value = []
    versions.value = []
    selectedVersionKey.value = ''
    sizeOptions.value = []
    error.value = e.response?.data?.error || t('common.notFound')
  } finally {
    loading.value = false
  }
}

function selectSize(id) {
  const nid = Number(id)
  if (!Number.isFinite(nid) || nid === Number(bike.value?.id)) return
  const v = variants.value.find((x) => Number(x.id) === nid)
  if (v) {
    bike.value = { ...v }
    skipLoadingOnce.value = true
    router.replace({ path: bikePath(v) })
    return
  }
  router.push({ path: `/bikes/${nid}` })
}

// Only the number in /bikes/12-specialized-tarmac-sl8-56 matters; the words are for people and search engines.
const bikeId = computed(() => parseInt(String(route.params.id), 10))

watch(bikeId, loadBike, { immediate: true })

// The fit covers every size of the model, so it only reloads when the model changes.
watch(
  () => (bike.value ? `${bike.value.brand}|${bike.value.model}` : ''),
  (key) => {
    if (key) loadFit()
  },
)

// Readable URL, title and description once the bike is known. Every size of a model points
// search engines at the model's first size, so the model is listed once.
watch([bike, sizeOptions, locale], ([b]) => {
  if (!b) return
  const path = bikePath(b)
  if (route.path !== path) router.replace({ path, query: route.query, hash: route.hash })
  const first = sizeOptions.value[0]
  const canonical = first && first.id !== b.id ? bikePath({ ...b, id: first.id, frame_size: first.frame_size }) : path
  const sizes = sizeOptions.value.map((s) => s.frame_size).filter(Boolean)
  setPageMeta({
    title: t('bike.metaTitle', { name: `${b.brand} ${b.model}` }) + (b.frame_size ? t('bike.metaSize', { size: b.frame_size }) : ''),
    description: t(sizes.length > 1 ? 'bike.metaDescSizes' : 'bike.metaDesc', {
      name: `${b.brand} ${b.model}${b.year ? ' (' + bikeYears(b) + ')' : ''}`,
      sizes: sizes.join(', '),
    }),
    path: canonical,
  })
})
</script>

<style scoped>
.bd-compare {
  margin-top: 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.bd-compare__open {
  font-size: 0.85rem;
  align-self: flex-end;
}
.bd-brand {
  display: block;
  font-size: 0.36em;
  font-style: normal;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--rl-on-dark-muted);
  margin-bottom: 0.18em;
}
.bd-back {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #fff;
  text-decoration: none;
  border-bottom: 1px solid var(--rl-accent);
  padding-bottom: 4px;
}
.bd-media {
  position: relative;
  aspect-ratio: 4 / 3;
  background: var(--rl-mist);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: clamp(24px, 4vw, 48px);
}
@media (min-width: 992px) {
  .bd-media {
    position: sticky;
    top: 24px;
  }
}
.bd-media--xray {
  padding: 0;
  background: #03070b;
}
.bd-media--xray .bd-media__img {
  width: 100%;
  height: 100%;
  max-width: none;
  object-fit: cover;
  mix-blend-mode: normal;
}
.bd-media--xray .bd-media__tag {
  top: auto;
  bottom: 14px;
}
.bd-media__img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  mix-blend-mode: multiply;
}
.bd-media__tag {
  position: absolute;
  top: 14px;
  right: 14px;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  background: var(--rl-ink);
  color: var(--rl-accent);
  padding: 4px 10px;
}
.bd-label {
  display: block;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 400;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.bd-single {
  margin: 4px 0 0;
  font-family: var(--rl-font-display);
  font-weight: 700;
  font-size: 32px;
}
.bike-size-row {
  position: relative;
  z-index: 2;
}
.bike-size-btn {
  min-width: 52px;
  min-height: 44px;
  padding: 6px 12px;
  font-family: var(--rl-font-mono);
  font-size: 14px;
  font-weight: 700;
  background: #fff;
  color: var(--rl-ink);
  border: 1px solid var(--rl-line);
  cursor: pointer;
  transition: border-color 0.15s;
}
.bike-size-btn:hover {
  border-color: var(--rl-ink);
}
.bike-size-btn:focus-visible {
  outline: 2px solid var(--rl-accent, #d6ff3f);
  outline-offset: 2px;
}
.bd-versions {
  margin-top: 18px;
}
.bd-versions__row {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding-bottom: 6px;
  scroll-snap-type: x mandatory;
}
.bd-version {
  flex: 0 0 132px;
  scroll-snap-align: start;
  display: flex;
  flex-direction: column;
  gap: 6px;
  align-items: stretch;
  text-align: left;
  padding: 6px;
  border: 1px solid var(--rl-line);
  background: #fff;
  color: var(--rl-ink);
  font-size: 12px;
  line-height: 1.3;
  cursor: pointer;
}
.bd-version img {
  width: 100%;
  height: 72px;
  object-fit: contain;
  background: #fff;
}
.bd-version--on {
  border-color: var(--rl-ink);
  box-shadow: inset 0 0 0 1px var(--rl-ink);
}
.bd-version:focus-visible {
  outline: 2px solid var(--rl-accent, #d6ff3f);
  outline-offset: 2px;
}
.bd-photo-credit {
  margin: 8px 0 0;
  font-size: 12px;
}
.bike-size-btn--selected,
.bike-size-btn--selected:hover {
  background: var(--rl-ink);
  color: var(--rl-accent);
  border-color: var(--rl-ink);
}
.bd-specs {
  margin: 24px 0 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  border-top: 2px solid var(--rl-ink);
  border-left: 1px solid var(--rl-line);
}
.bd-specs__tile {
  padding: 10px 12px 12px;
  border-right: 1px solid var(--rl-line);
  border-bottom: 1px solid var(--rl-line);
}
.bd-specs dt {
  font-family: var(--rl-font-mono);
  font-weight: 400;
  font-size: 10px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.bd-specs dd {
  margin: 4px 0 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-size: 30px;
  font-weight: 800;
  line-height: 1;
}
.bd-specs dd small {
  font-family: var(--rl-font-mono);
  font-style: normal;
  font-size: 11px;
  font-weight: 400;
  margin-left: 3px;
  color: var(--rl-muted-2);
}
.bd-specs__tile.is-calc dd {
  color: var(--rl-muted);
  text-decoration: underline dotted 2px;
  text-underline-offset: 4px;
}
.bd-specs__more {
  margin: 8px 0 0;
}
@media (max-width: 380px) {
  .bd-specs {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
.bd-fit {
  margin-top: 24px;
  padding: 16px 18px;
  background: var(--rl-mist);
  border-left: 3px solid var(--rl-accent);
}
.bd-fit__result {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 4px 0 6px;
}
.bd-fit__size {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  font-size: 44px;
  line-height: 1;
}
.bd-fit__reasons {
  margin: 0 0 8px;
  padding-left: 18px;
}
.bd-fit__field {
  display: flex;
  flex-direction: column;
  font-size: 12px;
  color: var(--rl-muted);
  width: 110px;
}
.btn-link-inline {
  background: none;
  border: 0;
  padding: 0;
  color: inherit;
  text-decoration: underline;
  cursor: pointer;
  font: inherit;
}
.bd-buy {
  margin-top: 20px;
}
.bd-yours {
  display: inline-block;
  margin-left: 6px;
  font-family: var(--rl-font-mono);
  font-size: 10px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  background: var(--rl-accent);
  color: var(--rl-ink);
  padding: 1px 6px;
}
.bd-all {
  margin-top: clamp(48px, 6vw, 80px);
}
.bd-all__lede {
  color: var(--rl-muted);
  margin: -6px 0 20px;
  max-width: 60ch;
}
.bd-all__title {
  margin: 8px 0 16px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(30px, 3.6vw, 44px);
  line-height: 0.95;
}
</style>
