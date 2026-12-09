<template>
  <section class="audit report-block mb-5">
    <header class="audit__head">
      <span class="rl-eyebrow">{{ t('audit.eyebrow') }}</span>
      <h2 class="audit__title">{{ $srv(bike.name) }}</h2>
      <p class="audit__headline">{{ srv(bike.headline) }}</p>
      <ul class="audit__counts">
        <li v-for="c in countChips" :key="c.status"><StatusTag :status="c.status" /> × {{ c.n }}</li>
      </ul>
    </header>

    <p v-if="givenText" class="audit__given small">
      <strong>{{ t('audit.told') }}</strong> {{ givenText }}.
    </p>
    <p v-if="estimatedText" class="audit__given small audit__estimated">
      <strong>{{ t('audit.estimated') }}</strong> {{ t('audit.estimatedText', { what: estimatedText }) }}
    </p>

    <p v-if="bike.setup_from_video?.length" class="audit__given small">
      <strong>{{ t('audit.fromVideo') }}</strong> {{ bike.setup_from_video.map((k) => t('vc.measured.' + k)).join(', ') }}.
    </p>

    <article class="part part--frame" :class="'part--' + bike.frame.status">
      <div class="part__num">00</div>
      <div class="part__main">
        <div class="part__top">
          <h3 class="part__name">{{ srv(bike.frame.part) }}</h3>
          <StatusTag :status="bike.frame.status" frame />
        </div>
        <p class="part__headline">{{ srv(bike.frame.headline) }}</p>
        <PartDetail :item="bike.frame" />
        <p class="part__src">
          <router-link to="/methodology#frame">{{ t('audit.checkFrame') }}</router-link>
          <template v-if="bike.frame.better_size_bike_id">
            · <router-link :to="'/bikes/' + bike.frame.better_size_bike_id">{{ t('audit.seeSize', { size: bike.frame.better_size }) }}</router-link>
          </template>
        </p>
      </div>
    </article>

    <article v-for="(item, i) in bike.items" :key="item.key" class="part" :class="'part--' + item.status">
      <div class="part__num">{{ String(i + 1).padStart(2, '0') }}</div>
      <div class="part__main">
        <div class="part__top">
          <h3 class="part__name">{{ srv(item.part) }}</h3>
          <StatusTag :status="item.status" />
        </div>
        <p class="part__headline">{{ srv(item.headline) }}</p>
        <div class="part__values">
          <div>
            <span class="part__label">{{ t('audit.now') }}</span>
            <strong>{{ srv(item.current) }}</strong>
          </div>
          <span class="part__arrow" aria-hidden="true">→</span>
          <div>
            <span class="part__label">{{ t('audit.target') }}</span>
            <strong>{{ srv(item.target) }}</strong>
          </div>
        </div>
        <PartDetail :item="item" />
        <p class="part__src">
          <router-link :to="'/methodology#' + (ANCHOR[item.key] || 'own-bike')">{{ t('audit.howWork') }}</router-link>
        </p>
      </div>
    </article>

    <section v-if="shopNow.length || shopLater.length" class="shopping">
      <h3 class="shopping__title">{{ t('audit.partsList') }}</h3>
      <p class="small text-secondary mb-3">
        {{ t('audit.onlyWhat') }}
      </p>
      <template v-for="group in shopGroups" :key="group.label">
        <h4 v-if="group.items.length" class="shopping__group">{{ group.label }}</h4>
        <div v-for="p in group.items" :key="p.key" class="shopping__row">
          <div>
            <strong>{{ srv(p.part) }}</strong>
            <div>{{ srv(p.spec) }}</div>
            <div v-if="p.note" class="small text-secondary">{{ srv(p.note) }}</div>
          </div>
          <a
            v-if="isPartLink(p.url)"
            :href="p.url"
            class="btn btn-sm btn-outline-dark shopping__btn d-print-none"
            target="_blank"
            rel="sponsored nofollow noopener"
            :aria-label="`${t('audit.findPart')}: ${srv(p.part)} ${t('shop.aria')}`"
          >{{ t('audit.findPart') }}</a>
        </div>
      </template>
      <p class="shop-tag mt-2 mb-0 d-print-none">
        {{ t('audit.affNote') }}
        <router-link to="/affiliate-disclosure">{{ t('common.howThisWorks') }}</router-link>.
      </p>
    </section>

    <section v-if="bike.video" class="audit__video">
      <h3 class="audit__video-title">{{ t('audit.videoTitle') }}</h3>
      <p class="small text-secondary">{{ t('audit.videoWhen', { date: new Date(String(bike.video.created_at).replace(' ', 'T')).toLocaleDateString(locale) }) }}</p>
      <VideoFitResult :result="bike.video" :advice="bike.video.advice" />
    </section>
    <p v-else class="small audit__given">
      {{ t('audit.noVideo') }} <router-link to="/video-check">{{ t('audit.noVideoLink') }} →</router-link>
    </p>

    <p v-if="bike.assumptions?.length" class="small text-secondary mt-3 mb-0">
      <strong class="text-body">{{ t('audit.assumed') }}</strong> {{ bike.assumptions.map(srv).join(' ') }}
      <i18n-t keypath="audit.addReal" scope="global"><template #link><router-link to="/my-bikes">{{ t('nav.myBikes') }}</router-link></template></i18n-t>
    </p>
  </section>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { serverText } from '@/i18n/serverText'
