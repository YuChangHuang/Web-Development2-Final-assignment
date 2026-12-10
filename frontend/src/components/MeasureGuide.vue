<template>
  <div class="measure-guide">
    <div class="mg-stage">
      <Transition name="mg-swap" mode="out-in">
        <svg :key="plate.key" viewBox="0 0 360 420" role="img" :aria-labelledby="'mg-t-' + plate.key" class="mg-plate">
          <title :id="'mg-t-' + plate.key">{{ t('mg.title.' + plate.key) }}</title>
          <defs>
            <pattern id="mg-grid" width="20" height="20" patternUnits="userSpaceOnUse"><path d="M20 0H0V20" class="mg-grid" /></pattern>
          </defs>
          <rect width="360" height="420" class="mg-bg" />
          <rect width="360" height="420" fill="url(#mg-grid)" />
          <text x="18" y="28" class="mg-kicker">{{ kicker }}</text>

          <!-- floor, and the wall where the measurement is taken against one -->
          <path :d="hatch(plate.floorFrom ?? 50, 344)" class="mg-hatch" />
          <line :x1="plate.floorFrom ?? 50" :y1="FLOOR" x2="344" :y2="FLOOR" class="mg-ground" />
          <template v-if="plate.wall">
            <path :d="wallHatch(plate.wall)" class="mg-hatch" />
            <line :x1="plate.wall" y1="44" :x2="plate.wall" :y2="FLOOR" class="mg-ground" />
          </template>

          <!-- furniture under the rider -->
          <g v-if="plate.chair" class="mg-prop">
            <rect v-bind="plate.chair.seat" />
            <rect v-bind="plate.chair.legBack" />
            <rect v-bind="plate.chair.legFront" />
          </g>
          <rect v-if="plate.scale" v-bind="plate.scale" class="mg-prop" />

          <!-- the rider: far limbs, the inseam book between the legs, then the body; outline pass, then fill -->
          <g :transform="plate.tf">
            <path v-for="(d, i) in plate.fig.far" :key="'fe' + i" :d="d" class="mg-far-edge" />
            <path v-for="(d, i) in plate.fig.far" :key="'ff' + i" :d="d" class="mg-far" />
          </g>
          <g :transform="plate.tf">
            <path v-for="(d, i) in plate.fig.body" :key="'be' + i" :d="d" class="mg-body-edge" />
            <path v-for="(d, i) in plate.fig.body" :key="'bf' + i" :d="d" class="mg-body" />
            <path v-for="(d, i) in plate.fig.arm" :key="'ae' + i" :d="d" class="mg-body-edge" />
            <path v-for="(d, i) in plate.fig.arm" :key="'af' + i" :d="d" class="mg-body" />
          </g>
          <!-- the inseam book sits between the legs: drawn see-through over the near leg -->
          <g v-if="plate.book" class="mg-set is-on">
            <rect v-bind="plate.book.rect" class="mg-book mg-book--between" />
            <line v-bind="plate.book.spine" class="mg-book-spine" />
          </g>
          <g v-if="plate.headBook" class="mg-set is-on">
            <rect v-bind="plate.headBook" class="mg-book" />
          </g>

          <!-- landmarks and dimension lines -->
          <g class="mg-set is-on">
            <line v-for="(e, i) in plate.ext ?? []" :key="'x' + i" v-bind="e" class="mg-ext" />
            <path v-if="plate.push" :d="plate.push" class="mg-push" />
            <circle v-for="(p, i) in plate.points ?? []" :key="'p' + i" :cx="p[0]" :cy="p[1]" r="3.4" class="mg-point" />
            <template v-for="(d, i) in plate.dims" :key="'d' + i">
              <line :x1="d.x1" :y1="d.y1" :x2="d.x2" :y2="d.y2" pathLength="1" class="mg-dim mg-draw" />
              <path :d="d.ends" class="mg-dim" />
              <text
                class="mg-label mg-knock"
                :text-anchor="d.anchor ?? 'middle'"
                :transform="`translate(${d.lx} ${d.ly}) rotate(${d.rot ?? 0})`"
              >{{ d.label }}<tspan v-if="d.value" class="mg-value" dx="8">{{ d.value }}</tspan></text>
            </template>
            <text v-for="(n, i) in plate.notes ?? []" :key="'n' + i" :x="n.x" :y="n.y" :text-anchor="n.anchor ?? 'start'" class="mg-note mg-knock">{{ n.text }}</text>
          </g>
        </svg>
      </Transition>
    </div>

    <dl class="mg-readout">
      <div v-for="r in READOUT" :key="r.key" class="mg-readout__cell" :class="{ 'is-active': active === r.key }">
        <dt>{{ t(r.label) }}</dt>
        <dd>
          <template v-if="valid(r.key)">{{ r.key === 'toe_touch' ? TOE_SHORT[values[r.key]] : values[r.key] }}<small> {{ r.unit }}</small></template>
          <template v-else>&mdash;</template>
        </dd>
      </div>
    </dl>
  </div>
