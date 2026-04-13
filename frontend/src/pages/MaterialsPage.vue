<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Bahan Baku</h1><p class="page-subtitle">Kelola inventory bahan baku / raw material</p></div>
      <button class="btn btn-primary" @click="openModal()">+ Tambah Bahan Baku</button>
    </div>
    <div class="glass-card">
      <div class="search-bar mb-16"><span class="search-icon">🔍</span><input class="form-input" v-model="search" placeholder="Cari bahan baku..." /></div>
      <table class="data-table">
        <thead><tr><th>Nama</th><th>Satuan</th><th>Stok</th><th>Min. Stok</th><th>Harga/Unit</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr v-for="m in filtered" :key="m.id">
            <td class="font-semibold">{{ m.name }}</td>
            <td>{{ m.unit }}</td>
            <td class="font-bold">{{ m.stock }}</td>
            <td class="text-muted">{{ m.minStock }}</td>
            <td>Rp {{ formatNumber(m.costPerUnit) }}</td>
            <td><span class="badge" :class="m.stock <= m.minStock ? (m.stock === 0 ? 'badge-danger' : 'badge-warning') : 'badge-success'">{{ m.stock <= m.minStock ? (m.stock === 0 ? 'Habis' : 'Rendah') : 'Aman' }}</span></td>
            <td><div class="flex gap-8"><button class="btn btn-ghost btn-sm" @click="openModal(m)">✏️</button><button class="btn btn-ghost btn-sm" @click="handleDelete(m.id)" style="color:var(--danger)">🗑️</button></div></td>
          </tr>
        </tbody>
      </table>
      <div v-if="!filtered.length" class="empty-state"><div class="empty-icon">🧪</div><div class="empty-title">Tidak ada data</div></div>
    </div>
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal">
        <div class="modal-header"><h3 class="modal-title">{{ editing ? 'Edit' : 'Tambah' }} Bahan Baku</h3><button class="btn btn-ghost btn-sm" @click="showModal = false">✕</button></div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Nama</label><input class="form-input" v-model="form.name" /></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group"><label class="form-label">Satuan</label><input class="form-input" v-model="form.unit" /></div>
            <div class="form-group"><label class="form-label">Harga/Unit</label><input type="number" class="form-input" v-model.number="form.costPerUnit" /></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group"><label class="form-label">Stok Awal</label><input type="number" class="form-input" v-model.number="form.stock" /></div>
            <div class="form-group"><label class="form-label">Min. Stok</label><input type="number" class="form-input" v-model.number="form.minStock" /></div>
          </div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" @click="showModal = false">Batal</button><button class="btn btn-primary" @click="handleSave">Simpan</button></div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import { useMaterialStore } from '@/stores/materials'
import { useToastStore } from '@/stores/toast'
const materialStore = useMaterialStore()
const toast = useToastStore()
const search = ref('')
const showModal = ref(false)
const editing = ref(false)
const editId = ref(null)
const form = ref({ name: '', unit: '', stock: 0, minStock: 0, costPerUnit: 0 })
const filtered = computed(() => { if (!search.value) return materialStore.materials; const q = search.value.toLowerCase(); return materialStore.materials.filter(m => m.name.toLowerCase().includes(q)) })
function openModal(m) {
  if (m) { editing.value = true; editId.value = m.id; form.value = { ...m } }
  else { editing.value = false; editId.value = null; form.value = { name: '', unit: 'kg', stock: 0, minStock: 5, costPerUnit: 0 } }
  showModal.value = true
}
function handleSave() {
  if (!form.value.name) { toast.error('Nama wajib diisi'); return }
  if (editing.value) { materialStore.updateMaterial(editId.value, form.value); toast.success('Bahan baku diperbarui') }
  else { materialStore.addMaterial(form.value); toast.success('Bahan baku ditambahkan') }
  showModal.value = false
}
function handleDelete(id) { if (confirm('Hapus bahan baku?')) { materialStore.deleteMaterial(id); toast.success('Bahan baku dihapus') } }
function formatNumber(n) { return (n || 0).toLocaleString('id-ID') }
</script>
