// Video fit check, in the rider's browser: the video is never uploaded.
//
// 1. Step through the clip (up to MAX_SECONDS, SAMPLE_FPS frames a second) and run the MediaPipe
//    pose model on each frame.
// 2. Keep the side facing the camera. Where printed markers are worn, replace each joint's
//    position with the marker's centre (markers.js).
// 3. Split the clip into pedal strokes and take, for each joint, the median over the strokes.
// 4. The ball of the foot travels round the crank axle: a circle fitted to it gives the bottom
//    bracket and, because the crank length is known from the rider's bike, the scale in mm per
//    pixel. That turns the hip and hand positions into saddle height, setback and hand position.
import { angleAt, fitCircle, frameAngles, median, stats, strokes } from './geometry.js'
import { findMarker } from './markers.js'

export const SAMPLE_FPS = 30
export const MAX_SECONDS = 20
/** Printed marker: black dot this wide (mm) in a white ring (see MarkerSheetView). */
export const MARKER_DOT_MM = 24

// MediaPipe landmark numbers, left / right
const LM = {
  shoulder: [11, 12],
  elbow: [13, 14],
  wrist: [15, 16],
  index: [19, 20],
  hip: [23, 24],
  knee: [25, 26],
  ankle: [27, 28],
  heel: [29, 30],
  toe: [31, 32],
}
const JOINTS = ['shoulder', 'elbow', 'wrist', 'hip', 'knee', 'ankle']
const MARKER_JOINTS = ['shoulder', 'elbow', 'wrist', 'hip', 'knee', 'ankle', 'ball']

let landmarkerPromise = null

// The model keeps state between frames and needs timestamps that only go up, across every video
// analysed on this page, so they come from one clock.
let clock = 0
const nextTs = () => (clock += 1000 / SAMPLE_FPS)

/** Loads the pose model once, from this site (scripts/fetch-pose-model.mjs puts it there). */
export function loadPoseModel() {
  landmarkerPromise ??= (async () => {
    const { FilesetResolver, PoseLandmarker } = await import('@mediapipe/tasks-vision')
    const fileset = await FilesetResolver.forVisionTasks('/mediapipe/wasm')
    const make = (delegate) =>
      PoseLandmarker.createFromOptions(fileset, {
        baseOptions: { modelAssetPath: '/mediapipe/pose_landmarker_full.task', delegate },
        runningMode: 'VIDEO',
        numPoses: 1,
        minPoseDetectionConfidence: 0.5,
        minTrackingConfidence: 0.5,
      })
    try {
      return await make('GPU')
    } catch {
      return await make('CPU')
    }
  })()
  return landmarkerPromise
}

function seek(video, t) {
  return new Promise((resolve) => {
    // some browsers skip 'seeked' for a frame they already show; never wait more than 2 s
    const timer = setTimeout(() => done(), 2000)
    function done() {
      clearTimeout(timer)
      video.removeEventListener('seeked', done)
      resolve()
    }
    video.addEventListener('seeked', done)
    video.currentTime = t
  })
}

/**
 * @param {HTMLVideoElement} video  a loaded <video> (metadata ready)
 * @param {object} opts
 *   crankMm     crank length of the rider's bike (mm), the scale reference
 *   markers     true when the rider wears printed markers
 *   heightCm    rider height, to size the marker search before the scale is known
 *   onProgress  (share 0–1) => void
 *   signal      AbortSignal
 */
export async function analyseVideo(video, { crankMm = 172.5, markers = false, heightCm: givenHeight, onProgress, signal } = {}) {
  const heightCm = Number(givenHeight) > 0 ? Number(givenHeight) : 178
  const landmarker = await loadPoseModel()
  const duration = Math.min(video.duration || 0, MAX_SECONDS)
  const step = 1 / SAMPLE_FPS
  const W = video.videoWidth
  const H = video.videoHeight
  const canvas = document.createElement('canvas')
  canvas.width = W
  canvas.height = H
  const ctx = canvas.getContext('2d', { willReadFrequently: true })

  const frames = []
  for (let t = 0; t < duration; t += step) {
    if (signal?.aborted) throw new DOMException('Aborted', 'AbortError')
    await seek(video, t)
    ctx.drawImage(video, 0, 0, W, H)
    const res = landmarker.detectForVideo(canvas, nextTs())
    const lm = res.landmarks?.[0] ?? null
    let pixels = null
    if (markers && lm) pixels = ctx.getImageData(0, 0, W, H)
    frames.push({ t, lm: lm ? lm.map((p) => ({ x: p.x * W, y: p.y * H, v: p.visibility ?? 0 })) : null, pixels })
    onProgress?.(Math.min(1, t / duration))
    // keep memory flat: marker search happens right away, the frame's pixels are dropped after
    if (pixels) {
      frames[frames.length - 1].marks = searchMarkers(frames[frames.length - 1], heightCm)
      frames[frames.length - 1].pixels = null
    }
  }
  if (globalThis.__videoFitDebug) globalThis.__videoFitFrames = frames.map((f) => ({ t: f.t, lm: f.lm, marks: f.marks }))
  const result = summarise(frames, { W, H, crankMm, markers, heightCm })
  result.keyframes = await keyframes(video, ctx, canvas, result)
  return result
}

