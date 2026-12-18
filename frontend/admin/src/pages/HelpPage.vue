<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { fetchHelpArticle, fetchHelpArticles } from '@/api/help'
import type { HelpArticle, HelpArticleSummary } from '@/api/types'
import MarkdownView from '@/components/help/MarkdownView.vue'

/**
 * Страница помощи: каталог статей или одна статья по slug.
 *
 * Маршрут `/help` — каталог с поиском; `/help/:slug` — просмотр статьи.
 * Доступен любому вошедшему (маршрут под requiresAuth, без meta.permission).
 */
const route = useRoute()
const router = useRouter()

const articles = ref<HelpArticleSummary[]>([])
const article = ref<HelpArticle | null>(null)
const search = ref('')
const loading = ref(false)
const error = ref<string | null>(null)

const slug = computed(() => (typeof route.params.slug === 'string' ? route.params.slug : null))

async function loadCatalog(): Promise<void> {
    loading.value = true
    error.value = null
    article.value = null

    try {
        articles.value = await fetchHelpArticles(search.value)
    } catch {
        error.value = 'Не удалось загрузить список статей'
    } finally {
        loading.value = false
    }
}

async function loadArticle(): Promise<void> {
    if (slug.value === null) {
        return
    }

    loading.value = true
    error.value = null

    try {
        article.value = await fetchHelpArticle(slug.value)
    } catch {
        error.value = 'Статья не найдена'
        article.value = null
    } finally {
        loading.value = false
    }
}

function openArticle(item: HelpArticleSummary): void {
    void router.push({ name: 'help-article', params: { slug: item.slug } })
}

function backToCatalog(): void {
    void router.push({ name: 'help' })
}

onMounted(() => {
    if (slug.value !== null) {
        void loadArticle()
    } else {
        void loadCatalog()
    }
})

watch(slug, (value) => {
    if (value !== null) {
        void loadArticle()
    } else {
        void loadCatalog()
    }
})

watch(search, () => {
    if (slug.value === null) {
        void loadCatalog()
    }
})
</script>

<template>
    <div>
        <div class="d-flex align-center mb-4">
            <v-btn
                v-if="slug !== null"
                icon="mdi-arrow-left"
                variant="text"
                class="mr-2"
                @click="backToCatalog"
            />
            <h1 class="text-h5">
                {{ slug !== null ? (article?.title ?? 'Статья') : 'Помощь' }}
            </h1>
            <v-spacer />
            <v-text-field
                v-if="slug === null"
                v-model="search"
                prepend-inner-icon="mdi-magnify"
                label="Поиск"
                single-line
                hide-details
                density="compact"
                style="max-width: 320px"
                clearable
            />
        </div>

        <v-progress-linear v-if="loading" indeterminate class="mb-4" />

        <v-alert v-if="error !== null" type="error" class="mb-4">
            {{ error }}
        </v-alert>

        <!-- Каталог -->
        <v-card v-if="slug === null && !loading && articles.length > 0">
            <v-list>
                <v-list-item
                    v-for="item in articles"
                    :key="item.id"
                    :title="item.title"
                    :subtitle="item.context_key ?? undefined"
                    prepend-icon="mdi-article-outline"
                    rounded
                    class="mb-1"
                    @click="openArticle(item)"
                />
            </v-list>
        </v-card>

        <v-card v-else-if="slug === null && !loading && articles.length === 0" variant="outlined">
            <v-card-text class="text-medium-emphasis">
                Статьи не найдены
            </v-card-text>
        </v-card>

        <!-- Статья -->
        <v-card v-if="slug !== null && article !== null">
            <v-card-text>
                <MarkdownView :content="article.content" />
            </v-card-text>
        </v-card>
    </div>
</template>
