// A drawing mannequin built from human segment proportions, for the "how to measure" plates.
//
// Every length is a share of body height (stature = 1), from Winter, D. A. (2009), Biomechanics and
// Motor Control of Human Movement, 4th ed., and ANSUR II (2012) means for the measures Winter does not
// list (sternal notch height, buttock–knee length). Because each pose is solved from these lengths,
// a dimension line drawn on the plate ends exactly where the body landmark is: the inseam line ends
// at the crotch, the sternum line at the notch between the collarbones, and so on.
//
// Coordinates: x forward (to the right on screen), y up, floor at y = 0. The plate turns them into
// SVG pixels with toSvg().

export const SEG = {
  headTop: 1.0,
  chin: 0.87,
  shoulder: 0.818, // acromion height, standing
  sternalNotch: 0.815,
  hip: 0.53, // greater trochanter, the hip joint on the drawing
  crotch: 0.47, // inseam
  knee: 0.285,
  ankle: 0.039,
  trunk: 0.288, // hip joint to shoulder joint
  thigh: 0.245,
  shank: 0.246,
  upperArm: 0.186,
  forearm: 0.146,
  hand: 0.108,
  foot: 0.152,
  heelBehindAnkle: 0.036,
  shoulderHalf: 0.1295, // biacromial breadth 0.259
  buttockDepth: 0.072, // seated: back of the buttock behind the hip joint
  kneeFront: 0.03, // front of the knee cap ahead of the knee joint
}

const R = {
  thighTop: 0.056,
  thighMid: 0.048,
  knee: 0.03,
  calf: 0.034,
  ankle: 0.016,
  upperArm: 0.026,
  elbow: 0.019,
  forearm: 0.021,
  wrist: 0.014,
  fist: 0.021,
  neck: 0.03,
}

const rad = (d) => (d * Math.PI) / 180
const add = (p, len, deg) => [p[0] + len * Math.cos(rad(deg)), p[1] + len * Math.sin(rad(deg))]
const lerp = (a, b, t) => [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t]

/**
 * Joint positions for a side view, from absolute segment directions in degrees (0 = forward,
 * 90 = up, -90 = down). The hip joint is the root.
 */
export function sidePose({ hip = [0, SEG.hip], trunk = 90, thigh = -90, shank = -90, foot = 0, upperArm = -90, forearm = -88, hand = null, head = null, fist = false }) {
  const knee = add(hip, SEG.thigh, thigh)
  const ankle = add(knee, SEG.shank, shank)
  const heel = add(add(ankle, SEG.heelBehindAnkle, foot + 180), SEG.ankle, foot - 90)
  const toe = add(heel, SEG.foot, foot)
  const shoulder = add(hip, SEG.trunk, trunk)
  const elbow = add(shoulder, SEG.upperArm, upperArm)
  const wrist = add(elbow, SEG.forearm, forearm)
  const handDir = hand ?? forearm
  const fingertip = add(wrist, fist ? 0.05 : SEG.hand, handDir)
  const fistCentre = add(wrist, 0.042, handDir)
  const headDir = head ?? trunk
  const headCentre = add(add(shoulder, 0.114, headDir), 0.022, headDir - 90)
  // Sternal notch: in front of the shoulder joint, at the base of the neck.
  const notch = add(add(shoulder, -0.004, trunk), 0.05, trunk - 90)
  return { view: 'side', hip, knee, ankle, heel, toe, shoulder, elbow, wrist, fingertip, fistCentre, headCentre, headDir, trunk, notch, fist, handDir }
}

/** Places a pose so that one of its points lands on a target, e.g. the heel on the floor. */
export function moveTo(pose, key, target) {
  const dx = target[0] - pose[key][0]
  const dy = target[1] - pose[key][1]
  const out = { ...pose }
  for (const [k, v] of Object.entries(pose)) {
    if (Array.isArray(v) && v.length === 2 && typeof v[0] === 'number') out[k] = [v[0] + dx, v[1] + dy]
  }
  return out
}

// ---------- outlines ----------

/** A limb between two joints: two circles and the straight lines that touch both. */
function capsule(a, b, ra, rb) {
  const dx = b[0] - a[0]
  const dy = b[1] - a[1]
  const d = Math.hypot(dx, dy)
  if (d < 1e-6) return circle(a, Math.max(ra, rb))
  const ang = Math.atan2(dy, dx)
  const off = Math.acos(Math.max(-1, Math.min(1, (ra - rb) / d)))
  const p = (c, r, t) => [c[0] + r * Math.cos(t), c[1] + r * Math.sin(t)]
  const a1 = p(a, ra, ang + off)
  const b1 = p(b, rb, ang + off)
  const b2 = p(b, rb, ang - off)
  const a2 = p(a, ra, ang - off)
  return [
    `M${f(a1)}`,
    `L${f(b1)}`,
    `A${n(rb)} ${n(rb)} 0 ${off > Math.PI / 2 ? 1 : 0} 0 ${f(b2)}`,
    `L${f(a2)}`,
    `A${n(ra)} ${n(ra)} 0 ${off < Math.PI / 2 ? 1 : 0} 0 ${f(a1)}`,
    'Z',
  ].join(' ')
}

