import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import http from '@/services/http'
import { useRoleStore } from '@/modules/identity/stores/roleStore'

vi.mock('@/services/http', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
  },
  ensureCsrfCookie: vi.fn(() => Promise.resolve()),
}))

const catalogue = [
  {
    key: 'registration-queue',
    label: 'Registration queue',
    route: '/admin/registrations',
    permissions: [
      { name: 'registrations.view', label: 'See the queue' },
      { name: 'registrations.decide', label: 'Approve or reject a registration' },
    ],
  },
]

const roles = [{ id: 1, name: 'admin', users_count: 1, permissions: ['registrations.view'] }]

const listing = { data: { data: { roles, catalogue } } }

describe('role store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('it_loads_the_roles_beside_the_permission_catalogue', async () => {
    http.get.mockResolvedValue(listing)

    const store = useRoleStore()

    await store.load()

    expect(store.roles).toHaveLength(1)
    expect(store.catalogue[0].permissions).toHaveLength(2)
    expect(store.isEmpty).toBe(false)
  })

  it('it_posts_a_new_role_and_reloads_the_list', async () => {
    http.post.mockResolvedValue({ data: { data: { role: { id: 2, name: 'approver', users_count: 0, permissions: ['registrations.view'] } } } })
    http.get.mockResolvedValue(listing)

    const store = useRoleStore()
    const saved = await store.save({ id: null, name: 'approver', permissions: ['registrations.view'] })

    expect(http.post).toHaveBeenCalledWith('/admin/roles', { name: 'approver', permissions: ['registrations.view'] })
    expect(http.get).toHaveBeenCalledTimes(1)
    expect(saved.name).toBe('approver')
  })

  it('it_puts_an_existing_role_instead_of_creating_another', async () => {
    http.put.mockResolvedValue({ data: { data: { role: roles[0] } } })
    http.get.mockResolvedValue(listing)

    const store = useRoleStore()

    await store.save({ id: 1, name: 'admin', permissions: [] })

    expect(http.put).toHaveBeenCalledWith('/admin/roles/1', { name: 'admin', permissions: [] })
    expect(http.post).not.toHaveBeenCalled()
  })

  it('it_surfaces_the_name_already_taken_as_a_field_error', async () => {
    http.post.mockRejectedValue({ response: { status: 422, data: { message: 'invalid', errors: { name: ['The name has already been taken.'] } } } })

    const store = useRoleStore()
    const saved = await store.save({ id: null, name: 'admin', permissions: [] })

    expect(saved).toBeNull()
    expect(store.validationErrors.name[0]).toBe('The name has already been taken.')
    expect(store.error).toBeNull()
  })

  it('it_keeps_the_refusal_when_a_role_is_still_held', async () => {
    http.delete.mockRejectedValue({ response: { status: 409, data: { message: '1 account(s) still hold this role.' } } })

    const store = useRoleStore()
    const message = await store.remove(1)

    expect(message).toBeNull()
    expect(store.error).toBe('1 account(s) still hold this role.')
    expect(store.saving).toBe(false)
  })
})
