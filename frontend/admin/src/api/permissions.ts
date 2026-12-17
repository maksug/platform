import { request } from './http'
import type {
    Permission,
    PermissionListResponse,
    PermissionName,
    RolePermissionsRequest,
    RolePermissionsResponse,
} from './types'

/** GET /api/v1/permissions — каталог прав. */
export async function fetchPermissions(): Promise<Permission[]> {
    const response = await request<PermissionListResponse>('/permissions')

    return response.data
}

/** GET /api/v1/roles/{id}/permissions — права роли (отсортированы сервером). */
export async function fetchRolePermissions(roleId: number): Promise<PermissionName[]> {
    const response = await request<RolePermissionsResponse>(`/roles/${roleId}/permissions`)

    return response.data
}

/** PUT /api/v1/roles/{id}/permissions — заменить набор прав роли. */
export async function updateRolePermissions(
    roleId: number,
    permissions: PermissionName[],
): Promise<PermissionName[]> {
    const payload: RolePermissionsRequest = { permissions }
    const response = await request<RolePermissionsResponse>(`/roles/${roleId}/permissions`, {
        method: 'PUT',
        body: payload,
    })

    return response.data
}
