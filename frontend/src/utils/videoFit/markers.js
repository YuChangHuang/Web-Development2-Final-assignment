// Finds the printed round markers (black dot on white, or white dot on black) near each joint.
// The pose model gives a rough position; we look in a small window around it for a round,
// high-contrast blob of about the right size and take its centre. A marker's centre is found
// to a pixel or better, where the pose model's joint guess can be off by several.
// Works on raw RGBA pixels (ImageData-like: { data, width, height }), so it also runs in Node.

/**
 * @param img        { data: Uint8ClampedArray, width, height }
 * @param guess      [x, y] rough joint position in pixels
 * @param diameterPx expected marker diameter in pixels
 * @returns {{ x: number, y: number, score: number } | null}
 */
export function findMarker(img, guess, diameterPx) {
  const { data, width, height } = img
  const half = Math.round(Math.max(diameterPx * 2.2, 14))
  const x0 = Math.max(0, Math.round(guess[0] - half))
  const y0 = Math.max(0, Math.round(guess[1] - half))
  const x1 = Math.min(width - 1, Math.round(guess[0] + half))
  const y1 = Math.min(height - 1, Math.round(guess[1] + half))
  const w = x1 - x0 + 1
  const h = y1 - y0 + 1
  if (w < 6 || h < 6) return null

  const gray = new Float32Array(w * h)
  let sum = 0
  for (let y = 0; y < h; y++) {
    for (let x = 0; x < w; x++) {
      const i = ((y0 + y) * width + (x0 + x)) * 4
      const g = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]
      gray[y * w + x] = g
      sum += g
    }
  }
  const mean = sum / (w * h)
  let best = null
  for (const polarity of [-1, 1]) {
    // Otsu-free split: pixels well darker (or lighter) than the window's mean.
    const mask = new Uint8Array(w * h)
    let thr = 0
    for (let k = 0; k < gray.length; k++) thr += Math.abs(gray[k] - mean)
    thr = Math.max(25, (thr / gray.length) * 1.1)
    for (let k = 0; k < gray.length; k++) mask[k] = polarity * (gray[k] - mean) > thr ? 1 : 0
    for (const blob of components(mask, w, h)) {
      const area = blob.n
      const expected = (Math.PI * diameterPx * diameterPx) / 4
      if (area < expected * 0.25 || area > expected * 3.5) continue
      const bw = blob.maxX - blob.minX + 1
      const bh = blob.maxY - blob.minY + 1
      const aspect = Math.min(bw, bh) / Math.max(bw, bh)
      const fill = area / (bw * bh) // a disc fills π/4 ≈ 0.785 of its box
      if (aspect < 0.55 || fill < 0.55 || fill > 0.95) continue
      // contrast against a ring just outside the blob
      const cx = blob.sx / area
      const cy = blob.sy / area
      const r = Math.sqrt(area / Math.PI)
      const inside = ringMean(gray, w, h, cx, cy, 0, r * 0.6)
      const outside = ringMean(gray, w, h, cx, cy, r * 1.25, r * 1.7)
      const contrast = polarity * (inside - outside)
      if (contrast < 40) continue
      const dist = Math.hypot(x0 + cx - guess[0], y0 + cy - guess[1]) / half
      const score = aspect * (1 - Math.abs(fill - 0.785)) * Math.min(1, contrast / 120) * (1 - 0.5 * dist)
      if (!best || score > best.score) best = { x: x0 + cx, y: y0 + cy, score }
    }
  }
  return best && best.score > 0.3 ? best : null
}

function components(mask, w, h) {
  const seen = new Uint8Array(w * h)
  const out = []
  const stack = []
  for (let k = 0; k < mask.length; k++) {
    if (!mask[k] || seen[k]) continue
    const b = { n: 0, sx: 0, sy: 0, minX: w, minY: h, maxX: 0, maxY: 0 }
    stack.push(k)
    seen[k] = 1
    while (stack.length) {
      const q = stack.pop()
      const x = q % w
      const y = (q - x) / w
      b.n++
      b.sx += x
      b.sy += y
      if (x < b.minX) b.minX = x
      if (x > b.maxX) b.maxX = x
      if (y < b.minY) b.minY = y
      if (y > b.maxY) b.maxY = y
      for (const nb of [q - 1, q + 1, q - w, q + w]) {
        if (nb < 0 || nb >= mask.length || seen[nb] || !mask[nb]) continue
        if ((nb === q - 1 && x === 0) || (nb === q + 1 && x === w - 1)) continue
        seen[nb] = 1
        stack.push(nb)
      }
    }
    out.push(b)
  }
  return out
}

function ringMean(gray, w, h, cx, cy, r0, r1) {
  let s = 0
  let n = 0
  const R = Math.ceil(r1)
  for (let y = Math.floor(cy - R); y <= Math.ceil(cy + R); y++) {
    if (y < 0 || y >= h) continue
    for (let x = Math.floor(cx - R); x <= Math.ceil(cx + R); x++) {
      if (x < 0 || x >= w) continue
      const d = Math.hypot(x - cx, y - cy)
      if (d >= r0 && d <= r1) {
        s += gray[y * w + x]
        n++
      }
    }
  }
  return n ? s / n : 0
}
