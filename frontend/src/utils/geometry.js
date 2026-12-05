/**
 * Full geometry chart: which numbers we show, how they are grouped, and the few values
 * Ride Lab works out itself from the published ones (always labelled as calculated).
 * Nothing here fills a gap with a guess: a value is either published, calculated from
 * published numbers with plain trigonometry, or left empty.
 */

export const rad = (d) => (d * Math.PI) / 180

export function num(v) {
  if (v === null || v === undefined || v === '') return null
  const n = Number(v)
  return Number.isFinite(n) ? n : null
}

const round = (v, digits = 0) => {
  const f = 10 ** digits
  return Math.round(v * f) / f
}

/** Rim bead seat diameter in mm: 584 for 650b, else 622 (700c). */
export function rimBsd(b) {
  return /650|584|27\.5/.test(String(b?.wheel_size ?? '')) ? 584 : 622
}

/** Wheel radius with the stock tyre (tyre height taken as its width). Null without a published tyre. */
export function wheelRadius(b) {
  const t = num(b?.tyre_mm)
  return t ? rimBsd(b) / 2 + t : null
}

/** Values Ride Lab calculates from the published numbers. Only filled when the brand does not publish them. */
export function derived(b) {
  const out = {}
  if (!b) return out
  const stack = num(b.stack_mm)
  const reach = num(b.reach_mm)
  const hta = num(b.head_tube_angle)
  const offset = num(b.fork_offset_mm)
  const drop = num(b.bb_drop_mm)
  const R = wheelRadius(b)
  if (stack && reach) out.str = round(stack / reach, 2)
  if (num(b.trail_mm) === null && hta && offset !== null && R) {
    out.trail_mm = round((R * Math.cos(rad(hta)) - offset) / Math.sin(rad(hta)), 1)
  }
  const trail = num(b.trail_mm) ?? out.trail_mm ?? null
  if (trail !== null && hta) out.flop_mm = round(trail * Math.sin(rad(hta)) * Math.cos(rad(hta)), 1)
  if (num(b.bb_height_mm) === null && drop !== null && R) out.bb_height_mm = Math.round(R - drop)
  if (num(b.front_center_mm) === null && stack && reach && hta && offset !== null && drop !== null) {
    const fx = reach + (stack - drop) / Math.tan(rad(hta)) + offset / Math.sin(rad(hta))
    out.front_center_mm = Math.round(Math.hypot(fx, drop))
  }
  if (num(b.wheelbase_mm) === null) {
    const fc = num(b.front_center_mm) ?? out.front_center_mm ?? null
    const cs = num(b.chainstay_length_mm)
    if (fc && cs && drop !== null && fc > drop && cs > drop) {
      out.wheelbase_mm = Math.round(Math.sqrt(fc * fc - drop * drop) + Math.sqrt(cs * cs - drop * drop))
    }
  }
  return out
}

/**
 * The chart, in reading order. `dim` names the dimension the diagram draws for a row.
 * `calc: true` rows are always calculated; other rows fall back to a calculated value
 * only where `derived()` provides one.
 */
