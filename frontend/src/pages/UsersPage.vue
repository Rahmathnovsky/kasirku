<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Manajemen Pengguna</h1><p class="page-subtitle">Kelola user dan hak akses (levels turunan)</p></div>
      <button class="btn btn-primary" @click="openModal()">+ Tambah User</button>
    </div>
    <div class="glass-card mb-24">
      <h3 class="card-title" style="font-size:0.85rem">👤 Hirarki Level User</h3>
      <div class="hierarchy">
        <div class="h-level"><span class="badge badge-primary">Owner</span><span class="text-xs text-muted">→ Akses penuh, bisa buat Manager</span></div>
        <div class="h-level" style="padding-left:24px"><span class="badge badge-info">Manager</span><span class="text-xs text-muted">→ Kelola produk, stok, user (Kasir/Staff), laporan</span></div>
        <div class="h-level" style="padding-left:48px"><span class="badge badge-success">Kasir</span><span class="text-xs text-muted">→ POS, lihat produk & transaksi</span></div>
        <div class="h-level" style="padding-left:72px"><span class="badge badge-warning">Staff</span><span class="text-xs text-muted">→ POS, lihat stok</span></div>
      </div>
    </div>
    <div class="glass-card">
      <table class="data-table">
        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr v-for="u in users" :key="u.id">
            <td class="font-semibold">{{ u.name }}</td>
            <td class="text-muted">{{ u.email }}</td>
            <td><span class="badge" :class="roleBadge(u.role)">{{ u.role }}</span></td>
            <td><div class="flex gap-8">
              <button class="btn btn-ghost btn-sm" @click="openModal(u)">✏️</button>
              <button v-if="u.id !== auth.user?.id" class="btn btn-ghost btn-sm" @click="handleDelete(u.id)" style="color:var(--danger)">🗑️</button>
            </div></td>
          </tr>
        </tbody>
      </table>
    </div>
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal">
        <div class="modal-header"><h3 class="modal-title">{{ editing ? 'Edit' : 'Tambah' }} User</h3><button class="btn btn-ghost btn-sm" @click="showModal = false">✕</button></div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Nama</label><input class="form-input" v-model="form.name" /></div>
          <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-input" v-model="form.email" /></div>
          <div class="form-group" v-if="!editing"><label class="form-label">Password</label><input type="password" class="form-input" v-model="form.password" /></div>
          <div class="form-group"><label class="form-label">Role</label>
            <select class="form-input" v-model="form.role">
              <option v-for="r in allowedRoles" :key="r" :value="r">{{ r }}</option>
            </select>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" @click="showModal = false">Batal</button><button class="btn btn-primary" @click="handleSave">Simpan</button></div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
const auth = useAuthStore()
const toast = useToastStore()
const users = ref(JSON.parse(localStorage.getItem('kasirku_users') || 'null') || auth.demoUsers.map(u => ({ ...u })))
const showModal = ref(false)
const editing = ref(false)
const editId = ref(null)
const form = ref({ name: '', email: '', password: '', role: 'kasir' })

const roleHierarchy = { owner: 0, manager: 1, kasir: 2, staff: 3 }
const allowedRoles = computed(() => {
  const myLevel = roleHierarchy[auth.userRole] ?? 99
  return Object.keys(roleHierarchy).filter(r => roleHierarchy[r] > myLevel)
})

function roleBadge(r) {
  return { owner: 'badge-primary', manager: 'badge-info', kasir: 'badge-success', staff: 'badge-warning' }[r] || 'badge-info'
}

function openModal(u) {
  if (u) { editing.value = true; editId.value = u.id; form.value = { ...u, password: '' } }
  else { editing.value = false; editId.value = null; form.value = { name: '', email: '', password: 'password', role: allowedRoles.value[0] || 'staff' } }
  showModal.value = true
}

function saveUsers() { localStorage.setItem('kasirku_users', JSON.stringify(users.value)) }

function handleSave() {
  if (!form.value.name || !form.value.email) { toast.error('Lengkapi data'); return }
  if (editing.value) {
    const idx = users.value.findIndex(u => u.id === editId.value)
    if (idx !== -1) { users.value[idx] = { ...users.value[idx], ...form.value }; saveUsers() }
    auth.addAuditLog('USER_UPDATE', `User "${form.value.name}" diperbarui`)
    toast.success('User diperbarui')
  } else {
    const myLevel = roleHierarchy[auth.userRole] || 99
    if (roleHierarchy[form.value.role] <= myLevel) { toast.error('Tidak bisa membuat user di level yang sama atau lebih tinggi'); return }
    const newId = Math.max(0, ...users.value.map(u => u.id)) + 1
    users.value.push({ ...form.value, id: newId, tenant: auth.user.tenant })
    saveUsers()
    auth.addAuditLog('USER_CREATE', `User "${form.value.name}" (${form.value.role}) ditambahkan`)
    toast.success('User ditambahkan')
  }
  showModal.value = false
}

function handleDelete(id) {
  if (confirm('Hapus user ini?')) {
    const u = users.value.find(x => x.id === id)
    users.value = users.value.filter(x => x.id !== id)
    saveUsers()
    auth.addAuditLog('USER_DELETE', `User "${u?.name}" dihapus`)
    toast.success('User dihapus')
  }
}
</script>
<style scoped>
.hierarchy { display: flex; flex-direction: column; gap: 8px; }
.h-level { display: flex; align-items: center; gap: 10px; }
.card-title { font-size: 0.9rem; font-weight: 700; margin-bottom: 12px; }
</style>
