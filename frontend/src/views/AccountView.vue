<template>
  <PageHeader compact :eyebrow="t('auth.account')" :title="auth.user?.username || t('nav.account')" :lead="t('acc.lead')" />
  <div class="row">
    <div class="col-lg-7">

      <section class="card mb-4">
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-4">{{ t('auth.username') }}</dt>
            <dd class="col-sm-8">{{ auth.user?.username }}</dd>
            <dt class="col-sm-4">{{ t('auth.email') }}</dt>
            <dd class="col-sm-8">{{ auth.user?.email }}</dd>
            <dt class="col-sm-4">{{ t('acc.pass') }}</dt>
            <dd class="col-sm-8">
              <template v-if="auth.isPremium && auth.user?.premium_until">{{ t('acc.until', { date: formatDate(auth.user.premium_until) }) }}</template>
              <template v-else>{{ t('acc.none') }}</template>
            </dd>
            <dt class="col-sm-4">{{ t('acc.toUse') }}</dt>
            <dd class="col-sm-8 mb-0">
              {{ auth.user?.report_credits ?? 0 }} · <router-link to="/premium">{{ t('prem.yourReports') }}</router-link>
            </dd>
          </dl>
        </div>
      </section>

      <section class="card mb-4">
        <div class="card-body">
          <h2 class="h5">{{ t('acc.download') }}</h2>
          <p class="small text-secondary">
            {{ t('acc.downloadText') }}
          </p>
          <button type="button" class="btn btn-primary" :disabled="exporting" @click="download">
            {{ exporting ? t('acc.preparing') : t('acc.downloadBtn') }}
          </button>
          <div v-if="exportError" class="alert alert-danger small mt-3 mb-0">{{ exportError }}</div>
        </div>
      </section>

      <section class="card border-danger">
        <div class="card-body">
          <h2 class="h5">{{ t('acc.deleteH') }}</h2>
          <p class="small text-secondary">
            {{ t('acc.deleteText') }}
            <template v-if="auth.isPremium"> {{ t('acc.noRefund') }}</template>
          </p>
          <form @submit.prevent="removeAccount">
            <label for="acc-password" class="form-label">{{ t('acc.confirmPw') }}</label>
            <input id="acc-password" v-model="password" type="password" class="form-control mb-3" autocomplete="current-password" required />
            <button type="submit" class="btn btn-danger" :disabled="!password || deleting">
              {{ deleting ? t('acc.deleting') : t('acc.deleteBtn') }}
            </button>
          </form>
          <div v-if="deleteError" class="alert alert-danger small mt-3 mb-0">{{ deleteError }}</div>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { localeTag } from '@/i18n'
import { ref } from 'vue'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { clearGuestMeasurements } from '@/utils/measurements'

const { t } = useI18n()

const auth = useAuthStore()
const exporting = ref(false)
const exportError = ref('')
const password = ref('')
const deleting = ref(false)
const deleteError = ref('')

function formatDate(v) {
  const d = new Date(String(v).replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric' })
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
    exportError.value = e.response?.data?.error || t('acc.exportFailed')
  } finally {
    exporting.value = false
  }
}

async function removeAccount() {
  if (!confirm(t('acc.confirmDelete'))) return
  deleting.value = true
  deleteError.value = ''
  try {
    await api.delete('/api/account', { data: { password: password.value } })
    clearGuestMeasurements()
    auth.logout()
    window.location.href = '/'
  } catch (e) {
    deleteError.value = e.response?.data?.error || t('acc.deleteFailed')
  } finally {
    deleting.value = false
  }
}
</script>
