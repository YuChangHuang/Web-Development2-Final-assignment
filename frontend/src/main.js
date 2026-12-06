import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import PageHeader from './components/PageHeader.vue'
import router from './router'
import { i18n, setLocale, detectLocale } from './i18n'
import { serverText } from './i18n/serverText'
import 'bootstrap/dist/css/bootstrap.min.css'
import '@fontsource/barlow-condensed/latin-600.css'
import '@fontsource/barlow-condensed/latin-700.css'
import '@fontsource/barlow-condensed/latin-700-italic.css'
import '@fontsource/barlow-condensed/latin-800-italic.css'
import '@fontsource/inter/latin-400.css'
import '@fontsource/inter/latin-500.css'
import '@fontsource/inter/latin-600.css'
import '@fontsource/space-mono/latin-400.css'
import '@fontsource/space-mono/latin-700.css'
import './assets/ride-lab.css'
import './style.css'
import 'bootstrap/dist/js/bootstrap.bundle.min.js'

const app = createApp(App)
app.component('PageHeader', PageHeader)
app.use(createPinia())
app.use(router)
app.use(i18n)
// $srv(text): an English sentence from the API, in the visitor's language (see i18n/serverText.js).
app.config.globalProperties.$srv = serverText
// Load the visitor's language before the first paint so the page doesn't flash in English.
setLocale(detectLocale(), { remember: false }).finally(() => app.mount('#app'))
