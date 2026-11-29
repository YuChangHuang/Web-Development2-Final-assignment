<template>
  <span class="fit-verdict" :class="'fit-verdict--' + (verdict || 'unknown')">{{ label }}</span>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({ verdict: { type: String, default: 'unknown' } })

const LABELS = {
  recommended: 'Good fit',
  adjust: 'Fits with changes',
  not_recommended: 'Poor fit',
  unknown: 'No geometry data',
}

const label = computed(() => LABELS[props.verdict] ?? LABELS.unknown)
</script>
