<template>
  <figure v-if="frames.length" class="geo-overlay">
    <svg :viewBox="viewBox" role="img" :aria-label="ariaLabel" class="geo-overlay__svg">
      <g :transform="`scale(1,-1)`">
        <!-- ground line under the wheels -->
        <line :x1="box.x0" :x2="box.x1" :y1="groundY" :y2="groundY" class="geo-overlay__ground" />
        <g v-for="(f, i) in frames" :key="i" :class="`geo-overlay__bike geo-overlay__bike--${i}`">
          <circle :cx="f.rear.x" :cy="f.rear.y" :r="f.wheelR" class="geo-overlay__wheel" />
          <circle :cx="f.front.x" :cy="f.front.y" :r="f.wheelR" class="geo-overlay__wheel" />
          <polyline :points="pts([f.rear, f.bb, f.seatTop, f.rear])" class="geo-overlay__tube" />
          <polyline :points="pts([f.bb, f.htBottom, f.htTop, f.ttEnd, f.seatTop])" class="geo-overlay__tube" />
          <line :x1="f.htBottom.x" :y1="f.htBottom.y" :x2="f.front.x" :y2="f.front.y" class="geo-overlay__tube" />
          <circle :cx="f.htTop.x" :cy="f.htTop.y" r="9" class="geo-overlay__dot" />
        </g>
        <circle cx="0" cy="0" r="10" class="geo-overlay__bb" />
      </g>
    </svg>
    <figcaption class="geo-overlay__legend">
      <span v-for="(f, i) in frames" :key="i" :class="`geo-overlay__key geo-overlay__key--${i}`">
        {{ f.label }}: stack {{ f.stack }} · reach {{ f.reach }} mm
        <template v-if="i > 0">({{ diff(f.stack - frames[0].stack) }} / {{ diff(f.reach - frames[0].reach) }})</template>
      </span>
      <span class="geo-overlay__note">{{ t('geo.overlayNote') }}</span>
    </figcaption>
  </figure>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'

const { t } = useI18n()

/**
 * Side view of up to three frames drawn from their published geometry, lined up at the
 * bottom bracket (0,0). Tube lengths the brands do not publish are estimated, so this shows
 * where the front end and wheels sit, not the exact tube shapes.
 */
const props = defineProps({
  /** [{label, stack_mm, reach_mm, head_tube_angle, seat_tube_angle, chainstay_length_mm, bb_drop_mm, fork_offset_mm, wheel_size, category}] */
  bikes: { type: Array, default: () => [] },
})

const deg = (d) => (d * Math.PI) / 180

const frames = computed(() =>
  props.bikes
    .filter((b) => Number(b?.stack_mm) > 0 && Number(b?.reach_mm) > 0)
    .slice(0, 3)
    .map((b) => {
      const mtb = b.category === 'mtb'
      const stack = Number(b.stack_mm)
      const reach = Number(b.reach_mm)
      const hta = deg(Number(b.head_tube_angle) || (mtb ? 65 : 72))
      const sta = deg(Number(b.seat_tube_angle) || (mtb ? 76 : 73.5))
      const drop = Number(b.bb_drop_mm) || (mtb ? 35 : 70)
      const cs = Number(b.chainstay_length_mm) || (mtb ? 435 : 410)
      const offset = Number(b.fork_offset_mm) || (mtb ? 44 : 45)
      const wheelR = /29|700|28/.test(String(b.wheel_size ?? '')) || !b.wheel_size ? (mtb ? 370 : 340) : 340
      const axleY = drop
      // Front axle: down the steering axis from the head tube top to axle height, plus the fork offset.
      const front = { x: reach + (stack - axleY) / Math.tan(hta) + offset / Math.sin(hta), y: axleY }
      const rear = { x: -Math.sqrt(Math.max(cs * cs - drop * drop, 0)), y: axleY }
      // Head tube bottom: roughly the fork's axle-to-crown length above the axle (estimated).
      const a2c = mtb ? 560 : b.category === 'gravel' ? 395 : 370
      const bottomY = Math.min(axleY + a2c * Math.sin(hta), stack - 80)
      const htBottom = { x: reach + (stack - bottomY) / Math.tan(hta), y: bottomY }
      const htTop = { x: reach, y: stack }
      const ttY = stack - 25
      const ttEnd = { x: reach + 25 / Math.tan(hta), y: ttY }
      // Seat tube up to the top tube height, along the seat angle.
      const seatTop = { x: -ttY / Math.tan(sta), y: ttY }
      return { label: b.label ?? '', stack, reach, wheelR, front, rear, bb: { x: 0, y: 0 }, htTop, htBottom, ttEnd, seatTop }
    }),
)

