<template>
  <div class="app-layout">
    <div class="sidebar-overlay" v-if="isMobileOpen" @click="isMobileOpen = false"></div>
    <!-- Sidebar -->
    <aside class="sidebar" :class="{ collapsed: isCollapsed && !isMobileOpen, 'mobile-open': isMobileOpen }">
      <div class="sidebar-header">
        <div class="sidebar-logo" v-if="!isCollapsed">
          <span class="logo-icon">⚡</span>
          <div>
            <div class="logo-text">KasirKu</div>
            <div class="logo-sub">{{ auth.tenantName }}</div>
          </div>
        </div>
        <span class="logo-icon" v-else>⚡</span>
        <button class="collapse-btn" @click="isCollapsed = !isCollapsed">
          <span v-if="!isCollapsed">◀</span>
          <span v-else>▶</span>
        </button>
      </div>

      <nav class="sidebar-nav">
        <div v-for="group in menuGroups" :key="group.label" class="nav-group">
          <div class="nav-group-label" v-if="!isCollapsed">{{ group.label }}</div>
          <router-link
            v-for="item in group.items"
            :key="item.path"
            :to="item.path"
            class="nav-item"
            :class="{ active: $route.path === item.path }"
          >
            <span class="nav-icon">{{ item.icon }}</span>
            <span class="nav-label" v-if="!isCollapsed">{{ item.label }}</span>
          </router-link>
        </div>
      </nav>

      <div class="sidebar-footer">
        <div class="user-info" v-if="!isCollapsed">
          <div class="user-avatar">{{ auth.userName.charAt(0) }}</div>
          <div>
            <div class="user-name">{{ auth.userName }}</div>
            <div class="user-role">{{ auth.userRole }}</div>
          </div>
        </div>
        <button class="logout-btn" @click="handleLogout" :title="(isCollapsed && !isMobileOpen) ? t('topbar.logout') : ''">
          <span>🚪</span>
          <span v-if="!isCollapsed || isMobileOpen">{{ t('topbar.logout') }}</span>
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="app-main" :class="{ collapsed: isCollapsed }">
      <!-- Top Bar -->
      <header class="topbar">
        <div class="topbar-left" style="display:flex; align-items:center; gap:12px;">
          <button @click="isMobileOpen = true" class="btn btn-ghost btn-icon mobile-only" title="Open Menu">
            ☰
          </button>
          <h2 class="topbar-title">{{ currentPageTitle }}</h2>
        </div>
        <div class="topbar-right">
          <button @click="toggleDark()" class="btn btn-ghost btn-icon" title="Toggle Theme">
            {{ isDark ? '🌙' : '☀️' }}
          </button>
          <button @click="toggleLocale" class="btn btn-ghost btn-icon" style="font-weight: bold; font-size: 0.8rem; width: auto; padding: 0 10px;" title="Toggle Language">
            {{ locale === 'id' ? 'ID' : 'EN' }}
          </button>
          <div class="topbar-clock">
            <span class="clock-icon">🕐</span>
            <span>{{ currentTime }}</span>
          </div>
          <div v-if="lowStockCount > 0" class="topbar-alert" @click="$router.push('/stock')">
            <span>⚠️</span>
            <span>{{ t('topbar.low_stock', { count: lowStockCount }) }}</span>
          </div>
        </div>
      </header>

      <!-- Page Content -->
      <div class="app-content">
        <router-view />
      </div>
    </main>

    <!-- Toast Notifications -->
    <div class="toast-container" v-if="toastStore.toasts.length">
      <div
        v-for="toast in toastStore.toasts"
        :key="toast.id"
        class="toast"
        :class="'toast-' + toast.type"
        @click="toastStore.remove(toast.id)"
      >
        <span>{{ toast.type === 'success' ? '✅' : toast.type === 'error' ? '❌' : toast.type === 'warning' ? '⚠️' : 'ℹ️' }}</span>
        <span>{{ toast.message }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useMaterialStore } from '@/stores/materials'
import { useToastStore } from '@/stores/toast'
import { useI18n } from 'vue-i18n'
import { useDark, useToggle } from '@vueuse/core'

const isDark = useDark()
const toggleDark = useToggle(isDark)
const { t, locale } = useI18n()

function toggleLocale() {
  const newLoc = locale.value === 'id' ? 'en' : 'id'
  locale.value = newLoc
  localStorage.setItem('locale', newLoc)
}

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const materialStore = useMaterialStore()
const toastStore = useToastStore()

const isCollapsed = ref(false)
const isMobileOpen = ref(false)
const currentTime = ref('')

watch(() => route.path, () => {
  isMobileOpen.value = false
})

