import type { Role, User } from '@/api/types'

/**
 * Данные для MSW-моков. Имитируют ответ Laravel: id целые, даты ISO-8601,
 * поля ровно из схемы `User` / `Role` контракта — лишнего фронт не должен видеть.
 * У пользователя ровно одна роль: `role` — строка, а не массив.
 */
export const demoRoles: Role[] = [
    { id: 1, name: 'user', guard_name: 'web', created_at: '2026-01-01T00:00:00Z', updated_at: '2026-01-01T00:00:00Z' },
    { id: 2, name: 'admin', guard_name: 'web', created_at: '2026-01-01T00:00:00Z', updated_at: '2026-01-01T00:00:00Z' },
    { id: 3, name: 'editor', guard_name: 'web', created_at: '2026-01-05T10:00:00Z', updated_at: '2026-01-05T10:00:00Z' },
]

export const demoUsers: User[] = [
    {
        id: 1,
        name: 'Anna Petrova',
        email: 'anna@example.com',
        email_verified_at: '2026-01-10T09:00:00Z',
        role: 'admin',
        created_at: '2026-01-01T09:00:00Z',
        updated_at: '2026-02-14T12:30:00Z',
    },
    {
        id: 2,
        name: 'Boris Smirnov',
        email: 'boris@example.com',
        email_verified_at: null,
        role: 'user',
        created_at: '2026-01-04T11:20:00Z',
        updated_at: '2026-01-04T11:20:00Z',
    },
    {
        id: 3,
        name: 'Vera Kuznetsova',
        email: 'vera@example.com',
        email_verified_at: '2026-01-20T15:45:00Z',
        role: 'editor',
        created_at: '2026-01-15T08:05:00Z',
        updated_at: '2026-03-02T18:10:00Z',
    },
    {
        id: 4,
        name: 'Dmitry Volkov',
        email: 'dmitry@example.com',
        email_verified_at: '2026-02-01T07:30:00Z',
        role: 'user',
        created_at: '2026-02-01T07:25:00Z',
        updated_at: '2026-02-01T07:30:00Z',
    },
    {
        id: 5,
        name: 'Elena Orlova',
        email: 'elena@example.com',
        email_verified_at: null,
        role: 'user',
        created_at: '2026-02-19T19:40:00Z',
        updated_at: '2026-02-19T19:40:00Z',
    },
]

/** Учётная запись для входа в модах: пароль проверяется в handlers.ts. */
export const demoAccount = {
    email: 'admin@example.com',
    password: 'password',
    user: {
        id: 99,
        name: 'Site Administrator',
        email: 'admin@example.com',
        email_verified_at: '2026-01-01T00:00:00Z',
        role: 'admin',
        created_at: '2026-01-01T00:00:00Z',
        updated_at: '2026-01-01T00:00:00Z',
    } satisfies User,
}

/** Токен, который выдаёт мок. Настоящий Sanctum выглядит иначе, но клиенту всё равно. */
export const demoToken = '1|mock-admin-token-foundation'
