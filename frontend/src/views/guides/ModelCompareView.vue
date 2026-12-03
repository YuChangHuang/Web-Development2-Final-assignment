<template>
  <PageHeader v-if="c" eyebrow="Geometry compared" :title="`${c.a.name} vs ${c.b.name}`">
    <template #lead>{{ c.summary.join(' ') }}</template>
    <template #aside>
      <router-link to="/size-guide" class="mc-back">← Size guides</router-link>
    </template>
  </PageHeader>
  <div>
    <p v-if="loading" class="text-secondary">Loading…</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <article v-else-if="c">
      <section class="mb-5">
        <span class="rl-eyebrow">Overlay</span>
        <h2 class="mc-h2">The two frames on top of each other</h2>
        <p class="small text-secondary">The size each would fit a 178 cm rider, lined up at the bottom bracket.</p>
        <GeometryOverlay :bikes="overlayBikes" />
      </section>

      <section class="mb-5">
        <span class="rl-eyebrow">By height</span>
        <h2 class="mc-h2">Which size of each</h2>
        <div class="table-responsive">
          <table class="table table-sm align-middle mc-table">
            <thead>
              <tr>
                <th scope="col">Rider height</th>
                <th scope="col">{{ c.a.name }}</th>
                <th scope="col">{{ c.b.name }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="r in c.heights" :key="r.height_cm">
                <th scope="row">{{ r.height_cm }} cm</th>
                <td><strong>{{ r.a.size ?? '—' }}</strong> <FitVerdict :verdict="r.a.verdict" class="ms-1" /></td>
                <td><strong>{{ r.b.size ?? '—' }}</strong> <FitVerdict :verdict="r.b.verdict" class="ms-1" /></td>
              </tr>
            </tbody>
          </table>
        </div>
        <p class="small text-secondary">
          Assumes average body proportions: {{ c.assumptions.toLowerCase() }}
          <router-link :to="{ path: '/compare', query: { ids: c.compare_ids.join(',') } }">See how both fit you</router-link>.
        </p>
      </section>

      <section class="row g-4">
        <div v-for="side in [c.a, c.b]" :key="side.slug" class="col-lg-6 min-w-0">
          <h3 class="mc-h3">{{ side.name }}</h3>
          <div class="table-responsive">
            <table class="table table-sm small align-middle mc-table">
              <thead>
                <tr>
                  <th scope="col">Size</th>
                  <th scope="col" class="text-end">Stack</th>
                  <th scope="col" class="text-end">Reach</th>
                  <th scope="col" class="text-end">Head °</th>
                  <th scope="col" class="text-end">Seat °</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="s in side.sizes" :key="s.id">
                  <th scope="row">{{ s.frame_size }}</th>
                  <td class="text-end">{{ s.stack_mm ?? 'N/A' }}</td>
                  <td class="text-end">{{ s.reach_mm ?? 'N/A' }}</td>
                  <td class="text-end">{{ s.head_tube_angle ?? 'N/A' }}</td>
                  <td class="text-end">{{ s.seat_tube_angle ?? 'N/A' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
          <p class="small">
            <router-link :to="`/size-guide/${side.slug}`">{{ side.name }} size guide</router-link>
          </p>
        </div>
      </section>
    </article>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import FitVerdict from '@/components/FitVerdict.vue'
import GeometryOverlay from '@/components/GeometryOverlay.vue'
import { setPageMeta } from '@/utils/seo'

const route = useRoute()
const router = useRouter()
const c = ref(null)
const loading = ref(true)
const error = ref('')

const overlayBikes = computed(() => {
  if (!c.value) return []
  const [idA, idB] = c.value.compare_ids
  const find = (side, id) => side.sizes.find((s) => s.id === id)
  return [
    { label: `${c.value.a.name} ${find(c.value.a, idA)?.frame_size ?? ''}`, ...find(c.value.a, idA) },
    { label: `${c.value.b.name} ${find(c.value.b, idB)?.frame_size ?? ''}`, ...find(c.value.b, idB) },
  ].filter((b) => b.stack_mm && b.reach_mm)
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get(`/api/model-compare/${encodeURIComponent(route.params.pair)}`)
    if (data.data?.redirect) {
      router.replace(`/compare/${data.data.redirect}`)
      return
    }
    c.value = data.data
    setPageMeta({
      title: `${c.value.a.name} vs ${c.value.b.name}: geometry and sizing compared`,
      description: `${c.value.a.name} vs ${c.value.b.name} geometry: stack, reach and which size of each fits your height.`,
      path: `/compare/${c.value.pair}`,
    })
  } catch (e) {
    c.value = null
    error.value = e.response?.status === 404 ? 'We cannot compare these two bikes.' : 'Could not load the comparison.'
  } finally {
    loading.value = false
  }
}

watch(() => route.params.pair, load, { immediate: true })
</script>

<style scoped>
.mc-back {
  font-family: var(--rl-font-mono);
  font-size: 13px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #fff;
  text-decoration: none;
  border-bottom: 1px solid var(--rl-accent);
  padding-bottom: 4px;
}
.mc-h2 {
  margin: 6px 0 14px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(26px, 3vw, 36px);
  line-height: 0.95;
}
.mc-h3 {
  font-family: var(--rl-font-display);
  font-weight: 800;
  text-transform: uppercase;
  font-size: 22px;
}
.mc-table th:first-child {
  position: sticky;
  left: 0;
  background: #fff;
  white-space: nowrap;
}
</style>
