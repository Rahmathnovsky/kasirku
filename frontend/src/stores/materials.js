import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/lib/api'

export const useMaterialStore = defineStore('materials', () => {
  const materials = ref([])
  const stockMovements = ref([])
  const loading = ref(false)

  async function fetchMaterials() {
    const { data } = await api.get('/raw-materials')
    materials.value = data
  }

  async function fetchStockMovements() {
    const { data } = await api.get('/stock-movements')
    stockMovements.value = data
  }

  async function addMaterial(mat) {
    const { data } = await api.post('/raw-materials', {
      name: mat.name,
      unit: mat.unit,
      stock: mat.stock || 0,
      min_stock: mat.minStock ?? mat.min_stock ?? 0,
      cost_per_unit: mat.costPerUnit ?? mat.cost_per_unit ?? 0,
    })
    materials.value.push(data)
    return data.id
  }

  async function updateMaterial(id, mat) {
    const { data } = await api.put(`/raw-materials/${id}`, {
      name: mat.name,
      unit: mat.unit,
      stock: mat.stock || 0,
      min_stock: mat.minStock ?? mat.min_stock ?? 0,
      cost_per_unit: mat.costPerUnit ?? mat.cost_per_unit ?? 0,
    })
    const idx = materials.value.findIndex(m => m.id === id)
    if (idx !== -1) materials.value[idx] = data
  }

  async function deleteMaterial(id) {
    await api.delete(`/raw-materials/${id}`)
    materials.value = materials.value.filter(m => m.id !== id)
  }

  async function addStockMovement(movement) {
    const { data } = await api.post('/stock-movements', {
      raw_material_id: movement.materialId || movement.raw_material_id,
      type: movement.type,
      quantity: movement.quantity,
      note: movement.note || '',
    })
    stockMovements.value.unshift(data)
    // Refresh materials to get updated stock
    await fetchMaterials()
  }

  function getLowStockMaterials() {
    return materials.value.filter(m => m.stock <= m.min_stock)
  }

  return {
    materials, stockMovements, loading,
    fetchMaterials, fetchStockMovements,
    addMaterial, updateMaterial, deleteMaterial,
    addStockMovement, getLowStockMaterials,
  }
})
