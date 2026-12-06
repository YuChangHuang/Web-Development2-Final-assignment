<template>
  <div class="auth">
    <aside class="auth__panel">
      <div class="auth__grid" aria-hidden="true"></div>
      <div class="auth__panel-inner">
        <span class="auth__eyebrow">{{ eyebrow }}</span>
        <h1 class="auth__title">{{ title }}</h1>
        <ul class="auth__points">
          <li v-for="p in points" :key="p">{{ p }}</li>
        </ul>
      </div>
      <p class="auth__foot"><slot name="foot" /></p>
    </aside>
    <div class="auth__form">
      <slot />
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
import { computed } from 'vue'
import { tl } from '@/i18n'
/** Split sign-in / sign-up layout: dark panel with what an account gives you, form on the right. */
defineProps({
  eyebrow: { type: String, default: '' },
  title: { type: String, default: '' },
})
const points = computed(() => tl('auth.points'))
</script>

<style scoped>
.auth {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  max-width: 1040px;
  margin: 0 auto;
  border: 1px solid var(--rl-night);
}
.auth__panel {
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 32px;
  padding: clamp(28px, 4vw, 56px);
  background: var(--rl-night);
  color: #fff;
  overflow: hidden;
}
.auth__grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(to right, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
  background-size: 80px 80px;
  pointer-events: none;
}
.auth__panel-inner,
.auth__foot {
  position: relative;
}
.auth__eyebrow {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-accent);
}
.auth__title {
  margin: 14px 0 28px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(44px, 5.5vw, 76px);
  line-height: 0.9;
  color: #fff;
}
.auth__points {
  list-style: none;
  margin: 0;
  padding: 0;
  border-top: 1px solid var(--rl-line-dark);
}
.auth__points li {
  position: relative;
  padding: 12px 0 12px 24px;
  border-bottom: 1px solid var(--rl-line-dark);
  color: var(--rl-on-dark-muted);
}
.auth__points li::before {
  content: '';
  position: absolute;
  left: 0;
  top: 19px;
  width: 10px;
  height: 10px;
  background: var(--rl-accent);
}
.auth__foot {
  margin: 0;
  font-size: 14px;
  color: var(--rl-on-dark-muted);
}
.auth__foot :deep(a) {
  color: #fff;
}
.auth__form {
  padding: clamp(28px, 4vw, 56px);
  background: var(--rl-paper);
  display: flex;
  flex-direction: column;
  justify-content: center;
}
@media (max-width: 767.98px) {
  .auth {
    grid-template-columns: 1fr;
  }
}
</style>
