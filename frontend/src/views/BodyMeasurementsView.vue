<template>
  <PageHeader eyebrow="Step 01 · Your body" title="Body measurements">
    <template #lead>
      <template v-if="auth.user">Saved to your account. Only height and inseam are required.</template>
      <template v-else>No account needed. Your measurements are kept in this browser only.
        <router-link to="/register">Create an account</router-link> to keep them on other devices.</template>
    </template>
  </PageHeader>
  <div class="row">
    <div class="col-lg-7">

      <div v-if="filledFromBrowser" class="alert alert-info small">
        We filled in the measurements saved in this browser. Press Save to keep them in your account.
      </div>

      <form class="card" novalidate @submit.prevent="save">
        <div class="card-body">
          <div v-for="f in fields" :key="f.key" class="row mb-3">
            <label :for="'m-' + f.key" class="col-sm-5 col-form-label">
              {{ f.label }} <span v-if="f.optional" class="text-secondary small">(optional)</span>
            </label>
            <div class="col-sm-7">
              <input
                :id="'m-' + f.key"
                v-model.number="form[f.key]"
                type="number"
                step="0.1"
                :min="RANGES[f.key][0]"
                :max="RANGES[f.key][1]"
                class="form-control"
                :class="{ 'is-invalid': shownErrors[f.key] }"
                :aria-describedby="'m-' + f.key + '-help'"
              />
              <div v-if="shownErrors[f.key]" class="invalid-feedback d-block">{{ shownErrors[f.key] }}</div>
              <div v-else-if="check.warnings[f.key]" class="form-text text-warning-emphasis">{{ check.warnings[f.key] }}</div>
              <div :id="'m-' + f.key + '-help'" class="form-text">{{ f.help }}</div>
            </div>
          </div>
          <div v-for="c in choices" :key="c.key" class="row mb-3">
            <label :for="'m-' + c.key" class="col-sm-5 col-form-label">{{ c.label }}</label>
            <div class="col-sm-7">
              <select :id="'m-' + c.key" v-model="form[c.key]" class="form-select">
                <option v-for="o in c.options" :key="o.value" :value="o.value">{{ o.label }}</option>
              </select>
              <div class="form-text">{{ c.help }}</div>
            </div>
          </div>
          <fieldset class="row mb-3">
            <legend class="col-sm-5 col-form-label pt-0">Pain or old injuries <span class="text-secondary small">(optional)</span></legend>
            <div class="col-sm-7">
              <div v-for="p in PAIN" :key="p.value" class="form-check">
                <input :id="'m-pain-' + p.value" v-model="form.pain" class="form-check-input" type="checkbox" :value="p.value" />
                <label :for="'m-pain-' + p.value" class="form-check-label">{{ p.label }}</label>
              </div>
              <div class="form-text">We set a more upright position for back, neck and hand pain, and add advice to your result.</div>
            </div>
          </fieldset>
          <div v-if="auth.user && !consentAt" class="form-check mb-3">
            <input id="m-consent" v-model="consent" class="form-check-input" type="checkbox" :class="{ 'is-invalid': shownErrors.consent }" />
            <label for="m-consent" class="form-check-label small">
              Store my measurements (and any pain I ticked) in my account so I can use them later. I can delete them at any time.
              <router-link to="/privacy">How we handle them</router-link>
            </label>
            <div v-if="shownErrors.consent" class="invalid-feedback d-block">{{ shownErrors.consent }}</div>
          </div>
          <FitDisclaimer class="mb-3" />
          <div v-if="msg" class="alert alert-success py-2">
            {{ msg }} <router-link v-if="existing" to="/ranking">See which bikes fit you</router-link>
          </div>
          <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
          <div class="d-flex gap-2 flex-wrap">
            <button type="submit" class="btn btn-primary">{{ existing ? 'Update' : 'Save' }}</button>
            <button v-if="existing" type="button" class="btn btn-danger" @click="remove">Delete</button>
          </div>
        </div>
      </form>
    </div>
    <div class="col-lg-5 mt-4 mt-lg-0">
      <div class="border p-3 small">
        <h2 class="h6">How to measure</h2>
        <MeasureGuide class="mb-3" />
        <ol class="ps-3 mb-0">
          <li class="mb-2">Take off your shoes and stand with your back against a wall.</li>
          <li class="mb-2">
            <strong>Inseam</strong> matters most. Put a hardback book between your legs, spine up, and pull it up firmly
            as a saddle would. Mark the top of the spine on the wall and measure from the floor.
          </li>
          <li class="mb-2">Measure twice. If the two results differ by more than 1 cm, measure a third time.</li>
          <li>Ask someone to help with arm span: arms straight out, fingertip to fingertip.</li>
        </ol>
      </div>
    </div>
  </div>
</template>

<script setup>
import { track } from '@/utils/track'
import { computed, onMounted, reactive, ref } from 'vue'
import api from '@/api/client'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import MeasureGuide from '@/components/MeasureGuide.vue'
import { useAuthStore } from '@/stores/auth'
import {
  RANGES,
  checkMeasurements,
  clearGuestMeasurements,
  loadGuestMeasurements,
  saveGuestMeasurements,
} from '@/utils/measurements'

const auth = useAuthStore()

