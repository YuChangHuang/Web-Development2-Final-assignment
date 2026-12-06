<template>
  <p v-if="locale !== 'en'" class="rl-en-only small" lang="en">
    <span :lang="locale">{{ $t('common.englishOnly') }}</span>
  </p>
</template>

<script setup>
// Shown on long pages that are not translated yet (method, privacy, terms), in the visitor's language.
import { useI18n } from 'vue-i18n'

const { locale } = useI18n()
</script>

<style scoped>
.rl-en-only {
  margin: 0 0 20px;
  padding: 10px 14px;
  background: var(--rl-mist, #f2f2ef);
  border-left: 3px solid var(--rl-accent);
}
</style>