/** A tapered limb through several points with a radius at each: a chain of capsules. */
function limb(points, radii) {
  const parts = []
  for (let i = 0; i < points.length - 1; i++) parts.push(capsule(points[i], points[i + 1], radii[i], radii[i + 1]))
  return parts
}

function circle(c, r) {
  return `M${n(c[0] - r)} ${n(c[1])} A${n(r)} ${n(r)} 0 1 0 ${n(c[0] + r)} ${n(c[1])} A${n(r)} ${n(r)} 0 1 0 ${n(c[0] - r)} ${n(c[1])} Z`
}

function ellipse(c, rx, ry, rotDeg = 0) {
  // Drawn as a closed curve of points so it can be rotated without a transform.
  const pts = []
  for (let i = 0; i < 24; i++) {
    const t = (i / 24) * Math.PI * 2
    const x = rx * Math.cos(t)
    const y = ry * Math.sin(t)
    const r = rad(rotDeg)
    pts.push([c[0] + x * Math.cos(r) - y * Math.sin(r), c[1] + x * Math.sin(r) + y * Math.cos(r)])
  }
  return smooth(pts, true)
}

/** Closed smooth curve through points (Catmull-Rom turned into cubic Béziers). */
function smooth(pts, closed = true) {
  const P = closed ? [pts[pts.length - 1], ...pts, pts[0], pts[1]] : [pts[0], ...pts, pts[pts.length - 1]]
  let d = `M${f(P[1])}`
  for (let i = 1; i < P.length - 2; i++) {
    const p0 = P[i - 1]
    const p1 = P[i]
    const p2 = P[i + 1]
    const p3 = P[i + 2]
    const c1 = [p1[0] + (p2[0] - p0[0]) / 6, p1[1] + (p2[1] - p0[1]) / 6]
    const c2 = [p2[0] - (p3[0] - p1[0]) / 6, p2[1] - (p3[1] - p1[1]) / 6]
    d += ` C${f(c1)} ${f(c2)} ${f(p2)}`
  }
  return d + (closed ? ' Z' : '')
}

/** A point in the trunk's frame: u along the trunk (hip → shoulder), v forward of it. */
function trunkPoint(pose, u, v) {
  const t = rad(pose.trunk)
  const ux = Math.cos(t)
  const uy = Math.sin(t)
  // forward = trunk direction turned 90° clockwise
  const vx = Math.cos(t - Math.PI / 2)
  const vy = Math.sin(t - Math.PI / 2)
  return [pose.hip[0] + u * ux + v * vx, pose.hip[1] + u * uy + v * vy]
}

function sideTorso(pose) {
  // Profile of the trunk around its own axis, from the crotch, up the front, over the neck and down the back.
  const pts = [
    [-0.045, 0.012], // crotch
    [-0.02, 0.055], // groin
    [0.06, 0.062], // belly
    [0.14, 0.068],
    [0.2, 0.082], // chest
    [0.245, 0.078],
    [0.275, 0.058], // upper chest
    [0.292, 0.04], // notch
    [0.318, 0.03], // front of the neck
    [0.318, -0.03], // back of the neck
    [0.29, -0.052],
    [0.255, -0.075], // shoulder blade
    [0.18, -0.07],
    [0.11, -0.052], // small of the back
    [0.04, -0.07],
    [-0.01, -0.085], // buttock
    [-0.05, -0.06],
  ]
  return smooth(pts.map(([u, v]) => trunkPoint(pose, u, v)))
}

function sideHead(pose) {
  const c = pose.headCentre
  const dir = pose.headDir
  const parts = [ellipse(c, 0.06, 0.068, dir - 90)]
  // nose and chin, so the plate shows which way the rider faces
  const nose = add(add(c, 0.06, dir - 90), -0.004, dir)
  parts.push(capsule(add(c, 0.045, dir - 90), nose, 0.012, 0.008))
  return parts
}

