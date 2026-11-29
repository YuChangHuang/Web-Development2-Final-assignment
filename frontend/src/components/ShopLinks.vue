<template>
  <div v-if="safeOffers.length" class="shop-links" :class="{ 'shop-links--compact': compact }">
    <div class="d-flex flex-wrap gap-2">
      <a
        v-for="(offer, i) in safeOffers"
        :key="offer.id"
        :href="offer.url"
        class="btn btn-sm shop-btn"
        :class="{ 'shop-btn--primary': i === 0 }"
        target="_blank"
        rel="sponsored nofollow noopener"
      >
        {{ compact ? offer.retailer : label(offer) }}
      </a>
    </div>
    <p v-if="!compact" class="small text-secondary mt-2 mb-0">
      We may earn a commission if you buy through these links, at no extra cost to you.
      <router-link to="/affiliate-disclosure">How this works</router-link>.
    </p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  offers: { type: Array, default: () => [] },
  compact: { type: Boolean, default: false },
})

// Only our own /go/{id} redirect links are rendered, never a URL from anywhere else.
const GO_LINK = /^\/go\/\d+(\?[\w=%&.-]*)?$/

const safeOffers = computed(() =>
  (Array.isArray(props.offers) ? props.offers : []).filter((o) => o && typeof o.url === 'string' && GO_LINK.test(o.url)),
)

function formatPrice(price, currency) {
  if (price == null) return ''
  try {
    return new Intl.NumberFormat(undefined, {
      style: 'currency',
      currency: currency || 'EUR',
      maximumFractionDigits: 0,
    }).format(price)
  } catch {
    return `${currency || ''} ${Math.round(price)}`.trim()
  }
}

function label(offer) {
  const price = formatPrice(offer.price, offer.currency)
  return price ? `${price} at ${offer.retailer}` : `Check price at ${offer.retailer}`
}
</script>

<style scoped>
/* The global .btn style is outlined; the first shop gets a filled button so it stands out. */
.shop-btn--primary {
  background: #000 !important;
  color: #fff !important;
  border-color: #000 !important;
}
.shop-btn--primary:hover {
  background: #1a1a1a !important;
}
</style>
