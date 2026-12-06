<template>
  <span class="fit-verdict" :class="'fit-verdict--' + (verdict || 'unknown')">{{ label }}</span>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed } from 'vue'

const { t } = useI18n()

const props = defineProps({ verdict: { type: String, default: 'unknown' } })

const VERDICTS = ['recommended', 'adjust', 'not_recommended', 'unknown']

const label = computed(() => t(`fit.verdict.${VERDICTS.includes(props.verdict) ? props.verdict : 'unknown'}`))
</script>
