<template>
  <div class="bike-picker">
    <div class="row g-2">
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-brand">{{ t('cat.brand') }}</label>
        <select id="bp-brand" v-model="brand" class="form-select form-select-sm" :disabled="disabled || loading">
          <option value="">{{ loading ? t('common.loading') : t('bp.choose') }}</option>
          <option v-for="b in brands" :key="b" :value="b">{{ b }}</option>
          <option value="__none">{{ t('bp.notListed') }}</option>
        </select>
      </div>
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-model">{{ t('req.model') }}</label>
        <select id="bp-model" v-model="model" class="form-select form-select-sm" :disabled="disabled || !models.length">
          <option value="">{{ t('bp.choose') }}</option>
          <option v-for="m in models" :key="m.model" :value="m.model">{{ m.model }}</option>
        </select>
      </div>
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-year">{{ t('cat.year') }}</label>
        <select id="bp-year" v-model="year" class="form-select form-select-sm" :disabled="disabled || !years.length">
          <option value="">{{ t('bp.choose') }}</option>
          <option v-for="y in years" :key="y.year" :value="String(y.year)">{{ y.year }}</option>
        </select>
      </div>
      <div class="col-6 col-md">
        <label class="form-label small" for="bp-size">{{ t('geo.size') }}</label>
        <select id="bp-size" v-model="size" class="form-select form-select-sm" :disabled="disabled || !sizes.length">
          <option value="">{{ t('bp.choose') }}</option>
          <option v-for="s in sizes" :key="s.frame_size" :value="s.frame_size">{{ s.frame_size }}</option>
        </select>
      </div>
    </div>

    <p v-if="brand === '__none'" class="form-text mb-0 mt-2">
      {{ t('bp.typeOwn') }}
      <i18n-t keypath="bp.askAdd" scope="global"><template #link><router-link to="/bikes">{{ t('bp.askLink') }}</router-link></template></i18n-t>
    </p>

    <!-- Which version of the bike: it decides the stock parts (stem, bar, cranks…). Shown once a size is picked. -->
    <section v-else-if="size" class="bp-version mt-3" aria-labelledby="bp-version-title">
      <h3 id="bp-version-title" class="bp-version__title">{{ t('bp.version') }}</h3>
      <p class="bp-version__hint">
        {{ t('bp.versionHint', { size }) }}
      </p>

      <div v-if="builds.length" class="bp-versions" role="radiogroup" aria-labelledby="bp-version-title">
        <button
          v-for="b in builds"
          :key="b.build_key"
          type="button"
          role="radio"
          class="bp-chip"
          :class="{ 'bp-chip--on': buildKey === b.build_key }"
          :aria-checked="buildKey === b.build_key"
          :disabled="disabled"
          @click="buildKey = b.build_key"
        >
          <img
            v-if="b.image_url || modelImage"
            :src="b.image_url || modelImage"
            :alt="t('bike.photoOf', { name: b.build_name })"
            width="96"
            height="64"
            loading="lazy"
            decoding="async"
          />
          <span>{{ b.build_name }}</span>
        </button>
        <button
          type="button"
          role="radio"
          class="bp-chip bp-chip--plain"
          :class="{ 'bp-chip--on': !buildKey }"
          :aria-checked="!buildKey"
          :disabled="disabled"
          @click="buildKey = ''"
        >
          {{ t('bp.frameset') }}
        </button>
      </div>
      <div v-else class="bp-empty">
        <strong>{{ t('bp.noStock', { name: `${model} ${year}` }) }}</strong>
        {{ t('bp.enterParts') }}
      </div>

      <div v-if="selectedBuild" class="build-source small mt-2">
        <span class="badge text-bg-dark me-1">{{ t('bp.loaded') }}</span>
        <i18n-t keypath="bp.loadedFrom" scope="global"><template #build>{{ selectedBuild.build_name }}</template><template #size>{{ size }}</template><template #link><a :href="selectedBuild.source_url" target="_blank" rel="noopener nofollow">{{ t('bp.specPage', { brand }) }}</a></template><template #date>{{ selectedBuild.checked_on }}</template></i18n-t>
        <span v-if="selectedBuild.data_note" class="d-block text-secondary mt-1">{{ selectedBuild.data_note }}</span>
      </div>
      <p v-if="!geometryKnown" class="form-text mb-0 mt-2">
        {{ t('bp.noGeo') }}
      </p>
    </section>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, ref, watch } from 'vue'

const { t } = useI18n()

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
const modelImage = computed(() => modelRow.value?.image_url || '')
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
.bp-version {
  border-top: 1px solid rgba(0, 0, 0, 0.1);
  padding-top: 0.75rem;
}
.bp-version__title {
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  margin: 0 0 0.25rem;
}
.bp-version__hint {
  font-size: 0.85rem;
  color: var(--rl-muted, #555);
  margin: 0 0 0.5rem;
}
.bp-versions {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}
.bp-chip {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 0.25rem;
  max-width: 180px;
  border: 1px solid #111;
  background: #fff;
  color: #111;
  padding: 0.35rem 0.6rem;
  font-size: 0.85rem;
  border-radius: 12px;
  text-align: left;
}
.bp-chip img {
  width: 100%;
  height: 56px;
  object-fit: contain;
  background: #fff;
}
.bp-chip--plain {
  border-style: dashed;
  color: #555;
}
.bp-chip--on {
  background: #111;
  color: #fff;
  border-style: solid;
}
.bp-chip--on img {
  background: #fff;
}
.bp-chip:focus-visible {
  outline: 2px solid #d9480f;
  outline-offset: 2px;
}
.bp-empty {
  font-size: 0.85rem;
  border-left: 3px solid #d9480f;
  background: #fff4ec;
  padding: 0.5rem 0.75rem;
}
.build-source {
  border-left: 3px solid var(--bs-dark, #111);
  padding: 0.35rem 0.6rem;
  background: rgba(0, 0, 0, 0.03);
}
</style>