import { computed, defineComponent, h } from 'vue'
import { RouterLink } from 'vue-router'
import { FIT_REFERENCES, REPORT_EVIDENCE } from '@/utils/fitResearch'
import VideoFitResult from '@/components/videoFit/VideoFitResult.vue'

const { t, te, locale } = useI18n()
const srv = serverText

const props = defineProps({
  bike: { type: Object, required: true },
})

const REF = Object.fromEntries([...FIT_REFERENCES, ...REPORT_EVIDENCE].map((r) => [r.id, r.short]))
const ANCHOR = { saddle_height: 'saddle', saddle_setback: 'own-bike', stem: 'bar', bar_reach: 'own-bike', bar_width: 'parts', crank: 'parts' }

const STATUSES = ['keep', 'adjust', 'replace', 'later', 'check']

const StatusTag = defineComponent({
  props: { status: { type: String, required: true }, frame: { type: Boolean, default: false } },
  setup(p) {
    return () =>
      h('span', { class: ['status-tag', 'status-tag--' + p.status] }, p.frame && te(`audit.frameStatus.${p.status}`) ? t(`audit.frameStatus.${p.status}`) : STATUSES.includes(p.status) ? t(`audit.status.${p.status}`) : p.status)
  },
})

const WHY = { keep: 'good', adjust: 'change', replace: 'change', later: 'later', check: 'matters' }
const KINDS = ['study', 'rule', 'geometry']

// Reasons for this rider, what the part changes, and the evidence behind it.
const PartDetail = defineComponent({
  props: { item: { type: Object, required: true } },
  setup(p) {
    return () => {
      const it = p.item
      const out = [
        h('div', { class: 'detail__title' }, t(`audit.why.${WHY[it.status] || 'default'}`)),
        h('ul', { class: 'part__why' }, (it.why || []).map((w) => h('li', srv(w)))),
      ]
      if (it.effects?.length) {
        out.push(h('div', { class: 'detail__effects' }, [
          h('span', { class: 'detail__title detail__title--inline' }, t('audit.changes')),
          ...it.effects.map((e) => h('span', { class: 'effect' }, srv(e))),
        ]))
      }
      if (it.evidence?.length) {
        out.push(h('div', { class: 'detail__title' }, t('audit.evidence')))
        out.push(h('ul', { class: 'evidence' }, it.evidence.map((ev) =>
          h('li', { class: 'evidence__item' }, [
            h('span', { class: ['evidence__kind', 'evidence__kind--' + ev.kind] }, KINDS.includes(ev.kind) ? t(`audit.kind.${ev.kind}`) : ev.kind),
            h('span', { class: 'evidence__text' }, [
              srv(ev.text),
              ev.ref && REF[ev.ref]
                ? [' ', h(RouterLink, { to: '/methodology#ref-' + ev.ref, class: 'evidence__ref' }, () => '[' + REF[ev.ref] + ']')]
                : null,
            ]),
          ]))))
      }
      return h('div', { class: 'detail' }, out)
    }
  },
})

