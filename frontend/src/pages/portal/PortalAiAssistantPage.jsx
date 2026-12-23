import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Sparkles } from 'lucide-react'
import { useNavigate } from 'react-router-dom'
import { portalAiApi } from '@/api/ai'
import { extractApiError } from '@/api/client'
import { portalApi } from '@/api/portal'
import { AiTriageForm } from '@/components/ai/AiTriageForm'
import { AiTriageHistoryList } from '@/components/ai/AiTriageHistoryList'
import { AiTriageResultCard } from '@/components/ai/AiTriageResultCard'
import { Badge } from '@/components/ui/Badge'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { PageHeader } from '@/components/ui/PageHeader'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { useToast } from '@/hooks/useToast'

export function PortalAiAssistantPage() {
  const navigate = useNavigate()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [page, setPage] = useState(1)
  const [activeResult, setActiveResult] = useState(null)
  const [deleteTarget, setDeleteTarget] = useState(null)

  const petsQuery = useQuery({
    queryKey: ['portal-pets', 'dropdown'],
    queryFn: () => portalApi.listPets({ per_page: 100 }),
  })

  const historyQuery = useQuery({
    queryKey: ['portal-ai-triages', { page }],
    queryFn: () => portalAiApi.listTriages({ page, per_page: 10 }),
  })

  const triageMutation = useMutation({
    mutationFn: (payload) => portalAiApi.runTriage(payload),
    onSuccess: (res) => {
      setActiveResult(res.data)
      queryClient.invalidateQueries({ queryKey: ['portal-ai-triages'] })
      toast.success(res?.message || 'Analisis triase awal selesai.')
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menjalankan analisis AI', parsed.message)
    },
  })

  const decisionMutation = useMutation({
    mutationFn: ({ id, decision, decision_note }) =>
      portalAiApi.updateDecision(id, { decision, ...(decision_note ? { decision_note } : {}) }),
    onSuccess: (res) => {
      if (res?.data) {
        setActiveResult(res.data)
      }
      queryClient.invalidateQueries({ queryKey: ['portal-ai-triages'] })
    },
    onError: (err) => toast.error('Gagal menyimpan keputusan', extractApiError(err).message),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => portalAiApi.deleteTriage(id),
    onSuccess: (res, deletedId) => {
      if (activeResult?.id === deletedId) {
        setActiveResult(null)
      }
      setDeleteTarget(null)
      queryClient.invalidateQueries({ queryKey: ['portal-ai-triages'] })
      toast.success(res?.message || 'Riwayat analisis AI dihapus permanen.')
    },
    onError: (err) => toast.error('Gagal menghapus riwayat', extractApiError(err).message),
  })

  function handleRunTriage(payload, setError) {
    triageMutation.mutate(payload, {
      onError: (err) => {
        const parsed = extractApiError(err)
        for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
          setError(field, { type: 'server', message: msg })
        }
      },
    })
  }

  async function handleAcceptBooking(item) {
    try {
      await decisionMutation.mutateAsync({ id: item.id, decision: 'accepted_booking' })
    } catch {
      return
    }

    navigate('/portal/bookings', {
      state: {
        aiPrefill: {
          triage_id: item.id,
          pet_id: item.pet?.id ? String(item.pet.id) : '',
          service_id: item.recommended_service?.id ? String(item.recommended_service.id) : '',
          doctor_id: item.recommended_doctor?.id ? String(item.recommended_doctor.id) : '',
          complaint: item.symptoms,
        },
      },
    })
  }

  async function handleConsultChat(item) {
    try {
      await decisionMutation.mutateAsync({ id: item.id, decision: 'consulted_chat' })
    } catch {
      return
    }

    const petPrefix = item.pet?.name ? `${item.pet.name} — ` : ''
    navigate('/portal/chat', {
      state: {
        aiPrefill: {
          triage_id: item.id,
          subject: `Konsultasi Triase AI: ${petPrefix}${item.recommended_service?.name || 'Keluhan Hewan'}`,
          initial_message: `Halo Dok, berdasarkan triase awal Asisten AI (${item.urgency_level}), keluhan hewan saya: ${item.symptoms}`,
        },
      },
    })
  }

  function handleDismiss(item) {
    decisionMutation.mutate(
      { id: item.id, decision: 'dismissed' },
      {
        onSuccess: () => toast.info('Saran AI diabaikan', 'Keputusan Anda telah dicatat.'),
      },
    )
  }

  const pets = petsQuery.data?.data ?? []
  const historyItems = historyQuery.data?.data ?? []
  const historyMeta = historyQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Asisten AI PetCare"
        subtitle="Triase gejala awal, rekomendasi layanan & dokter aktif, serta pengingat booster vaksin berbasis data klinik."
        badge={
          <Badge variant="indigo">
            <Sparkles className="h-3 w-3" />
            Hybrid AI • Human Oversight
          </Badge>
        }
      />

      <AiTriageForm
        pets={pets}
        isSubmitting={triageMutation.isPending}
        onSubmitTriage={handleRunTriage}
      />

      <AiTriageResultCard
        result={activeResult}
        isUpdatingDecision={decisionMutation.isPending}
        onAcceptBooking={handleAcceptBooking}
        onConsultChat={handleConsultChat}
        onDismiss={handleDismiss}
      />

      {historyQuery.isError ? (
        <QueryErrorState
          error={historyQuery.error}
          title="Gagal memuat riwayat analisis AI"
          onRetry={() => historyQuery.refetch()}
        />
      ) : (
        <AiTriageHistoryList
          items={historyItems}
          meta={historyMeta}
          isLoading={historyQuery.isLoading}
          selectedId={activeResult?.id ?? null}
          onSelect={setActiveResult}
          onDelete={setDeleteTarget}
          onPageChange={setPage}
        />
      )}

      <ConfirmDialog
        isOpen={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        loading={deleteMutation.isPending}
        title="Hapus Riwayat Analisis AI?"
        description="Data keluhan dan hasil rekomendasi ini akan dihapus secara permanen dari akun Anda."
        confirmText="Ya, Hapus"
        onConfirm={() => deleteTarget?.id && deleteMutation.mutate(deleteTarget.id)}
      />
    </div>
  )
}
