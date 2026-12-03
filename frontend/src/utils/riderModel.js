// Browser copy of app/src/Services/RiderModel.php, used by the live calculator on /methodology.
// Keep the constants and steps identical to the PHP version; the server's numbers are the ones
// used for real recommendations.

export const KNEE_FLEXION_DEG = 36
export const ANKLE_DEG = 116
export const HIP_ABOVE_SADDLE_MM = 17
export const PEDAL_STACK_MM = 20
const LEG_OVER_INSEAM = 0.5396 / 0.47
const W_HIP = 0.53
const W_KNEE = 0.285
const W_ANKLE = 0.039
const W_FOOT = 0.152
const BALL_FROM_ANKLE = 0.5

const rad = (d) => (d * Math.PI) / 180
const deg = (r) => (r * 180) / Math.PI

export function segments(heightCm, inseamCm) {
  const leg = inseamCm * 10 * LEG_OVER_INSEAM
  return {
    thigh: (leg * (W_HIP - W_KNEE)) / W_HIP,
    shank: (leg * (W_KNEE - W_ANKLE)) / W_HIP,
    ankleH: (leg * W_ANKLE) / W_HIP,
    ball: heightCm * 10 * W_FOOT * BALL_FROM_ANKLE,
  }
}

function pose(footDeg, seg, hip, pedal) {
  const f = rad(footDeg)
  const ax = pedal.x - seg.ball * Math.cos(f) + seg.ankleH * Math.sin(f)
  const ay = pedal.y + seg.ball * Math.sin(f) + seg.ankleH * Math.cos(f)
  const d = Math.hypot(hip.x - ax, hip.y - ay)
  const { thigh, shank } = seg
  if (d >= thigh + shank || d <= Math.abs(thigh - shank)) return null
  const knee = 180 - deg(Math.acos((thigh ** 2 + shank ** 2 - d ** 2) / (2 * thigh * shank)))
  const base = Math.atan2(hip.y - ay, hip.x - ax)
  const alpha = Math.acos((shank ** 2 + d ** 2 - thigh ** 2) / (2 * shank * d))
  const kx = ax + shank * Math.cos(base - alpha)
  const ky = ay + shank * Math.sin(base - alpha)
  const v1 = [kx - ax, ky - ay]
  const v2 = [pedal.x - ax, pedal.y - ay]
  const c = (v1[0] * v2[0] + v1[1] * v2[1]) / (Math.hypot(...v1) * Math.hypot(...v2))
  const ankle = deg(Math.acos(Math.max(-1, Math.min(1, c))))
  return { knee, ankle, foot: footDeg, points: { hip, knee: { x: kx, y: ky }, ankle: { x: ax, y: ay }, ball: pedal } }
}

function legAt(heightCm, inseamCm, crank, sta, sh) {
  const seg = segments(heightCm, inseamCm)
  const hip = { x: -sh * Math.cos(rad(sta)), y: sh * Math.sin(rad(sta)) + HIP_ABOVE_SADDLE_MM }
  const pedal = { x: 0, y: -crank - PEDAL_STACK_MM }
  let lo = -30
  let hi = 60
  for (let i = 0; i < 40; i++) {
    const f = (lo + hi) / 2
    const p = pose(f, seg, hip, pedal)
    if (p === null || p.ankle < ANKLE_DEG) lo = f
    else hi = f
  }
  const p = pose((lo + hi) / 2, seg, hip, pedal)
  if (p === null || Math.abs(p.ankle - ANKLE_DEG) > 1) return null
  return p
}

/** Saddle height (BB centre to saddle top along the seat angle, mm) for the target knee angle. */
export function saddleHeight({ heightCm, inseamCm, crankMm, seatAngleDeg, kneeDeg = KNEE_FLEXION_DEG }) {
  let lo = 0.7 * inseamCm * 10
  let hi = 1.1 * inseamCm * 10
  for (let i = 0; i < 40; i++) {
    const mid = (lo + hi) / 2
    const s = legAt(heightCm, inseamCm, crankMm, seatAngleDeg, mid)
    if (s === null || s.knee < kneeDeg) hi = mid
    else lo = mid
  }
  const sh = (lo + hi) / 2
  const s = legAt(heightCm, inseamCm, crankMm, seatAngleDeg, sh)
  return { saddleHeight: sh, pose: s }
}
