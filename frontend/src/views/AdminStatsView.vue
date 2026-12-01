<template>
  <PageHeader eyebrow="Admin" title="Visitors and sales" compact>
    <template #lead>Cookie-free counts: what visitors did, not who they are. Bots and Do Not Track browsers are not counted.</template>
    <template #aside>
      <router-link to="/admin/bikes" class="btn btn-accent btn-sm">Edit bikes</router-link>
    </template>
  </PageHeader>
  <div>
    <div class="d-flex gap-2 mb-4" role="group" aria-label="Period">
      <button
        v-for="d in [7, 30, 90, 365]"
        :key="d"
        type="button"
        class="btn btn-sm"
        :class="days === d ? 'btn-primary' : 'btn-outline-dark'"
        @click="setDays(d)"
      >
        {{ d === 365 ? '1 year' : d + ' days' }}
      </button>
    </div>
    <p v-if="loading" class="text-secondary">Loading…</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <template v-else-if="stats">
      <section class="mb-5">
        <h2 class="h5">Funnel</h2>
        <p class="small text-secondary">Each step as a share of the step before it, and of all page views.</p>
        <div v-for="(step, i) in stats.funnel" :key="step.name" class="funnel-row">
          <div class="funnel-row__label">{{ LABELS[step.name] }}</div>
          <div class="funnel-row__bar">
            <span :style="{ width: barWidth(step.count) }"></span>
          </div>
          <div class="funnel-row__num">
            <strong>{{ step.count.toLocaleString('en-GB') }}</strong>
            <span v-if="i > 0" class="text-secondary small">
              {{ pct(step.count, stats.funnel[i - 1].count) }} of previous · {{ pct(step.count, stats.funnel[0].count) }} of views
            </span>
          </div>
        </div>
        <p class="small text-secondary mt-2">
          Shop link clicks counted by the redirect itself (also without JavaScript): <strong>{{ stats.outbound_clicks }}</strong>.
          Reports made: {{ count('report_made') }} · size feedback: {{ count('fit_feedback') }} · bike requests: {{ count('bike_request') }}.
        </p>
      </section>

      <div class="row g-4 mb-5">
        <section class="col-md-4">
          <h2 class="h6">Top pages</h2>
          <table class="table table-sm small">
            <tbody>
              <tr v-for="r in stats.top_pages" :key="r.key"><td class="text-break">{{ r.key }}</td><td class="text-end">{{ r.n }}</td></tr>
              <tr v-if="!stats.top_pages.length"><td class="text-secondary">No data yet</td></tr>
            </tbody>
          </table>
        </section>
        <section class="col-md-4">
          <h2 class="h6">Where visitors come from</h2>
          <table class="table table-sm small">
            <tbody>
              <tr v-for="r in stats.top_referrers" :key="r.key"><td>{{ r.key }}</td><td class="text-end">{{ r.n }}</td></tr>
              <tr v-if="!stats.top_referrers.length"><td class="text-secondary">Direct visits only so far</td></tr>
            </tbody>
          </table>
        </section>
        <section class="col-md-4">
          <h2 class="h6">Shop clicks by page</h2>
          <table class="table table-sm small">
            <tbody>
              <tr v-for="r in stats.shop_clicks_by_page" :key="r.key"><td>{{ r.key }}</td><td class="text-end">{{ r.n }}</td></tr>
              <tr v-if="!stats.shop_clicks_by_page.length"><td class="text-secondary">No clicks yet</td></tr>
            </tbody>
          </table>
        </section>
      </div>

      <div class="row g-4 mb-5">
        <section class="col-lg-7">
          <h2 class="h6">Size feedback from owners</h2>
          <div class="table-responsive">
            <table class="table table-sm small">
              <thead>
                <tr><th>Bike</th><th>Their size</th><th>We said</th><th>Answer</th><th>Height / inseam</th></tr>
              </thead>
              <tbody>
                <tr v-for="f in feedback.fit" :key="f.id">
                  <td>{{ f.brand }} {{ f.model }}</td>
                  <td>{{ f.frame_size }}</td>
                  <td>{{ f.predicted_size ?? '—' }}</td>
                  <td>{{ ANSWER[f.answer] ?? f.answer }}</td>
                  <td>{{ f.height_cm ? `${f.height_cm} / ${f.inseam_cm ?? '—'} cm` : '—' }}</td>
                </tr>
                <tr v-if="!feedback.fit.length"><td colspan="5" class="text-secondary">No answers yet</td></tr>
              </tbody>
            </table>
          </div>
        </section>
        <section class="col-lg-5">
          <h2 class="h6">Most requested bikes</h2>
          <table class="table table-sm small">
            <tbody>
              <tr v-for="r in feedback.requests" :key="r.brand + r.model"><td>{{ r.brand }} {{ r.model }}</td><td class="text-end">{{ r.n }}</td></tr>
              <tr v-if="!feedback.requests.length"><td class="text-secondary">No requests yet</td></tr>
            </tbody>
          </table>
        </section>
      </div>

      <section>
        <h2 class="h6">By day</h2>
        <div class="table-responsive">
          <table class="table table-sm small">
            <thead>
              <tr>
                <th scope="col">Day</th>
                <th v-for="step in stats.funnel" :key="step.name" scope="col" class="text-end">{{ LABELS[step.name] }}</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="day in daysDesc" :key="day">
                <th scope="row">{{ day }}</th>
                <td v-for="step in stats.funnel" :key="step.name" class="text-end">{{ stats.daily[day][step.name] ?? 0 }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import api from '@/api/client'

const LABELS = {
  page_view: 'Page views',
  measurements_entered: 'Entered measurements',
  fit_result: 'Saw their size',
  shop_click: 'Clicked a shop',
  checkout_start: 'Opened checkout',
  purchase: 'Bought',
}

const ANSWER = { fits: 'Fits', too_small: 'Too small', too_big: 'Too big', unsure: 'Not sure' }
const feedback = ref({ fit: [], requests: [] })
const days = ref(30)
const stats = ref(null)
const loading = ref(true)
const error = ref('')

const daysDesc = computed(() => Object.keys(stats.value?.daily ?? {}).sort().reverse())

function count(name) {
  return stats.value?.other?.find((o) => o.name === name)?.count ?? 0
}

function pct(n, of) {
  return of ? `${((n / of) * 100).toFixed(n / of < 0.1 ? 1 : 0)}%` : '—'
}

function barWidth(n) {
  const max = stats.value?.funnel?.[0]?.count || 1
  return `${Math.max(n ? 1 : 0, (n / max) * 100)}%`
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    stats.value = (await api.get('/api/admin/stats', { params: { days: days.value } })).data
  } catch (e) {
    error.value = e.response?.data?.error || 'Could not load the numbers.'
  } finally {
    loading.value = false
  }
}

function setDays(d) {
  days.value = d
  load()
}

onMounted(async () => {
  load()
  try {
    feedback.value = (await api.get('/api/admin/feedback')).data
  } catch {
    /* the stats still show */
  }
})
</script>

<style scoped>
.funnel-row {
  display: grid;
  grid-template-columns: 180px 1fr 280px;
  gap: 12px;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid var(--rl-line);
}
.funnel-row__bar {
  background: var(--rl-mist);
  height: 22px;
}
.funnel-row__bar span {
  display: block;
  height: 100%;
  background: var(--rl-ink);
}
.funnel-row__num {
  display: flex;
  flex-direction: column;
}
@media (max-width: 720px) {
  .funnel-row {
    grid-template-columns: 1fr;
    gap: 4px;
  }
}
</style>
