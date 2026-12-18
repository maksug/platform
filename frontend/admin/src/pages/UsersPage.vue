<script setup lang="ts">
import { computed, onMounted, reactive, ref, watch } from 'vue'
import type { DataTableHeader } from 'vuetify'

import { ApiError } from '@/api/http'
import type { Role, User } from '@/api/types'
import { assignUserRole, fetchRoles } from '@/api/roles'
import { createUser, deleteUser, fetchUsers, setUserBlocked, updateUser } from '@/api/users'
import HelpHint from '@/components/help/HelpHint.vue'
import { useAuthStore } from '@/stores/auth'
import {
    mdiAlertCircleOutline,
    mdiCheckCircleOutline,
    mdiChevronLeft,
    mdiChevronRight,
    mdiDeleteOutline,
    mdiLockOpenOutline,
    mdiLockOutline,
    mdiMagnify,
    mdiPencilOutline,
    mdiPlus,
    mdiRefresh,
    mdiShieldCheckOutline,
} from '@/icons'

const users = ref<User[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const page = ref(1)
const perPage = ref(10)
const total = ref(0)
const lastPage = ref(1)

const search = ref('')
const appliedSearch = ref('')

const headers: DataTableHeader[] = [
    { title: 'ID', key: 'id', width: 60 },
    { title: 'Имя', key: 'name' },
    { title: 'Email', key: 'email' },
    { title: 'Роль', key: 'role', sortable: false, width: 180 },
    { title: 'Статус', key: 'blocked', sortable: false, width: 130 },
    { title: 'Подтверждён', key: 'email_verified_at', sortable: false, width: 100 },
    { title: 'Создан', key: 'created_at', sortable: false, width: 120 },
    { title: '', key: 'actions', sortable: false, align: 'end', width: 160 },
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

function formatDate(value: string | null | undefined): string {
    return value ? dateFormatter.format(new Date(value)) : '—'
}

/** Поиск на сервере: запрос уходит после паузы в наборе, страница сбрасывается. */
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
        const response = await fetchUsers({
            search: appliedSearch.value === '' ? undefined : appliedSearch.value,
            page: page.value,
            per_page: perPage.value,
        })

        users.value = response.data
        total.value = response.meta.total
        lastPage.value = response.meta.last_page
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось загрузить пользователей'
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

const roles = ref<Role[]>([])

onMounted(async () => {
    try {
        const response = await fetchRoles({ per_page: 100 })
        roles.value = response.data
    } catch {
        // Не критично — можно работать без ролей
    }
    await load()
})

/* -------------------------------------------------------------------------
 * Создание и редактирование
 * ---------------------------------------------------------------------- */

const dialogOpen = ref(false)
const saving = ref(false)
const editing = ref<User | null>(null)
const formError = ref<string | null>(null)
const fieldErrors = ref<Record<string, string[]>>({})

const form = reactive({ name: '', email: '', password: '' })
/** У пользователя ровно одна роль: пустое значение недопустимо. */
const selectedRole = ref<string | null>(null)

const isEdit = computed(() => editing.value !== null)

const nameRules = [
    (value: string) => Boolean(value.trim()) || 'Укажите имя',
    (value: string) => value.trim().length <= 255 || 'Не длиннее 255 символов',
]
const emailRules = [
    (value: string) => Boolean(value.trim()) || 'Укажите email',
    (value: string) => /^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(value) || 'Некорректный email',
]
const passwordRules = [
    (value: string) =>
        isEdit.value || Boolean(value) || 'Укажите пароль',
    (value: string) => value === '' || value.length >= 8 || 'Минимум 8 символов',
]
const roleRules = [
    (value: string | null) => Boolean(value) || 'Выберите роль',
]

function openCreate(): void {
    editing.value = null
    form.name = ''
    form.email = ''
    form.password = ''
    selectedRole.value = null
    formError.value = null
    fieldErrors.value = {}
    dialogOpen.value = true
}

function openEdit(user: User): void {
    editing.value = user
    form.name = user.name
    form.email = user.email
    form.password = ''
    selectedRole.value = user.role
    formError.value = null
    fieldErrors.value = {}
    dialogOpen.value = true
}

async function submit(): Promise<void> {
    if (saving.value) {
        return
    }

    const role = selectedRole.value
    if (role === null) {
        fieldErrors.value = { role: ['Выберите роль'] }
        return
    }

    saving.value = true
    formError.value = null
    fieldErrors.value = {}

    try {
        if (editing.value === null) {
            await createUser({
                name: form.name.trim(),
                email: form.email.trim(),
                password: form.password,
                role,
            })
            notify('Пользователь создан')
        } else {
            await updateUser(editing.value.id, {
                name: form.name.trim(),
                email: form.email.trim(),
                ...(form.password === '' ? {} : { password: form.password }),
            })

            // Роль меняется отдельным эндпоинтом: PUT /users/{id}/role.
            if (role !== editing.value.role) {
                await assignUserRole(editing.value.id, { role })
            }

            notify('Изменения сохранены')
        }

        dialogOpen.value = false
        await load()
    } catch (catched) {
        if (catched instanceof ApiError) {
            formError.value = catched.message
            fieldErrors.value = catched.fieldErrors
        } else {
            formError.value = 'Не удалось сохранить пользователя'
        }
    } finally {
        saving.value = false
    }
}

/* -------------------------------------------------------------------------
 * Удаление (soft delete на бэкенде)
 * ---------------------------------------------------------------------- */

const deleteTarget = ref<User | null>(null)
const deleting = ref(false)

function askDelete(user: User): void {
    deleteTarget.value = user
}

async function confirmDelete(): Promise<void> {
    if (deleteTarget.value === null || deleting.value) {
        return
    }

    deleting.value = true

    try {
        await deleteUser(deleteTarget.value.id)
        deleteTarget.value = null
        notify('Пользователь удалён')

        // Последняя запись на странице: возвращаемся на предыдущую.
        if (users.value.length === 1 && page.value > 1) {
            page.value -= 1
        }

        await load()
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось удалить пользователя'
        deleteTarget.value = null
    } finally {
        deleting.value = false
    }
}

/* -------------------------------------------------------------------------
 * Блокировка / разблокировка (только админ)
 * ---------------------------------------------------------------------- */

const blockTarget = ref<User | null>(null)
const blocking = ref(false)

/** Себя заблокировать нельзя — сервер ответит 422, но кнопку лучше скрыть. */
const auth = useAuthStore()
const currentUserId = computed(() => auth.user?.id ?? null)

function askBlock(user: User): void {
    blockTarget.value = user
}

async function confirmBlock(): Promise<void> {
    const target = blockTarget.value
    if (target === null || blocking.value) {
        return
    }

    blocking.value = true

    try {
        const updated = await setUserBlocked(target.id, { blocked: !target.blocked })

        users.value = users.value.map((item) => (item.id === updated.id ? updated : item))
        blockTarget.value = null
        notify(updated.blocked ? 'Пользователь заблокирован' : 'Блокировка снята')
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось изменить блокировку'
        blockTarget.value = null
    } finally {
        blocking.value = false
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
                    <v-card-title>Пользователи</v-card-title>
                    <v-card-subtitle>{{ rangeLabel }}</v-card-subtitle>
                </div>

                <v-spacer />

                <v-text-field
                    v-model="search"
                    :prepend-inner-icon="mdiMagnify"
                    label="Поиск по имени или email"
                    hide-details
                    single-line
                    clearable
                    width="320"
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
            :items="users"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
        >
            <template #item.email_verified_at="{ item }">
                <v-chip
                    size="small"
                    variant="tonal"
                    :color="item.email_verified_at ? 'success' : 'warning'"
                    :prepend-icon="item.email_verified_at ? mdiCheckCircleOutline : mdiAlertCircleOutline"
                >
                    {{ item.email_verified_at ? 'Да' : 'Нет' }}
                </v-chip>
            </template>

            <template #item.role="{ item }">
                <v-chip
                    v-if="item.role"
                    size="x-small"
                    variant="tonal"
                    color="primary"
                    :prepend-icon="mdiShieldCheckOutline"
                >
                    {{ item.role }}
                </v-chip>
                <span v-else class="text-caption text-medium-emphasis">—</span>
            </template>

            <template #item.blocked="{ item }">
                <v-chip
                    size="small"
                    variant="tonal"
                    :color="item.blocked ? 'error' : 'success'"
                    :prepend-icon="item.blocked ? mdiLockOutline : mdiCheckCircleOutline"
                >
                    {{ item.blocked ? 'Заблокирован' : 'Активен' }}
                </v-chip>
            </template>

            <template #item.created_at="{ item }">
                {{ formatDate(item.created_at) }}
            </template>

            <template #item.actions="{ item }">
                <v-btn
                    :icon="item.blocked ? mdiLockOpenOutline : mdiLockOutline"
                    size="small"
                    variant="text"
                    :color="item.blocked ? 'success' : 'warning'"
                    :aria-label="item.blocked ? 'Разблокировать' : 'Заблокировать'"
                    :disabled="item.id === currentUserId"
                    @click="askBlock(item)"
                />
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
                    {{ appliedSearch === '' ? 'Пользователей пока нет' : 'Ничего не найдено' }}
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

        <v-dialog v-model="dialogOpen" max-width="520" persistent>
            <v-card :title="isEdit ? 'Изменить пользователя' : 'Новый пользователь'">
                <v-card-text>
                    <v-alert
                        v-if="formError"
                        type="error"
                        variant="tonal"
                        density="compact"
                        class="mb-4"
                        :text="formError"
                    />

                    <v-form class="d-flex flex-column ga-4" @submit.prevent="submit">
                        <v-text-field
                            v-model="form.name"
                            label="Имя"
                            :rules="nameRules"
                            :error-messages="fieldErrors.name"
                            :disabled="saving"
                        />

                        <v-text-field
                            v-model="form.email"
                            label="Email"
                            type="email"
                            autocomplete="off"
                            :rules="emailRules"
                            :error-messages="fieldErrors.email"
                            :disabled="saving"
                        />

                        <v-text-field
                            v-model="form.password"
                            :label="isEdit ? 'Новый пароль (необязательно)' : 'Пароль'"
                            type="password"
                            autocomplete="new-password"
                            :rules="passwordRules"
                            :error-messages="fieldErrors.password"
                            :disabled="saving"
                        />

                        <v-select
                            v-model="selectedRole"
                            :items="roles.map(r => ({ title: r.name, value: r.name }))"
                            item-title="title"
                            item-value="value"
                            label="Роль"
                            :rules="roleRules"
                            :error-messages="fieldErrors.role"
                            :prepend-inner-icon="mdiShieldCheckOutline"
                            :disabled="saving"
                            hint="Одна роль на пользователя: новая заменяет текущую"
                            persistent-hint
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
            <v-card title="Удалить пользователя?">
                <v-card-text>
                    {{ deleteTarget?.name }} ({{ deleteTarget?.email }}) будет помечен как удалённый.
                    Запись останется в БД (soft delete), но пропадёт из API.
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

        <v-dialog
            :model-value="blockTarget !== null"
            max-width="420"
            @update:model-value="blockTarget = null"
        >
            <v-card :title="blockTarget?.blocked ? 'Снять блокировку?' : 'Заблокировать пользователя?'">
                <v-card-text>
                    <div class="d-flex align-start">
                        <div class="flex-grow-1">
                            <template v-if="blockTarget?.blocked">
                                {{ blockTarget?.name }} ({{ blockTarget?.email }}) снова сможет войти.
                                Отозванные токены не восстанавливаются — нужен повторный вход.
                            </template>
                            <template v-else>
                                {{ blockTarget?.name }} ({{ blockTarget?.email }}) не сможет войти,
                                а все его активные сессии и токены будут отозваны.
                            </template>
                        </div>
                        <HelpHint context="users.block" />
                    </div>
                </v-card-text>

                <v-card-actions>
                    <v-spacer />
                    <v-btn variant="text" :disabled="blocking" @click="blockTarget = null">
                        Отмена
                    </v-btn>
                    <v-btn
                        :color="blockTarget?.blocked ? 'success' : 'warning'"
                        :loading="blocking"
                        @click="confirmBlock"
                    >
                        {{ blockTarget?.blocked ? 'Разблокировать' : 'Заблокировать' }}
                    </v-btn>
                </v-card-actions>
            </v-card>
        </v-dialog>

        <v-snackbar v-model="snackbar.show" timeout="2500" location="bottom right">
            {{ snackbar.text }}
        </v-snackbar>
    </v-card>
</template>
