<template>
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
      <h1 class="h2 mb-4">Create account</h1>
      <form class="card" @submit.prevent="submit">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input v-model="username" required class="form-control" autocomplete="username" />
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input v-model="email" type="email" required class="form-control" autocomplete="email" />
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input v-model="password" type="password" required minlength="6" class="form-control" autocomplete="new-password" />
          </div>
          <div v-if="auth.error" class="alert alert-danger py-2">{{ auth.error }}</div>
          <button type="submit" class="btn btn-primary w-100" :disabled="auth.loading">
            {{ auth.loading ? 'Please wait…' : 'Register' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const username = ref('')
const email = ref('')
const password = ref('')

async function submit() {
  const ok = await auth.register(username.value, email.value, password.value)
  if (ok) router.push('/')
}
</script>
