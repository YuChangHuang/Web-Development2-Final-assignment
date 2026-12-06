<template>
  <section v-if="loaded" id="versions" class="bv">
    <span class="rl-eyebrow">Versions & stock parts</span>
    <h2 class="bv__title">Which {{ modelName }} did you buy?</h2>

    <p v-if="!builds.length" class="bv__empty">
      We have not collected the versions of this frame yet. Every version shares the geometry above; only the parts change.
    </p>

    <template v-else>
      <p class="bv__lede">
        {{ builds.length }} {{ builds.length === 1 ? 'version' : 'versions' }} of this frame. They share the geometry above;
        the parts differ. Pick one to see what it comes with in size {{ frameSize }}.
      </p>

      <div v-if="years.length > 1" class="bv__years" role="group" aria-label="Model year">
        <button
          v-for="y in years"
          :key="y"
          type="button"
          class="bv__year"
          :class="{ 'is-on': y === year }"
          :aria-pressed="y === year"
          @click="pickYear(y)"
        >
          {{ y }}
        </button>
      </div>

      <div class="bv__layout">
        <ul class="bv__list" role="listbox" :aria-label="`Versions, ${year}`">
          <li v-for="b in yearBuilds" :key="b.build_key">
            <button
              type="button"
              role="option"
              class="bv__item"
              :class="{ 'is-on': b.build_key === selectedKey }"
              :aria-selected="b.build_key === selectedKey"
              @click="selectedKey = b.build_key"
            >
              <span class="bv__tier">{{ tierOf(b) }}</span>
              <span class="bv__name">{{ b.build_name }}</span>
              <span class="bv__group">{{ groupsetOf(b) }}</span>
            </button>
          </li>
        </ul>

        <div v-if="selected" class="bv__sheet">
          <figure v-if="sheetPhoto" class="bv__photo">
            <img :src="sheetPhoto" :alt="selected.build_name" width="1200" height="750" loading="lazy" decoding="async" />
            <figcaption v-if="!selected.image_url">Photo of the frame; no photo of this version yet.</figcaption>
          </figure>
          <header class="bv__sheethead">
            <div>
              <span class="bv__sheetyear">{{ yearLabel(selected) }} · size {{ frameSize }}</span>
              <h3 class="bv__sheetname">{{ selected.build_name }}</h3>
            </div>
          </header>

          <p v-if="!sizeParts" class="bv__empty">
            This version is not listed in size {{ frameSize }}. Sizes it comes in: {{ Object.keys(selected.sizes).join(', ') }}.
          </p>
          <template v-else>
            <div v-for="grp in sheet" :key="grp.title" class="bv__grp">
              <h4 class="bv__grptitle">{{ grp.title }}</h4>
              <dl class="bv__rows">
                <div v-for="r in grp.rows" :key="r.label" class="bv__row" :class="{ 'is-key': r.key }">
                  <dt>{{ r.label }}</dt>
                  <dd>
                    <span v-if="r.value !== null">{{ r.value }}</span>
                    <span v-else class="bv__dash" title="Not published by the brand">—</span>
                    <span v-if="r.estimated" class="bv__est" title="The brand does not publish this per size: a typical value for this size, check it on your bike">estimate · check</span>
                  </dd>
                </div>
              </dl>
            </div>
            <p class="bv__foot">
              <template v-if="selected.unverified?.length">Not confirmed by the brand page: {{ selected.unverified.join(', ') }}. </template>
              <template v-if="safeUrl">
                Parts from <a :href="safeUrl" target="_blank" rel="noopener nofollow">{{ host }}</a><template v-if="selected.checked_on">, checked {{ selected.checked_on }}</template>.
              </template>
              A dash means the brand does not list it.
              <router-link to="/my-bikes">Own this bike? Add it to My bikes</router-link> to change any part and check your fit.
            </p>
          </template>
        </div>
      </div>
    </template>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import api from '@/api/client'

/**
 * The versions (stock builds) sold on one frame, e.g. Tarmac SL8 Comp / Expert / Pro / S-Works,
 * and the parts each one comes with in the size the reader has picked.
 */
const props = defineProps({
  bikeId: { type: Number, required: true },
  modelKey: { type: String, required: true }, // brand|model|year: reload only when the frame changes
  modelName: { type: String, default: '' },
  frameSize: { type: String, default: '' },
  /** The model photo, shown when a version has no photo of its own. */
  fallbackImage: { type: String, default: '' },
})
/** `select`: the version on show ({ build_key, build_name, image_url }), or null, so the page can swap its main photo. */
const emit = defineEmits(['select'])

const loaded = ref(false)
const builds = ref([])
const schema = ref([])
const year = ref(null)
const selectedKey = ref(null)

async function load() {
  loaded.value = false
  try {
    const { data } = await api.get(`/api/bikes/${props.bikeId}/builds`)
    builds.value = data.builds || []
    schema.value = data.parts_schema || []
  } catch {
    builds.value = []
  }
  year.value = years.value[0] ?? null
  pickYear(year.value)
  loaded.value = true
}
watch(() => props.modelKey, load, { immediate: true })