/** Which side of the body faces the camera: the one the model is surer about. */
function nearSide(frames) {
  let l = 0
  let r = 0
  for (const f of frames) {
    if (!f.lm) continue
    for (const k of ['shoulder', 'hip', 'knee', 'ankle']) {
      l += f.lm[LM[k][0]].v
      r += f.lm[LM[k][1]].v
    }
  }
  return l >= r ? 0 : 1
}

function jointsOf(frame, side) {
  if (!frame.lm) return null
  const p = {}
  let vis = 0
  for (const [k, idx] of Object.entries(LM)) {
    const q = frame.lm[idx[side]]
    p[k] = [q.x, q.y]
    if (JOINTS.includes(k)) vis += q.v
  }
  // ball of the foot, where the cleat sits: 70% of the way from heel to toe tip
  p.ball = [p.heel[0] + 0.7 * (p.toe[0] - p.heel[0]), p.heel[1] + 0.7 * (p.toe[1] - p.heel[1])]
  // hand on the hoods: between the wrist and the index knuckle
  p.hand = [(p.wrist[0] + p.index[0]) / 2, (p.wrist[1] + p.index[1]) / 2]
  p.head = [frame.lm[0].x, frame.lm[0].y]
  p.visibility = vis / JOINTS.length
  return p
}

function searchMarkers(frame, heightCm) {
  const side = frame.lm[LM.hip[0]].v >= frame.lm[LM.hip[1]].v ? 0 : 1
  const p = jointsOf(frame, side)
  // stature in pixels from the leg, which keeps its length however the rider sits:
  // thigh + shank are about 49% of stature (Winter 2009)
  const legPx = Math.hypot(p.hip[0] - p.knee[0], p.hip[1] - p.knee[1]) + Math.hypot(p.knee[0] - p.ankle[0], p.knee[1] - p.ankle[1])
  const bodyPx = legPx / 0.491
  const dotPx = (MARKER_DOT_MM / (heightCm * 10)) * bodyPx
  const out = { side }
  for (const j of MARKER_JOINTS) {
    const m = findMarker(frame.pixels, p[j], dotPx)
    if (m) out[j] = [m.x, m.y]
  }
  return out
}

