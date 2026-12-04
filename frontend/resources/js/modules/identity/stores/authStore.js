import { defineStore } from 'pinia'
import { fetchCurrentUser, login, logout } from '@/modules/identity/services/authService'

const extractValidationErrors = error => error?.response?.status === 422
  ? error.response.data?.errors ?? {}
  : {}

const extractMessage = error => error?.response?.data?.message
  || 'Something went wrong. Please try again.'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    user: null,
    loading: false,
    resolved: false,
    error: null,
    validationErrors: {},
  }),
  getters: {
    isAuthenticated: state => state.user !== null,
    permissions: state => state.user?.permissions ?? [],
  },
  actions: {
    resetFeedback() {
      this.error = null
      this.validationErrors = {}
    },

    async signIn(credentials) {
      this.loading = true
      this.resetFeedback()

      try {
        this.user = await login(credentials)
        this.resolved = true

        return true
      } catch (error) {
        this.validationErrors = extractValidationErrors(error)
        this.error = Object.keys(this.validationErrors).length ? null : extractMessage(error)

        return false
      } finally {
        this.loading = false
      }
    },

    async signOut() {
      try {
        await logout()
      } finally {
        this.user = null
        this.resolved = true
        this.resetFeedback()
      }
    },

    async resolveSession() {
      if (this.resolved)
        return this.user

      try {
        this.user = await fetchCurrentUser()
      } catch {
        this.user = null
      } finally {
        this.resolved = true
      }

      return this.user
    },
  },
})
