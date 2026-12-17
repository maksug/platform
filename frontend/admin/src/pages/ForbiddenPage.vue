<script setup lang="ts">
import { mdiShieldOffOutline } from '@/icons'
</script>

<template>
    <v-card class="pa-8 text-center">
        <v-icon size="56" color="warning" class="mb-4">{{ mdiShieldOffOutline }}</v-icon>
        <h1 class="text-h5 mb-2">Доступ запрещён</h1>
        <p class="text-body-2 text-medium-emphasis mb-6">
            У вашей роли нет права на этот раздел. Обратитесь к администратору.
        </p>
        <v-btn color="primary" variant="tonal" :to="{ name: 'dashboard' }">
            На панель
        </v-btn>
    </v-card>
</template>
