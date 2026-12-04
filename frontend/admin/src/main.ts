import { createPinia } from 'pinia'
import { createApp } from 'vue'

import { setUnauthorizedHandler } from './api/http'
import App from './App.vue'
import router from './router'
import vuetify from './plugins/vuetify'
import { useAuthStore } from './stores/auth'

/**
 * Точка входа.
 *
 * Порядок важен: pinia монтируется до router, потому что guard обращается
 * к useAuthStore() во время навигации.
 */
async function bootstrap(): Promise<void> {
    // Моки поднимаются только по флагу: по умолчанию админка идёт на live API.
    if (import.meta.env.VITE_MOCK === 'true') {
        const { startMocks } = await import('./mocks/browser')
        await startMocks()
    }

    const app = createApp(App)
    const pinia = createPinia()

    app.use(pinia)
    app.use(router)
    app.use(vuetify)

    // 401 от API = сессия потеряна (токен отозван или протух). Разрываем её и
    // уводим на вход, сохраняя исходный маршрут, чтобы вернуться после логина.
    // Проводка здесь, а не в сторе: стор не должен знать про роутер.
    const auth = useAuthStore(pinia)
    setUnauthorizedHandler(() => {
        auth.invalidate()

        const current = router.currentRoute.value
        if (current.meta.requiresAuth) {
            void router.replace({ name: 'login', query: { redirect: current.fullPath } })
        }
    })

    await router.isReady()
    app.mount('#app')
}

void bootstrap()
