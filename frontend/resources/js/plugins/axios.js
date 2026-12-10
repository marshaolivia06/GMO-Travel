import { create as createAxios } from 'axios'
import { getStoredToken } from '../utils/token-storage'

export const http = createAxios({
  baseURL: `${import.meta.env.VITE_API_BASE_URL}/api`,
  headers: {
    Accept: 'application/json',
  },
})

/**
 * Dependensi milik app (auth store, toast store, router) di-inject dari
 * plugins/http-handlers.js, bukan di-import langsung di sini.
 *
 * Alasannya memutus circular import:
 *   axios -> stores/auth -> axios
 *   axios -> plugins/router -> stores/auth -> axios
 *
 * Modul ini WAJIB tetap leaf (tidak meng-import apa pun dari app), karena
 * `http` adalah const yang dipakai seluruh service layer - kalau ikut dalam
 * siklus, satu pemakaian di level module saja akan memunculkan
 * "Cannot access 'http' before initialization".
 */
let deps = null

export function provideHttpDeps(value) {
  deps = value
}

http.interceptors.request.use(config => {
  const token = getStoredToken()
  if (token && !config.headers.Authorization)
    config.headers.Authorization = `Bearer ${token}`

  return config
})

let handlingExpiry = false

http.interceptors.response.use(
  response => response,
  error => {
    if (error.config?.silent || !deps)
      return Promise.reject(error)

    const toast = deps.toast()
    const auth = deps.auth()
    const status = error.response?.status
    const serverMessage = error.response?.data?.message

    if (status === 401 && !handlingExpiry) {
      const wasAuthenticated = auth.isAuthenticated

      handlingExpiry = true
      auth.clearSession()
      if (wasAuthenticated) {
        deps.router.push({ name: 'login' })
        toast.warning('Session expired. Please log in again.')
      }
      setTimeout(() => { handlingExpiry = false }, 3000)
    } else if (status === 403) {
      toast.error(serverMessage || 'You do not have access to this resource.')
    } else if (status === 404) {
      toast.error(serverMessage || 'Data not found.')
    } else if (status === 422) {
      // Validation messages are shown by each form
    } else if (status === 429) {
      toast.error('Too many requests. Please wait a moment and try again.')
    } else if (status === 500) {
      toast.error('Server error. Please try again later.')
    } else if (!error.response) {
      toast.error('Unable to connect to the server. Check your internet connection.')
    }

    return Promise.reject(error)
  },
)

export default function (_app) {}