</template>

<script setup>
// "How to measure" plates for the measurements form. Every figure is the same drawing mannequin
// (utils/mannequin.js) built from human segment proportions, posed for each measurement, so the
// dimension lines start and end at the real landmarks: the crotch for the inseam, the notch between
// the collarbones for sternum height, the bony point of the shoulder for arm length, and so on.
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import {
  armForward,
  backOfBody,
  frontFigure,
  frontPose,
  plank,
  seatedAgainstWall,
  sideFigure,
  SEG,
  standingAgainstWall,
  toeTouch,
  toSvg,
} from '@/utils/mannequin'

const { t } = useI18n()

const props = defineProps({
  active: { type: String, default: null },
  values: { type: Object, default: () => ({}) },
})

const FLOOR = 392
const STATURE_PX = 318

const READOUT = [
  { key: 'height_cm', label: 'mg.height', unit: 'cm' },
  { key: 'inseam_cm', label: 'mg.inseam', unit: 'cm' },
  { key: 'sternum_height_cm', label: 'mg.sternum', unit: 'cm' },
  { key: 'arm_length_cm', label: 'mg.arm', unit: 'cm' },
  { key: 'shoulder_width_cm', label: 'mg.shoulders', unit: 'cm' },
  { key: 'thigh_length_cm', label: 'mg.thigh', unit: 'cm' },
  { key: 'weight_kg', label: 'mg.weight', unit: 'kg' },
  { key: 'toe_touch', label: 'mg.toe', unit: 'cm' },
]

const PLATE_FOR = {
  height_cm: 'height',
  inseam_cm: 'inseam',
  sternum_height_cm: 'sternum',
  arm_length_cm: 'arm',
  shoulder_width_cm: 'shoulder',
  thigh_length_cm: 'thigh',
  weight_kg: 'weight',
  toe_touch: 'toe',
  plank: 'plank',
}
const ORDER = ['height', 'inseam', 'sternum', 'arm', 'shoulder', 'thigh', 'weight', 'toe', 'plank']

/** Fingertips above the floor for each toe-touch answer, as a share of stature (180 cm figure). */
const TOE_GAP = { gt20: 25 / 180, '10_20': 15 / 180, lt10: 5 / 180, floor: 0 }
const TOE_SHORT = { gt20: '>20', '10_20': '10–20', lt10: '<10', floor: '0' }
const TOE_LABEL = { gt20: '> 20 CM', '10_20': '10–20 CM', lt10: '< 10 CM', floor: '0 CM' }

const up = (key, args) => t(key, args ?? {}).toLocaleUpperCase()
const valid = (key) => {
  const v = props.values?.[key]
  if (key === 'toe_touch') return typeof v === 'string' && v !== ''
  return typeof v === 'number' && Number.isFinite(v) && v > 0
}
const shown = (key) => (valid(key) ? `${props.values[key]} CM` : '')

