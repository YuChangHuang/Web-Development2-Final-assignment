// Body measurement rules shared by the forms. Same rules as app/src/Services/MeasurementValidator.php.

export const RANGES = {
  height_cm: [120, 220],
  inseam_cm: [50, 110],
  arm_span_cm: [110, 230],
  shoulder_width_cm: [25, 60],
  weight_kg: [30, 200],
}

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
      if (REQUIRED.includes(k)) errors[k] = 'Required.'
      continue
    }
    if (v < lo || v > hi) errors[k] = `Must be between ${lo} and ${hi}.`
  }
  const h = num(m.height_cm)
  const inseam = num(m.inseam_cm)
  if (h !== null && inseam !== null && !errors.height_cm && !errors.inseam_cm) {
    const r = inseam / h
    const pct = Math.round(r * 100)
    if (r < INSEAM_POSSIBLE[0] || r > INSEAM_POSSIBLE[1]) {
      errors.inseam_cm = `An inseam of ${pct}% of your height is almost certainly a measuring mistake. Most people are between 43% and 49%.`
    } else if (r < INSEAM_TYPICAL[0] || r > INSEAM_TYPICAL[1]) {
      warnings.inseam_cm = `Your inseam is ${pct}% of your height; most people are between 43% and 49%. Please measure again to be sure.`
    }
  }
  const arm = num(m.arm_span_cm)
  if (h !== null && arm !== null && !errors.height_cm && !errors.arm_span_cm) {
    const r = arm / h
    if (r < ARM_TYPICAL[0] || r > ARM_TYPICAL[1]) {
      warnings.arm_span_cm = 'Arm span is usually within a few cm of your height. Please measure again to be sure.'
    }
  }
  return { errors, warnings }
}

// Guests keep their measurements in this browser only; nothing is sent until they ask for a result.
const GUEST_KEY = 'ride_lab_guest_measurements'
const FIELDS = [...Object.keys(RANGES), 'riding_style', 'flexibility', 'experience', 'pain']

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
