<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import type { DataTableHeader } from 'vuetify'

import {
    createHelpArticle,
    deleteHelpArticle,
    fetchHelpArticleForEditor,
    fetchHelpArticlesForEditor,
    updateHelpArticle,
} from '@/api/help'
import { ApiError } from '@/api/http'
import type { HelpArticle, HelpArticleSummary } from '@/api/types'
import MarkdownView from '@/components/help/MarkdownView.vue'
import { mdiContentSave, mdiDeleteOutline, mdiPencilOutline, mdiPlus, mdiRefresh } from '@/icons'

/**
 * Редактор статей помощи. Доступ только по праву `help.manage`
 * (проверяется маршрутом `meta.permission`).
 */
const articles = ref<HelpArticleSummary[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const headers: DataTableHeader[] = [
    { title: 'Заголовок', key: 'title' },
    { title: 'Slug', key: 'slug' },
    { title: 'Контекст', key: 'context_key', sortable: false },
    { title: 'Порядок', key: 'sort_order', width: 100 },
    { title: 'Статус', key: 'is_published', sortable: false, width: 130 },
    { title: '', key: 'actions', sortable: false, align: 'end', width: 120 },
]

async function load(): Promise<void> {
    loading.value = true
    error.value = null

    try {
        articles.value = await fetchHelpArticlesForEditor()
    } catch (catched) {
        error.value = catched instanceof ApiError ? catched.message : 'Не удалось загрузить статьи'
    } finally {
        loading.value = false
    }
}

onMounted(load)

/* -------------------------------------------------------------------------
 * Создание и редактирование
 * ---------------------------------------------------------------------- */

const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref<HelpArticle | null>(null)
const formError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})
const preview = ref(false)

const form = reactive<{
    slug: string
    title: string
    content: string
    context_key: string
    sort_order: number
    is_published: boolean
}>({
    slug: '',
    title: '',
    content: '',
    context_key: '',
    sort_order: 0,
    is_published: true,
})

const isEdit = computed(() => editing.value !== null)

function resetForm(): void {
    form.slug = ''
    form.title = ''
    form.content = ''
    form.context_key = ''
    form.sort_order = 0
    form.is_published = true
    formError.value = null
    fieldErrors.value = {}
    preview.value = false
}

function openCreate(): void {
    editing.value = null
    resetForm()
    dialogOpen.value = true
}

async function openEdit(item: HelpArticleSummary): Promise<void> {
    resetForm()

    try {
        // Редактор читает статью по ID: публичный /help/{slug} скрывает черновики.
        const full = await fetchHelpArticleForEditor(item.id)
        editing.value = full
        form.slug = full.slug
        form.title = full.title
        form.content = full.content
        form.context_key = full.context_key ?? ''
        form.sort_order = full.sort_order
        form.is_published = full.is_published
        dialogOpen.value = true
    } catch (catched) {
        error.value = catched instanceof ApiError ? catched.message : 'Не удалось загрузить статью'
    }
}

async function submit(): Promise<void> {
    if (saving.value) {
        return
    }

    saving.value = true
    formError.value = null
    fieldErrors.value = {}

    const payload = {
        slug: form.slug.trim(),
        title: form.title.trim(),
        content: form.content,
        context_key: form.context_key.trim() === '' ? null : form.context_key.trim(),
        sort_order: Number(form.sort_order) || 0,
        is_published: form.is_published,
    }

    try {
        if (editing.value === null) {
            await createHelpArticle(payload)
            notify('Статья создана')
        } else {
            await updateHelpArticle(editing.value.id, payload)
            notify('Изменения сохранены')
        }

        dialogOpen.value = false
        await load()
    } catch (catched) {
        if (catched instanceof ApiError) {
            formError.value = catched.message
            fieldErrors.value = catched.fieldErrors
        } else {
            formError.value = 'Не удалось сохранить статью'
        }
    } finally {
        saving.value = false
    }
}

/* -------------------------------------------------------------------------
 * Удаление
 * ---------------------------------------------------------------------- */

const deleteTarget = ref<HelpArticleSummary | null>(null)
const deleting = ref(false)

function askDelete(item: HelpArticleSummary): void {
    deleteTarget.value = item
}

async function confirmDelete(): Promise<void> {
    if (deleteTarget.value === null || deleting.value) {
        return
    }

    deleting.value = true

    try {
        await deleteHelpArticle(deleteTarget.value.id)
        deleteTarget.value = null
        notify('Статья удалена')
        await load()
    } catch (catched) {
        error.value = catched instanceof ApiError ? catched.message : 'Не удалось удалить статью'
        deleteTarget.value = null
    } finally {
        deleting.value = false
    }
}

/* -------------------------------------------------------------------------
 * Уведомления
 * ---------------------------------------------------------------------- */

const snackbar = reactive({ show: false, text: '' })

function notify(text: string): void {
    snackbar.text = text
    snackbar.show = true
}
</script>

