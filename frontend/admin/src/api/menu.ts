import { request } from './http'
import type {
    MenuItem,
    MenuItemCreateRequest,
    MenuItemEnvelope,
    MenuItemListResponse,
    MenuItemUpdateRequest,
    MenuNode,
    MenuNodeListResponse,
} from './types'

/** GET /api/v1/menu — дерево меню, отфильтрованное сервером по правам. */
export async function fetchMenu(): Promise<MenuNode[]> {
    const response = await request<MenuNodeListResponse>('/menu')

    return response.data
}

/** GET /api/v1/menu-items — плоский список пунктов для редактора. */
export async function fetchMenuItems(): Promise<MenuItem[]> {
    const response = await request<MenuItemListResponse>('/menu-items')

    return response.data
}

/** POST /api/v1/menu-items — создать пункт меню. */
export async function createMenuItem(payload: MenuItemCreateRequest): Promise<MenuItem> {
    const envelope = await request<MenuItemEnvelope>('/menu-items', {
        method: 'POST',
        body: payload,
    })

    return envelope.data
}

/** PUT /api/v1/menu-items/{id} — обновить пункт меню. */
export async function updateMenuItem(
    id: number,
    payload: MenuItemUpdateRequest,
): Promise<MenuItem> {
    const envelope = await request<MenuItemEnvelope>(`/menu-items/${id}`, {
        method: 'PUT',
        body: payload,
    })

    return envelope.data
}

/** DELETE /api/v1/menu-items/{id} — удалить пункт (204). */
export function deleteMenuItem(id: number): Promise<void> {
    return request<void>(`/menu-items/${id}`, { method: 'DELETE' })
}