export function summarise(frames, { W, H, crankMm, markers, heightCm = 178 }) {
  const side = nearSide(frames)
  const detected = frames.filter((f) => f.lm).length
  const markerHits = Object.fromEntries(MARKER_JOINTS.map((j) => [j, 0]))
  const series = frames.map((f) => {
    const p = jointsOf(f, side)
    if (!p) return null
    if (markers && f.marks && f.marks.side === side) {
      for (const j of MARKER_JOINTS) {
        if (f.marks[j]) {
          p[j] = f.marks[j]
          markerHits[j]++
        }
      }
    }
    return p
  })
  // A joint counts as marker-tracked when its marker was found in most frames.
  const markerJoints = MARKER_JOINTS.filter((j) => markerHits[j] > detected * 0.6)

  const angleSeries = { knee: [], hip: [], trunk: [], elbow: [], shoulder: [], ankle: [] }
  for (const p of series) {
    const a = p && p.visibility > 0.35 ? frameAngles(p) : {}
    for (const k of Object.keys(angleSeries)) angleSeries[k].push(Number.isFinite(a[k]) ? a[k] : NaN)
  }

  // Pedal strokes from the knee: least flexion is near the bottom of the stroke, most near the top.
  const minGap = Math.round(SAMPLE_FPS * 0.35) // ceiling of about 170 rpm
  const { minima, maxima } = strokes(angleSeries.knee, minGap)
  const at = (k, idx) => idx.map((i) => angleSeries[k][i])
  const cadence = minima.length > 1 ? (60 * SAMPLE_FPS * (minima.length - 1)) / (minima[minima.length - 1] - minima[0]) : null

  const angles = {
    knee: { bottom: stats(at('knee', minima)), top: stats(at('knee', maxima)), all: stats(angleSeries.knee) },
    hip: { closed: stats(at('hip', maxima)), all: stats(angleSeries.hip) },
    trunk: { all: stats(angleSeries.trunk) },
    elbow: { all: stats(angleSeries.elbow) },
    shoulder: { all: stats(angleSeries.shoulder) },
    ankle: { bottom: stats(at('ankle', minima)), all: stats(angleSeries.ankle) },
  }

  // Bottom bracket and scale from a path that turns round it with the crank.
  // With a foot marker, the ball of the foot (the marker sits on it). Without markers the pose model
  // places the toe and heel poorly, so the ankle is used: its path is a circle about one crank
  // length across, centred behind and above the bottom bracket by the foot's own size.
  const dir = Math.sign(median(series.map((p) => (p ? p.shoulder[0] - p.hip[0] : NaN)))) || 1
  const useBall = markerJoints.includes('ball')
  const circle = fitCircle(series.map((p) => (p ? (useBall ? p.ball : p.ankle) : null)))
  let positions = null
  let poses = null
  if (circle && circle.r > 10) {
    const mmPerPx = crankMm / circle.r
    let bb
    if (useBall) {
      // The ball of the foot sits about 20 mm (pedal, cleat, sole) above the axle it turns round.
      bb = [circle.cx, circle.cy + 20 / mmPerPx]
    } else {
      // Ankle relative to the pedal axle, foot about 12° toe-down (Winter 2009 foot proportions):
      // behind by 0.066 × stature, above by 0.054 × stature + 20 mm of pedal and sole.
      const S = (heightCm || 178) * 10
      bb = [circle.cx + (dir * 0.066 * S) / mmPerPx, circle.cy + (0.054 * S + 20) / mmPerPx]
    }
    const rel = (pt) => [dir * (pt[0] - bb[0]) * mmPerPx, (bb[1] - pt[1]) * mmPerPx]
    const hip = median(series.map((p) => (p ? rel(p.hip)[0] : NaN)))
    const hipY = median(series.map((p) => (p ? rel(p.hip)[1] : NaN)))
    const handX = median(series.map((p) => (p ? rel(p.hand)[0] : NaN)))
    const handY = median(series.map((p) => (p ? rel(p.hand)[1] : NaN)))
    // Hip joint centre sits about 17 mm above the saddle top (RiderModel::HIP_ABOVE_SADDLE_MM).
    const saddleY = hipY - 17
    const pose = (i) => {
      const q = series[i]
      if (!q) return null
      const o = {}
      for (const k of ['hip', 'knee', 'ankle', 'ball', 'shoulder', 'elbow', 'wrist', 'hand', 'head']) o[k] = rel(q[k]).map((v) => Math.round(v))
      return o
    }
    const mid = (list) => list[Math.floor(list.length / 2)]
    poses = { bottom: minima.length ? pose(mid(minima)) : null, top: maxima.length ? pose(mid(maxima)) : null }
    positions = {
      mm_per_px: mmPerPx,
      bb_px: bb,
      // BB to the sit-bone point on the saddle, along the line through the hip
      saddle_height_mm: Math.hypot(hip, saddleY),
      seat_angle_deg: (Math.atan2(saddleY, -hip) * 180) / Math.PI,
      hip_behind_bb_mm: -hip,
      hand_reach_mm: handX,
      hand_stack_mm: handY,
      saddle_to_hand_drop_mm: saddleY - handY,
    }
  }

  return {
    version: 1,
    mode: markerJoints.length >= 4 ? 'markers' : 'markerless',
    marker_joints: markerJoints,
    side: side === 0 ? 'left' : 'right',
    frames: frames.length,
    detected,
    width: W,
    height: H,
    strokes: minima.length,
    cadence_rpm: cadence ? Math.round(cadence) : null,
    crank_mm: crankMm,
    path: useBall ? 'ball' : 'ankle',
    angles,
    positions,
    poses,
    quality: quality({ frames: frames.length, detected, strokes: minima.length, circle, series }),
    // compact series for the report chart (every 2nd sample, 1 decimal)
    series: Object.fromEntries(Object.entries(angleSeries).map(([k, v]) => [k, v.filter((_, i) => i % 2 === 0).map((x) => (Number.isFinite(x) ? Math.round(x * 10) / 10 : null))])),
    bottom_frames: minima,
    top_frames: maxima,
  }
}

