<template>
  <div class="ms-screen d-print-none">
    <PageHeader :eyebrow="t('vc.eyebrow')" :title="t('vcm.title')" :lead="t('vcm.lead')" compact />
    <div class="d-flex flex-wrap gap-2 my-4">
      <button type="button" class="btn btn-primary" @click="print">{{ t('vcm.print') }}</button>
      <router-link to="/video-check" class="btn btn-outline-dark">← {{ t('vcm.back') }}</router-link>
    </div>
  </div>

  <!-- where the markers go: the same rider the video page shows -->
  <section class="ms-where">
    <h2 class="ms-h">{{ t('vcm.where') }}</h2>
    <div class="row g-4 align-items-center">
      <div class="col-md-6">
        <svg viewBox="0 0 300 260" class="ms-plate" role="img" :aria-label="t('vcm.where')">
          <rect width="300" height="260" class="ms-bg" />
          <line x1="0" :y1="T.y(0)" x2="300" :y2="T.y(0)" class="ms-ground" />
          <g :transform="T.transform">
            <path v-for="(d, i) in fig.far" :key="'fe' + i" :d="d" class="ms-far-edge" />
            <path v-for="(d, i) in fig.far" :key="'ff' + i" :d="d" class="ms-far" />
          </g>
          <circle v-for="(w, i) in bike.wheels" :key="'w' + i" :cx="T.x(w[0])" :cy="T.y(w[1])" :r="T.len(BIKE.wheelR)" class="ms-wheel" />
          <line v-for="(l, i) in bike.tubes" :key="'t' + i" :x1="T.x(l[0])" :y1="T.y(l[1])" :x2="T.x(l[2])" :y2="T.y(l[3])" class="ms-tube" />
          <g :transform="T.transform">
            <path v-for="(d, i) in fig.body" :key="'be' + i" :d="d" class="ms-body-edge" />
            <path v-for="(d, i) in fig.body" :key="'bf' + i" :d="d" class="ms-body" />
            <path v-for="(d, i) in fig.arm" :key="'ae' + i" :d="d" class="ms-body-edge" />
            <path v-for="(d, i) in fig.arm" :key="'af' + i" :d="d" class="ms-body" />
          </g>
          <g v-for="(m, i) in POINTS" :key="m">
            <circle :cx="T.x(at[m][0])" :cy="T.y(at[m][1])" r="6" class="ms-mark" />
            <circle :cx="T.x(at[m][0])" :cy="T.y(at[m][1])" r="2.6" class="ms-mark-dot" />
            <text :x="T.x(at[m][0]) + LABEL[m][0]" :y="T.y(at[m][1]) + LABEL[m][1]" class="ms-num">{{ i + 1 }}</text>
          </g>
        </svg>
      </div>
      <div class="col-md-6">
        <ol class="ms-list">
          <li v-for="m in POINTS" :key="m">{{ t('vcm.points.' + m) }}</li>
        </ol>
        <p class="small text-muted mb-0">{{ t('vcm.tip') }}</p>
      </div>
    </div>
  </section>

  <!-- the sheet: sizes in mm so it prints at actual size -->
  <section class="ms-sheet">
    <div class="ms-ruler">
      <svg width="100mm" height="9mm" viewBox="0 0 100 9" class="d-block">
        <rect x="0" y="0" width="100" height="3" fill="#0b0b0b" />
        <line v-for="i in 11" :key="i" :x1="(i - 1) * 10" y1="0" :x2="(i - 1) * 10" y2="6" stroke="#0b0b0b" stroke-width="0.4" />
        <text x="0" y="9" font-size="2.6" font-family="monospace">0</text>
        <text x="100" y="9" font-size="2.6" font-family="monospace" text-anchor="end">100 mm</text>
      </svg>
      <p class="ms-check">{{ t('vcm.check') }}</p>
    </div>
    <div v-for="pol in ['dark', 'light']" :key="pol" class="ms-group">
      <p class="ms-cap">{{ t('vcm.' + pol) }}</p>
      <div class="ms-grid">
        <div v-for="(lab, i) in LABELS" :key="pol + i" class="ms-cell">
          <div class="ms-disc" :class="'ms-disc--' + pol"><div class="ms-dot"></div></div>
          <div class="ms-lab">{{ lab ? t('vcm.short.' + lab) : t('vcm.spare') }}</div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import PageHeader from '@/components/PageHeader.vue'