const plateKey = computed(() => PLATE_FOR[props.active] ?? 'height')
const kicker = computed(() => {
  const i = ORDER.indexOf(plateKey.value) + 1
  return `${String(i).padStart(2, '0')} / ${up('mg.kicker.' + plateKey.value)}`
})

// ---------- small drawing helpers (pixels) ----------

function hatch(x1, x2) {
  let d = ''
  for (let x = x1 + 6; x <= x2; x += 10) d += `M${x} ${FLOOR} l-7 7`
  return d
}
function wallHatch(x) {
  let d = ''
  for (let y = 48; y <= FLOOR - 4; y += 10) d += `M${x} ${y} l-7 7`
  return d
}
/** Vertical dimension at x from y1 to y2 (pixels), label beside it. */
function dimV(x, y1, y2, label, value, side = -1) {
  const ends = `M${x - 6} ${y1}h12M${x - 6} ${y2}h12M${x - 3.5} ${y1 + 3.5}l7 -7M${x - 3.5} ${y2 + 3.5}l7 -7`
  return { x1: x, y1, x2: x, y2, ends, label, value, lx: x + side * 10, ly: (y1 + y2) / 2, rot: side < 0 ? -90 : 90 }
}
/** Horizontal dimension at y from x1 to x2, label above. */
function dimH(y, x1, x2, label, value, below = false) {
  const ends = `M${x1} ${y - 6}v12M${x2} ${y - 6}v12M${x1 - 3.5} ${y + 3.5}l7 -7M${x2 - 3.5} ${y + 3.5}l7 -7`
  return { x1, y1: y, x2, y2: y, ends, label, value, lx: (x1 + x2) / 2, ly: below ? y + 18 : y - 9 }
}

function sidePlate(pose, ox, scale = STATURE_PX, farShift = [0.012, 0.004]) {
  const T = toSvg(scale, ox, FLOOR)
  const far = {}
  for (const [k, v] of Object.entries(pose)) {
    far[k] = Array.isArray(v) && v.length === 2 && typeof v[0] === 'number' ? [v[0] - farShift[0], v[1] + farShift[1]] : v
  }
  return { T, fig: sideFigure(pose, far) }
}

// ---------- the plates ----------

const WALL = 64

function heightPlate() {
  const pose = standingAgainstWall()
  const back = backOfBody(pose)
  const ox = WALL - back[0] * STATURE_PX + 1
  const { T, fig } = sidePlate(pose, ox)
  const top = T.y(SEG.headTop)
  const bookRight = T.x(pose.headCentre[0] + 0.1)
  return {
    key: 'height',
    wall: WALL,
    tf: T.transform,
    fig,
    headBook: { x: WALL, y: top - 12, width: bookRight - WALL, height: 12 },
    ext: [{ x1: bookRight, y1: top, x2: 330, y2: top }],
    dims: [dimV(318, FLOOR, top, up('mg.height'), shown('height_cm'), 1)],
    notes: [{ x: bookRight + 6, y: top - 5, text: up('mg.bookFlat') }],
  }
}

function inseamPlate() {
  const pose = standingAgainstWall()
  const back = backOfBody(pose)
  const ox = WALL - back[0] * STATURE_PX + 1
  const { T, fig } = sidePlate(pose, ox)
  const crotch = T.y(SEG.crotch)
  const w = T.len(0.15)
  const h = T.len(0.1)
  return {
    key: 'inseam',
    wall: WALL,
    tf: T.transform,
    fig,
    book: {
      rect: { x: WALL, y: crotch, width: w, height: h },
      spine: { x1: WALL, y1: crotch + 1.5, x2: WALL + w, y2: crotch + 1.5 },
    },
    push: `M${WALL + w / 2 - 5} ${crotch + h + 16} l5 -5 l5 5 M${WALL + w / 2 - 5} ${crotch + h + 26} l5 -5 l5 5`,
    ext: [{ x1: 38, y1: crotch, x2: WALL, y2: crotch }],
    dims: [dimV(44, FLOOR, crotch, up('mg.inseam'), shown('inseam_cm'))],
    notes: [
      { x: WALL + w + 8, y: crotch + 4, text: up('mg.spineUp') },
      { x: WALL + w + 8, y: crotch + 16, text: up('mg.pullUp') },
    ],
  }
}

