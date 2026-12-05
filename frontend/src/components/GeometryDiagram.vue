<template>
  <figure v-if="g" class="gd">
    <figcaption class="gd__head">
      <span class="gd__size">Size {{ bike.frame_size ?? '—' }}</span>
      <span class="gd__dim">
        <template v-if="active">
          {{ active.label }}
          <strong>{{ active.value }}</strong>
          <em v-if="active.calc">calculated</em>
        </template>
        <template v-else>Drawn to scale from this size's chart</template>
      </span>
    </figcaption>
    <svg :viewBox="viewBox" class="gd__svg" role="img" :aria-label="ariaLabel">
      <defs>
        <pattern id="gd-grid" width="50" height="50" patternUnits="userSpaceOnUse">
          <path d="M 50 0 L 0 0 0 50" class="gd__grid" />
        </pattern>
      </defs>
      <rect :x="box.x0" :y="box.y0" :width="box.w" :height="box.h" fill="url(#gd-grid)" />
      <!-- ground -->
      <line :x1="box.x0" :x2="box.x0 + box.w" :y1="Y(g.groundY)" :y2="Y(g.groundY)" class="gd__ground" />
      <!-- wheels -->
      <g :class="{ 'gd__hl-wheel': dim === 'tyre' }">
        <circle :cx="g.rear.x" :cy="Y(g.rear.y)" :r="g.R" class="gd__tyre" />
        <circle :cx="g.front.x" :cy="Y(g.front.y)" :r="g.R" class="gd__tyre" />
        <circle :cx="g.rear.x" :cy="Y(g.rear.y)" :r="g.rimR" class="gd__rim" />
        <circle :cx="g.front.x" :cy="Y(g.front.y)" :r="g.rimR" class="gd__rim" />
      </g>
      <!-- frame: tubes first, head tube and fork on top so the joints stay clean -->
      <g class="gd__frame">
        <line v-bind="seg(g.bb, g.rear)" />
        <line v-bind="seg(g.ssTop, g.rear)" class="gd__stay" />
        <line v-bind="seg(g.bb, g.seatTop)" :class="{ 'gd__assumed': !g.has.stl }" />
        <line v-bind="seg(g.ttRear, g.ttFront)" />
        <line v-bind="seg(g.bb, g.dtFront)" />
        <polygon :points="pts(g.blade)" class="gd__fork" :class="{ 'gd__assumed': !g.has.fork }" />
        <polygon :points="pts(g.crownBlock)" class="gd__fork" :class="{ 'gd__assumed': !g.has.fork }" />
        <polygon :points="pts(g.headTube)" class="gd__headtube" :class="{ 'gd__assumed': !g.has.htl }" />
      </g>
      <!-- parts: typical stem, bar and saddle, so the cockpit reads as a bike -->
      <g class="gd__parts">
        <line v-bind="seg(g.seatTop, g.postTop)" class="gd__post" />
        <path :d="path(g.saddleShape)" class="gd__saddle" />
        <polygon :points="pts(g.spacers)" class="gd__spacer" />
        <line v-bind="seg(g.stemStart, g.stemEnd)" class="gd__stem" />
        <path :d="path(g.barShape)" class="gd__bar" />
        <line v-if="g.hoodA" v-bind="seg(g.hoodA, g.hoodB)" class="gd__hood" />
      </g>
      <!-- steering axis, only for handling numbers -->
      <line v-if="['hta', 'trail', 'offset'].includes(dim)" v-bind="seg(g.htTop, g.axisGround)" class="gd__axis" />
      <circle :cx="g.bb.x" :cy="Y(g.bb.y)" r="13" class="gd__bb" />
      <circle :cx="g.htTop.x" :cy="Y(g.htTop.y)" r="9" class="gd__node" />

      <!-- the highlighted dimension -->
      <g v-if="dims" class="gd__hl">
        <template v-for="(d, i) in dims" :key="i">
          <line v-if="d.ext1" v-bind="seg(d.ext1[0], d.ext1[1])" class="gd__ext" />
          <line v-if="d.ext2" v-bind="seg(d.ext2[0], d.ext2[1])" class="gd__ext" />
          <line v-if="d.line" v-bind="seg(d.line[0], d.line[1])" class="gd__dimline" />
          <line v-for="(e, j) in d.ends || []" :key="'e' + j" v-bind="seg(e[0], e[1])" class="gd__dimend" />
          <path v-if="d.arc" :d="d.arc" class="gd__dimline" />
          <g v-if="d.text" :transform="`translate(${d.text.x} ${Y(d.text.y)})`">
            <rect :x="-labelW(d.text.s) / 2" :y="-fs * 0.92" :width="labelW(d.text.s)" :height="fs * 1.3" rx="3" class="gd__tag" />
            <text x="0" y="0" text-anchor="middle" class="gd__tagtext" :style="{ fontSize: fs + 'px' }">{{ d.text.s }}</text>
          </g>
        </template>
      </g>
    </svg>
    <p class="gd__foot">
      <span v-if="assumedAny">Dashed tubes: length not published, drawn from typical values. Stem, bar and saddle are typical parts.</span>
      <span v-else>Every tube drawn from the published numbers. Stem, bar and saddle are typical parts.</span>
    </p>
  </figure>
