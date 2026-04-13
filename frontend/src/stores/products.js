import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/lib/api'

export const useProductStore = defineStore('products', () => {
  const categories = ref([])
  const products = ref([])
  const loading = ref(false)

  async function fetchCategories() {
    const { data } = await api.get('/categories')
    categories.value = data
  }

  async function fetchProducts() {
    loading.value = true
    try {
      const { data } = await api.get('/products')
      products.value = data
    } finally {
      loading.value = false
    }
  }

  async function addProduct(product) {
    const payload = {
      name: product.name,
      sku: product.sku,
      category_id: product.categoryId || product.category_id,
      price: product.price,
      cost_price: product.costPrice || product.cost_price || 0,
      stock: product.stock || 0,
      unit: product.unit || 'pcs',
      bom: (product.bom || []).map(b => ({
        material_id: b.materialId || b.material_id,
        quantity: b.quantity,
      })),
    }
    const { data } = await api.post('/products', payload)
    products.value.push(data)
    return data.id
  }

  async function updateProduct(id, product) {
    const payload = {
      name: product.name,
      sku: product.sku,
      category_id: product.categoryId || product.category_id,
      price: product.price,
      cost_price: product.costPrice || product.cost_price || 0,
      stock: product.stock || 0,
      unit: product.unit || 'pcs',
      bom: (product.bom || []).map(b => ({
        material_id: b.materialId || b.material_id || b.raw_material_id,
        quantity: b.quantity || b.pivot?.quantity,
      })),
    }
    const { data } = await api.put(`/products/${id}`, payload)
    const idx = products.value.findIndex(p => p.id === id)
    if (idx !== -1) products.value[idx] = data
  }

  async function deleteProduct(id) {
    await api.delete(`/products/${id}`)
    products.value = products.value.filter(p => p.id !== id)
  }

  async function addCategory(category) {
    const { data } = await api.post('/categories', category)
    categories.value.push(data)
    return data.id
  }

  async function updateCategory(id, category) {
    const { data } = await api.put(`/categories/${id}`, category)
    const idx = categories.value.findIndex(c => c.id === id)
    if (idx !== -1) categories.value[idx] = data
  }

  async function deleteCategory(id) {
    await api.delete(`/categories/${id}`)
    categories.value = categories.value.filter(c => c.id !== id)
  }

  function getProductsByCategory(categoryId) {
    if (!categoryId) return products.value
    return products.value.filter(p => p.category_id === categoryId)
  }

  function getCategoryName(categoryId) {
    return categories.value.find(c => c.id === categoryId)?.name || '-'
  }

  function reduceStock(productId, qty) {
    const product = products.value.find(p => p.id === productId)
    if (product) {
      product.stock = Math.max(0, product.stock - qty)
    }
  }

  return {
    categories, products, loading,
    fetchCategories, fetchProducts,
    addProduct, updateProduct, deleteProduct,
    addCategory, updateCategory, deleteCategory,
    getProductsByCategory, getCategoryName, reduceStock,
  }
})