function frontPlateBase(ox = 180) {
  const pose = frontPose()
  const T = toSvg(STATURE_PX, ox, FLOOR)
  return { pose, T, fig: { far: [], body: frontFigure(pose), arm: [] } }
}

function sternumPlate() {
  const { pose, T, fig } = frontPlateBase(160)
  const nx = T.x(pose.notch[0])
  const ny = T.y(pose.notch[1])
  return {
    key: 'sternum',
    tf: T.transform,
    fig,
    points: [[nx, ny]],
    ext: [{ x1: nx + 6, y1: ny, x2: 316, y2: ny }],
    dims: [dimV(308, FLOOR, ny, up('mg.sternum'), shown('sternum_height_cm'), 1)],
    notes: [
      { x: nx + 10, y: ny - 22, text: up('mg.notch1') },
      { x: nx + 10, y: ny - 11, text: up('mg.notch2') },
    ],
  }
}

function armPlate() {
  const pose = armForward()
  const { T, fig } = sidePlate(pose, 96)
  const sx = T.x(pose.shoulder[0])
  const sy = T.y(pose.shoulder[1])
  const fx = T.x(pose.fistCentre[0])
  const fy = T.y(pose.fistCentre[1])
  const y = sy - 44
  return {
    key: 'arm',
    tf: T.transform,
    fig,
    points: [[sx, sy], [fx, fy]],
    ext: [
      { x1: sx, y1: sy - 6, x2: sx, y2: y - 6 },
      { x1: fx, y1: fy - 6, x2: fx, y2: y - 6 },
    ],
    dims: [dimH(y, sx, fx, up('mg.arm'), shown('arm_length_cm'))],
    notes: [
      { x: sx - 12, y: y - 26, text: up('mg.acromion') },
      { x: fx, y: fy + 24, text: up('mg.fistMiddle'), anchor: 'middle' },
    ],
  }
}

function shoulderPlate() {
  const { pose, T, fig } = frontPlateBase(180)
  const r = [T.x(pose.r.shoulder[0]), T.y(pose.r.shoulder[1])]
  const l = [T.x(pose.l.shoulder[0]), T.y(pose.l.shoulder[1])]
  const y = r[1] - 62
  return {
    key: 'shoulder',
    tf: T.transform,
    fig,
    points: [l, r],
    ext: [
      { x1: l[0], y1: l[1] - 5, x2: l[0], y2: y - 6 },
      { x1: r[0], y1: r[1] - 5, x2: r[0], y2: y - 6 },
    ],
    dims: [dimH(y, l[0], r[0], up('mg.shoulder'), shown('shoulder_width_cm'))],
    notes: [
      { x: r[0] + 10, y: r[1] + 4, text: up('mg.bony') },
      { x: 18, y: 404, text: up('mg.fromBehind') },
    ],
  }
}

function thighPlate() {
  const pose = seatedAgainstWall()
  const back = backOfBody(pose)
  const ox = WALL - back[0] * STATURE_PX + 1
  const { T, fig } = sidePlate(pose, ox)
  const seatY = T.y(0.237)
  const kneeFront = T.x(pose.knee[0] + SEG.kneeFront)
  // dimension line above the head, so it crosses no part of the body
  const y = T.y(pose.headCentre[1] + 0.066) - 18
  return {
    key: 'thigh',
    wall: WALL,
    tf: T.transform,
    fig,
    chair: {
      seat: { x: WALL, y: seatY, width: T.len(0.28), height: 7 },
      legBack: { x: WALL + 6, y: seatY + 7, width: 5, height: FLOOR - seatY - 7 },
      legFront: { x: WALL + T.len(0.28) - 11, y: seatY + 7, width: 5, height: FLOOR - seatY - 7 },
    },
    points: [[kneeFront, T.y(pose.knee[1])]],
    ext: [{ x1: kneeFront, y1: T.y(pose.knee[1]) - 6, x2: kneeFront, y2: y - 6 }],
    dims: [dimH(y, WALL, kneeFront, up('mg.thigh'), shown('thigh_length_cm'))],
    notes: [
      { x: WALL + 8, y: y - 26, text: up('mg.buttWall') },
      { x: kneeFront + 8, y: T.y(pose.knee[1]) + 4, text: up('mg.kneeFront') },
    ],
  }
}

