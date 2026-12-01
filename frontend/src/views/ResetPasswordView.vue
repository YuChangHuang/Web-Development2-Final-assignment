<template>
  <AuthLayout eyebrow="Account" title="New password">
    <template #foot>Link expired? <router-link to="/forgot-password">Ask for a new one</router-link>.</template>
    <form @submit.prevent="submit">
      <div class="mb-3">
        <label class="form-label" for="reset-password">New password</label>
        <input id="reset-password" v-model="password" type="password" required minlength="8" class="form-control" autocomplete="new-password" />
        <div class="form-text">At least 8 characters.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="reset-repeat">Repeat it</label>
        <input id="reset-repeat" v-model="repeat" type="password" required minlength="8" class="form-control" autocomplete="new-password" />
      </div>
      <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
      <button type="submit" class="btn btn-primary w-100" :disabled="saving || !token">
        {{ saving ? 'Saving…' : 'Save and log in' }}
      </button>
      <p v-if="!token" class="small text-danger mt-2 mb-0">This page needs the link from the email.</p>
    </form>
  </AuthLayout>
</template>

<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AuthLayout from '@/components/AuthLayout.vue'
import api, { setToken } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const token = typeof route.query.token === 'string' ? route.query.token : ''
const password = ref('')
const repeat = ref('')
const saving = ref(false)
const error = ref('')

async function submit() {
  error.value = ''
  if (password.value !== repeat.value) {
    error.value = 'The two passwords are not the same.'
    return
  }
  saving.value = true
  try {
    const { data } = await api.post('/api/auth/reset', { token, password: password.value })
    setToken(data.token)
    auth.user = data.user
    router.replace('/account')
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not save the new password.'
  } finally {
    saving.value = false
  }
}
</script>