const years = computed(() => {
  const s = new Set()
  for (const b of builds.value) s.add(Number(b.year))
  return [...s].sort((a, b) => b - a)
})
const RANK = (b) => {
  const n = b.build_name.toLowerCase()
  if (/s-works|sl team|team issue|ltd|pro team|dura-ace|super record|red\b/.test(n)) return 4
  if (/\bpro\b|ultegra|force|chorus/.test(n)) return 3
  if (/expert|advanced\s*1|rival/.test(n)) return 2
  return 1
}
const yearBuilds = computed(() =>
  builds.value.filter((b) => Number(b.year) === year.value).sort((a, b) => RANK(a) - RANK(b) || a.build_name.localeCompare(b.build_name)),
)
function pickYear(y) {
  year.value = y
  const list = builds.value.filter((b) => Number(b.year) === y)
  if (!list.find((b) => b.build_key === selectedKey.value)) selectedKey.value = yearBuilds.value[0]?.build_key ?? null
}
const selected = computed(() => builds.value.find((b) => b.build_key === selectedKey.value) ?? null)
const sheetPhoto = computed(() => selected.value?.image_url || props.fallbackImage || '')
watch(selected, (b) => emit('select', b ? { build_key: b.build_key, build_name: b.build_name, image_url: b.image_url || null } : null), { immediate: true })
const sizeParts = computed(() => selected.value?.sizes?.[props.frameSize] ?? null)

function anySize(b) {
  return b.sizes[props.frameSize] ?? Object.values(b.sizes)[0]
}
function tierOf(b) {
  const n = b.build_name
  const m = n.match(/\b(S-Works|SL Team|Team|Pro|Expert|Comp|Sport|Elite|Base|Advanced Pro \d|Advanced \d|SL \d|LTD)\b/i)
  return m ? m[1] : (yearLabel(b))
}
function groupsetOf(b) {
  return anySize(b)?.parts?.groupset?.model || ''
}
function yearLabel(b) {
  return b.year_to && Number(b.year_to) !== Number(b.year) ? `${b.year}–${b.year_to}` : String(b.year)
}

// What each group of the sheet shows. Key rows are the fit-relevant numbers (highlighted).
const SHEET = [
  { title: 'Cockpit', rows: [
    ['stem', 'length_mm', 'Stem length', true], ['stem', 'angle_deg', 'Stem angle'], ['stem', 'model', 'Stem'],
    ['handlebar', 'width_mm', 'Bar width', true], ['handlebar', 'reach_mm', 'Bar reach'], ['handlebar', 'drop_mm', 'Bar drop'],
    ['handlebar', 'model', 'Handlebar'], ['spacers', 'height_mm', 'Spacers'],
  ] },
  { title: 'Drivetrain', rows: [
    ['groupset', 'model', 'Groupset'], ['crankset', 'length_mm', 'Crank length', true], ['crankset', 'chainrings', 'Chainrings'],
    ['groupset', 'cassette', 'Cassette'], ['crankset', 'model', 'Crankset'],
  ] },
  { title: 'Contact points', rows: [
    ['saddle', 'model', 'Saddle'], ['saddle', 'width_mm', 'Saddle width'], ['seatpost', 'model', 'Seatpost'], ['seatpost', 'offset_mm', 'Seatpost offset'],
  ] },
  { title: 'Wheels & tyres', rows: [
    ['wheels', 'model', 'Wheels'], ['wheels', 'internal_width_mm', 'Rim inner width'], ['tyres', 'model', 'Tyres'], ['tyres', 'width_mm', 'Tyre width', true],
  ] },
]
function unitOf(part, field) {
  return schema.value.find((p) => p.key === part)?.fields?.find((f) => f.key === field)?.unit ?? ''
}
const sheet = computed(() => {
  const s = sizeParts.value
  if (!s) return []
  const est = new Set(s.estimated || [])
  return SHEET.map((g) => ({
    title: g.title,
    rows: g.rows
      .map(([part, field, label, key]) => {
        const v = s.parts?.[part]?.[field]
        const has = v !== undefined && v !== null && v !== ''
        const unit = unitOf(part, field)
        return {
          label,
          key: !!key,
          value: has ? `${v}${unit && typeof v === 'number' ? (unit === '°' ? '°' : ' ' + unit) : ''}` : null,
          estimated: est.has(`${part}.${field}`),
        }
      })
      // Keep the key numbers even when empty (a dash says it is not published); drop other empty rows.
      .filter((r) => r.value !== null || r.key),
  })).filter((g) => g.rows.length)
})

const safeUrl = computed(() => {
  const u = selected.value?.source_url
  return u && /^https?:\/\//.test(u) ? u : null
})
const host = computed(() => {
  try {
    return new URL(safeUrl.value).hostname.replace(/^www\./, '')
  } catch {
    return ''
  }
})
</script>

