<template>
  <div>
    <div class="mb-3">
      <label class="form-label">Linked catalogue bike</label>
      <select v-model="form.bike_id" class="form-select" :disabled="disabled || catalogueLoading">
        <option value="">Standalone — no catalogue geometry</option>
        <option v-for="b in catalogueBikes" :key="b.id" :value="b.id">
          {{ catalogueBikeOptionLabel(b) }}
        </option>
      </select>
      <div v-if="catalogueLoading" class="form-text">Loading catalogue…</div>
      <div v-else class="form-text">
        Optional baseline. Your own geometry below overrides catalogue values for this setup.
      </div>
    </div>

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Geometry (your measurements, mm / °)</legend>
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

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Components &amp; fit</legend>
      <div class="row g-2 mb-2">
        <div class="col-md-4">
          <label class="form-label small">Weight (kg)</label>
          <input v-model="form.weight_kg" type="number" class="form-control form-control-sm" min="0" step="0.01" placeholder="—" />
        </div>
        <div class="col-md-4">
          <label class="form-label small">Crank length (mm)</label>
          <input v-model="form.crank_length_mm" type="number" class="form-control form-control-sm" step="0.5" placeholder="e.g. 172.5" />
        </div>
        <div class="col-md-4">
          <label class="form-label small">Stem (mm)</label>
          <input v-model="form.stem_length_mm" type="number" class="form-control form-control-sm" min="0" step="5" placeholder="—" />
        </div>
      </div>
      <div class="row g-2 mb-2">
        <div class="col-md-4">
          <label class="form-label small">Bar width (mm)</label>
          <input v-model="form.handlebar_width_mm" type="number" class="form-control form-control-sm" min="0" step="1" placeholder="—" />
        </div>
        <div class="col-md-8">
          <label class="form-label small">Tyres</label>
          <input v-model="form.tires" type="text" class="form-control form-control-sm" placeholder="e.g. 700×28C" />
        </div>
      </div>
      <div class="mb-2">
        <label class="form-label small">Groupset</label>
        <input v-model="form.groupset" type="text" class="form-control form-control-sm" placeholder="e.g. Shimano Ultegra Di2 12s" />
      </div>
      <div>
        <label class="form-label small">Wheelset</label>
        <input v-model="form.wheelset" type="text" class="form-control form-control-sm" placeholder="e.g. DT Swiss ARC 1400" />
      </div>
    </fieldset>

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
import { catalogueBikeOptionLabel } from '@/utils/catalogueBikeLabel'

defineProps({
  disabled: { type: Boolean, default: false },
  catalogueLoading: { type: Boolean, default: false },
  catalogueBikes: { type: Array, default: () => [] },
})

const form = defineModel({ type: Object, required: true }) // v-model: full setup object
</script>