const countChips = computed(() =>
  ['replace', 'adjust', 'later', 'check', 'keep']
    .map((status) => ({ status, n: props.bike.counts?.[status] || 0 }))
    .filter((c) => c.n > 0),
)

const statusOfShop = (key) => props.bike.items.find((i) => i.shop === key)?.status
const shopNow = computed(() => (props.bike.shopping || []).filter((p) => statusOfShop(p.key) !== 'later'))
const shopLater = computed(() => (props.bike.shopping || []).filter((p) => statusOfShop(p.key) === 'later'))
const shopGroups = computed(() => [
  { label: t('audit.now'), items: shopNow.value },
  { label: t('audit.nextUpgrade'), items: shopLater.value },
])

// Only our own /go/part redirect, never a URL from anywhere else.
const isPartLink = (url) => typeof url === 'string' && /^\/go\/part\?[\w=%&.+-]*$/.test(url)

const ESTIMATE_LABELS = { stem_mm: 'stemLength', bar_width_mm: 'barWidth', crank_mm: 'crankLength' }
const estimatedText = computed(() => {
  const names = (props.bike.setup_estimated || []).map((k) => ESTIMATE_LABELS[k]).filter(Boolean).map((k) => t(`audit.est.${k}`))
  return names.length > 1 ? names.slice(0, -1).join(', ') + t('cmp.sum.and') + names[names.length - 1] : names[0] || ''
})

const givenText = computed(() => {
  const g = props.bike.setup_given || {}
  const parts = []
  if (props.bike.model && props.bike.frame_size) parts.push(`${props.bike.model}, ${t('rep.sizeLower', { size: props.bike.frame_size })}`)
  if (g.stem_mm) parts.push(t('audit.g.stem', { mm: g.stem_mm }) + (g.stem_angle_deg != null ? ' ' + t('audit.g.at', { deg: `${g.stem_angle_deg > 0 ? '+' : ''}${Number(g.stem_angle_deg)}` }) : ''))
  if (g.spacers_mm != null) parts.push(t('audit.g.spacers', { mm: g.spacers_mm }))
  if (g.bar_width_mm) parts.push(t('audit.g.bar', { cm: g.bar_width_mm / 10 }))
  if (g.bar_reach_mm) parts.push(t('audit.g.reach', { mm: g.bar_reach_mm }))
  if (g.crank_mm) parts.push(t('audit.g.cranks', { mm: Number(g.crank_mm) }))
  if (g.saddle_height_mm) parts.push(t('audit.g.saddle', { mm: g.saddle_height_mm }))
  if (g.saddle_setback_mm != null) parts.push(t('audit.g.setback', { mm: g.saddle_setback_mm }))
  if (g.cockpit === 'integrated') parts.push(t('audit.g.onePiece'))
  return parts.join(', ')
})
</script>

