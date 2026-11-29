<template>
  <div>
    <h1 class="h2 mb-2">Bike rankings</h1>
    <p class="text-secondary small mb-4">
      Based on your body measurements.
      <template v-if="metaPremium">
        Expand <strong>Premium detail</strong> under each bike for ideal stack/reach and notes.
      </template>
      <template v-else> Premium adds per-bike advanced detail.</template>
    </p>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <p v-else-if="loading" class="text-secondary">Loading…</p>
    <ol v-else class="list-group list-group-numbered">
      <li v-for="r in rows" :key="r.id" class="list-group-item">
        <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap">
          <span class="me-2">
            <router-link :to="'/bikes/' + r.id" class="text-decoration-none">{{ r.brand }} {{ r.model }}</router-link>
            <span class="small text-secondary ms-1">size {{ r.frame_size ?? 'N/A' }}</span>
          </span>
          <span class="ranking-badge flex-shrink-0">{{ formatScore(r.fit_score) }}</span>
        </div>
        <ShopLinks v-if="r.offers?.length" :offers="r.offers" compact class="mt-2" />

        <details v-if="r.advanced" class="mt-2 pt-2 border-top small ranking-premium-detail">
          <summary class="text-secondary user-select-none">Premium detail — stack / reach vs your ideal</summary>
          <dl class="row mb-0 mt-2 gx-2">
            <dt class="col-sm-4 col-lg-3 mb-1">Ideal stack (mm)</dt>
            <dd class="col-sm-8 col-lg-9 mb-1">{{ formatNum(r.advanced.ideal_stack_mm, 1) }}</dd>
            <dt class="col-sm-4 col-lg-3 mb-1">Ideal reach (mm)</dt>
            <dd class="col-sm-8 col-lg-9 mb-1">{{ formatNum(r.advanced.ideal_reach_mm, 1) }}</dd>
            <dt class="col-sm-4 col-lg-3 mb-1">Stack delta</dt>
            <dd class="col-sm-8 col-lg-9 mb-1">{{ formatNum(r.advanced.stack_delta_mm, 1) }} mm</dd>
            <dt class="col-sm-4 col-lg-3 mb-0">Reach delta</dt>
            <dd class="col-sm-8 col-lg-9 mb-0">{{ formatNum(r.advanced.reach_delta_mm, 1) }} mm</dd>
          </dl>
          <ul v-if="r.advanced.notes?.length" class="mb-0 mt-2 ps-3">
            <li v-for="(note, i) in r.advanced.notes" :key="i">{{ note }}</li>
          </ul>
        </details>
      </li>
    </ol>

    <p v-if="!loading && !error && rows.some((r) => r.offers?.length)" class="small text-secondary mt-3 mb-0">
      The shop buttons are links to retailers. We may earn a commission if you buy through them, at no extra cost to you. Rankings
      are never affected. <router-link to="/affiliate-disclosure">How this works</router-link>.
    </p>

    <p
      v-if="!loading && !error && metaPremium && rows.length && !rows.some((r) => r.advanced)"
      class="small text-warning mt-3 mb-0"
    >
      Premium detail was not included in the response. Try logging out and back in, or check that your account still has
      Premium active.
    </p>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import api from '@/api/client'
import ShopLinks from '@/components/ShopLinks.vue'

const rows = ref([])
const metaPremium = ref(false)
const loading = ref(true)
const error = ref('')

function formatNum(v, decimals) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return decimals === 0 ? String(Math.round(n)) : n.toFixed(decimals)
}

function formatScore(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  if (!Number.isFinite(n)) return '—'
  return (Math.round(n * 100) / 100).toFixed(2)
}

onMounted(async () => {
  try {
    const { data } = await api.get('/api/ranking')
    rows.value = Array.isArray(data.data) ? data.data : []
    metaPremium.value = Boolean(data.meta?.premium ?? data.meta?.advanced_columns)
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not load ranking'
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
summary {
  cursor: pointer;
}
summary::-webkit-details-marker {
  display: none;
}
.ranking-premium-detail summary::before {
  content: '▸ ';
  display: inline-block;
  transition: transform 0.15s ease;
}
.ranking-premium-detail[open] summary::before {
  transform: rotate(90deg);
}
</style>
