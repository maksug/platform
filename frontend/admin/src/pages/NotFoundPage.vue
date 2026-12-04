<script setup lang="ts">
import { useRouter } from 'vue-router'

import { mdiMapMarkerOffOutline } from '@/icons'

const router = useRouter()
</script>

<template>
    <v-app>
        <v-main class="d-flex align-center justify-center bg-background">
            <v-empty-state
                :icon="mdiMapMarkerOffOutline"
                headline="Страница не найдена"
                title="Проверьте адрес"
                text="Такого раздела в админке нет: возможно, ссылка устарела или в ней опечатка."
            >
                <template #actions>
                    <v-btn color="primary" @click="router.push({ name: 'dashboard' })">
                        На панель
                    </v-btn>
                </template>
            </v-empty-state>
        </v-main>
    </v-app>
</template>
