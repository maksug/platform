<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import type { DataTableHeader } from 'vuetify'

import { fetchAuditLogs } from '@/api/auditLogs'
import { ApiError } from '@/api/http'
import type { AuditActionFilter, AuditLog, AuditSubjectFilter } from '@/api/types'
import {
    mdiChevronLeft,
    mdiChevronRight,
    mdiClose,
    mdiFilterVariant,
    mdiHistory,
    mdiRefresh,
} from '@/icons'

/**
 * Журнал действий: только чтение. Фильтры и пагинация на сервере —
 * клиент не режет список locally, иначе страницы не сходятся с API.
 */
const logs = ref<AuditLog[]>([])
const loading = ref(false)
const error = ref<string | null>(null)

const page = ref(1)
const perPage = ref(20)
const total = ref(0)
const lastPage = ref(1)

const filters = reactive({
    causer_id: '',
    subject: null as AuditSubjectFilter | null,
    action: null as AuditActionFilter | null,
    from: '',
    to: '',
})

const subjectOptions = [
    { title: 'Пользователи', value: 'user' },
    { title: 'Роли', value: 'role' },
]

const actionOptions: { title: string; value: AuditActionFilter }[] = [
    { title: 'Пользователь создан', value: 'user.created' },
    { title: 'Пользователь изменён', value: 'user.updated' },
    { title: 'Пользователь удалён', value: 'user.deleted' },
    { title: 'Роль назначена', value: 'user.role.assigned' },
    { title: 'Пользователь заблокирован', value: 'user.blocked' },
    { title: 'Пользователь разблокирован', value: 'user.unblocked' },
    { title: 'Вход', value: 'user.authenticated' },
    { title: 'Выход', value: 'user.logout' },
    { title: 'Роль создана', value: 'role.created' },
    { title: 'Роль изменена', value: 'role.updated' },
    { title: 'Роль удалена', value: 'role.deleted' },
]

const headers: DataTableHeader[] = [
    { title: 'Когда', key: 'occurred_at', sortable: false, width: 180 },
    { title: 'Действие', key: 'action', sortable: false, width: 200 },
    { title: 'Кто', key: 'causer', sortable: false, width: 200 },
    { title: 'Объект', key: 'subject', sortable: false, width: 120 },
    { title: 'Детали', key: 'properties', sortable: false },
    { title: 'IP', key: 'ip', sortable: false, width: 140 },
]

const rangeLabel = computed(() => {
    if (total.value === 0) {
        return 'Записей нет'
    }

    const from = (page.value - 1) * perPage.value + 1
    const to = Math.min(page.value * perPage.value, total.value)

    return `${from}–${to} из ${total.value}`
})

const hasFilters = computed(
    () =>
        filters.causer_id.trim() !== '' ||
        filters.subject !== null ||
        filters.action !== null ||
        filters.from !== '' ||
        filters.to !== '',
)

const occurredFormatter = new Intl.DateTimeFormat('ru-RU', {
    dateStyle: 'short',
    timeStyle: 'medium',
})

function formatOccurredAt(value: string): string {
    const date = new Date(value)

    return Number.isNaN(date.getTime()) ? value : occurredFormatter.format(date)
}

/** `datetime-local` отдаёт локальное время без таймзоны — переводим в UTC ISO. */
function toIso(local: string): string | undefined {
    if (local.trim() === '') {
        return undefined
    }

    const date = new Date(local)

    return Number.isNaN(date.getTime()) ? undefined : date.toISOString()
}

function actionTitle(action: string): string {
    return actionOptions.find((item) => item.value === action)?.title ?? action
}

function actionColor(action: string): string {
    if (action.endsWith('.created')) {
        return 'success'
    }
    if (action.endsWith('.deleted')) {
        return 'error'
    }
    if (action.endsWith('.updated')) {
        return 'info'
    }
    if (action.endsWith('role.assigned')) {
        return 'warning'
    }
    if (action.endsWith('.blocked')) {
        return 'error'
    }
    if (action.endsWith('.unblocked')) {
        return 'success'
    }

    return 'primary'
}

/** Короткая подпись контекста: журнал хранит только белый список полей. */
function formatProperties(properties: AuditLog['properties']): string {
    if (properties === null || properties === undefined) {
        return '—'
    }

    if (Array.isArray(properties.fields)) {
        return `поля: ${properties.fields.map(String).join(', ')}`
    }

    if ('from' in properties && 'to' in properties) {
        return `${String(properties.from)} → ${String(properties.to)}`
    }

    const single = properties.name ?? properties.role ?? properties.device_name
    if (typeof single === 'string') {
        return single
    }

    return JSON.stringify(properties)
}

