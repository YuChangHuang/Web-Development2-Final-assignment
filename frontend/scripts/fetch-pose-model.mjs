// Puts the MediaPipe pose model and its WebAssembly runtime under public/mediapipe/ so the site
// serves them itself: the rider's browser never contacts a third party during a video check.
// Runs before every build (npm run build). The files are not committed (see .gitignore).
import { copyFileSync, existsSync, mkdirSync, readdirSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const out = join(root, 'public', 'mediapipe')
const wasmOut = join(out, 'wasm')
mkdirSync(wasmOut, { recursive: true })

const wasmSrc = join(root, 'node_modules', '@mediapipe', 'tasks-vision', 'wasm')
for (const f of readdirSync(wasmSrc)) copyFileSync(join(wasmSrc, f), join(wasmOut, f))

// "full" model: the 2023 cycling validation used the heavy variant; full is about a third of its size
// and fast enough on phones. Pinned to version 1 so results do not change under us.
const MODEL = 'pose_landmarker_full.task'
const URL = `https://storage.googleapis.com/mediapipe-models/pose_landmarker/pose_landmarker_full/float16/1/${MODEL}`
const target = join(out, MODEL)
if (!existsSync(target)) {
  const res = await fetch(URL)
  if (!res.ok) {
    console.error(`Could not download ${URL}: HTTP ${res.status}`)
    process.exit(1)
  }
  writeFileSync(target, Buffer.from(await res.arrayBuffer()))
  console.log(`Downloaded ${MODEL}`)
}
