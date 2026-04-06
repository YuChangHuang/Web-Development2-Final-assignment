/**
 * One-off: generates multi-size bike INSERT for seed.sql
 * Run: node app/database/gen_bike_seed.js
 */
const models = [
  ['Trek', 'Domane SL 7', 'endurance', 2025, ['52', '54', '56', '58', '60'], 598, 384, 71.2, 73.0, 420, 1005, 585, 70, 60, 50, '/images/Trek%20Domane%20SL%207.jpg'],
  ['Specialized', 'Tarmac SL8', 'race', 2025, ['52', '54', '56', '58', '60'], 565, 395, 73.0, 73.5, 410, 995, 585, 68, 58, 47, '/images/Specialized%20Tarmac%20SL8.webp'],
  ['Cannondale', 'SuperSix EVO', 'race', 2025, ['50', '52', '54', '56', '58'], 570, 390, 72.5, 73.2, 408, 998, 590, 69, 59, 48, '/images/Cannondale%20SuperSix%20EVO.jpg'],
  ['Giant', 'TCR Advanced Pro', 'race', 2025, ['XS', 'S', 'M', 'L', 'XL'], 560, 388, 73.0, 73.5, 405, 992, 587, 68, 58, 47, '/images/Giant%20TCR%20Advanced%20Pro.jpg'],
  ['Canyon', 'Aeroad CF SLX', 'aero', 2025, ['2XS', 'XS', 'S', 'M', 'L'], 555, 395, 72.8, 73.0, 410, 995, 585, 67, 57, 47, '/images/Canyon%20Aeroad%20CF%20SLX.webp'],
  ['Pinarello', 'Dogma F', 'race', 2025, ['50', '51', '52', '53', '54'], 575, 385, 72.3, 73.0, 410, 1000, 590, 70, 60, 50, '/images/Pinarello%20Dogma%20F.webp'],
  ['Cervelo', 'R5', 'race', 2025, ['48', '51', '54', '56', '58'], 565, 392, 73.0, 73.5, 408, 995, 587, 68, 58, 47, '/images/Cervelo%20R5.webp'],
  ['Scott', 'Addict RC', 'race', 2025, ['XS', 'S', 'M', 'L', 'XL'], 562, 390, 72.8, 73.2, 407, 993, 586, 69, 59, 48, '/images/Scott%20Addict%20RC.png'],
  ['BMC', 'Teammachine SLR', 'race', 2025, ['47', '51', '54', '56', '58'], 568, 393, 72.5, 73.0, 409, 997, 588, 69, 59, 48, '/images/BMC%20Teammachine%20SLR.jpg'],
  ['Orbea', 'Orca Aero', 'aero', 2025, ['XS', 'S', 'M', 'L', 'XL'], 560, 391, 72.7, 73.3, 406, 991, 585, 68, 58, 47, '/images/Orbea%20Orca%20Aero.webp'],
  ['Bianchi', 'Oltre XR4', 'aero', 2025, ['50', '52', '54', '55', '57'], 572, 387, 72.4, 73.1, 411, 999, 588, 70, 60, 50, '/images/Bianchi%20Oltre%20XR4.jpg'],
  ['Colnago', 'V4Rs', 'race', 2025, ['48', '50', '52', '54', '56'], 580, 382, 72.0, 72.8, 412, 1002, 590, 71, 61, 51, '/images/Colnago%20V4Rs.webp'],
]

function esc(s) {
  return String(s).replace(/'/g, "''")
}

const lines = []
for (const m of models) {
  const [brand, model, cat, year, sizes, st, reach, ha, sa, cs, wb, fc, bb, trail, fork, img] = m
  for (let i = 0; i < 5; i++) {
    const k = i - 2
    const stack = Math.round(st + k * 11)
    const rch = Math.round(reach + k * 6)
    const h = Math.round((ha + k * 0.15) * 10) / 10
    const s = Math.round((sa + k * 0.1) * 10) / 10
    const c = cs + k * 1
    const w = wb + k * 4
    const fcc = fc + k * 3
    const bbd = bb + (k === 0 ? 0 : k > 0 ? -1 : 1)
    const tr = Math.round((trail + k * 0.3) * 10) / 10
    const fk = fork
    const fs = esc(sizes[i])
    lines.push(
      `('${esc(brand)}','${esc(model)}','${esc(cat)}',${year},'${fs}',${stack},${rch},${h},${s},${c},${w},${fcc},${bbd},${tr},${fk},'${esc(img)}')`
    )
  }
}

console.log(
  'INSERT INTO bikes (brand, model, category, year, frame_size, stack_mm, reach_mm, head_tube_angle, seat_tube_angle, chainstay_length_mm, wheelbase_mm, front_center_mm, bb_drop_mm, trail_mm, fork_offset_mm, image_url) VALUES'
)
console.log(lines.join(',\n') + ';')
