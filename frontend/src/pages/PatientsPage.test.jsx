import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { ownersApi, petsApi } from '@/api/masterData'
import { PatientsPage } from '@/pages/PatientsPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/masterData', () => ({
  ownersApi: {
    list: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
  },
  petsApi: {
    list: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
  },
}))

const sampleOwners = {
  data: [
    { id: 1, name: 'Rina Wijaya', phone: '081234567890', email: 'rina@example.com', pets_count: 2 },
  ],
  meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
}

const samplePets = {
  data: [
    {
      id: 10,
      owner_id: 1,
      name: 'Milo',
      species: 'cat',
      breed: 'Persian',
      gender: 'male',
      weight: 4.2,
      owner: { id: 1, name: 'Rina Wijaya' },
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
}

describe('PatientsPage (Owners & Pets CRUD)', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    ownersApi.list.mockResolvedValue(sampleOwners)
    petsApi.list.mockResolvedValue(samplePets)
  })

  it('lists owners, switches to pets tab, and submits new owner', async () => {
    const user = userEvent.setup()
    ownersApi.create.mockResolvedValue({ message: 'Data pemilik berhasil ditambahkan.' })

    render(
      <TestProviders>
        <PatientsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rina Wijaya')).toBeInTheDocument()

    // Switch to Pets tab
    await user.click(screen.getByRole('tab', { name: /Hewan Peliharaan/i }))
    expect(await screen.findByText('Milo')).toBeInTheDocument()

    // Open Create Owner modal & submit
    await user.click(screen.getByRole('button', { name: /Tambah Pemilik/i }))
    const dialog = screen.getByRole('dialog')
    await user.type(within(dialog).getByLabelText('Nama Lengkap'), 'Dedi Kurniawan')
    await user.type(within(dialog).getByLabelText('Nomor Telepon / WhatsApp'), '081399998888')
    await user.click(within(dialog).getByRole('button', { name: 'Tambah Pemilik' }))

    await waitFor(() => {
      expect(ownersApi.create).toHaveBeenCalledWith({
        name: 'Dedi Kurniawan',
        phone: '081399998888',
        email: null,
        address: null,
      })
    })
  })

  it('hides delete action for doctor role and allows admin delete', async () => {
    const { rerender } = render(
      <TestProviders authOverrides={{ user: { id: 2, name: 'Dr. Andi', role: 'doctor' } }}>
        <PatientsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rina Wijaya')).toBeInTheDocument()
    expect(screen.getAllByRole('button', { name: /Ubah/i })).toHaveLength(1)
    expect(document.querySelectorAll('svg.lucide-trash-2')).toHaveLength(0)

    rerender(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin', role: 'admin' } }}>
        <PatientsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rina Wijaya')).toBeInTheDocument()
    expect(document.querySelectorAll('svg.lucide-trash-2')).toHaveLength(1)
  })

  it('submits new pet with optional photo file and rejects invalid file types', async () => {
    const user = userEvent.setup({ applyAccept: false })
    petsApi.create.mockResolvedValue({ message: 'Data hewan berhasil ditambahkan.' })

    render(
      <TestProviders>
        <PatientsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Rina Wijaya')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Tambah Hewan/i }))
    const dialog = await screen.findByRole('dialog')

    await user.selectOptions(within(dialog).getByLabelText('Pemilik Hewan'), '1')
    await user.type(within(dialog).getByLabelText('Nama Hewan'), 'Neko')

    const fileInput = within(dialog).getByLabelText(/Foto Hewan/i)
    const invalidFile = new File(['%PDF'], 'doc.pdf', { type: 'application/pdf' })
    await user.upload(fileInput, invalidFile)
    expect(await within(dialog).findByRole('alert')).toHaveTextContent(/JPG, PNG, atau WebP/i)

    const validPhoto = new File(['img-bytes'], 'neko.png', { type: 'image/png' })
    await user.upload(fileInput, validPhoto)
    expect(within(dialog).queryByRole('alert')).not.toBeInTheDocument()

    await user.click(within(dialog).getByRole('button', { name: 'Tambah Hewan' }))

    await waitFor(() => {
      expect(petsApi.create).toHaveBeenCalledWith(
        expect.objectContaining({
          owner_id: 1,
          name: 'Neko',
          photo: validPhoto,
        }),
      )
    })
  })
})
