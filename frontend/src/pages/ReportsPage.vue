<template>
  <div>
    <div class="page-header">
      <div><h1 class="page-title">Laporan Penjualan</h1><p class="page-subtitle">Analisis performa penjualan</p></div>
      <div class="flex gap-8">
        <button v-for="p in periods" :key="p.value" class="btn" :class="period === p.value ? 'btn-primary' : 'btn-ghost'" @click="period = p.value">{{ p.label }}</button>
      </div>
    </div>

    <!-- Summary Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--primary-light);color:var(--primary-hover)">💰</div>
        <div class="stat-value">Rp {{ formatNumber(summaryData.totalRevenue) }}</div>
        <div class="stat-label">Total Pendapatan</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--success-light);color:var(--success)">🛒</div>
        <div class="stat-value">{{ summaryData.totalTransactions }}</div>
        <div class="stat-label">Total Transaksi</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent-light);color:var(--accent)">📊</div>
        <div class="stat-value">Rp {{ formatNumber(summaryData.avgTransaction) }}</div>
        <div class="stat-label">Rata-rata/Transaksi</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background:var(--info-light);color:var(--info)">📦</div>
        <div class="stat-value">{{ summaryData.totalItems }}</div>
        <div class="stat-label">Total Item Terjual</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="charts-row">
      <div class="glass-card chart-card">
        <h3 class="card-title">📈 Grafik Penjualan</h3>
        <div class="chart-wrapper"><Bar :data="barChartData" :options="barOptions" /></div>
      </div>
      <div class="glass-card chart-card chart-card-sm">
        <h3 class="card-title">💳 Metode Pembayaran</h3>
        <div class="chart-wrapper" style="height:240px;display:flex;align-items:center;justify-content:center;"><Doughnut :data="paymentChartData" :options="doughnutOptions" /></div>
      </div>
    </div>

    <!-- Top Products Table -->
    <div class="glass-card">
      <h3 class="card-title">🏆 Produk Terlaris</h3>
      <table class="data-table">
        <thead><tr><th>#</th><th>Produk</th><th>Qty Terjual</th><th>Revenue</th></tr></thead>
        <tbody>
          <tr v-for="(p, i) in topProducts" :key="p.name">
            <td><span class="badge badge-primary">{{ i + 1 }}</span></td>
            <td class="font-semibold">{{ p.name }}</td>
            <td>{{ p.qty }}</td>
            <td class="font-bold" style="color:var(--success)">Rp {{ formatNumber(p.revenue) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
<script setup>
import { ref, computed } from 'vue'
import { Bar, Doughnut } from 'vue-chartjs'
import { Chart as ChartJS, CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend } from 'chart.js'
import { useTransactionStore } from '@/stores/transactions'
ChartJS.register(CategoryScale, LinearScale, BarElement, ArcElement, Tooltip, Legend)
const txStore = useTransactionStore()
const period = ref(30)
const periods = [{ label: '7 Hari', value: 7 }, { label: '14 Hari', value: 14 }, { label: '30 Hari', value: 30 }]
const topProducts = computed(() => txStore.getTopProducts(10))

const periodTransactions = computed(() => {
  const now = new Date()
  const start = new Date(now)
  start.setDate(start.getDate() - period.value)
  return txStore.getByDateRange(start, now)
})

const summaryData = computed(() => {
  const txs = periodTransactions.value
  const totalRevenue = txs.reduce((s, t) => s + t.total, 0)
  const totalItems = txs.reduce((s, t) => s + t.items.reduce((si, i) => si + i.quantity, 0), 0)
  return {
    totalRevenue,
    totalTransactions: txs.length,
    avgTransaction: txs.length ? Math.round(totalRevenue / txs.length) : 0,
    totalItems
  }
})

const barChartData = computed(() => {
  const daily = txStore.getDailySummary(period.value)
  return {
    labels: daily.map(d => d.label),
    datasets: [{
      label: 'Penjualan', data: daily.map(d => d.total),
      backgroundColor: 'rgba(99, 102, 241, 0.6)', borderColor: '#6366F1',
      borderWidth: 1, borderRadius: 6
    }]
  }
})

const paymentChartData = computed(() => {
  const methods = {}
  periodTransactions.value.forEach(t => { methods[t.paymentMethod] = (methods[t.paymentMethod] || 0) + 1 })
  return {
    labels: Object.keys(methods),
    datasets: [{
      data: Object.values(methods),
      backgroundColor: ['#6366F1', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6'],
      borderWidth: 0
    }]
  }
})

const barOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { backgroundColor: '#1F2937', cornerRadius: 8, callbacks: { label: c => `Rp ${c.raw.toLocaleString('id-ID')}` } } }, scales: { x: { grid: { color: 'rgba(75,85,99,0.15)' }, ticks: { color: '#6B7280', font: { size: 10 } } }, y: { grid: { color: 'rgba(75,85,99,0.15)' }, ticks: { color: '#6B7280', callback: v => `${(v/1000).toFixed(0)}k` } } } }
const doughnutOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { color: '#9CA3AF', padding: 12, font: { size: 11 } } } } }
function formatNumber(n) { return (n || 0).toLocaleString('id-ID') }
</script>
<style scoped>
.charts-row { display: grid; grid-template-columns: 2fr 1fr; gap: 16px; margin-bottom: 24px; }
.card-title { font-size: 0.9rem; font-weight: 700; margin-bottom: 16px; }
.chart-wrapper { height: 280px; position: relative; }
@media (max-width: 1024px) { .charts-row { grid-template-columns: 1fr; } }
</style>
