import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/lib/api'

export const useTransactionStore = defineStore('transactions', () => {
  const transactions = ref([])
  const loading = ref(false)

  async function fetchTransactions(startDate, endDate) {
    loading.value = true
    try {
      const params = {}
      if (startDate) params.start_date = startDate
      if (endDate) params.end_date = endDate
      const { data } = await api.get('/transactions', { params })
      transactions.value = data
    } finally {
      loading.value = false
    }
  }

  async function addTransaction(tx) {
    const payload = {
      items: tx.items.map(item => ({
        product_id: item.productId || item.product_id,
        quantity: item.quantity,
      })),
      total: tx.total,
      paid: tx.paid,
      change: tx.change || 0,
      payment_method: tx.paymentMethod || tx.payment_method,
    }
    const { data } = await api.post('/transactions', payload)
    transactions.value.unshift(data)
    return data
  }

  const todayTotal = computed(() => {
    const today = new Date().toDateString()
    return transactions.value
      .filter(t => new Date(t.created_at).toDateString() === today)
      .reduce((sum, t) => sum + t.total, 0)
  })

  const todayCount = computed(() => {
    const today = new Date().toDateString()
    return transactions.value.filter(t => new Date(t.created_at).toDateString() === today).length
  })

  function getByDateRange(startDate, endDate) {
    const start = new Date(startDate)
    start.setHours(0, 0, 0, 0)
    const end = new Date(endDate)
    end.setHours(23, 59, 59, 999)
    return transactions.value.filter(t => {
      const d = new Date(t.created_at)
      return d >= start && d <= end
    })
  }

  function getDailySummary(days = 30) {
    const result = []
    const now = new Date()
    for (let i = days - 1; i >= 0; i--) {
      const date = new Date(now)
      date.setDate(date.getDate() - i)
      const dayStr = date.toDateString()
      const dayTx = transactions.value.filter(t => new Date(t.created_at).toDateString() === dayStr)
      result.push({
        date: date.toISOString().split('T')[0],
        label: `${date.getDate()}/${date.getMonth() + 1}`,
        total: dayTx.reduce((sum, t) => sum + t.total, 0),
        count: dayTx.length
      })
    }
    return result
  }

  function getTopProducts(limit = 5) {
    const productMap = {}
    transactions.value.forEach(tx => {
      (tx.items || []).forEach(item => {
        if (!productMap[item.name]) {
          productMap[item.name] = { name: item.name, qty: 0, revenue: 0 }
        }
        productMap[item.name].qty += item.quantity
        productMap[item.name].revenue += item.subtotal
      })
    })
    return Object.values(productMap).sort((a, b) => b.qty - a.qty).slice(0, limit)
  }

  return {
    transactions, loading, todayTotal, todayCount,
    fetchTransactions, addTransaction, getByDateRange, getDailySummary, getTopProducts,
  }
})
