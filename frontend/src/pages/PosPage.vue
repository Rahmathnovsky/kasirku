<template>
  <div class="pos-page">
    <!-- Product Grid -->
    <div class="pos-left">
      <div class="pos-search">
        <div class="search-bar">
          <span class="search-icon">🔍</span>
          <input class="form-input" v-model="searchQuery" placeholder="Cari produk..." id="pos-search" />
        </div>
        <div class="category-tabs">
          <button class="cat-tab" :class="{ active: !selectedCategory }" @click="selectedCategory = null">Semua</button>
          <button v-for="cat in productStore.categories" :key="cat.id" class="cat-tab" :class="{ active: selectedCategory === cat.id }" @click="selectedCategory = cat.id">
            {{ cat.icon }} {{ cat.name }}
          </button>
        </div>
      </div>
      <div class="products-grid">
        <button v-for="product in filteredProducts" :key="product.id" class="product-card" @click="addToCart(product)" :disabled="product.stock <= 0">
          <div class="product-emoji">{{ getCategoryIcon(product.categoryId) }}</div>
          <div class="product-name">{{ product.name }}</div>
          <div class="product-price">Rp {{ formatNumber(product.price) }}</div>
          <div class="product-stock" :class="{ low: product.stock <= 5 }">
            Stok: {{ product.stock }}
          </div>
        </button>
        <div v-if="!filteredProducts.length" class="empty-state" style="grid-column: 1/-1;">
          <div class="empty-icon">🔍</div>
          <div class="empty-title">Produk tidak ditemukan</div>
        </div>
      </div>
    </div>

    <!-- Cart / Order -->
    <div class="pos-right">
      <div class="cart-header">
        <h3>🛒 Pesanan</h3>
        <button v-if="cart.length" class="btn btn-ghost btn-sm" @click="clearCart">Hapus Semua</button>
      </div>

      <div class="cart-items">
        <div v-for="item in cart" :key="item.productId" class="cart-item">
          <div class="cart-item-info">
            <div class="cart-item-name">{{ item.name }}</div>
            <div class="cart-item-price">Rp {{ formatNumber(item.price) }}</div>
          </div>
          <div class="cart-item-actions">
            <button class="qty-btn" @click="changeQty(item, -1)">−</button>
            <span class="qty-value">{{ item.quantity }}</span>
            <button class="qty-btn" @click="changeQty(item, 1)">+</button>
          </div>
          <div class="cart-item-subtotal">
            Rp {{ formatNumber(item.price * item.quantity) }}
          </div>
          <button class="cart-remove" @click="removeFromCart(item.productId)">✕</button>
        </div>
        <div v-if="!cart.length" class="empty-state">
          <div class="empty-icon">🛒</div>
          <div class="empty-title">Keranjang kosong</div>
          <p class="text-sm text-muted">Klik produk untuk menambahkan</p>
        </div>
      </div>

      <div class="cart-summary" v-if="cart.length">
        <div class="summary-row">
          <span>Subtotal</span>
          <span>Rp {{ formatNumber(cartTotal) }}</span>
        </div>
        <div class="summary-row total-row">
          <span>Total</span>
          <span>Rp {{ formatNumber(cartTotal) }}</span>
        </div>

        <div class="payment-section">
          <label class="form-label">Metode Pembayaran</label>
          <div class="payment-methods">
            <button v-for="m in paymentMethods" :key="m" class="pay-method" :class="{ active: paymentMethod === m }" @click="paymentMethod = m">
              {{ m }}
            </button>
          </div>

          <div class="form-group mt-8" v-if="paymentMethod === 'Tunai'">
            <label class="form-label">Bayar</label>
            <input type="number" class="form-input" v-model.number="paidAmount" :min="cartTotal" id="pos-paid" />
          </div>

          <div v-if="paymentMethod === 'Tunai' && paidAmount >= cartTotal" class="change-display">
            <span>Kembalian</span>
            <span class="change-value">Rp {{ formatNumber(paidAmount - cartTotal) }}</span>
          </div>
        </div>

        <button
          class="btn btn-success btn-lg w-full"
          @click="processPayment"
          :disabled="paymentMethod === 'Tunai' && paidAmount < cartTotal"
          id="pos-pay"
        >
          💳 Bayar Rp {{ formatNumber(cartTotal) }}
        </button>
      </div>
    </div>

    <!-- Receipt Modal -->
    <div v-if="showReceipt" class="modal-overlay" @click.self="showReceipt = false">
      <div class="modal" style="max-width: 400px;">
        <div class="modal-header">
          <h3 class="modal-title">Struk Pembayaran</h3>
          <button class="btn btn-ghost btn-sm" @click="showReceipt = false">✕</button>
        </div>
        <div class="modal-body" style="padding: 0;">
          <div class="receipt" id="receipt-print">
            <div class="receipt-header">
              <div class="receipt-store">{{ auth.tenantName }}</div>
              <div class="receipt-sub">Smart POS System</div>
              <div class="receipt-divider">================================</div>
              <div>No: {{ lastTransaction?.invoiceNo }}</div>
              <div>Tanggal: {{ formatDate(lastTransaction?.date) }}</div>
              <div>Kasir: {{ lastTransaction?.kasir }}</div>
              <div class="receipt-divider">================================</div>
            </div>
            <div class="receipt-items">
              <div v-for="item in lastTransaction?.items" :key="item.productId" class="receipt-item">
                <div>{{ item.name }}</div>
                <div class="receipt-item-detail">
                  {{ item.quantity }} x Rp {{ formatNumber(item.price) }}
                  <span class="receipt-item-sub">Rp {{ formatNumber(item.subtotal) }}</span>
                </div>
              </div>
            </div>
            <div class="receipt-divider">================================</div>
            <div class="receipt-total-section">
              <div class="receipt-row"><span>Total</span><span>Rp {{ formatNumber(lastTransaction?.total) }}</span></div>
              <div class="receipt-row"><span>Bayar ({{ lastTransaction?.paymentMethod }})</span><span>Rp {{ formatNumber(lastTransaction?.paid) }}</span></div>
              <div class="receipt-row" v-if="lastTransaction?.change > 0"><span>Kembalian</span><span>Rp {{ formatNumber(lastTransaction?.change) }}</span></div>
            </div>
            <div class="receipt-divider">================================</div>
            <div class="receipt-footer">
              <div>Terima Kasih!</div>
              <div>Powered by KasirKu</div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-ghost" @click="showReceipt = false">Tutup</button>
          <button class="btn btn-primary" @click="printReceipt">🖨️ Cetak Struk</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useProductStore } from '@/stores/products'