function sideFoot(pose) {
  const { heel, toe, ankle } = pose
  const up = [ankle[0] - heel[0], ankle[1] - heel[1]]
  const len = Math.hypot(toe[0] - heel[0], toe[1] - heel[1])
  const dir = [(toe[0] - heel[0]) / len, (toe[1] - heel[1]) / len]
  const nrm = [-dir[1], dir[0]]
  const at = (s, h) => [heel[0] + dir[0] * s * len + nrm[0] * h, heel[1] + dir[1] * s * len + nrm[1] * h]
  void up
  return smooth([at(0.02, 0.0), at(0.5, 0.0), at(0.97, 0.004), at(0.99, 0.014), at(0.8, 0.026), at(0.5, 0.042), at(0.28, 0.062), at(0.08, 0.05), at(0.0, 0.02)])
}

function handShape(pose) {
  if (pose.fist) return [circle(pose.fistCentre, R.fist)]
  return limb([pose.wrist, lerp(pose.wrist, pose.fingertip, 0.45), pose.fingertip], [R.wrist, 0.017, 0.009])
}

/**
 * Shapes of a side-view figure. `far` limbs (the other leg and arm) are drawn behind and can be
 * moved slightly so they show; `near` is everything else.
 */
export function sideFigure(pose, farPose = null) {
  const far = []
  const fp = farPose ?? pose
  far.push(...limb([fp.hip, lerp(fp.hip, fp.knee, 0.4), fp.knee], [R.thighTop, R.thighMid, R.knee]))
  far.push(...limb([fp.knee, lerp(fp.knee, fp.ankle, 0.3), fp.ankle], [R.knee, R.calf, R.ankle]))
  far.push(sideFoot(fp))
  far.push(...limb([fp.shoulder, fp.elbow], [R.upperArm, R.elbow]))
  far.push(...limb([fp.elbow, fp.wrist], [R.forearm, R.wrist]))
  far.push(...handShape(fp))

  const body = []
  body.push(sideTorso(pose))
  body.push(...sideHead(pose))
  body.push(capsule(pose.shoulder, add(pose.shoulder, 0.06, pose.trunk), R.neck, R.neck))

  const near = []
  near.push(...limb([pose.hip, lerp(pose.hip, pose.knee, 0.4), pose.knee], [R.thighTop, R.thighMid, R.knee]))
  near.push(...limb([pose.knee, lerp(pose.knee, pose.ankle, 0.3), pose.ankle], [R.knee, R.calf, R.ankle]))
  near.push(sideFoot(pose))
  const arm = []
  arm.push(circle(pose.shoulder, 0.034)) // deltoid
  arm.push(...limb([pose.shoulder, pose.elbow], [R.upperArm + 0.004, R.elbow]))
  arm.push(...limb([pose.elbow, lerp(pose.elbow, pose.wrist, 0.3), pose.wrist], [R.elbow, R.forearm, R.wrist]))
  arm.push(...handShape(pose))
  return { far, body: [...body, ...near], arm }
}

// ---------- front view ----------

/** Front (or back) view, standing, arms down a little away from the body. */
export function frontPose({ armsOut = 8 } = {}) {
  const side = (s) => {
    const shoulder = [s * SEG.shoulderHalf, SEG.shoulder]
    const elbow = add(shoulder, SEG.upperArm, -90 + s * armsOut)
    const wrist = add(elbow, SEG.forearm, -90 + s * (armsOut - 2))
    const fingertip = add(wrist, SEG.hand, -90 + s * (armsOut - 4))
    const hip = [s * 0.066, SEG.hip - 0.02]
    const knee = [s * 0.055, SEG.knee]
    const ankle = [s * 0.052, SEG.ankle]
    return { shoulder, elbow, wrist, fingertip, hip, knee, ankle }
  }
  return {
    view: 'front',
    r: side(1),
    l: side(-1),
    headCentre: [0, 0.935],
    notch: [0, SEG.sternalNotch],
    crotch: [0, SEG.crotch],
  }
}

