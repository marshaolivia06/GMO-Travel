import { ref } from 'vue'
import {
  getRoles,
  createRole,
  updateRole,
  deleteRole,
} from '../services/roleService'

export const useRoleStore = () => {
  const roles = ref([])
  const loading = ref(false)
  const error = ref(null)

  const fetchRoles = async () => {
    loading.value = true
    error.value = null

    try {
      const response = await getRoles()

      roles.value = response.data ?? response
    } catch (err) {
      error.value = err.message
    } finally {
      loading.value = false
    }
  }

  const addRole = async role => {
    await createRole(role)
    await fetchRoles()
  }

  const editRole = async (id, role) => {
    await updateRole(id, role)
    await fetchRoles()
  }

  const removeRole = async id => {
    await deleteRole(id)
    await fetchRoles()
  }

  return {
    roles,
    loading,
    error,
    fetchRoles,
    addRole,
    editRole,
    removeRole,
  }
}
