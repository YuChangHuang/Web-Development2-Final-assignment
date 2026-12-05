<template>
  <div class="gc">
    <div class="gc__plate">
      <GeometryDiagram :bike="diagramBike" :dim="activeDim" :row-key="activeKey" />
      <div class="gc__dims" role="group" aria-label="Show a dimension on the drawing">
        <button
          v-for="d in quickDims"
          :key="d.dim"
          type="button"
          class="gc__chip"
          :class="{ 'gc__chip--on': activeDim === d.dim }"
          :aria-pressed="activeDim === d.dim"
          @click="pin(d.dim)"
        >{{ d.label }}</button>
      </div>
    </div>

    <div class="gc__tablewrap">
      <div ref="scroller" class="gc__scroll" @scroll="onScroll">
        <table class="gc__table">
          <caption class="visually-hidden">Geometry of every size. Published numbers in plain type, numbers calculated by Ride Lab underlined with dots.</caption>
          <colgroup>
            <col class="gc__col-label" />
            <col v-for="v in variants" :key="v.id" :class="{ 'gc__col--sel': isSel(v), 'gc__col--you': isYou(v) }" />
          </colgroup>
          <thead>
            <tr>
              <th scope="col" class="gc__corner">
                <span class="gc__corner-label">Size</span>
              </th>
              <th v-for="v in variants" :key="v.id" scope="col" class="gc__sizehead" :class="{ 'is-sel': isSel(v), 'is-you': isYou(v) }">
                <button type="button" class="gc__sizebtn" :aria-pressed="isSel(v)" @click="$emit('select', v.id)">
                  {{ v.frame_size ?? '—' }}
                </button>
                <span v-if="isYou(v)" class="gc__you">Your size</span>
              </th>
            </tr>
          </thead>
          <tbody v-for="grp in groups" :key="grp.id">
            <tr class="gc__grouprow">
              <th scope="rowgroup" :colspan="variants.length + 1">
                <span class="gc__gtitle">{{ grp.title }}</span>
                <span class="gc__gblurb">{{ grp.blurb }}</span>
              </th>
            </tr>
            <tr
              v-for="row in grp.rows"
              :key="row.key"
              class="gc__row"
              :class="{ 'is-active': activeKey === row.key }"
              tabindex="0"
              @mouseenter="hover(row)"
              @mouseleave="hover(null)"
              @focus="hover(row)"
              @click="pinRow(row)"
              @keydown.enter.prevent="pinRow(row)"
            >
              <th scope="row" class="gc__label" :title="row.help">
                <span class="gc__lname">{{ row.label }}</span>
                <span v-if="subFor(row)" class="gc__lsub">{{ subFor(row) }}<template v-if="row.unit"> · {{ row.unit }}</template></span>
                <span v-else-if="row.unit" class="gc__unit">{{ row.unit }}</span>
              </th>
              <td
                v-for="(c, i) in row.cells"
                :key="variants[i].id"
                class="gc__cell"
                :class="{ 'is-sel': isSel(variants[i]), 'is-you': isYou(variants[i]), 'is-calc': c.calc, 'is-empty': c.v === null }"
                :title="c.calc ? 'Calculated by Ride Lab from the published numbers' : c.v === null ? 'Not published' : null"
              >
                <span class="gc__num">{{ formatValue(c.v, row) }}</span>
                <span v-if="row.bar && c.v !== null" class="gc__bar" :style="{ width: barWidth(row, c.v) }" aria-hidden="true" />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-if="overflow && !scrolledEnd" class="gc__swipe" aria-hidden="true">Swipe for more sizes →</p>
      <ul class="gc__legend">
        <li><span class="gc__key gc__key--pub">545</span> published by the brand</li>
        <li><span class="gc__key gc__key--calc">58.2</span> calculated by Ride Lab from those numbers</li>
        <li><span class="gc__key">—</span> not published</li>
        <li><span class="gc__key gc__key--bar" /> grows with frame size</li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import GeometryDiagram from '@/components/GeometryDiagram.vue'
import { cellValue, derived, formatValue, GEOMETRY_GROUPS, measureLabel } from '@/utils/geometry'

/**
 * The full geometry chart of a model: sizes across, numbers grouped into Fit, Handling and
 * Bottom bracket & wheels, with a to-scale drawing that shows whichever number the reader
 * points at. Rows nobody publishes for this model are left out.
 */
const props = defineProps({
  variants: { type: Array, default: () => [] },
  selectedId: { type: [Number, String], default: null },
  yourId: { type: [Number, String], default: null },
})
defineEmits(['select'])

const isSel = (v) => String(v.id) === String(props.selectedId)
const isYou = (v) => props.yourId !== null && props.yourId !== undefined && String(v.id) === String(props.yourId)