const groundY = computed(() => Math.min(...frames.value.map((f) => f.front.y - f.wheelR)))

const box = computed(() => {
  const xs = frames.value.flatMap((f) => [f.rear.x - f.wheelR, f.front.x + f.wheelR])
  const ys = frames.value.flatMap((f) => [f.htTop.y, f.seatTop.y])
  return { x0: Math.min(...xs) - 20, x1: Math.max(...xs) + 20, y0: groundY.value - 20, y1: Math.max(...ys) + 40 }
})

// SVG y points down; the group is flipped, so the box is mirrored here.
const viewBox = computed(() => `${box.value.x0} ${-box.value.y1} ${box.value.x1 - box.value.x0} ${box.value.y1 - box.value.y0}`)

const ariaLabel = computed(() => t('geo.overlayAria') + ' ' + frames.value.map((f) => t('geo.overlayItem', { name: f.label, stack: f.stack, reach: f.reach })).join('; '))

function pts(list) {
  return list.map((p) => `${p.x.toFixed(1)},${p.y.toFixed(1)}`).join(' ')
}

function diff(v) {
  return `${v > 0 ? '+' : v < 0 ? '−' : '±'}${Math.abs(v)} mm`
}
</script>

<style scoped>
.geo-overlay {
  margin: 0;
  background: var(--rl-mist);
  padding: 16px;
}
.geo-overlay__svg {
  width: 100%;
  height: auto;
  max-height: 420px;
  display: block;
}
.geo-overlay__ground {
  stroke: var(--rl-line);
  stroke-width: 3;
}
.geo-overlay__wheel {
  fill: none;
  stroke-width: 4;
  stroke-dasharray: 10 10;
  opacity: 0.55;
}
.geo-overlay__tube {
  fill: none;
  stroke-width: 14;
  stroke-linejoin: round;
  stroke-linecap: round;
  opacity: 0.85;
}
.geo-overlay__bb {
  fill: var(--rl-ink);
}
.geo-overlay__bike--0 .geo-overlay__tube,
.geo-overlay__bike--0 .geo-overlay__wheel {
  stroke: #111;
}
.geo-overlay__bike--0 .geo-overlay__dot {
  fill: #111;
}
.geo-overlay__bike--1 .geo-overlay__tube,
.geo-overlay__bike--1 .geo-overlay__wheel {
  stroke: #7fae00;
}
.geo-overlay__bike--1 .geo-overlay__dot {
  fill: #7fae00;
}
.geo-overlay__bike--2 .geo-overlay__tube,
.geo-overlay__bike--2 .geo-overlay__wheel {
  stroke: #d2582a;
}
.geo-overlay__bike--2 .geo-overlay__dot {
  fill: #d2582a;
}
.geo-overlay__legend {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: 10px;
  font-size: 13px;
}
.geo-overlay__key::before {
  content: '';
  display: inline-block;
  width: 18px;
  height: 4px;
  margin-right: 8px;
  vertical-align: middle;
}
.geo-overlay__key--0::before {
  background: #111;
}
.geo-overlay__key--1::before {
  background: #7fae00;
}
.geo-overlay__key--2::before {
  background: #d2582a;
}
.geo-overlay__note {
  color: var(--rl-muted);
  font-size: 12px;
}
</style>
