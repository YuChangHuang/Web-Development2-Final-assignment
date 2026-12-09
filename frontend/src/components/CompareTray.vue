<template>
  <Transition name="tray">
    <aside v-if="visible" class="tray" :aria-label="t('cmp.tray')">
      <div class="tray__inner">
        <span class="tray__label">{{ t('nav.compare') }} <b>{{ compare.count }}/{{ COMPARE_MAX }}</b></span>
        <ul class="tray__items">
          <li v-for="(it, i) in slots" :key="i" class="tray__item" :class="{ 'tray__item--empty': !it }">
            <template v-if="it">
              <img v-if="it.image_url" :src="it.image_url" :alt="`${it.brand} ${it.model} ${it.frame_size || ''}`" class="tray__img" />
              <span class="tray__name"><b>{{ it.brand }}</b> {{ it.model }}<small v-if="it.frame_size"> · {{ it.frame_size }}</small></span>
              <button type="button" class="tray__x" :aria-label="t('cmp.remove', { name: `${it.brand} ${it.model}` })" @click="compare.removeAt(i)">×</button>
            </template>
            <span v-else class="tray__plus" aria-hidden="true">+</span>
          </li>
        </ul>
        <div class="tray__actions">
          <button type="button" class="tray__clear" @click="compare.clear()">{{ t('cmp.clear') }}</button>
          <router-link :to="{ path: '/compare', query: { ids: compare.ids.join(',') } }" class="btn btn-accent tray__go">
            {{ compare.count > 1 ? t('cmp.now') : t('cmp.open') }} <span aria-hidden="true">→</span>
          </router-link>
        </div>
      </div>
    </aside>
  </Transition>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, watch } from 'vue'
import { useRoute } from 'vue-router'
import { COMPARE_MAX, useCompareStore } from '@/stores/compare'

const { t } = useI18n()

/** Cart-like bar at the bottom of every page while bikes are waiting to be compared. */
const compare = useCompareStore()
const route = useRoute()
const visible = computed(() => compare.count > 0 && !route.path.startsWith('/compare'))
const slots = computed(() => Array.from({ length: COMPARE_MAX }, (_, i) => compare.items[i] ?? null))

watch(
  visible,
  (v) => document.body.classList.toggle('has-tray', v),
  { immediate: true },
)
</script>

<style>
body.has-tray {
  padding-bottom: 84px;
}
</style>

<style scoped>
.tray {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 1040;
  background: var(--rl-night);
  color: var(--rl-on-dark);
  border-top: 2px solid var(--rl-accent);
  box-shadow: 0 -8px 24px rgba(0, 0, 0, 0.25);
}
.tray__inner {
  max-width: var(--rl-max);
  margin: 0 auto;
  padding: 10px var(--rl-gutter);
  display: flex;
  align-items: center;
  gap: 16px;
}
.tray__label {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: var(--rl-on-dark-muted);
  white-space: nowrap;
}
.tray__label b {
  color: var(--rl-accent);
}
.tray__items {
  list-style: none;
  margin: 0;
  padding: 0;
  display: flex;
  gap: 8px;
  flex: 1;
  min-width: 0;
}
.tray__item {
  flex: 1 1 0;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 8px;
  background: var(--rl-night-2);
  border: 1px solid var(--rl-line-dark);
  padding: 6px 6px 6px 6px;
  height: 52px;
}
.tray__item--empty {
  justify-content: center;
  border-style: dashed;
  background: transparent;
}
.tray__plus {
  color: var(--rl-on-dark-muted);
  font-size: 1.3rem;
}
.tray__img {
  width: 62px;
  height: 38px;
  object-fit: contain;
  background: #fff;
  flex-shrink: 0;
}
.tray__name {
  font-size: 0.8rem;
  line-height: 1.2;
  overflow: hidden;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  flex: 1;
  min-width: 0;
}
.tray__name small {
  color: var(--rl-accent);
  font-family: var(--rl-font-mono);
}
.tray__x {
  border: 0;
  background: none;
  color: var(--rl-on-dark-muted);
  font-size: 1.2rem;
  line-height: 1;
  padding: 4px;
}
.tray__x:hover {
  color: #fff;
}
.tray__actions {
  display: flex;
  align-items: center;
  gap: 12px;
  white-space: nowrap;
}
.tray__clear {
  border: 0;
  background: none;
  color: var(--rl-on-dark-muted);
  font-size: 0.85rem;
  text-decoration: underline;
  text-underline-offset: 3px;
}
.tray__go {
  font-family: var(--rl-font-display);
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}
.tray-enter-active,
.tray-leave-active {
  transition: transform 0.25s ease;
}
.tray-enter-from,
.tray-leave-to {
  transform: translateY(100%);
}
@media (max-width: 767.98px) {
  .tray__label,
  .tray__name,
  .tray__clear {
    display: none;
  }
  .tray__inner {
    gap: 10px;
  }
  .tray__item {
    height: 46px;
    justify-content: center;
    position: relative;
  }
  .tray__img {
    width: 100%;
  }
  .tray__x {
    position: absolute;
    top: -2px;
    right: 0;
    color: var(--rl-ink);
  }
}
</style>
