<template>
  <PageHeader
    :eyebrow="meta ? `Catalogue · ${meta.total} models` : 'Catalogue'"
    title="Bike catalogue"
    lead="Road, gravel and mountain bikes with the brands' own geometry for every frame size. Filter by type, brand and model year, or search, results update as you go."
  >
    <div class="cat-filter">
      <div class="cat-filter__chips" role="group" aria-label="Type">
        <button
          v-for="c in categories"
          :key="c.value"
          type="button"
          class="cat-chip"
          :class="{ 'cat-chip--on': catalog.category === c.value }"
          :aria-pressed="catalog.category === c.value"
          :disabled="c.value !== '' && catalog.category !== c.value && categoryCount(c.value) === 0"
          @click="setCategory(c.value)"
        >
          {{ c.label }}<span v-if="c.value && facets" class="cat-chip__n">{{ categoryCount(c.value) }}</span>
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

    <div class="cat-refine">
      <div ref="brandBox" class="cat-drop" @keydown.esc="brandOpen = false">
        <button
          type="button"
          class="cat-select cat-drop__btn"
          :class="{ 'cat-select--on': catalog.brands.length }"
          :aria-expanded="brandOpen"
          aria-controls="cat-brand-panel"
          @click="brandOpen = !brandOpen"
        >
          <span class="cat-select__label">Brand</span>
          <span class="cat-select__value">{{ brandSummary }}</span>
          <span class="cat-select__caret" aria-hidden="true">▾</span>
        </button>
        <div v-if="brandOpen" id="cat-brand-panel" class="cat-drop__panel" role="group" aria-label="Brands">
          <label
            v-for="b in brandOptions"
            :key="b.value"
            class="cat-check"
            :class="{ 'cat-check--off': b.count === 0 && !catalog.brands.includes(b.value) }"
          >
            <input
              type="checkbox"
              :value="b.value"
              :checked="catalog.brands.includes(b.value)"
              :disabled="b.count === 0 && !catalog.brands.includes(b.value)"
              @change="toggleBrand(b.value)"
            />
            <span class="cat-check__name">{{ b.value }}</span>
            <span class="cat-check__n">{{ b.count }}</span>
          </label>
          <div class="cat-drop__foot">
            <button type="button" class="cat-link" :disabled="!catalog.brands.length" @click="setBrands([])">Any brand</button>
            <button type="button" class="cat-link" @click="brandOpen = false">Done</button>
          </div>
        </div>
      </div>

      <label class="cat-select" :class="{ 'cat-select--on': catalog.year }">
        <span class="cat-select__label">Year</span>
        <select v-model="catalog.year" @change="refresh">
          <option value="">Any</option>
          <option v-for="y in yearOptions" :key="y.value" :value="String(y.value)" :disabled="y.count === 0">
            {{ y.value }} ({{ y.count }})
          </option>
        </select>
      </label>

      <label class="cat-select">
        <span class="cat-select__label">Sort</span>
        <select v-model="catalog.sort" @change="refresh">
          <option value="brand">Brand A–Z</option>
          <option value="newest">Newest first</option>
        </select>
      </label>

      <div v-if="activeFilters.length" class="cat-active">
        <button v-for="f in activeFilters" :key="f.key" type="button" class="cat-pill" @click="f.remove()">
          {{ f.label }} <span aria-hidden="true">✕</span><span class="visually-hidden">Remove filter</span>
        </button>
        <button type="button" class="cat-link" @click="clearAll">Clear all</button>
      </div>
    </div>
  </PageHeader>

  <div ref="catTop" class="cat-list">
    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <p v-else-if="loading" class="text-secondary">Loading…</p>
    <template v-else>
      <div v-if="items.length === 0" class="cat-empty">
        <p>No bikes match these filters.</p>
        <button v-if="catalog.activeCount" type="button" class="btn btn-outline-dark btn-sm" @click="clearAll">Clear filters</button>
      </div>
      <div v-else class="cat-grid">
        <div v-for="(b, i) in items" :key="b.id" class="cat-cell">
        <router-link :to="bikePath(b)" class="cat-card">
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
        <CompareButton :bike="b" class="cat-cell__cmp" />
        </div>
      </div>
    </template>

    <nav
      v-if="meta && meta.total > 0 && meta.total_pages > 1"
      class="cat-pager"
      aria-label="Catalogue pages"
    >
      <span class="cat-pager__info">Page {{ meta.page }} / {{ meta.total_pages }} · {{ meta.total }} bikes</span>
      <div class="cat-pager__controls">
        <button type="button" class="cat-pager__step" :disabled="meta.page <= 1" @click="goToPage(meta.page - 1)">
          <span aria-hidden="true">←</span><span class="cat-pager__label">Previous</span>
        </button>
        <ol class="cat-pager__pages">
          <li v-for="(p, i) in pageList" :key="p === '…' ? 'gap' + i : p">
            <span v-if="p === '…'" class="cat-pager__gap" aria-hidden="true">…</span>
            <button
              v-else
              type="button"
              class="cat-pager__num"
              :class="{ 'is-current': p === meta.page }"
              :aria-current="p === meta.page ? 'page' : undefined"
              :aria-label="'Page ' + p"
              @click="goToPage(p)"
            >
              {{ p }}
            </button>
          </li>
        </ol>
        <button
          type="button"
          class="cat-pager__step"
          :disabled="meta.page >= meta.total_pages"
          @click="goToPage(meta.page + 1)"
        >
          <span class="cat-pager__label">Next</span><span aria-hidden="true">→</span>
        </button>
      </div>
    </nav>
    <BikeRequestForm />
  </div>
