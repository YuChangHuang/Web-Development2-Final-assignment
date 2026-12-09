<template>
  <Teleport to="body">
    <div v-if="open" class="bsp" role="dialog" aria-modal="true" :aria-label="title || t('search.addBike')" @keydown.esc="$emit('close')">
      <div class="bsp__scrim" @click="$emit('close')" />
      <div class="bsp__panel">
        <div class="bsp__head">
          <span class="bsp__title">{{ title || t('search.addBike') }}</span>
          <button type="button" class="bsp__close" :aria-label="t('common.close')" @click="$emit('close')">×</button>
        </div>
        <label class="bsp__field">
          <span class="visually-hidden">{{ t('search.label') }}</span>
          <svg viewBox="0 0 24 24" class="bsp__icon" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5" /><line x1="15.5" y1="15.5" x2="21" y2="21" /></svg>
          <input
            ref="input"
            v-model="query"
            type="search"
            class="bsp__input"
            :placeholder="t('search.placeholder')"
            autocomplete="off"
            spellcheck="false"
          />
        </label>

        <div class="bsp__body">
          <p v-if="loadError" class="small text-danger">{{ t('search.loadError') }}</p>
          <p v-else-if="!models.length" class="small text-secondary">{{ t('search.loading') }}</p>

          <template v-else-if="!query.trim()">
            <p class="bsp__label">{{ t('search.byBrand') }}</p>
            <div class="bsp__brands">
              <button v-for="b in brands" :key="b.brand" type="button" class="bsp__brand" @click="setQuery(b.brand)">
                {{ b.brand }} <span>{{ b.count }}</span>
              </button>
            </div>
            <p class="bsp__label mt-4">{{ t('search.tip') }}</p>
            <p class="small text-secondary mb-0">
              {{ t('search.tipText') }}
            </p>
          </template>

          <template v-else>
            <p v-if="!results.length" class="small text-secondary">
              {{ t('search.noMatch', { q: query }) }}
              <router-link to="/bikes" @click="$emit('close')">{{ t('search.browse') }}</router-link>.
            </p>
            <section v-for="g in results" :key="g.brand" class="bsp__group">
              <h3 class="bsp__brandhead">{{ g.brand }}</h3>
              <div v-for="m in g.models" :key="m.model" class="bsp__model" :class="{ 'is-in': inTray(m) }">
                <div class="bsp__mhead">
                  <img v-if="m.image_url" :src="m.image_url" :alt="`${m.brand} ${m.model}`" class="bsp__thumb" loading="lazy" decoding="async" />
                  <span v-else class="bsp__thumb bsp__thumb--none" />
                  <div class="min-w-0">
                    <p class="bsp__mname">{{ m.model }}</p>
                    <p class="bsp__meta">
                      {{ yearsLabel(m) || 'Year n/a' }} · {{ m.category }}
                      <span v-if="inTray(m)" class="bsp__in">{{ t('search.inCompare') }}</span>
                    </p>
                  </div>
                </div>
                <div class="bsp__sizes" role="group" :aria-label="t('search.sizesOf', { name: `${m.brand} ${m.model}` })">
                  <button
                    v-for="s in m.sizes"
                    :key="s.id"
                    type="button"
                    class="bsp__size"
                    :class="{ 'is-on': currentIds.includes(s.id) }"
                    @click="$emit('pick', { model: m, size: s })"
                  >{{ s.frame_size ?? '—' }}</button>
                </div>
              </div>
            </section>
          </template>
        </div>
        <p class="bsp__foot">{{ t('search.foot') }}</p>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { computed, nextTick, ref, watch } from 'vue'
import { useCompareStore } from '@/stores/compare'
import { loadLookup, searchModels, yearsLabel } from '@/utils/bikeSearch'

const { t } = useI18n()

/**
 * Search the whole catalogue by brand, model or year and pick a frame size, like a
 * "choose bike" dialog. Emits pick({model, size}).
 */
const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: '' },
  /** Text to start the search with, e.g. from a "Gravel bikes" shortcut. */
  initial: { type: String, default: '' },
})
defineEmits(['close', 'pick'])

const compare = useCompareStore()
const query = ref('')
const models = ref([])
const loadError = ref(false)
const input = ref(null)

const results = computed(() => searchModels(models.value, query.value))
const brands = computed(() => {
  const counts = new Map()
  for (const m of models.value) counts.set(m.brand, (counts.get(m.brand) ?? 0) + 1)
  return [...counts].map(([brand, count]) => ({ brand, count })).sort((a, b) => a.brand.localeCompare(b.brand))
})
const currentIds = computed(() => compare.ids)
const inTray = (m) => compare.has(m.brand, m.model)

function setQuery(q) {
  query.value = q + ' '
  input.value?.focus()
}

