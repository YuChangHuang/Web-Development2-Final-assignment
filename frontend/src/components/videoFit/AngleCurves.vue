<template>
  <div class="ac">
    <figure v-for="c in charts" :key="c.key" class="ac-chart">
      <figcaption class="ac-cap">
        <span>{{ t('vc.joint.' + c.key) }}</span>
        <span class="ac-stat">min {{ c.min }}° · max {{ c.max }}°</span>
      </figcaption>
      <svg viewBox="0 0 300 70" preserveAspectRatio="none" class="ac-svg" role="img" :aria-label="t('vc.joint.' + c.key)">
        <rect v-if="c.band" x="0" :y="c.band[0]" width="300" :height="c.band[1] - c.band[0]" class="ac-band" />
        <polyline :points="c.points" class="ac-line" vector-effect="non-scaling-stroke" />
      </svg>
    </figure>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps({ series: { type: Object, required: true }, items: { type: Array, default: () => [] } })
const { t } = useI18n()
const KEYS = ['knee', 'hip', 'trunk', 'elbow']

const charts = computed(() =>
  KEYS.filter((k) => Array.isArray(props.series[k]) && props.series[k].some((v) => v != null)).map((k) => {
    const s = props.series[k]
    const vals = s.filter((v) => v != null && Number.isFinite(v))
    const item = props.items.find((i) => i.key === k)
    const range = item?.range
    const lo = Math.min(...vals, range?.[0] ?? Infinity) - 4
    const hi = Math.max(...vals, range?.[1] ?? -Infinity) + 4
    const y = (v) => 70 - ((v - lo) / (hi - lo)) * 70
    const pts = []
    s.forEach((v, i) => { if (v != null && Number.isFinite(v)) pts.push(`${((i / (s.length - 1)) * 300).toFixed(1)},${y(v).toFixed(1)}`) })
    // the knee range only applies at the bottom of the stroke, so it is drawn as a band the lowest points should touch
    const band = range && range[0] != null && range[1] != null ? [y(range[1]), y(range[0])] : null
    return { key: k, points: pts.join(' '), band, min: Math.round(Math.min(...vals)), max: Math.round(Math.max(...vals)) }
  }),
)
</script>

<style scoped>
.ac { display: grid; gap: 0.75rem; }
.ac-chart { margin: 0; }
.ac-cap { display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 0.15rem; }
.ac-stat { font-family: var(--rl-font-mono); font-size: 0.72rem; color: var(--rl-muted-2); }
.ac-svg { width: 100%; height: 70px; display: block; background: var(--rl-mist); }
.ac-band { fill: var(--rl-accent); opacity: 0.55; }
.ac-line { fill: none; stroke: var(--rl-ink); stroke-width: 1.6; stroke-linejoin: round; }
</style>
