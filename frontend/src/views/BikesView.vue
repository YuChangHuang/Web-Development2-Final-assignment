<template>
  <div>
    <h1 class="h2 mb-2">Bike catalogue</h1>
    <p class="text-secondary small mb-4">
      Road, gravel and mountain bikes with real manufacturer geometry for every frame size. Use search or category to narrow the list — results update as you type.
    </p>

    <div class="row g-2 align-items-end mb-4">
      <div class="col-md-8">
        <label class="form-label small text-secondary mb-1">Search</label>
        <input
          v-model="catalog.search"
          type="search"
          autocomplete="off"
          placeholder="Brand or model"
          class="form-control"
          @input="onSearchInput"
        />
      </div>
      <div class="col-md-4">
        <label class="form-label small text-secondary mb-1">Category</label>
        <select v-model="catalog.category" class="form-select" @change="onCategoryChange">
          <option value="">All</option>
          <option value="race">Race</option>
          <option value="aero">Aero</option>
          <option value="endurance">Endurance</option>
          <option value="gravel">Gravel</option>
          <option value="mtb">Mountain bike</option>
        </select>
      </div>
    </div>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <p v-else-if="loading" class="text-secondary">Loading…</p>
    <template v-else>
      <p v-if="items.length === 0" class="text-secondary py-4">No bikes match.</p>
      <div v-else class="row g-4">
        <div v-for="b in items" :key="b.id" class="col-sm-6 col-lg-4 min-w-0">
          <div class="card bike-card h-100 overflow-hidden">
            <div class="ratio ratio-4x3 bg-white border-bottom overflow-hidden">
              <div v-if="b.image_url" class="catalog-thumb-frame">
                <img :src="b.image_url" :alt="b.brand + ' ' + b.model" class="catalog-thumb" />
              </div>
            </div>
            <div class="card-body d-flex flex-column">
              <p class="small text-uppercase text-secondary mb-1">{{ b.category }}</p>
              <h2 class="h5 card-title">{{ b.brand }} {{ b.model }}</h2>
              <p class="card-text small text-secondary">{{ catalogIntroLine(b.category) }}</p>
              <router-link :to="bikePath(b)" class="catalog-detail-link mt-auto small fw-medium">View details →</router-link>
            </div>
          </div>
        </div>
      </div>
    </template>

    <div
      v-if="meta && meta.total > 0 && meta.total_pages > 1"
      class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 small text-secondary"
    >
      <span>Page {{ meta.page }} / {{ meta.total_pages }} — {{ meta.total }} bikes</span>
      <div>
        <button type="button" class="btn btn-outline-dark btn-sm me-2" :disabled="meta.page <= 1" @click="pagePrev">
          Previous
        </button>
        <button
          type="button"
          class="btn btn-outline-dark btn-sm"
          :disabled="meta.page >= meta.total_pages"
          @click="pageNext"
        >
          Next
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { bikePath } from '@/utils/seo'
import { onMounted, ref } from 'vue'
import api from '@/api/client'
import { useCatalogStore } from '@/stores/catalog'

const catalog = useCatalogStore()
const items = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')

let searchDebounce = null

function catalogIntroLine(category) {
  const c = (category || 'road').toLowerCase()
  const lines = {
    race: 'Lightweight race geometry tuned for speed and response.',
    aero: 'Sleek aero profile built to cut drag and hold speed.',
    endurance: 'Stable, comfortable geometry for long days in the saddle.',
    road: 'Versatile road platform for training and everyday miles.',
    gravel: 'Wide tyre clearance and relaxed handling for mixed surfaces.',
    mtb: 'Full-suspension trail geometry for climbing and descending off-road.',
  }
  return lines[c] ?? lines.road
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.get('/api/bikes', {
      params: {
        search: catalog.search.trim() || undefined,
        category: catalog.category || undefined,
        sort: 'brand',
        order: 'ASC',
        page: catalog.page,
        per_page: 24,
        unique_model: 1,
      },
    })
    items.value = Array.isArray(data.data) ? data.data : []
    meta.value = data.meta ?? null
  } catch (e) {
    const raw = e.response?.data
    const fromJson = typeof raw === 'object' && raw !== null && raw.error
    const htmlErr = typeof raw === 'string' && raw.includes('<')
    error.value = fromJson ? raw.error : htmlErr ? 'Server error — API did not return JSON.' : 'Failed to load bikes'
  } finally {
    loading.value = false
  }
}

function onSearchInput() {
  clearTimeout(searchDebounce)
  searchDebounce = setTimeout(() => {
    catalog.resetPage()
    load()
  }, 320)
}

function onCategoryChange() {
  catalog.resetPage()
  load()
}

function pagePrev() {
  if (catalog.page > 1) {
    catalog.page--
    load()
  }
}
function pageNext() {
  catalog.page++
  load()
}

onMounted(load)
</script>

<style scoped>
/* Full bike visible: contain scales down inside 4:3 (cover was cropping tall/narrow photos) */
.catalog-thumb-frame {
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
.catalog-thumb {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  object-position: center;
  display: block;
}
.catalog-detail-link {
  color: #000 !important;
  text-decoration: none;
}
.catalog-detail-link:hover,
.catalog-detail-link:focus-visible {
  color: #000 !important;
  text-decoration: underline;
}
</style>
