<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import type { DataTableHeader } from 'vuetify'

import { ApiError } from '@/api/http'
import { fetchPermissions, fetchRolePermissions, updateRolePermissions } from '@/api/permissions'
import { fetchRoles } from '@/api/roles'
import type { Permission, PermissionName, Role } from '@/api/types'
import HelpHint from '@/components/help/HelpHint.vue'
import { mdiContentSave, mdiKeyOutline, mdiRefresh } from '@/icons'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const roles = ref<Role[]>([])
const permissions = ref<Permission[]>([])
const matrix = ref<Record<number, PermissionName[]>>({})
const dirty = ref<Record<number, boolean>>({})
const loading = ref(false)
const saving = ref(false)
const error = ref<string | null>(null)

const canManage = computed(() => auth.can('roles.manage'))
const dirtyIds = computed(() =>
    Object.entries(dirty.value)
        .filter(([, isDirty]) => isDirty)
        .map(([id]) => Number(id)),
)

const headers = computed<DataTableHeader[]>(() => [
    { title: 'Право', key: 'name' },
    ...roles.value.map((role) => ({
        title: role.name,
        key: `role-${role.id}`,
        sortable: false,
        align: 'center' as const,
    })),
])

async function load(): Promise<void> {
    loading.value = true
    error.value = null

    try {
        const [rolesResponse, catalog] = await Promise.all([
            fetchRoles({ per_page: 100 }),
            fetchPermissions(),
        ])

        roles.value = rolesResponse.data
        permissions.value = [...catalog].sort((a, b) => a.name.localeCompare(b.name))

        const entries = await Promise.all(
            roles.value.map(async (role) => {
                const names = await fetchRolePermissions(role.id)

                return [role.id, names] as const
            }),
        )

        const loaded: Record<number, PermissionName[]> = {}
        for (const [roleId, names] of entries) {
            loaded[roleId] = names
        }

        matrix.value = loaded
        dirty.value = {}
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось загрузить матрицу прав'
    } finally {
        loading.value = false
    }
}

function hasPermission(roleId: number, permission: PermissionName): boolean {
    return matrix.value[roleId]?.includes(permission) ?? false
}

function toggle(roleId: number, permission: PermissionName, value: boolean): void {
    const current = matrix.value[roleId] ?? []
    const next = value
        ? [...current.filter((name) => name !== permission), permission]
        : current.filter((name) => name !== permission)

    matrix.value = { ...matrix.value, [roleId]: [...new Set(next)].sort() }
    dirty.value = { ...dirty.value, [roleId]: true }
}

async function save(): Promise<void> {
    if (saving.value || dirtyIds.value.length === 0) {
        return
    }

    saving.value = true
    error.value = null

    try {
        const ids = dirtyIds.value
        await Promise.all(
            ids.map(async (roleId) => {
                const saved = await updateRolePermissions(roleId, matrix.value[roleId] ?? [])
                matrix.value = { ...matrix.value, [roleId]: saved }
            }),
        )
        dirty.value = {}
        notify('Права сохранены')
    } catch (catched) {
        error.value =
            catched instanceof ApiError ? catched.message : 'Не удалось сохранить права'
    } finally {
        saving.value = false
    }
}

onMounted(load)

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
                <div class="d-flex align-center">
                    <div>
                        <v-card-title>Права ролей</v-card-title>
                        <v-card-subtitle>
                            Отметьте права для каждой роли и сохраните изменения
                        </v-card-subtitle>
                    </div>
                    <HelpHint context="permissions.matrix" />
                </div>

                <v-spacer />

                <v-btn variant="tonal" :prepend-icon="mdiRefresh" :loading="loading" @click="load">
                    Обновить
                </v-btn>

                <v-btn
                    v-if="canManage"
                    color="primary"
                    :prepend-icon="mdiContentSave"
                    :loading="saving"
                    :disabled="dirtyIds.length === 0"
                    @click="save"
                >
                    Сохранить
                </v-btn>
            </div>
        </v-card-item>

        <v-alert
            v-if="!canManage"
            class="mx-4 mb-4"
            type="info"
            variant="tonal"
            density="compact"
            text="У вашей роли нет права roles.manage — матрица доступна только для просмотра."
        />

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
            :items="permissions"
            :loading="loading"
            :items-per-page="-1"
            hide-default-footer
            density="comfortable"
            item-value="name"
        >
            <template #item.name="{ item }">
                <div class="d-flex align-center ga-2">
                    <v-icon size="small" color="primary" :icon="mdiKeyOutline" />
                    {{ item.name }}
                </div>
            </template>

            <template v-for="role in roles" :key="role.id" #[`item.role-${role.id}`]="{ item }">
                <v-checkbox
                    :model-value="hasPermission(role.id, item.name)"
                    hide-details
                    density="compact"
                    :disabled="!canManage || saving"
                    :aria-label="`${role.name}: ${item.name}`"
                    @update:model-value="(value: boolean | null) => toggle(role.id, item.name, Boolean(value))"
                />
            </template>

            <template #no-data>
                <div class="py-6 text-body-2 text-medium-emphasis">
                    {{ loading ? 'Загрузка…' : 'Прав пока нет' }}
                </div>
            </template>
        </v-data-table>

        <v-snackbar v-model="snackbar.show" timeout="2500" location="bottom right">
            {{ snackbar.text }}
        </v-snackbar>
    </v-card>
</template>
