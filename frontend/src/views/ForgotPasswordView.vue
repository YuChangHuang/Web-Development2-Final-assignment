<template>
  <AuthLayout :eyebrow="t('auth.account')" :title="t('meta.forgot-password.title')">
    <template #foot>{{ t('auth.remembered') }} <router-link to="/login">{{ t('nav.login') }}</router-link>.</template>
    <div v-if="done" class="alert alert-success" role="status">{{ $srv(done) }}</div>
    <form v-else @submit.prevent="submit">
      <p class="small text-secondary">{{ t('auth.forgotHelp') }}</p>
      <div class="mb-3">
        <label class="form-label" for="forgot-email">{{ t('auth.email') }}</label>
        <input id="forgot-email" v-model.trim="email" type="email" required class="form-control" autocomplete="email" />
      </div>
      <div v-if="error" class="alert alert-danger py-2">{{ error }}</div>
      <button type="submit" class="btn btn-primary w-100" :disabled="sending">{{ sending ? t('auth.sending') : t('auth.sendLink') }}</button>
    </form>
  </AuthLayout>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { ref } from 'vue'
import AuthLayout from '@/components/AuthLayout.vue'
import api from '@/api/client'

const { t, locale } = useI18n()

const email = ref('')
const sending = ref(false)
const done = ref('')
const error = ref('')

async function submit() {
  sending.value = true
  error.value = ''
  try {
    done.value = (await api.post('/api/auth/forgot', { email: email.value, lang: locale.value })).data.message
  } catch (e) {
    error.value = e.response?.data?.error || t('auth.sendFailed')
  } finally {
    sending.value = false
  }
}
</script>
