import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getToken } from '@/api/client'

const routes = [
  { path: '/', name: 'home', component: () => import('@/views/HomeView.vue') },
  { path: '/bikes', name: 'bikes', component: () => import('@/views/BikesView.vue') },
  { path: '/bikes/:id', name: 'bike-detail', component: () => import('@/views/BikeDetailView.vue') },
  { path: '/compare', name: 'compare', component: () => import('@/views/CompareView.vue') },
  { path: '/tyre-pressure', name: 'tyre-pressure', component: () => import('@/views/TyrePressureView.vue') },
  { path: '/about', name: 'about', component: () => import('@/views/pages/AboutView.vue') },
  {
    path: '/affiliate-disclosure',
    name: 'affiliate-disclosure',
    component: () => import('@/views/pages/AffiliateDisclosureView.vue'),
  },
  { path: '/privacy', name: 'privacy', component: () => import('@/views/pages/PrivacyView.vue') },
  { path: '/terms', name: 'terms', component: () => import('@/views/pages/TermsView.vue') },
  { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue') },
  { path: '/register', name: 'register', component: () => import('@/views/RegisterView.vue') },
  {
    path: '/body-measurements',
    name: 'body-measurements',
    component: () => import('@/views/BodyMeasurementsView.vue'),
  },
  {
    path: '/my-bikes',
    name: 'my-bikes',
    component: () => import('@/views/MyBikesView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/my-bikes/:id',
    name: 'my-bike-detail',
    component: () => import('@/views/MyBikeDetailView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/account',
    name: 'account',
    component: () => import('@/views/AccountView.vue'),
    meta: { requiresAuth: true },
  },
  { path: '/premium', name: 'premium', component: () => import('@/views/PremiumView.vue') },
  {
    path: '/reports/:id(\\d+)',
    name: 'report',
    component: () => import('@/views/ReportView.vue'),
    meta: { requiresAuth: true },
  },
  {
    path: '/admin/bikes',
    name: 'admin-bikes',
    component: () => import('@/views/AdminBikesView.vue'),
    meta: { requiresAuth: true, requiresAdmin: true },
  },
  {
    path: '/ranking',
    name: 'ranking',
    component: () => import('@/views/RankingView.vue'),
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue') },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()
  if (!auth.user && getToken()) {
    await auth.fetchMe()
  }
  if (to.meta.requiresAuth && !auth.user) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }
  if (to.meta.requiresAdmin && auth.user?.role !== 'admin') {
    return { name: 'home' }
  }
  return true
})

export default router
