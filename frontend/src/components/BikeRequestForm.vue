<template>
  <section class="bike-req">
    <span class="rl-eyebrow">Missing a bike?</span>
    <h2 class="bike-req__title">Tell us which one</h2>
    <p v-if="sent" class="mb-0">Thanks. We add the most requested bikes first.</p>
    <form v-else class="row g-2 align-items-end" @submit.prevent="send">
      <div class="col-sm-3">
        <label class="form-label small mb-1" for="req-brand">Brand</label>
        <input id="req-brand" v-model.trim="brand" class="form-control" maxlength="60" required placeholder="e.g. Canyon" />
      </div>
      <div class="col-sm-4">
        <label class="form-label small mb-1" for="req-model">Model</label>
        <input id="req-model" v-model.trim="model" class="form-control" maxlength="100" required placeholder="e.g. Endurace CF 7" />
      </div>
      <div class="col-sm-3">
        <label class="form-label small mb-1" for="req-note">Year or note (optional)</label>
        <input id="req-note" v-model.trim="note" class="form-control" maxlength="300" />
      </div>
      <div class="col-sm-2">
        <button type="submit" class="btn btn-primary w-100" :disabled="sending">Send</button>
      </div>
      <p v-if="error" class="small text-danger mb-0">{{ error }}</p>
      <p class="small text-secondary mb-0">Anonymous: we only store the bike you name.</p>
    </form>
  </section>
</template>

<script setup>
import { ref } from 'vue'
import api from '@/api/client'

const brand = ref('')
const model = ref('')
const note = ref('')
const sending = ref(false)
const sent = ref(false)
const error = ref('')

async function send() {
  sending.value = true
  error.value = ''
  try {
    await api.post('/api/bike-requests', { brand: brand.value, model: model.value, note: note.value })
    sent.value = true
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not send. Please try again.'
  } finally {
    sending.value = false
  }
}
</script>

<style scoped>
.bike-req {
  margin-top: clamp(40px, 5vw, 64px);
  padding: 20px 22px;
  background: var(--rl-mist);
}
.bike-req__title {
  margin: 4px 0 12px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(24px, 2.6vw, 32px);
}
</style>
