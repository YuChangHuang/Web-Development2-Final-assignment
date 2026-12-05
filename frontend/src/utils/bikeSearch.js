import api from '@/api/client'

let cache = null

/** Every model with its sizes (GET /api/bikes/lookup), fetched once per visit. */
export function loadLookup() {
  if (!cache) {
    cache = api
      .get('/api/bikes/lookup')
      .then(({ data }) => (Array.isArray(data.data) ? data.data : []))
      .catch((e) => {
        cache = null
        throw e
      })
  }
  return cache
}

/** Names riders type for the brands in the catalogue (Chinese names, common spellings). */
const BRAND_ALIASES = {
  specialized: ['闪电', 'spesh', 'spec'],
  trek: ['崔克'],
  giant: ['捷安特'],
  merida: ['美利达'],
  cannondale: ['佳能戴尔', 'cdale'],
  canyon: ['坎贡'],
  pinarello: ['皮纳瑞罗', '皮娜'],
  colnago: ['梅花'],
  bianchi: ['比安奇'],
  cervelo: ['赛沃', 'cervélo'],
  scott: ['斯科特'],
  bmc: [],
  orbea: ['奥贝亚'],
  wilier: ['威廉'],
  factor: [],
  ridley: [],
  'van rysel': ['vanrysel', '迪卡侬', 'decathlon'],
}

export function fold(s) {
  return String(s ?? '')
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
}

export function yearsLabel(m) {
  if (!m || m.year == null) return ''
  return m.year_to && m.year_to !== m.year ? `${m.year}–${m.year_to}` : String(m.year)
}

function yearMatch(m, y) {
  if (m.year == null) return false
  const to = m.year_to ?? m.year
  return y >= m.year && y <= to
}

/**
 * Type-to-search over brand, model, model year and type ("sl8", "tarmac 2021", "闪电 aethos",
 * "gravel canyon"). Every word must match. Results come back grouped by brand, best first.
 * @returns {{brand: string, models: object[]}[]}
 */
export function searchModels(models, query, limit = 40) {
  const words = fold(query).split(/[\s,/]+/).filter(Boolean)
  const scored = []
  for (const m of models) {
    const brand = fold(m.brand)
    const model = fold(m.model)
    const aliases = (BRAND_ALIASES[brand] ?? []).map(fold)
    const hay = `${brand} ${model} ${fold(m.category)} ${aliases.join(' ')}`
    const compact = hay.replace(/[\s-]+/g, '')
    let score = 0
    let ok = true
    for (const w of words) {
      if (/^(19|20)\d\d$/.test(w)) {
        if (yearMatch(m, Number(w))) score += 3
        else ok = false
      } else if (/^'?\d\d$/.test(w) && yearMatch(m, 2000 + Number(w.replace("'", '')))) {
        score += 2
      } else if (brand.startsWith(w) || aliases.some((a) => a.startsWith(w))) {
        score += 4
      } else if (model.split(/[\s-]+/).some((p) => p.startsWith(w))) {
        score += 5
      } else if (hay.includes(w) || compact.includes(w)) {
        score += 1
      } else {
        ok = false
      }
      if (!ok) break
    }
    if (!ok) continue
    // Newer generations first within a match of the same strength.
    scored.push({ m, score: score * 10000 + (m.year_to ?? m.year ?? 0) })
  }
  scored.sort((a, b) => b.score - a.score || a.m.model.localeCompare(b.m.model))
  const groups = new Map()
  for (const { m } of scored.slice(0, limit)) {
    if (!groups.has(m.brand)) groups.set(m.brand, [])
    groups.get(m.brand).push(m)
  }
  return [...groups].map(([brand, list]) => ({ brand, models: list }))
}
