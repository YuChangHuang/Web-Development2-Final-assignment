<template>
  <div class="row">
    <div class="col-12">
      <div class="hero-section fade-in">
        <h1>Welcome to Ride Lab</h1>
        <p class="lead">Your comprehensive bike fitting and comparison tool.</p>
      </div>

      <template v-if="!auth.user">
        <div class="alert alert-info fade-in">
          <h4 class="h6">Get started</h4>
          <p class="mb-0">
            Please <router-link to="/login">login</router-link> or <router-link to="/register">register</router-link> to access
            rankings, saved measurements, and personal bike setups. You can still browse the catalogue, compare bikes, and use
            the tyre pressure tool as a guest where noted.
          </p>
        </div>
      </template>

      <template v-else>
        <div class="row mt-4">
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">Body measurements</h5>
                <p class="card-text">Enter your body measurements to get personalized bike fit recommendations.</p>
                <router-link to="/body-measurements" class="btn btn-primary mt-auto">Manage measurements</router-link>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">My bikes</h5>
                <p class="card-text">Manage your bike collection and compare geometries.</p>
                <router-link to="/my-bikes" class="btn btn-primary mt-auto">View my bikes</router-link>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">Compare bikes</h5>
                <p class="card-text">Compare two or three bikes side by side to see geometry differences.</p>
                <router-link to="/compare" class="btn btn-primary mt-auto">Compare now</router-link>
              </div>
            </div>
          </div>
        </div>
        <div class="row mt-2">
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">Bike rankings</h5>
                <p class="card-text">See which bikes fit you best based on your measurements.</p>
                <router-link to="/ranking" class="btn btn-primary mt-auto">View rankings</router-link>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">Tyre pressure</h5>
                <p class="card-text">Calculate optimal tyre pressure based on your weight and setup.</p>
                <router-link to="/tyre-pressure" class="btn btn-primary mt-auto">Calculate</router-link>
              </div>
            </div>
          </div>
          <div class="col-md-4 mb-4 fade-in">
            <div class="card bike-card h-100">
              <div class="card-body d-flex flex-column">
                <h5 class="card-title">Bike catalogue</h5>
                <p class="card-text">Browse and filter road bikes by brand, category, and geometry.</p>
                <router-link to="/bikes" class="btn btn-primary mt-auto">Browse catalogue</router-link>
              </div>
            </div>
          </div>
        </div>
      </template>

      <div v-if="!auth.user" class="row mt-4">
        <div class="col-md-4 mb-4 fade-in">
          <div class="card bike-card h-100">
            <div class="card-body d-flex flex-column">
              <h5 class="card-title">Bike catalogue</h5>
              <p class="card-text">Search and filter bikes — no login required.</p>
              <router-link to="/bikes" class="btn btn-primary mt-auto">Browse</router-link>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4 fade-in">
          <div class="card bike-card h-100">
            <div class="card-body d-flex flex-column">
              <h5 class="card-title">Compare bikes</h5>
              <p class="card-text">Pick 2–3 bikes and compare geometry.</p>
              <router-link to="/compare" class="btn btn-primary mt-auto">Compare</router-link>
            </div>
          </div>
        </div>
        <div class="col-md-4 mb-4 fade-in">
          <div class="card bike-card h-100">
            <div class="card-body d-flex flex-column">
              <h5 class="card-title">Tyre pressure</h5>
              <p class="card-text">Quick estimates with guest weight input.</p>
              <router-link to="/tyre-pressure" class="btn btn-primary mt-auto">Calculate</router-link>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>
