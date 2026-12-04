<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import type { DataTableHeader } from 'vuetify'

import { ApiError } from '@/api/http'
import { createRole, deleteRole, fetchRoles, updateRole } from '@/api/roles'
import type { Role } from '@/api/types'
import {
    mdiChevronLeft,
    mdiChevronRight,
    mdiDeleteOutline,
    mdiMagnify,
    mdiPencilOutline,
    mdiPlus,
    mdiRefresh,
    mdiShieldCheckOutline,
} from '@/icons'

const roles = ref<Role[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const page = ref(1)
const perPage = ref(20)
const total = ref(0)
const lastPage = ref(1)

const search = ref('')
const appliedSearch = ref('')

const headers: DataTableHeader[] = [
    { title: 'ID', key: 'id', width: 80 },
    { title: 'Название', key: 'name' },
    { title: 'Guard', key: 'guard_name', width: 120 },
    { title: 'Создана', key: 'created_at', sortable: false },
    { title: '', key: 'actions', sortable: false, align: 'end', width: 120 },
]

const rangeLabel = computed(() => {
    if (total.value === 0) {
        return 'Нет записей'
    }

    const from = (page.value - 1) * perPage.value + 1
    const to = Math.min(page.value * perPage.value, total.value)

    return `${from}–${to} из ${total.value}`
})

const dateFormatter = new Intl.DateTimeFormat('ru-RU', { dateStyle: 'medium' })

function formatDate(value: string | undefined): string {
    return value ? dateFormatter.format(new Date(value)) : '—'
}

let searchTimer: number | undefined

watch(search, (value) => {
    window.clearTimeout(searchTimer)

    searchTimer = window.setTimeout(() => {
        appliedSearch.value = value.trim()
        page.value = 1
        void load()
    }, 300)
})

async function load(): Promise<void> {
    loading.value = true
    error.value = null

    try {
        const response = await fetchRoles({
            search: appliedSearch.value === '' ? undefined : appliedSearch.value,
            page: page.value,
            per_page: perPage.value,
        })

        roles.value = response.data
        total.value = response.meta.total
        lastPage.value = response.meta.last_page
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось загрузить роли'
    } finally {
        loading.value = false
    }
}

function goTo(target: number): void {
    if (target < 1 || target > lastPage.value || target === page.value) {
        return
    }

    page.value = target
    void load()
}

onMounted(load)

/* -------------------------------------------------------------------------
 * Создание и редактирование
 * ---------------------------------------------------------------------- */

const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref<Role | null>(null)
const formError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

const form = reactive({ name: '' })

const isEdit = computed(() => editing.value !== null)

const nameRules = [
    (value: string) => Boolean(value.trim()) || 'Укажите название роли',
    (value: string) => value.trim().length <= 255 || 'Не длиннее 255 символов',
]

function openCreate(): void {
    editing.value = null
    form.name = ''
    formError.value = null
    fieldErrors.value = {}
    dialogOpen.value = true
}

function openEdit(role: Role): void {
    editing.value = role
    form.name = role.name
    formError.value = null
    fieldErrors.value = {}
    dialogOpen.value = true
}

async function submit(): Promise<void> {
    if (saving.value) {
        return
    }

    saving.value = true
    formError.value = null
    fieldErrors.value = {}

    try {
        const payload = { name: form.name.trim() }

        if (editing.value === null) {
            await createRole(payload)
            notify('Роль создана')
        } else {
            await updateRole(editing.value.id, payload)
            notify('Изменения сохранены')
        }

        dialogOpen.value = false
        await load()
    } catch (catched) {
        if (catched instanceof ApiError) {
            formError.value = catched.message
            fieldErrors.value = catched.fieldErrors
        } else {
            formError.value = 'Не удалось сохранить роль'
        }
    } finally {
        saving.value = false
    }
}

/* -------------------------------------------------------------------------
 * Удаление
 * ---------------------------------------------------------------------- */

const deleteTarget = ref<Role | null>(null)
const deleting = ref(false)

function askDelete(role: Role): void {
    deleteTarget.value = role
}

async function confirmDelete(): Promise<void> {
    if (deleteTarget.value === null || deleting.value) {
        return
    }

    deleting.value = true

    try {
        await deleteRole(deleteTarget.value.id)
        deleteTarget.value = null
        notify('Роль удалена')

        if (roles.value.length === 1 && page.value > 1) {
            page.value -= 1
        }

        await load()
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось удалить роль'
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
                    <v-card-title>Роли</v-card-title>
                    <v-card-subtitle>{{ rangeLabel }}</v-card-subtitle>
                </div>

                <v-spacer />

                <v-text-field
                    v-model="search"
                    :prepend-inner-icon="mdiMagnify"
                    label="Поиск по названию"
                    hide-details
                    single-line
                    clearable
                    width="280"
                    max-width="100%"
                />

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
            :items="roles"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
        >
            <template #item.name="{ item }">
                <div class="d-flex align-center ga-2">
                    <v-icon size="small" color="primary">{{ mdiShieldCheckOutline }}</v-icon>
                    {{ item.name }}
                </div>
            </template>

            <template #item.created_at="{ item }">
                {{ formatDate(item.created_at) }}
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
                    {{ appliedSearch === '' ? 'Ролей пока нет' : 'Ничего не найдено' }}
                </div>
            </template>
        </v-data-table>

        <v-divider />

        <div class="d-flex align-center ga-2 px-4 py-2">
            <span class="text-body-2 text-medium-emphasis">Страница {{ page }} из {{ lastPage }}</span>
            <v-spacer />
            <v-btn
                :icon="mdiChevronLeft"
                size="small"
                variant="text"
                aria-label="Предыдущая страница"
                :disabled="page <= 1 || loading"
                @click="goTo(page - 1)"
            />
            <v-btn
                :icon="mdiChevronRight"
                size="small"
                variant="text"
                aria-label="Следующая страница"
                :disabled="page >= lastPage || loading"
                @click="goTo(page + 1)"
            />
        </div>

        <v-dialog v-model="dialogOpen" max-width="460" persistent>
            <v-card :title="isEdit ? 'Изменить роль' : 'Новая роль'">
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
                        <v-text-field
                            v-model="form.name"
                            label="Название роли"
                            hint="Латиница, без пробелов (например: editor)"
                            persistent-hint
                            :rules="nameRules"
                            :error-messages="fieldErrors.name"
                            :disabled="saving"
                        />
                    </v-form>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" :disabled="saving" @click="dialogOpen = false">
                        Отмена
                    </v-btn>
                    <v-btn color="primary" :loading="saving" @click="submit">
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
            <v-card title="Удалить роль?">
                <v-card-text>
                    Роль «{{ deleteTarget?.name }}» будет помечена как удалённая.
                    Пользователи немедленно потеряют эту роль.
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
