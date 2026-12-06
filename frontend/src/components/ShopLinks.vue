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
        :aria-label="`${label(offer)} ${t('shop.aria')}`"
        @click="track('shop_click', { from: source, offer: offer.id })"
      >
        {{ compact ? offer.retailer : label(offer) }}
      </a>
    </div>
    <!-- Dutch Reclame Code / ACM: say it is an affiliate link right where the link is. -->
    <p class="shop-links__tag mt-1 mb-0">
      {{ t('shop.tag', safeOffers.length) }}
      <router-link v-if="compact" to="/affiliate-disclosure">({{ t('shop.why') }})</router-link>
    </p>
    <p v-if="!compact" class="small text-secondary mt-2 mb-0">
      {{ t('shop.nothingExtra') }}
      <router-link to="/affiliate-disclosure">{{ t('common.howThisWorks') }}</router-link>.
    </p>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'
import { track } from '@/utils/track'

const { t } = useI18n()

const props = defineProps({
  offers: { type: Array, default: () => [] },
  compact: { type: Boolean, default: false },
  /** Page the links are on, for the click count: detail, ranking, compare, guide. */
  source: { type: String, default: '' },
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
  return price ? t('shop.priceAt', { price, shop: offer.retailer }) : t('shop.checkPrice', { shop: offer.retailer })
}
</script>

<style scoped>
.shop-links__tag {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.04em;
  color: var(--rl-muted-2, #6b6b6b);
}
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
