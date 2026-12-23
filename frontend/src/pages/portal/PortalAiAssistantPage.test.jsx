import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { portalAiApi } from '@/api/ai'
import { portalApi } from '@/api/portal'
import { PortalAiAssistantPage } from '@/pages/portal/PortalAiAssistantPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/ai', () => ({
  portalAiApi: {
    listTriages: vi.fn(),
    runTriage: vi.fn(),
    updateDecision: vi.fn(),
    deleteTriage: vi.fn(),
  },
  dashboardAiApi: {
    getClinicInsight: vi.fn(),
  },
}))

vi.mock('@/api/portal', () => ({
  portalApi: {
    listPets: vi.fn(),
  },
}))

const customerUser = { id: 10, name: 'Budi Santoso', role: 'customer', owner_id: 5 }

const sampleTriage = {
  id: 77,
  pet_id: 1,
  pet: { id: 1, name: 'Milo', species: 'cat', breed: 'Persian' },
  symptoms: 'Kucing saya muntah 2x dan tampak lemas sejak pagi.',
  duration_days: 1,
  engine: 'gemini',
  model_name: 'gemini-2.5-flash',
  fallback_reason: null,
  urgency_level: 'high',
  summary: 'Keluhan muntah berulang perlu diperiksa dokter hewan hari ini.',
  care_tips: [
    'Pastikan akses air minum bersih tetap tersedia.',
    'Hindari memberikan obat manusia tanpa resep dokter hewan.',
  ],
  recommended_service: {
    id: 4,
    name: 'Diagnostics & Lab Test',
    category: 'Diagnostik',
    price: 250000,
    duration_minutes: 45,
  },
  recommended_doctor: {
    id: 2,
    name: 'Dr. Sari Dewi',
    specialization: 'Dermatologi Hewan',
  },
  recommendation_reason: 'Pemeriksaan diagnostik awal disarankan untuk mengevaluasi gejala muntah.',
  sources_used: ['profil_hewan', 'katalog_layanan', 'jadwal_dokter', 'buku_vaksin'],
  vaccine_alert: 'Pengingat Vaksin: Booster lewat jatuh tempo — Rabies (jatuh tempo 2026-12-10).',
  user_decision: 'pending',
  decision_note: null,
  decided_at: null,
  created_at: '2026-12-23T08:00:00Z',
  disclaimer: 'Hasil analisis AI ini bukan diagnosis medis dan tidak menggantikan pemeriksaan fisik oleh dokter hewan.',
  ethics_notice: 'Privasi terjaga: nama, email, nomor telepon, dan alamat Anda tidak pernah dikirim ke layanan AI eksternal.',
}

describe('PortalAiAssistantPage', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    portalApi.listPets.mockResolvedValue({
      data: [{ id: 1, name: 'Milo', species: 'cat', breed: 'Persian' }],
    })
    portalAiApi.listTriages.mockResolvedValue({
      data: [],
      meta: { current_page: 1, last_page: 1, total: 0, from: 0, to: 0 },
    })
  })

  it('fills symptoms from quick prompt chip, validates consent, runs triage, and records dismiss decision', async () => {
    const user = userEvent.setup()
    portalAiApi.runTriage.mockResolvedValue({
      message: 'Analisis triase awal berhasil dihasilkan.',
      data: sampleTriage,
    })
    portalAiApi.updateDecision.mockResolvedValue({
      message: 'Keputusan verifikasi Anda berhasil dicatat.',
      data: { ...sampleTriage, user_decision: 'dismissed' },
    })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalAiAssistantPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Asisten AI PetCare')).toBeInTheDocument()

    // Klik contoh prompt cepat
    await user.click(screen.getByRole('button', { name: /Kucing muntah 2x/i }))
    expect(screen.getByLabelText('Keluhan / Gejala Hewan').value).toContain('muntah')

    // Submit tanpa centang persetujuan privasi & non-diagnosis harus gagal validasi Zod
    await user.click(screen.getByRole('button', { name: /Analisis Gejala/i }))
    expect(await screen.findByText(/wajib menyetujui/i)).toBeInTheDocument()
    expect(portalAiApi.runTriage).not.toHaveBeenCalled()

    // Centang persetujuan lalu submit
    await user.click(screen.getByRole('checkbox', { name: /Saya memahami/i }))
    await user.click(screen.getByRole('button', { name: /Analisis Gejala/i }))

    await waitFor(() => {
      expect(portalAiApi.runTriage).toHaveBeenCalledWith(
        expect.objectContaining({
          consent_accepted: true,
        }),
      )
    })

    expect(await screen.findByText('Gemini AI')).toBeInTheDocument()
    expect(screen.getByText('Prioritas Tinggi')).toBeInTheDocument()
    expect(screen.getByText(/Diagnostics & Lab Test/i)).toBeInTheDocument()
    expect(screen.getByText(/Pengingat Vaksin:/i)).toBeInTheDocument()
    expect(screen.getByText(/Hasil analisis AI ini bukan diagnosis medis/i)).toBeInTheDocument()

    // Klik tombol Human Oversight: Tolak / Abaikan Saran
    await user.click(screen.getByRole('button', { name: /Tolak \/ Abaikan Saran/i }))
    await waitFor(() => {
      expect(portalAiApi.updateDecision).toHaveBeenCalledWith(77, { decision: 'dismissed' })
    })
  })

  it('lists triage history and permanently deletes an item after confirmation', async () => {
    const user = userEvent.setup()
    portalAiApi.listTriages.mockResolvedValue({
      data: [{ ...sampleTriage, engine: 'local_fallback', model_name: 'petcare-rule-v1' }],
      meta: { current_page: 1, last_page: 1, total: 1, from: 1, to: 1 },
    })
    portalAiApi.deleteTriage.mockResolvedValue({ message: 'Riwayat analisis AI berhasil dihapus secara permanen.' })

    render(
      <TestProviders authOverrides={{ user: customerUser }}>
        <PortalAiAssistantPage />
      </TestProviders>,
    )

    expect(await screen.findByText('Local Rule Engine')).toBeInTheDocument()
    await user.click(screen.getByRole('button', { name: /Hapus Riwayat/i }))

    const dialog = await screen.findByRole('dialog')
    await user.click(within(dialog).getByRole('button', { name: /Ya, Hapus/i }))

    await waitFor(() => {
      expect(portalAiApi.deleteTriage).toHaveBeenCalledWith(77)
    })
  })
})
