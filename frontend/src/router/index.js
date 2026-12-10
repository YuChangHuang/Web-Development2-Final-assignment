import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { getToken } from '@/api/client'
import { setPageMeta } from '@/utils/seo'
import { track } from '@/utils/track'
import { t, te, onLocaleChange } from '@/i18n'

const routes = [
  { path: '/', name: 'home', component: () => import('@/views/HomeView.vue') },
  { path: '/bikes', name: 'bikes', component: () => import('@/views/BikesView.vue'), meta: { title: 'Bike geometry catalogue', description: 'Stack, reach and angles for every size of 20 popular road, gravel and mountain bikes, copied from the manufacturers.' } },
  { path: '/bikes/:id', name: 'bike-detail', component: () => import('@/views/BikeDetailView.vue') },
  { path: '/size-guide', name: 'size-guides', component: () => import('@/views/guides/SizeGuideIndexView.vue'), meta: { title: 'Bike size guides by height', description: 'Which frame size do you need? Size charts by rider height for popular road, gravel and mountain bikes, worked out from the brands\' own geometry.' } },
  { path: '/size-guide/:slug', name: 'size-guide', component: () => import('@/views/guides/SizeGuideView.vue') },
  { path: '/compare/:pair', name: 'model-compare', component: () => import('@/views/guides/ModelCompareView.vue') },
  { path: '/compare', name: 'compare', component: () => import('@/views/CompareView.vue'), meta: { title: 'Compare bike geometry', description: 'Put two or three bikes side by side: stack, reach, angles, and how each one fits you.' } },
  { path: '/tyre-pressure', name: 'tyre-pressure', component: () => import('@/views/TyrePressureView.vue'), meta: { title: 'Tyre pressure calculator', description: 'Front and rear tyre pressure for road, gravel and mountain bikes, from your weight, tyre and rim width, and the surface. Free.' } },
  { path: '/methodology', name: 'methodology', component: () => import('@/views/pages/MethodologyView.vue'), meta: { title: 'The Ride Lab method: how we work out your bike size', description: 'Knee-angle saddle height, reach and drop from a 2021 study of 50 cyclists, and the frame check behind every Ride Lab size, with formulas, a live model and the research.' } },
  { path: '/about', name: 'about', component: () => import('@/views/pages/AboutView.vue'), meta: { title: 'About' } },
  {
    path: '/affiliate-disclosure',
    name: 'affiliate-disclosure',
    component: () => import('@/views/pages/AffiliateDisclosureView.vue'),
    meta: { title: 'Affiliate disclosure' },
  },
  { path: '/privacy', name: 'privacy', component: () => import('@/views/pages/PrivacyView.vue'), meta: { title: 'Privacy policy' } },
  { path: '/terms', name: 'terms', component: () => import('@/views/pages/TermsView.vue'), meta: { title: 'Terms of use' } },
  { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { title: 'Log in', noindex: true } },
  { path: '/forgot-password', name: 'forgot-password', component: () => import('@/views/ForgotPasswordView.vue'), meta: { title: 'Forgot password', noindex: true } },
  { path: '/reset-password', name: 'reset-password', component: () => import('@/views/ResetPasswordView.vue'), meta: { title: 'Choose a new password', noindex: true } },
  { path: '/register', name: 'register', component: () => import('@/views/RegisterView.vue'), meta: { title: 'Create an account', noindex: true } },
  {
    path: '/body-measurements',
    name: 'body-measurements',
    component: () => import('@/views/BodyMeasurementsView.vue'),
    meta: { title: 'My measurements', description: 'How to measure your height and inseam for bike sizing, and save them.' },
  },
  {
    path: '/my-bikes',
    name: 'my-bikes',
    component: () => import('@/views/MyBikesView.vue'),
    // Open to visitors: they see what My bikes does and a log-in / sign-up prompt.
    meta: { title: 'My bikes', noindex: true },
  },
  {
    path: '/my-bikes/:id',
    name: 'my-bike-detail',
    component: () => import('@/views/MyBikeDetailView.vue'),
    meta: { noindex: true, requiresAuth: true },
  },
  {
    path: '/account',
    name: 'account',
    component: () => import('@/views/AccountView.vue'),
    meta: { noindex: true, requiresAuth: true },
  },
  {
    path: '/video-check',
    name: 'video-check',
    component: () => import('@/views/VideoCheckView.vue'),
    meta: { title: 'Video fit check', description: 'Film yourself pedalling and see your knee, hip, back and arm angles, with saddle and bar changes in millimetres. The video stays on your device.' },
  },
  {
    path: '/video-check/markers',
    name: 'video-check-markers',
    component: () => import('@/views/MarkerSheetView.vue'),
    meta: { title: 'Printable marker sheet', description: 'Print and cut out the Ride Lab markers for a more precise video fit check.' },
  },
  { path: '/premium', name: 'premium', component: () => import('@/views/PremiumView.vue'), meta: { title: 'Personal sizing report', description: 'Stem length, spacers, saddle height and bar width for every bike that fits you. One report or a 6-month pass.' } },
  {
    path: '/sample-report',
    name: 'sample-report',
    component: () => import('@/views/ReportView.vue'),
    meta: { title: 'Sample sizing report', description: 'A full Ride Lab sizing report for an example rider: best sizes, stem, spacers, saddle height, bar width and crank length for every bike.' },
  },
  {
    path: '/reports/:id(\\d+)',
    name: 'report',
    component: () => import('@/views/ReportView.vue'),
    meta: { title: 'Sizing report', noindex: true, requiresAuth: true },
  },
  {
    path: '/admin/stats',
    name: 'admin-stats',
    component: () => import('@/views/AdminStatsView.vue'),
    meta: { noindex: true, requiresAuth: true, requiresAdmin: true },
  },
  {
    path: '/admin/bikes',
    name: 'admin-bikes',
    component: () => import('@/views/AdminBikesView.vue'),
    meta: { noindex: true, requiresAuth: true, requiresAdmin: true },
  },
  {
    path: '/ranking',
    name: 'ranking',
    component: () => import('@/views/RankingView.vue'),
    meta: { title: 'Find my bike size', description: 'Which size of each bike fits you? Enter your height and inseam and get the best size of 20 road, gravel and mountain bikes, with reasons.' },
  },
  { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('@/views/NotFoundView.vue'), meta: { title: 'Page not found', noindex: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to) {
    // Links such as /methodology#ref-holliday-2021 land on that section, below the fixed header.
    if (to.hash) return { el: to.hash, top: 90 }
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

// Title, description and robots tag per page. The bike detail page sets its own once the bike has loaded.
// Count page views (cookie-free, see utils/track.js). The referrer only matters on the first page of a visit.
let firstView = true
router.afterEach((to) => {
  track('page_view', firstView && document.referrer ? { ref: document.referrer } : {})
  firstView = false
  applyMeta(to)
})

// Titles and descriptions come from the meta.<route name> messages, so they follow the chosen language.
function applyMeta(to) {
  if (['bike-detail', 'size-guide', 'model-compare'].includes(to.name)) return
  const key = `meta.${to.name}`
  const title = te(`${key}.title`) ? t(`${key}.title`) : to.meta.title
  const description = te(`${key}.description`) ? t(`${key}.description`) : to.meta.description
  setPageMeta({ title, description, noindex: to.meta.noindex, path: to.path })
}
onLocaleChange(() => applyMeta(router.currentRoute.value))

export default router