async function load(): Promise<void> {
    loading.value = true
    error.value = null

    try {
        const causerId = Number(filters.causer_id.trim())

        const response = await fetchAuditLogs({
            causer_id: filters.causer_id.trim() === '' || Number.isNaN(causerId) ? undefined : causerId,
            subject: filters.subject ?? undefined,
            action: filters.action ?? undefined,
            from: toIso(filters.from),
            to: toIso(filters.to),
            page: page.value,
            per_page: perPage.value,
        })

        logs.value = response.data
        total.value = response.meta.total
        lastPage.value = response.meta.last_page
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось загрузить журнал'
    } finally {
        loading.value = false
    }
}

function apply(): void {
    page.value = 1
    void load()
}

function clearFilters(): void {
    filters.causer_id = ''
    filters.subject = null
    filters.action = null
    filters.from = ''
    filters.to = ''
    apply()
}

function goTo(target: number): void {
    if (target < 1 || target > lastPage.value || target === page.value) {
        return
    }

    page.value = target
    void load()
}

onMounted(load)
</script>

<template>
    <v-card>
        <v-card-item>
            <div class="d-flex align-center flex-wrap ga-3">
                <div>
                    <v-card-title class="d-flex align-center ga-2">
                        <v-icon size="small" color="primary">{{ mdiHistory }}</v-icon>
                        Журнал действий
                    </v-card-title>
                    <v-card-subtitle>{{ rangeLabel }}</v-card-subtitle>
                </div>

                <v-spacer />

                <v-btn
                    v-if="hasFilters"
                    variant="text"
                    :prepend-icon="mdiClose"
                    @click="clearFilters"
                >
                    Сбросить фильтры
                </v-btn>

                <v-btn variant="tonal" :prepend-icon="mdiRefresh" :loading="loading" @click="load">
                    Обновить
                </v-btn>
            </div>
        </v-card-item>

        <v-card-text>
            <div class="d-flex align-center flex-wrap ga-3">
                <v-text-field
                    v-model="filters.causer_id"
                    label="ID исполнителя"
                    type="number"
                    hide-details
                    clearable
                    width="180"
                    @keyup.enter="apply"
                    @click:clear="apply"
                />

                <v-select
                    v-model="filters.subject"
                    :items="subjectOptions"
                    item-title="title"
                    item-value="value"
                    label="Объект"
                    hide-details
                    clearable
                    width="180"
                    @update:model-value="apply"
                />

                <v-select
                    v-model="filters.action"
                    :items="actionOptions"
                    item-title="title"
                    item-value="value"
                    label="Действие"
                    hide-details
                    clearable
                    width="240"
                    @update:model-value="apply"
                />

                <v-text-field
                    v-model="filters.from"
                    label="Начало периода"
                    type="datetime-local"
                    hide-details
                    clearable
                    width="220"
                />

                <v-text-field
                    v-model="filters.to"
                    label="Конец периода"
                    type="datetime-local"
                    hide-details
                    clearable
                    width="220"
                />

                <v-btn color="primary" :prepend-icon="mdiFilterVariant" @click="apply">
                    Применить
                </v-btn>
            </div>
        </v-card-text>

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
            :items="logs"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
        >
            <template #item.occurred_at="{ item }">
                {{ formatOccurredAt(item.occurred_at) }}
            </template>

            <template #item.action="{ item }">
                <v-chip
                    :color="actionColor(item.action)"
                    size="small"
                    variant="tonal"
                    :title="item.action"
                >
                    {{ actionTitle(item.action) }}
                </v-chip>
            </template>

            <template #item.causer="{ item }">
                <div v-if="item.causer_id !== null && item.causer_id !== undefined">
                    <div class="text-body-2">#{{ item.causer_id }}</div>
                    <div v-if="item.causer_role" class="text-caption text-medium-emphasis">
                        {{ item.causer_role }}
                    </div>
                </div>
                <span v-else class="text-medium-emphasis">система</span>
            </template>

            <template #item.subject="{ item }">
                <span
                    v-if="item.subject_type && item.subject_id !== null && item.subject_id !== undefined"
                >
                    {{ item.subject_type }}#{{ item.subject_id }}
                </span>
                <span v-else class="text-medium-emphasis">—</span>
            </template>

            <template #item.properties="{ item }">
                <span class="text-body-2">{{ formatProperties(item.properties) }}</span>
            </template>

            <template #item.ip="{ item }">
                <span class="text-body-2">{{ item.ip ?? '—' }}</span>
            </template>

            <template #no-data>
                <div class="py-6 text-body-2 text-medium-emphasis">
                    {{ hasFilters ? 'По заданным фильтрам записей нет' : 'Журнал пуст' }}
                </div>
            </template>
        </v-data-table>

        <v-divider />

        <div class="d-flex align-center ga-2 px-4 py-2">
            <span class="text-body-2 text-medium-emphasis">
                Страница {{ page }} из {{ lastPage }}
            </span>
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
    </v-card>
</template>
