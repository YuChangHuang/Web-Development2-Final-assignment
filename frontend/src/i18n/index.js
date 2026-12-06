// Site languages. English is bundled with the app; every other language is loaded the first time it is chosen.
// The choice is kept in localStorage ('rl-lang'). First visit: ?lang=xx in the URL, else the browser's languages, else English.
// Bike names, sizes and geometry numbers are data and are never translated.
import { createI18n } from 'vue-i18n'

export const LOCALES = [
  { code: 'en', label: 'English', short: 'EN' },
  { code: 'zh', label: '中文', short: '中文' },
  { code: 'es', label: 'Español', short: 'ES' },
  { code: 'de', label: 'Deutsch', short: 'DE' },
  { code: 'fr', label: 'Français', short: 'FR' },
  { code: 'nl', label: 'Nederlands', short: 'NL' },
  { code: 'it', label: 'Italiano', short: 'IT' },
  { code: 'ja', label: '日本語', short: '日本語' },
]
const CODES = LOCALES.map((l) => l.code)
const STORAGE_KEY = 'rl-lang'
// Tags used for <html lang> and number/date formatting.
const HTML_LANG = { en: 'en', zh: 'zh-Hans', es: 'es', de: 'de', fr: 'fr', nl: 'nl', it: 'it', ja: 'ja' }

function merge(files) {
  const out = {}
  for (const [path, mod] of Object.entries(files)) {
    const ns = path.split('/').pop().replace(/\.json$/, '')
    out[ns] = mod.default ?? mod
  }
  return out
}

const en = merge(import.meta.glob('./locales/en/*.json', { eager: true }))
const lazy = import.meta.glob(['./locales/*/*.json', '!./locales/en/*.json'])

function normalise(tag) {
  const code = String(tag || '').toLowerCase().split(/[-_]/)[0]
  return CODES.includes(code) ? code : null
}

export function detectLocale() {
  try {
    const fromUrl = normalise(new URLSearchParams(window.location.search).get('lang'))
    if (fromUrl) return fromUrl
    const saved = normalise(localStorage.getItem(STORAGE_KEY))
    if (saved) return saved
  } catch {
    /* private mode: fall through */
  }
  for (const tag of navigator.languages || [navigator.language]) {
    const code = normalise(tag)
    if (code) return code
  }
  return 'en'
}

export const i18n = createI18n({
  legacy: false,
  globalInjection: true,
  locale: 'en',
  fallbackLocale: 'en',
  messages: { en },
  missingWarn: false,
  fallbackWarn: false,
})

const loaded = new Set(['en'])

async function load(code) {
  if (loaded.has(code)) return
  const entries = Object.entries(lazy).filter(([p]) => p.startsWith(`./locales/${code}/`))
  const mods = await Promise.all(entries.map(([p, fn]) => fn().then((m) => [p, m])))
  i18n.global.setLocaleMessage(code, merge(Object.fromEntries(mods)))
  loaded.add(code)
}

const listeners = new Set()
/** Run fn(code) after every language change (used to re-set page titles). */
export function onLocaleChange(fn) {
  listeners.add(fn)
  return () => listeners.delete(fn)
}

export async function setLocale(code, { remember = true } = {}) {
  const next = normalise(code) || 'en'
  await load(next)
  i18n.global.locale.value = next
  document.documentElement.setAttribute('lang', HTML_LANG[next])
  if (remember) {
    try {
      localStorage.setItem(STORAGE_KEY, next)
    } catch {
      /* ignore */
    }
  }
  listeners.forEach((fn) => fn(next))
}

export function currentLocale() {
  return i18n.global.locale.value
}

/** BCP 47 tag of the current language, for Intl number and date formatting. */
export function localeTag() {
  return HTML_LANG[i18n.global.locale.value] || 'en'
}

/** Translate outside components (stores, utils, router). */
export const t = (...args) => i18n.global.t(...args)
export const te = (key) => i18n.global.te(key)

/** A message that is a JSON array, as plain strings (e.g. ticker words, table rows). */
export function tl(key) {
  const list = i18n.global.tm(key)
  return Array.isArray(list) ? list.map((m) => i18n.global.rt(m)) : []
}
