import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { portalApi } from '@/api/portal'
import { PortalBookingsPage } from '@/pages/portal/PortalBookingsPage'
import { PortalChatPage } from '@/pages/portal/PortalChatPage'
import { PortalPetsPage } from '@/pages/portal/PortalPetsPage'
import { PortalVaccinationsPage } from '@/pages/portal/PortalVaccinationsPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/portal', () => ({
  portalApi: {
    listPets: vi.fn(),
    createPet: vi.fn(),
    updatePet: vi.fn(),
    deletePet: vi.fn(),
    listBookings: vi.fn(),
    createBooking: vi.fn(),
    cancelBooking: vi.fn(),
    listServices: vi.fn(),
    listDoctors: vi.fn(),
    getDoctorAvailableSlots: vi.fn(),
    listConversations: vi.fn(),
    createConversation: vi.fn(),
    getConversation: vi.fn(),
    sendMessage: vi.fn(),
    listVaccinations: vi.fn(),
  },
}))

vi.mock('@/lib/echo', () => ({
  getEchoClient: vi.fn(() => null),
}))

const customerUser = { id: 10, name: 'Budi Santoso', role: 'customer', owner_id: 5 }

describe('Customer Portal Pages', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    portalApi.getDoctorAvailableSlots.mockResolvedValue({
      data: {
        day_label: 'Senin',
        source: 'weekly',
        windows: [{ start_time: '08:00', end_time: '17:00' }],
        slots: [{ start_time: '09:00', end_time: '09:30', available: true, reason: 'available' }],
        weekly_summary: [],
      },
    })
  })

  it('PortalPetsPage lists customer pets and creates a new pet', async () => {
    const user = userEvent.setup()
    portalApi.listPets.mockResolvedValue({
      data: [{ id: 1, name: 'Ciko', species: 'cat', breed: 'Domestik', gender: 'male', weight: 3.5 }],
      meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
    })
    portalApi.createPet.mockResolvedValue({ message: 'Data hewan berhasil ditambahkan.' })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalPetsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Ciko')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Tambah Hewan/i }))
    const dialog = await screen.findByRole('dialog')
    await user.type(within(dialog).getByLabelText('Nama Hewan'), 'Bobo')
    await user.click(within(dialog).getByRole('button', { name: 'Tambah Hewan' }))

    await waitFor(() => {
      expect(portalApi.createPet).toHaveBeenCalledWith(
        expect.objectContaining({
          name: 'Bobo',
          species: 'cat',
          gender: 'male',
        }),
      )
    })
  })

  it('PortalPetsPage uploads optional pet photo when creating a pet', async () => {
    const user = userEvent.setup()
    portalApi.listPets.mockResolvedValue({
      data: [],
      meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
    })
    portalApi.createPet.mockResolvedValue({ message: 'Hewan peliharaan berhasil ditambahkan.' })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalPetsPage />
      </TestProviders>,
    )

    await user.click(await screen.findByRole('button', { name: /Tambah Hewan/i }))
    const dialog = await screen.findByRole('dialog')
    await user.type(within(dialog).getByLabelText('Nama Hewan'), 'Kiko')

    const photo = new File(['photo-bytes'], 'kiko.jpg', { type: 'image/jpeg' })
    await user.upload(within(dialog).getByLabelText(/Foto Hewan/i), photo)
    await user.click(within(dialog).getByRole('button', { name: 'Tambah Hewan' }))

    await waitFor(() => {
      expect(portalApi.createPet).toHaveBeenCalledWith(
        expect.objectContaining({
          name: 'Kiko',
          photo,
        }),
      )
    })
  })

  it('PortalBookingsPage lists bookings and cancels a pending booking after confirmation', async () => {
    const user = userEvent.setup()
    portalApi.listBookings.mockResolvedValue({
      data: [
        {
          id: 21,
          code: 'BK-PORTAL-001',
          booking_date: '2026-12-20',
          start_time: '09:00:00',
          end_time: '09:30:00',
          status: 'pending',
          price: 120000,
          pet: { name: 'Ciko' },
          service: { name: 'Vaksinasi', price: 120000 },
          doctor: { name: 'Dr. Andi' },
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
    })
    portalApi.listPets.mockResolvedValue({ data: [{ id: 1, name: 'Ciko' }] })
    portalApi.listServices.mockResolvedValue({ data: [{ id: 1, name: 'Vaksinasi', duration_minutes: 30, price: 120000 }] })
    portalApi.listDoctors.mockResolvedValue({ data: [{ id: 2, name: 'Dr. Andi' }] })
    portalApi.cancelBooking.mockResolvedValue({ message: 'Janji temu dibatalkan.' })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalBookingsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('BK-PORTAL-001')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: /Batalkan/i }))

    const dialog = await screen.findByRole('dialog')
    await user.click(within(dialog).getByRole('button', { name: 'Ya, Batalkan' }))

    await waitFor(() => {
      expect(portalApi.cancelBooking).toHaveBeenCalledWith(21)
    })
  })

  it('PortalChatPage opens thread, sends a reply, and disables composer on closed thread', async () => {
    const user = userEvent.setup()
    portalApi.listConversations.mockResolvedValue({
      data: [
        {
          id: 1,
          subject: 'Tanya Vaksin',
          status: 'open',
          doctor: { id: 2, name: 'Dr. Andi' },
          latest_message: { body: 'Halo dok, jadwal vaksin kapan?' },
        },
        {
          id: 2,
          subject: 'Arsip Lama',
          status: 'closed',
          doctor: { id: 2, name: 'Dr. Andi' },
          latest_message: { body: 'Terima kasih dok.' },
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 2, from: 1, to: 2 },
    })
    portalApi.getConversation.mockImplementation(async (id) => {
      if (id === 1) {
        return {
          id: 1,
          subject: 'Tanya Vaksin',
          status: 'open',
          doctor: { id: 2, name: 'Dr. Andi' },
          messages: [
            {
              id: 11,
              sender_type: 'owner',
              body: 'Halo dok, jadwal vaksin kapan?',
              created_at: '2026-12-14T08:00:00Z',
            },
          ],
        }
      }
      return {
        id: 2,
        subject: 'Arsip Lama',
        status: 'closed',
        doctor: { id: 2, name: 'Dr. Andi' },
        messages: [
          {
            id: 22,
            sender_type: 'user',
            sender: { name: 'Dr. Andi' },
            body: 'Konsultasi selesai.',
            created_at: '2026-12-10T08:00:00Z',
          },
        ],
      }
    })
    portalApi.sendMessage.mockResolvedValue({ data: { id: 12, body: 'Bisa besok pagi?' } })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalChatPage />
      </TestProviders>,
    )

    await user.click(await screen.findByText('Tanya Vaksin'))
    const composer = await screen.findByLabelText('Tulis pesan ke klinik')
    await user.type(composer, 'Bisa besok pagi?')
    await user.click(screen.getByRole('button', { name: /Kirim/i }))

    await waitFor(() => {
      expect(portalApi.sendMessage).toHaveBeenCalledWith(1, { body: 'Bisa besok pagi?', attachment: null })
    })

    await user.click(screen.getByText('Arsip Lama'))
    expect(
      await screen.findByText('Percakapan ini telah ditutup oleh klinik. Mulai konsultasi baru jika perlu bantuan lagi.'),
    ).toBeInTheDocument()
    expect(screen.queryByLabelText('Tulis pesan ke klinik')).not.toBeInTheDocument()
  })

  it('PortalVaccinationsPage lists customer pet vaccinations and opens detail modal', async () => {
    const user = userEvent.setup()
    portalApi.listPets.mockResolvedValue({ data: [{ id: 1, name: 'Ciko' }] })
    portalApi.listVaccinations.mockResolvedValue({
      data: [
        {
          id: 51,
          pet_id: 1,
          vaccine_name: 'Tricat Booster',
          administered_at: '2026-12-05',
          next_due_date: '2027-12-05',
          batch_number: 'VAC-PORTAL-51',
          notes: 'Kondisi sehat saat vaksin.',
          created_at: '2026-12-05T10:00:00Z',
          pet: { id: 1, name: 'Ciko' },
          doctor: { id: 2, name: 'Dr. Andi' },
        },
      ],
      meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
    })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalVaccinationsPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Tricat Booster')).toBeInTheDocument()
    expect(screen.getByText('VAC-PORTAL-51')).toBeInTheDocument()

    await user.click(screen.getByRole('button', { name: /Detail/i }))
    const dialog = await screen.findByRole('dialog')
    expect(within(dialog).getByText('Kondisi sehat saat vaksin.')).toBeInTheDocument()
  })

  it('PortalBookingsPage pre-fills service and doctor dropdowns even when options resolve asynchronously after mount', async () => {
    portalApi.listBookings.mockResolvedValue({
      data: [],
      meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
    })

    let resolveServices
    let resolveDoctors
    portalApi.listPets.mockResolvedValue({ data: [{ id: 1, name: 'Ciko' }] })
    portalApi.listServices.mockImplementation(
      () => new Promise((resolve) => { resolveServices = resolve }),
    )
    portalApi.listDoctors.mockImplementation(
      () => new Promise((resolve) => { resolveDoctors = resolve }),
    )

    render(
      <TestProviders
        authOverrides={{ user: customerUser }}
        initialEntries={[
          {
            pathname: '/portal/bookings',
            state: {
              aiPrefill: {
                pet_id: '1',
                service_id: '4',
                doctor_id: '2',
                complaint: 'Keluhan dari Asisten AI',
              },
            },
          },
        ]}
      >
        <PortalBookingsPage />
      </TestProviders>,
    )

    const dialog = await screen.findByRole('dialog')
    resolveServices({
      data: [{ id: 4, name: 'Dental Treatment', duration_minutes: 90, price: 500000 }],
    })
    resolveDoctors({
      data: [{ id: 2, name: 'Dr. Budi', specialization: 'Gigi & Mulut Hewan' }],
    })

    await waitFor(() => {
      expect(within(dialog).getByLabelText('Layanan Klinik').value).toBe('4')
      expect(within(dialog).getByLabelText('Dokter Hewan').value).toBe('2')
    })
    expect(within(dialog).getByLabelText('Keluhan (Opsional)').value).toBe('Keluhan dari Asisten AI')
  })
})
