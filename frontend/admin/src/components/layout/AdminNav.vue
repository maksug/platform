<script setup lang="ts">
import { useRoute } from 'vue-router'

import { mdiAccountGroupOutline, mdiHistory, mdiShieldCheckOutline, mdiViewDashboardOutline } from '@/icons'

const route = useRoute()

const items = [
    { title: 'Панель', icon: mdiViewDashboardOutline, to: { name: 'dashboard' } },
    { title: 'Пользователи', icon: mdiAccountGroupOutline, to: { name: 'users' } },
    { title: 'Роли', icon: mdiShieldCheckOutline, to: { name: 'roles' } },
    { title: 'Журнал действий', icon: mdiHistory, to: { name: 'audit-logs' } },
]
</script>

<template>
    <v-list density="compact" nav>
        <v-list-subheader>Разделы</v-list-subheader>

        <v-list-item
            v-for="item in items"
            :key="String(item.to)"
            :prepend-icon="item.icon"
            :title="item.title"
            :to="item.to"
            :active="route.name === item.to.name"
        />
    </v-list>
</template>
