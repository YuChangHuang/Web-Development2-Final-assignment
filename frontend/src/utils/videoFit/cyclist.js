// A rider on a road bike, side view, in units of stature (1 = body height, y up, floor at 0), drawn
// with the measuring-plate mannequin. Joint positions come from the same pedalling model the tests
// use (synthetic.js), so the drawing is a real fit: 36° knee at the bottom, 42° back.
import { riderAt } from './synthetic.js'
import { sidePose } from '../mannequin.js'

const DEG = 180 / Math.PI
const dir = (a, b) => Math.atan2(b[1] - a[1], b[0] - a[0]) * DEG

// mm for a 1780 mm rider, scaled to stature units
const H = 1780
export const BIKE = {
  wheelR: 340 / H,
  bbHeight: 270 / H,
  rearX: -405 / H, // chainstay, horizontal
  frontX: 590 / H, // front centre
  crank: 172.5 / H,
}
const SETUP = { heightMm: 1000, saddleHeight: 740 / 1.78, seatAngle: 73.5, crank: 172.5 / 1.78, trunkDeg: 42, handX: 545 / 1.78, handY: 600 / 1.78 }

/** Pose at crank angle theta (deg, -90 = near pedal at the bottom), with the far leg half a turn on. */
export function cyclist(theta = -90) {
  const bb = [0, BIKE.bbHeight]
  const at = (th) => {
    const p = riderAt(th, SETUP)
    const out = {}
    for (const [k, v] of Object.entries(p)) out[k] = [bb[0] + v[0] / 1000, bb[1] + v[1] / 1000]
    return out
  }
  const near = at(theta)
  const far = at(theta - 180)
  const pose = (p) =>
    sidePose({
      hip: p.hip,
      trunk: SETUP.trunkDeg,
      thigh: dir(p.hip, p.knee),
      shank: dir(p.knee, p.ankle),
      foot: dir(p.heel, p.toe),
      upperArm: dir(p.shoulder, p.elbow),
      forearm: dir(p.elbow, p.wrist),
      head: 70,
      fist: true,
    })
  return { pose: pose(near), far: pose(far), joints: near, farJoints: far, bb }
}

/** Frame and wheels as line segments [x1, y1, x2, y2] in stature units. */
export function bikeLines(c) {
  const bb = c.bb
  const rear = [BIKE.rearX, BIKE.wheelR]
  const front = [BIKE.frontX, BIKE.wheelR]
  const saddle = [c.joints.hip[0] + 0.004, c.joints.hip[1] - 0.012]
  const seatTop = [bb[0] + (saddle[0] - bb[0]) * 0.82, bb[1] + (saddle[1] - bb[1]) * 0.82]
  const hand = c.joints.wrist
  const headTop = [front[0] - 0.075, hand[1] - 0.04]
  const headBot = [front[0] - 0.045, headTop[1] - 0.09]
  return {
    wheels: [rear, front],
    tubes: [
      [...rear, ...bb],
      [...rear, ...seatTop],
      [...bb, ...seatTop],
      [...seatTop, ...headTop],
      [...bb, ...headBot],
      [...headTop, ...headBot],
      [...headBot, ...front],
      [...seatTop, ...saddle],
      [...headTop, hand[0] - 0.03, headTop[1] + 0.012],
    ],
    saddle: [saddle[0] - 0.07, saddle[1] + 0.008, saddle[0] + 0.07, saddle[1] + 0.008],
  }
}
