import { createRouter, createWebHistory } from 'vue-router'

import type { PermissionName } from '@/api/types'
import AdminLayout from '@/layouts/AdminLayout.vue'
import AuditLogsPage from '@/pages/AuditLogsPage.vue'
import DashboardPage from '@/pages/DashboardPage.vue'
import ForbiddenPage from '@/pages/ForbiddenPage.vue'
import HelpEditPage from '@/pages/HelpEditPage.vue'
import HelpPage from '@/pages/HelpPage.vue'
import LoginPage from '@/pages/LoginPage.vue'
import MenuPage from '@/pages/MenuPage.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'
import PermissionsPage from '@/pages/PermissionsPage.vue'
import RolesPage from '@/pages/RolesPage.vue'
import UsersPage from '@/pages/UsersPage.vue'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
    interface RouteMeta {
        /** Публичный экран: доступен без токена. */
        public?: boolean
        /** Требует авторизации; meta родителя наследуется дочерним маршрутам. */
        requiresAuth?: boolean
        /** Право из каталога контракта, необходимое для открытия раздела. */
        permission?: PermissionName
        /** Подпись в шапке и активный пункт навигации. */
        title?: string
    }
}

const router = createRouter({
    history: createWebHistory(),
    routes: [
        {
            path: '/login',
            name: 'login',
            component: LoginPage,
            meta: { public: true, title: 'Вход' },
        },
        {
            path: '/',
            component: AdminLayout,
            meta: { requiresAuth: true },
            children: [
                { path: '', name: 'dashboard', component: DashboardPage, meta: { title: 'Панель' } },
                {
                    path: 'users',
                    name: 'users',
                    component: UsersPage,
                    meta: { title: 'Пользователи', permission: 'users.view' },
                },
                {
                    path: 'roles',
                    name: 'roles',
                    component: RolesPage,
                    meta: { title: 'Роли', permission: 'roles.view' },
                },
                {
                    path: 'permissions',
                    name: 'permissions',
                    component: PermissionsPage,
                    meta: { title: 'Права', permission: 'roles.view' },
                },
                {
                    path: 'menu',
                    name: 'menu',
                    component: MenuPage,
                    meta: { title: 'Меню', permission: 'menu.manage' },
                },
                {
                    path: 'audit-logs',
                    name: 'audit-logs',
                    component: AuditLogsPage,
                    meta: { title: 'Журнал действий', permission: 'audit.view' },
                },
                {
                    path: 'help',
                    name: 'help',
                    component: HelpPage,
                    meta: { title: 'Помощь' },
                },
                {
                    path: 'help/:slug',
                    name: 'help-article',
                    component: HelpPage,
                    meta: { title: 'Помощь' },
                },
                {
                    path: 'help-edit',
                    name: 'help-edit',
                    component: HelpEditPage,
                    meta: { title: 'Редактор помощи', permission: 'help.manage' },
                },
                {
                    path: 'forbidden',
                    name: 'forbidden',
                    component: ForbiddenPage,
                    meta: { title: 'Доступ запрещён' },
                },
            ],
        },
        {
            path: '/:pathMatch(.*)*',
            name: 'not-found',
            component: NotFoundPage,
            meta: { public: true, title: 'Страница не найдена' },
        },
    ],
})

// Guard: нет токена — на вход; профиль нужен для проверки meta.permission,
// поэтому после перезагрузки страницы он подтягивается до проверки права.
router.beforeEach(async (to) => {
    const auth = useAuthStore()

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } }
    }

    if (to.name === 'login' && auth.isAuthenticated) {
        return { name: 'dashboard' }
    }

    if (to.meta.requiresAuth && auth.isAuthenticated && auth.user === null) {
        try {
            await auth.loadProfile()
        } catch {
            // 401 уже обработан глобальным handler'ом (invalidate + /login).
            return { name: 'login', query: { redirect: to.fullPath } }
        }
    }

    if (to.meta.permission && !auth.can(to.meta.permission)) {
        return { name: 'forbidden' }
    }

    return true
})

export default router
