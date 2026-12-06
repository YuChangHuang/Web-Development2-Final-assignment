<template>
  <PageHeader
    class="d-print-none"
    compact
    :eyebrow="isSample ? 'Premium · Sample report' : 'Premium · Sizing report'"
    :title="isSample ? t('meta.sample-report.title') : t('rep.yours')"
    :lead="report ? t('rep.madeOn', { date: formatDate(report.created_at) }) + ' · Ride Lab' : ''"
  >
    <template #aside>
      <button v-if="report" type="button" class="btn btn-accent" @click="print">{{ t('rep.print') }}</button>
    </template>
  </PageHeader>
  <div class="report">
    <p v-if="loading" class="text-secondary">{{ t('common.loading') }}</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <template v-else-if="report">
      <div v-if="isSample" class="sample-banner d-print-none mb-4">
        <p class="mb-2">
          <strong>{{ t('rep.sampleStrong') }}</strong> {{ t('rep.sampleText') }}
        </p>
        <router-link to="/premium" class="btn btn-accent btn-sm">{{ t('rep.getOwn') }}</router-link>
      </div>
      <div class="d-none d-print-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
          <h1 class="h2 mb-1">{{ t('meta.premium.title') }}</h1>
          <p class="text-secondary small mb-0">{{ t('rep.madeOn', { date: formatDate(report.created_at) }) }} · Ride Lab</p>
        </div>
      </div>

      <section class="border p-3 mb-4 small">
        <h2 class="h6">{{ t('rep.yourMeasurements') }}</h2>
        <dl class="row mb-0">
          <template v-for="m in measurementRows" :key="m.label">
            <dt class="col-6 col-md-3 mb-1">{{ m.label }}</dt>
            <dd class="col-6 col-md-3 mb-1">{{ m.value }}</dd>
          </template>
        </dl>
      </section>

      <section v-if="tips.length" class="border p-3 mb-4 small report-block">
        <h2 class="h6">{{ t('rep.advice') }}</h2>
        <ul class="mb-0 ps-3">
          <li v-for="(tip, i) in tips" :key="i" class="mb-1">{{ $srv(tip) }}</li>
        </ul>
      </section>

      <template v-if="isV2">
        <BikeAudit v-for="b in auditBikes" :key="b.my_bike_id" :bike="b" />

        <section v-if="alternatives.length" class="mb-5 report-block">
          <span class="rl-eyebrow">{{ t('rep.appendix') }}</span>
          <h2 class="h4 mb-1">{{ t('rep.replaceFrame') }}</h2>
          <p class="small text-secondary">
            {{ t('rep.notReason') }}
          </p>
          <ol class="alt-list small">
            <li v-for="a in alternatives" :key="a.bike_id">
              <router-link :to="'/bikes/' + a.bike_id">{{ a.brand }} {{ a.model }}</router-link>, {{ t('rep.sizeLower', { size: a.frame_size }) }}
              <FitVerdict :verdict="a.verdict" class="ms-1" />
              <span v-if="a.setup" class="text-secondary"> · {{ t('rep.stemSpacers', { stem: a.setup.stem_mm, sp: a.setup.spacers_mm }) }}</span>
            </li>
          </ol>
        </section>
      </template>

      <template v-else>
      <section v-if="ownBikes.length" class="mb-5 report-block">
        <h2 class="h4 mb-1">{{ t('rep.ownBikes') }}</h2>
        <i18n-t keypath="rep.fromMyBikes" tag="p" class="small text-secondary" scope="global"><template #link><router-link to="/my-bikes">{{ t('nav.myBikes') }}</router-link></template></i18n-t>
        <div v-for="b in ownBikes" :key="b.my_bike_id" class="border p-3 mb-2 small">
          <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
            <strong>{{ b.name }}</strong>
            <FitVerdict :verdict="b.verdict" />
          </div>
          <p class="mb-1 text-secondary">{{ b.reasons?.map($srv).join(' ') }}</p>
          <ul v-if="b.changes?.length" class="mb-0 ps-3">
            <li v-for="(c, i) in b.changes" :key="i">{{ $srv(c) }}</li>
          </ul>
          <p v-else-if="b.setup" class="mb-0">
            {{ t('rep.setItUp', { stem: b.setup.stem_mm, sp: b.setup.spacers_mm }) }}
          </p>
        </div>
      </section>

      <section v-for="block in blocks" :key="block.discipline" class="mb-5 report-block">
        <h2 class="h4 mb-1">{{ te('rep.blockTitle.' + block.discipline) ? t('rep.blockTitle.' + block.discipline) : block.label }}</h2>
        <dl v-if="block.saddle_height_mm" class="row small text-secondary mb-2">
          <dt class="col-sm-4 col-md-3 mb-1">{{ t('parts.saddleHeight') }}</dt>
          <dd class="col-sm-8 col-md-9 mb-1">
            <strong class="text-body">{{ block.saddle_height_mm }} mm</strong>{{ t('rep.saddleHeightText') }}
          </dd>
          <template v-if="block.saddle_setback_mm != null">
            <dt class="col-sm-4 col-md-3 mb-1">{{ t('parts.saddleSetback') }}</dt>
            <dd class="col-sm-8 col-md-9 mb-1">
              <strong class="text-body">{{ block.saddle_setback_mm }} mm</strong>{{ t('rep.setbackText') }}
            </dd>
          </template>
          <template v-if="block.crank_length_mm">
            <dt class="col-sm-4 col-md-3 mb-1">{{ t('parts.crankLength') }}</dt>
            <dd class="col-sm-8 col-md-9 mb-1">
              <strong class="text-body">{{ block.crank_length_mm }} mm</strong> {{ t('rep.crankText') }}
            </dd>
          </template>
        </dl>
        <div class="table-responsive">
          <table class="table table-sm align-middle small">
            <thead>
              <tr>
                <th scope="col">{{ t('rep.bike') }}</th>
                <th scope="col">{{ t('geo.size') }}</th>
                <th scope="col">{{ t('rep.fit') }}</th>
                <th scope="col" class="text-end">{{ t('parts.stem') }}</th>
                <th scope="col" class="text-end">{{ t('parts.spacers') }}</th>
                <th scope="col" class="text-end">{{ t('parts.barWidth') }}</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="b in block.bikes" :key="b.bike_id">
                <tr>
                  <td>{{ b.brand }} {{ b.model }} <span v-if="b.year" class="text-secondary">({{ bikeYears(b) }})</span></td>
                  <td>{{ b.frame_size }}</td>
                  <td><FitVerdict :verdict="b.verdict" /></td>
                  <td class="text-end">{{ b.setup?.stem_mm ?? '—' }} mm</td>
                  <td class="text-end">{{ b.setup?.spacers_mm ?? '—' }} mm</td>
                  <td class="text-end">{{ b.setup?.bar_width_mm ?? '—' }} mm</td>
                </tr>
                <tr class="report-reasons">
                  <td colspan="6" class="text-secondary pt-0">{{ b.reasons?.map($srv).join(' ') }}</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

      </template>

      <section class="small text-secondary border-top pt-3">
        <p class="mb-2">
          <strong class="text-body">{{ t('rep.howUse') }}</strong> {{ t('rep.howUseText') }}
          <router-link to="/methodology">{{ t('rep.ourMethod') }}</router-link>.
        </p>
        <FitDisclaimer />
      </section>
    </template>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { localeTag } from '@/i18n'