function weightPlate() {
  const { T, fig } = frontPlateBase(180)
  return {
    key: 'weight',
    tf: T.transform,
    fig,
    scale: { x: 180 - 46, y: FLOOR - 9, width: 92, height: 9, rx: 2 },
    notes: [{ x: 230, y: FLOOR - 16, text: valid('weight_kg') ? `${props.values.weight_kg} KG` : up('mg.scale') }],
    dims: [],
  }
}

function toePlate() {
  const level = valid('toe_touch') ? props.values.toe_touch : 'lt10'
  const pose = toeTouch(TOE_GAP[level] ?? TOE_GAP.lt10)
  const { T, fig } = sidePlate(pose, 150)
  const fx = T.x(pose.fingertip[0])
  const fy = T.y(Math.max(0, pose.fingertip[1]))
  const dims = []
  if (level !== 'floor') {
    const d = dimV(fx + 22, FLOOR, fy, TOE_LABEL[level], '', 1)
    dims.push({ ...d, lx: fx + 32, ly: (FLOOR + fy) / 2 + 4, rot: 0, anchor: 'start' })
  }
  return {
    key: 'toe',
    tf: T.transform,
    fig,
    points: [[fx, fy]],
    ext: [{ x1: fx + 4, y1: fy, x2: fx + 30, y2: fy }],
    dims,
    notes: [
      { x: 18, y: 60, text: up('mg.legsStraight') },
      { x: fx - 10, y: fy - 10, text: level === 'floor' ? up('mg.touches') : up('mg.gap'), anchor: 'end' },
    ],
  }
}

function plankPlate() {
  const pose = plank()
  const { T, fig } = sidePlate(pose, 70, STATURE_PX * 0.92)
  const a = [T.x(pose.ankle[0]), T.y(pose.ankle[1])]
  const s = [T.x(pose.shoulder[0]), T.y(pose.shoulder[1])]
  const head = [T.x(pose.headCentre[0]), T.y(pose.headCentre[1])]
  const sec = { lt30: '< 30 S', '30_60': '30–60 S', '60_90': '60–90 S', gt90: '> 90 S' }[props.values?.plank] ?? ''
  return {
    key: 'plank',
    tf: T.transform,
    fig,
    ext: [{ x1: a[0] - 10, y1: a[1] - 18, x2: head[0] + 20, y2: s[1] - 40 }],
    dims: [],
    notes: [
      { x: 40, y: 150, text: up('mg.oneLine') },
      { x: 40, y: 168, text: up('mg.elbowsUnder') },
      { x: 40, y: 196, text: sec ? up('mg.held', { s: sec }) : up('mg.time') },
    ],
  }
}

const BUILD = {
  height: heightPlate,
  inseam: inseamPlate,
  sternum: sternumPlate,
  arm: armPlate,
  shoulder: shoulderPlate,
  thigh: thighPlate,
  weight: weightPlate,
  toe: toePlate,
  plank: plankPlate,
}
const plate = computed(() => BUILD[plateKey.value]())
</script>

<style scoped>
/* Technical-plate style to match the hero geometry drawing: dark plate, light outline on a
   dark figure, lime dimension lines with end bars, mono labels. */
