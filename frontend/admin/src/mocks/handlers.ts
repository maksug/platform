import { HttpResponse, http } from 'msw'

import { demoAccount, demoRoles, demoToken, demoUsers } from './data'

/**
 * MSW-моки по контракту `contracts/openapi.yaml`.
 *
 * Формат ответов и кодов повторяет контракт: ошибка авторизации — 401
 * `Unauthenticated.`, неверные учётные данные — 422 с полем `email`
 * (не 401, чтобы клиент различал случаи), отзыв токена — 204 без тела.
 * CRUD пользователей и ролей ведёт состояние в памяти модуля — моки живут
 * до перезагрузки страницы.
 */
const api = import.meta.env.VITE_API_URL

const unauthorized = () =>
    HttpResponse.json({ message: 'Unauthenticated.' }, { status: 401 })

const notFound = () =>
    HttpResponse.json({ message: 'Not found.' }, { status: 404 })

const validationError = (field: string, message: string) =>
    HttpResponse.json(
        { message: 'The given data was invalid.', errors: { [field]: [message] } },
        { status: 422 },
    )

/** Проверяет Bearer-заголовок так же, как это делает Sanctum. */
function isAuthorized(request: Request): boolean {
    return request.headers.get('authorization') === `Bearer ${demoToken}`
}

/** Копия сида: мутации в моках не должны менять исходный массив. */
let users = [...demoUsers]
let roles = [...demoRoles]

let nextUserId = Math.max(0, ...users.map((u) => u.id)) + 1
let nextRoleId = Math.max(0, ...roles.map((r) => r.id)) + 1

function nowIso(): string {
    return new Date().toISOString()
}

