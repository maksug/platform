<script setup lang="ts">
import { ref } from 'vue'

import { fetchHelpByContext } from '@/api/help'
import type { HelpArticle } from '@/api/types'
import MarkdownView from '@/components/help/MarkdownView.vue'

/**
 * Контекстная подсказка: иконка «?», которая по ключу элемента подтягивает
 * статью помощи и показывает её в диалоге.
 *
 * Если статьи для ключа нет (404), иконка не показывается — подсказка
 * не мешает там, где её не настроили.
 */
const props = defineProps<{
    context: string
}>()

const dialog = ref(false)
const article = ref<HelpArticle | null>(null)
const loading = ref(false)
const available = ref(true)

async function open(): Promise<void> {
    if (article.value !== null) {
        dialog.value = true
        return
    }

    loading.value = true
    try {
        article.value = await fetchHelpByContext(props.context)
        dialog.value = true
    } catch {
        // 404 — подсказки для этого элемента нет, иконку скрываем.
        available.value = false
    } finally {
        loading.value = false
    }
}
</script>

<template>
    <v-dialog v-model="dialog" max-width="640">
        <template #activator="{ props: activatorProps }">
            <v-btn
                v-if="available"
                v-bind="activatorProps"
                icon="mdi-help-circle-outline"
                size="x-small"
                variant="text"
                color="primary"
                :loading="loading"
                @click="open"
            />
        </template>

        <v-card v-if="article !== null">
            <v-card-title class="text-h6">
                {{ article.title }}
            </v-card-title>
            <v-card-text>
                <MarkdownView :content="article.content" />
            </v-card-text>
            <v-card-actions>
                <v-spacer />
                <v-btn variant="text" @click="dialog = false">
                    Закрыть
                </v-btn>
            </v-card-actions>
        </v-card>
    </v-dialog>
</template>
