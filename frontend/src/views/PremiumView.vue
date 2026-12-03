<template>
  <PageHeader eyebrow="Sizing report · Premium" title="Dial it in">
    <template #lead>
      The free size check tells you which size fits. The report is about the bike you ride today: part by part, what to
      keep, what to adjust for free and what to replace, with the exact target and the reason. Saddle height and setback,
      stem, spacers, bar width and crank length, and whether the frame itself is the right size.
    </template>
  </PageHeader>
  <div class="premium-page">
    <div v-if="paySuccess" class="alert alert-success mb-4" role="status">
      <strong>Payment received, thank you.</strong> {{ paySuccess }}
    </div>
    <div v-if="cancelled" class="alert alert-warning small mb-4">Checkout was cancelled. You have not been charged.</div>

    <section v-if="auth.user && canMakeReport" class="card mb-4 report-ready">
      <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
          <h2 class="h5 mb-1">Ready to make your report</h2>
          <p class="small text-secondary mb-0">
            <template v-if="status?.premium">Your pass runs until {{ formatDate(status.premium_until) }}: make as many as you like.</template>
            <template v-else>You have {{ status?.report_credits }} report{{ status?.report_credits === 1 ? '' : 's' }} to use.</template>
            It uses the measurements saved in <router-link to="/body-measurements">your profile</router-link> and your bike
            under <router-link to="/my-bikes">My bikes</router-link> (model, size, and the stem, bar, crank and saddle setup).
          </p>
        </div>
        <button type="button" class="btn btn-primary" :disabled="making" @click="makeReport">
          {{ making ? 'Making your report…' : 'Make my report' }}
        </button>
      </div>
      <div v-if="makeError" class="alert alert-danger small m-3 mt-0">{{ makeError }}</div>
    </section>

    <section class="sample-strip mb-4">
      <div>
        <span class="rl-eyebrow">See before you buy</span>
        <p class="mb-0">
          Open a full sample report for an example rider on their own Trek Domane: frame size, saddle height and setback, stem,
          bar width and crank length, each with keep, adjust or replace, the target and why.
        </p>
      </div>
      <router-link to="/sample-report" class="btn btn-outline-dark">Open the sample report →</router-link>
    </section>

    <div class="row g-4 align-items-stretch mb-4">
      <div v-for="plan in plans" :key="plan.key" class="col-lg-6">
        <article class="plan h-100" :class="{ 'plan--dark': plan.key === 'pass' }">
          <div class="p-4 p-lg-5 d-flex flex-column h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <h2 class="plan__title">{{ plan.title }}</h2>
              <span v-if="plan.key === 'pass'" class="plan__flag">Best value</span>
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
              {{ loading === plan.key ? 'Opening checkout…' : auth.user ? 'Buy ' + plan.short : 'Log in to buy' }}
            </button>
          </div>
        </article>
      </div>
    </div>

    <div v-if="auth.user" class="form-check small mb-2">
      <input id="premium-agree" v-model="agreed" class="form-check-input" type="checkbox" />
      <label class="form-check-label" for="premium-agree">
        I agree to the <router-link to="/terms">terms</router-link> and ask for my purchase to start straight away. I
        understand that I then lose the legal 14-day right of withdrawal; the 30-day money-back promise below still applies.
      </label>
    </div>
    <div v-if="error" class="alert alert-danger small">{{ error }}</div>

    <section class="plan-fine small text-secondary mt-4">
      <p class="mb-2"><strong class="text-body">30-day money-back promise.</strong> Not happy with your report? Email
        <a :href="'mailto:' + SITE.contactEmail">{{ SITE.contactEmail }}</a> within 30 days of paying and we refund you in full.</p>
      <p class="mb-2">One-time payments through Stripe. Nothing renews automatically. Buying the pass while one is running adds
        6 months to the end date.</p>
      <p class="mb-0">The report is an estimate from your measurements and the brands' published geometry, not a professional
        bike fit.</p>
    </section>

    <section class="premium-faq mt-5">
      <span class="rl-eyebrow">Questions</span>
      <h2 class="premium-faq__title">Before you buy</h2>
      <details v-for="q in faq" :key="q.q" class="premium-faq__item">
        <summary>{{ q.q }}</summary>
        <p class="mb-0">{{ q.a }}</p>
      </details>
    </section>

    <section v-if="reports.length" class="mt-4">
      <h2 class="h5">Your reports</h2>
      <ul class="list-group">
        <li v-for="r in reports" :key="r.id" class="list-group-item d-flex justify-content-between">
          <router-link :to="'/reports/' + r.id">Sizing report</router-link>
          <span class="small text-secondary">{{ formatDate(r.created_at) }}</span>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'
import { SITE } from '@/siteInfo'
import { track } from '@/utils/track'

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

const plans = [
  {
    key: 'single',
    title: 'One report',
    short: 'one report',
    sub: 'One-time payment.',
    features: [
      'A part-by-part check of the bike you ride today',
      'Keep, adjust or replace for frame size, saddle, stem, bar and cranks',
      'Exact targets, e.g. stem 110 → 90 mm, bar 42 → 40 cm, and why',
      'A parts list in the order to make the changes; ready to print',
    ],
  },
  {
    key: 'pass',
    title: '6-month pass',
    short: 'the pass',
    sub: 'One-time payment for 6 months. Does not renew.',
    features: [
      'As many reports as you like, e.g. for each of your bikes or after changing parts',
      'Setup numbers on every Find my size and Compare result',
      'Up to 10 bikes under My bikes (instead of 3)',
      'New bikes in the catalogue included',
    ],
  },
]

const faq = [
  {
    q: 'Is the free size check not enough?',
    a: 'It tells you which size of each bike fits. The report looks at the bike you already own, part by part: what to keep, what to adjust for free, what to replace and with what, and whether the frame itself is the right size.',
  },
  {
    q: 'How accurate is it?',
    a: 'It uses the brands\' published geometry and a contact-point method (saddle height from inseam, hand position from your height, flexibility and riding style). It is a strong starting point, not a replacement for a professional bike fit.',
  },
  {
    q: 'What if my bike is not in the catalogue?',
    a: 'Add it under My bikes with its stack and reach (on the brand\'s geometry chart) and your stem, bar, crank and saddle numbers. The report then checks it the same way.',
  },
  {
    q: 'Does it renew?',
    a: 'No. Both are one-time payments. The pass simply stops after 6 months.',
  },
  {
    q: 'What if I am not happy with it?',
    a: 'Email us within 30 days and we refund you in full, no questions asked.',
  },
]

const canMakeReport = computed(() => Boolean(status.value?.premium || status.value?.report_credits > 0))

function price(key) {
  const cents = status.value?.products?.[key]?.price_cents ?? (key === 'pass' ? 1900 : 999)
  return new Intl.NumberFormat('en-IE', { style: 'currency', currency: 'EUR' }).format(cents / 100)
}

function formatDate(v) {
  if (!v) return ''
  const d = new Date(String(v).replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })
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
      paySuccess.value = 'You can make your report now.'
    } catch (e) {
      error.value = e.response?.data?.error || 'We could not confirm the payment yet. Refresh this page in a minute.'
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
      error.value = 'Could not open the payment page. Please try again later.'
      return
    }
    window.location.assign(url)
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not open the payment page. Please try again later.'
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
    makeError.value = e.response?.data?.error || 'Could not make the report.'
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
