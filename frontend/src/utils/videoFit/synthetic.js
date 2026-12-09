// A rider pedalling, worked out from the same leg geometry as the sizing model. Used to test the
// video analysis against known answers (scripts/test-video-fit.mjs) and to draw the demo on the
// video-check page. Units: mm, x forward, y up, bottom bracket at the origin.

const rad = (d) => (d * Math.PI) / 180

/** Two-link solve: knee (or elbow) position for a hip–ankle pair, bending forward (+1) or back (-1). */
function ik(a, b, l1, l2, bend) {
  const dx = b[0] - a[0]
  const dy = b[1] - a[1]
  const d = Math.min(Math.hypot(dx, dy), l1 + l2 - 1e-6)
  const base = Math.atan2(dy, dx)
  const alpha = Math.acos((l1 * l1 + d * d - l2 * l2) / (2 * l1 * d))
  const t = base + bend * alpha
  return [a[0] + l1 * Math.cos(t), a[1] + l1 * Math.sin(t)]
}

/**
 * Joint positions at crank angle `theta` (deg, 0 = crank forward, -90 = bottom).
 * setup: { heightMm, saddleHeight, seatAngle, crank, trunkDeg, handX, handY }
 */
export function riderAt(theta, s) {
  const H = s.heightMm
  const thigh = 0.245 * H
  const shank = 0.246 * H
  const footBallFromAnkle = 0.152 * H * 0.5
  const ankleH = 0.039 * H
  const hip = [-s.saddleHeight * Math.cos(rad(s.seatAngle)), s.saddleHeight * Math.sin(rad(s.seatAngle)) + 17]
  const spindle = [s.crank * Math.cos(rad(theta)), s.crank * Math.sin(rad(theta))]
  const ball = [spindle[0], spindle[1] + 20]
  // ankling: heel drops a little on the downstroke and rises at the bottom
  const footDeg = 12 + 10 * Math.sin(rad(theta - 30))
  const f = rad(footDeg)
  const ankle = [ball[0] - footBallFromAnkle * Math.cos(f) + ankleH * Math.sin(f), ball[1] + footBallFromAnkle * Math.sin(f) + ankleH * Math.cos(f)]
  const knee = ik(hip, ankle, thigh, shank, -1)
  // along the sole (forward = (cos f, -sin f)) and down from the ankle (normal = (sin f, cos f))
  const heel = [ankle[0] - 0.036 * H * Math.cos(f) - ankleH * Math.sin(f), ankle[1] + 0.036 * H * Math.sin(f) - ankleH * Math.cos(f)]
  const toe = [ball[0] + footBallFromAnkle * 0.62 * Math.cos(f), ball[1] - footBallFromAnkle * 0.62 * Math.sin(f)]
  const shoulder = [hip[0] + 0.288 * H * Math.cos(rad(s.trunkDeg)), hip[1] + 0.288 * H * Math.sin(rad(s.trunkDeg))]
  const wrist = [s.handX - 30, s.handY + 10]
  const elbow = ik(shoulder, wrist, 0.186 * H, 0.146 * H, -1)
  const index = [wrist[0] + 60, wrist[1] - 10]
  return { hip, knee, ankle, heel, toe, ball, shoulder, elbow, wrist, index }
}

/** True knee flexion for a pose, for checking. */
export function kneeFlexion(p) {
  const v1 = [p.hip[0] - p.knee[0], p.hip[1] - p.knee[1]]
  const v2 = [p.ankle[0] - p.knee[0], p.ankle[1] - p.knee[1]]
  const c = (v1[0] * v2[0] + v1[1] * v2[1]) / (Math.hypot(...v1) * Math.hypot(...v2))
  return 180 - (Math.acos(c) * 180) / Math.PI
}
