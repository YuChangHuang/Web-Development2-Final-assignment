// The PHP API answers in English (fit reasons, tips, report text, error messages).
// locales/en/srv.json lists those sentences (generated from app/src by scripts/gen-server-text.py),
// so here we find the matching message and show it in the visitor's language.
// {0}, {1}… stand for the numbers or words the server fills in. Unknown text is shown as it came.
import { i18n } from '@/i18n'
import en from './locales/en/srv.json'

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
// Longest first, so a more specific sentence wins over a shorter one.
patterns.sort((a, b) => b.re.source.length - a.re.source.length)

export function serverText(text) {
  if (typeof text !== 'string' || !text || i18n.global.locale.value === 'en') return text
  const t = i18n.global.t
  const key = exact.get(text.trim())
  if (key) return t(`srv.${key}`)
  for (const p of patterns) {
    const m = p.re.exec(text)
    if (m) {
      const args = m.slice(1).map((v) => (exact.has(v) ? t(`srv.${exact.get(v)}`) : v))
      return t(`srv.${p.key}`, args)
    }
  }
  return text
}
