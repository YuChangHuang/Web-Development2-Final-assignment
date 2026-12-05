<template>
  <header class="page-head" :class="{ 'page-head--compact': compact }">
    <div class="page-head__grid" aria-hidden="true"></div>
    <div class="page-head__inner">
      <div class="page-head__text">
        <span v-if="eyebrow" class="page-head__eyebrow">{{ eyebrow }}</span>
        <h1 class="page-head__title">
          <slot name="title">{{ title }}</slot>
        </h1>
        <p v-if="lead || $slots.lead" class="page-head__lead">
          <slot name="lead">{{ lead }}</slot>
        </p>
      </div>
      <div v-if="$slots.aside" class="page-head__aside">
        <slot name="aside" />
      </div>
    </div>
    <div v-if="$slots.default" class="page-head__below">
      <slot />
    </div>
  </header>
</template>

<script setup>
/**
 * Dark title band used at the top of every inner page, so they match the home hero:
 * mono eyebrow in the accent colour, big italic condensed title, muted lead.
 * It breaks out of the page container to run the full width of the window.
 */
defineProps({
  eyebrow: { type: String, default: '' },
  title: { type: String, default: '' },
  lead: { type: String, default: '' },
  compact: { type: Boolean, default: false },
})
</script>

<style scoped>
.page-head {
  position: relative;
  width: 100vw;
  margin-left: calc(50% - 50vw);
  /* cancel the page container's top padding so the band meets the site header */
  margin-top: calc(-1 * clamp(32px, 5vw, 56px));
  margin-bottom: clamp(32px, 4vw, 56px);
  background: var(--rl-night);
  color: #fff;
  /* clip sideways only, so dropdowns in the band (catalogue filters) can open below it */
  overflow-x: clip;
  overflow-y: visible;
}
.page-head__grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(to right, rgba(255, 255, 255, 0.035) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(255, 255, 255, 0.035) 1px, transparent 1px);
  background-size: 80px 80px;
  pointer-events: none;
}
.page-head__inner {
  position: relative;
  max-width: 1200px;
  margin: 0 auto;
  padding: clamp(40px, 6vw, 80px) var(--rl-gutter) clamp(32px, 4vw, 56px);
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 28px 48px;
}
.page-head--compact .page-head__inner {
  padding-top: clamp(28px, 4vw, 48px);
  padding-bottom: clamp(24px, 3vw, 36px);
}
.page-head__text {
  flex: 1 1 520px;
  min-width: 0;
}
.page-head__eyebrow {
  display: inline-block;
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: var(--rl-accent);
}
.page-head__title {
  margin: 14px 0 0;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(44px, 7vw, 104px);
  line-height: 0.88;
  letter-spacing: -0.005em;
  color: #fff;
  overflow-wrap: anywhere;
}
.page-head--compact .page-head__title {
  font-size: clamp(40px, 5.4vw, 76px);
}
.page-head__lead {
  margin: 20px 0 0;
  max-width: 62ch;
  font-size: 17px;
  line-height: 1.55;
  color: #b9bcb7;
}
.page-head__lead :deep(a) {
  color: #fff;
  text-decoration: underline;
  text-underline-offset: 3px;
}
.page-head__aside {
  flex: 0 1 auto;
  min-width: 0;
}
.page-head__below {
  position: relative;
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 var(--rl-gutter) clamp(28px, 3vw, 40px);
}
</style>
