<template>
  <div class="bike-picker">
    <div class="row g-2">
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-brand">Brand</label>
        <select id="bp-brand" v-model="brand" class="form-select form-select-sm" :disabled="disabled || loading">
          <option value="">{{ loading ? 'Loading…' : 'Choose' }}</option>
          <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
          <option value="__none">Not listed</option>
        </select>
      </div>
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-model">Model</label>
        <select id="bp-model" v-model="model" class="form-select form-select-sm" :disabled="disabled || !models.length">
          <option value="">Choose</option>
          <option v-for="m in models" :key="m.model" :value="m.model">{{ m.model }}</option>
        </select>
      </div>
      <div class="col-4 col-md-2">
        <label class="form-label small" for="bp-year">Year</label>
        <select id="bp-year" v-model="year" class="form-select form-select-sm" :disabled="disabled || !years.length">
          <option value="">Choose</option>
          <option v-for="y in years" :key="y.year" :value="String(y.year)">{{ y.year }}</option>
        </select>
      </div>
      <div class="col-4 col-md-2">
        <label class="form-label small" for="bp-size">Size</label>
        <select id="bp-size" v-model="size" class="form-select form-select-sm" :disabled="disabled || !sizes.length">
          <option value="">Choose</option>
          <option v-for="s in sizes" :key="s.frame_size" :value="s.frame_size">{{ s.frame_size }}</option>
        </select>
      </div>
      <div class="col-12 col-md-3">
        <label class="form-label small" for="bp-build">Build (stock parts)</label>
        <select id="bp-build" v-model="buildKey" class="form-select form-select-sm" :disabled="disabled || !size">
          <option value="">{{ !size ? 'Pick a size first' : builds.length ? 'Frame only, I\'ll enter the parts' : 'No stock parts for this year yet' }}</option>
          <option v-for="b in builds" :key="b.build_key" :value="b.build_key">{{ b.build_name }}</option>
        </select>
      </div>
    </div>

    <p v-if="brand === '__none'" class="form-text mb-0 mt-2">
      Type your frame's stack and reach below (from the brand's geometry chart) and enter each part yourself.
      You can also <router-link to="/bikes">ask us to add your bike</router-link>.
    </p>
    <div v-else-if="selectedBuild" class="build-source small mt-2">
      <span class="badge text-bg-dark me-1">Stock build loaded</span>
      Parts for size {{ size }} from the
      <a :href="selectedBuild.source_url" target="_blank" rel="noopener nofollow">{{ brand }} spec page</a>,
      checked {{ selectedBuild.checked_on }}.
      <span v-if="selectedBuild.data_note" class="d-block text-secondary mt-1">{{ selectedBuild.data_note }}</span>
    </div>
    <p v-else-if="size && !geometryKnown" class="form-text mb-0 mt-2">
      We have the parts for this size but not its geometry chart yet: type the stack and reach below.
    </p>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'

/**
 * Brand → model → year → size → stock build. Writes bike_id (geometry), build_key and build_size
 * into the form. Choosing a build is what loads its stock parts (see PartsEditor).
 */
const props = defineProps({
  catalogue: { type: Object, default: null }, // GET /api/bike-builds
  loading: { type: Boolean, default: false },
  disabled: { type: Boolean, default: false },
})
const form = defineModel({ type: Object, required: true })

const all = computed(() => props.catalogue?.models || [])
const brand = ref('')
const model = ref('')
const year = ref('')
const size = ref('')
const buildKey = ref('')

const brands = computed(() => [...new Set(all.value.map((m) => m.brand))].sort())
const models = computed(() => all.value.filter((m) => m.brand === brand.value))
const modelRow = computed(() => models.value.find((m) => m.model === model.value) || null)
const years = computed(() => modelRow.value?.years || [])
const yearRow = computed(() => years.value.find((y) => String(y.year) === year.value) || null)
const sizes = computed(() => yearRow.value?.sizes || [])
const sizeRow = computed(() => sizes.value.find((s) => s.frame_size === size.value) || null)
const builds = computed(() => (yearRow.value?.builds || []).filter((b) => b.sizes[size.value]))
const selectedBuild = computed(() => builds.value.find((b) => b.build_key === buildKey.value) || null)
const geometryKnown = computed(() => sizeRow.value?.bike_id != null)

// Start from what is saved (editing an existing bike).
let restoring = false
function restore() {
  if (!all.value.length) return
  restoring = true
  const f = form.value
  let found = null
  for (const m of all.value) {
    for (const y of m.years) {
      for (const b of y.builds) {
        if (f.build_key && b.build_key === f.build_key && b.sizes[f.build_size]) found = { m, y, s: f.build_size, b: b.build_key }
      }
      if (!found && f.bike_id !== '' && f.bike_id != null) {
        const s = y.sizes.find((s) => String(s.bike_id) === String(f.bike_id))
        if (s) found = { m, y, s: s.frame_size, b: '' }
      }
    }
    if (found) break
  }
  if (found) {
    brand.value = found.m.brand
    model.value = found.m.model
    year.value = String(found.y.year)
    size.value = found.s
    buildKey.value = found.b
  } else if (f.stack_mm !== '' || f.id) {
    brand.value = f.bike_id ? '' : '__none'
  }
  setTimeout(() => (restoring = false))
}
watch(() => props.catalogue, restore, { immediate: true })
defineExpose({ restore })

// Each choice narrows the next one; pick the only option automatically.
watch(brand, () => {
  if (restoring) return
  model.value = models.value.length === 1 ? models.value[0].model : ''
})
watch(model, () => {
  if (restoring) return
  year.value = years.value.length ? String(years.value[years.value.length - 1].year) : ''
})
watch(year, () => {
  if (restoring) return
  if (!sizes.value.some((s) => s.frame_size === size.value)) size.value = ''
})
watch([size, year], () => {
  if (restoring) return
  if (!builds.value.some((b) => b.build_key === buildKey.value)) buildKey.value = builds.value.length === 1 ? builds.value[0].build_key : ''
})

// Write the choice into the form.
watch([sizeRow, buildKey, brand], () => {
  if (restoring) return
  form.value.bike_id = sizeRow.value?.bike_id ?? ''
  form.value.build_key = selectedBuild.value ? buildKey.value : ''
  form.value.build_size = selectedBuild.value ? size.value : ''
})
</script>

<style scoped>
.build-source {
  border-left: 3px solid var(--bs-dark, #111);
  padding: 0.35rem 0.6rem;
  background: rgba(0, 0, 0, 0.03);
}
</style>
