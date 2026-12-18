import { HttpResponse, http } from 'msw'

import type { HelpArticle, MenuItem, MenuNode, PermissionName } from '@/api/types'
import {
    allPermissions,
    demoAccount,
    demoAuditLogs,
    demoHelpArticles,
    demoMenuItems,
    demoPermissions,
    demoRolePermissions,
    demoRoles,
    demoToken,
    demoUsers,
} from './data'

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
let users = demoUsers.map((user) => ({ ...user, permissions: [...user.permissions] }))
let roles = [...demoRoles]
let rolePermissions: Record<string, PermissionName[]> = Object.fromEntries(
    Object.entries(demoRolePermissions).map(([role, names]) => [role, [...names]]),
)
let menuItems: MenuItem[] = demoMenuItems.map((item) => ({ ...item }))
let helpArticles: HelpArticle[] = demoHelpArticles.map((article) => ({ ...article }))

let nextUserId = Math.max(0, ...users.map((u) => u.id)) + 1
let nextRoleId = Math.max(0, ...roles.map((r) => r.id)) + 1
let nextMenuItemId = Math.max(0, ...menuItems.map((item) => item.id)) + 1
let nextHelpArticleId = Math.max(0, ...helpArticles.map((article) => article.id)) + 1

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

interface MenuItemBody {
    parent_id?: number | null
    label?: string
    icon?: string | null
    route_name?: string | null
    url?: string | null
    sort_order?: number
    permission?: PermissionName | null
    requires_auth?: boolean
}

function optionalText(value: string | null | undefined, fallback: string | null): string | null {
    if (value === undefined) {
        return fallback
    }
    if (value === null) {
        return null
    }

    const trimmed = value.trim()

    return trimmed === '' ? null : trimmed
}

/** Является ли candidateId потомком ancestorId (защита от циклов в дереве). */
function isDescendant(candidateId: number, ancestorId: number): boolean {
    let current = menuItems.find((item) => item.id === candidateId)
    const seen = new Set<number>()

    while (current !== undefined && current.parent_id !== null) {
        const parentId = current.parent_id
        if (parentId === ancestorId) {
            return true
        }
        if (seen.has(parentId)) {
            break
        }
        seen.add(parentId)
        current = menuItems.find((item) => item.id === parentId)
    }

    return false
}