<template>
    <v-card>
        <v-card-item>
            <div class="d-flex align-center flex-wrap ga-3">
                <div>
                    <v-card-title>Редактор помощи</v-card-title>
                    <v-card-subtitle>
                        Статьи каталога помощи и контекстные подсказки к элементам
                    </v-card-subtitle>
                </div>

                <v-spacer />

                <v-btn variant="tonal" :prepend-icon="mdiRefresh" :loading="loading" @click="load">
                    Обновить
                </v-btn>

                <v-btn color="primary" :prepend-icon="mdiPlus" @click="openCreate">
                    Добавить
                </v-btn>
            </div>
        </v-card-item>

        <v-alert
            v-if="error"
            class="mx-4 mb-4"
            type="error"
            variant="tonal"
            density="compact"
            :text="error"
        />

        <v-data-table
            :headers="headers"
            :items="articles"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
            item-value="id"
        >
            <template #item.context_key="{ item }">
                <v-chip v-if="item.context_key" size="small" variant="tonal">
                    {{ item.context_key }}
                </v-chip>
                <span v-else class="text-medium-emphasis">—</span>
            </template>

            <template #item.is_published="{ item }">
                <v-chip
                    size="small"
                    variant="tonal"
                    :color="item.is_published ? 'success' : 'default'"
                >
                    {{ item.is_published ? 'Опубликовано' : 'Черновик' }}
                </v-chip>
            </template>

            <template #item.actions="{ item }">
                <v-btn
                    :icon="mdiPencilOutline"
                    size="small"
                    variant="text"
                    aria-label="Изменить"
                    @click="openEdit(item)"
                />
                <v-btn
                    :icon="mdiDeleteOutline"
                    size="small"
                    variant="text"
                    color="error"
                    aria-label="Удалить"
                    @click="askDelete(item)"
                />
            </template>

            <template #no-data>
                <div class="py-6 text-body-2 text-medium-emphasis">
                    {{ loading ? 'Загрузка…' : 'Статей пока нет' }}
                </div>
            </template>
        </v-data-table>

        <v-dialog v-model="dialogOpen" max-width="860" persistent scrollable>
            <v-card :title="isEdit ? 'Изменить статью' : 'Новая статья'">
                <v-card-text>
                    <v-alert
                        v-if="formError"
                        type="error"
                        variant="tonal"
                        density="compact"
                        class="mb-4"
                        :text="formError"
                    />

                    <v-form @submit.prevent="submit">
                        <v-row>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.slug"
                                    label="Slug"
                                    hint="Строчные буквы, цифры, дефис"
                                    persistent-hint
                                    :error-messages="fieldErrors.slug"
                                    :disabled="saving || isEdit"
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.title"
                                    label="Заголовок"
                                    :error-messages="fieldErrors.title"
                                    :disabled="saving"
                                />
                            </v-col>
                        </v-row>

                        <v-row>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.context_key"
                                    label="Ключ контекста"
                                    hint="Например: menu.icon — подсказка к элементу"
                                    persistent-hint
                                    clearable
                                    :error-messages="fieldErrors.context_key"
                                    :disabled="saving"
                                />
                            </v-col>
                            <v-col cols="6" md="3">
                                <v-text-field
                                    v-model.number="form.sort_order"
                                    label="Порядок"
                                    type="number"
                                    min="0"
                                    :error-messages="fieldErrors.sort_order"
                                    :disabled="saving"
                                />
                            </v-col>
                            <v-col cols="6" md="3">
                                <v-switch
                                    v-model="form.is_published"
                                    label="Опубликовано"
                                    color="success"
                                    hide-details
                                    :disabled="saving"
                                />
                            </v-col>
                        </v-row>

                        <div class="d-flex align-center mb-2">
                            <v-card-title class="text-subtitle-1 pa-0">Текст (Markdown)</v-card-title>
                            <v-spacer />
                            <v-switch
                                v-model="preview"
                                prepend-icon="mdi-eye-outline"
                                label="Предпросмотр"
                                hide-details
                                class="ml-2 mt-2"
                            />
                        </div>

                        <MarkdownView v-if="preview" :content="form.content" class="mb-2" />
                        <v-textarea
                            v-else
                            v-model="form.content"
                            label="Содержание"
                            auto-grow
                            rows="10"
                            :error-messages="fieldErrors.content"
                            :disabled="saving"
                        />
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" :disabled="saving" @click="dialogOpen = false">
                        Отмена
                    </v-btn>
                    <v-btn color="primary" :prepend-icon="mdiContentSave" :loading="saving" @click="submit">
                        {{ isEdit ? 'Сохранить' : 'Создать' }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-dialog
            :model-value="deleteTarget !== null"
            max-width="420"
            @update:model-value="deleteTarget = null"
        >
            <v-card title="Удалить статью?">
                <v-card-text>
                    Статья «{{ deleteTarget?.title }}» будет помечена как удалённая;
                    slug и ключ контекста освободятся для новых записей.
                </v-card-text>

                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" :disabled="deleting" @click="deleteTarget = null">
                        Отмена
                    </v-btn>
                    <v-btn color="error" :loading="deleting" @click="confirmDelete">
                        Удалить
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snackbar.show" timeout="2500" location="bottom right">
            {{ snackbar.text }}
        </v-snackbar>
    </v-card>
</template>
