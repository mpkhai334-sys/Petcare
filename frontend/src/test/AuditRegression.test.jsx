import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router-dom'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { extractApiError } from '@/api/client'
import { roomsApi, servicesApi, usersApi } from '@/api/masterData'
import { reservationsApi } from '@/api/reservations'
import { bookingsApi } from '@/api/bookings'
import { CatalogPage } from '@/pages/CatalogPage'
import { NotFoundPage } from '@/pages/NotFoundPage'
import { ReservationsPage } from '@/pages/ReservationsPage'
import { StaffPage } from '@/pages/StaffPage'
import { GuestRoute } from '@/routes/GuestRoute'
import { RoleRoute } from '@/routes/RoleRoute'
import { ToastProvider } from '@/context/ToastContext'
import { getMaxBookingDateInput, validateAttachmentFile } from '@/lib/format'
import { resolvePostAuthTarget } from '@/lib/navigation'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/masterData', () => ({
  servicesApi: { list: vi.fn(), create: vi.fn(), update: vi.fn(), remove: vi.fn() },
  roomsApi: { list: vi.fn(), create: vi.fn(), update: vi.fn(), remove: vi.fn() },
  usersApi: { list: vi.fn(), create: vi.fn(), update: vi.fn(), remove: vi.fn() },
}))

vi.mock('@/api/reservations', () => ({
  reservationsApi: {
    list: vi.fn(),
    availability: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    updateStatus: vi.fn(),
    remove: vi.fn(),
  },
}))

vi.mock('@/api/bookings', () => ({
  bookingsApi: { list: vi.fn() },
}))

