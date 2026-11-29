<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9 col-xl-8">
      <h1 class="h2 mb-2">Tyre pressure calculator</h1>
      <p class="text-secondary small mb-4">
        Front and rear starting pressures from your weight, tyre and rim width, and the roads you ride. Free, no account
        needed.
      </p>

      <form class="card" @submit.prevent="calc">
        <div class="card-body">
          <div class="mb-3">
            <span class="form-label d-block">Type of bike</span>
            <div class="btn-group" role="group" aria-label="Type of bike">
              <button
                v-for="t in BIKE_TYPES"
                :key="t.value"
                type="button"
                class="btn btn-sm"
                :class="{ 'tp-active': form.bike_type === t.value }"
                :aria-pressed="form.bike_type === t.value"
                @click="setType(t.value)"
              >
                {{ t.label }}
              </button>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-4">
              <label for="tp-rider" class="form-label">Your weight (kg)</label>
              <input id="tp-rider" v-model.number="form.rider_weight_kg" type="number" min="30" max="200" step="0.5" class="form-control" required />
              <div v-if="weightFromProfile" class="form-text">From your profile.</div>
            </div>
            <div class="col-sm-4">
              <label for="tp-bike" class="form-label">Bike weight (kg)</label>
              <input id="tp-bike" v-model.number="form.bike_weight_kg" type="number" min="4" max="40" step="0.1" class="form-control" :placeholder="defaultBikeWeight" />
              <div class="form-text">Leave empty for a typical {{ defaultBikeWeight }} kg.</div>
            </div>
            <div class="col-sm-4">
              <label for="tp-luggage" class="form-label">Bags, bottles (kg)</label>
              <input id="tp-luggage" v-model.number="form.luggage_kg" type="number" min="0" max="60" step="0.5" class="form-control" placeholder="0" />
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-sm-6">
              <label for="tp-width" class="form-label">Tyre width (mm)</label>
              <input id="tp-width" v-model.number="form.tyre_width_mm" type="number" min="18" max="80" step="1" class="form-control" required />
              <div class="form-text">Printed on the tyre, e.g. 28-622 or 700x28c. For inches: 2.4" ≈ 61 mm.</div>
            </div>
            <div class="col-sm-6">
              <label for="tp-rim" class="form-label">Rim inner width (mm, optional)</label>
              <input id="tp-rim" v-model.number="form.rim_internal_mm" type="number" min="12" max="45" step="1" class="form-control" placeholder="not sure" />
              <div class="form-text">Often on a sticker on the rim or the wheel maker's site.</div>
            </div>
          </div>

          <div class="mb-3">
            <label for="tp-surface" class="form-label">Surface</label>
            <select id="tp-surface" v-model="form.surface" class="form-select">
              <option v-for="s in SURFACES" :key="s.value" :value="s.value">{{ s.label }}</option>
            </select>
          </div>

          <div class="d-flex flex-wrap gap-4 mb-3">
            <div class="form-check">
              <input id="tp-tubeless" v-model="form.tubeless" class="form-check-input" type="checkbox" />
              <label for="tp-tubeless" class="form-check-label">Tubeless</label>
            </div>
            <div class="form-check">
              <input id="tp-hookless" v-model="form.hookless" class="form-check-input" type="checkbox" />
              <label for="tp-hookless" class="form-check-label">Hookless rims</label>
            </div>
            <div class="form-check">
              <input id="tp-wet" v-model="form.wet" class="form-check-input" type="checkbox" />
              <label for="tp-wet" class="form-check-label">Wet roads</label>
            </div>
          </div>

          <button type="submit" class="btn btn-primary w-100">Calculate</button>

          <div v-if="error" class="alert alert-danger mt-4 mb-0">{{ error }}</div>

          <template v-if="out">
            <hr class="my-4" />
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h2 class="h6 mb-0">Starting pressure</h2>
              <div class="btn-group" role="group" aria-label="Unit">
                <button type="button" class="btn btn-sm" :class="{ 'tp-active': unit === 'bar' }" @click="unit = 'bar'">bar</button>
                <button type="button" class="btn btn-sm" :class="{ 'tp-active': unit === 'psi' }" @click="unit = 'psi'">psi</button>
              </div>
            </div>
            <div class="row g-3 mb-3">
              <div v-for="w in ['front', 'rear']" :key="w" class="col-6">
                <div class="border p-3">
                  <div class="small text-secondary text-capitalize">{{ w }}</div>
                  <div class="fs-3 fw-medium">{{ show(w) }}</div>
                  <div class="small text-secondary">{{ showOther(w) }}</div>
                </div>
              </div>
            </div>
            <p class="small text-secondary mb-2">
              Total weight {{ out.total_weight_kg }} kg<span v-if="out.bike_weight_assumed"> (with a typical {{ out.bike_weight_kg }} kg bike)</span>,
              about {{ Math.round(out.rear_load_share * 100) }}% of it on the rear wheel.
              <span v-if="out.rim_internal_mm">On this rim the tyre is about {{ out.effective_width_mm }} mm wide.</span>
            </p>
            <div v-if="out.warnings?.length" class="alert alert-warning small">
              <p v-for="(w, i) in out.warnings" :key="i" class="mb-1">{{ w }}</p>
            </div>
            <ul class="small mb-2 ps-3">
              <li v-for="(tip, i) in out.tips" :key="i">{{ tip }}</li>
            </ul>
            <p class="small text-secondary mb-0">
              This is a starting value, not a limit. Never go above the maximum printed on your tyre or rim, whichever is
              lower.
            </p>
          </template>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const BIKE_TYPES = [
  { value: 'road', label: 'Road', width: 28, surface: 'smooth', bike: 9 },
  { value: 'gravel', label: 'Gravel', width: 40, surface: 'gravel', bike: 10 },
  { value: 'mtb', label: 'Mountain', width: 61, surface: 'trail', bike: 14 },
]
const SURFACES = [
  { value: 'smooth', label: 'Smooth asphalt' },
  { value: 'rough', label: 'Worn asphalt or chip seal' },
  { value: 'mixed', label: 'Mixed asphalt and smooth gravel' },
  { value: 'gravel', label: 'Loose or coarse gravel' },
  { value: 'trail', label: 'Dirt trail' },
  { value: 'rocky', label: 'Rocks and roots' },
]

