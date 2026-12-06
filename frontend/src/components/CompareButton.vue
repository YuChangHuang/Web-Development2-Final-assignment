<template>
  <button
    type="button"
    class="cmpbtn"
    :class="[`cmpbtn--${variant}`, { 'is-in': inTray }]"
    :aria-pressed="inTray"
    :disabled="!inTray && compare.full"
    :title="!inTray && compare.full ? t('cmp.full') : null"
    @click.prevent.stop="toggle"
  >
    <span class="cmpbtn__icon" aria-hidden="true">{{ inTray ? '✓' : '+' }}</span>
    <span>{{ label }}</span>
  </button>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'
import { useCompareStore } from '@/stores/compare'
import { track } from '@/utils/track'

const { t } = useI18n()

/**
 * Adds a bike to the compare tray or takes it out. On a bike page the chosen size goes in
 * (`exact`); from a catalogue card the size is a placeholder that /compare switches to the
 * rider's size when it knows their measurements.
 */
const props = defineProps({
  bike: { type: Object, required: true },
  exact: { type: Boolean, default: false },
  variant: { type: String, default: 'card' },
})

const compare = useCompareStore()
const entry = computed(() => compare.items.find((x) => x.brand === props.bike.brand && x.model === props.bike.model))
const inTray = computed(() => (props.exact ? entry.value?.id === Number(props.bike.id) : !!entry.value))
const label = computed(() => {
  if (props.variant === 'card') return inTray.value ? t('cmp.inCompare') : t('nav.compare')
  if (inTray.value) return t('cmp.sizeIn', { size: props.bike.frame_size ?? '' })
  if (entry.value) return t('cmp.switchSize', { size: props.bike.frame_size ?? '' })
  return t('cmp.addSize', { size: props.bike.frame_size ?? '' })
})

function toggle() {
  if (inTray.value) {
    compare.removeModel(props.bike.brand, props.bike.model)
    return
  }
  if (compare.add({ ...props.bike, auto: !props.exact })) track('compare_add', { from: props.variant })
}
</script>

<style scoped>
.cmpbtn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  border: 1px solid var(--rl-ink);
  background: var(--rl-paper);
  color: var(--rl-ink);
  font-family: var(--rl-font-mono);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  padding: 5px 9px;
  line-height: 1.2;
}
.cmpbtn:hover:not(:disabled) {
  background: var(--rl-accent);
}
.cmpbtn.is-in,
.cmpbtn.is-in:hover:not(:disabled) {
  background: var(--rl-ink);
  border-color: var(--rl-ink);
  color: var(--rl-accent);
}
.cmpbtn:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.cmpbtn__icon {
  font-size: 14px;
  line-height: 1;
}
.cmpbtn--detail {
  font-size: 12px;
  padding: 10px 14px;
  width: 100%;
  justify-content: center;
}
</style>