</template>

<script setup>
import { computed } from 'vue'
import { cellValue, derived, formatValue, GEOMETRY_GROUPS, num, rad, rimBsd } from '@/utils/geometry'

/**
 * A to-scale side view of one frame size, drawn from its geometry chart, with the
 * dimension the reader is looking at drawn in the accent colour. Tubes whose length the
 * brand does not publish are drawn dashed from typical values, so the picture never
 * pretends to know more than the chart.
 */
const props = defineProps({
  bike: { type: Object, default: null },
  /** Which dimension to draw (see `dim` in GEOMETRY_GROUPS). */
  dim: { type: String, default: '' },
  /** The chart row being shown (several rows share one `dim`, e.g. trail and wheel flop). */
  rowKey: { type: String, default: '' },
})

const ROWS = GEOMETRY_GROUPS.flatMap((grp) => grp.rows)
const Y = (y) => -y
const unit = (a, b) => {
  const l = Math.hypot(b.x - a.x, b.y - a.y) || 1
  return { x: (b.x - a.x) / l, y: (b.y - a.y) / l }
}

const g = computed(() => {
  const b = props.bike
  const stack = num(b?.stack_mm)
  const reach = num(b?.reach_mm)
  if (!stack || !reach) return null
  const gravel = b.category === 'gravel'
  const hta = rad(num(b.head_tube_angle) ?? 72)
  const sta = rad(num(b.seat_tube_angle) ?? 73.5)
  const drop = num(b.bb_drop_mm) ?? 70
  const cs = num(b.chainstay_length_mm) ?? 410
  const tyre = num(b.tyre_mm) ?? (gravel ? 40 : 28)
  const rimR = rimBsd(b) / 2
  const R = rimR + tyre
  // Fork offset: published, else worked back from the published trail so the drawing shows that trail exactly.
  const trailPub = num(b.trail_mm)
  const offset = num(b.fork_offset_mm) ?? (trailPub !== null ? R * Math.cos(hta) - trailPub * Math.sin(hta) : 45)
  const down = { x: Math.cos(hta), y: -Math.sin(hta) }
  const htTop = { x: reach, y: stack }
  const htl = num(b.head_tube_mm)
  const front = { x: reach + (stack - drop) / Math.tan(hta) + offset / Math.sin(hta), y: drop }
  const rear = { x: -Math.sqrt(Math.max(cs * cs - drop * drop, 0)), y: drop }
  // Head tube bottom: from the published head tube, else from the published fork length, else typical.
  const forkLen = num(b.fork_length_mm)
  const axisAtAxle = { x: front.x - offset / Math.sin(hta), y: drop }
  let htBot
  if (htl) htBot = { x: htTop.x + htl * down.x, y: htTop.y + htl * down.y }
  else {
    const a2c = forkLen ?? (gravel ? 395 : 370)
    const crownY = drop + a2c * Math.sin(hta)
    htBot = { x: axisAtAxle.x - (crownY - drop) / Math.tan(hta), y: crownY }
  }
  const groundY = drop - R
  const axisGround = { x: reach + (stack - groundY) / Math.tan(hta), y: groundY }
  const stl = num(b.seat_tube_mm)
  const seatLen = stl ? stl + (b.seat_tube_measure === 'c-c' ? 15 : 0) : (stack - 20) / Math.sin(sta)
  const seatDir = { x: -Math.cos(sta), y: Math.sin(sta) }
  const seatTop = { x: seatDir.x * seatLen, y: seatDir.y * seatLen }
  // The published seat-tube length ends here (c-c ends at the top-tube centre, below the tube's top).
  const stlLen = stl ?? seatLen
  const seatMeasureTop = { x: seatDir.x * stlLen, y: seatDir.y * stlLen }
  const ttRearLen = Math.min(seatLen - 15, (stack - 25) / Math.sin(sta))
  const ttRear = { x: seatDir.x * ttRearLen, y: seatDir.y * ttRearLen }
  const ttFront = { x: htTop.x + 22 * down.x, y: htTop.y + 22 * down.y }
  const dtFront = { x: htBot.x - 30 * down.x, y: htBot.y - 30 * down.y }
  // Fork: crown on the steering axis below the head tube, tapered blade to the axle (`offset` mm ahead of the axis).
  const crown = { x: htBot.x + 18 * down.x, y: htBot.y + 18 * down.y }
  const nrm = (d) => ({ x: -d.y, y: d.x })
  const quad = (a, b, wa, wb) => {
    const d = unit(a, b)
    const n = nrm(d)
    return [
      { x: a.x + n.x * wa / 2, y: a.y + n.y * wa / 2 }, { x: b.x + n.x * wb / 2, y: b.y + n.y * wb / 2 },
      { x: b.x - n.x * wb / 2, y: b.y - n.y * wb / 2 }, { x: a.x - n.x * wa / 2, y: a.y - n.y * wa / 2 },
    ]
  }
  const headTube = quad(htTop, htBot, 40, 46)
  const bladeDir = unit(crown, front)
  const blade = quad(crown, { x: front.x + bladeDir.x * 6, y: front.y + bladeDir.y * 6 }, 30, 14)
  const crownBlock = quad(htBot, crown, 50, 44)
  // Seat stays meet the seat tube a little below the top tube, as on most current frames.
  const ssLen = ttRearLen - 35
  const ssTop = { x: seatDir.x * ssLen, y: seatDir.y * ssLen }
  // Typical parts (not in the chart): 25 mm spacers, -6° stem sized from reach, 80/125 drop bar, saddle 170 mm above the frame.
  const up = { x: -down.x, y: -down.y }
  const at = (p, d, l) => ({ x: p.x + d.x * l, y: p.y + d.y * l })
  const spacers = quad(htTop, at(htTop, up, 25), 34, 34)
  const stemStart = at(htTop, up, 45)
  const mtb = b.category === 'mtb'
  const stemLen = mtb ? 50 : Math.max(70, Math.min(130, Math.round((90 + (reach - 375) * 0.8) / 10) * 10))
  const perp = { x: Math.sin(hta), y: Math.cos(hta) }
  const s6 = rad(mtb ? 0 : 6)
  const stemDir = { x: perp.x * Math.cos(s6) + perp.y * Math.sin(s6), y: perp.y * Math.cos(s6) - perp.x * Math.sin(s6) }
  const stemEnd = at(stemStart, stemDir, stemLen)
  const S = stemEnd
  const o = (dx, dy) => ({ x: S.x + dx, y: S.y + dy })
  // Flat bars on mountain bikes (20 mm rise, swept back), drop bars with hoods on the rest.
  const barShape = mtb
    ? [['M', S], ['Q', o(0, 18), o(-20, 22)], ['L', o(-45, 25)]]
    : [['M', S], ['C', o(55, 3), o(80, -12), o(80, -55)], ['C', o(80, -110), o(45, -125), o(-15, -120)]]
  const hoodA = mtb ? null : o(68, -20)
  const hoodB = mtb ? null : o(110, -2)
  const postTop = { x: seatDir.x * (seatLen + 170), y: seatDir.y * (seatLen + 170) }
  const P = postTop
  const q = (dx, dy) => ({ x: P.x + dx, y: P.y + dy })
  const saddleShape = [['M', q(-135, 40)], ['Q', q(-142, 58), q(-110, 58)], ['Q', q(-40, 60), q(20, 49)], ['L', q(122, 42)], ['Q', q(140, 38), q(124, 29)], ['Q', q(0, 22), q(-118, 26)], ['Q', q(-134, 28), q(-135, 40)], ['Z']]
  const saddle = q(0, 58)
  return {
    stack, reach, hta, sta, drop, cs, offset, R, rimR, htTop, htBot, front, rear, groundY, axisGround, axisAtAxle,
    seatTop, seatMeasureTop, crown, ttRear, ttFront, dtFront, saddle, stemEnd, bb: { x: 0, y: 0 }, seatDir,
    headTube, blade, crownBlock, ssTop, spacers, stemStart, barShape, hoodA, hoodB, postTop, saddleShape,
    barPts: [o(110, 8), o(-15, -125), q(-140, 60), q(135, 60)],
    has: { stl: !!stl, htl: !!htl, fork: !!(htl || forkLen) },
  }
})