const derivedById = computed(() => new Map(props.variants.map((v) => [v.id, derived(v)])))

const LENGTH_UNITS = new Set(['mm'])
const groups = computed(() =>
  GEOMETRY_GROUPS.map((grp) => ({
    ...grp,
    rows: grp.rows
      .map((row) => {
        const cells = props.variants.map((v) => cellValue(v, row, derivedById.value.get(v.id)))
        const vals = cells.map((c) => c.v).filter((x) => x !== null)
        const min = Math.min(...vals)
        const max = Math.max(...vals)
        return { ...row, cells, min, max, bar: LENGTH_UNITS.has(row.unit) && vals.length > 1 && max - min >= 10 }
      })
      .filter((row) => row.cells.some((c) => c.v !== null)),
  })).filter((grp) => grp.rows.length),
)

function barWidth(row, v) {
  return `${Math.round(8 + ((v - row.min) / (row.max - row.min)) * 40)}px`
}

function subFor(row) {
  return (row.measure && measureFor(row)) || row.sub || ''
}
function measureFor(row) {
  const ms = new Set(props.variants.map((v) => v.seat_tube_measure).filter(Boolean))
  return ms.size === 1 ? measureLabel([...ms][0]) : ''
}

const diagramBike = computed(() => props.variants.find(isSel) ?? props.variants[0] ?? null)

// Hover shows a dimension for a moment; a click or tap keeps it.
const hovered = ref(null)
const pinned = ref({ key: 'stack_mm', dim: 'stack' })
const activeKey = computed(() => (hovered.value ?? pinned.value)?.key)
const activeDim = computed(() => (hovered.value ?? pinned.value)?.dim)
function hover(row) {
  hovered.value = row && window.matchMedia?.('(hover: hover)').matches ? { key: row.key, dim: row.dim } : null
}
function pinRow(row) {
  pinned.value = { key: row.key, dim: row.dim }
}
function pin(dim) {
  const row = GEOMETRY_GROUPS.flatMap((x) => x.rows).find((r) => r.dim === dim)
  pinned.value = { key: row?.key, dim }
}

const available = computed(() => new Set(groups.value.flatMap((grp) => grp.rows.map((r) => r.dim))))
const quickDims = computed(() =>
  [
    { dim: 'stack', label: 'Stack' },
    { dim: 'reach', label: 'Reach' },
    { dim: 'ett', label: 'Top tube' },
    { dim: 'hta', label: 'Head angle' },
    { dim: 'trail', label: 'Trail' },
    { dim: 'wb', label: 'Wheelbase' },
    { dim: 'bbh', label: 'BB height' },
  ].filter((d) => available.value.has(d.dim)),
)

// "Swipe for more" only while some size columns are out of view.
const scroller = ref(null)
const overflow = ref(false)
const scrolledEnd = ref(false)
function measure() {
  const el = scroller.value
  if (!el) return
  overflow.value = el.scrollWidth > el.clientWidth + 4
  scrolledEnd.value = el.scrollLeft + el.clientWidth >= el.scrollWidth - 4
}
function onScroll() {
  measure()
}
// Bring the selected size into view on phones.
watch(
  () => props.selectedId,
  async () => {
    await nextTick()
    const el = scroller.value
    const th = el?.querySelector('.gc__sizehead.is-sel')
    if (el && th && overflow.value) {
      const left = th.offsetLeft - el.clientWidth / 2 + th.offsetWidth / 2
      el.scrollTo({ left: Math.max(0, left), behavior: 'smooth' })
    }
  },
)
onMounted(() => {
  measure()
  window.addEventListener('resize', measure)
})
onBeforeUnmount(() => window.removeEventListener('resize', measure))
watch(() => props.variants.length, () => nextTick(measure))
</script>

