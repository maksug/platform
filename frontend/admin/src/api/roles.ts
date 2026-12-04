import { request } from './http'
import type {
    AssignRoleRequest,
    Role,
    RoleEnvelope,
    RoleListResponse,
    RoleRequest,
    UserEnvelope,
} from './types'

export interface ListRolesParams {
    search?: string
    page?: number
    per_page?: number
}

function toQuery(params: ListRolesParams): string {
    const query = new URLSearchParams()

    if (params.search) {
        query.set('search', params.search)
    }
    if (params.page !== undefined) {
        query.set('page', String(params.page))
    }
    if (params.per_page !== undefined) {
        query.set('per_page', String(params.per_page))
    }

    const serialized = query.toString()

    return serialized === '' ? '' : `?${serialized}`
}

/** GET /api/v1/roles — постраничный список ролей. */
export function fetchRoles(params: ListRolesParams = {}): Promise<RoleListResponse> {
    return request<RoleListResponse>(`/roles${toQuery(params)}`)
}

/** GET /api/v1/roles/{id} — одна роль. */
export async function fetchRole(id: number): Promise<Role> {
    const envelope = await request<RoleEnvelope>(`/roles/${id}`)

    return envelope.data
}

/** POST /api/v1/roles — создать роль. */
export async function createRole(payload: RoleRequest): Promise<Role> {
    const envelope = await request<RoleEnvelope>('/roles', { method: 'POST', body: payload })

    return envelope.data
}

/** PUT /api/v1/roles/{id} — обновить роль. */
export async function updateRole(id: number, payload: RoleRequest): Promise<Role> {
    const envelope = await request<RoleEnvelope>(`/roles/${id}`, { method: 'PUT', body: payload })

    return envelope.data
}

/** DELETE /api/v1/roles/{id} — удалить роль (204). */
export function deleteRole(id: number): Promise<void> {
    return request<void>(`/roles/${id}`, { method: 'DELETE' })
}

/** PUT /api/v1/users/{id}/role — назначить единственную роль пользователю. */
export async function assignUserRole(userId: number, payload: AssignRoleRequest): Promise<import('./types').User> {
    const envelope = await request<UserEnvelope>(`/users/${userId}/role`, { method: 'PUT', body: payload })

    return envelope.data
}
