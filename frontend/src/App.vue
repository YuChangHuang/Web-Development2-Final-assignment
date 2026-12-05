<template>
  <div class="d-flex flex-column min-vh-100">
    <a href="#main" class="visually-hidden-focusable rl-skip">Skip to content</a>
    <header class="rl-header" :class="{ 'rl-header--overlay': isHome }">
      <nav class="navbar navbar-expand-lg" aria-label="Main">
        <div class="container-fluid">
          <router-link class="rl-brand" to="/">Ride Lab</router-link>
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
                <router-link class="nav-link" to="/bikes">Catalogue</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/compare">
                  Compare<span v-if="compare.count" class="rl-nav-count" :aria-label="`${compare.count} bikes`">{{ compare.count }}</span>
                </router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/tyre-pressure">Tyre pressure</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/premium">Sizing report</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/my-bikes">My bikes</router-link>
              </li>
              <li v-if="auth.user && auth.isAdmin" class="nav-item">
                <router-link class="nav-link" to="/admin/stats">Admin</router-link>
              </li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-lg-center">
              <template v-if="!auth.user">
                <li class="nav-item">
                  <router-link class="nav-link" to="/login">Log in</router-link>
                </li>
                <li class="nav-item">
                  <router-link class="btn btn-accent btn-sm ms-lg-2 mt-2 mt-lg-0 d-inline-block" to="/register">Register</router-link>
                </li>
              </template>
              <template v-else>
                <li class="nav-item">
                  <router-link to="/account" class="nav-link" title="Your account">
                    {{ auth.user.username }}<span v-if="auth.isPremium" class="rl-pass-badge">PASS</span>
                  </router-link>
                </li>
                <li class="nav-item">
                  <button type="button" class="nav-link" @click="onLogout">Log out</button>
                </li>
              </template>
            </ul>
          </div>
        </div>
      </nav>
    </header>

    <main id="main" class="flex-grow-1">
      <router-view v-if="isHome" />
      <div v-else class="container rl-page">
        <router-view />
      </div>
    </main>

    <CompareTray />

    <footer class="rl-footer">
      <div class="rl-footer__inner">
        <div class="rl-footer__cols">
          <div>
            <h2>Ride Lab</h2>
            <p class="mb-0" style="max-width: 300px">
              Find the bike size that fits you, from the brands' own geometry. Free, no account needed.
            </p>
          </div>
          <div>
            <h2>Tools</h2>
            <ul>
              <li><router-link to="/ranking">Find my size</router-link></li>
              <li><router-link to="/compare">Compare bikes</router-link></li>
              <li><router-link to="/tyre-pressure">Tyre pressure</router-link></li>
              <li><router-link to="/bikes">Bike catalogue</router-link></li>
              <li><router-link to="/size-guide">Size guides</router-link></li>
              <li><router-link to="/premium">Sizing report</router-link></li>
              <li><router-link to="/my-bikes">My bikes</router-link></li>
            </ul>
          </div>
          <div>
            <h2>About</h2>
            <ul>
              <li><router-link to="/about">About Ride Lab</router-link></li>
              <li><router-link to="/methodology">How we size bikes</router-link></li>
              <li><router-link to="/affiliate-disclosure">Affiliate disclosure</router-link></li>
              <li><router-link to="/privacy">Privacy policy</router-link></li>
              <li><router-link to="/terms">Terms of use</router-link></li>
              <li v-if="!auth.user"><router-link to="/login">Log in</router-link></li>
              <li v-if="!auth.user"><router-link to="/register">Register</router-link></li>
            </ul>
          </div>
        </div>
        <div class="rl-footer__wordmark" aria-hidden="true">Ride Lab</div>
        <div class="rl-footer__base">
          <span>&copy; {{ year }} Ride Lab</span>
          <span>Some shop links are affiliate links. They never change which size we recommend.</span>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useCompareStore } from '@/stores/compare'
import CompareTray from '@/components/CompareTray.vue'

const auth = useAuthStore()
const compare = useCompareStore()
const route = useRoute()
const isHome = computed(() => route.name === 'home')
const year = computed(() => new Date().getFullYear())

onMounted(() => {
  auth.bootstrap()
})

function onLogout() {
  auth.logout()
  window.location.href = '/'
}
</script>

<style>
.rl-nav-count {
  display: inline-grid;
  place-items: center;
  min-width: 18px;
  height: 18px;
  margin-left: 5px;
  padding: 0 4px;
  background: var(--rl-accent);
  color: var(--rl-ink);
  font-family: var(--rl-font-mono);
  font-size: 11px;
  font-weight: 700;
  vertical-align: 1px;
}
.rl-skip {
  position: absolute;
  z-index: 50;
  left: 16px;
  top: 8px;
  background: var(--rl-accent);
  color: var(--rl-ink);
  padding: 8px 12px;
}
</style>
