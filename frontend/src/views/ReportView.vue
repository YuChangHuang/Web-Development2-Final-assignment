<template>
  <PageHeader
    class="d-print-none"
    compact
    :eyebrow="isSample ? 'Premium · Sample report' : 'Premium · Sizing report'"
    :title="isSample ? 'Sample sizing report' : 'Your sizing report'"
    :lead="report ? 'Made on ' + formatDate(report.created_at) + ' · Ride Lab' : ''"
  >
    <template #aside>
      <button v-if="report" type="button" class="btn btn-accent" @click="print">Print or save as PDF</button>
    </template>
  </PageHeader>
  <div class="report">
    <p v-if="loading" class="text-secondary">Loading…</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <template v-else-if="report">
      <div v-if="isSample" class="sample-banner d-print-none mb-4">
        <p class="mb-2">
          <strong>This is a real report for an example rider</strong> (178 cm, inseam 83 cm, shoulders 39 cm, sporty riding,
          some lower back pain) on the bike they ride today: a Trek Domane SL Gen 4 in size 56, set up the way it came from the
          shop. Yours is worked out for your body and your own bike.
        </p>
        <router-link to="/premium" class="btn btn-accent btn-sm">Get my own report</router-link>
      </div>
      <div class="d-none d-print-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
        <div>
          <h1 class="h2 mb-1">Personal sizing report</h1>
          <p class="text-secondary small mb-0">Made on {{ formatDate(report.created_at) }} · Ride Lab</p>
        </div>
      </div>

      <section class="border p-3 mb-4 small">
        <h2 class="h6">Your measurements</h2>
        <dl class="row mb-0">
          <template v-for="m in measurementRows" :key="m.label">
            <dt class="col-6 col-md-3 mb-1">{{ m.label }}</dt>
            <dd class="col-6 col-md-3 mb-1">{{ m.value }}</dd>
          </template>
        </dl>
      </section>

      <section v-if="tips.length" class="border p-3 mb-4 small report-block">
        <h2 class="h6">Advice from your answers</h2>
        <ul class="mb-0 ps-3">
          <li v-for="(t, i) in tips" :key="i" class="mb-1">{{ t }}</li>
        </ul>
      </section>

      <template v-if="isV2">
        <BikeAudit v-for="b in auditBikes" :key="b.my_bike_id" :bike="b" />

        <section v-if="alternatives.length" class="mb-5 report-block">
          <span class="rl-eyebrow">Appendix</span>
          <h2 class="h4 mb-1">If you ever replace the frame</h2>
          <p class="small text-secondary">
            Not a reason to buy a new bike. These three fit your body best of the bikes we have geometry for, each in its best
            size.
          </p>
          <ol class="alt-list small">
            <li v-for="a in alternatives" :key="a.bike_id">
              <router-link :to="'/bikes/' + a.bike_id">{{ a.brand }} {{ a.model }}</router-link>, size {{ a.frame_size }}
              <FitVerdict :verdict="a.verdict" class="ms-1" />
              <span v-if="a.setup" class="text-secondary"> · {{ a.setup.stem_mm }} mm stem, {{ a.setup.spacers_mm }} mm spacers</span>
            </li>
          </ol>
        </section>
      </template>

      <template v-else>
      <section v-if="ownBikes.length" class="mb-5 report-block">
        <h2 class="h4 mb-1">Your own bikes</h2>
        <p class="small text-secondary">From <router-link to="/my-bikes">My bikes</router-link>: how each one compares with your target position.</p>
        <div v-for="b in ownBikes" :key="b.my_bike_id" class="border p-3 mb-2 small">
          <div class="d-flex flex-wrap justify-content-between gap-2 mb-1">
            <strong>{{ b.name }}</strong>
            <FitVerdict :verdict="b.verdict" />
          </div>
          <p class="mb-1 text-secondary">{{ b.reasons?.join(' ') }}</p>
          <ul v-if="b.changes?.length" class="mb-0 ps-3">
            <li v-for="(c, i) in b.changes" :key="i">{{ c }}</li>
          </ul>
          <p v-else-if="b.setup" class="mb-0">
            Set it up with a {{ b.setup.stem_mm }} mm stem and {{ b.setup.spacers_mm }} mm of spacers.
          </p>
        </div>
      </section>

      <section v-for="block in blocks" :key="block.discipline" class="mb-5 report-block">
        <h2 class="h4 mb-1">{{ block.label }} bikes</h2>
        <dl v-if="block.saddle_height_mm" class="row small text-secondary mb-2">
          <dt class="col-sm-4 col-md-3 mb-1">Saddle height</dt>
          <dd class="col-sm-8 col-md-9 mb-1">
            <strong class="text-body">{{ block.saddle_height_mm }} mm</strong>, from the centre of the bottom bracket to the top
            of the saddle, along the seat tube.
          </dd>
          <template v-if="block.saddle_setback_mm != null">
            <dt class="col-sm-4 col-md-3 mb-1">Saddle setback</dt>
            <dd class="col-sm-8 col-md-9 mb-1">
              <strong class="text-body">{{ block.saddle_setback_mm }} mm</strong>: the saddle nose sits this far behind the
              bottom bracket, measured level (hang a plumb line from the nose). A starting point: move it in small steps.
            </dd>
          </template>
          <template v-if="block.crank_length_mm">
            <dt class="col-sm-4 col-md-3 mb-1">Crank length</dt>
            <dd class="col-sm-8 col-md-9 mb-1">
              <strong class="text-body">{{ block.crank_length_mm }} mm</strong> suits your leg length. Worth asking for when
              you buy; not worth replacing a crank for on its own.
            </dd>
          </template>
        </dl>
        <div class="table-responsive">
          <table class="table table-sm align-middle small">
            <thead>
              <tr>
                <th scope="col">Bike</th>
                <th scope="col">Size</th>
                <th scope="col">Fit</th>
                <th scope="col" class="text-end">Stem</th>
                <th scope="col" class="text-end">Spacers</th>
                <th scope="col" class="text-end">Bar width</th>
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
                  <td colspan="6" class="text-secondary pt-0">{{ b.reasons?.join(' ') }}</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
      </section>

      </template>

      <section class="small text-secondary border-top pt-3">
        <p class="mb-2">
          <strong class="text-body">How to use this.</strong> Work down the list in order: saddle first, then the stem, then
          contact parts. Make one change at a time and ride a few times before the next. Spacers are measured under the
          stem. Bar width is centre to centre for drop bars, end to end for flat bars. How each target is worked out:
          <router-link to="/methodology">our method</router-link>.
        </p>
        <FitDisclaimer />
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { bikeYears } from '@/utils/catalogueBikeLabel'
import { useRoute } from 'vue-router'
import api from '@/api/client'
import FitVerdict from '@/components/FitVerdict.vue'
import FitDisclaimer from '@/components/FitDisclaimer.vue'
import BikeAudit from '@/components/BikeAudit.vue'

