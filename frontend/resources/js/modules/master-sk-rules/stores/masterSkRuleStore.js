import { defineStore } from 'pinia'
import { ref } from 'vue'
import {
  getMasterSkRules,
  createMasterSkRule,
  updateMasterSkRule,
  deleteMasterSkRule,
} from '../services/masterSkRuleService'

export const useMasterSkRuleStore = defineStore('masterSkRule', () => {
  const masterSkRules = ref([])
  const loading = ref(false)
  const error = ref('')

  async function fetchMasterSkRules() {
    loading.value = true
    error.value = ''

    try {
      const response = await getMasterSkRules()

      masterSkRules.value = response.data ?? response
    } catch (err) {
      error.value =
        err.response?.data?.message ||
        err.message ||
        'Failed to load master SK rules.'
    } finally {
      loading.value = false
    }
  }

  async function addMasterSkRule(payload) {
    await createMasterSkRule(payload)
    await fetchMasterSkRules()
  }

  async function editMasterSkRule(id, payload) {
    await updateMasterSkRule(id, payload)
    await fetchMasterSkRules()
  }

  async function removeMasterSkRule(id) {
    await deleteMasterSkRule(id)
    await fetchMasterSkRules()
  }

  return {
    masterSkRules,
    loading,
    error,
    fetchMasterSkRules,
    addMasterSkRule,
    editMasterSkRule,
    removeMasterSkRule,
  }
})
