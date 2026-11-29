<template>
  <div class="row">
    <div class="col-lg-6">
      <h1 class="h2 mb-2">Body measurements</h1>
      <p class="text-secondary small mb-4">One profile per account. Update or save your measurements below.</p>

      <form class="card" @submit.prevent="save">
        <div class="card-body">
          <div v-for="f in fields" :key="f.key" class="row mb-3">
            <label :for="'m-' + f.key" class="col-sm-5 col-form-label">{{ f.label }}</label>
            <div class="col-sm-7">
              <input :id="'m-' + f.key" v-model.number="form[f.key]" type="number" step="0.1" class="form-control" />
              <div v-if="f.help" class="form-text">{{ f.help }}</div>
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
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '@/api/client'

const fields = [
  { key: 'height_cm', label: 'Height (cm)', help: 'Barefoot, standing against a wall.' },
  {
    key: 'inseam_cm',
    label: 'Inseam (cm)',
    help: 'Barefoot, back to a wall: press a book up firmly between your legs and measure from its top edge to the floor.',
  },
  { key: 'arm_span_cm', label: 'Arm span (cm)', help: 'Arms straight out to the sides, fingertip to fingertip.' },
  { key: 'shoulder_width_cm', label: 'Shoulder width (cm)', help: 'Across the bony points at the top of both shoulders.' },
  { key: 'weight_kg', label: 'Weight (kg)', help: 'Optional. Used for tyre pressure.' },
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
  }
}

const form = reactive(emptyMeasurementsForm())
const existing = ref(false)
const msg = ref('')
const error = ref('')

async function load() {
  try {
    const { data } = await api.get('/api/body-measurements/me')
    Object.assign(form, {
      height_cm: data.height_cm ?? null,
      inseam_cm: data.inseam_cm ?? null,
      arm_span_cm: data.arm_span_cm ?? null,
      shoulder_width_cm: data.shoulder_width_cm ?? null,
      weight_kg: data.weight_kg ?? null,
      riding_style: data.riding_style ?? 'sport',
      flexibility: data.flexibility ?? 'medium',
    })
    existing.value = true
  } catch (e) {
    if (e.response?.status === 404) {
      existing.value = false
      Object.assign(form, emptyMeasurementsForm())
    }
  }
}

async function save() {
  msg.value = ''
  error.value = ''
  try {
    if (existing.value) {
      await api.put('/api/body-measurements/me', { ...form })
      msg.value = 'Updated.'
    } else {
      await api.post('/api/body-measurements', { ...form })
      existing.value = true
      msg.value = 'Saved.'
    }
  } catch (e) {
    error.value = e.response?.data?.error || 'Save failed'
  }
}

async function remove() {
  if (!confirm('Delete measurements?')) return
  try {
    await api.delete('/api/body-measurements/me')
    existing.value = false
    Object.assign(form, emptyMeasurementsForm())
    msg.value = 'Deleted.'
  } catch (e) {
    error.value = e.response?.data?.error || 'Delete failed'
  }
}

onMounted(load)
</script>
