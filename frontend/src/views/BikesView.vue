<template>
  <PageHeader
    :eyebrow="meta ? `Catalogue · ${meta.total} models` : 'Catalogue'"
    title="Bike catalogue"
    lead="Road, gravel and mountain bikes with the brands' own geometry for every frame size. Search or pick a category, results update as you type."
  >
    <div class="cat-filter">
      <div class="cat-filter__chips" role="group" aria-label="Category">
        <button
          v-for="c in categories"
          :key="c.value"
          type="button"
          class="cat-chip"
          :class="{ 'cat-chip--on': catalog.category === c.value }"
          :aria-pressed="catalog.category === c.value"
          @click="setCategory(c.value)"
        >
          {{ c.label }}
        </button>
      </div>
      <label class="cat-filter__search">
        <span class="visually-hidden">Search</span>
        <input
          v-model="catalog.search"
          type="search"
          autocomplete="off"
          placeholder="Search brand or model"
          @input="onSearchInput"
        />
      </label>
    </div>
  </PageHeader>

  <div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <p v-else-if="loading" class="text-secondary">Loading…</p>
    <template v-else>
      <p v-if="items.length === 0" class="text-secondary py-4">No bikes match.</p>
      <div v-else class="cat-grid">
        <router-link v-for="(b, i) in items" :key="b.id" :to="bikePath(b)" class="cat-card">
          <div class="cat-card__media" :class="{ 'cat-card__media--xray': isIllustration(b.image_url) }">
            <span class="cat-card__index">{{ String((meta?.page - 1 || 0) * 24 + i + 1).padStart(3, '0') }}</span>
            <img v-if="b.image_url" :src="b.image_url" :alt="b.brand + ' ' + b.model" class="cat-card__img" loading="lazy" />
          </div>
          <div class="cat-card__body">
            <span class="cat-card__tag">{{ catLabel(b.category) }}</span>
            <h2 class="cat-card__title">
              <span class="cat-card__brand">{{ b.brand }}</span>
              {{ b.model }}
            </h2>
            <p class="cat-card__line">{{ catalogIntroLine(b.category) }}</p>
            <dl class="cat-card__geo">
              <div><dt>Stack</dt><dd>{{ b.stack_mm ?? '—' }}</dd></div>
              <div><dt>Reach</dt><dd>{{ b.reach_mm ?? '—' }}</dd></div>
              <div><dt>HTA</dt><dd>{{ b.head_tube_angle ? b.head_tube_angle + '°' : '—' }}</dd></div>
            </dl>
            <span class="cat-card__more">View geometry <span aria-hidden="true">→</span></span>
          </div>
        </router-link>
      </div>
    </template>

    <div
      v-if="meta && meta.total > 0 && meta.total_pages > 1"
      class="cat-pager"
    >
      <span>Page {{ meta.page }} / {{ meta.total_pages }} · {{ meta.total }} bikes</span>
      <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-dark btn-sm" :disabled="meta.page <= 1" @click="pagePrev">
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
    <BikeRequestForm />
  </div>
</template>

<script setup>
import BikeRequestForm from '@/components/BikeRequestForm.vue'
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

const categories = [
  { value: '', label: 'All' },
  { value: 'race', label: 'Race' },
  { value: 'aero', label: 'Aero' },
  { value: 'endurance', label: 'Endurance' },
  { value: 'gravel', label: 'Gravel' },
  { value: 'mtb', label: 'Mountain' },
]

function catLabel(c) {
  return categories.find((x) => x.value === c)?.label ?? c
}

function isIllustration(url) {
  return typeof url === 'string' && url.includes('/illustrations/')
}

function setCategory(v) {
  catalog.category = v
  onCategoryChange()
}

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
.cat-filter {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px 24px;
  padding-top: 20px;
  border-top: 1px solid var(--rl-line-dark);
}
.cat-filter__chips {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.cat-chip {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #fff;
  background: transparent;
  border: 1px solid var(--rl-line-dark);
  padding: 8px 14px;
  min-height: 40px;
  cursor: pointer;
  transition: border-color 0.15s, background 0.15s, color 0.15s;
}
.cat-chip:hover {
  border-color: #fff;
}
.cat-chip--on {
  background: var(--rl-accent);
  border-color: var(--rl-accent);
  color: var(--rl-ink);
}
.cat-filter__search {
  flex: 0 1 340px;
  min-width: 220px;
}
.cat-filter__search input {
  width: 100%;
  min-height: 44px;
  background: var(--rl-night-2);
  border: 1px solid var(--rl-line-dark);
  color: #fff;
  padding: 10px 14px;
  font-size: 15px;
}
.cat-filter__search input::placeholder {
  color: #8d908b;
}
.cat-filter__search input:focus {
  outline: none;
  border-color: var(--rl-accent);
}

.cat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 1px;
  background: var(--rl-line);
  border: 1px solid var(--rl-line);
}
.cat-card {
  display: flex;
  flex-direction: column;
  background: var(--rl-paper);
  color: var(--rl-ink);
  text-decoration: none;
  min-width: 0;
}
.cat-card__media {
  position: relative;
  aspect-ratio: 4 / 3;
  background: var(--rl-mist);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 28px 20px 16px;
  overflow: hidden;
}
.cat-card__media--xray {
  padding: 0;
  background: #03070b;
}
.cat-card__media--xray .cat-card__img {
  width: 100%;
  height: 100%;
  max-width: none;
  object-fit: cover;
  mix-blend-mode: normal;
}
.cat-card__media--xray .cat-card__index {
  display: none;
}
.cat-card__img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  mix-blend-mode: multiply;
  transition: transform 0.35s ease;
}
.cat-card:hover .cat-card__img {
  transform: scale(1.04);
}
.cat-card__index {
  position: absolute;
  top: 12px;
  left: 14px;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.1em;
  color: var(--rl-muted-2);
}
.cat-card__body {
  display: flex;
  flex-direction: column;
  flex: 1;
  padding: 20px 20px 22px;
  border-top: 1px solid var(--rl-line);
}
.cat-card__tag {
  align-self: flex-start;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  background: var(--rl-ink);
  color: var(--rl-accent);
  padding: 3px 8px;
}
.cat-card__title {
  margin: 12px 0 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: 30px;
  line-height: 0.95;
}
.cat-card__brand {
  display: block;
  font-size: 16px;
  font-style: normal;
  font-weight: 700;
  letter-spacing: 0.06em;
  color: var(--rl-muted-2);
}
.cat-card__line {
  margin: 10px 0 16px;
  font-size: 14px;
  color: var(--rl-muted-2);
}
.cat-card__geo {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  margin: auto 0 0;
  border-top: 1px solid var(--rl-line);
  border-bottom: 1px solid var(--rl-line);
}
.cat-card__geo div {
  padding: 10px 0 9px;
}
.cat-card__geo div + div {
  padding-left: 12px;
  border-left: 1px solid var(--rl-line);
}
.cat-card__geo dt {
  font-family: var(--rl-font-mono);
  font-size: 10px;
  font-weight: 400;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.cat-card__geo dd {
  margin: 2px 0 0;
  font-family: var(--rl-font-mono);
  font-size: 16px;
  font-weight: 700;
}
.cat-card__more {
  margin-top: 14px;
  font-size: 14px;
  font-weight: 600;
}
.cat-card:hover .cat-card__more,
.cat-card:focus-visible .cat-card__more {
  text-decoration: underline;
  text-underline-offset: 3px;
}
.cat-pager {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-top: 28px;
  font-family: var(--rl-font-mono);
  font-size: 13px;
  color: var(--rl-muted-2);
}
</style>
