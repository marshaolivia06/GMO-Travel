import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import http from '@/services/http'
import { useAuthStore } from '@/modules/identity/stores/authStore'

vi.mock('@/services/http', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
  },
  ensureCsrfCookie: vi.fn(() => Promise.resolve()),
}))

const user = {
  id: 1,
  name: 'Jane Example',
  username: 'jdoe',
  email: 'jdoe@example.com',
  auth_source: 'ldap',
  status: 'active',
  roles: ['member'],
  permissions: ['roles.view'],
}

const validationError = fields => ({
  response: { status: 422, data: { message: 'The given data was invalid.', errors: fields } },
})

describe('auth store', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.spyOn(Storage.prototype, 'setItem')
  })

  it('keeps the signed-in user in state and never touches web storage', async () => {
    http.post.mockResolvedValue({ data: { data: { user } } })

    const store = useAuthStore()
    const signedIn = await store.signIn({ identifier: user.email, password: 'Str0ng-Passw0rd!' })

    expect(signedIn).toBe(true)
    expect(store.isAuthenticated).toBe(true)
    expect(store.permissions).toEqual(['roles.view'])
    expect(Storage.prototype.setItem).not.toHaveBeenCalled()
  })

  it('surfaces field errors from a rejected sign-in', async () => {
    http.post.mockRejectedValue(validationError({ identifier: ['These credentials do not match our records.'] }))

    const store = useAuthStore()

    expect(await store.signIn({ identifier: 'jdoe', password: 'wrong' })).toBe(false)
    expect(store.validationErrors.identifier).toHaveLength(1)
    expect(store.error).toBeNull()
  })

  it('shows the server message when the account may not sign in', async () => {
    http.post.mockRejectedValue({ response: { status: 403, data: { message: 'This account is deactivated.' } } })

    const store = useAuthStore()

    expect(await store.signIn({ identifier: 'jdoe', password: 'secret' })).toBe(false)
    expect(store.error).toBe('This account is deactivated.')
  })

  it('clears the user even when the logout request fails', async () => {
    http.post.mockResolvedValueOnce({ data: { data: { user } } }).mockRejectedValueOnce(new Error('offline'))

    const store = useAuthStore()

    await store.signIn({ identifier: 'jdoe', password: 'secret' })
    await store.signOut().catch(() => {})

    expect(store.user).toBeNull()
  })

  it('resolves an anonymous session once and remembers the outcome', async () => {
    http.get.mockRejectedValue({ response: { status: 401 } })

    const store = useAuthStore()

    await store.resolveSession()
    await store.resolveSession()

    expect(http.get).toHaveBeenCalledTimes(1)
    expect(store.isAuthenticated).toBe(false)
  })
})
