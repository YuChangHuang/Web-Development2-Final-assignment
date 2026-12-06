<template>
  <PageHeader :eyebrow="t('footer.sizeGuides')" :title="t('sg.title')">
    <template #lead>
      {{ t('sg.indexLead') }}
      <i18n-t keypath="sg.useFind" scope="global"><template #link><router-link to="/ranking" class="text-white">{{ t('nav.findSize') }}</router-link></template></i18n-t>
    </template>
  </PageHeader>
  <div>
    <p v-if="loading" class="text-secondary">{{ t('common.loading') }}</p>
    <div v-else-if="error" class="alert alert-danger">{{ error }}</div>
    <template v-else>
      <section v-for="group in groups" :key="group.key" class="mb-5">
        <span class="rl-eyebrow">{{ t('sg.models', { n: group.items.length }, group.items.length) }}</span>
        <h2 class="sgi-h2">{{ t('rep.blockTitle.' + group.key) }}</h2>
        <div class="row g-3">
          <div v-for="m in group.items" :key="m.slug" class="col-sm-6 col-lg-4">
            <router-link :to="`/size-guide/${m.slug}`" class="sgi-card">
              <span class="sgi-card__brand">{{ m.brand }}</span>
              <span class="sgi-card__name">{{ m.name.slice(m.brand.length + 1) }}</span>
              <span class="sgi-card__meta">{{ te('common.category.' + m.category) ? t('common.category.' + m.category) : m.category }} · {{ t('sg.sizes', { n: m.sizes }, m.sizes) }}</span>
            </router-link>
          </div>
        </div>
      </section>
    </template>
    <BikeRequestForm />
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import BikeRequestForm from '@/components/BikeRequestForm.vue'
import { computed, onMounted, ref } from 'vue'
import api from '@/api/client'

const { t, te } = useI18n()

const models = ref([])
const loading = ref(true)
const error = ref('')
const LABELS = { road: '', gravel: '', mtb: '' }

const groups = computed(() =>
  Object.entries(LABELS)
    .map(([key, label]) => ({ key, label, items: models.value.filter((m) => m.discipline === key) }))
    .filter((g) => g.items.length),
)

onMounted(async () => {
  try {
    models.value = (await api.get('/api/size-guides')).data.data || []
  } catch {
    error.value = t('sg.loadFailed')
  } finally {
    loading.value = false
  }
})
</script>

<style scoped>
.sgi-h2 {
  margin: 6px 0 16px;
  font-family: var(--rl-font-display);
  font-style: italic;
  font-weight: 800;
  text-transform: uppercase;
  font-size: clamp(28px, 3.2vw, 40px);
}
.sgi-card {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: 18px 20px;
  border: 1px solid var(--rl-line);
  color: var(--rl-ink);
  text-decoration: none;
  height: 100%;
  transition: border-color 0.15s;
}
.sgi-card:hover {
  border-color: var(--rl-ink);
}
.sgi-card__brand {
  font-family: var(--rl-font-mono);
  font-size: 12px;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: var(--rl-muted-2);
}
.sgi-card__name {
  font-family: var(--rl-font-display);
  font-weight: 800;
  font-style: italic;
  text-transform: uppercase;
  font-size: 24px;
  line-height: 1;
}
.sgi-card__meta {
  font-size: 13px;
  color: var(--rl-muted);
}
</style>
