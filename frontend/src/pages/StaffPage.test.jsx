import { render, screen, waitFor } from '@testing-library/react'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { usersApi } from '@/api/masterData'
import { StaffPage } from '@/pages/StaffPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/masterData', () => ({
  usersApi: {
    list: vi.fn(),
    create: vi.fn(),
    update: vi.fn(),
    remove: vi.fn(),
  },
}))

const sampleStaffResponse = {
  data: [
    {
      id: 1,
      name: 'Admin PetCare',
      email: 'admin@petcare.id',
      role: 'admin',
      specialization: null,
      is_active: true,
    },
    {
      id: 2,
      name: 'Dr. Andi Pratama',
      email: 'andi@petcare.id',
      role: 'doctor',
      specialization: 'Bedah Hewan',
      is_active: true,
    },
    {
      id: 3,
      name: 'Demo Admin',
      email: 'demo_admin@demo.id',
      role: 'admin',
      specialization: null,
      is_active: true,
      is_demo: true,
    },
  ],
  meta: { current_page: 1, last_page: 1, total: 3, from: 1, to: 3 },
}

describe('StaffPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    usersApi.list.mockResolvedValue(sampleStaffResponse)
  })

  it('hides create, edit, and delete staff actions for demo admin accounts', async () => {
    render(
      <TestProviders
        authOverrides={{
          user: {
            id: 3,
            name: 'Demo Admin',
            email: 'demo_admin@demo.id',
            role: 'admin',
            is_active: true,
            is_demo: true,
          },
          isAdmin: true,
          isDoctor: false,
          isCustomer: false,
        }}
      >
        <StaffPage />
      </TestProviders>,
    )

    await waitFor(() => expect(screen.getByText('Admin PetCare')).toBeInTheDocument())
    expect(screen.getByRole('status')).toHaveTextContent('Mode Akun Demo')
    expect(screen.queryByRole('button', { name: /Tambah Staf/i })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Hapus staf/i })).not.toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Ubah Admin PetCare/i })).not.toBeInTheDocument()
    expect(screen.getAllByText('Hanya baca (Demo)')).toHaveLength(3)
  })

  it('shows staff management actions for regular non-demo admin accounts', async () => {
    render(
      <TestProviders
        authOverrides={{
          user: {
            id: 1,
            name: 'Admin PetCare',
            email: 'admin@petcare.id',
            role: 'admin',
            is_active: true,
            is_demo: false,
          },
          isAdmin: true,
          isDoctor: false,
          isCustomer: false,
        }}
      >
        <StaffPage />
      </TestProviders>,
    )

    await waitFor(() => expect(screen.getByText('Dr. Andi Pratama')).toBeInTheDocument())
    expect(screen.getByRole('button', { name: /Tambah Staf/i })).toBeInTheDocument()
    expect(screen.getByRole('button', { name: /Hapus staf Dr\. Andi Pratama/i })).toBeInTheDocument()
    expect(screen.queryByRole('button', { name: /Hapus staf Admin PetCare/i })).not.toBeInTheDocument()
  })
})
