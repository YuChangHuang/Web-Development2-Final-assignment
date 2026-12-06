import { t } from '@/i18n'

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
    get title() { return t('geo.groups.fit.title') },
    get blurb() { return t('geo.groups.fit.blurb') },
    rows: [
      { key: 'stack_mm', get label() { return t('geo.rows.stack_mm.label') }, unit: 'mm', dim: 'stack', get help() { return t('geo.rows.stack_mm.help') } },
      { key: 'reach_mm', get label() { return t('geo.rows.reach_mm.label') }, unit: 'mm', dim: 'reach', get help() { return t('geo.rows.reach_mm.help') } },
      { key: 'str', get label() { return t('geo.rows.str.label') }, unit: '', dim: 'str', calc: true, digits: 2, get help() { return t('geo.rows.str.help') } },
      { key: 'top_tube_eff_mm', get label() { return t('geo.rows.top_tube_eff_mm.label') }, get sub() { return t('geo.rows.top_tube_eff_mm.sub') }, unit: 'mm', dim: 'ett', get help() { return t('geo.rows.top_tube_eff_mm.help') } },
      { key: 'seat_tube_mm', get label() { return t('geo.rows.seat_tube_mm.label') }, unit: 'mm', dim: 'stl', measure: true, get help() { return t('geo.rows.seat_tube_mm.help') } },
      { key: 'seat_tube_angle', get label() { return t('geo.rows.seat_tube_angle.label') }, unit: '°', dim: 'sta', digits: 2, get help() { return t('geo.rows.seat_tube_angle.help') } },
      { key: 'head_tube_mm', get label() { return t('geo.rows.head_tube_mm.label') }, unit: 'mm', dim: 'htl', get help() { return t('geo.rows.head_tube_mm.help') } },
      { key: 'standover_mm', get label() { return t('geo.rows.standover_mm.label') }, unit: 'mm', dim: 'standover', get help() { return t('geo.rows.standover_mm.help') } },
    ],
  },
  {
    id: 'handling',
    get title() { return t('geo.groups.handling.title') },
    get blurb() { return t('geo.groups.handling.blurb') },
    rows: [
      { key: 'head_tube_angle', get label() { return t('geo.rows.head_tube_angle.label') }, unit: '°', dim: 'hta', digits: 2, get help() { return t('geo.rows.head_tube_angle.help') } },
      { key: 'fork_offset_mm', get label() { return t('geo.rows.fork_offset_mm.label') }, unit: 'mm', dim: 'offset', get help() { return t('geo.rows.fork_offset_mm.help') } },
      { key: 'trail_mm', get label() { return t('geo.rows.trail_mm.label') }, unit: 'mm', dim: 'trail', digits: 1, get help() { return t('geo.rows.trail_mm.help') } },
      { key: 'flop_mm', get label() { return t('geo.rows.flop_mm.label') }, unit: 'mm', dim: 'trail', calc: true, digits: 1, get help() { return t('geo.rows.flop_mm.help') } },
      { key: 'wheelbase_mm', get label() { return t('geo.rows.wheelbase_mm.label') }, unit: 'mm', dim: 'wb', get help() { return t('geo.rows.wheelbase_mm.help') } },
      { key: 'front_center_mm', get label() { return t('geo.rows.front_center_mm.label') }, unit: 'mm', dim: 'fc', get help() { return t('geo.rows.front_center_mm.help') } },
      { key: 'chainstay_length_mm', get label() { return t('geo.rows.chainstay_length_mm.label') }, unit: 'mm', dim: 'cs', get help() { return t('geo.rows.chainstay_length_mm.help') } },
    ],
  },
  {
    id: 'bb',
    get title() { return t('geo.groups.bb.title') },
    get blurb() { return t('geo.groups.bb.blurb') },
    rows: [
      { key: 'bb_drop_mm', get label() { return t('geo.rows.bb_drop_mm.label') }, unit: 'mm', dim: 'drop', digits: 1, get help() { return t('geo.rows.bb_drop_mm.help') } },
      { key: 'bb_height_mm', get label() { return t('geo.rows.bb_height_mm.label') }, unit: 'mm', dim: 'bbh', get help() { return t('geo.rows.bb_height_mm.help') } },
      { key: 'fork_length_mm', get label() { return t('geo.rows.fork_length_mm.label') }, get sub() { return t('geo.rows.fork_length_mm.sub') }, unit: 'mm', dim: 'fork', get help() { return t('geo.rows.fork_length_mm.help') } },
      { key: 'tyre_mm', get label() { return t('geo.rows.tyre_mm.label') }, unit: 'mm', dim: 'tyre', get help() { return t('geo.rows.tyre_mm.help') } },
      { key: 'tyre_max_mm', get label() { return t('geo.rows.tyre_max_mm.label') }, unit: 'mm', dim: 'tyre', get help() { return t('geo.rows.tyre_max_mm.help') } },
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

const MEASURE_KEY = { 'c-t': 'ct', 'c-c': 'cc', 'c-tt': 'ctt' }
export function measureLabel(m) {
  return MEASURE_KEY[m] ? t(`geo.measure.${MEASURE_KEY[m]}`) : ''
}
