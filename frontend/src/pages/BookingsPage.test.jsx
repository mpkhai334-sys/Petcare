import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { bookingsApi } from '@/api/bookings'
import { doctorsApi, petsApi, servicesApi } from '@/api/masterData'
import { schedulesApi } from '@/api/schedules'
import { BookingsPage } from '@/pages/BookingsPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/bookings', () => ({
  bookingsApi: {
    list: vi.fn(),
    create: vi.fn(),
    updateStatus: vi.fn(),
    cancel: vi.fn(),
  },
}))

vi.mock('@/api/masterData', () => ({
  petsApi: { list: vi.fn() },
  servicesApi: { list: vi.fn() },
  doctorsApi: { list: vi.fn() },
}))

vi.mock('@/api/schedules', () => ({
  schedulesApi: {
    getAvailableSlots: vi.fn(),
  },
}))

const sampleBookings = {
  data: [
    {
      id: 1,
      code: 'BK-20261207-001',
      booking_date: '2026-12-07',
      start_time: '09:00:00',
      end_time: '09:30:00',
      status: 'pending',
      pet: { name: 'Milo' },
      owner: { name: 'Rina' },
      service: { name: 'Pemeriksaan Umum', price: 100000 },
      doctor: { name: 'Dr. Andi' },
    },
    {
      id: 2,
      code: 'BK-20261207-002',
      booking_date: '2026-12-07',
      start_time: '10:00:00',
      end_time: '10:30:00',
      status: 'in_progress',
      pet: { name: 'Oreo' },
      owner: { name: 'Budi' },
      service: { name: 'Vaksinasi', price: 150000 },
      doctor: { name: 'Dr. Andi' },
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 2, from: 1, to: 2 },
}

describe('BookingsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    bookingsApi.list.mockResolvedValue(sampleBookings)
    petsApi.list.mockResolvedValue({ data: [{ id: 1, name: 'Milo', owner: { name: 'Rina' } }] })
    servicesApi.list.mockResolvedValue({
      data: [{ id: 1, name: 'Pemeriksaan Umum', duration_minutes: 30, price: 100000, is_active: true }],
    })
    doctorsApi.list.mockResolvedValue({ data: [{ id: 2, name: 'Dr. Andi' }] })
    schedulesApi.getAvailableSlots.mockResolvedValue({
      data: {
        day_label: 'Senin',
        source: 'weekly',
        windows: [{ start_time: '08:00', end_time: '17:00' }],
        slots: [{ start_time: '09:00', end_time: '09:30', available: true, reason: 'available' }],
        weekly_summary: [],
      },
    })
  })

  it('transitions booking status and enforces doctor-only Selesai button', async () => {
    const user = userEvent.setup()
    bookingsApi.updateStatus.mockResolvedValue({ message: 'Status diperbarui.' })

    const { rerender } = render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin', role: 'admin' } }}>
        <BookingsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('BK-20261207-001')).toBeInTheDocument()
    // Admin sees Konfirmasi, does NOT see Selesai on in_progress booking
    expect(screen.getByRole('button', { name: /Konfirmasi/i })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Selesai/i })).not.toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Konfirmasi/i }))
    await waitFor(() => {
      expect(bookingsApi.updateStatus).toHaveBeenCalledWith(1, 'confirmed')
    })

    // Doctor sees Selesai button & read-only locked doctor field in modal
    rerender(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi', role: 'doctor' } }}>
        <BookingsPage />
      </TestProviders>,
    )

    expect(await screen.findByRole('button', { name: /Selesai/i })).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Buat Booking/i }))
    expect(await screen.findByText('Dr. Andi', { selector: 'div' })).toBeInTheDocument()
  })
})
