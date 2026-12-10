import { render, screen } from '@testing-library/react'
import { Route, Routes } from 'react-router-dom'
import { describe, expect, it } from 'vitest'
import { resolvePostAuthTarget } from '@/lib/navigation'
import { GuestRoute } from '@/routes/GuestRoute'
import { ProtectedRoute } from '@/routes/ProtectedRoute'
import { RoleRoute } from '@/routes/RoleRoute'
import { TestProviders } from '@/test/TestProviders'

describe('Route Guards (Auth & RBAC)', () => {
  it('shows loader while bootstrapping session', () => {
    render(
      <TestProviders authOverrides={{ user: null, token: null, isAuthenticated: false, isBootstrapping: true }}>
        <Routes>
          <Route element={<ProtectedRoute />}>
            <Route path="/" element={<div>Dashboard Content</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText(/Memuat sesi PetCare/i)).toBeInTheDocument()
  })

  it('redirects unauthenticated visitors to /login', () => {
    render(
      <TestProviders
        initialEntries={['/bookings']}
        authOverrides={{ user: null, token: null, isAuthenticated: false, isBootstrapping: false }}
      >
        <Routes>
          <Route path="/login" element={<div>Login Screen</div>} />
          <Route element={<ProtectedRoute />}>
            <Route path="/bookings" element={<div>Bookings Screen</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('Login Screen')).toBeInTheDocument()
  })

  it('redirects already authenticated users away from GuestRoute', () => {
    render(
      <TestProviders initialEntries={['/login']}>
        <Routes>
          <Route path="/" element={<div>Home Dashboard</div>} />
          <Route element={<GuestRoute />}>
            <Route path="/login" element={<div>Login Screen</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('Home Dashboard')).toBeInTheDocument()
  })

  it('blocks doctor role on admin-only RoleRoute and allows admin', () => {
    const { rerender } = render(
      <TestProviders
        initialEntries={['/staff']}
        authOverrides={{ user: { id: 2, name: 'Dr. Andi', role: 'doctor' } }}
      >
        <Routes>
          <Route element={<RoleRoute allowedRoles={['admin']} />}>
            <Route path="/staff" element={<div>Staff Management</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('403 — Akses Ditolak')).toBeInTheDocument()

    rerender(
      <TestProviders
        initialEntries={['/staff']}
        authOverrides={{ user: { id: 1, name: 'Admin', role: 'admin' } }}
      >
        <Routes>
          <Route element={<RoleRoute allowedRoles={['admin']} />}>
            <Route path="/staff" element={<div>Staff Management</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('Staff Management')).toBeInTheDocument()
  })

  it('resolves role-safe post-auth redirect targets without 403 or open redirect', () => {
    expect(resolvePostAuthTarget({ pathname: '/portal/chat', search: '?id=5' }, 'customer')).toBe(
      '/portal/chat?id=5',
    )
    expect(resolvePostAuthTarget({ pathname: '/portal/chat' }, 'admin')).toBe('/')
    expect(resolvePostAuthTarget({ pathname: '/portal/chat' }, 'doctor')).toBe('/')
    expect(resolvePostAuthTarget({ pathname: '/staff' }, 'doctor')).toBe('/')
    expect(resolvePostAuthTarget({ pathname: '/bookings', search: '?status=pending' }, 'doctor')).toBe(
      '/bookings?status=pending',
    )
    expect(resolvePostAuthTarget({ pathname: '/bookings' }, 'customer')).toBe('/portal')
    expect(resolvePostAuthTarget({ pathname: '/portal-evil' }, 'customer')).toBe('/portal')
    expect(resolvePostAuthTarget({ pathname: '//evil.com' }, 'admin')).toBe('/')
    expect(resolvePostAuthTarget({ pathname: '/register' }, 'customer')).toBe('/portal')
  })
})