/** Дерево меню с той же фильтрацией по правам, что и в MenuService. */
function buildMenuTree(
    items: MenuItem[],
    permissions: PermissionName[] | null,
): MenuNode[] {
    const childrenOf = new Map<number | null, MenuItem[]>()

    for (const item of items) {
        const siblings = childrenOf.get(item.parent_id) ?? []
        siblings.push(item)
        childrenOf.set(item.parent_id, siblings)
    }

    for (const siblings of childrenOf.values()) {
        siblings.sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
    }

    const build = (parentId: number | null): MenuNode[] => {
        const nodes: MenuNode[] = []

        for (const item of childrenOf.get(parentId) ?? []) {
            if (item.requires_auth) {
                if (permissions === null) {
                    continue
                }
                if (item.permission !== null && !permissions.includes(item.permission)) {
                    continue
                }
            }

            const children = build(item.id)
            if (children.length === 0 && item.route_name === null && item.url === null) {
                continue
            }

            nodes.push({
                id: item.id,
                label: item.label,
                icon: item.icon,
                route_name: item.route_name,
                url: item.url,
                permission: item.permission,
                requires_auth: item.requires_auth,
                children,
            })
        }

        return nodes
    }

    return build(null)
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
            permissions: [...(rolePermissions[body.role] ?? [])],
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
        const updated = {
            ...users[index],
            role: body.role,
            permissions: [...(rolePermissions[body.role] ?? [])],
            updated_at: nowIso(),
        }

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
            rolePermissions[updated.name] = rolePermissions[previousName] ?? []
            delete rolePermissions[previousName]
            users = users.map((user) =>
                user.role === previousName ? { ...user, role: updated.name } : user,
            )
        }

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
        delete rolePermissions[removedName]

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
     * Permissions & role permissions
     * -------------------------------------------------------------------- */

    http.get(`${api}/permissions`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        return HttpResponse.json({ data: demoPermissions })
    }),

    http.get(`${api}/roles/:id/permissions`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const role = roles.find((item) => item.id === Number(params.id))
        if (role === undefined) {
            return notFound()
        }

        return HttpResponse.json({ data: rolePermissions[role.name] ?? [] })
    }),

    http.put(`${api}/roles/:id/permissions`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const role = roles.find((item) => item.id === Number(params.id))
        if (role === undefined) {
            return notFound()
        }

        const body = (await request.json().catch(() => ({}))) as { permissions?: unknown }

        if (!Array.isArray(body.permissions)) {
            return validationError('permissions', 'Укажите список прав.')
        }

        const requested = body.permissions.map(String)
        const unknown = requested.find((name) => !allPermissions.includes(name as PermissionName))
        if (unknown !== undefined) {
            return validationError('permissions.0', 'Неизвестное право.')
        }

        const from = [...(rolePermissions[role.name] ?? [])]
        const to = [...new Set(requested as PermissionName[])].sort()

        rolePermissions[role.name] = to
        users = users.map((user) =>
            user.role === role.name ? { ...user, permissions: [...to] } : user,
        )
        if (demoAccount.user.role === role.name) {
            demoAccount.user.permissions = [...to]
        }

        logAudit({
            action: 'role.permissions.updated',
            subjectType: 'role',
            subjectId: role.id,
            properties: { from, to },
            route: 'api.v1.roles.permissions.update',
            statusCode: 200,
        })

        return HttpResponse.json({ data: to })
    }),

    /* -----------------------------------------------------------------------
     * Menu: публичное дерево и CRUD пунктов
     * -------------------------------------------------------------------- */

    http.get(`${api}/menu`, ({ request }) => {
        const permissions = isAuthorized(request) ? demoAccount.user.permissions : null

        return HttpResponse.json({ data: buildMenuTree(menuItems, permissions) })
    }),

    http.get(`${api}/menu-items`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        return HttpResponse.json({ data: menuItems })
    }),

    http.post(`${api}/menu-items`, async ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const body = (await request.json().catch(() => ({}))) as MenuItemBody
        const label = typeof body.label === 'string' ? body.label.trim() : ''

        if (label === '') {
            return validationError('label', 'Укажите название пункта.')
        }

        const parentId = body.parent_id ?? null
        if (parentId !== null && !menuItems.some((item) => item.id === parentId)) {
            return validationError('parent_id', 'Родительский пункт не найден.')
        }

        const routeName = optionalText(body.route_name, null)
        const url = optionalText(body.url, null)
        if (routeName !== null && url !== null) {
            return validationError('route_name', 'Укажите или имя маршрута, или URL.')
        }

        const permission = body.permission ?? null
        if (permission !== null && !allPermissions.includes(permission)) {
            return validationError('permission', 'Неизвестное право.')
        }

        const timestamp = nowIso()
        const created: MenuItem = {
            id: nextMenuItemId++,
            parent_id: parentId,
            label,
            icon: optionalText(body.icon, null),
            route_name: routeName,
            url,
            sort_order: typeof body.sort_order === 'number' ? body.sort_order : 0,
            permission,
            requires_auth: body.requires_auth ?? true,
            created_at: timestamp,
            updated_at: timestamp,
        }

        menuItems = [...menuItems, created]

        logAudit({
            action: 'menu_item.created',
            subjectType: 'menu_item',
            subjectId: created.id,
            properties: { name: created.label },
            route: 'api.v1.menu-items.store',
            statusCode: 201,
        })

        return HttpResponse.json({ data: created }, { status: 201 })
    }),

    http.put(`${api}/menu-items/:id`, async ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = menuItems.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const current = menuItems[index]
        const body = (await request.json().catch(() => ({}))) as MenuItemBody
        const label = body.label === undefined ? current.label : String(body.label).trim()

        if (label === '') {
            return validationError('label', 'Укажите название пункта.')
        }

        const parentId = body.parent_id === undefined ? current.parent_id : body.parent_id
        if (parentId !== null) {
            if (!menuItems.some((item) => item.id === parentId)) {
                return validationError('parent_id', 'Родительский пункт не найден.')
            }
            if (parentId === current.id || isDescendant(parentId, current.id)) {
                return validationError(
                    'parent_id',
                    'Родителем не может быть дочерний пункт этого элемента.',
                )
            }
        }

        const routeName = optionalText(body.route_name, current.route_name)
        const url = optionalText(body.url, current.url)
        if (routeName !== null && url !== null) {
            return validationError('route_name', 'Укажите или имя маршрута, или URL.')
        }

        const permission =
            body.permission === undefined ? current.permission : body.permission
        if (permission !== null && !allPermissions.includes(permission)) {
            return validationError('permission', 'Неизвестное право.')
        }

        const next: MenuItem = {
            ...current,
            parent_id: parentId,
            label,
            icon: optionalText(body.icon, current.icon),
            route_name: routeName,
            url,
            sort_order:
                body.sort_order === undefined
                    ? current.sort_order
                    : Number(body.sort_order) || 0,
            permission,
            requires_auth: body.requires_auth ?? current.requires_auth,
            updated_at: nowIso(),
        }

        const changedFields: string[] = []
        const tracked: (keyof MenuItem)[] = [
            'parent_id',
            'label',
            'icon',
            'route_name',
            'url',
            'sort_order',
            'permission',
            'requires_auth',
        ]
        for (const field of tracked) {
            if (current[field] !== next[field]) {
                changedFields.push(field)
            }
        }

        if (changedFields.length === 0) {
            return HttpResponse.json({ data: current })
        }

        menuItems = menuItems.map((item, i) => (i === index ? next : item))

        logAudit({
            action: 'menu_item.updated',
            subjectType: 'menu_item',
            subjectId: next.id,
            properties: { fields: changedFields },
            route: 'api.v1.menu-items.update',
            statusCode: 200,
        })

        return HttpResponse.json({ data: next })
    }),

    http.delete(`${api}/menu-items/:id`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const index = menuItems.findIndex((item) => item.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        if (menuItems.some((item) => item.parent_id === Number(params.id))) {
            return HttpResponse.json(
                { message: 'У пункта меню есть дочерние пункты, удалить его нельзя.' },
                { status: 409 },
            )
        }

        const removed = menuItems[index]
        menuItems = menuItems.filter((item) => item.id !== removed.id)

        logAudit({
            action: 'menu_item.deleted',
            subjectType: 'menu_item',
            subjectId: removed.id,
            properties: { name: removed.label },
            route: 'api.v1.menu-items.destroy',
            statusCode: 204,
        })

        return new HttpResponse(null, { status: 204 })
    }),

    /* -----------------------------------------------------------------------
     * Help: чтение (auth:sanctum) и редактор (permission:help.manage)
     * -------------------------------------------------------------------- */

    http.get(`${api}/help`, ({ request }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const url = new URL(request.url)
        const search = url.searchParams.get('search')?.trim().toLowerCase() ?? ''

        const published = helpArticles
            .filter((article) => article.is_published)
            .filter(
                (article) =>
                    search === '' ||
                    article.title.toLowerCase().includes(search) ||
                    article.slug.toLowerCase().includes(search),
            )
            .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
            .map(({ content: _content, ...summary }) => summary)

        return HttpResponse.json({ data: published })
    }),

    // Конкретный сегмент /help/context/:context регистрируется до /help/:slug.
    http.get(`${api}/help/context/:context`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const article = helpArticles.find(
            (item) => item.context_key === params.context && item.is_published,
        )

        return article ? HttpResponse.json({ data: article }) : notFound()
    }),

    http.get(`${api}/help/:slug`, ({ request, params }) => {
        if (!isAuthorized(request)) {
            return unauthorized()
        }

        const article = helpArticles.find(
            (item) => item.slug === params.slug && item.is_published,
        )

        return article ? HttpResponse.json({ data: article }) : notFound()
    }),

    http.get(`${api}/help-articles`, ({ request }) => {
        if (!isAuthorized(request) || !demoAccount.user.permissions.includes('help.manage')) {
            return unauthorized()
        }

        const all = [...helpArticles]
            .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id)
            .map(({ content: _content, ...summary }) => summary)

        return HttpResponse.json({ data: all })
    }),

    http.get(`${api}/help-articles/:id`, ({ request, params }) => {
        if (!isAuthorized(request) || !demoAccount.user.permissions.includes('help.manage')) {
            return unauthorized()
        }

        const article = helpArticles.find((item) => item.id === Number(params.id))

        return article ? HttpResponse.json({ data: article }) : notFound()
    }),

    http.post(`${api}/help-articles`, async ({ request }) => {
        if (!isAuthorized(request) || !demoAccount.user.permissions.includes('help.manage')) {
            return unauthorized()
        }

        const body = (await request.json().catch(() => ({}))) as {
            slug?: string
            title?: string
            content?: string
            context_key?: string | null
            sort_order?: number
            is_published?: boolean
        }

        const slug = body.slug?.trim() ?? ''
        if (slug === '' || !body.title || !body.content) {
            return validationError('slug', 'Заполните slug, заголовок и содержание.')
        }
        if (helpArticles.some((article) => article.slug === slug)) {
            return validationError('slug', 'Статья с таким slug уже существует.')
        }
        if (
            body.context_key &&
            helpArticles.some((article) => article.context_key === body.context_key)
        ) {
            return validationError('context_key', 'Другая статья уже привязана к этому контексту.')
        }

        const timestamp = nowIso()
        const created: HelpArticle = {
            id: nextHelpArticleId++,
            slug,
            title: body.title,
            content: body.content,
            context_key: body.context_key ?? null,
            sort_order: typeof body.sort_order === 'number' ? body.sort_order : 0,
            is_published: body.is_published ?? true,
            created_at: timestamp,
            updated_at: timestamp,
        }

        helpArticles = [...helpArticles, created]

        logAudit({
            action: 'help_article.created',
            subjectType: 'help_article',
            subjectId: created.id,
            properties: { name: created.title },
            route: 'api.v1.help-articles.store',
            statusCode: 201,
        })

        return HttpResponse.json({ data: created }, { status: 201 })
    }),

    http.put(`${api}/help-articles/:id`, async ({ request, params }) => {
        if (!isAuthorized(request) || !demoAccount.user.permissions.includes('help.manage')) {
            return unauthorized()
        }

        const index = helpArticles.findIndex((article) => article.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const current = helpArticles[index]
        const body = (await request.json().catch(() => ({}))) as {
            slug?: string
            title?: string
            content?: string
            context_key?: string | null
            sort_order?: number
            is_published?: boolean
        }

        const slug = body.slug === undefined ? current.slug : body.slug.trim()
        if (slug === '') {
            return validationError('slug', 'Slug не может быть пустым.')
        }
        if (helpArticles.some((article) => article.slug === slug && article.id !== current.id)) {
            return validationError('slug', 'Статья с таким slug уже существует.')
        }
        if (
            body.context_key &&
            helpArticles.some(
                (article) => article.context_key === body.context_key && article.id !== current.id,
            )
        ) {
            return validationError('context_key', 'Другая статья уже привязана к этому контексту.')
        }

        const next: HelpArticle = {
            ...current,
            slug,
            title: body.title === undefined ? current.title : body.title,
            content: body.content === undefined ? current.content : body.content,
            context_key: body.context_key === undefined ? current.context_key : body.context_key,
            sort_order:
                body.sort_order === undefined ? current.sort_order : Number(body.sort_order) || 0,
            is_published: body.is_published === undefined ? current.is_published : body.is_published,
            updated_at: nowIso(),
        }

        const changedFields: string[] = []
        const tracked: (keyof HelpArticle)[] = [
            'slug',
            'title',
            'content',
            'context_key',
            'sort_order',
            'is_published',
        ]
        for (const field of tracked) {
            if (current[field] !== next[field]) {
                changedFields.push(field)
            }
        }

        if (changedFields.length === 0) {
            return HttpResponse.json({ data: current })
        }

        helpArticles = helpArticles.map((article, i) => (i === index ? next : article))

        logAudit({
            action: 'help_article.updated',
            subjectType: 'help_article',
            subjectId: next.id,
            properties: { fields: changedFields },
            route: 'api.v1.help-articles.update',
            statusCode: 200,
        })

        return HttpResponse.json({ data: next })
    }),

    http.delete(`${api}/help-articles/:id`, ({ request, params }) => {
        if (!isAuthorized(request) || !demoAccount.user.permissions.includes('help.manage')) {
            return unauthorized()
        }

        const index = helpArticles.findIndex((article) => article.id === Number(params.id))
        if (index === -1) {
            return notFound()
        }

        const removed = helpArticles[index]
        helpArticles = helpArticles.filter((article) => article.id !== removed.id)

        logAudit({
            action: 'help_article.deleted',
            subjectType: 'help_article',
            subjectId: removed.id,
            properties: { name: removed.title },
            route: 'api.v1.help-articles.destroy',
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