import { sideFigure, toSvg } from '@/utils/mannequin'
import { BIKE, bikeLines, cyclist } from '@/utils/videoFit/cyclist'

const { t } = useI18n()
const POINTS = ['shoulder', 'elbow', 'wrist', 'hip', 'knee', 'ankle', 'foot']
const LABELS = [...POINTS, null]
// where each number sits next to its marker (px)
const LABEL = { shoulder: [-4, -11], elbow: [-14, 12], wrist: [7, -8], hip: [-16, 4], knee: [9, -5], ankle: [-16, 4], foot: [8, 12] }
const c = cyclist(-90)
const fig = sideFigure(c.pose, c.far)
const bike = bikeLines(c)
const at = { ...c.joints, foot: [c.joints.ball[0] - 0.012, c.joints.ball[1] + 0.012] }
const T = toSvg(250, 138, 250)

function print() {
  window.print()
}
</script>

<style scoped>
.ms-h { font-family: var(--rl-font-display); text-transform: uppercase; font-size: 1.5rem; }
.ms-where { margin-bottom: 2rem; }
.ms-plate { width: 100%; height: auto; display: block; }
.ms-bg { fill: var(--rl-night); }
.ms-body-edge { fill: #e6e8e2; stroke: #e6e8e2; stroke-width: 0.0095; stroke-linejoin: round; }
.ms-body { fill: #262926; }
.ms-far-edge { fill: #8d918a; stroke: #8d918a; stroke-width: 0.0095; stroke-linejoin: round; }
.ms-far { fill: #1a1c1a; }
/* bike drawn faint so the markers stand out */
.ms-ground { stroke: #4a4e48; }
.ms-wheel { fill: none; stroke: #3a3e39; stroke-width: 2; }
.ms-tube { stroke: #3a3e39; stroke-width: 2.6; stroke-linecap: round; }
.ms-mark { fill: #fff; stroke: #0b0b0b; stroke-width: 1; }
.ms-mark-dot { fill: #0b0b0b; }
.ms-num { fill: var(--rl-accent); font-family: var(--rl-font-mono); font-size: 11px; font-weight: 700; }
.ms-list li { margin-bottom: 0.4rem; }

.ms-sheet {
  width: 190mm;
  max-width: 100%;
  margin: 0 auto 3rem;
  padding: 6mm;
  background: #fff;
  border: 1px solid var(--rl-line);
}
.ms-check { font-size: 3mm; margin: 1mm 0 4mm; }
.ms-cap { font-family: var(--rl-font-mono); font-size: 2.8mm; text-transform: uppercase; letter-spacing: 0.08em; margin: 2mm 0 1mm; }
.ms-grid { display: grid; grid-template-columns: repeat(4, 44mm); gap: 2mm; justify-content: center; }
.ms-cell { display: flex; flex-direction: column; align-items: center; }
.ms-disc {
  width: 44mm;
  height: 44mm;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  outline: 0.2mm dashed #b8bbb5; /* cut line */
  outline-offset: 1mm;
  -webkit-print-color-adjust: exact;
  print-color-adjust: exact;
}
.ms-dot { width: 24mm; height: 24mm; border-radius: 50%; }
.ms-disc--dark { background: #fff; border: 0.3mm solid #e2e4df; }
.ms-disc--dark .ms-dot { background: #000; }
.ms-disc--light { background: #000; }
.ms-disc--light .ms-dot { background: #fff; }
.ms-lab { font-family: var(--rl-font-mono); font-size: 2.6mm; margin-top: 2mm; color: #555; }

@media print {
  @page { size: A4; margin: 8mm; }
  .ms-where { break-after: page; }
  .ms-sheet { border: 0; padding: 0; margin: 0 auto; width: 190mm; }
}
</style>
