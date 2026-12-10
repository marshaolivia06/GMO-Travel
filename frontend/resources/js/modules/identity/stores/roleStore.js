import { defineStore } from 'pinia'
import {
  createRole,
  deleteRole,
  fetchRoles,
  updateRole,
} from '@/modules/identity/services/roleService'

const extractMessage = error => error?.response?.data?.message
  || 'Something went wrong. Please try again.'

const extractValidationErrors = error => error?.response?.status === 422
  ? error.response.data?.errors ?? {}
  : {}

export const useRoleStore = defineStore('roles', {
  state: () => ({
    roles: [],
    catalogue: [],
    loading: false,
    saving: false,
    error: null,
    validationErrors: {},
  }),
  getters: {
    isEmpty: state => !state.loading && state.roles.length === 0,
  },
  actions: {
    async load() {
      this.loading = true
      this.error = null

      try {
        const { roles, catalogue } = await fetchRoles()

        this.roles = roles
        this.catalogue = catalogue
      } catch (error) {
        this.error = extractMessage(error)
      } finally {
        this.loading = false
      }
    },

    async save(payload) {
      this.saving = true
      this.error = null
      this.validationErrors = {}

      try {
        const role = payload.id
          ? await updateRole(payload)
          : await createRole(payload)

        await this.load()

        return role
      } catch (error) {
        this.validationErrors = extractValidationErrors(error)
        this.error = Object.keys(this.validationErrors).length ? null : extractMessage(error)

        return null
      } finally {
        this.saving = false
      }
    },

    async remove(id) {
      this.saving = true
      this.error = null

      try {
        const message = await deleteRole(id)

        await this.load()

        return message
      } catch (error) {
        this.error = extractMessage(error)

        return null
      } finally {
        this.saving = false
      }
    },
  },
})
