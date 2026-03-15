import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { setUnauthorizedHandler } from './api/client'
import { useAuthStore } from './stores/auth'
import './styles.css'

const app = createApp(App)
const pinia = createPinia()
const auth = useAuthStore(pinia)

setUnauthorizedHandler(async () => {
  auth.clearSession()
  if (router.currentRoute.value.path !== '/login') {
    await router.push('/login')
  }
})

app.use(pinia)
app.use(router)

app.mount('#app')

document.documentElement.dataset.appReady = 'true'
document.body.dataset.appReady = 'true'
delete document.documentElement.dataset.bootSplash
delete document.body.dataset.bootSplash
