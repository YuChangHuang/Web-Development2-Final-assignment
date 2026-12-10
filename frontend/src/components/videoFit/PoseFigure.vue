<template>
  <!-- The rider at the bottom (solid) and top (dashed) of the stroke, in mm with the bottom bracket at 0,0. -->
  <svg class="pf" :viewBox="viewBox" role="img" :aria-label="t('vc.figure.title')">
    <circle cx="0" cy="0" :r="crank" class="pf-crank" />
    <circle cx="0" cy="0" r="12" class="pf-bb" />
    <g v-for="(p, k) in shown" :key="k" :class="'pf-pose pf-pose--' + k">
      <polyline :points="line(p, ['ball', 'ankle', 'knee', 'hip', 'shoulder', 'elbow', 'hand'])" />
      <!-- the pose model gives the nose; the head's centre is about 8 cm behind it -->
      <line v-if="p.head" :x1="p.shoulder[0]" :y1="-p.shoulder[1]" :x2="p.head[0] - 80" :y2="-p.head[1]" class="pf-neck" />
      <circle v-if="p.head" :cx="p.head[0] - 80" :cy="-p.head[1]" r="100" class="pf-head" />
      <circle v-for="j in JOINTS" v-show="p[j]" :key="j" :cx="p[j]?.[0]" :cy="-(p[j]?.[1] ?? 0)" r="14" class="pf-joint" />
    </g>
    <g class="pf-legend" :transform="`translate(${box[0] + 20}, ${box[1] + 40})`">
      <line x1="0" y1="0" x2="60" y2="0" class="pf-l pf-l--bottom" />
      <text x="75" y="10">{{ t('vc.figure.bottom') }}</text>
      <line x1="0" y1="45" x2="60" y2="45" class="pf-l pf-l--top" />
      <text x="75" y="55">{{ t('vc.figure.top') }}</text>
    </g>
  </svg>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'

const props = defineProps({ poses: { type: Object, required: true }, crank: { type: Number, default: 172.5 } })
const { t } = useI18n()
const JOINTS = ['ankle', 'knee', 'hip', 'shoulder', 'elbow', 'hand']

// Poses face +x; a rider filmed from the left faces -x, so mirror to always face right.
const shown = computed(() => {
  const out = {}
  for (const k of ['top', 'bottom']) {
    const p = props.poses[k]
    if (!p) continue
    const flip = p.shoulder && p.hip && p.shoulder[0] < p.hip[0] ? -1 : 1
    out[k] = Object.fromEntries(Object.entries(p).map(([j, v]) => [j, Array.isArray(v) ? [v[0] * flip, v[1]] : v]))
  }
  return out
})
const box = computed(() => {
  const xs = [-props.crank, props.crank]
  const ys = [-props.crank, props.crank]
  for (const p of Object.values(shown.value)) for (const v of Object.values(p)) if (Array.isArray(v)) { xs.push(v[0]); ys.push(-v[1]) }
  const pad = 130
  return [Math.min(...xs) - pad, Math.min(...ys) - pad, Math.max(...xs) + pad, Math.max(...ys) + pad]
})
const viewBox = computed(() => `${box.value[0]} ${box.value[1]} ${box.value[2] - box.value[0]} ${box.value[3] - box.value[1]}`)
const line = (p, keys) => keys.filter((k) => p[k]).map((k) => `${p[k][0]},${-p[k][1]}`).join(' ')
</script>

<style scoped>
.pf { width: 100%; height: auto; max-height: 420px; display: block; background: var(--rl-night); }
.pf-crank { fill: none; stroke: #4a4e48; stroke-width: 6; stroke-dasharray: 18 14; }
.pf-bb { fill: #8d918a; }
.pf-pose polyline { fill: none; stroke-width: 22; stroke-linecap: round; stroke-linejoin: round; }
.pf-pose--bottom polyline { stroke: var(--rl-accent); }
.pf-pose--top polyline { stroke: #e6e8e2; stroke-dasharray: 40 30; stroke-width: 14; }
.pf-head { fill: none; stroke: #8d918a; stroke-width: 8; }
.pf-neck { stroke: #8d918a; stroke-width: 8; }
.pf-joint { fill: var(--rl-night); stroke: #fff; stroke-width: 6; }
.pf-legend text { fill: #e6e8e2; font-family: var(--rl-font-mono); font-size: 34px; }
.pf-l { stroke-width: 14; }
.pf-l--bottom { stroke: var(--rl-accent); }
.pf-l--top { stroke: #e6e8e2; stroke-dasharray: 20 14; }
</style>
