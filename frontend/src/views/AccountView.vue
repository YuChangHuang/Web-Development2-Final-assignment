<template>
  <PageHeader compact eyebrow="Account" :title="auth.user?.username || 'Your account'" lead="Your details, sizing pass and saved data." />
  <div class="row">
    <div class="col-lg-7">

      <section class="card mb-4">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">Username</dt>
            <dd class="col-sm-8">{{ auth.user?.username }}</dd>
            <dt class="col-sm-4">Email</dt>
            <dd class="col-sm-8">{{ auth.user?.email }}</dd>
            <dt class="col-sm-4">Sizing pass</dt>
            <dd class="col-sm-8">
              <template v-if="auth.isPremium && auth.user?.premium_until">until {{ formatDate(auth.user.premium_until) }}</template>
              <template v-else>None</template>
            </dd>
            <dt class="col-sm-4">Reports to use</dt>
            <dd class="col-sm-8 mb-0">
              {{ auth.user?.report_credits ?? 0 }} · <router-link to="/premium">Your reports</router-link>
            </dd>
          </dl>
        </div>
      </section>

      <section class="card mb-4">
        <div class="card-body">
          <h2 class="h5">Download your data</h2>
          <p class="small text-secondary">
            A file with everything we store about you: your account, measurements, bikes and payments.
          </p>
          <button type="button" class="btn btn-primary" :disabled="exporting" @click="download">
            {{ exporting ? 'Preparing…' : 'Download my data' }}
          </button>
          <div v-if="exportError" class="alert alert-danger small mt-3 mb-0">{{ exportError }}</div>
        </div>
      </section>

      <section class="card border-danger">
        <div class="card-body">
          <h2 class="h5">Delete your account</h2>
          <p class="small text-secondary">
            This deletes your account, measurements and bikes straight away and cannot be undone. Payment records are kept,
            without your name or email, because tax law requires it.
            <template v-if="auth.isPremium"> Pass time you have left is not refunded.</template>
          </p>
          <form @submit.prevent="removeAccount">
            <label for="acc-password" class="form-label">Enter your password to confirm</label>
            <input id="acc-password" v-model="password" type="password" class="form-control mb-3" autocomplete="current-password" required />
            <button type="submit" class="btn btn-danger" :disabled="!password || deleting">
              {{ deleting ? 'Deleting…' : 'Delete my account' }}
            </button>
          </form>
          <div v-if="deleteError" class="alert alert-danger small mt-3 mb-0">{{ deleteError }}</div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { clearGuestMeasurements } from '@/utils/measurements'

const auth = useAuthStore()
const exporting = ref(false)
const exportError = ref('')
const password = ref('')
const deleting = ref(false)
const deleteError = ref('')

function formatDate(v) {
  const d = new Date(String(v).replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })
}

async function download() {
  exporting.value = true
  exportError.value = ''
  try {
    const { data } = await api.get('/api/account/export')
    const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = 'ride-lab-my-data.json'
    document.body.appendChild(a)
    a.click()
    a.remove()
    URL.revokeObjectURL(url)
  } catch (e) {
    exportError.value = e.response?.data?.error || 'Could not prepare your data. Please try again.'
  } finally {
    exporting.value = false
  }
}

async function removeAccount() {
  if (!confirm('Delete your account and all its data? This cannot be undone.')) return
  deleting.value = true
  deleteError.value = ''
  try {
    await api.delete('/api/account', { data: { password: password.value } })
    clearGuestMeasurements()
    auth.logout()
    window.location.href = '/'
  } catch (e) {
    deleteError.value = e.response?.data?.error || 'Could not delete your account.'
  } finally {
    deleting.value = false
  }
}
</script>
