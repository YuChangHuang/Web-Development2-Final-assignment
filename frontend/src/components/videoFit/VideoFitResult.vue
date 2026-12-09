<template>
  <div class="vfr">
    <!-- how far to trust it -->
    <div class="vfr-trust" :class="'vfr-trust--' + advice.trust">
      <div class="d-flex flex-wrap gap-2 align-items-baseline mb-1">
        <span class="vfr-tag">{{ t('vc.result.mode.' + (result.mode || 'markerless')) }}</span>
        <span v-if="result.strokes" class="vfr-tag">{{ t('vc.result.summary', { strokes: result.strokes, rpm: result.cadence_rpm ?? '–' }) }}</span>
      </div>
      <p class="mb-0">{{ t('vc.result.trust.' + advice.trust) }}</p>
      <ul v-if="advice.issues?.length" class="mb-0 mt-1">
        <li v-for="i in advice.issues" :key="i">{{ t('vc.result.issues.' + i) }}</li>
      </ul>
    </div>

    <!-- one card per joint -->
    <div class="vfr-joints">
      <article v-for="it in advice.items" :key="it.key" class="vfr-joint" :class="'vfr-joint--' + it.status">
        <header class="d-flex justify-content-between align-items-baseline gap-2">
          <h3 class="vfr-joint-name">{{ t('vc.joint.' + it.key) }}</h3>
          <span class="vfr-status">{{ t('vc.status.' + it.status) }}</span>
        </header>
        <div class="vfr-value">{{ fmt(it.value) }}°</div>
        <RangeBar :value="it.value" :range="it.range" :joint="it.key" />
        <p v-if="rangeText(it.range)" class="vfr-range">{{ t('vc.range', { range: rangeText(it.range) }) }}</p>
        <p class="vfr-text">
          {{ t('vc.code.' + it.code, { mm: Math.abs(it.change_mm ?? 0) }) }}
          <template v-if="it.more"> {{ t('vc.code.knee_more') }}</template>
        </p>
        <p class="vfr-basis">{{ t('vc.basis.' + it.basis) }}</p>
      </article>
    </div>

    <!-- locked: the free check shows the knee only -->
    <div v-if="advice.locked" class="vfr-locked">
      <h3>{{ t('vc.locked.title') }}</h3>
      <p>{{ t('vc.locked.text') }}</p>
      <router-link to="/premium" class="btn btn-primary">{{ t('vc.locked.cta') }}</router-link>
    </div>

    <template v-else>
      <!-- measured positions -->
      <section v-if="measuredRows.length" class="vfr-section">
        <h3 class="vfr-h">{{ t('vc.measured.title') }}</h3>
        <p class="vfr-lead">{{ t('vc.measured.lead') }}</p>
        <dl class="vfr-measured">
          <template v-for="r in measuredRows" :key="r.key">
            <dt>{{ t('vc.measured.' + r.key) }}</dt>
            <dd>{{ r.value }}</dd>
          </template>
        </dl>
      </section>

      <!-- stick figure + curves -->
      <div class="row g-4 vfr-section">
        <div v-if="result.poses?.bottom" class="col-lg-5">
          <h3 class="vfr-h">{{ t('vc.figure.title') }}</h3>
          <PoseFigure :poses="result.poses" :crank="result.crank_mm || 172.5" />
        </div>
        <div v-if="result.series" class="col-lg-7">
          <h3 class="vfr-h">{{ t('vc.curves.title') }}</h3>
          <p class="vfr-lead">{{ t('vc.curves.lead') }}</p>
          <AngleCurves :series="result.series" :items="advice.items" />
        </div>
      </div>
    </template>

    <!-- key frames stay in this browser -->
    <section v-if="keyframes?.bottom" class="vfr-section">
      <h3 class="vfr-h">{{ t('vc.frames.title') }}</h3>
      <p class="vfr-lead">{{ t('vc.frames.lead') }}</p>
      <div class="row g-3">
        <figure v-for="k in ['bottom', 'top']" :key="k" class="col-sm-6 mb-0">
          <img v-if="keyframes[k]" :src="keyframes[k]" :alt="t('vc.frames.' + k)" class="img-fluid vfr-frame" />
          <figcaption class="vfr-cap">{{ t('vc.frames.' + k) }}</figcaption>
        </figure>
      </div>
    </section>

    <p class="vfr-note">{{ t('vc.notPro') }} <router-link to="/methodology#video">{{ t('vc.method') }}</router-link></p>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import RangeBar from './RangeBar.vue'
