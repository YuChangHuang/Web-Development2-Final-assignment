<template>
  <PageHeader :eyebrow="t('prem.eyebrow')" :title="t('prem.title')">
    <template #lead>
      {{ t('prem.lead') }}
    </template>
  </PageHeader>
  <div class="premium-page">
    <div v-if="paySuccess" class="alert alert-success mb-4" role="status">
      <strong>{{ t('prem.paid') }}</strong> {{ paySuccess }}
    </div>
    <div v-if="cancelled" class="alert alert-warning small mb-4">{{ t('prem.cancelled') }}</div>

    <section v-if="auth.user && canMakeReport" class="card mb-4 report-ready">
      <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h2 class="h5 mb-1">{{ t('prem.ready') }}</h2>
          <p class="small text-secondary mb-0">
            <template v-if="status?.premium">{{ t('prem.passUntil', { date: formatDate(status.premium_until) }) }}</template>
            <template v-else>{{ t('prem.credits', { n: status?.report_credits }, status?.report_credits ?? 0) }}</template>
            <i18n-t keypath="prem.uses" scope="global"><template #profile><router-link to="/body-measurements">{{ t('prem.yourProfile') }}</router-link></template><template #bikes><router-link to="/my-bikes">{{ t('nav.myBikes') }}</router-link></template></i18n-t>
          </p>
        </div>
        <button type="button" class="btn btn-primary" :disabled="making" @click="makeReport">
          {{ making ? t('prem.making') : t('prem.make') }}
        </button>
      </div>
      <div v-if="makeError" class="alert alert-danger small m-3 mt-0">{{ makeError }}</div>
    </section>

    <section class="sample-strip mb-4">
      <div>
        <span class="rl-eyebrow">{{ t('prem.seeBefore') }}</span>
        <p class="mb-0">
          {{ t('prem.sampleText') }}
        </p>
      </div>
      <router-link to="/sample-report" class="btn btn-outline-dark">{{ t('prem.openSample') }}</router-link>
    </section>

    <div class="row g-4 align-items-stretch mb-4">
      <div v-for="plan in plans" :key="plan.key" class="col-lg-6">
        <article class="plan h-100" :class="{ 'plan--dark': plan.key === 'pass' }">
          <div class="p-4 p-lg-5 d-flex flex-column h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <h2 class="plan__title">{{ plan.title }}</h2>
              <span v-if="plan.key === 'pass'" class="plan__flag">{{ t('prem.bestValue') }}</span>
            </div>
            <p class="plan__price">{{ price(plan.key) }}</p>
            <p class="plan__sub">{{ plan.sub }}</p>
            <ul class="plan-list flex-grow-1 mb-4">
              <li v-for="(line, i) in plan.features" :key="i">{{ line }}</li>
            </ul>
            <button
              type="button"
              class="btn w-100 py-2"
              :class="plan.key === 'pass' ? 'btn-accent' : 'btn-primary'"
              :disabled="loading !== '' || (auth.user && !agreed)"
              @click="buy(plan.key)"
            >
              {{ loading === plan.key ? t('prem.opening') : auth.user ? t('prem.buy', { what: plan.short }) : t('prem.loginToBuy') }}
            </button>
          </div>
        </article>
      </div>
    </div>

    <div v-if="auth.user" class="form-check small mb-2">
      <input id="premium-agree" v-model="agreed" class="form-check-input" type="checkbox" />
      <label class="form-check-label" for="premium-agree">
        <i18n-t keypath="prem.agree" scope="global"><template #terms><router-link to="/terms">{{ t('prem.terms') }}</router-link></template></i18n-t>
      </label>
    </div>
    <div v-if="error" class="alert alert-danger small">{{ error }}</div>

    <section class="plan-fine small text-secondary mt-4">
      <p class="mb-2"><strong class="text-body">{{ t('prem.moneyBack') }}</strong> <i18n-t keypath="prem.moneyBackText" scope="global"><template #email><a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a></template></i18n-t></p>
      <p class="mb-2">{{ t('prem.oneTime') }}</p>
      <p class="mb-0">{{ t('prem.estimate') }}</p>
    </section>

    <section class="premium-faq mt-5">
      <span class="rl-eyebrow">{{ t('prem.questions') }}</span>
      <h2 class="premium-faq__title">{{ t('prem.before') }}</h2>
      <details v-for="q in faq" :key="q.q" class="premium-faq__item">
        <summary>{{ q.q }}</summary>
        <p class="mb-0">{{ q.a }}</p>
      </details>
    </section>

    <section v-if="reports.length" class="mt-4">
      <h2 class="h5">{{ t('prem.yourReports') }}</h2>
      <ul class="list-group">
        <li v-for="r in reports" :key="r.id" class="list-group-item d-flex justify-content-between">
          <router-link :to="'/reports/' + r.id">{{ t('nav.report') }}</router-link>
          <span class="small text-secondary">{{ formatDate(r.created_at) }}</span>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { localeTag, tl } from '@/i18n'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { SITE } from '@/siteInfo'
import { track } from '@/utils/track'

const { t } = useI18n()

/**
 * Stripe-hosted Checkout: the server creates a Session and the browser opens session.url.
 * The purchase is granted when the buyer returns here (verify-session) or by Stripe's webhook, whichever is first.
 */

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const loading = ref('')
const error = ref('')
const status = ref(null)
const cancelled = ref(false)
const paySuccess = ref('')
const agreed = ref(false)
const reports = ref([])
const making = ref(false)
const makeError = ref('')

