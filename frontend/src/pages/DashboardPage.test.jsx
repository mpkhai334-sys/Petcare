import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { dashboardApi } from '@/api/dashboard'
import { doctorsApi } from '@/api/masterData'
import { DashboardPage } from '@/pages/DashboardPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('recharts', async () => {
  const actual = await vi.importActual('recharts')
  return {
    ...actual,
    ResponsiveContainer: ({ children }) => <div style={{ width: 600, height: 300 }}>{children}</div>,
  }
})

vi.mock('@/api/dashboard', () => ({
  dashboardApi: {
    getSummary: vi.fn(),
    getTopTreatments: vi.fn(),
    getSchedule: vi.fn(),
    getVisitsTrend: vi.fn(),
    getSpeciesDistribution: vi.fn(),
  },
}))

vi.mock('@/api/masterData', () => ({
  doctorsApi: {
    list: vi.fn(),
  },
}))

const sampleSummary = {
  bookings: { today: 5, current_month: 42, month_over_month_growth: 12 },
  totals: { total_pets: 18, total_owners: 11, active_doctors: 3 },
  operations: { active_room_reservations: 2, medical_records_period: 15, upcoming_follow_ups: 4 },
  revenue: { period_completed: 2500000, today_completed: 450000 },
}

const sampleTrend = {
  items: [
    { label: 'Nov 2026', total: 20, completed: 18 },
    { label: 'Des 2026', total: 24, completed: 21 },
  ],
}

const sampleSpecies = {
  total_pets: 18,
  items: [
    { species: 'cat', count: 12, percentage: 66.7 },
    { species: 'dog', count: 6, percentage: 33.3 },
  ],
}

const sampleTopTreatments = {
  items: [
    { service_id: 1, name: 'Vaksinasi Rabies', bookings_count: 14, estimated_revenue: 2100000, percentage: 70 },
  ],
}

const sampleSchedule = {
  staff_schedules: [
    {
      doctor: { id: 2, name: 'Dr. Andi', specialization: 'Penyakit Dalam' },
      total_bookings: 1,
      bookings: [
        {
          id: 101,
          start_time: '09:00:00',
          status: 'confirmed',
          pet: { name: 'Milo' },
          service: { name: 'Vaksinasi Rabies' },
        },
      ],
    },
  ],
  room_reservations: [
    {
      id: 11,
      status: 'confirmed',
      start_at: '2026-12-14T10:00:00Z',
      end_at: '2026-12-14T11:30:00Z',
      room: { name: 'Ruang Pemeriksaan 1' },
    },
  ],
}

describe('DashboardPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    doctorsApi.list.mockResolvedValue({
      data: [
        { id: 2, name: 'Dr. Andi' },
        { id: 3, name: 'Dr. Sinta' },
      ],
    })
    dashboardApi.getSummary.mockResolvedValue(sampleSummary)
    dashboardApi.getVisitsTrend.mockResolvedValue(sampleTrend)
    dashboardApi.getSpeciesDistribution.mockResolvedValue(sampleSpecies)
    dashboardApi.getTopTreatments.mockResolvedValue(sampleTopTreatments)
    dashboardApi.getSchedule.mockResolvedValue(sampleSchedule)
  })

  it('renders admin KPIs, treatments, schedule, switches trend period, and filters by doctor', async () => {
    const user = userEvent.setup()

    render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin PetCare', role: 'admin' } }}>
        <DashboardPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Dashboard Klinik')).toBeInTheDocument()
    expect(screen.getByText('Seluruh Klinik')).toBeInTheDocument()
    expect(await screen.findByText('18')).toBeInTheDocument()
    expect(await screen.findByText('Vaksinasi Rabies')).toBeInTheDocument()
    expect(await screen.findByText('Ruang Pemeriksaan 1')).toBeInTheDocument()

    const doctorFilter = await screen.findByLabelText('Filter dokter dashboard')
    expect(doctorFilter).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: 'Harian' }))
    await waitFor(() => {
      expect(dashboardApi.getVisitsTrend).toHaveBeenCalledWith(
        expect.objectContaining({ period: 'daily' }),
      )
    })

    await user.selectOptions(doctorFilter, '2')
    await waitFor(() => {
      expect(dashboardApi.getSummary).toHaveBeenCalledWith(
        expect.objectContaining({ doctor_id: 2 }),
      )
    })
    expect(await screen.findByText('Filter Per Dokter')).toBeInTheDocument()
  })

  it('renders doctor-scoped view without admin doctor filter dropdown', async () => {
    render(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi', role: 'doctor' } }}>
        <DashboardPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Dashboard Dokter')).toBeInTheDocument()
    expect(screen.getByText('Jadwal Pribadi')).toBeInTheDocument()
    expect(screen.queryByLabelText('Filter dokter dashboard')).not.toBeInTheDocument()
    expect(doctorsApi.list).not.toHaveBeenCalled()
  })
})
