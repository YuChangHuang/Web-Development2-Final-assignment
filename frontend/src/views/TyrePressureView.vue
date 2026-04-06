<template>
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-7">
      <h1 class="h2 mb-2">Tyre pressure</h1>
      <p class="text-secondary small mb-4">
        Logged-in users use saved body measurements. Guests can enter a rider weight (kg) for a quick estimate.
      </p>

      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Tyre width (mm)</label>
            <input v-model.number="form.tyre_width" type="number" min="18" max="60" class="form-control" />
          </div>
          <div class="mb-3">
            <label class="form-label">Terrain</label>
            <select v-model="form.terrain" class="form-select">
              <option value="road">Road</option>
              <option value="gravel">Gravel</option>
              <option value="mountain">Mountain</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Tyre brand (optional)</label>
            <input v-model="form.tyre_brand" class="form-control" />
          </div>
          <div v-if="!auth.user" class="mb-3">
            <label class="form-label">Rider weight (kg) — guest mode</label>
            <input v-model.number="form.rider_weight_kg" type="number" class="form-control" />
          </div>
          <button type="button" class="btn btn-primary w-100" @click="calc">Calculate</button>

          <div v-if="error" class="alert alert-danger mt-4 mb-0">{{ error }}</div>

          <template v-if="out">
            <hr class="my-4" />
            <h2 class="h6 mb-3">Result</h2>
            <p class="small text-secondary mb-3">
              <span v-if="out.mode === 'guest'">Guest estimate</span>
              <span v-else>Using your profile</span>
              · Rider weight: {{ fmt1(out.rider_weight_kg) }} kg
              <span v-if="out.rider_weight_estimated"> (estimated from height)</span>
            </p>
            <div class="row g-3 mb-3">
              <div class="col-sm-6">
                <div class="border p-3">
                  <div class="small text-secondary">Front</div>
                  <div class="fs-5 fw-medium">{{ fmt1(out.front_pressure_psi) }} psi</div>
                  <div class="small text-secondary">{{ fmt2(out.front_pressure_bar) }} bar</div>
                </div>
              </div>
              <div class="col-sm-6">
                <div class="border p-3">
                  <div class="small text-secondary">Rear</div>
                  <div class="fs-5 fw-medium">{{ fmt1(out.rear_pressure_psi) }} psi</div>
                  <div class="small text-secondary">{{ fmt2(out.rear_pressure_bar) }} bar</div>
                </div>
              </div>
            </div>
            <dl class="row small mb-0">
              <dt class="col-4">Tyre width</dt>
              <dd class="col-8 mb-2">{{ fmt1(out.tyre_width_mm) }} mm</dd>
              <dt class="col-4">Terrain</dt>
              <dd class="col-8 mb-2">{{ out.terrain }}</dd>
              <dt class="col-4">Brand</dt>
              <dd class="col-8 mb-0">{{ out.tyre_brand }}</dd>
            </dl>
            <ul v-if="out.detailed_recommendations?.length" class="small mb-0 mt-3 ps-3">
              <li v-for="(tip, i) in out.detailed_recommendations" :key="i">{{ tip }}</li>
            </ul>
            <p v-if="out.premium_locked" class="small text-secondary mb-0 mt-3">{{ out.upgrade_hint }}</p>
            <p v-if="out.hint" class="small text-secondary mb-0 mt-3">{{ out.hint }}</p>
          </template>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const form = reactive({
  tyre_width: 25,
  terrain: 'road',
  tyre_brand: '',
  rider_weight_kg: 70,
})
const out = ref(null)
const error = ref('')

function fmt1(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  return Number.isFinite(n) ? n.toFixed(1) : String(v)
}

function fmt2(v) {
  if (v === null || v === undefined) return '—'
  const n = Number(v)
  return Number.isFinite(n) ? n.toFixed(2) : String(v)
}

async function calc() {
  error.value = ''
  out.value = null
  try {
    if (auth.user) {
      const { data } = await api.post('/api/tyre-pressure/calculate', { ...form })
      out.value = data
    } else {
      const { data } = await api.post('/api/tyre-pressure/calculate', {
        tyre_width: form.tyre_width,
        terrain: form.terrain,
        tyre_brand: form.tyre_brand,
        rider_weight_kg: form.rider_weight_kg,
      })
      out.value = data
    }
  } catch (e) {
    error.value = e.response?.data?.error || 'Calculation failed'
  }
}
</script>
