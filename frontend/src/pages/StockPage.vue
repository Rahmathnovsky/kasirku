<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Pergerakan Stok</h1><p class="page-subtitle">Catat stock in / stock out bahan baku</p></div>
      <button class="btn btn-primary" @click="showModal = true">+ Stock In / Out</button>
    </div>
    <div class="glass-card">
      <table class="data-table">
        <thead><tr><th>Tanggal</th><th>Bahan Baku</th><th>Tipe</th><th>Jumlah</th><th>Catatan</th><th>User</th></tr></thead>
        <tbody>
          <tr v-for="m in materialStore.stockMovements.slice(0, 50)" :key="m.id">
            <td class="text-sm">{{ formatDate(m.date) }}</td>
            <td class="font-semibold">{{ m.materialName }}</td>
            <td><span class="badge" :class="m.type === 'in' ? 'badge-success' : 'badge-danger'">{{ m.type === 'in' ? 'Stock In' : 'Stock Out' }}</span></td>
            <td class="font-bold">{{ m.quantity }}</td>
            <td class="text-muted text-sm">{{ m.note }}</td>
            <td class="text-sm">{{ m.user }}</td>
          </tr>
        </tbody>
      </table>
      <div v-if="!materialStore.stockMovements.length" class="empty-state"><div class="empty-icon">📋</div><div class="empty-title">Belum ada pergerakan stok</div></div>
    </div>
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal">
        <div class="modal-header"><h3 class="modal-title">Stock In / Out</h3><button class="btn btn-ghost btn-sm" @click="showModal = false">✕</button></div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Bahan Baku</label>
            <select class="form-input" v-model.number="form.materialId">
              <option v-for="m in materialStore.materials" :key="m.id" :value="m.id">{{ m.name }} (Stok: {{ m.stock }} {{ m.unit }})</option>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Tipe</label>
            <div style="display:flex;gap:8px;">
              <button class="btn" :class="form.type === 'in' ? 'btn-success' : 'btn-ghost'" @click="form.type = 'in'" style="flex:1">📥 Stock In</button>
              <button class="btn" :class="form.type === 'out' ? 'btn-danger' : 'btn-ghost'" @click="form.type = 'out'" style="flex:1">📤 Stock Out</button>
            </div>
          </div>
          <div class="form-group"><label class="form-label">Jumlah</label><input type="number" class="form-input" v-model.number="form.quantity" min="1" /></div>
          <div class="form-group"><label class="form-label">Catatan</label><input class="form-input" v-model="form.note" placeholder="Keterangan (opsional)" /></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" @click="showModal = false">Batal</button><button class="btn btn-primary" @click="handleSave">Simpan</button></div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useMaterialStore } from '@/stores/materials'
import { useToastStore } from '@/stores/toast'
const materialStore = useMaterialStore()
const toast = useToastStore()
const showModal = ref(false)
const form = ref({ materialId: materialStore.materials[0]?.id, type: 'in', quantity: 1, note: '' })
function handleSave() {
  if (!form.value.quantity || form.value.quantity <= 0) { toast.error('Jumlah harus lebih dari 0'); return }
  materialStore.addStockMovement({ ...form.value })
  toast.success(`${form.value.type === 'in' ? 'Stock In' : 'Stock Out'} berhasil`)
  showModal.value = false
  form.value = { materialId: materialStore.materials[0]?.id, type: 'in', quantity: 1, note: '' }
}
function formatDate(d) { return new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }
</script>