const assumedAny = computed(() => g.value && (!g.value.has.stl || !g.value.has.htl || !g.value.has.fork))

const DIM_KEYS = ['stack', 'reach', 'str', 'ett', 'stl', 'sta', 'htl', 'standover', 'hta', 'offset', 'trail', 'wb', 'fc', 'cs', 'drop', 'bbh', 'fork', 'tyre']
// Label size is fixed per drawing (from the frame width), so the picture does not rescale between buttons.
const fs = computed(() => {
  const f = g.value
  return Math.round((f.front.x + f.R - (f.rear.x - f.R) + 60) / 34)
})
const labelW = (s) => fs.value * (0.8 + String(s).length * 0.64)

/** One box for every dimension of this size: the frame plus every line and label any button can draw. */
const box = computed(() => {
  const f = g.value
  let x0 = f.rear.x - f.R - 30
  let x1 = f.front.x + f.R + 30
  let yTop = Math.max(f.saddle.y, f.stemEnd.y, f.stack) + 30
  f.barPts.forEach((p) => { x0 = Math.min(x0, p.x - 30); x1 = Math.max(x1, p.x + 30); yTop = Math.max(yTop, p.y + 30) })
  let yBot = f.groundY - 30
  const take = (p, padX = 12, padY = 12) => {
    x0 = Math.min(x0, p.x - padX)
    x1 = Math.max(x1, p.x + padX)
    yTop = Math.max(yTop, p.y + padY)
    yBot = Math.min(yBot, p.y - padY)
  }
  for (const k of DIM_KEYS) {
    for (const d of dimsFor(k, f, '000.0°') || []) {
      for (const pair of [d.ext1, d.ext2, d.line, ...(d.ends || [])]) if (pair) pair.forEach((p) => take(p))
      if (d.arcBox) d.arcBox.forEach((p) => take(p))
      // Label: centred on text.x, baseline at text.y; tag rect spans 0.92 fs above to 0.38 fs below.
      if (d.text) take({ x: d.text.x, y: d.text.y + fs.value * 0.27 }, labelW('000.0°') / 2 + 10, fs.value * 0.65 + 14)
    }
  }
  return { x0, y0: -yTop, w: x1 - x0, h: yTop - yBot }
})
const viewBox = computed(() => `${box.value.x0} ${box.value.y0} ${box.value.w} ${box.value.h}`)

