<template>
  <section class="fit-fb">
    <h2 class="fit-fb__title">{{ t('fb.title', { model }) }}</h2>
    <p v-if="sent" class="small mb-0">{{ t('fb.thanks') }}</p>
    <form v-else @submit.prevent="send">
      <p class="small text-secondary mb-2">{{ t('fb.ask') }}</p>
      <div class="d-flex flex-wrap gap-2 align-items-end">
        <label class="fit-fb__field">
          <span>{{ t('fb.mySize') }}</span>
          <select v-model="bikeId" class="form-select form-select-sm" required>
            <option :value="null" disabled>{{ t('fb.pick') }}</option>
            <option v-for="s in sizes" :key="s.id" :value="s.id">{{ s.frame_size }}</option>
          </select>
        </label>
        <div class="d-flex flex-wrap gap-1" role="group" :aria-label="t('fb.how')">
          <button
            v-for="a in ANSWERS"
            :key="a.value"
            type="submit"
            class="btn btn-sm btn-outline-dark"
            :disabled="!bikeId || sending"
            @click="answer = a.value"
          >
            {{ t('fb.answer.' + a.value) }}
          </button>
        </div>
      </div>
      <p class="small text-secondary mt-2 mb-0">
        {{ t('fb.anon') }} <template v-if="hasMeasurements">{{ t('fb.includes') }}</template>
      </p>
      <p v-if="error" class="small text-danger mt-1 mb-0">{{ error }}</p>
    </form>
  </section>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, ref } from 'vue'
import api from '@/api/client'
import { loadGuestMeasurements } from '@/utils/measurements'

const { t } = useI18n()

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
    error.value = e.response?.data?.error || t('common.sendFailed')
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
