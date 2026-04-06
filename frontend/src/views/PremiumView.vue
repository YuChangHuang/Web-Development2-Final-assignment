<template>
  <div class="premium-page">
    <div v-if="paySuccess" class="alert alert-success border-0 rounded-0 mb-4 py-3 shadow-sm" role="status">
      <strong>Payment successful.</strong>
      Premium is now active on your account.
    </div>
    <section class="premium-hero p-4 p-lg-5 mb-4 mb-lg-5 text-white">
      <p class="premium-hero-eyebrow text-uppercase small mb-2">Ride Lab · Membership</p>
      <h1 class="display-6 fw-semibold mb-3">Plans built for serious riders</h1>
      <p class="lead premium-hero-lead mb-0 col-lg-9">
        Compare geometry with confidence, keep every bike’s story in one place, and upgrade when you need deeper insight —
        not before.
      </p>
    </section>

    <div class="row g-4 align-items-stretch mb-4">
      <div class="col-lg-6">
        <article class="card premium-tier h-100 border">
          <div class="card-body p-4 p-lg-5 d-flex flex-column">
            <header class="mb-4">
              <h2 class="h4 fw-semibold mb-1">Free</h2>
              <p class="display-5 fw-light mb-0">€0</p>
              <p class="small text-secondary mt-2 mb-0">Core tools for planning your next ride.</p>
            </header>
            <ul class="list-unstyled premium-list flex-grow-1 mb-0">
              <li v-for="(line, i) in freeFeatures" :key="'f' + i">
                <span class="premium-list-mark" aria-hidden="true">✓</span>
                <span>{{ line }}</span>
              </li>
            </ul>
            <footer class="mt-4 pt-3 border-top small text-secondary">Included with every account.</footer>
          </div>
        </article>
      </div>

      <div class="col-lg-6">
        <article class="card premium-tier premium-tier-highlight h-100 border-0 text-white">
          <div class="card-body p-4 p-lg-5 d-flex flex-column">
            <header class="mb-4">
              <h2 class="h4 fw-semibold mb-1">Premium</h2>
              <p class="display-5 fw-light mb-1">{{ priceDisplay }}</p>
              <p class="small premium-muted mb-0">
                One-time payment · 1 year access. Secure checkout with Stripe (use test cards in demo environments).
              </p>
            </header>
            <p class="small premium-muted mb-3">Everything in Free, plus:</p>
            <ul class="list-unstyled premium-list premium-list-on-dark flex-grow-1 mb-4">
              <li v-for="(line, i) in premiumFeatures" :key="'p' + i">
                <span class="premium-list-mark premium-list-mark-light" aria-hidden="true">✓</span>
                <span>{{ line }}</span>
              </li>
            </ul>

            <div v-if="auth.isPremium" class="mt-auto">
              <div class="d-flex align-items-center gap-2 mb-3 p-3 premium-active-banner">
                <span class="premium-dot" aria-hidden="true" />
                <div>
                  <strong>Active</strong>
                  <span v-if="status?.premium_until" class="d-block small premium-muted">
                    Valid through {{ status.premium_until }}
                  </span>
                  <span v-else class="d-block small premium-muted">Your subscription is active.</span>
                </div>
              </div>
              <button type="button" class="btn w-100 py-2 premium-btn premium-btn-muted" disabled>
                You’re on Premium
              </button>
            </div>
            <div v-else class="mt-auto">
              <div v-if="cancelled" class="alert alert-warning border-0 rounded-0 small mb-3 py-2">Checkout was cancelled.</div>
              <div v-if="error" class="alert alert-danger border-0 rounded-0 small mb-3 py-2">{{ error }}</div>
              <button
                type="button"
                class="btn w-100 py-3 fw-semibold premium-btn premium-btn-upgrade premium-cta"
                :disabled="loading"
                @click="startCheckout"
              >
                {{ loading ? 'Opening checkout…' : 'Upgrade to Premium' }}
              </button>
              <p class="small premium-muted text-center mt-3 mb-0">
                You’ll return here after payment; we confirm your session server-side before unlocking features.
              </p>
            </div>
          </div>
        </article>
      </div>
    </div>

    <section class="premium-footnote p-3 p-md-4 small text-secondary">
      <p class="mb-2 fw-medium text-body">What changes in the app?</p>
      <ul class="mb-0 ps-3">
        <li>Higher saved bike setup limit (10 vs 3).</li>
        <li>Richer fit notes on Compare when your profile and measurements allow.</li>
        <li>More detailed tyre-pressure guidance strings where Premium logic applies.</li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import { loadStripe } from '@stripe/stripe-js'
