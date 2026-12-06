<template>
  <div>
    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">{{ t('home.report.yourBike') }}</legend>
      <BikePicker v-model="form" :catalogue="catalogue" :loading="catalogueLoading" :disabled="disabled" />
    </fieldset>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">{{ t('setup.geoLegend') }}</legend>
      <p class="small text-secondary mb-2">{{ t('setup.geoHelp') }}</p>
      <div class="row g-2">
        <div class="col-6 col-md-3">
          <label class="form-label small">{{ t('geo.stack') }} (mm)</label>
          <input v-model="form.stack_mm" type="number" class="form-control form-control-sm" min="0" step="1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">{{ t('geo.reach') }} (mm)</label>
          <input v-model="form.reach_mm" type="number" class="form-control form-control-sm" min="0" step="1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">{{ t('geo.rows.head_tube_angle.label') }} (°)</label>
          <input v-model="form.head_tube_angle" type="number" class="form-control form-control-sm" step="0.1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">{{ t('geo.rows.seat_tube_angle.label') }} (°)</label>
          <input v-model="form.seat_tube_angle" type="number" class="form-control form-control-sm" step="0.1" placeholder="—" />
        </div>
      </div>
    </fieldset>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3 fit-setup">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">{{ t('setup.partsLegend') }}</legend>
      <p class="small text-secondary mb-2">
        {{ t('setup.partsHelp') }}
      </p>
      <PartsEditor
        v-model="form.parts"
        :schema="catalogue?.parts_schema || []"
        :stock="stock.parts"
        :unverified="stock.unverified"
        :estimated="stock.estimated"
        :library="catalogue?.library || []"
        :disabled="disabled"
      />
    </fieldset>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">{{ t('setup.dates') }}</legend>
      <div class="row g-2">
        <div class="col-md-6">
          <label class="form-label small">{{ t('setup.purchase') }}</label>
          <input v-model="form.purchased_on" type="date" class="form-control form-control-sm" />
        </div>
        <div class="col-md-6">
          <label class="form-label small">{{ t('setup.lastService') }}</label>
          <input v-model="form.last_service_on" type="date" class="form-control form-control-sm" />
        </div>
      </div>
    </fieldset>

    <div class="row g-2 mb-3">
      <div class="col-6 col-md-3">
        <label class="form-label small">{{ t('tyre.bikeWeight') }}</label>
        <input v-model="form.weight_kg" type="number" class="form-control form-control-sm" min="0" step="0.01" placeholder="—" />
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">{{ t('setup.nickname') }}</label>
      <input
        v-model="form.nickname"
        type="text"
        class="form-control"
        :placeholder="t('setup.nickPh')"
        autocomplete="off"
      />
      <div class="form-text">{{ t('setup.nickHelp') }}</div>
    </div>
    <div class="mb-0">
      <label class="form-label">{{ t('setup.notes') }}</label>
      <textarea v-model="form.notes" rows="3" class="form-control" :placeholder="t('setup.notesPh')" />
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'
import BikePicker from '@/components/BikePicker.vue'
import PartsEditor from '@/components/PartsEditor.vue'

const { t } = useI18n()

const props = defineProps({
  disabled: { type: Boolean, default: false },
  catalogueLoading: { type: Boolean, default: false },
  catalogue: { type: Object, default: null }, // GET /api/bike-builds
})

const form = defineModel({ type: Object, required: true }) // v-model: full setup object

/** Stock parts of the build and size picked in BikePicker. */
const stock = computed(() => {
  for (const m of props.catalogue?.models || []) {
    for (const y of m.years) {
      const b = y.builds.find((b) => b.build_key === form.value.build_key)
      if (b && b.sizes[form.value.build_size]) return { parts: b.sizes[form.value.build_size].parts, unverified: b.unverified, estimated: b.sizes[form.value.build_size].estimated || [] }
    }
  }
  return { parts: {}, unverified: [], estimated: [] }
})
</script>