/** Checks that decide whether the result can be trusted. */
function quality({ frames, detected, strokes: n, circle, series }) {
  const issues = []
  if (frames === 0 || detected / frames < 0.8) issues.push('not_detected')
  const vis = median(series.map((p) => p?.visibility ?? NaN))
  if (!(vis > 0.6)) issues.push('low_visibility')
  if (n < 6) issues.push('few_strokes')
  if (!circle) issues.push('no_crank_circle')
  else {
    if (circle.roundness < 0.85 || circle.roundness > 1.18) issues.push('camera_angle')
    // spread of the path around the fitted circle, as a share of its radius (ankling adds a little)
    if (circle.resid / circle.r > 0.15) issues.push('crank_circle_noisy')
  }
  return { ok: issues.length === 0, issues, visibility: vis, roundness: circle?.roundness ?? null }
}

/** Still frames with the measured skeleton drawn on: bottom and top of a typical stroke. */
async function keyframes(video, ctx, canvas, r) {
  const pick = (list) => list[Math.floor(list.length / 2)]
  const out = {}
  const W = canvas.width
  const H = canvas.height
  const scale = Math.min(1, 720 / Math.max(W, H))
  const small = document.createElement('canvas')
  small.width = Math.round(W * scale)
  small.height = Math.round(H * scale)
  const sctx = small.getContext('2d')
  const landmarker = await loadPoseModel()
  for (const [name, list] of [['bottom', r.bottom_frames], ['top', r.top_frames]]) {
    const i = pick(list)
    if (i === undefined) continue
    await seek(video, i / SAMPLE_FPS)
    ctx.drawImage(video, 0, 0, W, H)
    const res = landmarker.detectForVideo(canvas, (clock += 1000))
    sctx.drawImage(canvas, 0, 0, small.width, small.height)
    const lm = res.landmarks?.[0]
    if (lm) {
      const side = r.side === 'left' ? 0 : 1
      const P = (k) => [lm[LM[k][side]].x * small.width, lm[LM[k][side]].y * small.height]
      const chain = [['shoulder', 'elbow', 'wrist'], ['shoulder', 'hip', 'knee', 'ankle', 'toe']]
      sctx.lineWidth = Math.max(2, small.width / 240)
      sctx.strokeStyle = '#c8f53c'
      sctx.fillStyle = '#c8f53c'
      for (const c of chain) {
        sctx.beginPath()
        c.forEach((k, j) => (j ? sctx.lineTo(...P(k)) : sctx.moveTo(...P(k))))
        sctx.stroke()
      }
      for (const k of ['shoulder', 'elbow', 'wrist', 'hip', 'knee', 'ankle']) {
        sctx.beginPath()
        sctx.arc(...P(k), sctx.lineWidth * 2, 0, Math.PI * 2)
        sctx.fill()
      }
      const knee = 180 - angleAt(P('hip'), P('knee'), P('ankle'))
      sctx.font = `${Math.round(small.width / 30)}px monospace`
      sctx.fillStyle = '#fff'
      sctx.fillText(`knee ${knee.toFixed(0)}°`, P('knee')[0] + 12, P('knee')[1])
    }
    // Faces are blurred out before a frame is kept.
    if (lm) blurFace(sctx, lm, small.width, small.height)
    out[name] = small.toDataURL('image/jpeg', 0.8)
  }
  return out
}

function blurFace(ctx, lm, W, H) {
  const pts = lm.slice(0, 11).map((p) => [p.x * W, p.y * H])
  const xs = pts.map((p) => p[0])
  const ys = pts.map((p) => p[1])
  const size = Math.max(Math.max(...xs) - Math.min(...xs), Math.max(...ys) - Math.min(...ys)) * 1.8 + 20
  const cx = (Math.max(...xs) + Math.min(...xs)) / 2
  const cy = (Math.max(...ys) + Math.min(...ys)) / 2
  ctx.save()
  ctx.beginPath()
  ctx.arc(cx, cy, size / 2, 0, Math.PI * 2)
  ctx.clip()
  ctx.filter = `blur(${Math.round(size / 6)}px)`
  ctx.drawImage(ctx.canvas, 0, 0)
  ctx.restore()
}
