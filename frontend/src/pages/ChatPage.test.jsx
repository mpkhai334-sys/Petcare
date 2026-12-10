import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { chatApi } from '@/api/chat'
import { doctorsApi, ownersApi } from '@/api/masterData'
import { ChatPage } from '@/pages/ChatPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/chat', () => ({
  chatApi: {
    listConversations: vi.fn(),
    getConversation: vi.fn(),
    createConversation: vi.fn(),
    sendMessage: vi.fn(),
    markAsRead: vi.fn(),
    updateStatus: vi.fn(),
    assignDoctor: vi.fn(),
    deleteConversation: vi.fn(),
  },
}))

vi.mock('@/api/masterData', () => ({
  ownersApi: { list: vi.fn() },
  doctorsApi: { list: vi.fn() },
}))

vi.mock('@/lib/echo', () => ({
  getEchoClient: vi.fn(() => null),
  createEchoClient: vi.fn(() => null),
}))

const sampleConversations = {
  data: [
    {
      id: 1,
      owner_id: 10,
      doctor_id: 2,
      subject: 'Konsultasi Vaksin',
      status: 'open',
      unread_count: 1,
      owner: { id: 10, name: 'Budi Santoso' },
      latest_message: { body: 'Dok, kapan jadwal vaksin?' },
    },
    {
      id: 2,
      owner_id: 11,
      doctor_id: 2,
      subject: 'Chat Selesai',
      status: 'closed',
      unread_count: 0,
      owner: { id: 11, name: 'Siti Aminah' },
      latest_message: { body: 'Terima kasih dok' },
    },
  ],
}

describe('ChatPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    chatApi.listConversations.mockResolvedValue(sampleConversations)
    ownersApi.list.mockResolvedValue({ data: [{ id: 10, name: 'Budi Santoso', phone: '0812' }] })
    doctorsApi.list.mockResolvedValue({ data: [{ id: 2, name: 'Dr. Andi' }] })
  })

  it('opens conversation, sends reply message, and blocks composer when closed', async () => {
    const user = userEvent.setup()

    chatApi.getConversation.mockImplementation(async (id) => {
      if (id === 1) {
        return {
          id: 1,
          owner_id: 10,
          doctor_id: 2,
          subject: 'Konsultasi Vaksin',
          status: 'open',
          unread_count: 1,
          owner: { name: 'Budi Santoso' },
          doctor: { name: 'Dr. Andi' },
          messages: [
            {
              id: 100,
              sender_type: 'owner',
              body: 'Dok, kapan jadwal vaksin?',
              created_at: '2026-12-07T08:00:00Z',
            },
          ],
        }
      }
      return {
        id: 2,
        owner_id: 11,
        doctor_id: 2,
        subject: 'Chat Selesai',
        status: 'closed',
        unread_count: 0,
        owner: { name: 'Siti Aminah' },
        doctor: { name: 'Dr. Andi' },
        messages: [],
      }
    })
    chatApi.sendMessage.mockResolvedValue({ data: { id: 101, body: 'Besok jam 09:00 ya.' } })

    render(
      <TestProviders authOverrides={{ user: { id: 1, name: 'Admin', role: 'admin' } }}>
        <ChatPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Budi Santoso')).toBeInTheDocument()
    await user.click(screen.getByText('Budi Santoso'))

    expect(await screen.findByPlaceholderText('Tulis balasan konsultasi...')).toBeInTheDocument()
    // Admin sees assign doctor dropdown
    expect(screen.getByLabelText('Tetapkan dokter penanggung jawab')).toBeInTheDocument()

    await user.type(screen.getByPlaceholderText('Tulis balasan konsultasi...'), 'Besok jam 09:00 ya.')
    await user.click(screen.getByRole('button', { name: /Kirim/i }))

    await waitFor(() => {
      expect(chatApi.sendMessage).toHaveBeenCalledWith(1, {
        body: 'Besok jam 09:00 ya.',
        attachment: null,
      })
    })

    // Open closed conversation -> composer replaced with notice
    await user.click(screen.getByText('Siti Aminah'))
    expect(
      await screen.findByText(/Percakapan berstatus closed\. Buka lagi untuk mengirim pesan baru\./i),
    ).toBeInTheDocument()
  })
})