const pts = (ps) => ps.map((p) => `${p.x},${Y(p.y)}`).join(' ')
const path = (cmds) => cmds.map(([c, ...ps]) => c + ps.map((p) => ` ${p.x} ${Y(p.y)}`).join('')).join(' ')
function seg(a, b) {
  return { x1: a.x, y1: Y(a.y), x2: b.x, y2: Y(b.y) }
}

const active = computed(() => {
  if (!props.dim || !props.bike) return null
  const row = ROWS.find((r) => r.key === props.rowKey && r.dim === props.dim) ??
    ROWS.find((r) => r.dim === props.dim && !(props.dim === 'trail' && r.key === 'flop_mm')) ??
    ROWS.find((r) => r.dim === props.dim)
  if (!row) return null
  const d = derived(props.bike)
  const c = cellValue(props.bike, row, d)
  return { label: row.label, value: c.v === null ? 'not published' : formatValue(c.v, row) + (row.unit ? ' ' + row.unit : ''), calc: c.calc, raw: c.v, row }
})

/** Builds a straight dimension: line between a and b, pushed out by `off` along normal n, with end bars. */
function lin(a, b, nrm, off, label) {
  const A = { x: a.x + nrm.x * off, y: a.y + nrm.y * off }
  const B = { x: b.x + nrm.x * off, y: b.y + nrm.y * off }
  const bar = 14
  return {
    ext1: [a, { x: A.x + nrm.x * 8, y: A.y + nrm.y * 8 }],
    ext2: [b, { x: B.x + nrm.x * 8, y: B.y + nrm.y * 8 }],
    line: [A, B],
    ends: [
      [{ x: A.x - nrm.x * bar, y: A.y - nrm.y * bar }, { x: A.x + nrm.x * bar, y: A.y + nrm.y * bar }],
      [{ x: B.x - nrm.x * bar, y: B.y - nrm.y * bar }, { x: B.x + nrm.x * bar, y: B.y + nrm.y * bar }],
    ],
    text: label ? { x: (A.x + B.x) / 2 + nrm.x * 48, y: (A.y + B.y) / 2 + nrm.y * 48, s: label } : null,
  }
}
function arcAt(c, r, a0, a1, label) {
  const p = (a) => ({ x: c.x + r * Math.cos(a), y: c.y + r * Math.sin(a) })
  const s = p(a0)
  const e = p(a1)
  const large = Math.abs(a1 - a0) > Math.PI ? 1 : 0
  const sweep = a1 > a0 ? 0 : 1
  const mid = p((a0 + a1) / 2)
  return {
    arcBox: [s, e, mid, c],
    arc: `M ${s.x} ${Y(s.y)} A ${r} ${r} 0 ${large} ${sweep} ${e.x} ${Y(e.y)}`,
    text: label ? { x: mid.x + (mid.x - c.x) * 0.45, y: mid.y + (mid.y - c.y) * 0.45, s: label } : null,
  }
}