const fields = [
  { key: 'height_cm', label: 'Height (cm)', help: 'Barefoot, standing against a wall.' },
  { key: 'inseam_cm', label: 'Inseam (cm)', help: 'Floor to crotch, barefoot. See "How to measure".' },
  { key: 'arm_span_cm', label: 'Arm span (cm)', optional: true, help: 'Fingertip to fingertip. We use your height if empty.' },
  { key: 'shoulder_width_cm', label: 'Shoulder width (cm)', optional: true, help: 'Across the bony points at the top of both shoulders. Sets the bar width.' },
  { key: 'weight_kg', label: 'Weight (kg)', optional: true, help: 'Only used for tyre pressure.' },
]

const choices = [
  {
    key: 'riding_style',
    label: 'Riding style',
    help: 'How long and low you like to sit on the bike.',
    options: [
      { value: 'race', label: 'Racing: long and low' },
      { value: 'sport', label: 'Sporty: in between' },
      { value: 'comfort', label: 'Comfort: upright' },
    ],
  },
  {
    key: 'experience',
    label: 'Riding experience',
    help: 'On road, gravel or mountain bikes.',
    options: [
      { value: 'new', label: 'New: this is my first one' },
      { value: 'some', label: 'Some: a season or more' },
      { value: 'experienced', label: 'Experienced: several years' },
    ],
  },
  {
    key: 'flexibility',
    label: 'Flexibility',
    help: 'Standing with straight legs, how far can you reach down?',
    options: [
      { value: 'low', label: 'Knees or shins' },
      { value: 'medium', label: 'Ankles or toes' },
      { value: 'high', label: 'Palms on the floor' },
    ],
  },
]

function emptyMeasurementsForm() {
  return {
    height_cm: null,
    inseam_cm: null,
    arm_span_cm: null,
    shoulder_width_cm: null,
    weight_kg: null,
    riding_style: 'sport',
    flexibility: 'medium',
    experience: 'some',
    pain: [],
  }
}

const PAIN = [
  { value: 'back', label: 'Lower back' },
  { value: 'neck', label: 'Neck or shoulders' },
  { value: 'hands', label: 'Hands or wrists (numbness, pain)' },
  { value: 'knees', label: 'Knees' },
  { value: 'saddle', label: 'Saddle area (pain, numbness)' },
]

const form = reactive(emptyMeasurementsForm())
const existing = ref(false)
const msg = ref('')
const error = ref('')
const submitted = ref(false)
const serverErrors = ref({})
const filledFromBrowser = ref(false)
const consent = ref(false)
const consentAt = ref(null)

const check = computed(() => checkMeasurements(form))
// "Required" only after the first save attempt; out-of-range values right away.
const shownErrors = computed(() => {
  const out = { ...serverErrors.value }
  for (const [k, v] of Object.entries(check.value.errors)) {
    if (submitted.value || v !== 'Required.') out[k] = v
  }
  return out
})

function fill(data) {
  const empty = emptyMeasurementsForm()
  for (const k of Object.keys(empty)) form[k] = data?.[k] ?? empty[k]
  // Older saves keep pain as a comma-separated string.
  if (typeof form.pain === 'string') form.pain = form.pain.split(',').filter(Boolean)
  if (!Array.isArray(form.pain)) form.pain = []
}

async function load() {
  if (!auth.user) {
    const local = loadGuestMeasurements()
    if (local) {
      fill(local)
      existing.value = true
    }
    return
  }
  try {
    const { data } = await api.get('/api/body-measurements/me')
    fill(data)
    consentAt.value = data.consent_at ?? null
    existing.value = true
  } catch (e) {
    if (e.response?.status === 404) {
      existing.value = false
      const local = loadGuestMeasurements()
      fill(local)
      filledFromBrowser.value = Boolean(local)
    }
  }
}

async function save() {
  msg.value = ''
  error.value = ''
  serverErrors.value = {}
  submitted.value = true
  if (auth.user && !consentAt.value && !consent.value) {
    serverErrors.value = { consent: 'Tick the box to let us store your measurements in your account.' }
  }
  if (Object.keys(check.value.errors).length || serverErrors.value.consent) {
    error.value = 'Please check the highlighted fields.'
    return
  }
  if (!auth.user) {
    if (saveGuestMeasurements(form)) {
      existing.value = true
      msg.value = 'Saved in this browser.'
      track('measurements_entered', { from: 'measurements' })
    } else {
      error.value = 'Your browser blocked saving. You can still see results on the fit page this time.'
    }
    return
  }
  try {
    const payload = { ...form, consent: consent.value }
    const { data } = existing.value
      ? await api.put('/api/body-measurements/me', payload)
      : await api.post('/api/body-measurements', payload)
    msg.value = existing.value ? 'Updated.' : 'Saved.'
    existing.value = true
    consentAt.value = data.consent_at ?? consentAt.value
    if (filledFromBrowser.value) {
      clearGuestMeasurements()
      filledFromBrowser.value = false
    }
  } catch (e) {
    serverErrors.value = e.response?.data?.errors || {}
    error.value = e.response?.data?.error || 'Save failed'
  }
}

async function remove() {
  if (!confirm('Delete your measurements?')) return
  msg.value = ''
  error.value = ''
  if (!auth.user) {
    clearGuestMeasurements()
    existing.value = false
    fill(null)
    submitted.value = false
    msg.value = 'Deleted from this browser.'
    return
  }
  try {
    await api.delete('/api/body-measurements/me')
    existing.value = false
    consentAt.value = null
    consent.value = false
    fill(null)
    submitted.value = false
    msg.value = 'Deleted.'
  } catch (e) {
    error.value = e.response?.data?.error || 'Delete failed'
  }
}

onMounted(load)
</script>
