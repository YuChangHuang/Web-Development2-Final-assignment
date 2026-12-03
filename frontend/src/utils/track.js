// First-party, cookie-free event counting for the conversion funnel (see app/src/Controllers/Api/EventsApiController.php).
// Sends only an event name, the page path and a few whitelisted fields: no cookies, no IDs, no IP stored.

const BASE = import.meta.env.VITE_API_BASE || ''

/**
 * @param {string} name e.g. 'page_view', 'measurements_entered', 'fit_result', 'shop_click', 'checkout_start'
 * @param {Record<string, string|number>} [props]
 */
export function track(name, props = {}) {
  try {
    if (navigator.doNotTrack === '1' || navigator.webdriver) return
    const body = JSON.stringify({ name, path: window.location.pathname, ...props })
    const url = `${BASE}/api/events`
    if (navigator.sendBeacon && navigator.sendBeacon(url, new Blob([body], { type: 'application/json' }))) return
    fetch(url, { method: 'POST', body, headers: { 'Content-Type': 'application/json' }, keepalive: true }).catch(() => {})
  } catch {
    /* counting must never break the page */
  }
}
