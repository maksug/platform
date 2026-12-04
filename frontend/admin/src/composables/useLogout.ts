import { ref } from 'vue'
import { useRouter } from 'vue-router'

import { useAuthStore } from '@/stores/auth'

/**
 * Выход из админки: отзыв токена на сервере + возврат на форму входа.
 *
 * Общий composable, потому что кнопка «Выйти» есть и в меню профиля
 * (AdminLayout), и на дашборде: без редиректа страница оставалась бы
 * открытой с уже пустой сессией.
 */
export function useLogout() {
    const auth = useAuthStore()
    const router = useRouter()

    const loggingOut = ref(false)

    async function logout(): Promise<void> {
        if (loggingOut.value) {
            return
        }

        loggingOut.value = true
        try {
            await auth.logout()
            await router.replace({ name: 'login' })
        } finally {
            loggingOut.value = false
        }
    }

    return { loggingOut, logout }
}
