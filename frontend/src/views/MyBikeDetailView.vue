<template>
  <PageHeader compact :eyebrow="t('mbd.eyebrow')" :title="item ? item.nickname || t('mbd.untitled') : t('mbd.myBike')">
    <template #aside>
      <router-link to="/my-bikes" class="rl-back">{{ t('mbd.back') }}</router-link>
    </template>
  </PageHeader>
  <div class="row">
    <div class="col-lg-10">

      <div v-if="loading" class="text-secondary">{{ t('common.loading') }}</div>
      <div v-else-if="err" class="alert alert-danger">{{ err }}</div>

      <template v-else-if="item">
        <p v-if="item.bike" class="small text-secondary mb-3">
          {{ t('mbd.baseline') }}
          <router-link :to="bikePath(item.bike)" class="text-decoration-none">
            {{ item.bike.brand }} {{ item.bike.model }}
          </router-link>
        </p>

        <div class="card mb-4">
          <div class="card-body">
            <h2 class="h6 mb-3">{{ t('mbd.glance') }}</h2>
            <dl class="row small mb-0">
              <dt class="col-sm-4 text-secondary">{{ t('mbd.build') }}</dt>
              <dd class="col-sm-8 mb-2">
                <template v-if="item.build">
                  {{ item.build.build_name }}, {{ t('rep.sizeLower', { size: item.build.frame_size }) }}
                  <span v-if="item.modified_count" class="badge ms-1" style="background:#d9480f">{{ t('mbd.partsChanged', { n: item.modified_count }, item.modified_count) }}</span>
                  <span v-else class="badge text-bg-light ms-1">{{ t('mbd.allStock') }}</span>
                </template>
                <template v-else>{{ t('mbd.byYou') }}</template>
              </dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.effStack') }}</dt>
              <dd class="col-sm-8 mb-2">{{ fmtMm(item.effective_stack_mm) }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.effReach') }}</dt>
              <dd class="col-sm-8 mb-2">{{ fmtMm(item.effective_reach_mm) }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.angles') }}</dt>
              <dd class="col-sm-8 mb-2">{{ fmtAngles(item) }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.dates') }}</dt>
              <dd class="col-sm-8 mb-2">{{ fmtDates(item) }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.weight') }}</dt>
              <dd class="col-sm-8 mb-2">{{ item.weight_kg != null ? `${item.weight_kg} kg` : '—' }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.groupset') }}</dt>
              <dd class="col-sm-8 mb-2">{{ fmtParts(item) }}</dd>
              <dt class="col-sm-4 text-secondary">{{ t('mbd.fit') }}</dt>
              <dd class="col-sm-8 mb-0">{{ fmtFit(item) }}</dd>
            </dl>
          </div>
        </div>

        <div class="ratio ratio-4x3 bg-white border mb-3 overflow-hidden detail-photo">
          <div class="d-flex align-items-center justify-content-center p-2 h-100">
            <img
              v-if="item.display_image_url"
              :src="item.display_image_url"
              :alt="item.nickname || [item.bike?.brand, item.bike?.model, item.build?.build_name].filter(Boolean).join(' ') || t('rep.bike')"
              class="detail-photo-img"
            />
            <span v-else class="text-secondary">{{ t('mb.noImage') }}</span>
          </div>
        </div>

        <p class="small text-secondary mb-2">
          {{ t('mbd.upload') }}
        </p>
        <div class="mb-4">
          <input
            type="file"
            accept="image/jpeg,image/png,image/gif,image/webp"
            class="form-control form-control-sm"
            style="max-width: 22rem"
            :disabled="uploading"
            @change="uploadFile"
          />
          <div v-if="uploadErr" class="alert alert-danger py-2 small mt-2 mb-0">{{ uploadErr }}</div>
        </div>
        <div v-if="item.image_url" class="mb-4">
          <button type="button" class="btn btn-outline-secondary btn-sm" :disabled="saving" @click="removeCustomImage">
            {{ t('mbd.removePhoto') }}
          </button>
        </div>

        <form class="card mb-4" @submit.prevent="save">
          <div class="card-body">
            <h2 class="h6 mb-2">{{ t('mbd.edit') }}</h2>
            <p class="small text-secondary mb-3">
              {{ t('mbd.editHelp') }}
            </p>
            <MyBikeSetupFields
              v-model="form"
              :catalogue="catalogue"
              :catalogue-loading="catalogueLoading"
              :disabled="saving"
            />
            <div v-if="saveErr" class="alert alert-danger py-2 mt-3">{{ saveErr }}</div>
            <button type="submit" class="btn btn-primary mt-2" :disabled="saving || catalogueLoading">{{ t('mbd.saveChanges') }}</button>
          </div>
        </form>

        <button type="button" class="btn btn-outline-danger btn-sm" :disabled="saving" @click="removeSetup">
          {{ t('mbd.deleteSetup') }}
        </button>
      </template>
    </div>
  </div>
</template>

<script setup>
import { useI18n } from 'vue-i18n'
import { bikePath } from '@/utils/seo'
import { reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import api from '@/api/client'
import MyBikeSetupFields from '@/components/MyBikeSetupFields.vue'
import { emptyMyBikeForm, myBikeFormToPayload, syncMyBikeFormFromApi } from '@/utils/myBikeForm'

const { t } = useI18n()

const route = useRoute()
const router = useRouter()

const item = ref(null)
const loading = ref(true)
const err = ref('')
const uploading = ref(false)
const uploadErr = ref('')
const saving = ref(false)
const saveErr = ref('')
const catalogue = ref(null)
const catalogueLoading = ref(false)
const form = reactive(emptyMyBikeForm())

function fmtMm(v) {
  if (v == null) return '—'
  return `${v} mm`
}

function fmtAngles(it) {
  const h = it.effective_head_tube_angle ?? it.head_tube_angle ?? it.bike?.head_tube_angle
  const s = it.effective_seat_tube_angle ?? it.seat_tube_angle ?? it.bike?.seat_tube_angle
  if (h == null && s == null) return '—'
  const parts = []
  if (h != null) parts.push(`${h}°`)
  if (s != null) parts.push(`${s}°`)
  return parts.join(' / ')
}

function fmtDates(it) {
  const p = []
  if (it.purchased_on) p.push(t('mb.purchased', { date: it.purchased_on }))
  if (it.last_service_on) p.push(t('mb.service', { date: it.last_service_on }))
  return p.length ? p.join(' · ') : '—'
}

function fmtParts(it) {
  const p = []
  if (it.groupset) p.push(it.groupset)
  if (it.wheelset) p.push(it.wheelset)
  if (it.tires) p.push(it.tires)
  return p.length ? p.join(' · ') : '—'
}

function fmtFit(it) {
  const p = []
  if (it.crank_length_mm != null) p.push(`${t('parts.crank')} ${it.crank_length_mm} mm`)
  if (it.stem_length_mm != null) p.push(`${t('parts.stem')} ${it.stem_length_mm} mm`)
  if (it.handlebar_width_mm != null) p.push(`${t('mbd.bar')} ${it.handlebar_width_mm} mm`)
  return p.length ? p.join(' · ') : '—'
}

async function loadCatalogue() {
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

function syncFormFromItem() {
  if (!item.value) return
  syncMyBikeFormFromApi(form, item.value)
}

async function load() {
  err.value = ''
  item.value = null
  loading.value = true
  const id = route.params.id
  try {
    const { data } = await api.get(`/api/my-bikes/${id}`)
    item.value = data
    syncFormFromItem()
    await loadCatalogue()
  } catch (e) {
    err.value = e.response?.data?.error || t('mb.loadFailed')
  } finally {
    loading.value = false
  }
}

async function uploadFile(e) {
  const file = e.target?.files?.[0]
  if (!file) return
  uploadErr.value = ''
  uploading.value = true
  try {
    const fd = new FormData()
    fd.append('image', file)
    const { data } = await api.post(`/api/my-bikes/${route.params.id}/image`, fd)
    item.value = data
    syncFormFromItem()
  } catch (e) {
    uploadErr.value = e.response?.data?.error || t('mbd.uploadFailed')
  } finally {
    uploading.value = false
    e.target.value = ''
  }
}

async function removeCustomImage() {
  saveErr.value = ''
  saving.value = true
  try {
    const { data } = await api.put(`/api/my-bikes/${route.params.id}`, { image_url: null })
    item.value = data
    syncFormFromItem()
  } catch (e) {
    saveErr.value = e.response?.data?.error || t('mbd.removeFailed')
  } finally {
    saving.value = false
  }
}

async function save() {
  saveErr.value = ''
  saving.value = true
  const id = route.params.id
  try {
    const { data } = await api.put(`/api/my-bikes/${id}`, myBikeFormToPayload(form))
    item.value = data
    syncFormFromItem()
  } catch (e) {
    saveErr.value = e.response?.data?.error || t('meas.saveFailed')
  } finally {
    saving.value = false
  }
}

async function removeSetup() {
  if (!confirm(t('mb.confirmDelete'))) return
  saving.value = true
  try {
    await api.delete(`/api/my-bikes/${route.params.id}`)
    router.push('/my-bikes')
  } catch (e) {
    saveErr.value = e.response?.data?.error || t('meas.deleteFailed')
  } finally {
    saving.value = false
  }
}

watch(
  () => route.params.id,
  () => load(),
  { immediate: true },
)
</script>

<style scoped>
.detail-photo {
  max-width: 28rem;
}
.detail-photo-img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  object-position: center;
}
</style>