import { useTransactionStore } from '@/stores/transactions'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'

const productStore = useProductStore()
const transactionStore = useTransactionStore()
const auth = useAuthStore()
const toast = useToastStore()

const searchQuery = ref('')
const selectedCategory = ref(null)
const cart = ref([])
const paymentMethod = ref('Tunai')
const paidAmount = ref(0)
const showReceipt = ref(false)
const lastTransaction = ref(null)
const paymentMethods = ['Tunai', 'QRIS', 'Transfer', 'Kartu']

const filteredProducts = computed(() => {
  let items = productStore.products
  if (selectedCategory.value) {
    items = items.filter(p => p.categoryId === selectedCategory.value)
  }
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase()
    items = items.filter(p => p.name.toLowerCase().includes(q))
  }
  return items
})

const cartTotal = computed(() => cart.value.reduce((sum, item) => sum + (item.price * item.quantity), 0))

function getCategoryIcon(catId) {
  const cat = productStore.categories.find(c => c.id === catId)
  return cat?.icon || '📦'
}

function addToCart(product) {
  const existing = cart.value.find(c => c.productId === product.id)
  if (existing) {
    if (existing.quantity < product.stock) {
      existing.quantity++
    } else {
      toast.warning('Stok tidak mencukupi')
    }
  } else {
    cart.value.push({
      productId: product.id,
      name: product.name,
      price: product.price,
      quantity: 1,
      subtotal: product.price
    })
  }
  updatePaidAmount()
}

