<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Riwayat Transaksi</h1><p class="page-subtitle">Lihat semua transaksi</p></div>
      <div class="flex gap-12">
        <input type="date" class="form-input" v-model="startDate" />
        <input type="date" class="form-input" v-model="endDate" />
      </div>
    </div>
    <div class="glass-card">
      <table class="data-table">
        <thead><tr><th>Invoice</th><th>Tanggal</th><th>Item</th><th>Total</th><th>Pembayaran</th><th>Kasir</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr v-for="tx in filtered" :key="tx.id">
            <td><span class="badge badge-primary">{{ tx.invoiceNo }}</span></td>
            <td class="text-sm">{{ formatDate(tx.date) }}</td>
            <td class="text-sm">{{ tx.items.length }} item</td>
            <td class="font-bold" style="color:var(--success)">Rp {{ formatNumber(tx.total) }}</td>
            <td><span class="badge badge-info">{{ tx.paymentMethod }}</span></td>
            <td class="text-sm">{{ tx.kasir }}</td>
            <td><button class="btn btn-ghost btn-sm" @click="viewDetail(tx)">👁️</button></td>
          </tr>
        </tbody>
      </table>
      <div v-if="!filtered.length" class="empty-state"><div class="empty-icon">💳</div><div class="empty-title">Tidak ada transaksi</div></div>
    </div>
    <!-- Detail Modal -->
    <div v-if="selectedTx" class="modal-overlay" @click.self="selectedTx = null">
      <div class="modal" style="max-width:450px;">
        <div class="modal-header"><h3 class="modal-title">{{ selectedTx.invoiceNo }}</h3><button class="btn btn-ghost btn-sm" @click="selectedTx = null">✕</button></div>
        <div class="modal-body">
          <div class="text-sm text-muted mb-8">{{ formatDate(selectedTx.date) }} • {{ selectedTx.kasir }}</div>
          <div v-for="item in selectedTx.items" :key="item.productId" style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid var(--border-color);">
            <div><div class="font-semibold text-sm">{{ item.name }}</div><div class="text-xs text-muted">{{ item.quantity }} x Rp {{ formatNumber(item.price) }}</div></div>
            <div class="font-bold text-sm">Rp {{ formatNumber(item.subtotal) }}</div>
          </div>
          <div style="margin-top:12px;padding-top:12px;border-top:2px solid var(--border-color);display:flex;justify-content:space-between;">
            <span class="font-bold">Total</span><span class="font-bold" style="color:var(--success);">Rp {{ formatNumber(selectedTx.total) }}</span>
          </div>
          <div class="text-sm text-muted mt-8">Bayar: Rp {{ formatNumber(selectedTx.paid) }} ({{ selectedTx.paymentMethod }}) <span v-if="selectedTx.change > 0"> | Kembalian: Rp {{ formatNumber(selectedTx.change) }}</span></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" @click="selectedTx = null">Tutup</button></div>
      </div>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import { useTransactionStore } from '@/stores/transactions'
const txStore = useTransactionStore()
const selectedTx = ref(null)
const today = new Date()
const startDate = ref(new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0])
const endDate = ref(today.toISOString().split('T')[0])
const filtered = computed(() => txStore.getByDateRange(startDate.value, endDate.value).sort((a, b) => new Date(b.date) - new Date(a.date)))
function viewDetail(tx) { selectedTx.value = tx }
function formatDate(d) { return new Date(d).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }
function formatNumber(n) { return (n || 0).toLocaleString('id-ID') }
</script>
