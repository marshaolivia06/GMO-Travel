import http, { ensureCsrfCookie } from '@/services/http'

export const fetchRoles = async () => {
  const { data } = await http.get('/admin/roles')

  return { roles: data.data.roles, catalogue: data.data.catalogue }
}

export const createRole = async ({ name, permissions }) => {
  await ensureCsrfCookie()

  const { data } = await http.post('/admin/roles', { name, permissions })

  return data.data.role
}

export const updateRole = async ({ id, name, permissions }) => {
  await ensureCsrfCookie()

  const { data } = await http.put(`/admin/roles/${id}`, { name, permissions })

  return data.data.role
}

export const deleteRole = async id => {
  await ensureCsrfCookie()

  const { data } = await http.delete(`/admin/roles/${id}`)

  return data.message
}
