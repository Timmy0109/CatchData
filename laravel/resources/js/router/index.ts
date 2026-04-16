import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'

const routes: RouteRecordRaw[] = [
    {
        path:      '/',
        name:      'dashboard',
        component: () => import('@/Pages/DashboardPage.vue'),
    },
    {
        path:      '/products',
        name:      'products',
        component: () => import('@/Pages/ProductListPage.vue'),
    },
    {
        path:      '/logs',
        name:      'logs',
        component: () => import('@/Pages/CrawlerLogsPage.vue'),
    },
]

export default createRouter({
    history: createWebHistory(),
    routes,
})