import PoseFigure from './PoseFigure.vue'
import AngleCurves from './AngleCurves.vue'

const props = defineProps({
  result: { type: Object, required: true },
  advice: { type: Object, required: true },
  keyframes: { type: Object, default: null },
})
const { t, n } = useI18n()

const fmt = (v) => n(Math.round(v * 10) / 10, { maximumFractionDigits: 1 })
function rangeText(r) {
  if (!r) return ''
  if (r[0] != null && r[1] != null) return `${r[0]}–${r[1]}°`
  if (r[0] != null) return `≥ ${r[0]}°`
  if (r[1] != null) return `≤ ${r[1]}°`
  return ''
}

const ORDER = ['saddle_height_mm', 'saddle_setback_mm', 'seat_angle_deg', 'hand_reach_mm', 'hand_stack_mm', 'saddle_to_hand_drop_mm']
const measuredRows = computed(() => {
  const m = props.advice.measured || {}
  return ORDER.filter((k) => m[k] != null).map((k) => ({
    key: k,
    value: k === 'seat_angle_deg' ? `${fmt(m[k])}°` : `${Math.round(m[k])} mm`,
  }))
})
</script>

<style scoped>
.vfr-trust {
  border-left: 4px solid var(--rl-accent);
  background: var(--rl-mist);
  padding: 0.9rem 1rem;
  margin-bottom: 1.25rem;
}
.vfr-trust--low { border-left-color: #d9822b; background: #fdf3e7; }
.vfr-tag {
  font-family: var(--rl-font-mono);
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  border: 1px solid var(--rl-ink);
  padding: 0.1rem 0.45rem;
}
.vfr-joints {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
  gap: 12px;
}
.vfr-joint { background: var(--rl-paper); border: 1px solid var(--rl-line); padding: 1rem; }
.vfr-joint-name {
  font-family: var(--rl-font-display);
  text-transform: uppercase;
  font-size: 1.05rem;
  letter-spacing: 0.03em;
  margin: 0;
}
.vfr-status {
  font-family: var(--rl-font-mono);
  font-size: 0.68rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 0.1rem 0.4rem;
  background: var(--rl-mist);
  white-space: nowrap;
}
.vfr-joint--ok .vfr-status { background: var(--rl-accent); }
.vfr-joint--adjust .vfr-status { background: var(--rl-ink); color: #fff; }
.vfr-value {
  font-family: var(--rl-font-display);
  font-size: 2.4rem;
  line-height: 1;
  margin: 0.35rem 0 0.5rem;
}
.vfr-range, .vfr-basis {
  font-family: var(--rl-font-mono);
  font-size: 0.72rem;
  color: var(--rl-muted-2);
  margin: 0.3rem 0 0;
}
.vfr-text { margin: 0.55rem 0 0; font-size: 0.92rem; }
.vfr-locked {
  margin-top: 1.25rem;
  background: var(--rl-night);
  color: var(--rl-on-dark);
  padding: 1.25rem;
}
.vfr-locked h3 { font-family: var(--rl-font-display); text-transform: uppercase; font-size: 1.4rem; }
.vfr-locked p { color: var(--rl-on-dark-muted); }
.vfr-section { margin-top: 2rem; }
.vfr-h {
  font-family: var(--rl-font-display);
  text-transform: uppercase;
  font-size: 1.3rem;
  letter-spacing: 0.02em;
  margin-bottom: 0.25rem;
}
.vfr-lead { color: var(--rl-muted); font-size: 0.9rem; }
.vfr-measured {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 0;
  max-width: 560px;
  border-top: 1px solid var(--rl-line);
}
.vfr-measured dt, .vfr-measured dd {
  border-bottom: 1px solid var(--rl-line);
  padding: 0.5rem 0;
  margin: 0;
  font-weight: 400;
}
.vfr-measured dd { font-family: var(--rl-font-mono); text-align: right; }
.vfr-frame { border: 1px solid var(--rl-line); }
.vfr-cap { font-family: var(--rl-font-mono); font-size: 0.72rem; color: var(--rl-muted-2); margin-top: 0.3rem; }
.vfr-note { margin-top: 2rem; font-size: 0.85rem; color: var(--rl-muted); }
</style>
