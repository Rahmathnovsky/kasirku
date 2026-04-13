<template>
  <div>
    <div class="page-header">
      <div>
        <h1 class="page-title">Manajemen Produk</h1>
        <p class="page-subtitle">Kelola daftar produk dan harga</p>
      </div>
      <button class="btn btn-primary" @click="openModal()" id="add-product-btn">+ Tambah Produk</button>
    </div>

    <div class="glass-card">
      <div class="flex items-center gap-12 mb-16">
        <div class="search-bar" style="flex:1">
          <span class="search-icon">🔍</span>
          <input class="form-input" v-model="search" placeholder="Cari produk..." />
        </div>
        <select class="form-input" v-model="filterCategory" style="width:200px">
          <option :value="null">Semua Kategori</option>
          <option v-for="c in productStore.categories" :key="c.id" :value="c.id">{{ c.icon }} {{ c.name }}</option>
        </select>
      </div>

      <table class="data-table">
        <thead>
          <tr>
            <th>SKU</th>
            <th>Nama Produk</th>
            <th>Kategori</th>
            <th>Harga Jual</th>
            <th>Harga Modal</th>
            <th>Stok</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="p in filtered" :key="p.id">
            <td><span class="badge badge-info">{{ p.sku }}</span></td>
            <td class="font-semibold">{{ p.name }}</td>
            <td>{{ productStore.getCategoryName(p.categoryId) }}</td>
            <td>Rp {{ formatNumber(p.price) }}</td>
            <td class="text-muted">Rp {{ formatNumber(p.costPrice) }}</td>
            <td>
              <span class="badge" :class="p.stock <= 5 ? 'badge-danger' : p.stock <= 20 ? 'badge-warning' : 'badge-success'">
                {{ p.stock }} {{ p.unit }}
              </span>
            </td>
            <td>
              <div class="flex gap-8">
                <button class="btn btn-ghost btn-sm" @click="openModal(p)">✏️</button>
                <button class="btn btn-ghost btn-sm" @click="handleDelete(p.id)" style="color:var(--danger)">🗑️</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
      <div v-if="!filtered.length" class="empty-state">
        <div class="empty-icon">📦</div>
        <div class="empty-title">Produk tidak ditemukan</div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="modal-overlay" @click.self="showModal = false">
      <div class="modal">
        <div class="modal-header">
          <h3 class="modal-title">{{ editing ? 'Edit Produk' : 'Tambah Produk' }}</h3>
          <button class="btn btn-ghost btn-sm" @click="showModal = false">✕</button>
        </div>
        <div class="modal-body">
          <div class="form-group"><label class="form-label">Nama Produk</label><input class="form-input" v-model="form.name" placeholder="Nama produk" /></div>
          <div class="form-group"><label class="form-label">SKU</label><input class="form-input" v-model="form.sku" placeholder="Kode SKU" /></div>
          <div class="form-group"><label class="form-label">Kategori</label>
            <select class="form-input" v-model="form.categoryId">
              <option v-for="c in productStore.categories" :key="c.id" :value="c.id">{{ c.icon }} {{ c.name }}</option>
            </select>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group"><label class="form-label">Harga Jual</label><input type="number" class="form-input" v-model.number="form.price" /></div>
            <div class="form-group"><label class="form-label">Harga Modal</label><input type="number" class="form-input" v-model.number="form.costPrice" /></div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div class="form-group"><label class="form-label">Stok</label><input type="number" class="form-input" v-model.number="form.stock" /></div>
            <div class="form-group"><label class="form-label">Satuan</label><input class="form-input" v-model="form.unit" placeholder="porsi, gelas, pcs" /></div>
          </div>
          <div class="form-group" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border-color)">
            <label class="form-label">Resep / BOM (Pemotongan Bahan Baku Otomatis)</label>
            <div v-for="(b, idx) in form.bom" :key="idx" style="display:flex;gap:8px;margin-bottom:8px;">
              <select class="form-input" v-model.number="b.materialId" style="flex:2">
                <option v-for="m in materialStore.materials" :key="m.id" :value="m.id">{{ m.name }} ({{ m.unit }})</option>
              </select>
              <input type="number" step="0.01" class="form-input" v-model.number="b.quantity" placeholder="Qty" style="flex:1" />
              <button class="btn btn-ghost btn-sm" @click="form.bom.splice(idx, 1)" style="color:var(--danger)">✕</button>
            </div>
            <button class="btn btn-ghost btn-sm mt-8" @click="form.bom.push({ materialId: materialStore.materials[0]?.id, quantity: 1 })">+ Tambah Bahan</button>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showModal = false">Batal</button>
          <button class="btn btn-primary" @click="handleSave">Simpan</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useProductStore } from '@/stores/products'
import { useMaterialStore } from '@/stores/materials'
import { useToastStore } from '@/stores/toast'

const productStore = useProductStore()
const materialStore = useMaterialStore()
const toast = useToastStore()

const search = ref('')
const filterCategory = ref(null)
const showModal = ref(false)
const editing = ref(false)
const editId = ref(null)

const defaultForm = { name: '', sku: '', categoryId: 1, price: 0, costPrice: 0, stock: 0, unit: 'porsi', bom: [] }
const form = ref({ ...defaultForm })

const filtered = computed(() => {
  let items = productStore.products
  if (filterCategory.value) items = items.filter(p => p.categoryId === filterCategory.value)
  if (search.value) {
    const q = search.value.toLowerCase()
    items = items.filter(p => p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q))
  }
  return items
})

function openModal(product) {
  if (product) {
    editing.value = true
    editId.value = product.id
    form.value = { ...product, bom: product.bom ? JSON.parse(JSON.stringify(product.bom)) : [] }
  } else {
    editing.value = false
    editId.value = null
    form.value = { ...defaultForm }
  }
  showModal.value = true
}

function handleSave() {
  if (!form.value.name) { toast.error('Nama produk harus diisi'); return }
  if (editing.value) {
    productStore.updateProduct(editId.value, form.value)
    toast.success('Produk berhasil diperbarui')
  } else {
    productStore.addProduct(form.value)
    toast.success('Produk berhasil ditambahkan')
  }
  showModal.value = false
}

function handleDelete(id) {
  if (confirm('Hapus produk ini?')) {
    productStore.deleteProduct(id)
    toast.success('Produk berhasil dihapus')
  }
}

function formatNumber(n) { return (n || 0).toLocaleString('id-ID') }
</script>
