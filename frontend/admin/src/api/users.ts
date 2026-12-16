import { request } from './http'
import type {
    User,
    UserBlockRequest,
    UserCreateRequest,
    UserEnvelope,
    UserListResponse,
    UserUpdateRequest,
} from './types'

/** Параметры списка: серверная пагинация и поиск по имени/email. */
export interface ListUsersParams {
    search?: string
    page?: number
    per_page?: number
}

function toQuery(params: ListUsersParams): string {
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

/** GET /api/v1/users — постраничный список с поиском. */
export function fetchUsers(params: ListUsersParams = {}): Promise<UserListResponse> {
    return request<UserListResponse>(`/users${toQuery(params)}`)
}

/** GET /api/v1/users/{id} — один пользователь. */
export async function fetchUser(id: number): Promise<User> {
    const envelope = await request<UserEnvelope>(`/users/${id}`)

    return envelope.data
}

/** POST /api/v1/users — создание пользователя. */
export async function createUser(payload: UserCreateRequest): Promise<User> {
    const envelope = await request<UserEnvelope>('/users', { method: 'POST', body: payload })

    return envelope.data
}

/** PUT /api/v1/users/{id} — обновление пользователя. */
export async function updateUser(id: number, payload: UserUpdateRequest): Promise<User> {
    const envelope = await request<UserEnvelope>(`/users/${id}`, { method: 'PUT', body: payload })

    return envelope.data
}

/** DELETE /api/v1/users/{id} — мягкое удаление (204). */
export function deleteUser(id: number): Promise<void> {
    return request<void>(`/users/${id}`, { method: 'DELETE' })
}

/**
 * PUT /api/v1/users/{id}/block — блокировка или разблокировка админом.
 * Блокировка завершает сессии пользователя на сервере.
 */
export async function setUserBlocked(id: number, payload: UserBlockRequest): Promise<User> {
    const envelope = await request<UserEnvelope>(`/users/${id}/block`, {
        method: 'PUT',
        body: payload,
    })

    return envelope.data
}