const plans = computed(() =>
  ['single', 'pass'].map((key) => ({
    key,
    title: t(`prem.plans.${key}.title`),
    short: t(`prem.plans.${key}.short`),
    sub: t(`prem.plans.${key}.sub`),
    features: tl(`prem.plans.${key}.features`),
  })),
)

const faq = computed(() => [0, 1, 2, 3, 4].map((i) => ({ q: t(`prem.faq[${i}].q`), a: t(`prem.faq[${i}].a`) })))

const canMakeReport = computed(() => Boolean(status.value?.premium || status.value?.report_credits > 0))

function price(key) {
  const cents = status.value?.products?.[key]?.price_cents ?? (key === 'pass' ? 1900 : 999)
  return new Intl.NumberFormat(localeTag(), { style: 'currency', currency: 'EUR' }).format(cents / 100)
}

function formatDate(v) {
  if (!v) return ''
  const d = new Date(String(v).replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric' })
}

async function loadStatus() {
  try {
    status.value = (await api.get('/api/premium/status')).data
  } catch {
    /* prices fall back to the defaults */
  }
  if (auth.user) {
    try {
      reports.value = (await api.get('/api/reports')).data.data || []
    } catch {
      reports.value = []
    }
  }
}

onMounted(async () => {
  const sid = route.query.session_id
  if (typeof sid === 'string' && sid && auth.user) {
    try {
      await api.post('/api/premium/verify-session', { session_id: sid })
      await auth.fetchMe()
      paySuccess.value = t('prem.canNow')
    } catch (e) {
      error.value = e.response?.data?.error || t('prem.notConfirmed')
    }
    await router.replace({ path: '/premium' })
  } else if (route.query.cancelled) {
    cancelled.value = true
    await router.replace({ path: '/premium' })
  }
  await loadStatus()
})

async function buy(product) {
  if (!auth.user) {
    router.push({ name: 'login', query: { redirect: '/premium' } })
    return
  }
  if (!agreed.value) return
  loading.value = product
  error.value = ''
  track('checkout_start', { product })
  try {
    const { data } = await api.post('/api/premium/checkout-session', { product }, { timeout: 45000 })
    const url = typeof data?.url === 'string' ? data.url : ''
    // Only ever leave the site for Stripe's own checkout page.
    if (!/^https:\/\/checkout\.stripe\.com\//.test(url)) {
      error.value = t('prem.noPayPage')
      return
    }
    window.location.assign(url)
  } catch (e) {
    error.value = e.response?.data?.error || t('prem.noPayPage')
  } finally {
    loading.value = ''
  }
}

async function makeReport() {
  making.value = true
  makeError.value = ''
  try {
    const { data } = await api.post('/api/reports')
    track('report_made')
    await auth.fetchMe()
    router.push('/reports/' + data.id)
  } catch (e) {
    makeError.value = e.response?.data?.error || t('prem.makeFailed')
  } finally {
    making.value = false
  }
}
</script>

<style scoped>
.sample-strip {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 18px 20px;
  background: var(--rl-mist);
  border-left: 3px solid var(--rl-accent);
}
.sample-strip > div {
  flex: 1 1 320px;
}
.premium-faq__title {
  margin: 6px 0 12px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(28px, 3.2vw, 40px);
}
.premium-faq__item {
  border-top: 1px solid var(--rl-line);
  padding: 12px 0;
}
.premium-faq__item summary {
  font-weight: 600;
  cursor: pointer;
}
.premium-faq__item p {
  margin-top: 8px;
  color: var(--rl-muted);
}
.premium-page {
  max-width: 1040px;
  margin-left: auto;
  margin-right: auto;
}
.plan {
  border: 1px solid var(--rl-line);
  background: var(--rl-paper);
}
.plan--dark {
  background: var(--rl-night);
  border-color: var(--rl-night);
  color: #fff;
}
.plan__title {
  margin: 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: 34px;
  line-height: 1;
}
.plan--dark .plan__title {
  color: #fff;
}
.plan__flag {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  background: var(--rl-accent);
  color: var(--rl-ink);
  padding: 4px 8px;
}
.plan__price {
  margin: 20px 0 4px;
  font-family: var(--rl-font-mono);
  font-weight: 700;
  font-size: 44px;
  line-height: 1;
}
.plan--dark .plan__price {
  color: var(--rl-accent);
}
.plan__sub {
  margin: 0 0 20px;
  font-size: 14px;
  color: var(--rl-muted-2);
}
.plan--dark .plan__sub {
  color: var(--rl-on-dark-muted);
}
.plan-list {
  list-style: none;
  padding: 16px 0 0;
  border-top: 1px solid var(--rl-line);
}
.plan--dark .plan-list {
  border-top-color: var(--rl-line-dark);
}
.plan-list li {
  position: relative;
  padding-left: 22px;
  margin-bottom: 10px;
  font-size: 15px;
}
.plan-list li::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0.55em;
  width: 10px;
  height: 10px;
  background: var(--rl-accent);
  outline: 1px solid var(--rl-ink);
}
.plan--dark .plan-list li::before {
  outline: none;
}
.plan-fine {
  padding: 20px 24px;
  background: var(--rl-mist);
}
.report-ready {
  border: 2px solid var(--rl-ink);
}
</style>