function changeQty(item, delta) {
  const product = productStore.products.find(p => p.id === item.productId)
  const newQty = item.quantity + delta
  if (newQty <= 0) {
    removeFromCart(item.productId)
  } else if (product && newQty <= product.stock) {
    item.quantity = newQty
  } else {
    toast.warning('Stok tidak mencukupi')
  }
  updatePaidAmount()
}

function removeFromCart(productId) {
  cart.value = cart.value.filter(c => c.productId !== productId)
  updatePaidAmount()
}

function clearCart() {
  cart.value = []
  paidAmount.value = 0
}

function updatePaidAmount() {
  if (paymentMethod.value === 'Tunai') {
    paidAmount.value = Math.ceil(cartTotal.value / 10000) * 10000
  }
}

function processPayment() {
  if (!cart.length) return

  const items = cart.value.map(c => ({
    ...c,
    subtotal: c.price * c.quantity
  }))

  const paid = paymentMethod.value === 'Tunai' ? paidAmount.value : cartTotal.value
  const change = paid - cartTotal.value

  const tx = transactionStore.addTransaction({
    items,
    total: cartTotal.value,
    paymentMethod: paymentMethod.value,
    paid,
    change
  })

  lastTransaction.value = tx
  showReceipt.value = true
  cart.value = []
  paidAmount.value = 0
  toast.success(`Transaksi ${tx.invoiceNo} berhasil!`)
}

function printReceipt() {
  window.print()
}

function formatNumber(n) {
  return (n || 0).toLocaleString('id-ID')
}

function formatDate(dateStr) {
  if (!dateStr) return ''
  return new Date(dateStr).toLocaleString('id-ID')
}
</script>

<style scoped>
.pos-page {
  display: flex;
  gap: 0;
  height: calc(100vh - 56px);
  margin: -24px;
}

.pos-left {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
  padding: 20px;
}

.pos-search {
  margin-bottom: 16px;
}

.category-tabs {
  display: flex;
  gap: 6px;
  margin-top: 12px;
  overflow-x: auto;
  padding-bottom: 6px;
}

.cat-tab {
  padding: 6px 14px;
  border-radius: var(--radius-full);
  background: var(--bg-input);
  border: 1px solid var(--border-color);
  font-size: 0.8rem;
  font-weight: 500;
  white-space: nowrap;
  color: var(--text-secondary);
  transition: all var(--transition-fast);
}

.cat-tab:hover { background: var(--bg-surface-hover); color: var(--text-primary); }
.cat-tab.active { background: var(--primary); color: white; border-color: var(--primary); }

.products-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 12px;
  overflow-y: auto;
  align-content: start;
}

.product-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 16px 12px;
  background: var(--bg-glass);
  border: 1px solid var(--border-color);
  border-radius: var(--radius-lg);
  transition: all var(--transition-fast);
  text-align: center;
}

.product-card:hover:not(:disabled) {
  border-color: var(--primary);
  transform: translateY(-2px);
  box-shadow: var(--shadow-glow);
}

.product-card:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}

.product-emoji { font-size: 2rem; margin-bottom: 8px; }
.product-name { font-size: 0.8rem; font-weight: 600; margin-bottom: 4px; line-height: 1.3; }
.product-price { font-size: 0.85rem; font-weight: 700; color: var(--primary-hover); }
.product-stock { font-size: 0.7rem; color: var(--text-muted); margin-top: 4px; }
.product-stock.low { color: var(--warning); }

/* Right Panel - Cart */
.pos-right {
  width: 380px;
  background: var(--bg-secondary);
  border-left: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
}

.cart-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 20px;
  border-bottom: 1px solid var(--border-color);
}

