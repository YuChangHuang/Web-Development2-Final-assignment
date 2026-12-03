<template>
  <div>
    <div class="mb-3">
      <label class="form-label">Model and frame size</label>
      <select v-model="form.bike_id" class="form-select" :disabled="disabled || catalogueLoading">
        <option value="">Standalone — no catalogue geometry</option>
        <option v-for="b in catalogueBikes" :key="b.id" :value="b.id">
          {{ catalogueBikeOptionLabel(b) }}
        </option>
      </select>
      <div v-if="catalogueLoading" class="form-text">Loading catalogue…</div>
      <div v-else class="form-text">
        Pick your bike and size and we use its published geometry. Not listed? Leave this empty and type its stack and reach
        below (from the brand's geometry chart).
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

    <fieldset class="border rounded px-3 pt-2 pb-3 mb-3 fit-setup">
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Your fit setup (used by the sizing report)</legend>
      <p class="small text-secondary mb-2">
        Measure what is on the bike today. Every number is optional, but each one you add makes the part-by-part advice
        sharper. Use a tape measure in mm.
      </p>
      <div class="row g-2 mb-2">
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-stem">Stem length (mm)</label>
          <input id="fs-stem" v-model="form.stem_length_mm" type="number" class="form-control form-control-sm" min="30" max="160" step="5" placeholder="e.g. 100" />
          <div class="form-text">Printed on the stem, or steerer centre to bar centre.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-angle">Stem angle (°)</label>
          <select id="fs-angle" v-model="form.stem_angle_deg" class="form-select form-select-sm">
            <option value="">Not sure</option>
            <option v-for="a in STEM_ANGLES" :key="a" :value="String(a)">{{ a > 0 ? '+' + a : a }}°{{ a < 0 ? ' (points down)' : a > 0 ? ' (points up)' : '' }}</option>
          </select>
          <div class="form-text">Printed on the stem; most road stems are −6°.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-spacers">Spacers under stem (mm)</label>
          <input id="fs-spacers" v-model="form.spacers_mm" type="number" class="form-control form-control-sm" min="0" max="80" step="5" placeholder="e.g. 20" />
          <div class="form-text">Total height of the rings under the stem.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-cockpit">Cockpit</label>
          <select id="fs-cockpit" v-model="form.cockpit" class="form-select form-select-sm">
            <option value="separate">Separate stem and bar</option>
            <option value="integrated">One-piece (integrated)</option>
          </select>
        </div>
      </div>
      <div class="row g-2 mb-2">
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-bar">Bar width (mm)</label>
          <input id="fs-bar" v-model="form.handlebar_width_mm" type="number" class="form-control form-control-sm" min="300" max="820" step="10" placeholder="e.g. 420" />
          <div class="form-text">Drop bars: centre to centre at the hoods.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-bar-reach">Bar reach (mm)</label>
          <input id="fs-bar-reach" v-model="form.bar_reach_mm" type="number" class="form-control form-control-sm" min="50" max="120" step="1" placeholder="e.g. 80" />
          <div class="form-text">On the bar's spec sheet; optional.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-crank">Crank length (mm)</label>
          <input id="fs-crank" v-model="form.crank_length_mm" type="number" class="form-control form-control-sm" min="150" max="180" step="2.5" placeholder="e.g. 172.5" />
          <div class="form-text">Stamped on the inside of the crank arm.</div>
        </div>
      </div>
      <div class="row g-2">
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-saddle">Saddle height (mm)</label>
          <input id="fs-saddle" v-model="form.saddle_height_mm" type="number" class="form-control form-control-sm" min="450" max="1000" step="1" placeholder="e.g. 740" />
          <div class="form-text">Bottom bracket centre to saddle top, along the seat tube.</div>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small" for="fs-setback">Saddle setback (mm)</label>
          <input id="fs-setback" v-model="form.saddle_setback_mm" type="number" class="form-control form-control-sm" min="-40" max="150" step="1" placeholder="e.g. 60" />
          <div class="form-text">Saddle nose behind the bottom bracket, measured level (plumb line).</div>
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
      <legend class="float-none w-auto px-1 small text-secondary mb-2">Components</legend>
      <div class="row g-2 mb-2">
        <div class="col-md-4">
          <label class="form-label small">Weight (kg)</label>
          <input v-model="form.weight_kg" type="number" class="form-control form-control-sm" min="0" step="0.01" placeholder="—" />
        </div>
      </div>
      <div class="row g-2 mb-2">
        <div class="col-12">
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

const STEM_ANGLES = [-17, -10, -6, 0, 6, 10, 17]

defineProps({
  disabled: { type: Boolean, default: false },
  catalogueLoading: { type: Boolean, default: false },
  catalogueBikes: { type: Array, default: () => [] },
})

const form = defineModel({ type: Object, required: true }) // v-model: full setup object
</script>
