<template>
  <PageHeader v-if="g" :eyebrow="`${t('sg.guide')} · ${te('common.category.' + g.category) ? t('common.category.' + g.category) : g.category}${g.year ? ' · ' + g.year : ''}`">
    <template #title>
      <span class="sg-brand">{{ g.brand }}</span>
      {{ t('sg.modelGuide', { model: g.model }) }}
    </template>
    <template #lead>{{ t('sg.lead', { name: g.name, brand: g.brand }) }}</template>
    <template #aside>
      <router-link to="/size-guide" class="sg-back">{{ t('sg.back') }}</router-link>
    </template>
  </PageHeader>
  <div>
    <p v-if="loading" class="text-secondary">{{ t('common.loading') }}</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <article v-else-if="g" class="row g-4 g-lg-5">
      <div class="col-lg-7 min-w-0">
        <span class="rl-eyebrow">{{ t('sg.byHeight') }}</span>
        <h2 class="sg-h2">{{ t('sg.forHeight') }}</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle sg-table">
            <thead>
              <tr>
                <th scope="col">{{ t('sg.riderHeight') }}</th>
                <th scope="col">{{ t('geo.size') }}</th>
                <th scope="col">{{ t('rep.fit') }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in g.heights" :key="r.height_cm">
                <th scope="row">{{ r.height_cm }} cm</th>
                <td>
                  <strong>{{ r.size ?? '—' }}</strong>
                  <span v-if="r.alternative" class="text-secondary"> {{ t('sg.or', { size: r.alternative }) }}</span>
                </td>
                <td><FitVerdict :verdict="r.verdict" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="small text-secondary">
          {{ t('sg.assumes', { a: $srv(g.assumptions) }) }} <router-link to="/methodology">{{ t('fit.howWeWork') }}</router-link>.
        </p>

        <span class="rl-eyebrow mt-4 d-block">{{ t('sg.sizesTitle') }}</span>
        <h2 class="sg-h2">{{ t('sg.geoBySize', { name: g.name }) }}</h2>
        <div class="table-responsive">
          <table class="table table-sm small align-middle sg-table">
            <thead>
              <tr>
                <th scope="col">{{ t('geo.size') }}</th>
                <th scope="col">{{ t('sg.riderHeight') }}</th>
                <th scope="col" class="text-end">{{ t('geo.stack') }} (mm)</th>
                <th scope="col" class="text-end">{{ t('geo.reach') }} (mm)</th>
                <th scope="col" class="text-end">{{ t('geo.rows.head_tube_angle.label') }} (°)</th>
                <th scope="col" class="text-end">{{ t('geo.rows.seat_tube_angle.label') }} (°)</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in g.sizes" :key="s.id" :class="{ 'sg-row--yours': yourSizeId === s.id }">
                <th scope="row">
                  <router-link :to="bikePath({ id: s.id, brand: g.brand, model: g.model, frame_size: s.frame_size })">{{ s.frame_size }}</router-link>
                  <span v-if="yourSizeId === s.id" class="sg-yours">{{ t('bike.yourSize') }}</span>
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
          {{ t('bike.source') }} <a :href="g.source_url" target="_blank" rel="noopener nofollow">{{ sourceHost }}</a><template v-if="g.checked_on">, {{ t('bike.checked', { date: g.checked_on }) }}</template>.
        </p>

        <section class="mt-5">
          <span class="rl-eyebrow">{{ t('prem.questions') }}</span>
          <h2 class="sg-h2">{{ t('sg.questions', { name: g.name }) }}</h2>
          <details v-for="f in g.faq" :key="f.q" class="sg-faq" open>
            <summary>{{ $srv(f.q) }}</summary>
            <p class="mb-0">{{ $srv(f.a) }}</p>
          </details>
        </section>
      </div>

      <aside class="col-lg-5">
        <div class="sg-side">
          <img v-if="g.image_url" :src="g.image_url" :alt="g.name" class="sg-img" :class="{ 'sg-img--xray': g.image_url.includes('/illustrations/') }" loading="lazy" />
          <h2 class="bd-label mt-3">{{ t('sg.exact') }}</h2>
          <p v-if="yourSize" class="mb-2">
            {{ t('sg.withYours') }} <strong class="sg-your-size">{{ yourSize }}</strong>
          </p>
          <p class="small text-secondary">
            {{ t('sg.avgNote') }}
          </p>
          <router-link :to="g.bike_path" class="btn btn-accent w-100 mb-2">{{ t('sg.checkMy', { model: g.model }) }}</router-link>
          <router-link to="/ranking" class="btn btn-outline-dark w-100">{{ t('sg.compareAll.' + (g.discipline || 'road')) }}</router-link>
          <div v-if="g.offers?.length" class="mt-4">
            <h2 class="bd-label mb-2">{{ t('bike.whereBuy') }}</h2>
            <ShopLinks :offers="g.offers" source="guide" />
          </div>
          <div v-if="g.compare_with?.length" class="mt-4">
            <h2 class="bd-label mb-2">{{ t('sg.compareWith', { model: g.model }) }}</h2>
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
import { useI18n } from 'vue-i18n'
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/api/client'
import PageHeader from '@/components/PageHeader.vue'
import FitVerdict from '@/components/FitVerdict.vue'
import ShopLinks from '@/components/ShopLinks.vue'
import { bikePath, setPageMeta } from '@/utils/seo'
import { useAuthStore } from '@/stores/auth'
import { loadGuestMeasurements, measurementParams } from '@/utils/measurements'

const { t, te, locale } = useI18n()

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

// Title and description follow the data and the chosen language.
watch([g, locale], ([v]) => {
  if (!v) return
  setPageMeta({
    title: t('sg.metaTitle', { name: v.name }),
    description: t('sg.metaDesc', { name: v.name }),
    path: `/size-guide/${v.slug}`,
  })
})

async function load() {
  loading.value = true
  error.value = ''
  yourSize.value = ''
  yourSizeId.value = null
  try {
    const { data } = await api.get(`/api/size-guides/${encodeURIComponent(route.params.slug)}`)
    g.value = data.data
    loadYourSize(g.value.bike_id)
  } catch (e) {
    g.value = null
    error.value = e.response?.status === 404 ? t('sg.noGuide') : t('sg.loadFailed')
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
