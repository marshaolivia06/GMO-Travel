import http, { ensureCsrfCookie } from '@/services/http'

export const login = async ({ identifier, password }) => {
  await ensureCsrfCookie()

  const { data } = await http.post('/auth/login', { identifier, password })

  return data.data.user
}

export const logout = async () => {
  await http.post('/auth/logout')
}

export const fetchCurrentUser = async () => {
  const { data } = await http.get('/auth/me')

  return data.data.user
}
