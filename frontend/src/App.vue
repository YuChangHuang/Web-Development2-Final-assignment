<template>
  <div class="d-flex flex-column min-vh-100">
    <a href="#main" class="visually-hidden-focusable rl-skip">{{ $t('nav.skip') }}</a>
    <header class="rl-header" :class="{ 'rl-header--overlay': isHome }">
      <nav class="navbar navbar-expand-xl" :aria-label="$t('nav.main')">
        <div class="container-fluid">
          <router-link class="rl-brand" to="/">Ride Lab</router-link>
          <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarNav"
            aria-controls="navbarNav"
            aria-expanded="false"
            :aria-label="$t('nav.toggle')"
          >
            <span class="navbar-toggler-icon" />
          </button>
          <div id="navbarNav" class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto mb-2 mb-xl-0">
              <li class="nav-item">
                <router-link class="nav-link" to="/ranking">{{ $t('nav.findSize') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/body-measurements">{{ $t('nav.measurements') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/bikes">{{ $t('nav.catalogue') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/compare">
                  {{ $t('nav.compare') }}<span v-if="compare.count" class="rl-nav-count" :aria-label="$t('nav.bikesCount', { n: compare.count }, compare.count)">{{ compare.count }}</span>
                </router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/tyre-pressure">{{ $t('nav.tyre') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/video-check">{{ $t('nav.videoCheck') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/premium">{{ $t('nav.report') }}</router-link>
              </li>
              <li class="nav-item">
                <router-link class="nav-link" to="/my-bikes">{{ $t('nav.myBikes') }}</router-link>
              </li>
              <li v-if="auth.user && auth.isAdmin" class="nav-item">
                <router-link class="nav-link" to="/admin/stats">{{ $t('nav.admin') }}</router-link>
              </li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-xl-center">
              <li class="nav-item">
                <LanguageSwitcher />
              </li>
              <template v-if="!auth.user">
                <li class="nav-item">
                  <router-link class="nav-link" to="/login">{{ $t('nav.login') }}</router-link>
                </li>
                <li class="nav-item">
                  <router-link class="btn btn-accent btn-sm ms-xl-2 mt-2 mt-xl-0 d-inline-block" to="/register">{{ $t('nav.register') }}</router-link>
                </li>
              </template>
              <template v-else>
                <li class="nav-item">
                  <router-link to="/account" class="nav-link" :title="$t('nav.account')">
                    {{ auth.user.username }}<span v-if="auth.isPremium" class="rl-pass-badge">PASS</span>
                  </router-link>
                </li>
                <li class="nav-item">
                  <button type="button" class="nav-link" @click="onLogout">{{ $t('nav.logout') }}</button>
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
              {{ $t('footer.tagline') }}
            </p>
          </div>
          <div>
            <h2>{{ $t('footer.tools') }}</h2>
            <ul>
              <li><router-link to="/ranking">{{ $t('nav.findSize') }}</router-link></li>
              <li><router-link to="/compare">{{ $t('footer.compareBikes') }}</router-link></li>
              <li><router-link to="/tyre-pressure">{{ $t('nav.tyre') }}</router-link></li>
              <li><router-link to="/bikes">{{ $t('footer.catalogue') }}</router-link></li>
              <li><router-link to="/size-guide">{{ $t('footer.sizeGuides') }}</router-link></li>
              <li><router-link to="/premium">{{ $t('nav.report') }}</router-link></li>
              <li><router-link to="/my-bikes">{{ $t('nav.myBikes') }}</router-link></li>
            </ul>
          </div>
          <div>
            <h2>{{ $t('footer.about') }}</h2>
            <ul>
              <li><router-link to="/about">{{ $t('footer.aboutRideLab') }}</router-link></li>
              <li><router-link to="/methodology">{{ $t('footer.method') }}</router-link></li>
              <li><router-link to="/affiliate-disclosure">{{ $t('footer.affiliate') }}</router-link></li>
              <li><router-link to="/privacy">{{ $t('footer.privacy') }}</router-link></li>
              <li><router-link to="/terms">{{ $t('footer.terms') }}</router-link></li>
              <li v-if="!auth.user"><router-link to="/login">{{ $t('nav.login') }}</router-link></li>
              <li v-if="!auth.user"><router-link to="/register">{{ $t('nav.register') }}</router-link></li>
            </ul>
          </div>
        </div>
        <LanguageSwitcher inline class="rl-footer__langs" />
        <div class="rl-footer__wordmark" aria-hidden="true">Ride Lab</div>
        <div class="rl-footer__base">
          <span>&copy; {{ year }} Ride Lab</span>
          <span>{{ $t('footer.affiliateNote') }}</span>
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
import LanguageSwitcher from '@/components/LanguageSwitcher.vue'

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
.rl-footer__langs {
  margin: 28px 0 0;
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
