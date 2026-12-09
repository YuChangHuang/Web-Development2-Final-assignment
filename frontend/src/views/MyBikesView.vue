<template>
  <PageHeader :eyebrow="t('mb.eyebrow')" :title="t('nav.myBikes')">
    <template #lead>{{ t('mb.lead') }}
        <span v-if="auth.user" class="d-block mt-1">
          {{ auth.isPremium ? t('mb.passLimit') : t('mb.freeLimit') }}
        </span></template>
  </PageHeader>
  <MyBikesGuest v-if="!auth.user" />
  <div v-else class="row">
    <div class="col-lg-8">

      <div class="mb-4">
        <button type="button" class="btn btn-primary" @click="showForm = !showForm">
          {{ showForm ? t('common.cancel') : t('mb.addSetup') }}
        </button>
      </div>

      <form v-if="showForm" class="card mb-4" @submit.prevent="create">
        <div class="card-body">
          <h2 class="h6 mb-2">{{ t('mb.newSetup') }}</h2>
          <p class="small text-secondary mb-3">
            {{ t('mb.newHelp') }}
          </p>
          <MyBikeSetupFields
            v-model="form"
            :catalogue="catalogue"
            :catalogue-loading="catalogueLoading"
            :disabled="false"
          />
          <div v-if="formError" class="alert alert-danger py-2 mt-3">{{ formError }}</div>
          <button type="submit" class="btn btn-primary mt-2" :disabled="catalogueLoading">{{ t('mb.saveSetup') }}</button>
        </div>
      </form>

      <div v-if="error" class="alert alert-danger">{{ error }}</div>

      <p v-if="loading" class="text-secondary mb-4">{{ t('mb.loadingSetups') }}</p>
      <p
        v-else-if="!error && items.length === 0"
        class="text-secondary border border-secondary border-opacity-25 p-4 mb-0"
      >
        <i18n-t keypath="mb.none" scope="global"><template #btn><strong>{{ t('mb.addSetup') }}</strong></template></i18n-t>
      </p>

      <ul v-else-if="items.length > 0" class="list-unstyled mb-0">
        <li v-for="m in items" :key="m.id" class="card mb-3 overflow-hidden">
          <div class="row g-0">
            <div class="col-4 col-sm-3">
              <router-link
                :to="'/my-bikes/' + m.id"
                class="d-block ratio ratio-4x3 bg-white text-decoration-none border-end my-bike-thumb"
              >
                <img
                  v-if="m.display_image_url"
                  :src="m.display_image_url"
                  :alt="bikeAlt(m)"
                  class="my-bike-thumb-img"
                  loading="lazy"
                  decoding="async"
                />
                <div
                  v-else
                  class="d-flex align-items-center justify-content-center h-100 text-secondary small px-1 text-center"
                >
                  {{ t('mb.noImage') }}
                </div>
              </router-link>
            </div>
            <div class="col">
              <div class="card-body d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div class="min-w-0 flex-grow-1">
                  <router-link :to="'/my-bikes/' + m.id" class="text-decoration-none text-dark">
                    <h2 class="h6 mb-2">{{ m.nickname || t('mb.untitled') }}</h2>
                  </router-link>
                  <p v-if="m.bike" class="small text-secondary mb-1 fw-medium">{{ m.bike.brand }} {{ m.bike.model }}</p>
                  <p v-if="m.build" class="small mb-1">
                    {{ m.build.build_name }}
                    <span v-if="m.modified_count" class="badge ms-1" style="background:#d9480f">{{ t('mb.changed', { n: m.modified_count }) }}</span>
                    <span v-else class="badge text-bg-light ms-1">{{ t('mb.stock') }}</span>
                  </p>
                  <p v-if="bikeSpecLine(m)" class="small text-secondary mb-1">{{ bikeSpecLine(m) }}</p>
                  <p v-else-if="!m.bike" class="small text-secondary mb-1">
                    {{ t('mb.standalone') }}
                  </p>
                  <p v-if="bikeDateLine(m)" class="small text-secondary mb-1">{{ bikeDateLine(m) }}</p>
                  <p v-if="m.notes" class="small text-secondary mb-0">{{ m.notes }}</p>
                </div>
                <button
                  type="button"
                  class="btn btn-outline-danger btn-sm flex-shrink-0"
                  @click.prevent="del(m.id)"
                >
                  {{ t('common.delete') }}
                </button>
              </div>
            </div>
          </div>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { onMounted, reactive, ref, watch } from 'vue'
