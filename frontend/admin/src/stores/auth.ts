import { computed, ref } from 'vue'

import { fetchMe, issueToken, revokeToken, type LoginPayload } from '@/api/auth'
import { getToken, setToken } from '@/api/http'
import type { PermissionName, User } from '@/api/types'
import { defineStore } from 'pinia'

/**
 * Сессия администратора: Bearer-токен Sanctum + профиль из /me.
 *
 * Refresh-токена у персональных токенов Sanctum нет, поэтому 401 от API
 * означает «сессия потеряна»: состояние сбрасывается через invalidate(),
 * а редирект на /login настраивает main.ts (стор не знает про роутер,
 * чтобы не ломать направление зависимостей router -> store -> api).
 */
export const useAuthStore = defineStore('auth', () => {
    const token = ref<string | null>(getToken())
    const user = ref<User | null>(null)
    const profileLoading = ref(false)
    /** true, когда сессия оборвалась 401 — вход показывается с пояснением. */
    const sessionExpired = ref(false)

    const isAuthenticated = computed(() => token.value !== null)
    /** Права текущего пользователя из его роли (приходят в /me и /auth/token). */
    const permissions = computed<PermissionName[]>(() => user.value?.permissions ?? [])
    const initials = computed(() =>
        (user.value?.name ?? '')
            .split(' ')
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0]?.toUpperCase() ?? '')
            .join(''),
    )

    /** Есть ли право у пользователя. До загрузки профиля прав нет. */
    function can(permission: PermissionName): boolean {
        return permissions.value.includes(permission)
    }

    /** Локальный разрыв сессии: токен на сервере не трогаем. */
    function invalidate({ expired = true }: { expired?: boolean } = {}): void {
        token.value = null
        user.value = null
        sessionExpired.value = expired
        setToken(null)
    }

    async function login(payload: LoginPayload): Promise<void> {
        const response = await issueToken(payload)
        token.value = response.token
        user.value = response.user
        sessionExpired.value = false
        setToken(response.token)
    }

    /**
     * Проверка сессии: тянет профиль по сохранённому токену.
     * 401 обрабатывает глобальный handler (api/http -> main.ts).
     */
    async function loadProfile(): Promise<void> {
        if (token.value === null) {
            return
        }

        profileLoading.value = true
        try {
            user.value = await fetchMe()
        } finally {
            profileLoading.value = false
        }
    }

    /** Отзыв токена на сервере; локальное состояние чистится в любом случае. */
    async function logout(): Promise<void> {
        try {
            if (token.value !== null) {
                await revokeToken()
            }
        } catch {
            // Сервер недоступен или токен уже отозван — локально всё равно выходим.
        } finally {
            invalidate({ expired: false })
        }
    }

    return {
        token,
        user,
        initials,
        permissions,
        profileLoading,
        sessionExpired,
        isAuthenticated,
        can,
        login,
        logout,
        invalidate,
        loadProfile,
    }
})