.cart-header h3 { font-size: 1rem; font-weight: 700; }

.cart-items {
  flex: 1;
  overflow-y: auto;
  padding: 12px;
}

.cart-item {
  display: grid;
  grid-template-columns: 1fr auto auto auto;
  align-items: center;
  gap: 10px;
  padding: 10px;
  background: var(--bg-input);
  border-radius: var(--radius-md);
  margin-bottom: 8px;
}

.cart-item-name { font-size: 0.8rem; font-weight: 600; }
.cart-item-price { font-size: 0.7rem; color: var(--text-muted); }

.cart-item-actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

.qty-btn {
  width: 26px;
  height: 26px;
  border-radius: var(--radius-sm);
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 0.875rem;
  color: var(--text-primary);
  transition: all var(--transition-fast);
}

.qty-btn:hover { background: var(--primary-light); border-color: var(--primary); }
.qty-value { font-size: 0.85rem; font-weight: 700; min-width: 20px; text-align: center; }
.cart-item-subtotal { font-size: 0.8rem; font-weight: 600; color: var(--success); white-space: nowrap; }

.cart-remove {
  width: 24px;
  height: 24px;
  border-radius: var(--radius-sm);
  font-size: 0.7rem;
  color: var(--text-muted);
  transition: all var(--transition-fast);
}

.cart-remove:hover { background: var(--danger-light); color: var(--danger); }

.cart-summary {
  padding: 16px 20px;
  border-top: 1px solid var(--border-color);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 0.85rem;
  color: var(--text-secondary);
}

.total-row {
  font-size: 1.1rem;
  font-weight: 800;
  color: var(--text-primary);
  padding: 8px 0;
  border-top: 1px solid var(--border-color);
}

.payment-section {
  margin: 8px 0;
}

.payment-methods {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 6px;
  margin-top: 6px;
}

.pay-method {
  padding: 8px;
  border-radius: var(--radius-md);
  background: var(--bg-input);
  border: 1px solid var(--border-color);
  font-size: 0.75rem;
  font-weight: 600;
  color: var(--text-secondary);
  transition: all var(--transition-fast);
}

.pay-method:hover { border-color: var(--primary); }
.pay-method.active { background: var(--primary-light); border-color: var(--primary); color: var(--primary-hover); }

.change-display {
  display: flex;
  justify-content: space-between;
  padding: 10px;
  background: var(--success-light);
  border-radius: var(--radius-md);
  margin-top: 8px;
  font-size: 0.85rem;
}

.change-value { font-weight: 700; color: var(--success); }

/* Receipt */
.receipt {
  padding: 24px;
  font-family: 'Courier New', monospace;
  font-size: 12px;
  line-height: 1.6;
  background: var(--bg-surface);
  color: var(--text-primary);
}

.receipt-header { text-align: center; margin-bottom: 8px; }
.receipt-store { font-size: 16px; font-weight: 700; }
.receipt-sub { font-size: 11px; color: var(--text-muted); }
.receipt-divider { color: var(--text-muted); text-align: center; margin: 6px 0; font-size: 10px; }
.receipt-item { margin-bottom: 4px; }
.receipt-item-detail { display: flex; justify-content: space-between; color: var(--text-muted); }
.receipt-item-sub { font-weight: 600; color: var(--text-primary); }
.receipt-total-section { margin: 8px 0; }
.receipt-row { display: flex; justify-content: space-between; font-weight: 600; }
.receipt-footer { text-align: center; margin-top: 8px; font-size: 11px; color: var(--text-muted); }

@media (max-width: 768px) {
  .pos-page {
    flex-direction: column;
    height: auto;
    margin: -16px;
  }
  .pos-left {
    flex: none;
    height: 55vh;
  }
  .pos-right {
    width: 100%;
    border-left: none;
    border-top: 1px solid var(--border-color);
  }
  .payment-methods {
    grid-template-columns: repeat(2, 1fr);
  }
}
</style>