export function frontFigure(pose) {
  const shapes = []
  const outline = []
  // torso, right half then mirrored
  const half = [
    [0.028, 0.874],
    [0.032, 0.848],
    [0.08, 0.833],
    [0.118, 0.822],
    [0.142, 0.8],
    [0.14, 0.76],
    [0.118, 0.735],
    [0.11, 0.69],
    [0.098, 0.635],
    [0.1, 0.59],
    [0.11, 0.545],
    [0.112, 0.5],
  ]
  for (const p of half) outline.push(p)
  outline.push([0.02, SEG.crotch - 0.005], [0, SEG.crotch], [-0.02, SEG.crotch - 0.005])
  for (let i = half.length - 1; i >= 0; i--) outline.push([-half[i][0], half[i][1]])
  shapes.push(smooth(outline))
  shapes.push(capsule([0, 0.84], [0, 0.89], 0.029, 0.027))
  shapes.push(ellipse(pose.headCentre, 0.05, 0.066))
  for (const s of [pose.r, pose.l]) {
    const sgn = Math.sign(s.hip[0])
    shapes.push(...limb([s.hip, lerp(s.hip, s.knee, 0.35), s.knee], [0.05, 0.046, 0.032]))
    shapes.push(...limb([s.knee, lerp(s.knee, s.ankle, 0.3), s.ankle], [0.034, 0.036, 0.018]))
    // foot seen from the front
    shapes.push(smooth([
      [s.ankle[0] - 0.024, s.ankle[1]],
      [s.ankle[0] + 0.024, s.ankle[1]],
      [s.ankle[0] + sgn * 0.034 + 0.002, 0.012],
      [s.ankle[0] + sgn * 0.03, 0.0],
      [s.ankle[0] - sgn * 0.03, 0.0],
      [s.ankle[0] - sgn * 0.032, 0.012],
    ]))
    shapes.push(circle([s.shoulder[0] - sgn * 0.006, s.shoulder[1] - 0.016], 0.03))
    shapes.push(...limb([s.shoulder, s.elbow], [0.03, R.elbow]))
    shapes.push(...limb([s.elbow, lerp(s.elbow, s.wrist, 0.3), s.wrist], [R.elbow, 0.022, R.wrist]))
    shapes.push(...limb([s.wrist, lerp(s.wrist, s.fingertip, 0.45), s.fingertip], [R.wrist, 0.02, 0.01]))
  }
  return shapes
}

// ---------- the poses used on the plates ----------

/** Standing, side view, heels, buttocks, shoulder blades and the back of the head on a wall at x = 0. */
export function standingAgainstWall() {
  let p = sidePose({ trunk: 90.5, upperArm: -91, forearm: -86, hand: -84 })
  // back of the heel on the wall
  p = moveTo(p, 'heel', [0.006, 0])
  return p
}

export function armForward() {
  let p = sidePose({ trunk: 90.5, upperArm: 0, forearm: 0, hand: 0, fist: true })
  p = moveTo(p, 'heel', [0.006, 0])
  return p
}

/** Seated on a chair, thigh level, shin upright, back of the buttock on a wall at x = 0. */
export function seatedAgainstWall() {
  let p = sidePose({ trunk: 91, thigh: 0, shank: -91, foot: 0, upperArm: -80, forearm: -15, hand: -15 })
  // buttocks on the wall, feet flat on the floor
  p = moveTo(p, 'hip', [SEG.buttockDepth + 0.013, 0.285])
  return p
}

/** Back of the buttock in a side view (furthest point behind the hip joint), for placing a wall. */
export function backOfBody(pose) {
  return trunkPoint(pose, -0.01, -0.085)
}

/** Standing forward bend with straight legs; fingertips `gap` above the floor (share of stature). */
export function toeTouch(gap) {
  // Lean the trunk until the hanging arm's fingertips sit `gap` above the floor.
  let best = null
  for (let trunk = 70; trunk >= -110; trunk -= 0.5) {
    const lean = 90 - trunk // 0 = upright
    const hipShift = -0.07 * Math.min(1, lean / 120)
    let p = sidePose({
      hip: [hipShift, SEG.hip],
      trunk,
      thigh: -90 - 4 * Math.min(1, lean / 120),
      shank: -90 + 2,
      upperArm: -92,
      forearm: -92,
      hand: -92,
      head: trunk - 15,
    })
    p = moveTo(p, 'heel', [p.heel[0], 0])
    if (p.fingertip[1] <= gap) {
      best = p
      break
    }
    best = p
  }
  return best
}

/** Forearm plank, side view, elbows under the shoulders, body in one line, toes on the floor. */
export function plank() {
  let best = null
  for (let lift = 2; lift <= 25; lift += 0.25) {
    const p = sidePose({ trunk: lift, thigh: 180 + lift, shank: 180 + lift, foot: -100, upperArm: -90, forearm: 0, hand: 0, fist: true, head: lift + 6 })
    const err = p.toe[1] - (p.elbow[1] - 0.024)
    if (best === null || Math.abs(err) < Math.abs(best.err)) best = { p, err }
  }
  return moveTo(best.p, 'elbow', [0.6, 0.024])
}

// ---------- drawing helpers ----------

const n = (v) => (Math.round(v * 10000) / 10000).toString()
const f = (p) => `${n(p[0])} ${n(p[1])}`

/** Maps body units to SVG pixels: scale per unit of stature, origin of the floor on screen. */
export function toSvg(scale, ox, oy) {
  const pt = ([x, y]) => [ox + x * scale, oy - y * scale]
  return {
    pt,
    x: (x) => ox + x * scale,
    y: (y) => oy - y * scale,
    len: (l) => l * scale,
    // the outline paths above are in body units with y up; this flips them into the plate
    transform: `translate(${ox} ${oy}) scale(${scale} ${-scale})`,
  }
}