import { computed, onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import { useAuthStore } from '@/stores/auth'

/**
 * Stripe-hosted Checkout: server creates a Session, browser must open session.url
 * (or use stripe.redirectToCheckout({ sessionId })). See:
 * https://docs.stripe.com/checkout/quickstart
 * https://docs.stripe.com/js/checkout/redirect_to_checkout
 */

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const loading = ref(false)
const error = ref('')
const status = ref(null)
const cancelled = ref(false)
const paySuccess = ref(false)

/** Matches backend Config / Stripe inline price (default €4.99). */
const priceDisplay = computed(() => {
  const cents = status.value?.checkout_amount_cents ?? 499
  try {
    const cur = (status.value?.checkout_currency || 'EUR').toUpperCase()
    return new Intl.NumberFormat('nl-NL', { style: 'currency', currency: cur }).format(cents / 100)
  } catch {
    return `€${(cents / 100).toFixed(2)}`
  }
})

const freeFeatures = [
  'Up to 3 personal bike setups',
  'Bike catalogue, compare & rankings',
  'Tyre pressure calculator',
  'Body measurements for basic fit scoring',
]

const premiumFeatures = [
  'Up to 10 saved setups',
  'Advanced compare notes (stack / reach detail) when unlocked',
  'Extended tyre-pressure coaching copy',
  'Priority use of premium-only ranking & compare hints',
]

async function loadPremiumStatus() {
  try {
    const { data } = await api.get('/api/premium/status')
    status.value = data
  } catch {
    /* optional */
  }
}

onMounted(async () => {
  await loadPremiumStatus()

  const sid = route.query.session_id
  if (typeof sid === 'string' && sid.length > 0) {
    try {
      await api.post('/api/premium/verify-session', { session_id: sid })
      await auth.fetchMe()
      paySuccess.value = true
    } catch (e) {
      error.value =
        e.response?.data?.error ||
        'Payment could not be confirmed. If you were charged, contact support with your receipt.'
    } finally {
      await router.replace({ path: '/premium' })
    }
    await loadPremiumStatus()
    return
  }

  if (route.query.cancelled != null && String(route.query.cancelled) !== '') {
    cancelled.value = true
    await router.replace({ path: '/premium' })
  }
})

async function publishableKey() {
  if (status.value?.stripe_publishable_key) {
    return status.value.stripe_publishable_key
  }
  const { data } = await api.get('/api/premium/status')
  status.value = data
  return data?.stripe_publishable_key || ''
}

async function startCheckout() {
  loading.value = true
  error.value = ''
  try {
    const { data } = await api.post('/api/premium/checkout-session', {}, { timeout: 45000 })
    if (!data || typeof data !== 'object') {
      error.value = 'Invalid response from server (expected JSON). Check Network tab / PHP output.'
      return
    }
    if (data.error && typeof data.error === 'string') {
      error.value = data.error
      return
    }
    const url = typeof data.url === 'string' ? data.url : ''
    const sessionId = typeof data.session_id === 'string' ? data.session_id : ''
    if (!url && !sessionId) {
      error.value = 'Server did not return url or session_id. Rebuild the PHP image (display_errors must not break JSON).'
      return
    }

    const pk = await publishableKey()
    if (pk && sessionId) {
      const stripe = await loadStripe(pk)
      if (stripe) {
        const result = await stripe.redirectToCheckout({ sessionId })
        if (result?.error) {
          if (url) {
            window.location.assign(url)
            return
          }
          error.value = result.error.message || 'Could not open Stripe Checkout'
        }
        return
      }
    }

    if (url) {
      window.location.assign(url)
      return
    }
    error.value = 'Missing Stripe publishable key. Set STRIPE_PUBLISHABLE_KEY on the server.'
  } catch (e) {
    const msg = String(e?.message || '')
    const timedOut = e?.code === 'ECONNABORTED' || /timeout/i.test(msg)
    error.value = timedOut
      ? 'Request timed out. Your server may be unable to reach Stripe (api.stripe.com). Check firewall/VPN or try another network.'
      : e.response?.data?.error || msg || 'Could not start checkout'
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.premium-page {
  max-width: 1040px;
  margin-left: auto;
  margin-right: auto;
}

.premium-hero {
  /* Match global .card / layout: square corners (see app/public/assets/css/main.css) */
  border-radius: 0;
  background: linear-gradient(145deg, #0f0f12 0%, #1a1a22 48%, #0c0c10 100%);
  border: 1px solid rgba(255, 255, 255, 0.06);
  box-shadow: none;
}

.premium-hero-eyebrow {
  letter-spacing: 0.12em;
  color: rgba(255, 255, 255, 0.45);
}

.premium-hero-lead {
  color: rgba(255, 255, 255, 0.72);
  font-size: 1.05rem;
  line-height: 1.65;
}

.premium-tier {
  border-radius: 0;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

.premium-tier:not(.premium-tier-highlight):hover {
  border-color: #000 !important;
  box-shadow: 0 12px 32px rgba(0, 0, 0, 0.06);
}

.premium-tier-highlight {
  background: linear-gradient(160deg, #16161c 0%, #0a0a0d 100%);
  border: 1px solid rgba(255, 255, 255, 0.08) !important;
  box-shadow: none;
  border-radius: 0;
}

.premium-muted {
  color: rgba(255, 255, 255, 0.55);
}

.premium-tier-highlight .text-secondary {
  color: rgba(255, 255, 255, 0.5) !important;
}

.premium-list li {
  display: flex;
  gap: 0.65rem;
  align-items: flex-start;
  margin-bottom: 0.85rem;
  line-height: 1.45;
  font-size: 0.95rem;
}

.premium-list li:last-child {
  margin-bottom: 0;
}

.premium-list-mark {
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 1.25rem;
  height: 1.25rem;
  margin-top: 0.1rem;
  border-radius: 0;
  background: #000;
  color: #fff;
  font-size: 0.65rem;
  line-height: 1;
}

.premium-list-on-dark .premium-list-mark-light {
  background: rgba(255, 255, 255, 0.15);
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.25);
  border-radius: 0;
}

.premium-cta {
  letter-spacing: 0.02em;
}

/*
 * Global ride-lab.css sets .btn { background: transparent; color: #000 } — on dark cards
 * that makes "Upgrade" nearly invisible. Force high-contrast styles inside Premium card.
 */
.premium-tier-highlight .premium-btn {
  border-radius: 0 !important;
}

.premium-tier-highlight .premium-btn-upgrade {
  background: linear-gradient(180deg, #ffffff 0%, #f0f0f2 100%) !important;
  color: #0a0a0d !important;
  border: 2px solid rgba(255, 255, 255, 0.95) !important;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.35);
}

.premium-tier-highlight .premium-btn-upgrade:hover:not(:disabled) {
  background: #ffffff !important;
  color: #000 !important;
  filter: brightness(1.03);
}

.premium-tier-highlight .premium-btn-upgrade:disabled {
  opacity: 0.75;
  cursor: wait;
}

.premium-tier-highlight .premium-btn-muted {
  background: rgba(255, 255, 255, 0.12) !important;
  color: rgba(255, 255, 255, 0.92) !important;
  border: 1px solid rgba(255, 255, 255, 0.35) !important;
}

.premium-active-banner {
  background: rgba(255, 255, 255, 0.08);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 0;
}

.premium-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: #5bd37a;
  box-shadow: 0 0 0 4px rgba(91, 211, 122, 0.25);
  flex-shrink: 0;
  margin-top: 0.35rem;
}

.premium-footnote {
  background: #fafafa;
  border: 1px solid #e8e8e8;
  border-radius: 0;
}
</style>
