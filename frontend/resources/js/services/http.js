import axios, { create } from 'axios'

export const API_BASE = '/api/v1'

const http = create({
  baseURL: API_BASE,
  withCredentials: true,
  withXSRFToken: true,
  headers: { Accept: 'application/json' },
})

export const ensureCsrfCookie = () => axios.get('/sanctum/csrf-cookie', { withCredentials: true })

export default http
