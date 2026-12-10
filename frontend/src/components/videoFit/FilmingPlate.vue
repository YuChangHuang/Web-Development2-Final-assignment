<template>
  <!-- How to film: seen from above (camera square to the bike) and what the camera should see. -->
  <svg class="fp" viewBox="0 0 560 330" role="img" :aria-label="t('vc.film.title')">
    <rect width="560" height="330" class="fp-bg" />

    <!-- plan view -->
    <text x="18" y="26" class="fp-kicker">{{ t('vc.plate.top') }}</text>
    <g>
      <rect x="40" y="70" width="140" height="34" class="fp-trainer" />
      <line x1="30" y1="87" x2="210" y2="87" class="fp-bike" />
      <rect x="28" y="84" width="72" height="6" class="fp-wheel" />
      <rect x="138" y="84" width="72" height="6" class="fp-wheel" />
      <line x1="178" y1="70" x2="178" y2="104" class="fp-bike" />
      <circle cx="112" cy="87" r="4" class="fp-dot" />
      <!-- camera on the BB's perpendicular -->
      <line x1="112" y1="95" x2="112" y2="262" class="fp-ray" />
      <path d="M112 112 h10 v-10" class="fp-right" />
      <g transform="translate(112 278)">
        <rect x="-16" y="-10" width="32" height="20" rx="2" class="fp-cam" />
        <circle cx="0" cy="-10" r="6" class="fp-cam" />
      </g>
      <line x1="150" y1="87" x2="150" y2="270" class="fp-dim" />
      <line x1="144" y1="87" x2="156" y2="87" class="fp-dim" />
      <line x1="144" y1="270" x2="156" y2="270" class="fp-dim" />
      <text x="158" y="182" class="fp-label">2.5–3 m</text>
      <text x="18" y="312" class="fp-note">{{ t('vc.plate.square') }}</text>
    </g>

    <line x1="236" y1="18" x2="236" y2="312" class="fp-sep" />

    <!-- camera view -->
    <text x="252" y="26" class="fp-kicker">{{ t('vc.plate.camera') }}</text>
    <g>
      <path :d="frame" class="fp-frame" />
      <line :x1="262" :y1="T.y(c.joints.hip[1])" :x2="548" :y2="T.y(c.joints.hip[1])" class="fp-ray" />
      <text x="266" :y="T.y(c.joints.hip[1]) - 6" class="fp-label">{{ t('vc.plate.lens') }}</text>
      <line x1="262" :y1="T.y(0)" x2="548" :y2="T.y(0)" class="fp-ground" />
      <!-- trainer -->
      <path :d="trainer" class="fp-trainer" />
      <!-- far leg and arm behind the bike -->
      <g :transform="T.transform">
        <path v-for="(d, i) in fig.far" :key="'fe' + i" :d="d" class="fp-far-edge" />
        <path v-for="(d, i) in fig.far" :key="'ff' + i" :d="d" class="fp-far" />
      </g>
      <circle v-for="(w, i) in bike.wheels" :key="'w' + i" :cx="T.x(w[0])" :cy="T.y(w[1])" :r="T.len(BIKE.wheelR)" class="fp-wheel-side" />
      <line v-for="(l, i) in bike.tubes" :key="'t' + i" :x1="T.x(l[0])" :y1="T.y(l[1])" :x2="T.x(l[2])" :y2="T.y(l[3])" class="fp-tube" />
      <line :x1="T.x(bike.saddle[0])" :y1="T.y(bike.saddle[1])" :x2="T.x(bike.saddle[2])" :y2="T.y(bike.saddle[3])" class="fp-saddle" />
      <circle :cx="T.x(0)" :cy="T.y(BIKE.bbHeight)" :r="T.len(BIKE.crank)" class="fp-crank" />
      <g :transform="T.transform">
        <path v-for="(d, i) in fig.body" :key="'be' + i" :d="d" class="fp-body-edge" />
        <path v-for="(d, i) in fig.body" :key="'bf' + i" :d="d" class="fp-body" />
        <path v-for="(d, i) in fig.arm" :key="'ae' + i" :d="d" class="fp-body-edge" />
        <path v-for="(d, i) in fig.arm" :key="'af' + i" :d="d" class="fp-body" />
      </g>
      <!-- the crank, near pedal at the bottom -->
      <line :x1="T.x(0)" :y1="T.y(BIKE.bbHeight)" :x2="T.x(0)" :y2="T.y(BIKE.bbHeight - BIKE.crank)" class="fp-crank-arm" />
      <circle v-for="m in marks" :key="m.k" :cx="T.x(m.p[0])" :cy="T.y(m.p[1])" r="4.2" class="fp-marker" />
      <text x="252" y="312" class="fp-note">{{ t('vc.plate.whole') }}</text>
    </g>
  </svg>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { sideFigure, toSvg } from '@/utils/mannequin'
