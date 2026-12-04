/**
 * HTTP-слой админки.
 *
 * Один базовый URL (`VITE_API_URL`), авторизация — Bearer-токен Sanctum,
 * cookie-сессии не используются. Ошибки разбираются по формату из контракта
 * (`Error` / `ValidationError`), а не по тексту сообщения.
 */

const TOKEN_STORAGE_KEY = 'foundation.admin.token'

export class ApiError extends Error {
    constructor(
        readonly status: number,
        message: string,
        /** Полевые ошибки 422 из Laravel: { email: ['Неверные учётные данные.'] } */
        readonly fieldErrors: Record<string, string[]> = {},
    ) {
        super(message)
        this.name = 'ApiError'
    }

    /** Ошибки полей для конкретного input (Vuetify `:rules` / `:error-messages`). */
    errorsFor(field: string): string[] {
        return this.fieldErrors[field] ?? []
    }
}

let accessToken: string | null = localStorage.getItem(TOKEN_STORAGE_KEY)

/**
 * Колбэк срабатывает на 401 от API: токен протух или был отозван в другом
 * месте. Назначается из стора, чтобы не создавать цикл http -> store -> http.
 */
let onUnauthorized: (() => void) | null = null

export function setUnauthorizedHandler(handler: () => void): void {
    onUnauthorized = handler
}

export function getToken(): string | null {
    return accessToken
}

export function setToken(token: string | null): void {
    accessToken = token
    if (token === null) {
        localStorage.removeItem(TOKEN_STORAGE_KEY)
    } else {
        localStorage.setItem(TOKEN_STORAGE_KEY, token)
    }
}

interface RequestOptions {
    method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
    body?: unknown
    /** false — запрос без Authorization (выдача токена). По умолчанию true. */
    auth?: boolean
}

export async function request<T>(path: string, options: RequestOptions = {}): Promise<T> {
    const { method = 'GET', body, auth = true } = options

    const headers: Record<string, string> = { Accept: 'application/json' }
    if (body !== undefined) {
        headers['Content-Type'] = 'application/json'
    }
    if (auth && accessToken !== null) {
        headers.Authorization = `Bearer ${accessToken}`
    }

    const response = await fetch(`${import.meta.env.VITE_API_URL}${path}`, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
    })

    if (response.status === 401 && auth) {
        onUnauthorized?.()
    }

    // 204 No Content: отзыв токена, тело отсутствует по контракту.
    if (response.status === 204) {
        return undefined as T
    }

    const payload: unknown = await response.json().catch(() => null)

    if (!response.ok) {
        throw toApiError(response.status, payload)
    }

    return payload as T
}

/** Разбирает тело ошибки по схемам `Error` и `ValidationError` из контракта. */
function toApiError(status: number, payload: unknown): ApiError {
    if (payload !== null && typeof payload === 'object') {
        const body = payload as { message?: unknown; errors?: unknown }
        const message = typeof body.message === 'string' ? body.message : 'Ошибка запроса'

        const fieldErrors: Record<string, string[]> = {}
        if (body.errors !== null && typeof body.errors === 'object') {
            for (const [field, messages] of Object.entries(body.errors as Record<string, unknown>)) {
                fieldErrors[field] = Array.isArray(messages) ? messages.map(String) : [String(messages)]
            }
        }

        return new ApiError(status, message, fieldErrors)
    }

    return new ApiError(status, `Ошибка запроса (${status})`)
}