const route = useRoute()
const isSample = computed(() => route.name === 'sample-report')
const report = ref(null)
const loading = ref(true)
const error = ref('')

const STYLE = { race: 'Racing', sport: 'Sporty', comfort: 'Comfort' }
const FLEX = { low: 'Low', medium: 'Medium', high: 'High' }
const EXPERIENCE = { new: 'New', some: 'Some', experienced: 'Experienced' }
const PAIN = { back: 'lower back', neck: 'neck or shoulders', hands: 'hands or wrists', knees: 'knees', saddle: 'saddle area' }

const measurementRows = computed(() => {
  const m = report.value?.measurements || {}
  const cm = (v) => (v ? `${v} cm` : 'not given')
  return [
    { label: 'Height', value: cm(m.height_cm) },
    { label: 'Inseam', value: cm(m.inseam_cm) },
    { label: 'Shoulder width', value: cm(m.shoulder_width_cm) },
    { label: 'Riding style', value: STYLE[m.riding_style] ?? m.riding_style },
    { label: 'Flexibility', value: FLEX[m.flexibility] ?? m.flexibility },
    { label: 'Experience', value: EXPERIENCE[m.experience] ?? 'Some' },
    { label: 'Pain or injuries', value: (m.pain || []).map((p) => PAIN[p] ?? p).join(', ') || 'none' },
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
  return Number.isNaN(d.getTime()) ? v : d.toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' })
}

function print() {
  window.print()
}

onMounted(async () => {
  try {
    report.value = (await api.get(isSample.value ? '/api/reports/sample' : '/api/reports/' + Number(route.params.id))).data
  } catch (e) {
    error.value = e.response?.status === 404 ? 'Report not found.' : 'Could not load the report.'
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
