<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useTheme } from 'vuetify'

import { ApiError } from '@/api/http'
import { useLogout } from '@/composables/useLogout'
import { mdiShieldCheckOutline, mdiShieldOffOutline, mdiWeatherNight, mdiWeatherSunny } from '@/icons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const theme = useTheme()
const { loggingOut, logout } = useLogout()

const profileError = ref<string | null>(null)

const mocksEnabled = import.meta.env.VITE_MOCK === 'true'

onMounted(async () => {
    // Сессия могла быть восстановлена из localStorage, а профиль — ещё нет.
    // 401 обрабатывает глобальный handler (main.ts): здесь ловим только
    // прочие сбои, чтобы не оставлять unhandled rejection.
    if (auth.isAuthenticated && auth.user === null) {
        try {
            await auth.loadProfile()
        } catch (error) {
            if (error instanceof ApiError && error.status !== 401) {
                profileError.value = error.message
            }
        }
    }
})

const verifiedLabel = computed(() => {
    const value = auth.user?.email_verified_at
    return value === undefined ? '—' : value === null ? 'не подтверждён' : 'подтверждён'
})

const createdLabel = computed(() =>
    auth.user?.created_at ? new Date(auth.user.created_at).toLocaleString('ru-RU') : '—',
)
</script>

<template>
    <div>
        <div class="d-flex align-center mb-4">
            <div>
                <h1 class="text-h5 font-weight-medium">Панель</h1>
                <div class="text-body-2 text-medium-emphasis">
                    Foundation core API · {{ mocksEnabled ? 'MSW-моки' : 'реальный API' }}
                </div>
            </div>

            <v-spacer />

            <v-chip
                size="small"
                variant="tonal"
                :color="theme.global.current.value.dark ? 'secondary' : 'primary'"
                :prepend-icon="theme.global.current.value.dark ? mdiWeatherNight : mdiWeatherSunny"
            >
                {{ theme.global.current.value.dark ? 'Тёмная тема' : 'Светлая тема' }}
            </v-chip>
        </div>

        <v-alert
            v-if="profileError"
            class="mb-4"
            type="error"
            variant="tonal"
            density="compact"
            :text="profileError"
        />

        <v-row dense>
            <v-col cols="12" md="6" lg="5">
                <v-card height="100%">
                    <v-card-item>
                        <v-card-title>Текущий пользователь</v-card-title>
                        <v-card-subtitle>GET /api/v1/me</v-card-subtitle>
                    </v-card-item>

                    <v-card-text>
                        <v-progress-linear
                            v-if="auth.profileLoading"
                            indeterminate
                            height="2"
                            class="mb-3"
                        />

                        <div class="d-flex align-center ga-3">
                            <v-avatar color="primary">
                                <span>{{ auth.initials || '?' }}</span>
                            </v-avatar>

                            <div>
                                <div class="text-subtitle-1">{{ auth.user?.name ?? '—' }}</div>
                                <div class="text-body-2 text-medium-emphasis">
                                    {{ auth.user?.email ?? '—' }}
                                </div>
                            </div>
                        </div>

                        <v-divider class="my-4" />

                        <v-list density="compact" nav>
                            <v-list-item title="id" :subtitle="String(auth.user?.id ?? '—')" />
                            <v-list-item title="Email" :subtitle="verifiedLabel" />
                            <v-list-item title="Создан" :subtitle="createdLabel" />
                        </v-list>
                    </v-card-text>
                </v-card>
            </v-col>

            <v-col cols="12" md="6" lg="7">
                <v-card height="100%">
                    <v-card-item>
                        <v-card-title>Сессия</v-card-title>
                        <v-card-subtitle>Sanctum · персональный Bearer-токен</v-card-subtitle>
                    </v-card-item>

                    <v-card-text>
                        <v-chip
                            size="small"
                            variant="tonal"
                            :color="auth.isAuthenticated ? 'success' : 'error'"
                            :prepend-icon="auth.isAuthenticated ? mdiShieldCheckOutline : mdiShieldOffOutline"
                        >
                            {{ auth.isAuthenticated ? 'Авторизована' : 'Не авторизована' }}
                        </v-chip>

                        <div class="text-body-2 text-medium-emphasis mt-3">
                            Токен хранится в localStorage и пересылается заголовком
                            <code>Authorization: Bearer &lt;token&gt;</code>. Ответ 401 от API
                            разрывает сессию и уводит на вход — refresh-токена у Sanctum нет.
                        </div>

                        <v-alert
                            v-if="!mocksEnabled"
                            class="mt-4"
                            type="info"
                            variant="tonal"
                            density="compact"
                            title="Разделы на реальных данных"
                            text="Авторизация работает на live API (POST/DELETE /auth/token, GET /me). Список пользователей появится, когда бэкенд добавит GET /api/v1/users в контракт."
                        />
                    </v-card-text>

                    <v-card-actions>
                        <v-btn variant="tonal" color="primary" :to="{ name: 'users' }">
                            Пользователи
                        </v-btn>
                        <v-spacer />
                        <v-btn
                            variant="text"
                            color="error"
                            :loading="loggingOut"
                            @click="logout"
                        >
                            Выйти
                        </v-btn>
                    </v-card-actions>
                </v-card>
            </v-col>
        </v-row>
    </div>
</template>
