<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import type { DataTableHeader } from 'vuetify'

import { ApiError } from '@/api/http'
import { createMenuItem, deleteMenuItem, fetchMenuItems, updateMenuItem } from '@/api/menu'
import { fetchPermissions } from '@/api/permissions'
import type {
    MenuItem,
    MenuItemCreateRequest,
    Permission,
    PermissionName,
} from '@/api/types'
import {
    mdiDeleteOutline,
    mdiPencilOutline,
    mdiPlus,
    mdiRefresh,
    resolveMenuIcon,
} from '@/icons'

const items = ref<MenuItem[]>([])
const catalog = ref<Permission[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const headers: DataTableHeader[] = [
    { title: 'Пункт', key: 'label' },
    { title: 'Родитель', key: 'parent_id', sortable: false },
    { title: 'Ссылка', key: 'target', sortable: false },
    { title: 'Право', key: 'permission', sortable: false },
    { title: 'Доступ', key: 'requires_auth', sortable: false },
    { title: 'Порядок', key: 'sort_order', width: 100 },
    { title: '', key: 'actions', sortable: false, align: 'end', width: 120 },
]

const byId = computed(() => new Map(items.value.map((item) => [item.id, item])))

function depthOf(item: MenuItem): number {
    let depth = 0
    let current: MenuItem | undefined = item
    const seen = new Set<number>()

    while (current?.parent_id !== null && current?.parent_id !== undefined) {
        if (seen.has(current.parent_id)) {
            break
        }
        seen.add(current.parent_id)

        const parent = byId.value.get(current.parent_id)
        if (parent === undefined) {
            break
        }

        depth += 1
        current = parent
    }

    return depth
}

function parentLabel(item: MenuItem): string {
    if (item.parent_id === null) {
        return '—'
    }

    return byId.value.get(item.parent_id)?.label ?? `#${item.parent_id}`
}

function targetLabel(item: MenuItem): string {
    return item.route_name ?? item.url ?? '—'
}

function descendantsOf(id: number): Set<number> {
    const result = new Set<number>()
    let changed = true

    while (changed) {
        changed = false
        for (const item of items.value) {
            if (
                item.parent_id !== null &&
                (item.parent_id === id || result.has(item.parent_id)) &&
                !result.has(item.id)
            ) {
                result.add(item.id)
                changed = true
            }
        }
    }

    return result
}

async function load(): Promise<void> {
    loading.value = true
    error.value = null

    try {
        const [list, permissions] = await Promise.all([fetchMenuItems(), fetchPermissions()])

        items.value = list
        catalog.value = [...permissions].sort((a, b) => a.name.localeCompare(b.name))
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось загрузить меню'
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
const editing = ref<MenuItem | null>(null)
const formError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

const form = reactive<{
    label: string
    parent_id: number | null
    icon: string
    route_name: string
    url: string
    sort_order: number
    permission: PermissionName | null
    requires_auth: boolean
}>({
    label: '',
    parent_id: null,
    icon: '',
    route_name: '',
    url: '',
    sort_order: 0,
    permission: null,
    requires_auth: true,
})

const isEdit = computed(() => editing.value !== null)

const parentOptions = computed(() => {
    const excluded = editing.value === null ? new Set<number>() : descendantsOf(editing.value.id)
    if (editing.value !== null) {
        excluded.add(editing.value.id)
    }

    return items.value
        .filter((item) => !excluded.has(item.id))
        .map((item) => ({
            title: `${'— '.repeat(depthOf(item))}${item.label}`,
            value: item.id,
        }))
})

const permissionOptions = computed(() =>
    catalog.value.map((permission) => ({
        title: permission.name,
        value: permission.name,
    })),
)

watch(
    () => form.requires_auth,
    (requiresAuth) => {
        if (!requiresAuth) {
            form.permission = null
        }
    },
)

function resetForm(): void {
    form.label = ''
    form.parent_id = null
    form.icon = ''
    form.route_name = ''
    form.url = ''
    form.sort_order = 0
    form.permission = null
    form.requires_auth = true
    formError.value = null
    fieldErrors.value = {}
}

function openCreate(parentId: number | null = null): void {
    editing.value = null
    resetForm()
    form.parent_id = parentId
    dialogOpen.value = true
}

function openEdit(item: MenuItem): void {
    editing.value = item
    resetForm()
    form.label = item.label
    form.parent_id = item.parent_id
    form.icon = item.icon ?? ''
    form.route_name = item.route_name ?? ''
    form.url = item.url ?? ''
    form.sort_order = item.sort_order
    form.permission = item.permission
    form.requires_auth = item.requires_auth
    dialogOpen.value = true
}

function toPayload(): MenuItemCreateRequest {
    const icon = form.icon.trim()
    const routeName = form.route_name.trim()
    const url = form.url.trim()

    return {
        label: form.label.trim(),
        parent_id: form.parent_id,
        icon: icon === '' ? null : icon,
        route_name: routeName === '' ? null : routeName,
        url: url === '' ? null : url,
        sort_order: Number(form.sort_order) || 0,
        permission: form.requires_auth ? form.permission : null,
        requires_auth: form.requires_auth,
    }
}

async function submit(): Promise<void> {
    if (saving.value) {
        return
    }

    if (form.label.trim() === '') {
        formError.value = 'Укажите название пункта'
        return
    }

    saving.value = true
    formError.value = null
    fieldErrors.value = {}

    try {
        const payload = toPayload()

        if (editing.value === null) {
            await createMenuItem(payload)
            notify('Пункт создан')
        } else {
            await updateMenuItem(editing.value.id, payload)
            notify('Изменения сохранены')
        }

        dialogOpen.value = false
        await load()
    } catch (catched) {
        if (catched instanceof ApiError) {
            formError.value = catched.message
            fieldErrors.value = catched.fieldErrors
        } else {
            formError.value = 'Не удалось сохранить пункт'
        }
    } finally {
        saving.value = false
    }
}

/* -------------------------------------------------------------------------
 * Удаление
 * ---------------------------------------------------------------------- */

const deleteTarget = ref<MenuItem | null>(null)
const deleting = ref(false)

function askDelete(item: MenuItem): void {
    deleteTarget.value = item
}

async function confirmDelete(): Promise<void> {
    if (deleteTarget.value === null || deleting.value) {
        return
    }

    deleting.value = true

    try {
        await deleteMenuItem(deleteTarget.value.id)
        deleteTarget.value = null
        notify('Пункт удалён')
        await load()
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось удалить пункт'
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
                    <v-card-title>Меню</v-card-title>
                    <v-card-subtitle>
                        Пункты навигации и их вложенность; публичные и закрытые разделы
                    </v-card-subtitle>
                </div>

                <v-spacer />

                <v-btn variant="tonal" :prepend-icon="mdiRefresh" :loading="loading" @click="load">
                    Обновить
                </v-btn>

                <v-btn color="primary" :prepend-icon="mdiPlus" @click="openCreate()">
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
            :items="items"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
            item-value="id"
        >
            <template #item.label="{ item }">
                <div
                    class="d-flex align-center ga-2"
                    :style="{ paddingLeft: `${depthOf(item) * 20}px` }"
                >
                    <v-icon size="small" color="primary">{{ resolveMenuIcon(item.icon) }}</v-icon>
                    {{ item.label }}
                </div>
            </template>

            <template #item.parent_id="{ item }">
                {{ parentLabel(item) }}
            </template>

            <template #item.target="{ item }">
                <span class="text-body-2">{{ targetLabel(item) }}</span>
            </template>

            <template #item.permission="{ item }">
                {{ item.permission ?? '—' }}
            </template>

            <template #item.requires_auth="{ item }">
                <v-chip
                    size="small"
                    variant="tonal"
                    :color="item.requires_auth ? 'default' : 'success'"
                >
                    {{ item.requires_auth ? 'Только вошедшим' : 'Публичный' }}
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
                    {{ loading ? 'Загрузка…' : 'Пунктов меню пока нет' }}
                </div>
            </template>
        </v-data-table>

        <v-dialog v-model="dialogOpen" max-width="620" persistent>
            <v-card :title="isEdit ? 'Изменить пункт меню' : 'Новый пункт меню'">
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
                            v-model="form.label"
                            label="Название"
                            :rules="[(value: string) => Boolean(value.trim()) || 'Укажите название']"
                            :error-messages="fieldErrors.label"
                            :disabled="saving"
                        />

                        <v-select
                            v-model="form.parent_id"
                            :items="parentOptions"
                            label="Родительский пункт"
                            hint="Пусто — корневой уровень"
                            persistent-hint
                            clearable
                            :error-messages="fieldErrors.parent_id"
                            :disabled="saving"
                        />

                        <v-text-field
                            v-model="form.icon"
                            label="Иконка"
                            hint="Например: mdi:history (см. whitelist в icons.ts)"
                            persistent-hint
                            :error-messages="fieldErrors.icon"
                            :disabled="saving"
                            class="mt-4"
                        />

                        <v-row class="mt-1">
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.route_name"
                                    label="Имя маршрута"
                                    hint="Например: users"
                                    persistent-hint
                                    :error-messages="fieldErrors.route_name"
                                    :disabled="saving"
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model="form.url"
                                    label="Внешняя ссылка"
                                    hint="Или имя маршрута, или URL"
                                    persistent-hint
                                    :error-messages="fieldErrors.url"
                                    :disabled="saving"
                                />
                            </v-col>
                        </v-row>

                        <v-row class="mt-1">
                            <v-col cols="12" md="6">
                                <v-text-field
                                    v-model.number="form.sort_order"
                                    label="Порядок"
                                    type="number"
                                    min="0"
                                    :error-messages="fieldErrors.sort_order"
                                    :disabled="saving"
                                />
                            </v-col>
                            <v-col cols="12" md="6">
                                <v-select
                                    v-model="form.permission"
                                    :items="permissionOptions"
                                    label="Право"
                                    hint="Пусто — любому вошедшему"
                                    persistent-hint
                                    clearable
                                    :disabled="saving || !form.requires_auth"
                                    :error-messages="fieldErrors.permission"
                                />
                            </v-col>
                        </v-row>

                        <v-checkbox
                            v-model="form.requires_auth"
                            label="Требует авторизации"
                            hint="Снимите флажок, чтобы пункт был виден анонимным клиентам"
                            persistent-hint
                            hide-details
                            :disabled="saving"
                            class="mt-2"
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
            <v-card title="Удалить пункт меню?">
                <v-card-text>
                    Пункт «{{ deleteTarget?.label }}» будет помечен как удалённый.
                    Пункт с дочерними пунктами удалить нельзя.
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
