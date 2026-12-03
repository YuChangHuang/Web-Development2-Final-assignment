<template>
  <PageHeader v-if="g" :eyebrow="`Size guide · ${g.category}${g.year ? ' · ' + g.year : ''}`">
    <template #title>
      <span class="sg-brand">{{ g.brand }}</span>
      {{ g.model }} size guide
    </template>
    <template #lead>Which size {{ g.name }} do you need? The best size by rider height, worked out from {{ g.brand }}'s published geometry.</template>
    <template #aside>
      <router-link to="/size-guide" class="sg-back">← All size guides</router-link>
    </template>
  </PageHeader>
  <div>
    <p v-if="loading" class="text-secondary">Loading…</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <article v-else-if="g" class="row g-4 g-lg-5">
      <div class="col-lg-7 min-w-0">
        <span class="rl-eyebrow">Size by height</span>
        <h2 class="sg-h2">Which size for your height</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle sg-table">
            <thead>
              <tr>
                <th scope="col">Rider height</th>
                <th scope="col">Size</th>
                <th scope="col">Fit</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in g.heights" :key="r.height_cm">
                <th scope="row">{{ r.height_cm }} cm</th>
                <td>
                  <strong>{{ r.size ?? '—' }}</strong>
                  <span v-if="r.alternative" class="text-secondary"> or {{ r.alternative }}</span>
                </td>
                <td><FitVerdict :verdict="r.verdict" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="small text-secondary">
          Assumes average body proportions: {{ g.assumptions.toLowerCase() }} Long legs, a short torso or low flexibility
          can move you a size. <router-link to="/methodology">How we work this out</router-link>.
        </p>

        <span class="rl-eyebrow mt-4 d-block">Sizes</span>
        <h2 class="sg-h2">{{ g.name }} geometry by size</h2>
        <div class="table-responsive">
          <table class="table table-sm small align-middle sg-table">
            <thead>
              <tr>
                <th scope="col">Size</th>
                <th scope="col">Rider height</th>
                <th scope="col" class="text-end">Stack (mm)</th>
                <th scope="col" class="text-end">Reach (mm)</th>
                <th scope="col" class="text-end">Head angle (°)</th>
                <th scope="col" class="text-end">Seat angle (°)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in g.sizes" :key="s.id" :class="{ 'sg-row--yours': yourSizeId === s.id }">
                <th scope="row">
                  <router-link :to="bikePath({ id: s.id, brand: g.brand, model: g.model, frame_size: s.frame_size })">{{ s.frame_size }}</router-link>
                  <span v-if="yourSizeId === s.id" class="sg-yours">Your size</span>
                </th>
                <td>{{ s.height_from_cm ? `${s.height_from_cm}–${s.height_to_cm} cm` : '—' }}</td>
                <td class="text-end">{{ s.stack_mm ?? 'N/A' }}</td>
                <td class="text-end">{{ s.reach_mm ?? 'N/A' }}</td>
                <td class="text-end">{{ s.head_tube_angle ?? 'N/A' }}</td>
                <td class="text-end">{{ s.seat_tube_angle ?? 'N/A' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
        <p v-if="sourceHost" class="small text-secondary">
          Geometry source: <a :href="g.source_url" target="_blank" rel="noopener nofollow">{{ sourceHost }}</a><template v-if="g.checked_on">, checked {{ g.checked_on }}</template>.
        </p>

        <section class="mt-5">
          <span class="rl-eyebrow">Questions</span>
          <h2 class="sg-h2">{{ g.name }} sizing questions</h2>
          <details v-for="f in g.faq" :key="f.q" class="sg-faq" open>
            <summary>{{ f.q }}</summary>
            <p class="mb-0">{{ f.a }}</p>
          </details>
        </section>
      </div>

      <aside class="col-lg-5">
        <div class="sg-side">
          <img v-if="g.image_url" :src="g.image_url" :alt="g.name" class="sg-img" :class="{ 'sg-img--xray': g.image_url.includes('/illustrations/') }" loading="lazy" />
          <h2 class="bd-label mt-3">Your exact size</h2>
          <p v-if="yourSize" class="mb-2">
            With your measurements: <strong class="sg-your-size">{{ yourSize }}</strong>
          </p>
          <p class="small text-secondary">
            The table uses average proportions. Enter your own height and inseam for your size of this bike and every other.
          </p>
          <router-link :to="g.bike_path" class="btn btn-accent w-100 mb-2">Check my size of the {{ g.model }}</router-link>
          <router-link to="/ranking" class="btn btn-outline-dark w-100">Compare all {{ g.discipline === 'mtb' ? 'mountain' : g.discipline }} bikes</router-link>
          <div v-if="g.offers?.length" class="mt-4">
            <h2 class="bd-label mb-2">Where to buy</h2>
            <ShopLinks :offers="g.offers" source="guide" />
          </div>
          <div v-if="g.compare_with?.length" class="mt-4">
            <h2 class="bd-label mb-2">Compare the {{ g.model }} with</h2>
            <ul class="sg-links">
              <li v-for="c in g.compare_with" :key="c.pair">
                <router-link :to="`/compare/${c.pair}`">{{ c.name }}</router-link>
              </li>
            </ul>
          </div>
        </div>
      </aside>
    </article>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api/client'
import PageHeader from '@/components/PageHeader.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import ShopLinks from '@/components/ShopLinks.vue'
import { bikePath, setPageMeta } from '@/utils/seo'
import { useAuthStore } from '@/stores/auth'
import { loadGuestMeasurements, measurementParams } from '@/utils/measurements'

const route = useRoute()
const auth = useAuthStore()
const g = ref(null)
const loading = ref(true)
const error = ref('')
const yourSize = ref('')
const yourSizeId = ref(null)

const sourceHost = computed(() => {
  try {
    return /^https?:\/\//.test(g.value?.source_url ?? '') ? new URL(g.value.source_url).hostname.replace(/^www\./, '') : ''
  } catch {
    return ''
  }
})

async function loadYourSize(bikeId) {
  const local = loadGuestMeasurements()
  if (!auth.user && !local) return
  try {
    const { data } = auth.user
      ? await api.get(`/api/fit/bike/${bikeId}`).catch((e) => {
          if (e.response?.status === 404 && local) return api.post(`/api/fit/bike/${bikeId}`, measurementParams(local))
          throw e
        })
      : await api.post(`/api/fit/bike/${bikeId}`, measurementParams(local))
    yourSize.value = data.data?.best_size ?? ''
    yourSizeId.value = data.data?.best_id ?? null
  } catch {
    /* the table still helps */
  }
}

async function load() {
  loading.value = true
  error.value = ''
  yourSize.value = ''
  yourSizeId.value = null
  try {
    const { data } = await api.get(`/api/size-guides/${encodeURIComponent(route.params.slug)}`)
    g.value = data.data
    setPageMeta({
      title: `${g.value.name} size guide: which size for your height?`,
      description: `${g.value.name} size chart by height, worked out from the brand's geometry. Check your exact size free.`,
      path: `/size-guide/${g.value.slug}`,
    })
    loadYourSize(g.value.bike_id)
  } catch (e) {
    g.value = null
    error.value = e.response?.status === 404 ? 'We have no size guide for this bike.' : 'Could not load the size guide.'
  } finally {
    loading.value = false
  }
}

watch(() => route.params.slug, load, { immediate: true })
</script>

<style scoped>
.sg-brand {
  display: block;
  font-size: 0.36em;
  font-style: normal;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--rl-on-dark-muted);
  margin-bottom: 0.18em;
}
.sg-back {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #fff;
  text-decoration: none;
  border-bottom: 1px solid var(--rl-accent);
  padding-bottom: 4px;
}
.sg-h2 {
  margin: 6px 0 14px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(26px, 3vw, 36px);
  line-height: 0.95;
}
.sg-table th:first-child {
  position: sticky;
  left: 0;
  background: #fff;
  white-space: nowrap;
}
.sg-row--yours > * {
  background: color-mix(in srgb, var(--rl-accent) 22%, #fff) !important;
}
.sg-yours {
  margin-left: 6px;
  font-family: var(--rl-font-mono);
  font-size: 10px;
  text-transform: uppercase;
  background: var(--rl-accent);
  padding: 1px 6px;
}
.sg-side {
  position: sticky;
  top: 24px;
}
.sg-img {
  width: 100%;
  aspect-ratio: 4 / 3;
  object-fit: contain;
  background: var(--rl-mist);
  padding: 16px;
  mix-blend-mode: multiply;
}
.sg-img--xray {
  background: #03070b;
  padding: 0;
  object-fit: cover;
  mix-blend-mode: normal;
}
.sg-your-size {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-size: 28px;
}
.sg-faq {
  border-top: 1px solid var(--rl-line);
  padding: 12px 0;
}
.sg-faq summary {
  font-weight: 600;
  cursor: pointer;
}
.sg-faq p {
  margin-top: 8px;
  color: var(--rl-muted);
}
.sg-links {
  list-style: none;
  padding: 0;
  margin: 0;
}
.sg-links li {
  border-bottom: 1px solid var(--rl-line);
  padding: 8px 0;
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
</style>
