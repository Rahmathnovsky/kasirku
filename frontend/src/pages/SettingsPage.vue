<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Pengaturan</h1><p class="page-subtitle">Konfigurasi toko dan profil</p></div>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(300px, 1fr));gap:16px;">
      <div class="glass-card">
        <h3 class="card-title">🏪 Informasi Toko</h3>
        <div style="display:flex;flex-direction:column;gap:12px">
          <div class="form-group"><label class="form-label">Nama Toko</label><input class="form-input" v-model="settings.storeName" /></div>
          <div class="form-group"><label class="form-label">Alamat</label><input class="form-input" v-model="settings.address" /></div>
          <div class="form-group"><label class="form-label">Telepon</label><input class="form-input" v-model="settings.phone" /></div>
          <div class="form-group"><label class="form-label">Footer Struk</label><input class="form-input" v-model="settings.receiptFooter" /></div>
          <button class="btn btn-primary" @click="saveSettings">💾 Simpan</button>
        </div>
      </div>

      <div class="glass-card">
        <h3 class="card-title">👤 Profil Saya</h3>
        <div style="display:flex;flex-direction:column;gap:12px">
          <div class="form-group"><label class="form-label">Nama</label><input class="form-input" :value="auth.userName" disabled /></div>
          <div class="form-group"><label class="form-label">Email</label><input class="form-input" :value="auth.user?.email" disabled /></div>
          <div class="form-group"><label class="form-label">Role</label><input class="form-input" :value="auth.userRole" disabled style="text-transform:capitalize" /></div>
          <div class="form-group"><label class="form-label">Tenant</label><input class="form-input" :value="auth.tenantName" disabled /></div>
        </div>
      </div>

      <div class="glass-card" style="grid-column:1/-1">
        <h3 class="card-title">🔧 Sistem</h3>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <button class="btn btn-ghost" @click="exportData">📥 Export Data (JSON)</button>
          <button class="btn btn-danger" @click="resetData">🗑️ Reset Semua Data</button>
        </div>
        <p class="text-xs text-muted mt-16">KasirKu v1.0.0 — Smart POS System © 2026</p>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
const auth = useAuthStore()
const toast = useToastStore()
const settings = ref(JSON.parse(localStorage.getItem('kasirku_settings') || 'null') || {
  storeName: auth.tenantName, address: 'Jl. Contoh No. 123', phone: '081234567890', receiptFooter: 'Terima Kasih!'
})
function saveSettings() {
  localStorage.setItem('kasirku_settings', JSON.stringify(settings.value))
  auth.addAuditLog('SETTINGS_UPDATE', 'Pengaturan toko diperbarui')
  toast.success('Pengaturan disimpan')
}
function exportData() {
  const data = {}
  for (let i = 0; i < localStorage.length; i++) {
    const key = localStorage.key(i)
    if (key.startsWith('kasirku_')) { data[key] = JSON.parse(localStorage.getItem(key)) }
  }
  const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' })
  const url = URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url; a.download = `kasirku-backup-${new Date().toISOString().split('T')[0]}.json`
  a.click(); URL.revokeObjectURL(url)
  toast.success('Data berhasil di-export')
}
function resetData() {
  if (confirm('PERINGATAN: Semua data akan dihapus. Lanjutkan?')) {
    const keys = []
    for (let i = 0; i < localStorage.length; i++) {
      const key = localStorage.key(i)
      if (key.startsWith('kasirku_')) keys.push(key)
    }
    keys.forEach(k => localStorage.removeItem(k))
    toast.info('Data direset. Refresh halaman...')
    setTimeout(() => location.reload(), 1500)
  }
}
</script>
<style scoped>
.card-title { font-size: 0.9rem; font-weight: 700; margin-bottom: 16px; }
</style>
