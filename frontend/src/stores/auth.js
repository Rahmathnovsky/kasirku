import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(JSON.parse(localStorage.getItem('kasirku_user') || 'null'))
  const token = ref(localStorage.getItem('kasirku_token') || null)

  const isAuthenticated = computed(() => !!token.value)
  const userName = computed(() => user.value?.name || '')
  const userRole = computed(() => user.value?.role || '')
  const tenantName = computed(() => user.value?.tenant?.name || 'KasirKu')

  async function login(email, password) {
    try {
      const { data } = await api.post('/login', { email, password })
      user.value = data.user
      token.value = data.token
      localStorage.setItem('kasirku_user', JSON.stringify(data.user))
      localStorage.setItem('kasirku_token', data.token)
      await fetchSettings()
      return { success: true }
    } catch (error) {
      const msg = error.response?.data?.message || error.response?.data?.errors?.email?.[0] || 'Login gagal'
      return { success: false, message: msg }
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (e) { /* ignore */ }
    user.value = null
    token.value = null
    localStorage.removeItem('kasirku_user')
    localStorage.removeItem('kasirku_token')
  }

  async function fetchMe() {
    try {
      const { data } = await api.get('/me')
      user.value = data
      localStorage.setItem('kasirku_user', JSON.stringify(data))
      await fetchSettings()
    } catch (e) { /* ignore */ }
  }

  const rolePermissions = ref({
    owner: ['all'],
    manager: ['products', 'categories', 'materials', 'stock', 'transactions', 'reports', 'users', 'pos', 'settings'],
    kasir: ['pos', 'transactions'],
    staff: ['pos']
  })

  async function fetchSettings() {
    try {
      const { data } = await api.get('/settings')
      if (data.rolePermissions) {
        rolePermissions.value = { ...rolePermissions.value, ...data.rolePermissions }
      }
    } catch (e) { /* ignore */ }
  }

  function hasPermission(permission) {
    if (userRole.value === 'owner') return true
    const rolePerms = rolePermissions.value[userRole.value] || []
    return rolePerms.includes('all') || rolePerms.includes(permission)
  }

  // Demo users for login page display only
  const demoUsers = [
    { id: 1, name: 'Admin Owner', email: 'owner@kasirku.com', password: 'password', role: 'owner' },
    { id: 2, name: 'Budi Manager', email: 'manager@kasirku.com', password: 'password', role: 'manager' },
    { id: 3, name: 'Sari Kasir', email: 'kasir@kasirku.com', password: 'password', role: 'kasir' },
  ]

  return {
    user, token, isAuthenticated, userName, userRole, tenantName, rolePermissions,
    login, logout, fetchMe, fetchSettings, hasPermission, demoUsers
  }
})