const auth = useAuthStore()
const form = reactive({
  bike_type: 'road',
  rider_weight_kg: 75,
  bike_weight_kg: null,
  luggage_kg: null,
  tyre_width_mm: 28,
  rim_internal_mm: null,
  surface: 'smooth',
  tubeless: true,
  hookless: false,
  wet: false,
})
const out = ref(null)
const error = ref('')
const unit = ref('bar')
const weightFromProfile = ref(false)

const defaultBikeWeight = computed(() => BIKE_TYPES.find((t) => t.value === form.bike_type)?.bike ?? 9)

function setType(value) {
  const t = BIKE_TYPES.find((x) => x.value === value)
  form.bike_type = value
  form.tyre_width_mm = t.width
  form.surface = t.surface
  out.value = null
}

function show(wheel) {
  if (unit.value === 'psi') return `${out.value[wheel + '_psi']} psi`
  return `${Number(out.value[wheel + '_bar']).toFixed(2)} bar`
}

function showOther(wheel) {
  if (unit.value === 'psi') return `${Number(out.value[wheel + '_bar']).toFixed(2)} bar`
  return `${out.value[wheel + '_psi']} psi`
}

async function calc() {
  error.value = ''
  try {
    const { data } = await api.post('/api/tyre-pressure/calculate', { ...form })
    out.value = data
  } catch (e) {
    out.value = null
    error.value = e.response?.data?.error || 'Calculation failed'
  }
}

onMounted(async () => {
  if (!auth.user) return
  try {
    const { data } = await api.get('/api/body-measurements/me')
    if (data.weight_kg) {
      form.rider_weight_kg = data.weight_kg
      weightFromProfile.value = true
    }
  } catch {
    /* no profile yet: keep the default */
  }
})
</script>

<style scoped>
/* The global .btn style is outlined; the chosen option is filled. */
.tp-active {
  background: #000 !important;
  color: #fff !important;
  border-color: #000 !important;
}
</style>
