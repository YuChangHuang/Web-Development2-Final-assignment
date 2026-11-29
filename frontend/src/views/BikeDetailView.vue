<template>
  <div>
    <p v-if="loading" class="text-secondary">Loading…</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <article v-else-if="bike">
      <div class="row g-4">
        <div class="col-md-6 min-w-0">
          <div class="ratio ratio-4x3 bg-white border overflow-hidden">
            <div v-if="bike.image_url" class="detail-thumb-frame">
              <img :src="bike.image_url" :alt="title" class="detail-hero-img" />
            </div>
          </div>
        </div>
        <div class="col-md-6">
          <p class="small text-uppercase text-secondary mb-1">{{ bike.category }}</p>
          <h1 class="h2">{{ bike.brand }} {{ bike.model }}</h1>
          <div class="text-secondary mt-1 bike-size-row">
            <div class="d-flex flex-wrap align-items-center gap-2">
              <span>Year {{ bike.year ?? 'N/A' }}</span>
              <template v-if="hasMultipleSizes">
                <span aria-hidden="true">·</span>
                <span class="small text-uppercase">Frame size</span>
              </template>
              <template v-else>
                <span aria-hidden="true">·</span>
                <span>Size {{ bike.frame_size ?? '—' }}</span>
              </template>
            </div>
            <div
              v-if="hasMultipleSizes"
              class="d-flex flex-wrap gap-1 mt-2 bike-size-buttons"
              role="group"
              aria-label="Frame size"
            >
              <button
                v-for="opt in sizeOptions"
                :key="opt.id"
                type="button"
                class="btn btn-sm bike-size-btn"
                :class="isSizeActive(opt.id) ? 'bike-size-btn--selected' : ''"
                :aria-pressed="isSizeActive(opt.id)"
                @click="selectSize(opt.id)"
              >
                {{ opt.frame_size ?? '—' }}
              </button>
            </div>
            <p v-if="hasMultipleSizes" class="small text-secondary mt-2 mb-0">
              Tap a size to update geometry below.
            </p>
          </div>
          <div class="row g-2 mt-3">
            <div v-for="row in specs" :key="row.label" class="col-6">
              <div class="border p-2 h-100">
                <div class="small text-secondary">{{ row.label }}</div>
                <div class="fw-medium">{{ row.value }}</div>
              </div>
            </div>
          </div>
          <div v-if="offers.length" class="mt-4">
            <h2 class="h6 mb-2">Where to buy</h2>
            <ShopLinks :offers="offers" />
          </div>
          <p v-if="bike.data_note" class="small text-secondary mt-3 mb-1">Note: {{ bike.data_note }}</p>
          <p class="small text-secondary mt-2 mb-0">
            N/A means the manufacturer does not publish this value.
            <template v-if="safeSourceUrl">
              Geometry source:
              <a :href="safeSourceUrl" target="_blank" rel="noopener nofollow">{{ sourceHost }}</a><template v-if="checkedOn">,
                checked {{ checkedOn }}</template>.
            </template>
            Brands sometimes change geometry between model years, so check the brand's own chart before you buy.
          </p>
        </div>
      </div>
      <section v-if="variants.length > 1" class="mt-5">
        <h2 class="h5">{{ title }} geometry, all sizes</h2>
        <div class="table-responsive">
          <table class="table table-sm small align-middle">
            <thead>
              <tr>
                <th scope="col">Size</th>
                <th scope="col" class="text-end">Stack (mm)</th>
                <th scope="col" class="text-end">Reach (mm)</th>
                <th scope="col" class="text-end">Head angle (°)</th>
                <th scope="col" class="text-end">Seat angle (°)</th>
                <th scope="col" class="text-end">Wheelbase (mm)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="v in variants" :key="v.id" :class="{ 'table-active': isSizeActive(v.id) }">
                <th scope="row"><router-link :to="bikePath(v)">{{ v.frame_size ?? '—' }}</router-link></th>
                <td class="text-end">{{ v.stack_mm ?? NA }}</td>
                <td class="text-end">{{ v.reach_mm ?? NA }}</td>
                <td class="text-end">{{ v.head_tube_angle ?? NA }}</td>
                <td class="text-end">{{ v.seat_tube_angle ?? NA }}</td>
                <td class="text-end">{{ v.wheelbase_mm ?? NA }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="small text-secondary mb-0">
          Not sure which size? <router-link to="/ranking">Find my size</router-link> compares your body with every size.
        </p>
      </section>
    </article>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { bikePath, setPageMeta } from '@/utils/seo'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import ShopLinks from '@/components/ShopLinks.vue'

const route = useRoute()
const router = useRouter()
const bike = ref(null)
const variants = ref([])
/** Shop links are per brand + model, so they stay the same when the size changes. */
const offers = ref([])
const sizeOptions = ref([])
const loading = ref(true)
const error = ref('')
/** Avoid full-page "Loading…" when switching size in-place (router.replace). */
const skipLoadingOnce = ref(false)

const hasMultipleSizes = computed(() => sizeOptions.value.length > 1)

function isSizeActive(optId) {
  return String(bike.value?.id) === String(optId)
}

const title = computed(() => (bike.value ? `${bike.value.brand} ${bike.value.model}` : ''))

const NA = 'N/A'

const specs = computed(() => {
  if (!bike.value) return []
  const b = bike.value
  const rows = [
    { label: 'Stack (mm)', value: b.stack_mm ?? NA },
    { label: 'Reach (mm)', value: b.reach_mm ?? NA },
    { label: 'Head angle (°)', value: b.head_tube_angle ?? NA },
    { label: 'Seat angle (°)', value: b.seat_tube_angle ?? NA },
    { label: 'Chainstay (mm)', value: b.chainstay_length_mm ?? NA },
    { label: 'Wheelbase (mm)', value: b.wheelbase_mm ?? NA },
    { label: 'Front centre (mm)', value: b.front_center_mm ?? NA },
    { label: 'BB drop (mm)', value: b.bb_drop_mm ?? NA },
    { label: 'Trail (mm)', value: b.trail_mm ?? NA },
    { label: 'Fork offset (mm)', value: b.fork_offset_mm ?? NA },
  ]
  if (b.wheel_size) rows.push({ label: 'Wheel size', value: b.wheel_size })
  return rows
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
  return Number.isNaN(date.getTime()) ? '' : date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
})

const sourceHost = computed(() => {
  try {
    return new URL(safeSourceUrl.value).hostname.replace(/^www\./, '')
  } catch {
    return 'link'
  }
})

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

function applyBikePayload(data) {
  const { variants: vApi, size_options: _so, offers: offersApi, ...rest } = data
  bike.value = rest
  offers.value = Array.isArray(offersApi) ? offersApi : []
  let list = Array.isArray(vApi) && vApi.length ? [...vApi] : []
  return list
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
    sizeOptions.value = []
    error.value = e.response?.data?.error || 'Not found'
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

// Readable URL, title and description once the bike is known. Every size of a model points
// search engines at the model's first size, so the model is listed once.
watch([bike, sizeOptions], ([b]) => {
  if (!b) return
  const path = bikePath(b)
  if (route.path !== path) router.replace({ path, query: route.query, hash: route.hash })
  const first = sizeOptions.value[0]
  const canonical = first && first.id !== b.id ? bikePath({ ...b, id: first.id, frame_size: first.frame_size }) : path
  const sizes = sizeOptions.value.map((s) => s.frame_size).filter(Boolean)
  setPageMeta({
    title: `${b.brand} ${b.model} geometry${b.frame_size ? ', size ' + b.frame_size : ''}`,
    description: `${b.brand} ${b.model}${b.year ? ' (' + b.year + ')' : ''} geometry: stack, reach and angles${
      sizes.length > 1 ? ' for sizes ' + sizes.join(', ') : ''
    }. Check which size fits you.`,
    path: canonical,
  })
})
</script>

<style scoped>
.detail-thumb-frame {
  position: absolute;
  inset: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 12px;
  box-sizing: border-box;
  overflow: hidden;
  background: #fff;
}
.detail-hero-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  object-position: center;
  display: block;
}
.bike-size-row {
  position: relative;
  z-index: 2;
}
/* Global main.css sets .btn { background: transparent } — override so selected size is clearly black */
.bike-size-btn {
  min-width: 2.75rem;
}
.bike-size-btn--selected {
  background: #000 !important;
  color: #fff !important;
  border-color: #000 !important;
}
.bike-size-btn--selected:hover {
  background: #1a1a1a !important;
  color: #fff !important;
  border-color: #1a1a1a !important;
}
</style>