import { bikeYears } from '@/utils/catalogueBikeLabel'
import api from '@/api/client'
import MyBikeSetupFields from '@/components/MyBikeSetupFields.vue'
import MyBikesGuest from '@/components/MyBikesGuest.vue'
import { useAuthStore } from '@/stores/auth'
import { emptyMyBikeForm, myBikeFormToPayload } from '@/utils/myBikeForm'

const { t, te } = useI18n()

function bikeAlt(m) {
  return m.nickname || [m.bike?.brand, m.bike?.model, m.build?.build_name].filter(Boolean).join(' ')
}

const auth = useAuthStore()
const items = ref([])
const loading = ref(true)
const error = ref('')
const showForm = ref(false)
const formError = ref('')
const catalogue = ref(null)
const catalogueLoading = ref(false)
const form = reactive(emptyMyBikeForm())

async function loadCatalogueForForm() {
  if (catalogue.value) return
  catalogueLoading.value = true
  try {
    const { data } = await api.get('/api/bike-builds')
    catalogue.value = data
  } catch {
    catalogue.value = null
  } finally {
    catalogueLoading.value = false
  }
}

watch(showForm, (open) => {
  if (open) loadCatalogueForForm()
})

/** Uses effective_* from API (your overrides or catalogue). */
function bikeSpecLine(m) {
  if (!m) return ''
  const parts = []
  const bk = m.bike
  if (bk?.category) {
    const c = String(bk.category).replace(/_/g, ' ')
    parts.push(te(`common.category.${bk.category}`) ? t(`common.category.${bk.category}`) : c.charAt(0).toUpperCase() + c.slice(1).toLowerCase())
  }
  if (bk?.year != null) parts.push(bikeYears(bk))
  if (bk?.frame_size) parts.push(t('mb.frame', { size: bk.frame_size }))
  const stack = m.effective_stack_mm ?? m.stack_mm ?? bk?.stack_mm
  const reach = m.effective_reach_mm ?? m.reach_mm ?? bk?.reach_mm
  if (stack != null && reach != null) {
    parts.push(`${t('geo.stack')} ${stack} mm / ${t('geo.reach')} ${reach} mm`)
  } else if (stack != null) {
    parts.push(`${t('geo.stack')} ${stack} mm`)
  } else if (reach != null) {
    parts.push(`${t('geo.reach')} ${reach} mm`)
  }
  return parts.join(' · ')
}

function bikeDateLine(m) {
  if (!m) return ''
  const p = []
  if (m.purchased_on) p.push(t('mb.purchased', { date: m.purchased_on }))
  if (m.last_service_on) p.push(t('mb.service', { date: m.last_service_on }))
  return p.join(' · ')
}

async function load() {
  if (!auth.user) return // visitors see the intro instead
  error.value = ''
  loading.value = true
  try {
    const { data } = await api.get('/api/my-bikes')
    items.value = data.data
  } catch (e) {
    error.value = e.response?.data?.error || t('mb.loadFailed')
  } finally {
    loading.value = false
  }
}

async function create() {
  formError.value = ''
  try {
    await api.post('/api/my-bikes', myBikeFormToPayload(form))
    showForm.value = false
    Object.assign(form, emptyMyBikeForm())
    await load()
    await auth.fetchMe()
  } catch (e) {
    formError.value = e.response?.data?.error || t('mb.createFailed')
  }
}

async function del(id) {
  if (!confirm(t('mb.confirmDelete'))) return
  await api.delete(`/api/my-bikes/${id}`)
  await load()
}

onMounted(load)
watch(() => auth.user?.id, (id) => id && load())
</script>

<style scoped>
.my-bike-thumb {
  min-height: 100%;
}
.my-bike-thumb-img {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  object-fit: contain;
  object-position: center;
  padding: 6px;
  box-sizing: border-box;
}
</style>
