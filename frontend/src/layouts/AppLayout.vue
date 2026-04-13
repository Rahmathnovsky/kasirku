<template>
  <div class="app-layout">
    <!-- Sidebar -->
    <aside class="sidebar" :class="{ collapsed: isCollapsed }">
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
        <button class="logout-btn" @click="handleLogout" :title="isCollapsed ? 'Logout' : ''">
          <span>🚪</span>
          <span v-if="!isCollapsed">Keluar</span>
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="app-main" :class="{ collapsed: isCollapsed }">
      <!-- Top Bar -->
      <header class="topbar">
        <div class="topbar-left">
          <h2 class="topbar-title">{{ currentPageTitle }}</h2>
        </div>
        <div class="topbar-right">
          <div class="topbar-clock">
            <span class="clock-icon">🕐</span>
            <span>{{ currentTime }}</span>
          </div>
          <div v-if="lowStockCount > 0" class="topbar-alert" @click="$router.push('/stock')">
            <span>⚠️</span>
            <span>{{ lowStockCount }} stok rendah</span>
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
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useMaterialStore } from '@/stores/materials'
import { useToastStore } from '@/stores/toast'

const route = useRoute()
const router = useRouter()
const auth = useAuthStore()
const materialStore = useMaterialStore()
const toastStore = useToastStore()

const isCollapsed = ref(false)
const currentTime = ref('')

const menuGroups = computed(() => [
  {
    label: 'MENU UTAMA',
    items: [
      { path: '/', icon: '📊', label: 'Dashboard' },
      { path: '/pos', icon: '🛒', label: 'Kasir (POS)' },
    ]
  },
  {
    label: 'KELOLA',
    items: [
      { path: '/products', icon: '📦', label: 'Produk' },
      { path: '/categories', icon: '🏷️', label: 'Kategori' },
      { path: '/materials', icon: '🧪', label: 'Bahan Baku' },
      { path: '/stock', icon: '📋', label: 'Pergerakan Stok' },
    ]
  },
  {
    label: 'LAPORAN',
    items: [
      { path: '/transactions', icon: '💰', label: 'Transaksi' },
      { path: '/reports', icon: '📈', label: 'Laporan' },
    ]
  },
  {
    label: 'SISTEM',
    items: [
      { path: '/users', icon: '👥', label: 'Pengguna' },
      { path: '/audit-log', icon: '📝', label: 'Audit Log' },
      { path: '/settings', icon: '⚙️', label: 'Pengaturan' },
    ]
  }
])

const currentPageTitle = computed(() => {
  const titles = {
    '/': 'Dashboard',
    '/pos': 'Kasir (POS)',
    '/products': 'Manajemen Produk',
    '/categories': 'Manajemen Kategori',
    '/materials': 'Bahan Baku',
    '/stock': 'Pergerakan Stok',
    '/transactions': 'Riwayat Transaksi',
    '/reports': 'Laporan Penjualan',
    '/users': 'Manajemen Pengguna',
    '/audit-log': 'Audit Log',
    '/settings': 'Pengaturan',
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
