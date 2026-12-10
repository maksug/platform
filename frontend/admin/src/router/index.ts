import { createRouter, createWebHistory } from 'vue-router'

import AdminLayout from '@/layouts/AdminLayout.vue'
import AuditLogsPage from '@/pages/AuditLogsPage.vue'
import DashboardPage from '@/pages/DashboardPage.vue'
import LoginPage from '@/pages/LoginPage.vue'
import NotFoundPage from '@/pages/NotFoundPage.vue'
import RolesPage from '@/pages/RolesPage.vue'
import UsersPage from '@/pages/UsersPage.vue'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
    interface RouteMeta {
        /** Публичный экран: доступен без токена. */
        public?: boolean
        /** Требует авторизации; meta родителя наследуется дочерним маршрутам. */
        requiresAuth?: boolean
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
                { path: 'users', name: 'users', component: UsersPage, meta: { title: 'Пользователи' } },
                { path: 'roles', name: 'roles', component: RolesPage, meta: { title: 'Роли' } },
                {
                    path: 'audit-logs',
                    name: 'audit-logs',
                    component: AuditLogsPage,
                    meta: { title: 'Журнал действий' },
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

// Простейший guard: нет токена — на вход, с токеном — не на вход.
// Проверку профиля (что токен ещё жив) делает loadProfile() в AdminLayout.
router.beforeEach((to) => {
    const auth = useAuthStore()

    if (to.meta.requiresAuth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } }
    }

    if (to.name === 'login' && auth.isAuthenticated) {
        return { name: 'dashboard' }
    }

    return true
})

export default router
