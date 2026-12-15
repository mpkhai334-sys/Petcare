import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { bookingsApi } from '@/api/bookings'
import { openProtectedFile } from '@/api/client'
import { medicalRecordsApi } from '@/api/medicalRecords'
import { MedicalRecordsPage } from '@/pages/MedicalRecordsPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/client', async () => {
  const actual = await vi.importActual('@/api/client')
  return {
    ...actual,
    openProtectedFile: vi.fn(),
  }
})

vi.mock('@/api/medicalRecords', () => ({
  medicalRecordsApi: {
    list: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
  },
}))

vi.mock('@/api/bookings', () => ({
  bookingsApi: {
    list: vi.fn(),
  },
}))

const sampleRecords = {
  data: [
    {
      id: 10,
      booking_id: 50,
      doctor_id: 2,
      diagnosis: 'Dermatitis alergi ringan',
      treatment: 'Pemberian salep topikal dan mandi antiseptik',
      prescription: 'Chlorhexidine shampoo 2x seminggu',
      weight_at_visit: 4.2,
      follow_up_date: '2026-12-28',
      created_at: '2026-12-10T09:00:00Z',
      attachments: ['/api/v1/medical-records/10/attachments/0'],
      pet: { id: 1, name: 'Milo' },
      booking: { id: 50, code: 'BK-20261210-001' },
      doctor: { id: 2, name: 'Dr. Andi' },
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
}

describe('MedicalRecordsPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    medicalRecordsApi.list.mockResolvedValue(sampleRecords)
    bookingsApi.list.mockResolvedValue({
      data: [
        {
          id: 77,
          code: 'BK-20261214-001',
          status: 'in_progress',
          medical_record: null,
          pet: { id: 3, name: 'Oreo' },
          service: { id: 1, name: 'Konsultasi Umum' },
        },
      ],
    })
  })

  it('enforces read-only mode for admin and opens protected attachment in detail modal', async () => {
    const user = userEvent.setup()
    openProtectedFile.mockResolvedValue(undefined)

    render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin PetCare', role: 'admin' } }}>
        <MedicalRecordsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Dermatitis alergi ringan')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Catat Rekam Medis/i })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Ubah rekam medis/i })).not.toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Detail/i }))
    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).getByText('Chlorhexidine shampoo 2x seminggu')).toBeInTheDocument()

    await user.click(within(dialog).getByRole('button', { name: /Lampiran Medis #1/i }))
    await waitFor(() => {
      expect(openProtectedFile).toHaveBeenCalledWith('/api/v1/medical-records/10/attachments/0')
    })
  })

  it('allows doctor to create a new medical record for an eligible booking', async () => {
    const user = userEvent.setup()
    medicalRecordsApi.create.mockResolvedValue({ message: 'Rekam medis disimpan.' })

    render(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi', role: 'doctor' } }}>
        <MedicalRecordsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Dermatitis alergi ringan')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Catat Rekam Medis/i }))
    const dialog = await screen.findByRole('dialog')

    await user.selectOptions(within(dialog).getByLabelText(/Booking Pemeriksaan/i), '77')
    await user.type(within(dialog).getByLabelText('Diagnosis Klinis'), 'Otitis eksterna ringan')
    await user.type(within(dialog).getByLabelText('Tindakan Medis'), 'Pembersihan telinga dan tetes antibiotik')
    await user.click(within(dialog).getByRole('button', { name: 'Simpan Rekam Medis' }))

    await waitFor(() => {
      expect(medicalRecordsApi.create).toHaveBeenCalledWith(
        expect.objectContaining({
          booking_id: 77,
          diagnosis: 'Otitis eksterna ringan',
          treatment: 'Pembersihan telinga dan tetes antibiotik',
          complete_booking: true,
        }),
        false,
      )
    })
  })
})