</template>

<script setup>
import BikeRequestForm from '@/components/BikeRequestForm.vue'
import CompareButton from '@/components/CompareButton.vue'
import { bikePath } from '@/utils/seo'
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import { useCatalogStore } from '@/stores/catalog'

const catalog = useCatalogStore()
const route = useRoute()
const router = useRouter()
const items = ref([])
const meta = ref(null)
const facets = ref(null)
const loading = ref(true)
const error = ref('')
const brandOpen = ref(false)
const brandBox = ref(null)

let searchDebounce = null
let loadSeq = 0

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

function categoryCount(v) {
  return facets.value?.categories?.find((x) => x.value === v)?.count ?? 0
}

/** Every brand stays in the list (with 0 when other filters rule it out), so the list doesn't jump around. */
const allBrands = ref([])
const brandOptions = computed(() => {
  const counts = new Map((facets.value?.brands ?? []).map((b) => [b.value, b.count]))
  const names = new Set([...allBrands.value, ...counts.keys(), ...catalog.brands])
  return [...names].sort((a, b) => a.localeCompare(b)).map((value) => ({ value, count: counts.get(value) ?? 0 }))
})

const yearOptions = computed(() => {
  const list = [...(facets.value?.years ?? [])]
  if (catalog.year && !list.some((y) => String(y.value) === catalog.year)) list.push({ value: Number(catalog.year), count: 0 })
  return list.sort((a, b) => b.value - a.value)
})

const brandSummary = computed(() => {
  const b = catalog.brands
  if (!b.length) return 'All'
  if (b.length <= 2) return b.join(', ')
  return `${b[0]} +${b.length - 1}`
})

const activeFilters = computed(() => {
  const out = []
  if (catalog.category) out.push({ key: 'c', label: catLabel(catalog.category), remove: () => setCategory('') })
  for (const b of catalog.brands) out.push({ key: 'b' + b, label: b, remove: () => toggleBrand(b) })
  if (catalog.year) out.push({ key: 'y', label: `Model year ${catalog.year}`, remove: () => { catalog.year = ''; refresh() } })
  if (catalog.search.trim()) out.push({ key: 's', label: `"${catalog.search.trim()}"`, remove: () => { catalog.search = ''; refresh() } })
  return out
})

