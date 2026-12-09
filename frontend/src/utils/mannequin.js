// A drawing mannequin built from human segment proportions, for the "how to measure" plates.
//
// Every length is a share of body height (stature = 1), from Winter, D. A. (2009), Biomechanics and
// Motor Control of Human Movement, 4th ed., and ANSUR II (2012) means for the measures Winter does not
// list (sternal notch height, buttock–knee length). Because each pose is solved from these lengths,
// a dimension line drawn on the plate ends exactly where the body landmark is: the inseam line ends
// at the crotch, the sternum line at the notch between the collarbones, and so on.
//
// Shapes: each body part is one smooth outline (profile / chain) whose widths follow the muscle
// contours of an average adult, so the figure reads as a person, about 7.5 heads tall.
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

const rad = (d) => (d * Math.PI) / 180
const add = (p, len, deg) => [p[0] + len * Math.cos(rad(deg)), p[1] + len * Math.sin(rad(deg))]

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

function circle(c, r) {
  return `M${n(c[0] - r)} ${n(c[1])} A${n(r)} ${n(r)} 0 1 0 ${n(c[0] + r)} ${n(c[1])} A${n(r)} ${n(r)} 0 1 0 ${n(c[0] - r)} ${n(c[1])} Z`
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

/**
 * One smooth outline around a body segment from a to b. Each station is [t, left, right]: t runs
 * from a (0) to b (1) and may reach past either end; left and right are the half-widths on each
 * side of the axis (left = turned 90° anticlockwise from a → b). In a side view of a figure facing
 * right, left is the front (anterior) of a limb drawn from the body outwards.
 */
function profile(a, b, stations) {
  const dx = b[0] - a[0]
  const dy = b[1] - a[1]
  const L = Math.hypot(dx, dy) || 1e-6
  const nx = -dy / L
  const ny = dx / L
  const left = []
  const right = []
  for (const [t, l, r] of stations) {
    const c = [a[0] + dx * t, a[1] + dy * t]
    left.push([c[0] + nx * l, c[1] + ny * l])
    right.push([c[0] - nx * r, c[1] - ny * r])
  }
  return smooth([...left, ...right.reverse()])
}

/**
 * Like profile(), along a chain of joints (e.g. hip → knee → ankle), so a whole limb is one smooth
 * outline. Station positions run 0 … n − 1 (1 = the second joint); near a joint the side direction
 * blends from one segment to the next.
 */
function chain(joints, stations, blend = 0.18) {
  const segs = []
  for (let i = 0; i < joints.length - 1; i++) {
    const a = joints[i]
    const b = joints[i + 1]
    const L = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1e-6
    segs.push({ a, b, n: [-(b[1] - a[1]) / L, (b[0] - a[0]) / L] })
  }
  const left = []
  const right = []
  for (const [s, l, r] of stations) {
    const i = Math.max(0, Math.min(segs.length - 1, Math.floor(s)))
    const t = s - i
    const { a, b } = segs[i]
    const c = [a[0] + (b[0] - a[0]) * t, a[1] + (b[1] - a[1]) * t]
    let nrm = segs[i].n
    const j = Math.round(s)
    if (j >= 1 && j <= segs.length - 1 && Math.abs(s - j) < blend) {
      const w = 0.5 + (s - j) / (2 * blend) // 0 → previous segment, 1 → next
      const k = w * w * (3 - 2 * w)
      const p = segs[j - 1].n
      const q = segs[j].n
      const m = [p[0] * (1 - k) + q[0] * k, p[1] * (1 - k) + q[1] * k]
      const ml = Math.hypot(m[0], m[1]) || 1
      nrm = [m[0] / ml, m[1] / ml]
    }
    left.push([c[0] + nrm[0] * l, c[1] + nrm[1] * l])
    right.push([c[0] - nrm[0] * r, c[1] - nrm[1] * r])
  }
  return smooth([...left, ...right.reverse()])
}

/** Joins the stations of consecutive segments into chain() stations (segment k shifted by k). */
const joinAll = (...lists) =>
  lists.flatMap((list, k) =>
    list.filter(([t]) => (k === 0 || t > 0.03) && (k === lists.length - 1 || t < 0.97)).map(([t, l, r]) => [t + k, l, r]))

/** Same as profile() but with a fixed length along a direction in degrees. */
function profileDir(a, len, deg, stations) {
  return profile(a, add(a, len, deg), stations)
}

// Side-view half-widths [t, front, back] (share of stature), shaped after the muscle contours of an
// average adult: quadriceps and hamstrings, the kneecap, the calf bulge high at the back, the
// Achilles tendon, deltoid, biceps and triceps, the forearm swelling below the elbow.
const SIDE = {
  thigh: [[-0.12, 0.045, 0.05], [0.02, 0.056, 0.058], [0.25, 0.055, 0.052], [0.5, 0.05, 0.045], [0.75, 0.043, 0.037], [0.92, 0.037, 0.031], [1.02, 0.036, 0.03], [1.1, 0.026, 0.024]],
  shank: [[-0.06, 0.032, 0.026], [0.04, 0.031, 0.032], [0.18, 0.026, 0.04], [0.32, 0.023, 0.041], [0.5, 0.02, 0.031], [0.72, 0.017, 0.02], [0.9, 0.016, 0.014], [1.0, 0.017, 0.015], [1.12, 0.016, 0.014]],
  upperArm: [[-0.14, 0.012, 0.014], [-0.07, 0.028, 0.03], [0.06, 0.032, 0.031], [0.3, 0.03, 0.028], [0.55, 0.029, 0.026], [0.8, 0.023, 0.021], [1.0, 0.019, 0.019], [1.1, 0.014, 0.016]],
  forearm: [[0.0, 0.019, 0.019], [0.08, 0.021, 0.02], [0.25, 0.022, 0.019], [0.5, 0.018, 0.016], [0.8, 0.014, 0.013], [1.0, 0.012, 0.011]],
  // open hand, back of the hand to the viewer
  hand: [[0.0, 0.012, 0.011], [0.15, 0.017, 0.015], [0.35, 0.021, 0.019], [0.5, 0.022, 0.021], [0.62, 0.02, 0.02], [0.8, 0.015, 0.016], [0.93, 0.01, 0.011], [1.0, 0.003, 0.004]],
}

/** Thumb of an open hand seen from the side, lying along the front of the palm. */
function thumb(wrist, dir) {
  const base = add(add(wrist, 0.014, dir), 0.01, dir + 90)
  return profileDir(base, 0.05, dir + 12, [[0, 0.007, 0.007], [0.5, 0.0075, 0.0065], [0.85, 0.0055, 0.0055], [1.0, 0.002, 0.002]])
}

function fistShape(wrist, dir) {
  return [profileDir(wrist, 0.064, dir, [[-0.05, 0.013, 0.013], [0.2, 0.019, 0.018], [0.5, 0.023, 0.021], [0.78, 0.022, 0.02], [0.94, 0.016, 0.015], [1.0, 0.006, 0.006]])]
}

function sideTorso(pose) {
  // Profile of the trunk in its own frame (u along hip → shoulder, v forward), from below the
  // buttock, up the front to the notch, then down the back.
  const pts = [
    [-0.055, 0.0],
    [-0.035, 0.04], // groin
    [0.0, 0.056],
    [0.05, 0.064], // lower belly
    [0.11, 0.066],
    [0.16, 0.064], // waist
    [0.2, 0.07], // lower ribs
    [0.235, 0.074], // chest
    [0.262, 0.068],
    [0.282, 0.055], // collarbone
    [0.29, 0.044],
    [0.3, 0.02],
    [0.305, -0.03],
    [0.3, -0.05], // base of the neck, behind
    [0.282, -0.064], // trapezius
    [0.25, -0.071], // shoulder blade
    [0.205, -0.068],
    [0.155, -0.056],
    [0.1, -0.048], // small of the back
    [0.05, -0.062],
    [0.012, -0.08],
    [-0.01, -0.085], // buttock
    [-0.04, -0.076],
    [-0.06, -0.045], // gluteal fold
  ]
  return smooth(pts.map(([u, v]) => trunkPoint(pose, u, v)))
}

/** A point in the head's frame: f forward of the head centre, u up along the head. */
function headPoint(pose, f, u) {
  return add(add(pose.headCentre, u, pose.headDir), f, pose.headDir - 90)
}

function sideHead(pose) {
  // Head in profile: 0.13 of stature from chin to crown (about 7.5 heads tall), skull, brow, nose,
  // lips and chin. The head centre sits a little in front of the ear.
  const pts = [
    [-0.002, 0.066], // crown
    [0.026, 0.061],
    [0.045, 0.047],
    [0.054, 0.03], // forehead
    [0.057, 0.013], // brow
    [0.056, 0.002],
    [0.066, -0.016], // tip of the nose
    [0.058, -0.024],
    [0.059, -0.033], // lips
    [0.055, -0.044],
    [0.057, -0.055], // chin
    [0.047, -0.063],
    [0.03, -0.061],
    [0.012, -0.054], // under the jaw
    [-0.006, -0.046], // angle of the jaw
    [-0.026, -0.04],
    [-0.042, -0.03], // base of the skull
    [-0.053, -0.01],
    [-0.056, 0.014], // back of the head
    [-0.048, 0.04],
    [-0.028, 0.059],
  ]
  return [smooth(pts.map(([fw, u]) => headPoint(pose, fw, u)))]
}

function sideNeck(pose) {
  return smooth([
    trunkPoint(pose, 0.25, 0.04),
    trunkPoint(pose, 0.285, 0.046),
    headPoint(pose, 0.016, -0.056), // throat
    headPoint(pose, 0.0, -0.02),
    headPoint(pose, -0.04, -0.028), // nape
    trunkPoint(pose, 0.302, -0.048),
    trunkPoint(pose, 0.26, -0.05),
  ])
}

function sideFoot(pose) {
  const { heel, toe } = pose
  const len = Math.hypot(toe[0] - heel[0], toe[1] - heel[1])
  const dir = [(toe[0] - heel[0]) / len, (toe[1] - heel[1]) / len]
  const nrm = [-dir[1], dir[0]]
  const at = (s, h) => [heel[0] + dir[0] * s * len + nrm[0] * h, heel[1] + dir[1] * s * len + nrm[1] * h]
  // bare foot from the outside: round heel, flat outer sole, toes, the instep rising to the ankle
  return smooth([
    at(0.04, 0.001),
    at(0.3, 0.002),
    at(0.62, 0.0),
    at(0.84, 0.0),
    at(0.95, 0.002),
    at(1.0, 0.009),
    at(0.98, 0.017),
    at(0.9, 0.021), // toes
    at(0.78, 0.024),
    at(0.64, 0.033),
    at(0.5, 0.045), // instep
    at(0.4, 0.062),
    at(0.36, 0.075),
    at(0.33, 0.095),
    at(0.17, 0.095),
    at(0.13, 0.075), // Achilles tendon
    at(0.1, 0.05),
    at(0.035, 0.032),
    at(0.0, 0.016),
  ])
}

function handShape(pose) {
  return fistShape(pose.wrist, pose.handDir)
}

function sideLeg(p) {
  return [chain([p.hip, p.knee, p.ankle], joinAll(SIDE.thigh, SIDE.shank)), sideFoot(p)]
}

function sideArm(p) {
  if (p.fist) return [chain([p.shoulder, p.elbow, p.wrist], joinAll(SIDE.upperArm, SIDE.forearm)), ...handShape(p)]
  return [chain([p.shoulder, p.elbow, p.wrist, p.fingertip], joinAll(SIDE.upperArm, SIDE.forearm, SIDE.hand)), thumb(p.wrist, p.handDir)]
}

/**
 * Shapes of a side-view figure. `far` limbs (the other leg and arm) are drawn behind and can be
 * moved slightly so they show; `near` is everything else.
 */
export function sideFigure(pose, farPose = null) {
  const fp = farPose ?? pose
  const far = [...sideLeg(fp), ...sideArm(fp)]
  const body = [sideTorso(pose), sideNeck(pose), ...sideHead(pose), ...sideLeg(pose)]
  const arm = sideArm(pose)
  return { far, body, arm }
}

// ---------- front view ----------

/** Front (or back) view, standing, arms down a little away from the body. */
export function frontPose({ armsOut = 9 } = {}) {
  const side = (s) => {
    // acromion (the bony tip of the shoulder, where shoulder width is measured) and the arm's
    // pivot, which sits about 3 cm inside it
    const shoulder = [s * SEG.shoulderHalf, SEG.shoulder]
    const armRoot = [s * 0.112, SEG.shoulder - 0.012]
    const elbow = add(armRoot, SEG.upperArm, -90 + s * armsOut)
    const wrist = add(elbow, SEG.forearm, -90 + s * (armsOut - 3))
    const fingertip = add(wrist, SEG.hand, -90 + s * (armsOut - 6))
    const hip = [s * 0.064, SEG.hip - 0.02]
    const knee = [s * 0.05, SEG.knee]
    const ankle = [s * 0.05, SEG.ankle]
    return { shoulder, armRoot, elbow, wrist, fingertip, hip, knee, ankle }
  }
  return {
    view: 'front',
    r: side(1),
    l: side(-1),
    headCentre: [0, 0.934],
    notch: [0, SEG.sternalNotch],
    crotch: [0, SEG.crotch],
  }
}

const mirror = (half) => [...half, ...half.slice().reverse().filter(([x]) => Math.abs(x) > 1e-9).map(([x, y]) => [-x, y])]

/** Stations [t, outer, inner]: turns them into profile() stations for the left or right side. */
const sided = (st, s) => st.map(([t, o, i]) => (s > 0 ? [t, o, i] : [t, i, o]))

export function frontFigure(pose) {
  const shapes = []
  // head: crown, temples, ears, cheekbones, jaw and chin; 0.13 of stature tall, 0.088 wide
  shapes.push(smooth(mirror([
    [0.0, 0.868],
    [0.012, 0.87],
    [0.025, 0.877],
    [0.035, 0.89], // jaw
    [0.041, 0.904],
    [0.044, 0.912],
    [0.047, 0.917], // ear
    [0.0485, 0.929],
    [0.047, 0.941],
    [0.045, 0.946],
    [0.045, 0.962], // temple
    [0.04, 0.982],
    [0.026, 0.995],
    [0.0, 0.9995],
  ].reverse())))
  // neck, trapezius sloping to the shoulders, chest, waist and hips, down to the crotch
  const half = [
    [0.0, SEG.crotch],
    [0.03, SEG.crotch + 0.006],
    [0.098, 0.474],
    [0.111, 0.5],
    [0.111, 0.53], // hips
    [0.106, 0.56],
    [0.097, 0.6],
    [0.092, 0.625], // waist
    [0.097, 0.66],
    [0.104, 0.7],
    [0.112, 0.735], // chest, below the armpit
    [0.13, 0.76],
    [0.145, 0.79], // deltoid
    [0.141, 0.812],
    [0.125, 0.825], // top of the shoulder
    [0.1, 0.832],
    [0.07, 0.842], // trapezius
    [0.044, 0.852],
    [0.031, 0.864], // side of the neck
    [0.027, 0.884],
    [0.0, 0.89],
  ]
  shapes.push(smooth(mirror(half.slice().reverse()).reverse()))
  for (const sd of [pose.r, pose.l]) {
    const s = Math.sign(sd.hip[0])
    // thigh: wide at the hip, the inner thigh meeting its pair at the crotch, the bulge of the
    // inner quadriceps just above the knee
    // leg: wide at the hip, the inner thigh meeting its pair at the crotch, the inner quadriceps
    // bulging above the knee, the inner calf fuller and higher than the outer, the ankle bones
    const thighF = [[-0.2, 0.02, 0.02], [-0.14, 0.044, 0.05], [0.02, 0.047, 0.06], [0.2, 0.047, 0.06], [0.45, 0.043, 0.047], [0.7, 0.037, 0.039], [0.88, 0.032, 0.036], [1.0, 0.03, 0.031]]
    const shankF = [[0.0, 0.03, 0.031], [0.1, 0.031, 0.033], [0.24, 0.034, 0.036], [0.38, 0.032, 0.034], [0.6, 0.023, 0.022], [0.85, 0.016, 0.016], [0.97, 0.019, 0.02], [1.08, 0.017, 0.018]]
    shapes.push(chain([sd.hip, sd.knee, sd.ankle], sided(joinAll(thighF, shankF), s)))
    // foot from the front, toes turned a little outwards
    const ax = sd.ankle[0]
    shapes.push(smooth([
      [ax - s * 0.012, 0.062],
      [ax - s * 0.021, 0.038], // inner ankle bone
      [ax - s * 0.021, 0.022],
      [ax - s * 0.025, 0.009],
      [ax - s * 0.022, 0.0], // big toe
      [ax + s * 0.008, 0.0],
      [ax + s * 0.03, 0.002], // little toe
      [ax + s * 0.033, 0.007],
      [ax + s * 0.026, 0.02],
      [ax + s * 0.021, 0.034], // outer ankle bone
      [ax + s * 0.011, 0.062],
    ]))
    // arm: rounded deltoid, biceps, the forearm swelling below the elbow, hand seen edge-on
    const upperF = [[-0.1, 0.012, 0.01], [0.0, 0.026, 0.021], [0.12, 0.03, 0.024], [0.35, 0.026, 0.024], [0.6, 0.024, 0.024], [0.85, 0.02, 0.02], [1.0, 0.019, 0.018]]
    const foreF = [[0.0, 0.019, 0.018], [0.15, 0.022, 0.02], [0.3, 0.022, 0.019], [0.6, 0.017, 0.014], [0.88, 0.0128, 0.0115]]
    const handF = [[0.0, 0.012, 0.011], [0.2, 0.0145, 0.0125], [0.35, 0.016, 0.015], [0.55, 0.015, 0.012], [0.8, 0.011, 0.009], [0.94, 0.007, 0.006], [1.0, 0.002, 0.002]]
    shapes.push(chain([sd.armRoot, sd.elbow, sd.wrist, sd.fingertip], sided(joinAll(upperF, foreF, handF), s)))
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
