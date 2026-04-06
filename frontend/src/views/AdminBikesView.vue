<template>
  <div>
    <h1 class="h2 mb-2">Admin — catalogue bikes</h1>
    <p class="text-secondary small mb-4">Create, update, or delete bikes in the public catalogue.</p>

    <form class="card mb-4" @submit.prevent="save">
      <div class="card-body row g-2">
        <div class="col-md-6">
          <input v-model="form.brand" placeholder="Brand *" required class="form-control" />
        </div>
        <div class="col-md-6">
          <input v-model="form.model" placeholder="Model *" required class="form-control" />
        </div>
        <div class="col-md-6">
          <input v-model="form.category" placeholder="Category (race, aero, endurance…)" class="form-control" />
        </div>
        <div class="col-md-6">
          <input v-model.number="form.year" type="number" placeholder="Year" class="form-control" />
        </div>
        <div class="col-md-6">
          <input v-model.number="form.stack_mm" type="number" placeholder="Stack mm" class="form-control" />
        </div>
        <div class="col-md-6">
          <input v-model.number="form.reach_mm" type="number" placeholder="Reach mm" class="form-control" />
        </div>
        <div class="col-12">
          <input v-model="form.image_url" placeholder="Image URL" class="form-control" />
        </div>
        <div class="col-12 d-flex gap-2 flex-wrap">
          <button type="submit" class="btn btn-primary btn-sm">{{ editingId ? 'Update' : 'Create' }}</button>
          <button v-if="editingId" type="button" class="btn btn-secondary btn-sm" @click="reset">Cancel edit</button>
        </div>
        <div v-if="msg" class="col-12 small text-success">{{ msg }}</div>
        <div v-if="error" class="col-12 alert alert-danger py-2 mb-0">{{ error }}</div>
      </div>
    </form>

    <div class="table-responsive border">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>ID</th>
            <th>Bike</th>
            <th>Category</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="b in list" :key="b.id">
            <td>{{ b.id }}</td>
            <td>{{ b.brand }} {{ b.model }}</td>
            <td>{{ b.category }}</td>
            <td class="text-end">
              <button type="button" class="btn btn-link btn-sm p-0 me-2" @click="edit(b)">Edit</button>
              <button type="button" class="btn btn-link btn-sm p-0 text-danger" @click="del(b)">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import api from '@/api/client'

const list = ref([])
const form = reactive({
  brand: '',
  model: '',
  category: 'road',
  year: null,
  stack_mm: null,
  reach_mm: null,
  image_url: '',
})
const editingId = ref(null)
const msg = ref('')
const error = ref('')

async function load() {
  const { data } = await api.get('/api/bikes', { params: { per_page: 100 } })
  list.value = data.data
}

function reset() {
  editingId.value = null
  Object.assign(form, {
    brand: '',
    model: '',
    category: 'road',
    year: null,
    stack_mm: null,
    reach_mm: null,
    image_url: '',
  })
}

function edit(b) {
  editingId.value = b.id
  Object.assign(form, {
    brand: b.brand,
    model: b.model,
    category: b.category || 'road',
    year: b.year,
    stack_mm: b.stack_mm,
    reach_mm: b.reach_mm,
    image_url: b.image_url || '',
  })
}

async function save() {
  msg.value = ''
  error.value = ''
  try {
    const payload = { ...form }
    if (editingId.value) {
      await api.put(`/api/bikes/${editingId.value}`, payload)
      msg.value = 'Updated.'
    } else {
      await api.post('/api/bikes', payload)
      msg.value = 'Created.'
    }
    reset()
    await load()
  } catch (e) {
    error.value = e.response?.data?.error || 'Save failed'
  }
}

async function del(b) {
  if (!confirm(`Delete ${b.brand} ${b.model}?`)) return
  await api.delete(`/api/bikes/${b.id}`)
  await load()
}

onMounted(load)
</script>
