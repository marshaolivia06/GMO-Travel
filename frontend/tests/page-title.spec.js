import { describe, expect, it } from 'vitest'
import { buildDocumentTitle, resolvePageTitle } from '@/utils/pageTitle'

describe('page title', () => {
  it('it_uses_the_explicit_meta_title_when_present', () => {
    expect(resolvePageTitle({ name: '/admin-roles', meta: { title: 'Roles' } })).toBe('Roles')
  })

  it('it_humanizes_the_route_name_when_no_meta_title_is_set', () => {
    expect(resolvePageTitle({ name: '/login', meta: {} })).toBe('Login')
    expect(resolvePageTitle({ name: '/admin-roles', meta: {} })).toBe('Admin Roles')
  })

  it('it_falls_back_to_dashboard_on_the_root_route', () => {
    expect(resolvePageTitle({ name: 'root', meta: {} })).toBe('Dashboard')
    expect(resolvePageTitle(undefined)).toBe('Dashboard')
  })

  it('it_appends_the_application_name_to_the_document_title', () => {
    expect(buildDocumentTitle({ name: '/login', meta: {} })).toBe('Login - ad-laravel')
  })
})