<style scoped>
.bv {
  margin-top: clamp(48px, 6vw, 80px);
}
.bv__title {
  margin: 8px 0 12px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(30px, 3.6vw, 44px);
  line-height: 0.95;
}
.bv__lede,
.bv__empty {
  color: var(--rl-muted);
  max-width: 64ch;
  margin-bottom: 18px;
}
.bv__years {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 16px;
}
.bv__year {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  font-size: 20px;
  padding: 4px 14px;
  border: 1px solid var(--rl-line);
  background: var(--rl-paper);
  color: var(--rl-ink);
}
.bv__year.is-on {
  background: var(--rl-ink);
  color: var(--rl-accent);
  border-color: var(--rl-ink);
}
.bv__layout {
  display: grid;
  grid-template-columns: minmax(0, 4fr) minmax(0, 8fr);
  gap: 24px;
  align-items: start;
}
.bv__list {
  list-style: none;
  margin: 0;
  padding: 0;
  border-top: 2px solid var(--rl-ink);
}
.bv__item {
  width: 100%;
  text-align: left;
  display: grid;
  grid-template-columns: auto 1fr;
  column-gap: 12px;
  row-gap: 2px;
  padding: 12px 12px 12px 10px;
  border: 0;
  border-bottom: 1px solid var(--rl-line);
  border-left: 4px solid transparent;
  background: var(--rl-paper);
  color: var(--rl-ink);
}
.bv__item:hover {
  background: var(--rl-mist);
}
.bv__item.is-on {
  background: var(--rl-mist);
  border-left-color: var(--rl-accent);
}
.bv__tier {
  grid-row: span 2;
  align-self: center;
  min-width: 72px;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  background: var(--rl-ink);
  color: var(--rl-accent);
  padding: 3px 6px;
  text-align: center;
}
.bv__name {
  font-weight: 600;
  line-height: 1.25;
}
.bv__group {
  font-size: 13px;
  color: var(--rl-muted);
}
.bv__sheet {
  background: var(--rl-ink);
  color: var(--rl-on-dark);
  padding: 20px 22px 18px;
}
.bv__photo {
  margin: -20px -22px 16px;
  background: #fff;
  aspect-ratio: 8 / 5;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  position: relative;
}
.bv__photo img {
  width: 100%;
  height: 100%;
  /* Version photos are 1200 px wide: never draw them wider than 600 CSS px, so 2x screens stay sharp. */
  max-width: 600px;
  object-fit: contain;
}
.bv__photo figcaption {
  position: absolute;
  left: 10px;
  bottom: 8px;
  font-size: 11px;
  color: #6b6f68;
}
.bv__sheetyear {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-accent);
}
.bv__sheetname {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(22px, 2.4vw, 30px);
  line-height: 1;
  margin: 6px 0 14px;
}
.bv__sheet .bv__empty {
  color: var(--rl-on-dark-muted);
}
.bv__grp + .bv__grp {
  margin-top: 14px;
}
.bv__grptitle {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-on-dark-muted);
  border-bottom: 1px solid var(--rl-line-dark);
  padding-bottom: 6px;
  margin: 0 0 4px;
}
.bv__rows {
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  column-gap: 24px;
}
.bv__row {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  padding: 7px 0;
  border-bottom: 1px solid var(--rl-line-dark);
}
.bv__row dt {
  font-weight: 400;
  color: var(--rl-on-dark-muted);
  white-space: nowrap;
}
.bv__row dd {
  margin: 0;
  text-align: right;
  overflow-wrap: anywhere;
}
.bv__row.is-key dd {
  font-family: var(--rl-font-mono);
  font-weight: 700;
  color: var(--rl-accent);
}
.bv__dash {
  color: var(--rl-on-dark-muted);
}
.bv__est {
  display: inline-block;
  margin-left: 6px;
  font-family: var(--rl-font-mono);
  font-size: 10px;
  font-weight: 400;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  border: 1px dashed var(--rl-accent);
  color: var(--rl-accent);
  padding: 0 4px;
}
.bv__foot {
  margin: 14px 0 0;
  font-size: 13px;
  color: var(--rl-on-dark-muted);
}
.bv__foot a {
  color: var(--rl-on-dark);
}
@media (max-width: 991.98px) {
  .bv__layout {
    grid-template-columns: 1fr;
  }
  .bv__list {
    display: flex;
    overflow-x: auto;
    border-top: 0;
    gap: 8px;
    scroll-snap-type: x mandatory;
    padding-bottom: 4px;
  }
  .bv__list li {
    flex: 0 0 min(78%, 300px);
    scroll-snap-align: start;
  }
  .bv__item {
    grid-template-columns: 1fr;
    align-content: start;
    height: 100%;
    border: 1px solid var(--rl-line);
    border-top: 4px solid transparent;
  }
  .bv__tier {
    grid-row: auto;
    justify-self: start;
    min-width: 0;
  }
  .bv__item.is-on {
    border-top-color: var(--rl-accent);
    border-left-color: var(--rl-line);
  }
}
@media (max-width: 575.98px) {
  .bv__rows {
    grid-template-columns: 1fr;
  }
}
</style>
