<template>
  <p class="rl-en-only small">
    {{ $t('common.englishPrevails') }}
  </p>
</template>

<script setup>
// Legal pages: the English text is the one that prevails. Shown in every language, including English.
</script>

<style scoped>
.rl-en-only {
  margin: 0 0 20px;
  padding: 10px 14px;
  background: var(--rl-mist, #f2f2ef);
  border-left: 3px solid var(--rl-accent);
}
</style>