<style scoped>
.gc {
  display: grid;
  gap: 20px;
  grid-template-columns: minmax(0, 1fr);
}
@media (min-width: 992px) {
  .gc {
    grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
    align-items: start;
    gap: 28px;
  }
  .gc__plate {
    position: sticky;
    top: 20px;
  }
}
.gc__dims {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-top: 10px;
}
.gc__chip {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 6px 10px;
  min-height: 36px;
  background: #fff;
  border: 1px solid var(--rl-line);
  color: var(--rl-ink);
  cursor: pointer;
}
.gc__chip:hover {
  border-color: var(--rl-ink);
}
.gc__chip--on,
.gc__chip--on:hover {
  background: var(--rl-ink);
  color: var(--rl-accent);
  border-color: var(--rl-ink);
}
.gc__tablewrap {
  min-width: 0;
}
.gc__scroll {
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
  border-top: 2px solid var(--rl-ink);
}
.gc__table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 14px;
}
.gc__col-label {
  width: 172px;
}
.gc__corner,
.gc__label {
  position: sticky;
  left: 0;
  z-index: 2;
  background: #fff;
  text-align: left;
  box-shadow: 1px 0 0 var(--rl-line);
}
.gc__corner {
  vertical-align: bottom;
  padding: 10px 12px 10px 0;
}
.gc__corner-label {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.gc__sizehead {
  text-align: center;
  padding: 8px 2px 6px;
  min-width: 64px;
  vertical-align: bottom;
  position: relative;
}
.gc__sizebtn {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  font-size: 22px;
  line-height: 1;
  min-width: 52px;
  min-height: 40px;
  padding: 4px 8px;
  background: transparent;
  border: 1px solid transparent;
  color: var(--rl-ink);
  cursor: pointer;
}
.gc__sizebtn:hover {
  border-color: var(--rl-line);
}
.is-sel .gc__sizebtn {
  background: var(--rl-ink);
  color: var(--rl-accent);
}
.gc__you {
  display: block;
  margin: 4px auto 0;
  width: max-content;
  font-family: var(--rl-font-mono);
  font-size: 9px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  background: var(--rl-accent);
  color: var(--rl-ink);
  padding: 1px 5px;
}
.gc__grouprow th {
  padding: 22px 0 8px;
  text-align: left;
  border-bottom: 1px solid var(--rl-ink);
  background: #fff;
  position: sticky;
  left: 0;
}
.gc__gtitle {
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: 22px;
  letter-spacing: 0.01em;
  margin-right: 10px;
}
.gc__gblurb {
  font-size: 13px;
  color: var(--rl-muted);
}
.gc__row {
  cursor: pointer;
  outline: none;
}
.gc__row > * {
  border-bottom: 1px solid var(--rl-line);
}
.gc__label {
  padding: 9px 12px 9px 0;
  font-weight: 400;
  line-height: 1.15;
  border-left: 3px solid transparent;
  padding-left: 8px;
}
.gc__lname {
  font-weight: 600;
  font-size: 14px;
}
.gc__lsub {
  display: block;
  font-size: 11px;
  color: var(--rl-muted-2);
}
.gc__unit {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  color: var(--rl-muted-2);
  margin-left: 6px;
}
.gc__row.is-active > *,
.gc__row:focus-visible > * {
  background: var(--rl-mist);
}
.gc__row.is-active .gc__label,
.gc__row:focus-visible .gc__label {
  border-left-color: var(--rl-accent);
}
.gc__cell {
  position: relative;
  text-align: center;
  padding: 9px 4px 11px;
  font-family: var(--rl-font-mono);
  font-size: 14px;
  font-variant-numeric: tabular-nums;
  white-space: nowrap;
}
.gc__cell.is-sel {
  background: #f7f8f5;
  font-weight: 700;
}
.gc__cell.is-you {
  background: color-mix(in srgb, var(--rl-accent) 20%, #fff);
}
.gc__row.is-active .gc__cell.is-you {
  background: color-mix(in srgb, var(--rl-accent) 34%, var(--rl-mist));
}
.gc__cell.is-calc .gc__num {
  color: var(--rl-muted);
  text-decoration: underline dotted;
  text-underline-offset: 3px;
}
.gc__cell.is-empty {
  color: #b0b3ae;
}
.gc__bar {
  position: absolute;
  left: 50%;
  bottom: 4px;
  height: 3px;
  transform: translateX(-50%);
  background: var(--rl-accent);
}
.gc__swipe {
  margin: 6px 0 0;
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
  text-align: right;
}
.gc__legend {
  list-style: none;
  padding: 0;
  margin: 14px 0 0;
  display: flex;
  flex-wrap: wrap;
  gap: 6px 18px;
  font-size: 12px;
  color: var(--rl-muted);
}
.gc__key {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  margin-right: 4px;
  color: var(--rl-ink);
}
.gc__key--calc {
  color: var(--rl-muted);
  text-decoration: underline dotted;
  text-underline-offset: 3px;
}
.gc__key--bar {
  display: inline-block;
  width: 26px;
  height: 3px;
  background: var(--rl-accent);
  vertical-align: middle;
}
@media (max-width: 575.98px) {
  .gc__col-label {
    width: 118px;
  }
  .gc__label {
    padding-left: 6px;
  }
  .gc__lname {
    font-size: 13px;
  }
  .gc__gtitle {
    font-size: 19px;
  }
  .gc__gblurb {
    display: block;
    margin-top: 2px;
  }
  .gc__sizehead {
    min-width: 58px;
  }
  .gc__cell {
    font-size: 13px;
  }
}
</style>
