import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/pages/LoginPage.vue'),
    meta: { guest: true }
  },
  {
    path: '/',
    component: () => import('@/layouts/AppLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'Dashboard', component: () => import('@/pages/DashboardPage.vue') },
      { path: 'pos', name: 'POS', component: () => import('@/pages/PosPage.vue') },
      { path: 'products', name: 'Products', component: () => import('@/pages/ProductsPage.vue') },
      { path: 'categories', name: 'Categories', component: () => import('@/pages/CategoriesPage.vue') },
      { path: 'materials', name: 'Materials', component: () => import('@/pages/MaterialsPage.vue') },
      { path: 'stock', name: 'Stock', component: () => import('@/pages/StockPage.vue') },
      { path: 'transactions', name: 'Transactions', component: () => import('@/pages/TransactionsPage.vue') },
      { path: 'reports', name: 'Reports', component: () => import('@/pages/ReportsPage.vue') },
      { path: 'users', name: 'Users', component: () => import('@/pages/UsersPage.vue') },
      { path: 'audit-log', name: 'AuditLog', component: () => import('@/pages/AuditLogPage.vue') },
      { path: 'settings', name: 'Settings', component: () => import('@/pages/SettingsPage.vue') },
    ]
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()
  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    next('/login')
  } else if (to.meta.guest && auth.isAuthenticated) {
    next('/')
  } else {
    next()
  }
})

export default router
