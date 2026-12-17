<script setup lang="ts">
import { onMounted, ref } from 'vue'

import { fetchMenu } from '@/api/menu'
import type { MenuNode } from '@/api/types'
import NavTree from '@/components/layout/NavTree.vue'

const items = ref<MenuNode[]>([])
const loading = ref(false)
const error = ref(false)

async function load(): Promise<void> {
    loading.value = true
    error.value = false

    try {
        items.value = await fetchMenu()
    } catch {
        // Навигация не должна ронять layout: показываем сообщение в меню.
        error.value = true
    } finally {
        loading.value = false
    }
}

onMounted(load)
</script>

<template>
    <v-list density="compact" nav>
        <v-list-subheader>Разделы</v-list-subheader>

        <v-progress-linear v-if="loading" indeterminate color="primary" />

        <v-list-item
            v-else-if="error"
            title="Меню недоступно"
            subtitle="Проверьте соединение с API"
        />

        <NavTree v-else :items="items" />
    </v-list>
</template>
