import { createRouter, createWebHistory } from 'vue-router'

const routes = [
  {
    path: '/',
    name: 'dashboard',
    component: () => import('@/pages/Dashboard.vue'),
  },
  {
    path: '/products',
    name: 'products',
    component: () => import('@/pages/Products.vue'),
  },
  {
    path: '/logs',
    name: 'logs',
    component: () => import('@/pages/CrawlerLogs.vue'),
  },
]

export default createRouter({
  history: createWebHistory(),
  routes,
})