.measure-guide {
  background: var(--rl-night);
  color: var(--rl-on-dark);
}
.mg-stage {
  position: relative;
}
.mg-plate {
  display: block;
  width: 100%;
  height: auto;
  max-height: 58vh;
  margin: 0 auto;
}
.mg-bg { fill: var(--rl-night); }
.mg-grid { fill: none; stroke: rgba(255, 255, 255, 0.045); stroke-width: 1; }
.mg-kicker {
  fill: var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 10px;
  letter-spacing: 0.14em;
}
.mg-ground { stroke: #8d918a; stroke-width: 1.5; }
.mg-hatch { fill: none; stroke: #4a4e48; stroke-width: 1; }
/* body units are about 1/318 of a pixel, so outline widths are tiny numbers */
.mg-body-edge { fill: #e6e8e2; stroke: #e6e8e2; stroke-width: 0.0095; stroke-linejoin: round; }
.mg-body { fill: #262926; }
.mg-far-edge { fill: #8d918a; stroke: #8d918a; stroke-width: 0.0095; stroke-linejoin: round; }
.mg-far { fill: #1a1c1a; }
.mg-prop { fill: #3a3e39; stroke: #8d918a; stroke-width: 1; }
.mg-book { fill: var(--rl-accent); fill-opacity: 0.88; }
.mg-book-spine { stroke: #fff; stroke-width: 3; }
.mg-book--between { fill-opacity: 0.42; stroke: var(--rl-accent); stroke-width: 1.5; }
.mg-push { fill: none; stroke: var(--rl-accent); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
.mg-dim { stroke: var(--rl-accent); stroke-width: 1.4; fill: none; stroke-linecap: square; }
.mg-ext { stroke: var(--rl-accent); stroke-width: 1; stroke-dasharray: 3 3; opacity: 0.75; }
.mg-point { fill: var(--rl-night); stroke: var(--rl-accent); stroke-width: 1.8; }
.mg-label {
  fill: var(--rl-accent);
  font-family: var(--rl-font-mono);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.16em;
}
.mg-value { fill: #fff; }
.mg-knock { paint-order: stroke; stroke: var(--rl-night); stroke-width: 5px; stroke-linejoin: round; }
.mg-note {
  fill: var(--rl-on-dark-muted);
  font-family: var(--rl-font-mono);
  font-size: 9px;
  letter-spacing: 0.12em;
}

.mg-set.is-on .mg-draw { animation: mg-draw 0.6s cubic-bezier(0.2, 0.7, 0.2, 1) both; }
@keyframes mg-draw {
  from { stroke-dasharray: 1; stroke-dashoffset: 1; }
  to { stroke-dasharray: 1; stroke-dashoffset: 0; }
}
.mg-swap-enter-active,
.mg-swap-leave-active { transition: opacity 0.18s ease; }
.mg-swap-enter-from,
.mg-swap-leave-to { opacity: 0; }

/* live readout strip under the plate */
.mg-readout {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  margin: 0;
  border-top: 1px solid var(--rl-line-dark);
}
.mg-readout__cell {
  padding: 0.6rem 0.6rem 0.65rem;
  border-right: 1px solid var(--rl-line-dark);
  border-bottom: 1px solid var(--rl-line-dark);
  box-shadow: inset 0 -3px 0 transparent;
  transition: box-shadow 0.2s ease, background-color 0.2s ease;
  min-width: 0;
}
.mg-readout__cell:nth-child(4n) { border-right: 0; }
.mg-readout__cell.is-active {
  background: rgba(200, 245, 60, 0.06);
  box-shadow: inset 0 -3px 0 var(--rl-accent);
}
.mg-readout dt {
  font-family: var(--rl-font-mono);
  font-size: 9.5px;
  font-weight: 400;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.mg-readout dd {
  margin: 0.15rem 0 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 700;
  font-size: 1.35rem;
  line-height: 1;
  color: #fff;
  white-space: nowrap;
}
.mg-readout dd small {
  font-family: var(--rl-font-mono);
  font-style: normal;
  font-weight: 400;
  font-size: 9px;
  color: var(--rl-on-dark-muted);
}
.mg-readout__cell.is-active dd { color: var(--rl-accent); }
@media (prefers-reduced-motion: reduce) {
  .mg-set.is-on .mg-draw { animation: none; }
  .mg-swap-enter-active, .mg-swap-leave-active { transition: none; }
}
</style>
