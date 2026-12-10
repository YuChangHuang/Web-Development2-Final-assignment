// Checks the video analysis against a synthetic rider whose angles and positions are known.
// Run: node scripts/test-video-fit.mjs
import { summarise } from '../src/utils/videoFit/analyse.js'
import { findMarker } from '../src/utils/videoFit/markers.js'
import { kneeFlexion, riderAt } from '../src/utils/videoFit/synthetic.js'

const fails = []
const check = (ok, msg) => ok || fails.push(msg)

const setup = { heightMm: 1780, saddleHeight: 740, seatAngle: 73.5, crank: 172.5, trunkDeg: 42, handX: 540, handY: 620 }
// camera: 1.6 px per mm... BB at pixel (700, 800), y down, rider facing right
const PX = 0.9
const toPx = ([x, y]) => [700 + x * PX, 800 - y * PX]
const LM = { shoulder: 12, elbow: 14, wrist: 16, index: 20, hip: 24, knee: 26, ankle: 28, heel: 30, toe: 32 }
const frames = []
let trueBottom = []
const rpm = 85
for (let i = 0; i < 30 * 12; i++) {
  const t = i / 30
  const theta = -t * rpm * 6 // degrees; pedalling forward = clockwise seen from the right
  const p = riderAt(theta, setup)
  const lm = Array.from({ length: 33 }, () => ({ x: 0, y: 0, v: 0.1 }))
  for (const [k, idx] of Object.entries(LM)) {
    const [x, y] = toPx(p[k])
    // a little noise, as a pose model would add
    lm[idx] = { x: x + (Math.random() - 0.5) * 2, y: y + (Math.random() - 0.5) * 2, v: 0.95 }
    lm[idx - 1] = { x, y, v: 0.3 } // far side, less sure
  }
  const [hx, hy] = toPx([p.shoulder[0] + 120, p.shoulder[1] + 200])
  lm[0] = { x: hx, y: hy, v: 0.9 }
  frames.push({ t, lm })
  trueBottom.push(kneeFlexion(p))
}
const r = summarise(frames, { W: 1400, H: 1000, crankMm: setup.crank, markers: false })
const minTrue = Math.min(...trueBottom)
if (process.env.DUMP) (await import('node:fs')).writeFileSync(process.env.DUMP, JSON.stringify(r))
check(r.side === 'right', 'near side should be right, got ' + r.side)
check(r.strokes >= 14, 'expected about 16 strokes, got ' + r.strokes)
check(Math.abs(r.cadence_rpm - rpm) <= 3, `cadence ${r.cadence_rpm} vs ${rpm}`)
check(Math.abs(r.angles.knee.bottom.median - minTrue) < 1.5, `knee at bottom ${r.angles.knee.bottom.median.toFixed(1)} vs ${minTrue.toFixed(1)}`)
check(Math.abs(r.angles.trunk.all.median - setup.trunkDeg) < 1.5, `trunk ${r.angles.trunk.all.median.toFixed(1)} vs ${setup.trunkDeg}`)
// without markers the ankle path sets the scale; ankling moves it, so allow 2.5 cm
check(r.positions && Math.abs(r.positions.saddle_height_mm - setup.saddleHeight) < 25, `saddle height ${r.positions?.saddle_height_mm?.toFixed(0)} vs ${setup.saddleHeight}`)
check(r.positions && Math.abs(r.positions.seat_angle_deg - setup.seatAngle) < 1.5, `seat angle ${r.positions?.seat_angle_deg?.toFixed(1)} vs ${setup.seatAngle}`)
check(r.angles.hip.closed.median > 35 && r.angles.hip.closed.median < 75, `hip closed ${r.angles.hip.closed.median.toFixed(1)}`)
check(r.poses.bottom.knee[0] > r.poses.bottom.hip[0], 'knee should be ahead of the hip')
check(r.quality.ok, 'quality issues: ' + r.quality.issues.join(','))
console.log(`synthetic: knee bottom ${r.angles.knee.bottom.median.toFixed(1)}° (true ${minTrue.toFixed(1)}), saddle ${r.positions?.saddle_height_mm.toFixed(0)} mm, seat ${r.positions?.seat_angle_deg.toFixed(1)}°, cadence ${r.cadence_rpm}`)

// Marker mode: the markers give exact joint centres, so saddle height should be within 1 cm.
const marked = frames.map((f, i) => {
  const theta = -(i / 30) * rpm * 6
  const p = riderAt(theta, setup)
  const marks = { side: 1 }
  for (const k of ['shoulder', 'elbow', 'wrist', 'hip', 'knee', 'ankle', 'ball']) marks[k] = toPx(p[k])
  return { ...f, marks }
})
const rm = summarise(marked, { W: 1400, H: 1000, crankMm: setup.crank, markers: true })
check(rm.mode === 'markers' && rm.path === 'ball', 'marker mode not used: ' + rm.mode + ' ' + rm.path)
check(Math.abs(rm.positions.saddle_height_mm - setup.saddleHeight) < 10, `marker saddle height ${rm.positions.saddle_height_mm.toFixed(0)} vs ${setup.saddleHeight}`)
check(Math.abs(rm.positions.seat_angle_deg - setup.seatAngle) < 1, `marker seat angle ${rm.positions.seat_angle_deg.toFixed(1)}`)
console.log(`markers: saddle ${rm.positions.saddle_height_mm.toFixed(0)} mm, seat ${rm.positions.seat_angle_deg.toFixed(1)}°, reach ${rm.positions.hand_reach_mm.toFixed(0)} (true ${setup.handX})`)

// Marker finder: a black 24 px dot in a white ring on mid-grey cloth, centre off the guess.
function image(w, h, cx, cy, polarity = 'dark') {
  const data = new Uint8ClampedArray(w * h * 4)
  for (let y = 0; y < h; y++) for (let x = 0; x < w; x++) {
    const d = Math.hypot(x - cx, y - cy)
    let g = 90 + (Math.random() - 0.5) * 20
    if (d < 20) g = 235
    if (d < 12) g = polarity === 'dark' ? 25 : 235
    const i = (y * w + x) * 4
    data[i] = data[i + 1] = data[i + 2] = g
    data[i + 3] = 255
  }
  return { data, width: w, height: h }
}
const img = image(160, 120, 83.3, 61.7)
const m = findMarker(img, [75, 55], 24)
check(m && Math.hypot(m.x - 83.3, m.y - 61.7) < 0.8, 'marker centre off: ' + JSON.stringify(m))
check(findMarker(image(160, 120, -100, -100), [75, 55], 24) === null, 'found a marker where there is none')

if (fails.length) {
  console.error('FAILED:\n - ' + fails.join('\n - '))
  process.exit(1)
}
console.log('All video fit checks passed.')
