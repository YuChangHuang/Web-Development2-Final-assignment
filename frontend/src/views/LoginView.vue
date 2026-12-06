<template>
  <AuthLayout :eyebrow="t('auth.welcomeBack')" :title="t('nav.login')">
    <template #foot>{{ t('auth.newHere') }} <router-link :to="{ path: '/register', query: back ? { redirect: back } : {} }">{{ t('fit.createAccount') }}</router-link>. {{ t('auth.free') }}</template>
      <form @submit.prevent="submit">
        <div>
          <div class="mb-3">
            <label class="form-label">{{ t('auth.username') }}</label>
            <input v-model="username" required class="form-control" autocomplete="username" />
          </div>
          <div class="mb-3">
            <label class="form-label">{{ t('auth.password') }}</label>
            <input v-model="password" type="password" required class="form-control" autocomplete="current-password" />
            <router-link to="/forgot-password" class="small d-inline-block mt-1">{{ t('auth.forgot') }}</router-link>
          </div>
          <div v-if="auth.error" class="alert alert-danger py-2">{{ auth.error }}</div>
          <button type="submit" class="btn btn-primary w-100" :disabled="auth.loading">
            {{ auth.loading ? t('auth.signingIn') : t('auth.signIn') }}
          </button>
        </div>
      </form>
  </AuthLayout>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import AuthLayout from '@/components/AuthLayout.vue'
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const { t } = useI18n()

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()
/** Back to the page that sent the visitor here (own pages only). */
const back = typeof route.query.redirect === 'string' && /^\/(?!\/)/.test(route.query.redirect) ? route.query.redirect : null
const username = ref('')
const password = ref('')

async function submit() {
  const ok = await auth.login(username.value, password.value)
  if (ok) router.push(back || '/')
}
</script>