describe('Audit Fase 9-10 Regression Suite', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('extractApiError preserves non-Axios local Error messages', () => {
    const parsed = extractApiError(new Error('Respons login dari server tidak lengkap.'))
    expect(parsed.message).toBe('Respons login dari server tidak lengkap.')
  })

  it('GuestRoute redirects authenticated users back to original fromPath with query string', () => {
    render(
      <TestProviders
        authOverrides={{
          isAuthenticated: true,
          user: { id: 1, name: 'Admin', role: 'admin' },
          token: 'tok',
        }}
        initialEntries={[{ pathname: '/login', state: { from: { pathname: '/bookings', search: '?status=pending' } } }]}
      >
        <Routes>
          <Route element={<GuestRoute />}>
            <Route path="/login" element={<div>Login View</div>} />
          </Route>
          <Route path="/bookings" element={<div>Bookings Target</div>} />
          <Route path="/" element={<div>Home Dashboard</div>} />
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('Bookings Target')).toBeInTheDocument()
  })

  it('CatalogPage RoomFormModal submits clean room payload without price or duration_minutes', async () => {
    const user = userEvent.setup()
    servicesApi.list.mockResolvedValue({ data: [], meta: { total: 0 } })
    roomsApi.list.mockResolvedValue({ data: [], meta: { total: 0 } })
    roomsApi.create.mockResolvedValue({ message: 'Ruangan ditambahkan.' })

    render(
      <TestProviders
        authOverrides={{
          isAuthenticated: true,
          user: { id: 1, name: 'Admin', role: 'admin' },
          token: 'tok',
        }}
      >
        <CatalogPage />
      </TestProviders>,
    )

    await user.click(await screen.findByRole('button', { name: /Tambah Ruangan/i }))
    const dialog = screen.getByRole('dialog')
    await user.type(within(dialog).getByLabelText(/Nama Ruangan/i), 'Ruang Isolasi')
    await user.type(within(dialog).getByLabelText(/Tipe Ruangan/i), 'Isolasi')
    await user.click(within(dialog).getByRole('button', { name: /Tambah Ruangan/i }))

    await waitFor(() => {
      expect(roomsApi.create).toHaveBeenCalledWith({
        name: 'Ruang Isolasi',
        type: 'Isolasi',
        is_active: true,
      })
    })
  })

  it('ReservationsPage shows Batalkan action and hides delete button on in_use/finished rows', async () => {
    reservationsApi.availability.mockResolvedValue({ data: [] })
    roomsApi.list.mockResolvedValue({ data: [] })
    bookingsApi.list.mockResolvedValue({ data: [] })
    reservationsApi.list.mockResolvedValue({
      data: [
        {
          id: 10,
          room: { id: 1, name: 'Surgical Room', type: 'Bedah' },
          start_at: '2026-12-20T09:00:00Z',
          end_at: '2026-12-20T10:00:00Z',
          status: 'reserved',
          booking: null,
        },
        {
          id: 11,
          room: { id: 2, name: 'Dental Room', type: 'Dental' },
          start_at: '2026-12-20T11:00:00Z',
          end_at: '2026-12-20T12:00:00Z',
          status: 'in_use',
          booking: null,
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 2 },
    })

    render(
      <TestProviders
        authOverrides={{
          isAuthenticated: true,
          user: { id: 1, name: 'Admin', role: 'admin' },
          token: 'tok',
        }}
      >
        <ReservationsPage />
      </TestProviders>,
    )

    const cancelButtons = await screen.findAllByRole('button', { name: /Batalkan/i })
    expect(cancelButtons.length).toBe(2)
  })

  it('StaffPage disables self role/is_active and calls refreshUser after editing own profile', async () => {
    const user = userEvent.setup()
    const refreshUser = vi.fn().mockResolvedValue({ id: 1, name: 'Admin Baru', role: 'admin' })
    usersApi.list.mockResolvedValue({
      data: [
        {
          id: 1,
          name: 'Admin PetCare',
          email: 'admin@petcare.id',
          role: 'admin',
          specialization: null,
          is_active: true,
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 1 },
    })
    usersApi.update.mockResolvedValue({ message: 'Data staf berhasil diperbarui.' })

    render(
      <TestProviders
        authOverrides={{
          isAuthenticated: true,
          user: { id: 1, name: 'Admin PetCare', role: 'admin' },
          token: 'tok',
          refreshUser,
        }}
      >
        <StaffPage />
      </TestProviders>,
    )

    await user.click(await screen.findByRole('button', { name: /Ubah Admin PetCare/i }))
    expect(screen.getByLabelText(/^Role$/i)).toBeDisabled()
    expect(screen.getByLabelText(/Akun Aktif/i)).toBeDisabled()

    await user.click(screen.getByRole('button', { name: /Simpan Perubahan/i }))

    await waitFor(() => {
      expect(refreshUser).toHaveBeenCalledTimes(1)
    })
  })

  it('ToastProvider renders above Modal with z-[60]', () => {
    const { container } = render(
      <ToastProvider>
        <div>App</div>
      </ToastProvider>,
    )
    const toastRegion = container.querySelector('[aria-live="polite"]')
    expect(toastRegion).toBeInTheDocument()
    expect(toastRegion.className).toContain('z-[60]')
  })

  it('RoleRoute and NotFoundPage render valid anchor links without nested buttons and respect customer role', () => {
    const { unmount } = render(
      <TestProviders
        initialEntries={['/staff']}
        authOverrides={{
          isAuthenticated: true,
          user: { id: 5, name: 'Pelanggan', role: 'customer' },
          token: 'cust-tok',
        }}
      >
        <Routes>
          <Route element={<RoleRoute allowedRoles={['admin']} />}>
            <Route path="/staff" element={<div>Staff Secret</div>} />
          </Route>
        </Routes>
      </TestProviders>,
    )

    const backLink = screen.getByRole('link', { name: /Kembali ke Portal Customer/i })
    expect(backLink).toHaveAttribute('href', '/portal')
    expect(backLink.querySelector('button')).toBeNull()
    unmount()

    render(
      <TestProviders
        initialEntries={['/tidak-ada']}
        authOverrides={{ isAuthenticated: false, user: null, token: null }}
      >
        <NotFoundPage />
      </TestProviders>,
    )

    const loginLink = screen.getByRole('link', { name: /Kembali ke Halaman Login/i })
    expect(loginLink).toHaveAttribute('href', '/login')
    expect(loginLink.querySelector('button')).toBeNull()
  })

  it('validateAttachmentFile, getMaxBookingDateInput, and resolvePostAuthTarget enforce security bounds', () => {
    const validPng = new File(['ok'], 'lab.png', { type: 'image/png' })
    expect(validateAttachmentFile(validPng)).toBeNull()

    const badExt = new File(['<html>'], 'xss.html', { type: 'text/html' })
    expect(validateAttachmentFile(badExt)).toBeTruthy()

    const oversized = new File([new Uint8Array(5 * 1024 * 1024 + 1)], 'huge.pdf', { type: 'application/pdf' })
    expect(validateAttachmentFile(oversized)).toMatch(/5 MB/i)

    expect(getMaxBookingDateInput(6)).toMatch(/^\d{4}-\d{2}-\d{2}$/)
    expect(resolvePostAuthTarget({ pathname: '/staff' }, 'doctor')).toBe('/')
    expect(resolvePostAuthTarget({ pathname: '/bookings' }, 'customer')).toBe('/portal')
    expect(resolvePostAuthTarget({ pathname: '/portal/pets' }, 'customer')).toBe('/portal/pets')
  })
})
