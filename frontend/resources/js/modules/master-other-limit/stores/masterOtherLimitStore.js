import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  getMasterOtherLimits,
  createMasterOtherLimit,
  updateMasterOtherLimit,
  deleteMasterOtherLimit,
} from '../services/masterOtherLimitService'

export const useMasterOtherLimitStore = defineStore('masterOtherLimit', () => {
  const masterOtherLimits = ref([])
  const loading = ref(false)
  const error = ref('')

  async function fetchMasterOtherLimits(itemCode) {
    loading.value = true
    error.value = ''

    try {
      const response = await getMasterOtherLimits(itemCode)

      masterOtherLimits.value = response.data ?? response
    } catch (err) {
      error.value =
        err.response?.data?.message ||
        err.message ||
        'Failed to load master other limits.'
    } finally {
      loading.value = false
    }
  }

  async function addMasterOtherLimit(payload, itemCode) {
    await createMasterOtherLimit(payload)
    await fetchMasterOtherLimits(itemCode)
  }

  async function editMasterOtherLimit(id, payload, itemCode) {
    await updateMasterOtherLimit(id, payload)
    await fetchMasterOtherLimits(itemCode)
  }

  async function removeMasterOtherLimit(id, itemCode) {
    await deleteMasterOtherLimit(id)
    await fetchMasterOtherLimits(itemCode)
  }

  return {
    masterOtherLimits,
    loading,
    error,
    fetchMasterOtherLimits,
    addMasterOtherLimit,
    editMasterOtherLimit,
    removeMasterOtherLimit,
  }
})
