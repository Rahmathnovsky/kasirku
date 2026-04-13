<template>
  <div class="dashboard">
    <!-- Stats Cards -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon" style="background: var(--primary-light); color: var(--primary-hover);">💰</div>
        <div class="stat-value">Rp {{ formatNumber(transactionStore.todayTotal) }}</div>
        <div class="stat-label">Penjualan Hari Ini</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: var(--success-light); color: var(--success);">🛒</div>
        <div class="stat-value">{{ transactionStore.todayCount }}</div>
        <div class="stat-label">Transaksi Hari Ini</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: var(--accent-light); color: var(--accent);">📦</div>
        <div class="stat-value">{{ productStore.products.length }}</div>
        <div class="stat-label">Total Produk</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon" style="background: var(--warning-light); color: var(--warning);">⚠️</div>
        <div class="stat-value">{{ lowStockMaterials.length }}</div>
        <div class="stat-label">Stok Rendah</div>
      </div>
    </div>

    <!-- Charts Row -->
    <div class="charts-row">
      <div class="glass-card chart-card">
        <h3 class="card-title">📈 Grafik Penjualan (30 Hari)</h3>
        <div class="chart-wrapper">
          <Line :data="salesChartData" :options="chartOptions" />
        </div>
      </div>
      <div class="glass-card chart-card chart-card-sm">
        <h3 class="card-title">🏆 Produk Terlaris</h3>
        <div class="top-products">
          <div v-for="(product, idx) in topProducts" :key="product.name" class="top-product-item">
            <div class="top-rank">{{ idx + 1 }}</div>
            <div class="top-info">
              <div class="top-name">{{ product.name }}</div>
              <div class="top-stats">{{ product.qty }} terjual • Rp {{ formatNumber(product.revenue) }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bottom Row -->
    <div class="bottom-row">
      <!-- Recent Transactions -->
      <div class="glass-card">
        <h3 class="card-title">💳 Transaksi Terbaru</h3>
        <div class="recent-list">
          <div v-for="tx in recentTransactions" :key="tx.id" class="recent-item">
            <div>
              <div class="recent-invoice">{{ tx.invoice_no || tx.invoiceNo }}</div>
              <div class="recent-time">{{ formatTime(tx.created_at || tx.date) }}</div>
            </div>
            <div class="text-right">
              <div class="recent-total">Rp {{ formatNumber(tx.total) }}</div>
              <div class="recent-method">{{ tx.payment_method || tx.paymentMethod }}</div>
            </div>
          </div>
          <div v-if="!recentTransactions.length" class="empty-state">
            <div class="empty-icon">🛒</div>
            <div class="empty-title">Belum ada transaksi hari ini</div>
          </div>
        </div>
      </div>

      <!-- Low Stock Alert -->
      <div class="glass-card">
        <h3 class="card-title">⚠️ Peringatan Stok Rendah</h3>
        <div class="recent-list">
          <div v-for="mat in lowStockMaterials" :key="mat.id" class="recent-item">
            <div>
              <div class="recent-invoice">{{ mat.name }}</div>
              <div class="recent-time">Min: {{ mat.min_stock || mat.minStock }} {{ mat.unit }}</div>
            </div>
            <div class="text-right">
              <span class="badge" :class="mat.stock === 0 ? 'badge-danger' : 'badge-warning'">
                {{ mat.stock }} {{ mat.unit }}
              </span>
            </div>
          </div>
          <div v-if="!lowStockMaterials.length" class="empty-state">
            <div class="empty-icon">✅</div>
            <div class="empty-title">Semua stok aman</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { Line } from 'vue-chartjs'
import {
  Chart as ChartJS, CategoryScale, LinearScale, PointElement,
  LineElement, Title, Tooltip, Filler, Legend
} from 'chart.js'
import { useTransactionStore } from '@/stores/transactions'
import { useProductStore } from '@/stores/products'
import { useMaterialStore } from '@/stores/materials'

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Title, Tooltip, Filler, Legend)

