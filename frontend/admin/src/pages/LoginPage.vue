<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { ApiError } from '@/api/http'
import { mdiEmailOutline, mdiEye, mdiEyeOff, mdiLockOutline } from '@/icons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
const route = useRoute()

// В модах учётка фиксированная — подсказываем её прямо в форме.
const mocksEnabled = import.meta.env.VITE_MOCK === 'true'

const email = ref(mocksEnabled ? 'admin@example.com' : '')
const password = ref(mocksEnabled ? 'password' : '')
const showPassword = ref(false)

const submitting = ref(false)
const message = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

// Нас сюда забросил 401 с защищённой страницы — объясняем причину.
const expiredNotice = computed(() => (auth.sessionExpired ? 'Сессия истекла. Войдите снова.' : null))

const emailRules = [
    (value: string) => Boolean(value.trim()) || 'Укажите email',
    (value: string) => /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(value) || 'Некорректный email',
]
const passwordRules = [(value: string) => Boolean(value) || 'Укажите пароль']

async function submit(): Promise<void> {
    if (submitting.value) {
        return
    }

    submitting.value = true
    message.value = null
    fieldErrors.value = {}

    try {
        await auth.login({ email: email.value.trim(), password: password.value })

        const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
        await router.replace(redirect)
    } catch (error) {
        if (error instanceof ApiError) {
            message.value = error.status === 429 ? 'Слишком много попыток, попробуйте позже' : error.message
            fieldErrors.value = error.fieldErrors
        } else {
            message.value = 'Сервер недоступен. Проверьте, что API запущен.'
        }
    } finally {
        submitting.value = false
    }
}
</script>

<template>
    <v-app>
        <v-main class="d-flex align-center justify-center bg-background">
            <v-card width="420" max-width="92vw">
                <v-card-item>
                    <v-card-title>Вход в админку</v-card-title>
                    <v-card-subtitle>
                        Foundation — доступ по Bearer-токену Sanctum
                    </v-card-subtitle>
                </v-card-item>

                <v-card-text>
                    <v-alert
                        v-if="expiredNotice"
                        type="info"
                        variant="tonal"
                        density="compact"
                        class="mb-4"
                        :text="expiredNotice"
                    />

                    <v-alert
                        v-if="message"
                        type="error"
                        variant="tonal"
                        density="compact"
                        class="mb-4"
                        :text="message"
                    />

                    <v-form class="d-flex flex-column ga-4" @submit.prevent="submit">
                        <v-text-field
                            v-model="email"
                            label="Email"
                            type="email"
                            autocomplete="username"
                            :prepend-inner-icon="mdiEmailOutline"
                            :rules="emailRules"
                            :error-messages="fieldErrors.email"
                            :disabled="submitting"
                        />

                        <v-text-field
                            v-model="password"
                            label="Пароль"
                            :type="showPassword ? 'text' : 'password'"
                            autocomplete="current-password"
                            :prepend-inner-icon="mdiLockOutline"
                            :append-icon="showPassword ? mdiEyeOff : mdiEye"
                            :rules="passwordRules"
                            :error-messages="fieldErrors.password"
                            :disabled="submitting"
                            @click:append="showPassword = !showPassword"
                        />

                        <v-btn
                            type="submit"
                            color="primary"
                            block
                            size="large"
                            :loading="submitting"
                            text="Войти"
                        />
                    </v-form>

                    <p v-if="mocksEnabled" class="text-caption text-medium-emphasis mt-4 mb-0">
                        Работаем на моках (VITE_MOCK=true): admin@example.com / password
                    </p>
                </v-card-text>
            </v-card>
        </v-main>
    </v-app>
</template>
