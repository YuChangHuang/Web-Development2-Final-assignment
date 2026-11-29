<template>
  <div class="row">
    <div class="col-12">
      <div class="hero-section fade-in">
        <h1>Find the bike size that fits you</h1>
        <p class="lead">
          Enter your height and inseam, and see which size of 20 popular road, gravel and mountain bikes fits you best,
          using the brands' own geometry. Free, no account needed.
        </p>
        <router-link :to="fitLink" class="btn btn-primary">Find my size</router-link>
      </div>

      <div class="row mt-4">
        <div v-for="c in cards" :key="c.to" class="col-md-6 col-lg-3 mb-4 fade-in">
          <div class="card bike-card h-100">
            <div class="card-body d-flex flex-column">
              <h2 class="h5 card-title">{{ c.title }}</h2>
              <p class="card-text">{{ c.text }}</p>
              <router-link :to="c.to" class="btn btn-primary mt-auto">{{ c.button }}</router-link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { loadGuestMeasurements } from '@/utils/measurements'

const auth = useAuthStore()

// Straight to the results when we already have measurements; otherwise to the form.
const fitLink = computed(() => (auth.user || loadGuestMeasurements() ? '/ranking' : '/body-measurements'))

const cards = computed(() => {
  const list = [
    { title: 'Find my size', text: 'The best size of every bike for your body, with the reasons.', to: fitLink.value, button: 'Find my size' },
    { title: 'Compare bikes', text: 'Put two or three bikes side by side and see how each one fits you.', to: '/compare', button: 'Compare' },
    { title: 'Tyre pressure', text: 'Front and rear starting pressure for your weight, tyres and roads.', to: '/tyre-pressure', button: 'Calculate' },
    { title: 'Bike catalogue', text: 'Geometry for every size, straight from the manufacturers.', to: '/bikes', button: 'Browse' },
  ]
  if (auth.user) {
    list.push({ title: 'My bikes', text: 'Keep track of your own bikes and their setup.', to: '/my-bikes', button: 'View my bikes' })
  }
  return list
})
</script>
