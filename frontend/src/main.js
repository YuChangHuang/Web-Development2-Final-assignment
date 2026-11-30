import { createApp } from 'vue'
import { createPinia } from 'pinia'
import App from './App.vue'
import PageHeader from './components/PageHeader.vue'
import router from './router'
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
app.mount('#app')