export const handlers = [
    http.post(`${api}/auth/token`, async ({ request }) => {
        const body = (await request.json().catch(() => ({}))) as {
            email?: string
            password?: string
        }

        if (body.email !== demoAccount.email || body.password !== demoAccount.password) {
            return HttpResponse.json(
                {
                    message: 'The given data was invalid.',
                    errors: { email: ['Неверные учётные данные.'] },
                },
                { status: 422 },
            )
        }

        return HttpResponse.json(
            { token: demoToken, token_type: 'Bearer', user: demoAccount.user },
            { status: 201 },
        )
    }),

    http.delete(`${api}/auth/token`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        // 204: тело по контракту отсутствует.
        return new HttpResponse(null, { status: 204 })
    }),

    http.get(`${api}/me`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        return HttpResponse.json({ data: demoAccount.user })
    }),

    /* -----------------------------------------------------------------------
     * Users
     * -------------------------------------------------------------------- */

    http.get(`${api}/users`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const url = new URL(request.url)
        const search = url.searchParams.get('search')?.trim().toLowerCase() ?? ''
        const page = Math.max(1, Number(url.searchParams.get('page') ?? 1))
        const perPage = Math.max(1, Number(url.searchParams.get('per_page') ?? 20))

        const filtered =
            search === ''
                ? users
                : users.filter(
                      (user) =>
                          user.name.toLowerCase().includes(search) ||
                          user.email.toLowerCase().includes(search),
                  )

        const start = (page - 1) * perPage
        const slice = filtered.slice(start, start + perPage)
        const lastPage = Math.max(1, Math.ceil(filtered.length / perPage))

        return HttpResponse.json({
            data: slice,
            links: {
                first: `${api}/users?page=1`,
                last: `${api}/users?page=${lastPage}`,
                prev: page > 1 ? `${api}/users?page=${page - 1}` : null,
                next: page < lastPage ? `${api}/users?page=${page + 1}` : null,
            },
            meta: {
                current_page: page,
                from: slice.length > 0 ? start + 1 : null,
                last_page: lastPage,
                per_page: perPage,
                to: slice.length > 0 ? start + slice.length : null,
                total: filtered.length,
            },
        })
    }),

    http.post(`${api}/users`, async ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const body = (await request.json().catch(() => ({}))) as {
            name?: string
            email?: string
            password?: string
            role?: string
        }

        if (!body.name || !body.email) {
            return validationError('name', 'Заполните имя и email.')
        }
        if (!body.role) {
            return validationError('role', 'Роль обязательна: у пользователя ровно одна роль.')
        }
        if (!roles.some((role) => role.name === body.role)) {
            return validationError('role', `Роль не найдена: ${body.role}`)
        }
        if (users.some((user) => user.email === body.email)) {
            return validationError('email', 'Email уже занят.')
        }

        const timestamp = nowIso()
        const created = {
            id: nextUserId++,
            name: body.name,
            email: body.email,
            email_verified_at: null,
            role: body.role,
            created_at: timestamp,
            updated_at: timestamp,
        }

        users = [...users, created]

        return HttpResponse.json({ data: created }, { status: 201 })
    }),

    http.get(`${api}/users/:id`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const user = users.find((item) => item.id === Number(params.id))

        return user ? HttpResponse.json({ data: user }) : notFound()
    }),

    http.put(`${api}/users/:id`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = users.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const body = (await request.json().catch(() => ({}))) as {
            name?: string
            email?: string
            password?: string
        }

        if (body.email && users.some((user) => user.email === body.email && user.id !== Number(params.id))) {
            return validationError('email', 'Email уже занят.')
        }

        const updated = {
            ...users[index],
            ...(body.name === undefined ? {} : { name: body.name }),
            ...(body.email === undefined ? {} : { email: body.email }),
            updated_at: nowIso(),
        }

        users = users.map((item, i) => (i === index ? updated : item))

        return HttpResponse.json({ data: updated })
    }),

    http.delete(`${api}/users/:id`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = users.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        users = users.filter((item) => item.id !== Number(params.id))

        return new HttpResponse(null, { status: 204 })
    }),

    /* -----------------------------------------------------------------------
     * Assign role to user (одна роль на пользователя)
     * -------------------------------------------------------------------- */

    http.put(`${api}/users/:id/role`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = users.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const body = (await request.json().catch(() => ({}))) as { role?: string }

        if (!body.role) {
            return validationError('role', 'Роль обязательна: у пользователя ровно одна роль.')
        }
        if (!roles.some((role) => role.name === body.role)) {
            return validationError('role', `Роль не найдена: ${body.role}`)
        }

        const updated = { ...users[index], role: body.role, updated_at: nowIso() }

        users = users.map((item, i) => (i === index ? updated : item))

        return HttpResponse.json({ data: updated })
    }),

    /* -----------------------------------------------------------------------
     * Roles CRUD
     * -------------------------------------------------------------------- */

    http.get(`${api}/roles`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const url = new URL(request.url)
        const search = url.searchParams.get('search')?.trim().toLowerCase() ?? ''
        const page = Math.max(1, Number(url.searchParams.get('page') ?? 1))
        const perPage = Math.max(1, Number(url.searchParams.get('per_page') ?? 20))

        const filtered =
            search === ''
                ? roles
                : roles.filter((role) => role.name.toLowerCase().includes(search))

        const start = (page - 1) * perPage
        const slice = filtered.slice(start, start + perPage)
        const lastPage = Math.max(1, Math.ceil(filtered.length / perPage))

        return HttpResponse.json({
            data: slice,
            links: {
                first: `${api}/roles?page=1`,
                last: `${api}/roles?page=${lastPage}`,
                prev: page > 1 ? `${api}/roles?page=${page - 1}` : null,
                next: page < lastPage ? `${api}/roles?page=${page + 1}` : null,
            },
            meta: {
                current_page: page,
                from: slice.length > 0 ? start + 1 : null,
                last_page: lastPage,
                per_page: perPage,
                to: slice.length > 0 ? start + slice.length : null,
                total: filtered.length,
            },
        })
    }),

    http.post(`${api}/roles`, async ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const body = (await request.json().catch(() => ({}))) as { name?: string }

        if (!body.name || body.name.trim() === '') {
            return validationError('name', 'Укажите название роли.')
        }

        if (roles.some((role) => role.name === body.name)) {
            return validationError('name', 'Роль с таким названием уже существует.')
        }

        const timestamp = nowIso()
        const created = {
            id: nextRoleId++,
            name: body.name,
            guard_name: 'web',
            created_at: timestamp,
            updated_at: timestamp,
        }

        roles = [...roles, created]

        return HttpResponse.json({ data: created }, { status: 201 })
    }),

    http.get(`${api}/roles/:id`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const role = roles.find((item) => item.id === Number(params.id))

        return role ? HttpResponse.json({ data: role }) : notFound()
    }),

    http.put(`${api}/roles/:id`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = roles.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const body = (await request.json().catch(() => ({}))) as { name?: string }

        if (!body.name || body.name.trim() === '') {
            return validationError('name', 'Укажите название роли.')
        }

        if (roles.some((role) => role.name === body.name && role.id !== Number(params.id))) {
            return validationError('name', 'Роль с таким названием уже существует.')
        }

        const updated = { ...roles[index], name: body.name, updated_at: nowIso() }

        roles = roles.map((item, i) => (i === index ? updated : item))

        return HttpResponse.json({ data: updated })
    }),

    http.delete(`${api}/roles/:id`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = roles.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        // Роль у пользователя обязательна: назначенную роль удалить нельзя.
        const inUse = users.some((user) => user.role === roles[index].name)
        if (inUse) {
            return HttpResponse.json(
                { message: 'Роль назначена пользователям и не может быть удалена.' },
                { status: 409 },
            )
        }

        roles = roles.filter((item) => item.id !== Number(params.id))

        return new HttpResponse(null, { status: 204 })
    }),
]
