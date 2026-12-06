<template>
  <AuthLayout :eyebrow="t('auth.account')" :title="t('auth.newPassword')">
    <template #foot>{{ t('auth.expired') }} <router-link to="/forgot-password">{{ t('auth.askNew') }}</router-link>.</template>
    <form @submit.prevent="submit">
      <div class="mb-3">
        <label class="form-label" for="reset-password">{{ t('auth.newPassword') }}</label>
        <input id="reset-password" v-model="password" type="password" required minlength="8" class="form-control" autocomplete="new-password" />
        <div class="form-text">{{ t('auth.atLeast8') }}</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="reset-repeat">{{ t('auth.repeat') }}</label>
        <input id="reset-repeat" v-model="repeat" type="password" required minlength="8" class="form-control" autocomplete="new-password" />
      </div>
      <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
      <button type="submit" class="btn btn-primary w-100" :disabled="saving || !token">
        {{ saving ? t('auth.saving') : t('auth.saveLogin') }}
      </button>
      <p v-if="!token" class="small text-danger mt-2 mb-0">{{ t('auth.needsLink') }}</p>
    </form>
  </AuthLayout>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AuthLayout from '@/components/AuthLayout.vue'
import api, { setToken } from '@/api/client'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()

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
    error.value = t('auth.notSame')
    return
  }
  saving.value = true
  try {
    const { data } = await api.post('/api/auth/reset', { token, password: password.value })
    setToken(data.token)
    auth.user = data.user
    router.replace('/account')
  } catch (e) {
    error.value = e.response?.data?.error || t('auth.saveFailed')
  } finally {
    saving.value = false
  }
}
</script>
