// The PHP API answers in English (fit reasons, tips, report text, error messages).
// locales/en/srv.json lists those sentences (generated from app/src by scripts/gen-server-text.py),
// so here we find the matching message and show it in the visitor's language.
// {0}, {1}… stand for the numbers or words the server fills in. Unknown text is shown as it came.
import { i18n } from '@/i18n'
import en from './locales/en/srv.json'
import extra from './locales/en/srvx.json'

const exact = new Map()
const patterns = []
for (const [key, text] of Object.entries(en)) {
  if (/\{\d+\}/.test(text)) {
    const src = text
      .split(/(\{\d+\})/)
      .map((part) => (/^\{\d+\}$/.test(part) ? '(.+?)' : part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')))
      .join('')
    patterns.push({ key, re: new RegExp(`^${src}$`) })
  } else {
    exact.set(text.trim(), key)
  }
}
// Hand-written patterns for sentences the server builds from pieces (BikeSetupAudit), and the single
// words it drops into them ('Raise', 'far away'). Keys under srvx.w are the English words themselves.
const words = new Set(Object.keys(extra.w))
for (const [key, text] of Object.entries(extra)) {
  if (typeof text !== 'string') continue
  const src = text
    .split(/(\{\d+\})/)
    .map((part) => (/^\{\d+\}$/.test(part) ? '(.+?)' : part.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')))
    .join('')
  patterns.push({ key: `x.${key}`, re: new RegExp(`^${src}$`), joiner: key === 'and' })
}
// Longest first, so a more specific sentence wins over a shorter one.
patterns.sort((a, b) => b.re.source.length - a.re.source.length)

function msg(key, args) {
  const t = i18n.global.t
  return key.startsWith('x.') ? t(`srvx.${key.slice(2)}`, args) : t(`srv.${key}`, args)
}

// Returns the translation, or null when the text is not known.
function translate(text, depth = 0) {
  const s = text.trim()
  if (exact.has(s)) return i18n.global.t(`srv.${exact.get(s)}`)
  if (words.has(s)) {
    // Keys with spaces are read from the message object, not through a key path.
    const w = i18n.global.tm('srvx.w')?.[s]
    return w ? i18n.global.rt(w) : s
  }
  if (depth > 4) return null
  // Two known sentences glued together ("… spacers). Not a reason to replace a frame that works.").
  const sentences = s.split(/(?<=[.!?)])\s+(?=[A-Z0-9])/)
  if (sentences.length > 1) {
    const done = sentences.map((x) => translate(x, depth + 1))
    if (done.every((x) => x !== null)) return done.join(i18n.global.locale.value.match(/^(zh|ja)$/) ? '' : ' ')
  }
  for (const p of patterns) {
    const m = p.re.exec(s)
    if (!m) continue
    const parts = m.slice(1).map((v) => translate(v, depth + 1))
    // "A and B" only when both halves are known, so unknown English is never cut up.
    if (p.joiner && parts.some((v) => v === null)) continue
    return msg(p.key, parts.map((v, i) => v ?? m[i + 1]))
  }
  return null
}

export function serverText(text) {
  if (typeof text !== 'string' || !text || i18n.global.locale.value === 'en') return text
  return translate(text) ?? text
}
