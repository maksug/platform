<script setup lang="ts">
import { useRouter } from 'vue-router'

import type { MenuNode } from '@/api/types'
import { resolveMenuIcon } from '@/icons'

defineOptions({ name: 'NavTree' })

defineProps<{ items: MenuNode[] }>()

const router = useRouter()

type NavTarget = { kind: 'route'; name: string } | { kind: 'url'; url: string }

/** Маршрут пункта есть в приложении — иначе пункт не рендерим. */
function routeTarget(node: MenuNode): { name: string } | null {
    if (node.route_name === null || !router.hasRoute(node.route_name)) {
        return null
    }

    return { name: node.route_name }
}

/** Собственная цель пункта: маршрут приложения или внешний URL. */
function ownTarget(node: MenuNode): NavTarget | null {
    const route = routeTarget(node)
    if (route !== null) {
        return { kind: 'route', name: route.name }
    }
    if (node.url !== null) {
        return { kind: 'url', url: node.url }
    }

    return null
}

/**
 * Первый потомок с целью (в порядке дерева, т.е. sort_order): группа без
 * собственной ссылки при нажатии ведёт на первый доступный дочерний пункт.
 */
function firstTarget(node: MenuNode): NavTarget | null {
    const own = ownTarget(node)
    if (own !== null) {
        return own
    }

    for (const child of node.children) {
        const target = firstTarget(child)
        if (target !== null) {
            return target
        }
    }

    return null
}

function openGroup(node: MenuNode): void {
    const target = firstTarget(node)
    if (target === null) {
        return
    }

    if (target.kind === 'route') {
        void router.push({ name: target.name })
    } else {
        window.open(target.url, '_blank', 'noopener')
    }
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
                    @click="openGroup(item)"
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