const menuGroups = computed(() => {
  const groups = [
    {
      label: t('menu.main_menu'),
      items: [
        { path: '/', icon: '📊', label: t('menu.dashboard'), id: 'all' },
        { path: '/pos', icon: '🛒', label: t('menu.pos'), id: 'pos' },
      ]
    },
    {
      label: t('menu.manage'),
      items: [
        { path: '/products', icon: '📦', label: t('menu.products'), id: 'products' },
        { path: '/categories', icon: '🏷️', label: t('menu.categories'), id: 'categories' },
        { path: '/materials', icon: '🧪', label: t('menu.materials'), id: 'materials' },
        { path: '/stock', icon: '📋', label: t('menu.stock'), id: 'stock' },
      ]
    },
    {
      label: t('menu.reports_group'),
      items: [
        { path: '/transactions', icon: '💰', label: t('menu.transactions'), id: 'transactions' },
        { path: '/reports', icon: '📈', label: t('menu.reports'), id: 'reports' },
      ]
    },
    {
      label: t('menu.system'),
      items: [
        { path: '/users', icon: '👥', label: t('menu.users'), id: 'users' },
        { path: '/audit-log', icon: '📝', label: t('menu.audit_log'), id: 'users' },
        { path: '/settings', icon: '⚙️', label: t('menu.settings'), id: 'settings' },
      ]
    }
  ]

  return groups.map(g => ({
    ...g,
    items: g.items.filter(i => auth.hasPermission(i.id))
  })).filter(g => g.items.length > 0)
})

const currentPageTitle = computed(() => {
  const titles = {
    '/': t('menu.dashboard'),
    '/pos': t('menu.pos'),
    '/products': t('menu.products'),
    '/categories': t('menu.categories'),
    '/materials': t('menu.materials'),
    '/stock': t('menu.stock'),
    '/transactions': t('menu.transactions'),
    '/reports': t('menu.reports'),
    '/users': t('menu.users'),
    '/audit-log': t('menu.audit_log'),
    '/settings': t('menu.settings'),
  }
  return titles[route.path] || 'KasirKu'
})

const lowStockCount = computed(() => materialStore.getLowStockMaterials().length)

let clockInterval
onMounted(() => {
  updateClock()
  clockInterval = setInterval(updateClock, 1000)
})
onUnmounted(() => clearInterval(clockInterval))

function updateClock() {
  const now = new Date()
  currentTime.value = now.toLocaleString('id-ID', {
    weekday: 'short', day: 'numeric', month: 'short', year: 'numeric',
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  })
}

function handleLogout() {
  auth.logout()
  router.push('/login')
}
</script>

<style scoped>
/* Sidebar */
.sidebar {
  position: fixed;
  top: 0;
  left: 0;
  bottom: 0;
  width: var(--sidebar-width);
  background: var(--bg-secondary);
  border-right: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  transition: width var(--transition-base);
  z-index: 100;
  overflow: hidden;
}

.sidebar.collapsed {
  width: var(--sidebar-collapsed);
}

.sidebar-header {
  padding: 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid var(--border-color);
  min-height: 65px;
}

.sidebar-logo {
  display: flex;
  align-items: center;
  gap: 10px;
}

.logo-icon {
  font-size: 1.5rem;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--primary-light);
  border-radius: var(--radius-md);
}

.logo-text {
  font-size: 1.1rem;
  font-weight: 800;
  background: linear-gradient(135deg, var(--primary), var(--accent));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.logo-sub {
  font-size: 0.7rem;
  color: var(--text-muted);
}

.collapse-btn {
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: var(--radius-sm);
  font-size: 0.7rem;
  color: var(--text-muted);
  transition: all var(--transition-fast);
}

.collapse-btn:hover {
  background: var(--bg-surface-hover);
  color: var(--text-primary);
}

/* Nav */
.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 12px 8px;
}

.nav-group {
  margin-bottom: 16px;
}

.nav-group-label {
  font-size: 0.65rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 1px;
  color: var(--text-muted);
  padding: 8px 12px 4px;
}

.nav-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  color: var(--text-secondary);
  font-size: 0.875rem;
  font-weight: 500;
  transition: all var(--transition-fast);
  margin-bottom: 2px;
}

.nav-item:hover {
  background: var(--bg-surface-hover);
  color: var(--text-primary);
}

.nav-item.active {
  background: var(--primary-light);
  color: var(--primary-hover);
}

.nav-item.active .nav-icon {
  transform: scale(1.1);
}

.nav-icon {
  font-size: 1.1rem;
  width: 24px;
  text-align: center;
  transition: transform var(--transition-fast);
}

/* Footer */
.sidebar-footer {
  padding: 12px;
  border-top: 1px solid var(--border-color);
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px;
  margin-bottom: 8px;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: var(--radius-full);
  background: linear-gradient(135deg, var(--primary), var(--accent));
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.875rem;
  flex-shrink: 0;
}

.user-name {
  font-size: 0.8rem;
  font-weight: 600;
}

.user-role {
  font-size: 0.7rem;
  color: var(--text-muted);
  text-transform: capitalize;
}

.logout-btn {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  padding: 8px 12px;
  border-radius: var(--radius-md);
  font-size: 0.8rem;
  color: var(--text-muted);
  transition: all var(--transition-fast);
}

.logout-btn:hover {
  background: var(--danger-light);
  color: var(--danger);
}

/* Topbar */
.topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 12px 24px;
  background: var(--bg-glass);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border-color);
  min-height: 56px;
}

.topbar-title {
  font-size: 1.1rem;
  font-weight: 700;
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.topbar-clock {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.8rem;
  color: var(--text-secondary);
}

.topbar-alert {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 6px 12px;
  background: var(--warning-light);
  border-radius: var(--radius-full);
  font-size: 0.75rem;
  color: var(--warning);
  cursor: pointer;
  transition: all var(--transition-fast);
  animation: pulse 2s infinite;
}

.topbar-alert:hover {
  background: rgba(245, 158, 11, 0.25);
}
</style>
