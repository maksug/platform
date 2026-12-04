import { request } from './http'
import type { TokenRequest, TokenResponse, User } from './types'

/**
 * Форма входа: `device_name` есть в схеме контракта, но клиент задаёт его
 * сам — пользователь его не вводит.
 */
export type LoginPayload = Omit<TokenRequest, 'device_name'>

/** POST /api/v1/auth/token — выдача персонального токена Sanctum. */
export function issueToken(payload: LoginPayload): Promise<TokenResponse> {
    const body: TokenRequest = { ...payload, device_name: 'admin' }

    return request<TokenResponse>('/auth/token', { method: 'POST', auth: false, body })
}

/** DELETE /api/v1/auth/token — отзыв токена, которым авторизован запрос. */
export function revokeToken(): Promise<void> {
    return request<void>('/auth/token', { method: 'DELETE' })
}

/** GET /api/v1/me — текущий пользователь. */
export async function fetchMe(): Promise<User> {
    const envelope = await request<{ data: User }>('/me')
    return envelope.data
}
