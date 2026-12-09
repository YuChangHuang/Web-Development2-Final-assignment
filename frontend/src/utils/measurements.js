import { t } from '@/i18n'
// Body measurement rules shared by the forms. Same rules as app/src/Services/MeasurementValidator.php.

export const RANGES = {
  height_cm: [120, 220],
  inseam_cm: [50, 110],
  arm_span_cm: [110, 230],
  shoulder_width_cm: [25, 60],
  weight_kg: [30, 200],
  sternum_height_cm: [90, 190],
  arm_length_cm: [40, 100],
  thigh_length_cm: [35, 80],
}

// Typical share of height (ANSUR II means, about ±3 SD). Same as MeasurementValidator::SHARE_TYPICAL.
const SHARE_TYPICAL = {
  sternum_height_cm: [0.78, 0.85],
  arm_length_cm: [0.34, 0.43],
  thigh_length_cm: [0.31, 0.39],
}

export const TOE_TOUCH = ['gt20', '10_20', 'lt10', 'floor']
export const PLANK = ['lt30', '30_60', '60_90', 'gt90']

const REQUIRED = ['height_cm', 'inseam_cm']
const INSEAM_TYPICAL = [0.43, 0.49]
const INSEAM_POSSIBLE = [0.38, 0.54]
const ARM_TYPICAL = [0.95, 1.07]

const num = (v) => (v === null || v === undefined || v === '' || !Number.isFinite(Number(v)) ? null : Number(v))

/** @returns {{ errors: Record<string,string>, warnings: Record<string,string> }} */
export function checkMeasurements(m) {
  const errors = {}
  const warnings = {}
  for (const [k, [lo, hi]] of Object.entries(RANGES)) {
    const v = num(m[k])
    if (v === null) {
      if (REQUIRED.includes(k)) errors[k] = t('meas.required')
      continue
    }
    if (v < lo || v > hi) errors[k] = t('meas.between', { lo, hi })
  }
  const h = num(m.height_cm)
  const inseam = num(m.inseam_cm)
  if (h !== null && inseam !== null && !errors.height_cm && !errors.inseam_cm) {
    const r = inseam / h
    const pct = Math.round(r * 100)
    if (r < INSEAM_POSSIBLE[0] || r > INSEAM_POSSIBLE[1]) {
      errors.inseam_cm = t('meas.inseamMistake', { pct })
    } else if (r < INSEAM_TYPICAL[0] || r > INSEAM_TYPICAL[1]) {
      warnings.inseam_cm = t('meas.inseamOdd', { pct })
    }
  }
  const arm = num(m.arm_span_cm)
  if (h !== null && arm !== null && !errors.height_cm && !errors.arm_span_cm) {
    const r = arm / h
    if (r < ARM_TYPICAL[0] || r > ARM_TYPICAL[1]) {
      warnings.arm_span_cm = t('meas.armOdd')
    }
  }
  if (h !== null && !errors.height_cm) {
    for (const [k, [lo, hi]] of Object.entries(SHARE_TYPICAL)) {
      const v = num(m[k])
      if (v !== null && !errors[k] && (v / h < lo || v / h > hi)) warnings[k] = t(`meas.odd.${k}`)
    }
    const st = num(m.sternum_height_cm)
    if (st !== null && inseam !== null && !errors.sternum_height_cm && st <= inseam + 20) errors.sternum_height_cm = t('meas.sternumBelow')
  }
  return { errors, warnings }
}

// Guests keep their measurements in this browser only; nothing is sent until they ask for a result.
const GUEST_KEY = 'ride_lab_guest_measurements'
const FIELDS = [...Object.keys(RANGES), 'riding_style', 'flexibility', 'experience', 'pain', 'toe_touch', 'plank']

export function loadGuestMeasurements() {
  try {
    const raw = localStorage.getItem(GUEST_KEY)
    if (!raw) return null
    const data = JSON.parse(raw)
    return data && num(data.height_cm) !== null ? data : null
  } catch {
    return null
  }
}

export function saveGuestMeasurements(m) {
  const clean = {}
  for (const k of FIELDS) clean[k] = m[k] ?? null
  try {
    localStorage.setItem(GUEST_KEY, JSON.stringify(clean))
    return true
  } catch {
    return false
  }
}

export function clearGuestMeasurements() {
  try {
    localStorage.removeItem(GUEST_KEY)
  } catch {
    /* nothing to clear */
  }
}

/** Only the fields the API needs, without empty values. */
export function measurementParams(m) {
  const out = {}
  for (const k of FIELDS) {
    const v = m?.[k]
    if (Array.isArray(v)) {
      if (v.length) out[k] = v.join(',')
    } else if (v !== null && v !== undefined && v !== '') out[k] = v
  }
  return out
}
