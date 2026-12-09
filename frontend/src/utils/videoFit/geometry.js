// Pure maths for the video fit check: joint angles, pedal-stroke detection and the crank circle.
// No browser APIs here, so it runs under Node for tests (frontend/scripts/test-video-fit.mjs).
// Points are image pixels: x to the right, y DOWN.

const DEG = 180 / Math.PI

/** Angle at b between the segments b→a and b→c, in degrees (0–180). */
export function angleAt(a, b, c) {
  const v1 = [a[0] - b[0], a[1] - b[1]]
  const v2 = [c[0] - b[0], c[1] - b[1]]
  const n = Math.hypot(...v1) * Math.hypot(...v2)
  if (n === 0) return NaN
  const cos = (v1[0] * v2[0] + v1[1] * v2[1]) / n
  return Math.acos(Math.max(-1, Math.min(1, cos))) * DEG
}

/** Angle of the line a→b above the horizontal, 0–90°, whichever way the rider faces. */
export function inclination(a, b) {
  return Math.abs(Math.atan2(-(b[1] - a[1]), Math.abs(b[0] - a[0])) * DEG)
}

/**
 * Joint angles for one frame, the way bike fitters report them:
 * knee    flexion (0 = straight leg)
 * hip     angle between trunk and thigh (smaller = more closed)
 * trunk   hip→shoulder line above horizontal
 * elbow   flexion (0 = straight arm)
 * shoulder angle between trunk and upper arm
 * ankle   angle between shank and foot (shown only; video measures it poorly)
 */
export function frameAngles(p) {
  const out = {}
  if (p.hip && p.knee && p.ankle) out.knee = 180 - angleAt(p.hip, p.knee, p.ankle)
  if (p.shoulder && p.hip && p.knee) out.hip = angleAt(p.shoulder, p.hip, p.knee)
  if (p.hip && p.shoulder) out.trunk = inclination(p.hip, p.shoulder)
  if (p.shoulder && p.elbow && p.wrist) out.elbow = 180 - angleAt(p.shoulder, p.elbow, p.wrist)
  if (p.hip && p.shoulder && p.elbow) out.shoulder = angleAt(p.hip, p.shoulder, p.elbow)
  if (p.knee && p.ankle && p.toe) out.ankle = angleAt(p.knee, p.ankle, p.toe)
  return out
}

/** Moving average that ignores gaps (NaN). */
export function smooth(series, half = 2) {
  return series.map((_, i) => {
    let s = 0
    let n = 0
    for (let j = Math.max(0, i - half); j <= Math.min(series.length - 1, i + half); j++) {
      if (Number.isFinite(series[j])) {
        s += series[j]
        n++
      }
    }
    return n ? s / n : NaN
  })
}

/**
 * Splits a periodic signal into pedal strokes. Returns the index of each stroke's minimum and
 * maximum. `minGap` is the fewest samples between two minima (a cadence ceiling).
 */
export function strokes(series, minGap) {
  const s = smooth(series, 2)
  const finite = s.filter(Number.isFinite)
  if (finite.length < minGap * 2) return { minima: [], maxima: [] }
  const mid = (Math.min(...finite) + Math.max(...finite)) / 2
  // Crossings of the midline split the signal into halves; the extreme of each half is a turning point.
  const halves = []
  let start = 0
  let above = s[0] > mid
  for (let i = 1; i < s.length; i++) {
    if (!Number.isFinite(s[i])) continue
    const now = s[i] > mid
    if (now !== above) {
      halves.push({ from: start, to: i, above })
      start = i
      above = now
    }
  }
  halves.push({ from: start, to: s.length, above })
  const minima = []
  const maxima = []
  // The first and last halves are usually cut off by the start and end of the clip: skip them.
  for (const h of halves.slice(1, -1)) {
    let best = -1
    for (let i = h.from; i < h.to; i++) {
      if (!Number.isFinite(s[i])) continue
      if (best < 0 || (h.above ? s[i] > s[best] : s[i] < s[best])) best = i
    }
    if (best < 0) continue
    const list = h.above ? maxima : minima
    if (list.length && best - list[list.length - 1] < minGap) continue
    list.push(best)
  }
  return { minima, maxima }
}

export function median(values) {
  const v = values.filter(Number.isFinite).sort((a, b) => a - b)
  if (!v.length) return NaN
  const m = Math.floor(v.length / 2)
  return v.length % 2 ? v[m] : (v[m - 1] + v[m]) / 2
}

export function stats(values) {
  const v = values.filter(Number.isFinite)
  if (!v.length) return null
  const mean = v.reduce((a, b) => a + b, 0) / v.length
  const sd = Math.sqrt(v.reduce((a, b) => a + (b - mean) ** 2, 0) / v.length)
  return { min: Math.min(...v), max: Math.max(...v), mean, median: median(v), sd, n: v.length }
}

/**
 * Least-squares circle through points (Kåsa fit). Returns centre, radius and how round the path
 * is: the ratio of its horizontal to vertical extent, which falls below 1 when the camera looks
 * at the bike at an angle instead of square on.
 */
export function fitCircle(points) {
  const P = points.filter((p) => p && Number.isFinite(p[0]) && Number.isFinite(p[1]))
  if (P.length < 8) return null
  let sx = 0, sy = 0, sxx = 0, syy = 0, sxy = 0, sxxx = 0, syyy = 0, sxyy = 0, sxxy = 0
  for (const [x, y] of P) {
    sx += x; sy += y
    sxx += x * x; syy += y * y; sxy += x * y
    sxxx += x * x * x; syyy += y * y * y
    sxyy += x * y * y; sxxy += x * x * y
  }
  const n = P.length
  const A = n * sxx - sx * sx
  const B = n * sxy - sx * sy
  const C = n * syy - sy * sy
  const D = 0.5 * (n * sxyy - sx * syy + n * sxxx - sx * sxx)
  const E = 0.5 * (n * sxxy - sy * sxx + n * syyy - sy * syy)
  const det = A * C - B * B
  if (Math.abs(det) < 1e-9) return null
  const cx = (D * C - B * E) / det
  const cy = (A * E - B * D) / det
  const r = Math.sqrt(P.reduce((s, [x, y]) => s + (x - cx) ** 2 + (y - cy) ** 2, 0) / n)
  const resid = Math.sqrt(P.reduce((s, [x, y]) => s + (Math.hypot(x - cx, y - cy) - r) ** 2, 0) / n)
  const xs = P.map((p) => p[0])
  const ys = P.map((p) => p[1])
  const roundness = (Math.max(...xs) - Math.min(...xs)) / Math.max(1e-6, Math.max(...ys) - Math.min(...ys))
  return { cx, cy, r, resid, roundness }
}
