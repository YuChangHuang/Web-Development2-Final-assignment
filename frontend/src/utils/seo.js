// Page title, description, canonical link and robots tag for each page.
// The server already puts them in the HTML (app/src/Controllers/SeoController.php); this keeps them right while
// people move around the app.

import { currentLocale, localeTag, t } from '@/i18n'

const HREFLANG = [
  ['en', 'en'],
  ['zh', 'zh-Hans'],
  ['es', 'es'],
  ['de', 'de'],
  ['fr', 'fr'],
  ['nl', 'nl'],
  ['it', 'it'],
  ['ja', 'ja'],
]
const OG_LOCALE = {
  en: 'en_US', zh: 'zh_CN', es: 'es_ES', de: 'de_DE', fr: 'fr_FR', nl: 'nl_NL', it: 'it_IT', ja: 'ja_JP',
}

const SITE_NAME = 'Ride Lab'
export const DEFAULT_DESCRIPTION =
  'Find the bike size that fits you. Enter your height and inseam and see the best size of popular road, gravel and mountain bikes, using real manufacturer geometry. Free.'

function metaTag(attr, key) {
  let el = document.head.querySelector(`meta[${attr}="${key}"]`)
  if (!el) {
    el = document.createElement('meta')
    el.setAttribute(attr, key)
    document.head.appendChild(el)
  }
  return el
}

function linkTag(rel) {
  let el = document.head.querySelector(`link[rel="${rel}"]`)
  if (!el) {
    el = document.createElement('link')
    el.setAttribute('rel', rel)
    document.head.appendChild(el)
  }
  return el
}

/**
 * @param {{ title?: string, description?: string, path?: string, noindex?: boolean }} meta
 */
export function setPageMeta({ title, description, path, noindex } = {}) {
  const fullTitle = title ? `${title} | ${SITE_NAME}` : `${SITE_NAME}: ${t('meta.defaultTitle')}`
  document.title = fullTitle
  const desc = description || t('meta.defaultDescription')
  metaTag('name', 'description').setAttribute('content', desc)
  metaTag('property', 'og:title').setAttribute('content', fullTitle)
  metaTag('property', 'og:description').setAttribute('content', desc)
  metaTag('property', 'og:type').setAttribute('content', 'website')
  if (!document.head.querySelector('meta[property="og:image"]')) {
    metaTag('property', 'og:image').setAttribute('content', window.location.origin + '/og-image.jpg')
  }
  metaTag('name', 'robots').setAttribute('content', noindex ? 'noindex, nofollow' : 'index, follow')
  const url = window.location.origin + (path ?? window.location.pathname)
  linkTag('canonical').setAttribute('href', url)
  metaTag('property', 'og:url').setAttribute('content', url)
  const code = currentLocale()
  metaTag('property', 'og:locale').setAttribute('content', OG_LOCALE[code] || 'en_US')
  document.querySelectorAll('meta[data-rl-ogloc]').forEach((el) => el.remove())
  for (const [locCode, og] of Object.entries(OG_LOCALE)) {
    if (locCode === code) continue
    const el = document.createElement('meta')
    el.setAttribute('property', 'og:locale:alternate')
    el.setAttribute('content', og)
    el.dataset.rlOgloc = '1'
    document.head.appendChild(el)
  }
  document.querySelectorAll('link[data-rl-alt]').forEach((el) => el.remove())
  for (const [locCode, lang] of HREFLANG) {
    const href = locCode === 'en' ? url : url + (url.includes('?') ? '&' : '?') + 'lang=' + locCode
    const el = document.createElement('link')
    el.rel = 'alternate'
    el.hreflang = lang
    el.href = href
    el.dataset.rlAlt = '1'
    document.head.appendChild(el)
  }
  const xdefault = document.createElement('link')
  xdefault.rel = 'alternate'
  xdefault.hreflang = 'x-default'
  xdefault.href = url
  xdefault.dataset.rlAlt = '1'
  document.head.appendChild(xdefault)
  document.documentElement.lang = localeTag()
}

/** Lower-case words joined by dashes, for readable URLs. */
export function slugify(text) {
  return String(text ?? '')
    .normalize('NFKD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9.]+/g, '-')
    .replace(/\.(?![0-9])|(?<![0-9])\./g, '-')
    .replace(/-+/g, '-')
    .replace(/^-|-$/g, '')
}

/** Readable link to a catalogue bike: /bikes/12-specialized-tarmac-sl8-56 (only the number is used to load it). */
export function bikePath(bike) {
  if (!bike?.id) return '/bikes'
  const slug = slugify([bike.brand, bike.model, bike.frame_size].filter(Boolean).join(' '))
  return slug ? `/bikes/${bike.id}-${slug}` : `/bikes/${bike.id}`
}
