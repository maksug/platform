<script setup lang="ts">
import { useRouter } from 'vue-router'

import type { MenuNode } from '@/api/types'
import { resolveMenuIcon } from '@/icons'

defineOptions({ name: 'NavTree' })

defineProps<{ items: MenuNode[] }>()

const router = useRouter()

/** Маршрут пункта есть в приложении — иначе пункт не рендерим. */
function routeTarget(node: MenuNode): { name: string } | null {
    if (node.route_name === null || !router.hasRoute(node.route_name)) {
        return null
    }

    return { name: node.route_name }
}
</script>

<template>
    <template v-for="item in items" :key="item.id">
        <v-list-group v-if="item.children.length > 0" :value="item.id">
            <template #activator="{ props }">
                <v-list-item
                    v-bind="props"
                    :prepend-icon="resolveMenuIcon(item.icon)"
                    :title="item.label"
                />
            </template>

            <NavTree :items="item.children" />
        </v-list-group>

        <v-list-item
            v-else-if="item.url !== null"
            :prepend-icon="resolveMenuIcon(item.icon)"
            :title="item.label"
            :href="item.url"
            target="_blank"
            rel="noopener"
        />

        <v-list-item
            v-else-if="routeTarget(item) !== null"
            :prepend-icon="resolveMenuIcon(item.icon)"
            :title="item.label"
            :to="routeTarget(item) ?? undefined"
        />
    </template>
</template>
