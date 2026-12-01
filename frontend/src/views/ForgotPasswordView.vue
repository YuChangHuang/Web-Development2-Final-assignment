<template>
  <AuthLayout eyebrow="Account" title="Forgot password">
    <template #foot>Remembered it? <router-link to="/login">Log in</router-link>.</template>
    <div v-if="done" class="alert alert-success" role="status">{{ done }}</div>
    <form v-else @submit.prevent="submit">
      <p class="small text-secondary">Enter the email of your account and we send you a link to choose a new password.</p>
      <div class="mb-3">
        <label class="form-label" for="forgot-email">Email</label>
        <input id="forgot-email" v-model.trim="email" type="email" required class="form-control" autocomplete="email" />
      </div>
      <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
      <button type="submit" class="btn btn-primary w-100" :disabled="sending">{{ sending ? 'Sending…' : 'Send me a link' }}</button>
    </form>
  </AuthLayout>
</template>

<script setup>
import { ref } from 'vue'
import AuthLayout from '@/components/AuthLayout.vue'
import api from '@/api/client'

const email = ref('')
const sending = ref(false)
const done = ref('')
const error = ref('')

async function submit() {
  sending.value = true
  error.value = ''
  try {
    done.value = (await api.post('/api/auth/forgot', { email: email.value })).data.message
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not send the link. Please try again.'
  } finally {
    sending.value = false
  }
}
</script>
