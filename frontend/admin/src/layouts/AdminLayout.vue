<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useTheme } from 'vuetify'

import AdminNav from '@/components/layout/AdminNav.vue'
import { useLogout } from '@/composables/useLogout'
import { mdiChevronDown, mdiLogout, mdiWeatherNight, mdiWeatherSunny } from '@/icons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const theme = useTheme()
const { loggingOut, logout } = useLogout()

const drawer = ref(true)

// Сессия могла быть восстановлена из localStorage — профиль ещё не подтянут.
// 401 обрабатывает глобальный handler (main.ts): он разорвёт сессию и уведёт
// на /login. Остальные ошибки не должны ломать layout.
onMounted(async () => {
    if (!auth.isAuthenticated || auth.user !== null) {
        return
    }

    try {
        await auth.loadProfile()
    } catch {
        // Пусто: состояние сессии уже отработано глобальным handler'ом.
    }
})

function toggleTheme(): void {
    void theme.change(theme.global.current.value.dark ? 'light' : 'dark')
}
</script>

<template>
    <v-app>
        <v-app-bar density="comfortable" flat>
            <v-app-bar-nav-icon
                aria-label="Меню"
                @click="drawer = !drawer"
            />

            <v-app-bar-title class="text-no-wrap">
                Foundation · Админка
            </v-app-bar-title>

            <v-spacer />

            <v-btn
                :icon="theme.global.current.value.dark ? mdiWeatherSunny : mdiWeatherNight"
                :aria-label="theme.global.current.value.dark ? 'Светлая тема' : 'Тёмная тема'"
                variant="text"
                @click="toggleTheme"
            />

            <v-avatar color="primary" size="small" class="ml-2">
                <span class="text-caption">{{ auth.initials || '?' }}</span>
            </v-avatar>

            <v-menu>
                <template #activator="{ props }">
                    <v-btn
                        v-bind="props"
                        variant="text"
                        class="text-none ml-1"
                        :text="auth.user?.name ?? 'Профиль'"
                        :append-icon="mdiChevronDown"
                    />
                </template>

                <v-list density="compact">
                    <v-list-item
                        :title="auth.user?.email ?? ''"
                        subtitle="Bearer-токен Sanctum"
                    />
                    <v-divider />
                    <v-list-item
                        :prepend-icon="mdiLogout"
                        title="Выйти"
                        :disabled="loggingOut"
                        @click="logout"
                    />
                </v-list>
            </v-menu>
        </v-app-bar>

        <v-navigation-drawer v-model="drawer" :rail="!drawer" expand-on-hover>
            <AdminNav />
        </v-navigation-drawer>

        <v-main>
            <v-container fluid>
                <router-view />
            </v-container>
        </v-main>
    </v-app>
</template>
