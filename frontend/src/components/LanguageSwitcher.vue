<template>
  <div class="rl-lang" :class="{ 'rl-lang--inline': inline }">
    <template v-if="inline">
      <span class="rl-lang__label">{{ $t('common.language') }}</span>
      <button
        v-for="l in LOCALES"
        :key="l.code"
        type="button"
        class="rl-lang__inline"
        :class="{ 'rl-lang__inline--on': l.code === locale }"
        :lang="l.code"
        :aria-current="l.code === locale ? 'true' : undefined"
        @click="choose(l.code)"
      >
        {{ l.label }}
      </button>
    </template>
    <div v-else class="dropdown">
      <button
        class="nav-link rl-lang__toggle dropdown-toggle"
        type="button"
        data-bs-toggle="dropdown"
        aria-expanded="false"
        :aria-label="$t('common.chooseLanguage')"
        :title="$t('common.chooseLanguage')"
      >
        <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
          <circle cx="10" cy="10" r="8" />
          <path d="M2 10h16M10 2c2.4 2.4 3.4 5 3.4 8s-1 5.6-3.4 8M10 2C7.6 4.4 6.6 7 6.6 10s1 5.6 3.4 8" />
        </svg>
        <span>{{ current.short }}</span>
      </button>
      <ul class="dropdown-menu dropdown-menu-end rl-lang__menu">
        <li v-for="l in LOCALES" :key="l.code">
          <button
            type="button"
            class="dropdown-item"
            :class="{ active: l.code === locale }"
            :lang="l.code"
            :aria-current="l.code === locale ? 'true' : undefined"
            @click="choose(l.code)"
          >
            {{ l.label }}
          </button>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { LOCALES, setLocale } from '@/i18n'
import { track } from '@/utils/track'

defineProps({ inline: { type: Boolean, default: false } })

const { locale } = useI18n()
const current = computed(() => LOCALES.find((l) => l.code === locale.value) || LOCALES[0])

async function choose(code) {
  if (code === locale.value) return
  await setLocale(code)
  track('language_change', { from: code })
}
</script>

<style>
.rl-lang__toggle {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.04em;
  background: none;
  border: 0;
}
.rl-lang__menu {
  min-width: 160px;
  border-radius: 0;
  font-size: 14px;
}
.rl-lang__menu .dropdown-item.active,
.rl-lang__menu .dropdown-item:active {
  background: var(--rl-accent);
  color: var(--rl-ink);
}
.rl-lang--inline {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px 14px;
  font-size: 13px;
}
.rl-lang__label {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  opacity: 0.6;
}
.rl-lang__inline {
  background: none;
  border: 0;
  padding: 0;
  color: inherit;
  opacity: 0.75;
}
.rl-lang__inline:hover {
  opacity: 1;
  text-decoration: underline;
}
.rl-lang__inline--on {
  opacity: 1;
  color: var(--rl-accent);
}
</style>
