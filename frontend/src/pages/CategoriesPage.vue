<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Manajemen Kategori</h1><p class="page-subtitle">Kelola kategori produk</p></div>
      <button class="btn btn-primary" @click="openModal()">+ Tambah Kategori</button>
    </div>
    <div class="stats-grid" style="grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));">
      <div v-for="cat in productStore.categories" :key="cat.id" class="glass-card" style="cursor:pointer;" @click="openModal(cat)">
        <div style="display:flex;align-items:center;justify-content:space-between;">
          <div style="font-size:2rem;">{{ cat.icon }}</div>
          <button class="btn btn-ghost btn-sm" @click.stop="handleDelete(cat.id)" style="color:var(--danger);">🗑️</button>
        </div>
        <div class="font-bold mt-8">{{ cat.name }}</div>
        <div class="text-sm text-muted">{{ cat.description }}</div>
        <div class="text-xs text-muted mt-8">{{ getProductCount(cat.id) }} produk</div>
      </div>
    </div>
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal" style="max-width:400px;">
        <div class="modal-header"><h3 class="modal-title">{{ editing ? 'Edit' : 'Tambah' }} Kategori</h3><button class="btn btn-ghost btn-sm" @click="showModal = false">✕</button></div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Ikon (Emoji)</label><input class="form-input" v-model="form.icon" placeholder="🍜" /></div>
          <div class="form-group"><label class="form-label">Nama</label><input class="form-input" v-model="form.name" placeholder="Nama kategori" /></div>
          <div class="form-group"><label class="form-label">Deskripsi</label><input class="form-input" v-model="form.description" placeholder="Deskripsi singkat" /></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" @click="showModal = false">Batal</button><button class="btn btn-primary" @click="handleSave">Simpan</button></div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue'
import { useProductStore } from '@/stores/products'
import { useToastStore } from '@/stores/toast'
const productStore = useProductStore()
const toast = useToastStore()
const showModal = ref(false)
const editing = ref(false)
const editId = ref(null)
const form = ref({ icon: '📦', name: '', description: '' })
function getProductCount(catId) { return productStore.products.filter(p => p.categoryId === catId).length }
function openModal(cat) {
  if (cat) { editing.value = true; editId.value = cat.id; form.value = { ...cat } }
  else { editing.value = false; editId.value = null; form.value = { icon: '📦', name: '', description: '' } }
  showModal.value = true
}
function handleSave() {
  if (!form.value.name) { toast.error('Nama kategori wajib diisi'); return }
  if (editing.value) { productStore.updateCategory(editId.value, form.value); toast.success('Kategori diperbarui') }
  else { productStore.addCategory(form.value); toast.success('Kategori ditambahkan') }
  showModal.value = false
}
function handleDelete(id) { if (confirm('Hapus kategori?')) { productStore.deleteCategory(id); toast.success('Kategori dihapus') } }
</script>
