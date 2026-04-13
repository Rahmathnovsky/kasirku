<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Audit Log</h1><p class="page-subtitle">Riwayat semua aktivitas pengguna</p></div>
      <button class="btn btn-ghost" @click="refreshLogs">🔄 Refresh</button>
    </div>
    <div class="glass-card">
      <div class="flex items-center gap-12 mb-16">
        <div class="search-bar" style="flex:1"><span class="search-icon">🔍</span><input class="form-input" v-model="search" placeholder="Cari log..." /></div>
        <select class="form-input" v-model="filterAction" style="width:180px">
          <option value="">Semua Aksi</option>
          <option v-for="a in actionTypes" :key="a" :value="a">{{ a }}</option>
        </select>
      </div>
      <table class="data-table">
        <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Detail</th></tr></thead>
        <tbody>
          <tr v-for="log in filtered" :key="log.id">
            <td class="text-sm">{{ formatDate(log.timestamp) }}</td>
            <td class="font-semibold text-sm">{{ log.user }}</td>
            <td><span class="badge" :class="actionBadge(log.action)">{{ log.action }}</span></td>
            <td class="text-sm text-muted">{{ log.details }}</td>
          </tr>
        </tbody>
      </table>
      <div v-if="!filtered.length" class="empty-state"><div class="empty-icon">📝</div><div class="empty-title">Tidak ada log</div></div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth'
const auth = useAuthStore()
const logs = ref([])
const search = ref('')
const filterAction = ref('')
onMounted(() => refreshLogs())
function refreshLogs() { logs.value = auth.getAuditLogs() }
const actionTypes = computed(() => [...new Set(logs.value.map(l => l.action))])
const filtered = computed(() => {
  let items = logs.value
  if (filterAction.value) items = items.filter(l => l.action === filterAction.value)
  if (search.value) { const q = search.value.toLowerCase(); items = items.filter(l => l.details.toLowerCase().includes(q) || l.user.toLowerCase().includes(q)) }
  return items.slice(0, 100)
})
function actionBadge(a) {
  if (a.includes('CREATE')) return 'badge-success'
  if (a.includes('UPDATE')) return 'badge-info'
  if (a.includes('DELETE')) return 'badge-danger'
  if (a === 'LOGIN') return 'badge-primary'
  if (a === 'LOGOUT') return 'badge-warning'
  return 'badge-info'
}
function formatDate(d) { return new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }) }
</script>