<style scoped>
.audit__video { margin-top: 2rem; padding-top: 1.5rem; border-top: 2px solid var(--rl-ink); }
.audit__video-title { font-family: var(--rl-font-display); text-transform: uppercase; font-size: 1.5rem; }
.audit__head {
  border-top: 3px solid var(--rl-ink);
  padding-top: 14px;
  margin-bottom: 12px;
}
.audit__title {
  font-family: var(--rl-font-display);
  font-weight: 700;
  text-transform: uppercase;
  font-size: clamp(1.6rem, 3vw, 2.2rem);
  line-height: 1;
  margin: 6px 0 8px;
}
.audit__headline {
  font-size: 1.05rem;
  margin-bottom: 10px;
}
.audit__counts {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  list-style: none;
  padding: 0;
  margin: 0;
  font-size: 0.85rem;
}
.audit__given {
  background: var(--rl-mist);
  padding: 10px 14px;
  margin-bottom: 16px;
}
.audit__estimated {
  border-left: 3px solid #6f42c1;
}
.part {
  display: grid;
  grid-template-columns: 48px 1fr;
  gap: 12px;
  border-top: 1px solid var(--rl-line);
  padding: 16px 0;
}
.part--frame {
  border-top: 0;
}
.part__num {
  font-family: var(--rl-font-mono);
  font-size: 0.8rem;
  color: var(--rl-muted-2);
  padding-top: 4px;
}
.part__top {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.part__name {
  font-family: var(--rl-font-display);
  text-transform: uppercase;
  font-weight: 700;
  font-size: 1.2rem;
  margin: 0;
}
.part__headline {
  font-weight: 600;
  margin: 4px 0 8px;
}
.part__values {
  display: flex;
  align-items: flex-end;
  gap: 14px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}
.part__values strong {
  font-family: var(--rl-font-mono);
  font-size: 0.95rem;
}
.part__label {
  display: block;
  font-family: var(--rl-font-mono);
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--rl-muted-2);
}
.part__arrow {
  font-size: 1.2rem;
  color: var(--rl-muted-2);
}
.part--keep .part__values {
  opacity: 0.75;
}
.part__why {
  padding-left: 1.1rem;
  margin-bottom: 6px;
  font-size: 0.875rem;
  color: var(--rl-muted);
}
.part__why li {
  margin-bottom: 3px;
}
:deep(.detail__title) {
  font-family: var(--rl-font-mono);
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--rl-muted-2);
  margin: 10px 0 4px;
}
:deep(.detail__title--inline) {
  display: inline-block;
  margin: 0 8px 0 0;
}
:deep(.detail__effects) {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 6px;
  margin: 10px 0 2px;
}
:deep(.effect) {
  font-size: 0.75rem;
  padding: 2px 8px;
  background: var(--rl-mist);
}
:deep(.evidence) {
  list-style: none;
  padding: 0;
  margin: 0 0 8px;
  font-size: 0.85rem;
}
:deep(.evidence__item) {
  display: grid;
  grid-template-columns: 104px 1fr;
  gap: 10px;
  padding: 6px 0;
  border-top: 1px dashed var(--rl-line);
}
:deep(.evidence__kind) {
  font-family: var(--rl-font-mono);
  font-size: 0.66rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  align-self: start;
  padding: 2px 6px;
  border: 1px solid var(--rl-line);
  text-align: center;
}
:deep(.evidence__kind--study) {
  background: var(--rl-ink);
  color: #fff;
  border-color: var(--rl-ink);
}
:deep(.evidence__kind--geometry) {
  background: var(--rl-mist);
}
:deep(.evidence__ref) {
  white-space: nowrap;
}
@media (max-width: 575.98px) {
  :deep(.evidence__item) {
    grid-template-columns: 1fr;
    gap: 4px;
  }
  :deep(.evidence__kind) {
    justify-self: start;
  }
}
.part__src {
  font-size: 0.78rem;
  color: var(--rl-muted-2);
  margin: 0;
}
:deep(.status-tag) {
  display: inline-block;
  font-family: var(--rl-font-mono);
  font-size: 0.7rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 3px 8px;
  border: 1px solid var(--rl-ink);
  white-space: nowrap;
}
:deep(.status-tag--keep) {
  border-color: var(--rl-line);
  background: var(--rl-mist);
}
:deep(.status-tag--adjust) {
  background: var(--rl-accent);
  border-color: var(--rl-accent);
}
:deep(.status-tag--replace) {
  background: var(--rl-ink);
  color: #fff;
}
:deep(.status-tag--later) {
  background: transparent;
}
:deep(.status-tag--check) {
  border-style: dashed;
}
.shopping {
  border: 1px solid var(--rl-line);
  padding: 16px 18px;
  margin-top: 8px;
}
.shopping__title {
  font-family: var(--rl-font-display);
  text-transform: uppercase;
  font-weight: 700;
  font-size: 1.2rem;
  margin-bottom: 2px;
}
.shopping__group {
  font-family: var(--rl-font-mono);
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.06em;
  color: var(--rl-muted-2);
  margin: 12px 0 4px;
}
.shopping__row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  padding: 8px 0;
  border-top: 1px solid var(--rl-line);
  font-size: 0.9rem;
}
.shopping__btn {
  flex-shrink: 0;
}
.shop-tag {
  font-size: 0.75rem;
  color: var(--rl-muted-2);
}
@media (max-width: 575.98px) {
  .part {
    grid-template-columns: 28px 1fr;
    gap: 8px;
  }
}
@media print {
  .part {
    break-inside: avoid;
  }
}
</style>