function isIllustration(url) {
  return typeof url === 'string' && url.includes('/illustrations/')
}

function setCategory(v) {
  catalog.category = v
  refresh()
}

function toggleBrand(name) {
  const set = new Set(catalog.brands)
  set.has(name) ? set.delete(name) : set.add(name)
  setBrands([...set])
}

function setBrands(list) {
  catalog.brands = list
  refresh()
}

function clearAll() {
  catalog.clear()
  brandOpen.value = false
  load()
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

function filterParams() {
  return {
    search: catalog.search.trim() || undefined,
    category: catalog.category || undefined,
    brand: catalog.brands.length ? catalog.brands.join(',') : undefined,
    year: catalog.year || undefined,
  }
}

/** Keeps the address bar in step with the filters, so a filtered list can be bookmarked or shared. */
function syncUrl() {
  const q = {}
  if (catalog.search.trim()) q.q = catalog.search.trim()
  if (catalog.category) q.type = catalog.category
  if (catalog.brands.length) q.brand = catalog.brands.join(',')
  if (catalog.year) q.year = catalog.year
  if (catalog.sort !== 'brand') q.sort = catalog.sort
  if (catalog.page > 1) q.page = String(catalog.page)
  router.replace({ query: q }).catch(() => {})
}

function readUrl() {
  const q = route.query
  if (!['q', 'type', 'brand', 'year', 'sort', 'page'].some((k) => k in q)) return
  const str = (v) => (typeof v === 'string' ? v : '')
  catalog.setFilters({
    search: str(q.q),
    category: categories.some((c) => c.value === str(q.type)) ? str(q.type) : '',
    brands: str(q.brand).split(',').map((b) => b.trim()).filter(Boolean),
    year: /^\d{4}$/.test(str(q.year)) ? str(q.year) : '',
    sort: str(q.sort) === 'newest' ? 'newest' : 'brand',
    page: Math.max(1, parseInt(str(q.page), 10) || 1),
  })
}

async function loadFacets() {
  try {
    const { data } = await api.get('/api/bikes/facets', { params: filterParams() })
    facets.value = data.data ?? null
    if (!allBrands.value.length && !catalog.brands.length && !catalog.category && !catalog.year && !catalog.search.trim()) {
      allBrands.value = (facets.value?.brands ?? []).map((b) => b.value)
    }
  } catch {
    /* filters still work without the counts */
  }
}

async function load() {
  const seq = ++loadSeq
  loading.value = true
  error.value = ''
  syncUrl()
  loadFacets()
  try {
    const { data } = await api.get('/api/bikes', {
      params: {
        ...filterParams(),
        sort: catalog.sort,
        order: 'ASC',
        page: catalog.page,
        per_page: 24,
        unique_model: 1,
      },
    })
    if (seq !== loadSeq) return
    items.value = Array.isArray(data.data) ? data.data : []
    meta.value = data.meta ?? null
  } catch (e) {
    if (seq !== loadSeq) return
    const raw = e.response?.data
    const fromJson = typeof raw === 'object' && raw !== null && raw.error
    const htmlErr = typeof raw === 'string' && raw.includes('<')
    error.value = fromJson ? raw.error : htmlErr ? 'Server error — API did not return JSON.' : 'Failed to load bikes'
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

function onSearchInput() {
  clearTimeout(searchDebounce)
  searchDebounce = setTimeout(refresh, 320)
}

function refresh() {
  catalog.resetPage()
  load()
}

/**
 * Page numbers to show: all of them up to 9 pages (7 on a phone), otherwise the first,
 * the last and the current page with its neighbours, with "…" for the gaps.
 */
const narrowQuery = typeof window !== 'undefined' ? window.matchMedia('(max-width: 640px)') : null
const narrow = ref(narrowQuery?.matches ?? false)
function onNarrowChange(e) {
  narrow.value = e.matches
}
const pageList = computed(() => {
  const total = meta.value?.total_pages ?? 0
  const cur = meta.value?.page ?? 1
  if (total <= (narrow.value ? 7 : 9)) return Array.from({ length: total }, (_, i) => i + 1)
  const start = Math.max(2, Math.min(cur - 1, total - 4))
  const end = Math.min(total - 1, Math.max(cur + 1, 5))
  const out = [1]
  if (start > 2) out.push('…')
  for (let n = start; n <= end; n++) out.push(n)
  if (end < total - 1) out.push('…')
  out.push(total)
  return out
})

const catTop = ref(null)

function goToPage(n) {
  const total = meta.value?.total_pages ?? 1
  const next = Math.min(Math.max(1, n), total)
  if (next === catalog.page) return
  catalog.page = next
  load()
  // Bring the reader back to the first bike of the new page.
  const el = catTop.value
  if (el && el.getBoundingClientRect().top < 0) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

function onDocClick(e) {
  if (brandOpen.value && brandBox.value && !brandBox.value.contains(e.target)) brandOpen.value = false
}

onMounted(async () => {
  document.addEventListener('click', onDocClick)
  narrowQuery?.addEventListener('change', onNarrowChange)
  readUrl()
  if (!allBrands.value.length && catalog.activeCount) {
    // Fetch the full brand list once, so brands ruled out by a shared link's filters still show (with 0).
    api.get('/api/bikes/facets').then(({ data }) => {
      allBrands.value = (data.data?.brands ?? []).map((b) => b.value)
    }).catch(() => {})
  }
  load()
})
onBeforeUnmount(() => {
  document.removeEventListener('click', onDocClick)
  narrowQuery?.removeEventListener('change', onNarrowChange)
})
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
.cat-chip:hover:not(:disabled) {
  border-color: #fff;
}
.cat-chip:disabled {
  opacity: 0.35;
  cursor: default;
}
.cat-chip__n {
  margin-left: 8px;
  opacity: 0.6;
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

.cat-refine {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px 12px;
  margin-top: 14px;
}
.cat-select {
  position: relative;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  min-height: 44px;
  padding: 0 12px 0 14px;
  margin: 0;
  background: var(--rl-night-2);
  border: 1px solid var(--rl-line-dark);
  color: #fff;
  font-size: 14px;
  cursor: pointer;
}
.cat-select:hover,
.cat-select:focus-within {
  border-color: #fff;
}
.cat-select--on {
  border-color: var(--rl-accent);
}
.cat-select__label {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
}
.cat-select select {
  appearance: none;
  background: transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23fff'/%3E%3C/svg%3E") no-repeat right center;
  border: 0;
  color: #fff;
  font: inherit;
  padding: 10px 18px 10px 0;
  cursor: pointer;
}
.cat-select select:focus {
  outline: none;
}
.cat-select select option {
  color: var(--rl-ink);
}
.cat-select__value {
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cat-select__caret {
  font-size: 11px;
}
.cat-drop {
  position: relative;
}
.cat-drop__panel {
  position: absolute;
  z-index: 20;
  top: calc(100% + 6px);
  left: 0;
  width: min(440px, calc(100vw - 32px));
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 2px 12px;
  padding: 14px;
  background: var(--rl-paper);
  color: var(--rl-ink);
  border: 1px solid var(--rl-ink);
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.35);
}
.cat-check {
  display: flex;
  align-items: center;
  gap: 10px;
  min-height: 36px;
  font-size: 14px;
  cursor: pointer;
}
.cat-check input {
  width: 16px;
  height: 16px;
  accent-color: var(--rl-ink);
}
.cat-check__name {
  flex: 1;
}
.cat-check__n {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  color: var(--rl-muted-2);
}
.cat-check--off {
  opacity: 0.4;
  cursor: default;
}
.cat-drop__foot {
  grid-column: 1 / -1;
  display: flex;
  justify-content: space-between;
  margin-top: 8px;
  padding-top: 10px;
  border-top: 1px solid var(--rl-line);
}
.cat-drop__foot .cat-link {
  color: var(--rl-ink);
}
.cat-link {
  background: none;
  border: 0;
  padding: 6px 2px;
  color: #fff;
  font-size: 14px;
  font-weight: 600;
  text-decoration: underline;
  text-underline-offset: 3px;
  cursor: pointer;
}
.cat-link:disabled {
  opacity: 0.4;
  cursor: default;
}
.cat-active {
  flex: 1 1 100%;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
}
.cat-pill {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
  color: var(--rl-ink);
  background: var(--rl-accent);
  border: 0;
  padding: 6px 10px;
  cursor: pointer;
}
.cat-pill:hover {
  background: #fff;
}
.cat-empty {
  padding: 32px 0;
  color: var(--rl-muted-2);
}
@media (max-width: 640px) {
  .cat-refine > .cat-drop,
  .cat-refine > .cat-select {
    flex: 1 1 calc(50% - 6px);
  }
  .cat-drop .cat-select {
    width: 100%;
  }
  .cat-select select {
    flex: 1;
  }
}

.cat-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
  gap: 1px;
  background: var(--rl-line);
  border: 1px solid var(--rl-line);
}
.cat-cell {
  position: relative;
  display: flex;
  min-width: 0;
}
.cat-cell > .cat-card {
  flex: 1;
}
.cat-cell__cmp {
  position: absolute;
  top: 10px;
  right: 10px;
  z-index: 2;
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
.cat-list {
  scroll-margin-top: 96px;
}
.cat-pager__controls {
  display: flex;
  align-items: center;
  gap: 6px;
}
.cat-pager__pages {
  display: flex;
  align-items: center;
  gap: 6px;
  margin: 0;
  padding: 0;
  list-style: none;
}
.cat-pager__num,
.cat-pager__step {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  min-width: 40px;
  height: 40px;
  padding: 0 10px;
  background: transparent;
  color: var(--rl-ink);
  border: 1px solid var(--rl-line);
  border-radius: 0;
  font-family: var(--rl-font-mono);
  font-size: 13px;
  line-height: 1;
  cursor: pointer;
  transition: border-color 0.15s, background-color 0.15s, color 0.15s;
}
.cat-pager__step {
  padding: 0 14px;
  font-family: var(--rl-font-display);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.cat-pager__num:hover,
.cat-pager__step:hover:not(:disabled) {
  border-color: var(--rl-ink);
}
.cat-pager__num:focus-visible,
.cat-pager__step:focus-visible {
  outline: 2px solid var(--rl-ink);
  outline-offset: 2px;
}
.cat-pager__num.is-current {
  background: var(--rl-ink);
  border-color: var(--rl-ink);
  color: #fff;
  cursor: default;
}
.cat-pager__step:disabled {
  color: var(--rl-line);
  cursor: default;
}
.cat-pager__gap {
  display: inline-block;
  min-width: 20px;
  text-align: center;
  color: var(--rl-muted-2);
}
@media (max-width: 640px) {
  .cat-pager {
    flex-direction: column-reverse;
    align-items: stretch;
    text-align: center;
  }
  .cat-pager__controls {
    justify-content: space-between;
    gap: 4px;
  }
  .cat-pager__pages {
    gap: 4px;
  }
  .cat-pager__label {
    display: none;
  }
  .cat-pager__num,
  .cat-pager__step {
    min-width: 34px;
    height: 40px;
    padding: 0 6px;
  }
}
@media (max-width: 380px) {
  .cat-pager__controls,
  .cat-pager__pages {
    gap: 2px;
  }
  .cat-pager__num,
  .cat-pager__step {
    min-width: 30px;
    padding: 0 4px;
    font-size: 12px;
  }
  .cat-pager__gap {
    min-width: 12px;
  }
}
</style>
