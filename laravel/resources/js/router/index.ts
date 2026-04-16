import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path:      '/',
        name:      'dashboard',
        component: () => import('@/pages/DashboardPage.vue'),
    },
    {
        path:      '/products',
        name:      'products',
        component: () => import('@/pages/ProductListPage.vue'),
    },
    {
        path:      '/logs',
        name:      'logs',
        component: () => import('@/pages/CrawlerLogsPage.vue'),
    },
]

export default createRouter({
    history: createWebHistory(),
    routes,
})
