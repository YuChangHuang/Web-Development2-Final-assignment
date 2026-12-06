<template>
  <div class="parts-editor">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2 small">
      <span><span class="pe-dot pe-dot--stock"></span> {{ t('mb.stock') }}</span>
      <span><span class="pe-dot pe-dot--modified"></span> {{ t('pe.changedByYou') }}</span>
      <span><span class="pe-dot pe-dot--own"></span> {{ t('pe.ownValue') }}</span>
      <span class="text-secondary"><span class="pe-report">R</span> {{ t('pe.usedByReport') }}</span>
    </div>

    <div v-for="part in schema" :key="part.key" class="pe-part" :class="{ 'pe-part--modified': partModified(part) }">
      <div class="pe-part__head">
        <h3 class="h6 mb-0">{{ $srv(part.label) }}</h3>
        <span v-if="partModified(part)" class="badge pe-badge--modified">{{ t('pe.modified') }} · {{ changes(part) }}</span>
        <span v-else-if="partHasStock(part)" class="badge pe-badge--stock">{{ t('mb.stock') }}</span>
        <span v-else-if="partHasValues(part)" class="badge pe-badge--own">{{ t('pe.yourParts') }}</span>
        <span v-else class="badge text-bg-light text-secondary">{{ t('pe.notFilled') }}</span>
        <div class="ms-auto d-flex gap-2 align-items-center">
          <select
            v-if="libraryFor(part.key).length"
            class="form-select form-select-sm pe-lib"
            :disabled="disabled"
            :aria-label="t('pe.chooseLib', { part: $srv(part.label) })"
            @change="useLibrary(part.key, $event)"
          >
            <option value="">{{ t('pe.swap') }}</option>
            <option v-for="(e, i) in libraryFor(part.key)" :key="i" :value="i">{{ e.model }}</option>
          </select>
          <button
            v-if="partModified(part)"
            type="button"
            class="btn btn-sm btn-outline-secondary"
            :disabled="disabled"
            @click="resetPart(part.key)"
          >
            {{ t('pe.resetStock') }}
          </button>
        </div>
      </div>

      <div class="row g-2">
        <div v-for="f in part.fields" :key="f.key" :class="f.type === 'text' ? 'col-12 col-md-6' : 'col-6 col-md-3'">
          <label class="form-label small mb-1 d-flex align-items-center gap-1" :for="id(part, f)">
            <span class="pe-dot" :class="'pe-dot--' + status(part.key, f.key)"></span>
            {{ $srv(f.label) }}<template v-if="f.unit"> ({{ f.unit }})</template>
            <span v-if="f.used_by_report" class="pe-report" :title="t('pe.usedTitle')">R</span>
            <span v-if="isUnverified(part.key, f.key)" class="pe-unverified" :title="t('pe.unverifiedTitle')">{{ t('pe.unverified') }}</span>
            <span
              v-if="isEstimated(part.key, f.key)"
              class="pe-estimated"
              :title="t('pe.estimateTitle')"
            >{{ t('pe.estimate') }}</span>
          </label>
          <select
            v-if="f.type === 'select'"
            :id="id(part, f)"
            class="form-select form-select-sm"
            :value="value(part.key, f.key) ?? ''"
            :disabled="disabled"
            @change="set(part.key, f.key, $event.target.value)"
          >
            <option value="">{{ t('fb.answer.unsure') }}</option>
            <option v-for="(label, k) in f.options" :key="k" :value="k">{{ $srv(label) }}</option>
          </select>
          <input
            v-else
            :id="id(part, f)"
            class="form-control form-control-sm"
            :type="f.type === 'number' ? 'number' : 'text'"
            :min="f.min"
            :max="f.max"
            :step="f.step"
            :value="value(part.key, f.key) ?? ''"
            :placeholder="f.type === 'number' ? '—' : t('pe.brandModel')"
            :disabled="disabled"
            @change="set(part.key, f.key, $event.target.value)"
          />
          <div v-if="status(part.key, f.key) === 'modified'" class="form-text pe-was">
            {{ t('pe.stockIs', { v: fmt(stockOf(part.key, f.key), f) }) }}
            <button type="button" class="btn btn-link btn-sm p-0 align-baseline" :disabled="disabled" @click="resetField(part.key, f.key)">
              {{ t('pe.reset') }}
            </button>
          </div>
          <div v-else-if="optionHint(part.key, f.key)" class="form-text">{{ optionHint(part.key, f.key) }}</div>
          <div v-else-if="f.hint && f.type === 'number'" class="form-text">{{ $srv(f.hint) }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { serverText } from '@/i18n/serverText'
import { ref } from 'vue'

const { t } = useI18n()

/**
 * Every part of the bike, filled with the stock build and editable field by field. Only what the rider
 * changes is stored (v-model = overrides), so "reset" just removes it and the stock value shows again.
 */
const props = defineProps({
  schema: { type: Array, default: () => [] }, // parts_schema from GET /api/bike-builds
  stock: { type: Object, default: () => ({}) }, // { stem: { length_mm: 100, ... }, ... }
  unverified: { type: Array, default: () => [] }, // ['stem.angle_deg', ...]
  estimated: { type: Array, default: () => [] }, // ['stem.length_mm', ...]: not published, typical value for the size
  library: { type: Array, default: () => [] },
  disabled: { type: Boolean, default: false },
})
const overrides = defineModel({ type: Object, required: true })
const libChoice = ref({})

const id = (part, f) => `pe-${part.key}-${f.key}`
const has = (p, f) => Object.prototype.hasOwnProperty.call(overrides.value?.[p] || {}, f)
const stockOf = (p, f) => props.stock?.[p]?.[f] ?? null
const value = (p, f) => (has(p, f) ? overrides.value[p][f] : stockOf(p, f))
const same = (a, b) => (a === null || b === null ? a === b : Number.isFinite(+a) && Number.isFinite(+b) && a !== '' && b !== '' ? Math.abs(a - b) < 0.01 : String(a) === String(b))

function status(p, f) {
  const s = stockOf(p, f)
  if (has(p, f)) {
    const o = overrides.value[p][f]
    if (s !== null && !same(o, s)) return 'modified'
    if (s === null && o !== null) return 'own'
  }
  return value(p, f) !== null ? 'stock' : 'empty'
}
// Saddle height and setback are how the rider set the saddle up, not a different part.
const changes = (part) => part.fields.filter((f) => !f.position && ['modified', 'own'].includes(status(part.key, f.key))).length
const partModified = (part) => changes(part) > 0
const partHasStock = (part) => part.fields.some((f) => stockOf(part.key, f.key) !== null)
const partHasValues = (part) => part.fields.some((f) => !f.position && value(part.key, f.key) !== null)
const isUnverified = (p, f) => props.unverified.includes(`${p}.${f}`)
// Only while the rider still has the stock value: once they type their own, it is theirs.
const isEstimated = (p, f) => props.estimated.includes(`${p}.${f}`) && status(p, f) === 'stock'

/** Changes one field on a copy of the overrides (several changes can share one copy). */
function apply(next, p, f, raw) {
  const def = props.schema.find((x) => x.key === p)?.fields.find((x) => x.key === f)
  let v = raw === '' || raw === undefined ? null : raw
  if (v !== null && def?.type === 'number') v = Number(v)
  if (v !== null && def?.type === 'text') v = String(v).trim() || null
  const part = { ...(next[p] || {}) }
  if (same(v, stockOf(p, f))) delete part[f] // typed the stock value back in: it is stock again
  else part[f] = v
  if (Object.keys(part).length) next[p] = part
  else delete next[p]
  return next
}
function set(p, f, raw) {
  overrides.value = apply({ ...overrides.value }, p, f, raw)
}
function resetField(p, f) {
  set(p, f, stockOf(p, f) ?? '')
}
function resetPart(p) {
  const next = { ...overrides.value }
  const keep = {}
  for (const f of props.schema.find((x) => x.key === p)?.fields || []) {
    if (f.position && has(p, f.key)) keep[f.key] = overrides.value[p][f.key]
  }
  if (Object.keys(keep).length) next[p] = keep
  else delete next[p]
  overrides.value = next
}

const libraryFor = (p) => props.library.filter((e) => e.part === p)
function useLibrary(p, ev) {
  const e = libraryFor(p)[Number(ev.target.value)]
  ev.target.value = ''
  if (!e) return
  libChoice.value = { ...libChoice.value, [p]: e }
  // A new part: its published numbers replace the old part's, the rest is left for the rider to fill in.
  const next = apply({ ...overrides.value }, p, 'model', e.model)
  for (const f of props.schema.find((x) => x.key === p)?.fields || []) {
    if (f.key !== 'model' && f.key !== 'height_mm' && f.key !== 'setback_mm') apply(next, p, f.key, e.fixed[f.key] ?? '')
  }
  overrides.value = next
}
function optionHint(p, f) {
  const e = libChoice.value[p]
  const opts = e?.options?.[f]
  return opts && value(p, 'model') === e.model ? t('pe.madeIn', { list: opts.join(', ') }) : ''
}

function fmt(v, f) {
  if (v === null || v === undefined) return t('pe.notListed')
  if (f.type === 'select') return serverText(f.options?.[v] ?? v)
  return f.unit ? `${v} ${f.unit}` : String(v)
}
</script>

<style scoped>
.pe-part {
  border: 1px solid rgba(0, 0, 0, 0.12);
  border-left: 3px solid #9aa0a6;
  padding: 0.6rem 0.75rem 0.75rem;
  margin-bottom: 0.6rem;
  background: #fff;
}
.pe-part--modified {
  border-left-color: #d9480f;
}
.pe-part__head {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}
.pe-lib {
  width: auto;
  max-width: 14rem;
}
.pe-dot {
  display: inline-block;
  width: 0.55rem;
  height: 0.55rem;
  border-radius: 50%;
  background: #dee2e6;
  flex: none;
}
.pe-dot--stock {
  background: #6c757d;
}
.pe-dot--modified {
  background: #d9480f;
}
.pe-dot--own {
  background: #1971c2;
}
.pe-badge--stock {
  background: #e9ecef;
  color: #343a40;
}
.pe-badge--modified {
  background: #d9480f;
  color: #fff;
}
.pe-badge--own {
  background: #1971c2;
  color: #fff;
}
.pe-report {
  font: 600 0.6rem/1 monospace;
  border: 1px solid currentColor;
  border-radius: 2px;
  padding: 1px 3px;
  color: #495057;
}
.pe-estimated {
  font-size: 0.65rem;
  color: #6f42c1;
  border: 1px solid currentColor;
  border-radius: 3px;
  padding: 0 3px;
  white-space: nowrap;
}
.pe-unverified {
  font-size: 0.65rem;
  color: #b35c00;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.pe-was {
  color: #d9480f;
}
</style>
