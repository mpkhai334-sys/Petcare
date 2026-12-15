import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { petsApi } from '@/api/masterData'
import { vaccinationsApi } from '@/api/vaccinations'
import { VaccinationsPage } from '@/pages/VaccinationsPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/vaccinations', () => ({
  vaccinationsApi: {
    list: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
  },
}))

vi.mock('@/api/masterData', () => ({
  petsApi: {
    list: vi.fn(),
  },
}))

const sampleVaccinations = {
  data: [
    {
      id: 10,
      pet_id: 1,
      doctor_id: 2,
      vaccine_name: 'Rabies',
      administered_at: '2026-12-01',
      next_due_date: '2027-12-01',
      batch_number: 'VAC-2026-001',
      notes: 'Tidak ada reaksi alergi.',
      created_at: '2026-12-01T09:00:00Z',
      pet: { id: 1, name: 'Milo', owner: { name: 'Rina Wijaya' } },
      doctor: { id: 2, name: 'Dr. Andi Pratama' },
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
}

describe('VaccinationsPage (Buku Vaksin Digital)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    vaccinationsApi.list.mockResolvedValue(sampleVaccinations)
    petsApi.list.mockResolvedValue({
      data: [{ id: 1, name: 'Milo', owner: { name: 'Rina Wijaya' } }],
    })
  })

  it('hides create action for admin, shows detail modal, and deletes record via confirm dialog', async () => {
    const user = userEvent.setup()
    vaccinationsApi.remove.mockResolvedValue({ message: 'Catatan vaksinasi berhasil dihapus.' })

    render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin PetCare', role: 'admin' } }}>
        <VaccinationsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rabies')).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Catat Vaksinasi/i })).not.toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Detail/i }))
    const detailDialog = await screen.findByRole('dialog')
    expect(within(detailDialog).getByText('VAC-2026-001')).toBeInTheDocument()
    await user.keyboard('{Escape}')

    await user.click(screen.getByRole('button', { name: /Hapus vaksin Rabies/i }))
    const confirmDialog = await screen.findByRole('dialog')
    await user.click(within(confirmDialog).getByRole('button', { name: 'Ya, Hapus' }))

    await waitFor(() => {
      expect(vaccinationsApi.remove).toHaveBeenCalledWith(10)
    })
  })

  it('allows doctor to record a new vaccination entry', async () => {
    const user = userEvent.setup()
    vaccinationsApi.create.mockResolvedValue({ message: 'Catatan vaksinasi berhasil disimpan.' })

    render(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi Pratama', role: 'doctor' } }}>
        <VaccinationsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rabies')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Catat Vaksinasi/i }))
    const dialog = await screen.findByRole('dialog')

    await user.selectOptions(within(dialog).getByLabelText('Pasien Hewan'), '1')
    await user.type(within(dialog).getByLabelText('Nama Vaksin'), 'Tricat (FVRCP)')
    await user.type(within(dialog).getByLabelText('Nomor Batch Vaksin (Opsional)'), 'BATCH-TRICAT-99')
    await user.click(within(dialog).getByRole('button', { name: 'Simpan Vaksinasi' }))

    await waitFor(() => {
      expect(vaccinationsApi.create).toHaveBeenCalledWith(
        expect.objectContaining({
          pet_id: 1,
          vaccine_name: 'Tricat (FVRCP)',
          batch_number: 'BATCH-TRICAT-99',
        }),
      )
    })
  })
})