import { BIKE, bikeLines, cyclist } from '@/utils/videoFit/cyclist'

const { t } = useI18n()
const c = cyclist(-90)
const fig = sideFigure(c.pose, c.far)
const bike = bikeLines(c)
// rider 1 unit = 255 px, BB a little left of centre, floor near the bottom of the frame
const T = toSvg(255, 405, 268)
const marks = computed(() => [
  ['shoulder', c.joints.shoulder], ['elbow', c.joints.elbow], ['wrist', c.joints.wrist], ['hip', c.joints.hip],
  ['knee', c.joints.knee], ['ankle', c.joints.ankle], ['foot', c.joints.ball],
].map(([k, p]) => ({ k, p })))

// camera frame corners, 16:9
const frame = (() => {
  const x0 = 262, y0 = 44, x1 = 548, y1 = 44 + (286 * 9) / 16, s = 16
  return `M${x0} ${y0 + s}V${y0}H${x0 + s} M${x1 - s} ${y0}H${x1}V${y0 + s} M${x1} ${y1 - s}V${y1}H${x1 - s} M${x0 + s} ${y1}H${x0}V${y1 - s}`
})()
const trainer = (() => {
  const ax = T.x(BIKE.rearX), ay = T.y(BIKE.wheelR), gy = T.y(0)
  return `M${ax - 34} ${gy} L${ax} ${ay} L${ax + 30} ${gy} M${ax - 40} ${gy} H${ax + 36}`
})()
</script>

<style scoped>
.fp { width: 100%; height: auto; display: block; }
.fp-bg { fill: var(--rl-night); }
.fp-kicker { fill: var(--rl-accent); font-family: var(--rl-font-mono); font-size: 10px; letter-spacing: 0.14em; text-transform: uppercase; }
.fp-note { fill: #b9bcb7; font-family: var(--rl-font-mono); font-size: 9.5px; }
.fp-label { fill: var(--rl-accent); font-family: var(--rl-font-mono); font-size: 10px; }
.fp-sep { stroke: #2b2e2a; }
.fp-trainer { fill: none; stroke: #8d918a; stroke-width: 1.5; }
.fp-bike { stroke: #e6e8e2; stroke-width: 3; }
.fp-wheel { fill: #e6e8e2; }
.fp-dot { fill: var(--rl-accent); }
.fp-ray { stroke: var(--rl-accent); stroke-width: 1; stroke-dasharray: 4 4; }
.fp-right { fill: none; stroke: var(--rl-accent); stroke-width: 1.2; }
.fp-cam { fill: var(--rl-night); stroke: var(--rl-accent); stroke-width: 1.6; }
.fp-dim { stroke: #8d918a; stroke-width: 1; }
.fp-frame { fill: none; stroke: #e6e8e2; stroke-width: 1.5; }
.fp-ground { stroke: #8d918a; stroke-width: 1.2; }
.fp-wheel-side { fill: none; stroke: #8d918a; stroke-width: 2.5; }
.fp-tube { stroke: #8d918a; stroke-width: 3.2; stroke-linecap: round; }
.fp-saddle { stroke: #e6e8e2; stroke-width: 3.5; stroke-linecap: round; }
.fp-crank { fill: none; stroke: #4a4e48; stroke-width: 1; stroke-dasharray: 2 3; }
.fp-crank-arm { stroke: #e6e8e2; stroke-width: 3; stroke-linecap: round; }
.fp-body-edge { fill: #e6e8e2; stroke: #e6e8e2; stroke-width: 0.0095; stroke-linejoin: round; }
.fp-body { fill: #262926; }
.fp-far-edge { fill: #8d918a; stroke: #8d918a; stroke-width: 0.0095; stroke-linejoin: round; }
.fp-far { fill: #1a1c1a; }
.fp-marker { fill: #fff; stroke: #0b0b0b; stroke-width: 2.4; }
</style>
