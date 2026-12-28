import { vi } from 'vitest'

export function createMockAuthValue(overrides = {}) {
  const user =
    overrides.user === undefined
      ? {
          id: 1,
          name: 'Admin Klinik',
          email: 'admin@petcare.id',
          role: 'admin',
          is_active: true,
          is_email_verified: true,
        }
      : overrides.user

  const role = user?.role

  return {
    user,
    token: overrides.token === undefined ? (user ? 'test-token' : null) : overrides.token,
    isAuthenticated:
      overrides.isAuthenticated === undefined ? Boolean(user) : overrides.isAuthenticated,
    isBootstrapping: overrides.isBootstrapping ?? false,
    isAdmin: role === 'admin',
    isDoctor: role === 'doctor',
    isCustomer: role === 'customer',
    isOwner: role === 'customer',
    hasRole:
      overrides.hasRole ||
      ((allowedRoles) => {
        if (!role) return false
        if (!allowedRoles || allowedRoles.length === 0) return true
        return allowedRoles.includes(role)
      }),
    login: overrides.login || vi.fn(),
    register: overrides.register || vi.fn(),
    logout: overrides.logout || vi.fn(),
    refreshUser: overrides.refreshUser || vi.fn(),
  }
}
