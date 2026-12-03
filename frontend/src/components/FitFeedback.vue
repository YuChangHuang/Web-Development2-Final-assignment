<template>
  <section class="fit-fb">
    <h2 class="fit-fb__title">Ride a {{ model }} already?</h2>
    <p v-if="sent" class="small mb-0">Thank you. Answers like yours tell us where our sizing is right and where it is not.</p>
    <form v-else @submit.prevent="send">
      <p class="small text-secondary mb-2">Tell us your size and whether it fits. It helps us check our sizing against real riders.</p>
      <div class="d-flex flex-wrap gap-2 align-items-end">
        <label class="fit-fb__field">
          <span>My size</span>
          <select v-model="bikeId" class="form-select form-select-sm" required>
            <option :value="null" disabled>Pick</option>
            <option v-for="s in sizes" :key="s.id" :value="s.id">{{ s.frame_size }}</option>
          </select>
        </label>
        <div class="d-flex flex-wrap gap-1" role="group" aria-label="How does it fit?">
          <button
            v-for="a in ANSWERS"
            :key="a.value"
            type="submit"
            class="btn btn-sm btn-outline-dark"
            :disabled="!bikeId || sending"
            @click="answer = a.value"
          >
            {{ a.label }}
          </button>
        </div>
      </div>
      <p class="small text-secondary mt-2 mb-0">
        Anonymous. <template v-if="hasMeasurements">We include your height and inseam (rounded), not your name.</template>
      </p>
      <p v-if="error" class="small text-danger mt-1 mb-0">{{ error }}</p>
    </form>
  </section>
</template>

<script setup>
import { computed, ref } from 'vue'
import api from '@/api/client'
import { loadGuestMeasurements } from '@/utils/measurements'

const props = defineProps({
  model: { type: String, required: true },
  /** [{id, frame_size}] */
  sizes: { type: Array, default: () => [] },
  /** The size we recommend to this visitor, if known. */
  predictedId: { type: [Number, String], default: null },
})

const ANSWERS = [
  { value: 'fits', label: 'Fits well' },
  { value: 'too_small', label: 'Too small' },
  { value: 'too_big', label: 'Too big' },
  { value: 'unsure', label: 'Not sure' },
]

const bikeId = ref(null)
const answer = ref('')
const sending = ref(false)
const sent = ref(false)
const error = ref('')
const local = loadGuestMeasurements()
const hasMeasurements = computed(() => Boolean(local?.height_cm && local?.inseam_cm))

async function send() {
  if (!bikeId.value || !answer.value) return
  sending.value = true
  error.value = ''
  try {
    await api.post('/api/feedback/fit', {
      bike_id: bikeId.value,
      answer: answer.value,
      predicted_bike_id: props.predictedId || null,
      height_cm: local?.height_cm ?? null,
      inseam_cm: local?.inseam_cm ?? null,
    })
    sent.value = true
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not send. Please try again.'
  } finally {
    sending.value = false
  }
}
</script>

<style scoped>
.fit-fb {
  margin-top: 28px;
  padding-top: 18px;
  border-top: 1px solid var(--rl-line);
}
.fit-fb__title {
  font-family: var(--rl-font-display);
  font-weight: 800;
  text-transform: uppercase;
  font-size: 20px;
  margin: 0 0 4px;
}
.fit-fb__field {
  display: flex;
  flex-direction: column;
  font-size: 12px;
  color: var(--rl-muted);
  width: 90px;
}
</style>