const transactionStore = useTransactionStore()
const productStore = useProductStore()
const materialStore = useMaterialStore()

onMounted(async () => {
  await Promise.all([
    productStore.fetchProducts(),
    productStore.fetchCategories(),
    transactionStore.fetchTransactions(),
    materialStore.fetchMaterials(),
  ])
})

const topProducts = computed(() => transactionStore.getTopProducts(5))
const lowStockMaterials = computed(() => materialStore.getLowStockMaterials())

const recentTransactions = computed(() => {
  const today = new Date().toDateString()
  return transactionStore.transactions
    .filter(t => new Date(t.created_at || t.date).toDateString() === today)
    .slice(0, 8)
})

const salesChartData = computed(() => {
  const daily = transactionStore.getDailySummary(30)
  return {
    labels: daily.map(d => d.label),
    datasets: [{
      label: 'Penjualan',
      data: daily.map(d => d.total),
      borderColor: '#6366F1',
      backgroundColor: 'rgba(99, 102, 241, 0.1)',
      fill: true,
      tension: 0.4,
      pointRadius: 2,
      pointHoverRadius: 6,
      borderWidth: 2,
    }]
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: '#1F2937',
      titleColor: '#F9FAFB',
      bodyColor: '#9CA3AF',
      borderColor: 'rgba(75, 85, 99, 0.4)',
      borderWidth: 1,
      cornerRadius: 8,
      callbacks: {
        label: (ctx) => `Rp ${ctx.raw.toLocaleString('id-ID')}`
      }
    }
  },
  scales: {
    x: {
      grid: { color: 'rgba(75, 85, 99, 0.15)' },
      ticks: { color: '#6B7280', font: { size: 10 } }
    },
    y: {
      grid: { color: 'rgba(75, 85, 99, 0.15)' },
      ticks: {
        color: '#6B7280', font: { size: 10 },
        callback: v => `${(v / 1000).toFixed(0)}k`
      }
    }
  }
}

function formatNumber(n) {
  return (n || 0).toLocaleString('id-ID')
}

function formatTime(dateStr) {
  return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}
</script>

<style scoped>
.charts-row {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 16px;
  margin-bottom: 24px;
}

.chart-card { position: relative; }

.card-title {
  font-size: 0.9rem;
  font-weight: 700;
  margin-bottom: 16px;
}

.chart-wrapper {
  height: 280px;
  position: relative;
}

.top-products {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.top-product-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px;
  border-radius: var(--radius-md);
  background: var(--bg-input);
  transition: all var(--transition-fast);
}

.top-product-item:hover {
  background: var(--bg-surface-hover);
}

.top-rank {
  width: 28px;
  height: 28px;
  border-radius: var(--radius-full);
  background: var(--primary-light);
  color: var(--primary-hover);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.8rem;
  flex-shrink: 0;
}

.top-info { flex: 1; min-width: 0; }

.top-name {
  font-size: 0.85rem;
  font-weight: 600;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.top-stats {
  font-size: 0.7rem;
  color: var(--text-muted);
}

.bottom-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

.recent-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 360px;
  overflow-y: auto;
}

.recent-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px 12px;
  border-radius: var(--radius-md);
  background: var(--bg-input);
  transition: all var(--transition-fast);
}

.recent-item:hover {
  background: var(--bg-surface-hover);
}

.recent-invoice {
  font-size: 0.85rem;
  font-weight: 600;
}

.recent-time {
  font-size: 0.7rem;
  color: var(--text-muted);
}

.recent-total {
  font-size: 0.85rem;
  font-weight: 700;
  color: var(--success);
}

.recent-method {
  font-size: 0.7rem;
  color: var(--text-muted);
}

@media (max-width: 1024px) {
  .charts-row { grid-template-columns: 1fr; }
  .bottom-row { grid-template-columns: 1fr; }
}
</style>
