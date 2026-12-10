<template>
  <svg class="rb" viewBox="0 0 200 22" role="img" :aria-label="`${value}°`">
    <line x1="0" y1="11" x2="200" y2="11" class="rb-axis" />
    <rect v-if="band" :x="band[0]" y="5" :width="band[1] - band[0]" height="12" class="rb-band" />
    <line :x1="pos" y1="1" :x2="pos" y2="21" class="rb-mark" />
    <text x="0" y="21" class="rb-tick">{{ dom[0] }}°</text>
    <text x="200" y="21" text-anchor="end" class="rb-tick">{{ dom[1] }}°</text>
  </svg>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({ value: Number, range: Array, joint: String })
// The stretch of angles each bar shows; wide enough that a poor position still lands on it.
const DOMAIN = { knee: [10, 70], hip: [20, 110], trunk: [10, 80], elbow: [0, 60], shoulder: [50, 130], ankle: [60, 140] }
const dom = computed(() => DOMAIN[props.joint] || [0, 180])
const x = (v) => Math.max(0, Math.min(200, ((v - dom.value[0]) / (dom.value[1] - dom.value[0])) * 200))
const pos = computed(() => x(props.value))
const band = computed(() => {
  const r = props.range
  if (!r || (r[0] == null && r[1] == null)) return null
  return [x(r[0] ?? dom.value[0]), x(r[1] ?? dom.value[1])]
})
</script>

<style scoped>
.rb { width: 100%; height: 24px; display: block; }
.rb-axis { stroke: var(--rl-line); stroke-width: 2; }
.rb-band { fill: var(--rl-accent); opacity: 0.75; }
.rb-mark { stroke: var(--rl-ink); stroke-width: 3; }
.rb-tick { font-family: var(--rl-font-mono); font-size: 7px; fill: var(--rl-muted-2); }
</style>