export const GEOMETRY_GROUPS = [
  {
    id: 'fit',
    title: 'Fit',
    blurb: 'Where your hands and hips end up',
    rows: [
      { key: 'stack_mm', label: 'Stack', unit: 'mm', dim: 'stack', help: 'Height of the head tube top above the bottom bracket.' },
      { key: 'reach_mm', label: 'Reach', unit: 'mm', dim: 'reach', help: 'How far forward the head tube top sits from the bottom bracket.' },
      { key: 'str', label: 'Stack ÷ reach', unit: '', dim: 'str', calc: true, digits: 2, help: 'Above 1.5 is upright, below 1.4 is racy.' },
      { key: 'top_tube_eff_mm', label: 'Top tube', sub: 'effective', unit: 'mm', dim: 'ett', help: 'Horizontal distance from the seat-tube line to the head tube top.' },
      { key: 'seat_tube_mm', label: 'Seat tube', unit: 'mm', dim: 'stl', measure: true, help: 'Length along the seat tube from the bottom bracket.' },
      { key: 'seat_tube_angle', label: 'Seat angle', unit: '°', dim: 'sta', digits: 2, help: 'Steeper puts your hips further forward over the pedals.' },
      { key: 'head_tube_mm', label: 'Head tube', unit: 'mm', dim: 'htl', help: 'A longer head tube raises the bars.' },
      { key: 'standover_mm', label: 'Standover', unit: 'mm', dim: 'standover', help: 'Height of the top tube above the ground.' },
    ],
  },
  {
    id: 'handling',
    title: 'Handling',
    blurb: 'How quick or calm the bike steers',
    rows: [
      { key: 'head_tube_angle', label: 'Head angle', unit: '°', dim: 'hta', digits: 2, help: 'Slacker (lower) is calmer, steeper is quicker.' },
      { key: 'fork_offset_mm', label: 'Fork offset', unit: 'mm', dim: 'offset', help: 'How far the front axle sits ahead of the steering axis.' },
      { key: 'trail_mm', label: 'Trail', unit: 'mm', dim: 'trail', digits: 1, help: 'More trail steers more steadily. Road bikes sit around 55–62 mm.' },
      { key: 'flop_mm', label: 'Wheel flop', unit: 'mm', dim: 'trail', calc: true, digits: 1, help: 'How much the front wheel wants to fall into a turn at low speed.' },
      { key: 'wheelbase_mm', label: 'Wheelbase', unit: 'mm', dim: 'wb', help: 'Longer is more stable, shorter is more agile.' },
      { key: 'front_center_mm', label: 'Front centre', unit: 'mm', dim: 'fc', help: 'Bottom bracket to front axle; short ones can touch your toe in turns.' },
      { key: 'chainstay_length_mm', label: 'Chainstay', unit: 'mm', dim: 'cs', help: 'Bottom bracket to rear axle.' },
    ],
  },
  {
    id: 'bb',
    title: 'Bottom bracket & wheels',
    blurb: 'Ride height, fork and tyres',
    rows: [
      { key: 'bb_drop_mm', label: 'BB drop', unit: 'mm', dim: 'drop', digits: 1, help: 'How far the bottom bracket sits below the axles.' },
      { key: 'bb_height_mm', label: 'BB height', unit: 'mm', dim: 'bbh', help: 'Bottom bracket above the ground with the stock tyres.' },
      { key: 'fork_length_mm', label: 'Fork length', sub: 'axle to crown', unit: 'mm', dim: 'fork', help: 'Front axle to the bottom of the head tube.' },
      { key: 'tyre_mm', label: 'Stock tyre', unit: 'mm', dim: 'tyre', help: 'Width of the tyre the bike is sold with.' },
      { key: 'tyre_max_mm', label: 'Tyre clearance', unit: 'mm', dim: 'tyre', help: 'Widest tyre the brand says fits.' },
    ],
  },
]

/** {v, calc} for one row of one size, or v = null when neither published nor calculable. */
export function cellValue(bike, row, d = derived(bike)) {
  if (!bike) return { v: null, calc: false }
  if (!row.calc) {
    const v = num(bike[row.key])
    if (v !== null) return { v, calc: false }
  }
  const c = d[row.key]
  return c === undefined || c === null ? { v: null, calc: false } : { v: c, calc: true }
}

export function formatValue(v, row) {
  if (v === null || v === undefined) return '—'
  if (row.digits) {
    const s = String(round(v, row.digits))
    return row.key === 'str' ? Number(v).toFixed(2) : s
  }
  return String(Math.round(v))
}

const MEASURE_LABEL = { 'c-t': 'centre to top', 'c-c': 'centre to centre', 'c-tt': 'to top tube centre' }
export function measureLabel(m) {
  return MEASURE_LABEL[m] ?? ''
}