const dims = computed(() => {
  const f = g.value
  const a = active.value
  if (!f || !a) return null
  const v = a.raw === null ? '—' : formatValue(a.raw, a.row) + (a.row.unit === '°' ? '°' : '')
  return dimsFor(props.dim, f, v)
})

/** The dimension drawing for one button: lines in frame millimetres, label `v`. */
function dimsFor(dim, f, v) {
  const up = { x: 0, y: 1 }
  const right = { x: 1, y: 0 }
  switch (dim) {
    case 'stack':
      return [lin({ x: 0, y: 0 }, { x: 0, y: f.stack }, { x: 1, y: 0 }, f.reach + 90, v)].map((d) => ({
        ...d,
        ext1: [{ x: 0, y: 0 }, { x: f.reach + 98, y: 0 }],
        ext2: [f.htTop, { x: f.reach + 98, y: f.stack }],
        line: [{ x: f.reach + 90, y: 0 }, { x: f.reach + 90, y: f.stack }],
        // Label beside the line, not on it, so it never sits on the fork.
        text: d.text && { ...d.text, x: f.reach + 90 + 16 + labelW(v ?? '') / 2 },
      }))
    case 'reach':
      return [lin({ x: 0, y: f.stack }, { x: f.reach, y: f.stack }, up, 70, v)].map((d) => ({
        ...d,
        ext1: [{ x: 0, y: 0 }, { x: 0, y: f.stack + 78 }],
      }))
    case 'str':
      return [
        lin({ x: 0, y: 0 }, { x: 0, y: f.stack }, { x: -1, y: 0 }, 60, null),
        lin({ x: 0, y: f.stack }, { x: f.reach, y: f.stack }, up, 70, v),
      ]
    case 'ett': {
      const rearX = -f.stack / Math.tan(f.sta)
      return [lin({ x: rearX, y: f.stack }, { x: f.reach, y: f.stack }, up, 60, v)]
    }
    case 'stl': {
      const n = { x: -Math.sin(f.sta), y: -Math.cos(f.sta) }
      return [lin({ x: 0, y: 0 }, f.seatMeasureTop, n, 70, v)]
    }
    case 'sta':
      return [{ ...arcAt({ x: 0, y: 0 }, 150, Math.PI, Math.PI - f.sta, v), ext1: [{ x: 0, y: 0 }, { x: -200, y: 0 }] }]
    case 'htl': {
      const n = { x: Math.sin(f.hta), y: Math.cos(f.hta) }
      return [lin(f.htTop, f.htBot, n, 60, v)]
    }
    case 'standover': {
      const x = (f.ttRear.x + f.ttFront.x) / 2
      const t = (x - f.ttRear.x) / (f.ttFront.x - f.ttRear.x)
      const y = f.ttRear.y + t * (f.ttFront.y - f.ttRear.y)
      return [lin({ x, y: f.groundY }, { x, y }, { x: 1, y: 0 }, 0, v)].map((d) => ({ ...d, ext1: null, ext2: null }))
    }
    case 'hta': {
      const c = f.axisGround
      return [{ ...arcAt(c, 160, Math.PI, Math.PI - f.hta, v), ext1: [c, { x: c.x - 220, y: c.y }] }]
    }
    case 'offset': {
      // Perpendicular from the steering axis to the front axle.
      const foot = { x: f.front.x - f.offset * Math.sin(f.hta), y: f.front.y - f.offset * Math.cos(f.hta) }
      return [{ line: [foot, f.front], ends: [], text: { x: f.front.x + 90, y: f.front.y + 60, s: v } }]
    }
    case 'trail': {
      const c = { x: f.front.x, y: f.groundY }
      const d = lin(c, f.axisGround, { x: 0, y: -1 }, 30, null)
      return [{ ...d, text: { x: (c.x + f.axisGround.x) / 2, y: f.groundY - 30 - fs.value * 1.4, s: v } }]
    }
    case 'wb':
      return [lin(f.rear, f.front, { x: 0, y: -1 }, f.R * 0.55, v)]
    case 'fc':
      return [lin({ x: 0, y: 0 }, f.front, { x: Math.sin(Math.atan2(f.front.y, f.front.x)), y: -Math.cos(Math.atan2(f.front.y, f.front.x)) }, 70, v)]
    case 'cs':
      return [lin(f.rear, { x: 0, y: 0 }, { x: 0, y: -1 }, 70, v)]
    case 'drop':
      return [lin({ x: f.rear.x * 0.35, y: f.drop }, { x: f.rear.x * 0.35, y: 0 }, right, 0, v)].map((d) => ({
        ...d,
        ext1: [f.rear, { x: f.front.x, y: f.drop }],
        text: { x: f.rear.x * 0.35 - 90, y: f.drop / 2, s: v },
      }))
    case 'bbh':
      return [lin({ x: 0, y: f.groundY }, { x: 0, y: 0 }, right, -80, v)]
    case 'fork': {
      const n = { x: -Math.sin(f.hta), y: -Math.cos(f.hta) }
      return [lin(f.htBot, f.front, n, 60, v)]
    }
    case 'tyre':
      return [{ text: { x: f.front.x, y: f.front.y + f.R + 40, s: v } }]
    default:
      return null
  }
}

