<template>
  <div class="d-flex flex-column min-vh-100">
    <nav class="navbar navbar-expand-lg">
      <div class="container-fluid px-3 py-2">
        <router-link class="navbar-brand" to="/">
          <strong>Ride Lab</strong>
        </router-link>
        <button
          class="navbar-toggler"
          type="button"
          data-bs-toggle="collapse"
          data-bs-target="#navbarNav"
          aria-controls="navbarNav"
          aria-expanded="false"
          aria-label="Toggle navigation"
        >
          <span class="navbar-toggler-icon" />
        </button>
        <div id="navbarNav" class="collapse navbar-collapse">
          <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            <li class="nav-item">
              <router-link class="nav-link" to="/ranking">Find my size</router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/body-measurements">My measurements</router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/bikes">Bike catalogue</router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/compare">Compare bikes</router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/tyre-pressure">Tyre pressure</router-link>
            </li>
            <template v-if="auth.user">
              <li class="nav-item">
                <router-link class="nav-link" to="/my-bikes">My bikes</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/premium">Premium</router-link>
              </li>
              <li v-if="auth.isAdmin" class="nav-item">
                <router-link class="nav-link" to="/admin/bikes">Admin</router-link>
              </li>
            </template>
          </ul>
          <ul class="navbar-nav ms-auto">
            <template v-if="!auth.user">
              <li class="nav-item">
                <router-link class="nav-link" to="/login">Login</router-link>
              </li>
              <li class="nav-item">
                <router-link class="btn btn-primary ms-lg-2 mt-2 mt-lg-0 d-inline-block" to="/register"> Register </router-link>
              </li>
            </template>
            <template v-else>
              <li class="nav-item d-flex align-items-center flex-wrap">
                <span class="navbar-text me-3 small">
                  <router-link to="/account" class="text-decoration-none text-dark" title="Your account">
                    <strong>{{ auth.user.username }}</strong>
                  </router-link>
                  <span v-if="auth.isPremium" class="badge bg-dark text-white ms-1">Premium</span>
                </span>
              </li>
              <li class="nav-item">
                <button type="button" class="nav-link btn btn-link text-dark text-decoration-none p-2" @click="onLogout">
                  Logout
                </button>
              </li>
            </template>
          </ul>
        </div>
      </div>
    </nav>

    <main class="flex-grow-1">
      <div class="container mt-3">
        <router-view />
      </div>
    </main>

    <footer class="mt-5">
      <div class="container">
        <div class="row py-4">
          <div class="col-md-4 mb-4">
            <h5>Ride Lab</h5>
            <p>Your comprehensive bike fitting and comparison tool. Find your perfect ride today.</p>
          </div>
          <div class="col-md-4 mb-4">
            <h5>Quick links</h5>
            <ul class="list-unstyled">
              <li><router-link to="/" class="text-decoration-none">Home</router-link></li>
              <li><router-link to="/bikes" class="text-decoration-none">Bike catalogue</router-link></li>
              <li><router-link to="/compare" class="text-decoration-none">Compare bikes</router-link></li>
              <li><router-link to="/ranking" class="text-decoration-none">Find my size</router-link></li>
              <li><router-link to="/tyre-pressure" class="text-decoration-none">Tyre pressure</router-link></li>
              <li v-if="auth.user">
                <router-link to="/my-bikes" class="text-decoration-none">My bikes</router-link>
              </li>
              <li v-if="!auth.user">
                <router-link to="/login" class="text-decoration-none">Login</router-link>
              </li>
              <li v-if="!auth.user">
                <router-link to="/register" class="text-decoration-none">Register</router-link>
              </li>
            </ul>
          </div>
          <div class="col-md-4 mb-4">
            <h5>About</h5>
            <p>Ride Lab helps cyclists find the perfect bike fit based on body measurements and geometry comparisons.</p>
            <ul class="list-unstyled">
              <li><router-link to="/about" class="text-decoration-none">About Ride Lab</router-link></li>
              <li><router-link to="/affiliate-disclosure" class="text-decoration-none">Affiliate disclosure</router-link></li>
              <li><router-link to="/privacy" class="text-decoration-none">Privacy policy</router-link></li>
              <li><router-link to="/terms" class="text-decoration-none">Terms of use</router-link></li>
            </ul>
          </div>
        </div>
        <hr />
        <div class="row pb-3">
          <div class="col-12 text-center">
            <p class="mb-0">&copy; {{ year }} Ride Lab. All rights reserved.</p>
            <p class="small mb-0 mt-1">
              Some shop links are affiliate links: we may earn a commission at no extra cost to you.
            </p>
          </div>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const year = computed(() => new Date().getFullYear())

onMounted(() => {
  auth.bootstrap()
})

function onLogout() {
  auth.logout()
  window.location.href = '/'
}
</script>
