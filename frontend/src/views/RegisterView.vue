<template>
  <AuthLayout :eyebrow="t('auth.freeAccount')" :title="t('auth.join')">
    <template #foot>{{ t('auth.already') }} <router-link :to="{ path: '/login', query: back ? { redirect: back } : {} }">{{ t('nav.login') }}</router-link>.</template>
      <form @submit.prevent="submit">
        <div>
          <div class="mb-3">
            <label class="form-label">{{ t('auth.username') }}</label>
            <input v-model="username" required class="form-control" autocomplete="username" />
          </div>
          <div class="mb-3">
            <label class="form-label">{{ t('auth.email') }}</label>
            <input v-model="email" type="email" required class="form-control" autocomplete="email" />
          </div>
          <div class="mb-3">
            <label class="form-label">{{ t('auth.password') }}</label>
            <input v-model="password" type="password" required minlength="8" class="form-control" autocomplete="new-password" />
          </div>
          <div v-if="auth.error" class="alert alert-danger py-2">{{ auth.error }}</div>
          <button type="submit" class="btn btn-primary w-100" :disabled="auth.loading">
            {{ auth.loading ? t('auth.wait') : t('nav.register') }}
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
const email = ref('')
const password = ref('')

async function submit() {
  const ok = await auth.register(username.value, email.value, password.value)
  if (ok) router.push(back || '/')
}
</script>