const ariaLabel = computed(() => {
  const b = props.bike
  return `Geometry drawing of size ${b?.frame_size ?? ''}: stack ${b?.stack_mm ?? 'n/a'} mm, reach ${b?.reach_mm ?? 'n/a'} mm` +
    (active.value ? `, showing ${active.value.label} ${active.value.value}` : '')
})
</script>

<style scoped>
.gd {
  margin: 0;
  background: var(--rl-ink);
  color: var(--rl-on-dark);
  padding: 16px 16px 12px;
}
.gd__head {
  display: flex;
  justify-content: space-between;
  align-items: baseline;
  gap: 12px;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
  min-height: 22px;
}
.gd__size {
  color: var(--rl-accent);
  white-space: nowrap;
}
.gd__dim {
  text-align: right;
}
.gd__dim strong {
  color: #fff;
  margin-left: 6px;
  font-size: 14px;
}
.gd__dim em {
  font-style: normal;
  margin-left: 6px;
  border: 1px solid var(--rl-line-dark);
  padding: 0 4px;
  font-size: 10px;
}
.gd__svg {
  width: 100%;
  height: auto;
  display: block;
  margin-top: 6px;
}
.gd__grid {
  fill: none;
  stroke: rgba(255, 255, 255, 0.05);
  stroke-width: 1.5;
}
.gd__ground {
  stroke: rgba(255, 255, 255, 0.35);
  stroke-width: 3;
}
.gd__tyre {
  fill: none;
  stroke: rgba(255, 255, 255, 0.55);
  stroke-width: 9;
}
.gd__rim {
  fill: none;
  stroke: rgba(255, 255, 255, 0.18);
  stroke-width: 4;
}
.gd__hl-wheel .gd__tyre {
  stroke: var(--rl-accent);
}
.gd__svg line,
.gd__svg polygon,
.gd__svg path {
  shape-rendering: geometricPrecision;
}
.gd__frame line {
  stroke: #e9ebe6;
  stroke-width: 16;
  stroke-linecap: round;
}
.gd__frame .gd__stay {
  stroke-width: 12;
}
.gd__frame polygon {
  fill: #e9ebe6;
  stroke: #e9ebe6;
  stroke-width: 2;
  stroke-linejoin: round;
}
.gd__frame line.gd__assumed {
  stroke: rgba(233, 235, 230, 0.5);
  stroke-dasharray: 22 14;
  stroke-linecap: butt;
}
.gd__frame polygon.gd__assumed {
  fill: none;
  stroke: rgba(233, 235, 230, 0.6);
  stroke-width: 4;
  stroke-dasharray: 12 8;
}
.gd__parts {
  --part: #8d918a;
}
.gd__post {
  stroke: var(--part);
  stroke-width: 11;
}
.gd__saddle {
  fill: var(--part);
}
.gd__spacer {
  fill: #5e625c;
}
.gd__stem {
  stroke: var(--part);
  stroke-width: 18;
  stroke-linecap: round;
}
.gd__bar {
  fill: none;
  stroke: var(--part);
  stroke-width: 12;
  stroke-linecap: round;
}
.gd__hood {
  stroke: var(--part);
  stroke-width: 20;
  stroke-linecap: round;
}
.gd__axis {
  stroke: var(--rl-accent);
  stroke-width: 2.5;
  stroke-dasharray: 10 8;
  opacity: 0.8;
}
.gd__bb {
  fill: var(--rl-ink);
  stroke: #e9ebe6;
  stroke-width: 6;
}
.gd__node {
  fill: var(--rl-accent);
  stroke: var(--rl-ink);
  stroke-width: 3;
}
.gd__ext {
  stroke: rgba(200, 245, 60, 0.45);
  stroke-width: 2.5;
}
.gd__dimline {
  fill: none;
  stroke: var(--rl-accent);
  stroke-width: 7;
}
.gd__dimend {
  stroke: var(--rl-accent);
  stroke-width: 7;
}
.gd__tag {
  fill: var(--rl-accent);
}
.gd__tagtext {
  font-family: var(--rl-font-mono);
  font-weight: 700;
  fill: var(--rl-ink);
}
.gd__foot {
  margin: 6px 0 0;
  font-size: 11px;
  color: var(--rl-on-dark-muted);
}
</style>
