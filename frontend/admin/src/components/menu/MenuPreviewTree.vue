<script setup lang="ts">
import type { MenuNode } from '@/api/types'
import { resolveMenuIcon } from '@/icons'

defineOptions({ name: 'MenuPreviewTree' })

defineProps<{ items: MenuNode[] }>()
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

            <MenuPreviewTree :items="item.children" />
        </v-list-group>

        <v-list-item
            v-else
            :prepend-icon="resolveMenuIcon(item.icon)"
            :title="item.label"
        />
    </template>
</template>
