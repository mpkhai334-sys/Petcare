import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { doctorsApi } from '@/api/masterData'
import { schedulesApi } from '@/api/schedules'
import { DoctorSchedulesPage } from '@/pages/DoctorSchedulesPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/masterData', () => ({
  doctorsApi: {
    list: vi.fn(),
  },
}))

vi.mock('@/api/schedules', () => ({
  schedulesApi: {
    listWeekly: vi.fn(),
    createWeekly: vi.fn(),
    updateWeekly: vi.fn(),
    deleteWeekly: vi.fn(),
    listOverrides: vi.fn(),
    createOverride: vi.fn(),
    reviewOverride: vi.fn(),
    deleteOverride: vi.fn(),
  },
}))

const sampleDoctors = {
  data: [{ id: 2, name: 'Dr. Andi Pratama', specialization: 'Bedah Hewan' }],
}

const sampleWeekly = {
  data: [
    {
      id: 11,
      doctor_id: 2,
      day_of_week: 1,
      day_label: 'Senin',
      start_time: '08:00',
      end_time: '12:00',
      slot_interval_minutes: 30,
      is_active: true,
    },
  ],
}

const sampleOverrides = {
  data: [
    {
      id: 21,
      doctor_id: 2,
      doctor: { id: 2, name: 'Dr. Andi Pratama', specialization: 'Bedah Hewan' },
      date: '2027-01-06',
      type: 'off',
      start_time: null,
      end_time: null,
      reason: 'Seminar Bedah Hewan',
      status: 'pending',
      review_notes: null,
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
}

describe('DoctorSchedulesPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    doctorsApi.list.mockResolvedValue(sampleDoctors)
    schedulesApi.listWeekly.mockResolvedValue(sampleWeekly)
    schedulesApi.listOverrides.mockResolvedValue(sampleOverrides)
  })

  it('shows read-only weekly schedule for doctor and allows submitting a leave request', async () => {
    const user = userEvent.setup()
    schedulesApi.createOverride.mockResolvedValue({ message: 'Pengajuan izin dikirim ke admin.' })

    render(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi Pratama', role: 'doctor' } }}>
        <DoctorSchedulesPage />
      </TestProviders>,
    )

    expect(await screen.findByText('08:00 – 12:00')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Tambah Shift/i })).not.toBeInTheDocument()

    // Switch to leave requests tab and submit a leave request
    await user.click(screen.getByRole('tab', { name: /Izin & Perubahan Jadwal/i }))
    expect(await screen.findByText('Seminar Bedah Hewan')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Setujui/i })).not.toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Ajukan Izin/i }))
    const dialog = await screen.findByRole('dialog')
    await user.type(within(dialog).getByLabelText('Tanggal'), '2027-01-12')
    await user.type(within(dialog).getByLabelText('Alasan'), 'Cuti keluarga')
    await user.click(within(dialog).getByRole('button', { name: /Kirim Pengajuan/i }))

    await waitFor(() => {
      expect(schedulesApi.createOverride).toHaveBeenCalledWith(
        expect.objectContaining({
          date: '2027-01-12',
          type: 'off',
          reason: 'Cuti keluarga',
        }),
      )
    })
  })

  it('allows admin to add weekly shift and approve pending doctor leave request', async () => {
    const user = userEvent.setup()
    schedulesApi.createWeekly.mockResolvedValue({ message: 'Shift ditambahkan.' })
    schedulesApi.reviewOverride.mockResolvedValue({ message: 'Pengajuan disetujui.' })

    render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin', role: 'admin' } }}>
        <DoctorSchedulesPage />
      </TestProviders>,
    )

    expect(await screen.findByText('08:00 – 12:00')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: /Tambah Shift/i }))
    const shiftDialog = await screen.findByRole('dialog')
    await user.selectOptions(within(shiftDialog).getByLabelText('Hari Praktik'), '2')
    await user.click(within(shiftDialog).getByRole('button', { name: /Simpan Shift/i }))

    await waitFor(() => {
      expect(schedulesApi.createWeekly).toHaveBeenCalledWith(
        2,
        expect.objectContaining({
          day_of_week: 2,
          start_time: '08:00',
          end_time: '12:00',
        }),
      )
    })

    // Switch to overrides tab and approve pending request
    await user.click(screen.getByRole('tab', { name: /Izin & Perubahan Jadwal/i }))
    await user.click(await screen.findByRole('button', { name: /Setujui/i }))
    const reviewDialog = await screen.findByRole('dialog')
    await user.type(within(reviewDialog).getByLabelText(/Catatan Admin/i), 'Oke disetujui')
    await user.click(within(reviewDialog).getByRole('button', { name: /Ya, Setujui/i }))

    await waitFor(() => {
      expect(schedulesApi.reviewOverride).toHaveBeenCalledWith(21, {
        status: 'approved',
        review_notes: 'Oke disetujui',
      })
    })
  })
})
