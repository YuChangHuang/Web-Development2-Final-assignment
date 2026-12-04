<template>
  <div>
    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Your bike</legend>
      <BikePicker v-model="form" :catalogue="catalogue" :loading="catalogueLoading" :disabled="disabled" />
    </fieldset>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Frame geometry (mm / °)</legend>
      <p class="small text-secondary mb-2">Leave empty to use the published chart of the size you picked. Fill in only to correct it, or if your bike is not listed.</p>
      <div class="row g-2">
        <div class="col-6 col-md-3">
          <label class="form-label small">Stack (mm)</label>
          <input v-model="form.stack_mm" type="number" class="form-control form-control-sm" min="0" step="1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">Reach (mm)</label>
          <input v-model="form.reach_mm" type="number" class="form-control form-control-sm" min="0" step="1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">Head angle (°)</label>
          <input v-model="form.head_tube_angle" type="number" class="form-control form-control-sm" step="0.1" placeholder="—" />
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small">Seat angle (°)</label>
          <input v-model="form.seat_tube_angle" type="number" class="form-control form-control-sm" step="0.1" placeholder="—" />
        </div>
      </div>
    </fieldset>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3 fit-setup">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Parts on your bike (used by the sizing report)</legend>
      <p class="small text-secondary mb-2">
        Picking the version you bought fills in what the bike came with. Changed something? Edit that field: we mark it as changed and
        the report uses your value. "Reset to stock" puts the original part back.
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
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Dates</legend>
      <div class="row g-2">
        <div class="col-md-6">
          <label class="form-label small">Purchase date</label>
          <input v-model="form.purchased_on" type="date" class="form-control form-control-sm" />
        </div>
        <div class="col-md-6">
          <label class="form-label small">Last service</label>
          <input v-model="form.last_service_on" type="date" class="form-control form-control-sm" />
        </div>
      </div>
    </fieldset>

    <div class="row g-2 mb-3">
      <div class="col-6 col-md-3">
        <label class="form-label small">Bike weight (kg)</label>
        <input v-model="form.weight_kg" type="number" class="form-control form-control-sm" min="0" step="0.01" placeholder="—" />
      </div>
    </div>

    <div class="mb-3">
      <label class="form-label">Nickname</label>
      <input
        v-model="form.nickname"
        type="text"
        class="form-control"
        placeholder="e.g. Daily driver, race bike"
        autocomplete="off"
      />
      <div class="form-text">Shown in your list and rankings.</div>
    </div>
    <div class="mb-0">
      <label class="form-label">Notes</label>
      <textarea v-model="form.notes" rows="3" class="form-control" placeholder="Tyres pressure, fit tweaks, events…" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import BikePicker from '@/components/BikePicker.vue'
import PartsEditor from '@/components/PartsEditor.vue'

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