import { computed, onMounted, ref } from 'vue'
import { bikeYears } from '@/utils/catalogueBikeLabel'
import { useRoute } from 'vue-router'
import api from '@/api/client'
import FitVerdict from '@/components/FitVerdict.vue'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import BikeAudit from '@/components/BikeAudit.vue'

const { t, te } = useI18n()

const route = useRoute()
const isSample = computed(() => route.name === 'sample-report')
const report = ref(null)
const loading = ref(true)
const error = ref('')

const opt = (group, v) => (te(`meas.choices.${group}.options.${v}.title`) ? t(`meas.choices.${group}.options.${v}.title`) : v)

const measurementRows = computed(() => {
  const m = report.value?.measurements || {}
  const cm = (v) => (v ? `${v} cm` : t('rep.notGiven'))
  return [
    { label: t('mg.height'), value: cm(m.height_cm) },
    { label: t('mg.inseam'), value: cm(m.inseam_cm) },
    { label: t('mg.shoulder'), value: cm(m.shoulder_width_cm) },
    { label: t('meas.choices.riding_style.label'), value: opt('riding_style', m.riding_style) },
    { label: t('meas.choices.flexibility.label'), value: opt('flexibility', m.flexibility) },
    { label: t('meas.choices.experience.label'), value: opt('experience', m.experience || 'some') },
    { label: t('meas.s3'), value: (m.pain || []).map((p) => (te(`meas.pain.${p}`) ? t(`meas.pain.${p}`) : p)).join(', ') || t('rep.none') },
  ]
})

// Older reports stored only the list of bike blocks.
const results = computed(() => {
  const r = report.value?.results
  return Array.isArray(r) ? { blocks: r, tips: [], own_bikes: [] } : r || {}
})
const blocks = computed(() => results.value.blocks || [])
const tips = computed(() => results.value.tips || [])
const ownBikes = computed(() => results.value.own_bikes || [])
// Version 2 reports check the rider's own bike part by part; older ones list catalogue bikes.
const isV2 = computed(() => results.value.version >= 2)
const auditBikes = computed(() => results.value.bikes || [])
const alternatives = computed(() => results.value.alternatives || [])

function formatDate(v) {
  const d = new Date(String(v).replace(' ', 'T'))
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString(localeTag(), { day: 'numeric', month: 'long', year: 'numeric' })
}

function print() {
  window.print()
}

onMounted(async () => {
  try {
    report.value = (await api.get(isSample.value ? '/api/reports/sample' : '/api/reports/' + Number(route.params.id))).data
  } catch (e) {
    error.value = e.response?.status === 404 ? t('rep.notFound') : t('rep.loadFailed')
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.sample-banner {
  padding: 16px 18px;
  background: var(--rl-mist);
  border-left: 3px solid var(--rl-accent);
}
.alt-list {
  padding-left: 1.2rem;
}
.alt-list li {
  margin-bottom: 6px;
}
.report-reasons td {
  border-top: 0;
  font-size: 0.8rem;
}
@media print {
  .report-block {
    break-inside: avoid-page;
  }
}
</style>