watch(
  () => props.open,
  async (o) => {
    if (!o) return
    document.documentElement.classList.add('bsp-lock')
    if (props.initial) query.value = props.initial
    await nextTick()
    input.value?.focus()
    input.value?.select()
    if (!models.value.length) {
      try {
        models.value = await loadLookup()
        loadError.value = false
      } catch {
        loadError.value = true
      }
    }
  },
  { immediate: true },
)
watch(
  () => props.open,
  (o) => {
    if (!o) document.documentElement.classList.remove('bsp-lock')
  },
)
</script>

<style>
html.bsp-lock {
  overflow: hidden;
}
</style>

<style scoped>
.bsp {
  position: fixed;
  inset: 0;
  z-index: 1080;
  display: flex;
  justify-content: center;
  align-items: flex-start;
  padding: 6vh 16px 16px;
}
.bsp__scrim {
  position: absolute;
  inset: 0;
  background: rgba(11, 11, 11, 0.72);
}
.bsp__panel {
  position: relative;
  width: min(720px, 100%);
  max-height: 86vh;
  display: flex;
  flex-direction: column;
  background: var(--rl-paper);
  border-top: 4px solid var(--rl-accent);
}
.bsp__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px 8px;
}
.bsp__title {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: 1.6rem;
  letter-spacing: 0.01em;
}
.bsp__close {
  border: 0;
  background: none;
  font-size: 2rem;
  line-height: 1;
  padding: 0 4px;
}
.bsp__field {
  position: relative;
  display: block;
  margin: 0 20px 4px;
}
.bsp__icon {
  position: absolute;
  left: 14px;
  top: 50%;
  width: 20px;
  height: 20px;
  transform: translateY(-50%);
  fill: none;
  stroke: var(--rl-ink);
  stroke-width: 2;
}
.bsp__input {
  width: 100%;
  border: 2px solid var(--rl-ink);
  padding: 14px 14px 14px 44px;
  font-size: 1.05rem;
  outline: none;
}
.bsp__input:focus {
  box-shadow: 0 0 0 3px var(--rl-accent);
}
.bsp__body {
  overflow-y: auto;
  padding: 12px 20px 8px;
  flex: 1;
  overscroll-behavior: contain;
}
.bsp__label {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  color: var(--rl-muted-2);
  margin-bottom: 8px;
}
.bsp__brands {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}
.bsp__brand {
  border: 1px solid var(--rl-line);
  background: var(--rl-paper);
  padding: 6px 10px;
  font-size: 0.9rem;
}
.bsp__brand span {
  font-family: var(--rl-font-mono);
  font-size: 11px;
  color: var(--rl-muted-2);
  margin-left: 2px;
}
.bsp__brand:hover {
  border-color: var(--rl-ink);
}
.bsp__group + .bsp__group {
  margin-top: 18px;
}
.bsp__brandhead {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.12em;
  border-bottom: 1px solid var(--rl-ink);
  padding-bottom: 6px;
  margin-bottom: 0;
}
.bsp__model {
  padding: 12px 0;
  border-bottom: 1px solid var(--rl-line);
}
.bsp__model.is-in {
  box-shadow: inset 3px 0 0 var(--rl-accent);
  padding-left: 10px;
}
.bsp__mhead {
  display: flex;
  gap: 12px;
  align-items: center;
  margin-bottom: 8px;
}
.bsp__thumb {
  width: 72px;
  height: 45px;
  object-fit: contain;
  background: #fff;
  flex-shrink: 0;
}
.bsp__thumb--none {
  background: var(--rl-mist);
}
.bsp__mname {
  font-weight: 600;
  margin: 0;
  line-height: 1.25;
}
.bsp__meta {
  margin: 0;
  font-size: 0.85rem;
  color: var(--rl-muted-2);
  font-style: italic;
}
.bsp__in {
  font-style: normal;
  color: var(--rl-ink);
  font-weight: 600;
}
.bsp__sizes {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding-left: 84px;
}
.bsp__size {
  min-width: 44px;
  height: 38px;
  padding: 0 10px;
  border: 1px solid var(--rl-ink);
  background: var(--rl-paper);
  font-family: var(--rl-font-mono);
  font-size: 13px;
}
.bsp__size:hover,
.bsp__size:focus-visible {
  background: var(--rl-accent);
}
.bsp__size.is-on {
  background: var(--rl-ink);
  color: var(--rl-accent);
}
.bsp__foot {
  margin: 0;
  padding: 10px 20px 14px;
  font-size: 0.8rem;
  color: var(--rl-muted-2);
  border-top: 1px solid var(--rl-line);
}
@media (max-width: 575.98px) {
  .bsp {
    padding: 0;
  }
  .bsp__panel {
    max-height: 100%;
    height: 100%;
  }
  .bsp__sizes {
    padding-left: 0;
  }
}
</style>
