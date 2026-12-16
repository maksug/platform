import { HttpResponse, http } from 'msw'

import { demoAccount, demoAuditLogs, demoRoles, demoToken, demoUsers } from './data'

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

/* -------------------------------------------------------------------------
 * Журнал действий: страница только читает, мутации дописывают записи
 * ---------------------------------------------------------------------- */

let auditLogs = [...demoAuditLogs]
let nextAuditLogId = Math.max(0, ...auditLogs.map((log) => log.id)) + 1

/** Мок-исполнитель: всё в демо делает администратор из `demoAccount`. */
const mockCauser = { id: demoAccount.user.id, role: 'admin' as string | null }

interface AuditEntry {
    action: string
    subjectType: string | null
    subjectId: number | null
    properties: Record<string, unknown> | null
    route: string
    statusCode: number
}

function logAudit(entry: AuditEntry): void {
    auditLogs = [
        {
            id: nextAuditLogId++,
            action: entry.action,
            causer_id: mockCauser.id,
            causer_role: mockCauser.role,
            subject_type: entry.subjectType,
            subject_id: entry.subjectId,
            properties: entry.properties,
            route: entry.route,
            ip: '127.0.0.1',
            user_agent: 'MSW mock',
            request_id: crypto.randomUUID(),
            status_code: entry.statusCode,
            occurred_at: nowIso(),
        },
        ...auditLogs,
    ]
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

        logAudit({
            action: 'user.authenticated',
            subjectType: 'user',
            subjectId: demoAccount.user.id,
            properties: { device_name: 'MSW mock' },
            route: 'api.v1.auth.token.store',
            statusCode: 201,
        })

        return HttpResponse.json(
            { token: demoToken, token_type: 'Bearer', user: demoAccount.user },
            { status: 201 },
        )
    }),

    http.delete(`${api}/auth/token`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        logAudit({
            action: 'user.logout',
            subjectType: 'user',
            subjectId: demoAccount.user.id,
            properties: null,
            route: 'api.v1.auth.token.destroy',
            statusCode: 204,
        })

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
            blocked: false,
            created_at: timestamp,
            updated_at: timestamp,
        }

        users = [...users, created]

        logAudit({
            action: 'user.created',
            subjectType: 'user',
            subjectId: created.id,
            properties: { role: created.role },
            route: 'api.v1.users.store',
            statusCode: 201,
        })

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

        const changedFields = (['name', 'email'] as const).filter(
            (field) => body[field] !== undefined && body[field] !== users[index][field],
        )

        users = users.map((item, i) => (i === index ? updated : item))

        if (changedFields.length > 0) {
            logAudit({
                action: 'user.updated',
                subjectType: 'user',
                subjectId: updated.id,
                properties: { fields: changedFields },
                route: 'api.v1.users.update',
                statusCode: 200,
            })
        }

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

        logAudit({
            action: 'user.deleted',
            subjectType: 'user',
            subjectId: Number(params.id),
            properties: null,
            route: 'api.v1.users.destroy',
            statusCode: 204,
        })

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

        const previousRole = users[index].role
        const updated = { ...users[index], role: body.role, updated_at: nowIso() }

        users = users.map((item, i) => (i === index ? updated : item))

        logAudit({
            action: 'user.role.assigned',
            subjectType: 'user',
            subjectId: updated.id,
            properties: { from: previousRole, to: body.role },
            route: 'api.v1.users.role.update',
            statusCode: 200,
        })

        return HttpResponse.json({ data: updated })
    }),

    /* -----------------------------------------------------------------------
     * Block / unblock user (только админ)
     * -------------------------------------------------------------------- */

    http.put(`${api}/users/:id/block`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = users.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const body = (await request.json().catch(() => ({}))) as { blocked?: boolean }

        if (typeof body.blocked !== 'boolean') {
            return validationError(
                'blocked',
                'Укажите, блокировать учётную запись или снять блокировку.',
            )
        }

        if (body.blocked && users[index].id === demoAccount.user.id) {
            return validationError('blocked', 'Нельзя заблокировать собственную учётную запись.')
        }

        const wasBlocked = users[index].blocked
        const updated = { ...users[index], blocked: body.blocked, updated_at: nowIso() }

        users = users.map((item, i) => (i === index ? updated : item))

        logAudit({
            action: body.blocked ? 'user.blocked' : 'user.unblocked',
            subjectType: 'user',
            subjectId: updated.id,
            properties: { from: wasBlocked, to: body.blocked },
            route: 'api.v1.users.block.update',
            statusCode: 200,
        })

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

        logAudit({
            action: 'role.created',
            subjectType: 'role',
            subjectId: created.id,
            properties: { name: created.name },
            route: 'api.v1.roles.store',
            statusCode: 201,
        })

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

        const previousName = roles[index].name
        const updated = { ...roles[index], name: body.name, updated_at: nowIso() }

        roles = roles.map((item, i) => (i === index ? updated : item))

        if (previousName !== updated.name) {
            logAudit({
                action: 'role.updated',
                subjectType: 'role',
                subjectId: updated.id,
                properties: { from: previousName, to: updated.name },
                route: 'api.v1.roles.update',
                statusCode: 200,
            })
        }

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

        const removedName = roles[index].name

        roles = roles.filter((item) => item.id !== Number(params.id))

        logAudit({
            action: 'role.deleted',
            subjectType: 'role',
            subjectId: Number(params.id),
            properties: { name: removedName },
            route: 'api.v1.roles.destroy',
            statusCode: 204,
        })

        return new HttpResponse(null, { status: 204 })
    }),

    /* -----------------------------------------------------------------------
     * Audit log (только чтение)
     * -------------------------------------------------------------------- */

    http.get(`${api}/audit-logs`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const url = new URL(request.url)
        const causerId = url.searchParams.get('causer_id')
        const subject = url.searchParams.get('subject')
        const subjectId = url.searchParams.get('subject_id')
        const action = url.searchParams.get('action')
        const from = url.searchParams.get('from')
        const to = url.searchParams.get('to')
        const page = Math.max(1, Number(url.searchParams.get('page') ?? 1))
        const perPage = Math.max(1, Number(url.searchParams.get('per_page') ?? 20))

        const filtered = auditLogs
            .filter((log) => causerId === null || log.causer_id === Number(causerId))
            .filter((log) => subject === null || log.subject_type === subject)
            .filter((log) => subjectId === null || log.subject_id === Number(subjectId))
            .filter((log) => action === null || log.action === action)
            .filter((log) => from === null || Date.parse(log.occurred_at) >= Date.parse(from))
            .filter((log) => to === null || Date.parse(log.occurred_at) <= Date.parse(to))
            .sort(
                (a, b) =>
                    Date.parse(b.occurred_at) - Date.parse(a.occurred_at) || b.id - a.id,
            )

        const start = (page - 1) * perPage
        const slice = filtered.slice(start, start + perPage)
        const lastPage = Math.max(1, Math.ceil(filtered.length / perPage))

        return HttpResponse.json({
            data: slice,
            links: {
                first: `${api}/audit-logs?page=1`,
                last: `${api}/audit-logs?page=${lastPage}`,
                prev: page > 1 ? `${api}/audit-logs?page=${page - 1}` : null,
                next: page < lastPage ? `${api}/audit-logs?page=${page + 1}` : null,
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
]
