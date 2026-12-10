import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { ClipboardPlus, Eye, FileText } from 'lucide-react'
import { extractApiError, openProtectedFile } from '@/api/client'
import { portalApi } from '@/api/portal'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { EmptyState } from '@/components/ui/EmptyState'
import { Modal } from '@/components/ui/Modal'
import { PageHeader } from '@/components/ui/PageHeader'
import { Pagination } from '@/components/ui/Pagination'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { useToast } from '@/hooks/useToast'
import { formatDate, formatDateTime } from '@/lib/format'

export function PortalMedicalRecordsPage() {
  const toast = useToast()
  const [petFilter, setPetFilter] = useState('')
  const [page, setPage] = useState(1)
  const [detail, setDetail] = useState(null)

  const petsQuery = useQuery({
    queryKey: ['portal-pets', 'dropdown'],
    queryFn: () => portalApi.listPets({ per_page: 100 }),
  })

  const recordsQuery = useQuery({
    queryKey: ['portal-emr', { pet_id: petFilter, page }],
    queryFn: () =>
      portalApi.listMedicalRecords({
        pet_id: petFilter ? Number(petFilter) : undefined,
        page,
        per_page: 10,
      }),
  })

  const pets = petsQuery.data?.data ?? []
  const records = recordsQuery.data?.data ?? []
  const meta = recordsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Riwayat Rekam Medis Hewan"
        subtitle="Akses hasil diagnosis, tindakan dokter, resep obat, dan lampiran lab hewan peliharaan Anda."
      />

      <Card>
        <div className="flex items-center justify-between border-b border-slate-100 p-4">
          <p className="text-xs font-semibold text-slate-500">Filter riwayat berdasarkan hewan</p>
          <div className="w-52">
            <Select
              aria-label="Filter rekam medis berdasarkan hewan"
              value={petFilter}
              onChange={(e) => {
                setPetFilter(e.target.value)
                setPage(1)
              }}
            >
              <option value="">Semua Hewan</option>
              {pets.map((pet) => (
                <option key={pet.id} value={pet.id}>
                  {pet.name}
                </option>
              ))}
            </Select>
          </div>
        </div>
        {recordsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : recordsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState error={recordsQuery.error} title="Gagal memuat rekam medis" onRetry={() => recordsQuery.refetch()} />
          </div>
        ) : records.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<ClipboardPlus className="h-6 w-6" />}
              title="Belum Ada Rekam Medis"
              description="Catatan pemeriksaan dokter akan muncul di sini setelah kunjungan selesai."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Hewan & Booking</th>
                  <th className="px-5 py-3">Diagnosis</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3">Kontrol Ulang</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {records.map((rec) => (
                  <tr key={rec.id} className="hover:bg-slate-50/70">
                    <td className="px-5 py-3.5">
                      <p className="font-bold text-slate-900">{rec.pet?.name || '-'}</p>
                      <p className="font-mono text-xs text-teal-700">{rec.booking?.code || '-'}</p>
                    </td>
                    <td className="max-w-xs px-5 py-3.5">
                      <p className="truncate font-semibold text-slate-800">{rec.diagnosis}</p>
                      <p className="truncate text-xs text-slate-500">{rec.treatment}</p>
                    </td>
                    <td className="px-5 py-3.5 text-xs text-slate-700">{rec.doctor?.name || '-'}</td>
                    <td className="px-5 py-3.5">
                      {rec.follow_up_date ? (
                        <Badge variant="indigo">{formatDate(rec.follow_up_date)}</Badge>
                      ) : (
                        <span className="text-xs text-slate-400">-</span>
                      )}
                    </td>
                    <td className="px-5 py-3.5 text-right">
                      <Button variant="ghost" size="sm" onClick={() => setDetail(rec)}>
                        <Eye className="h-3.5 w-3.5" />
                        Detail
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} />
      </Card>

      <Modal
        isOpen={Boolean(detail)}
        onClose={() => setDetail(null)}
        title={`Rekam Medis — ${detail?.pet?.name || ''}`}
        subtitle={`Dicatat ${formatDateTime(detail?.created_at)} oleh ${detail?.doctor?.name || '-'}`}
        maxWidth="max-w-xl"
      >
        {detail ? (
          <div className="space-y-4 text-sm">
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Diagnosis</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-800">{detail.diagnosis}</p>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Tindakan Medis</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-800">{detail.treatment}</p>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Resep Obat</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-700">{detail.prescription || '-'}</p>
            </div>
            <div className="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-3 text-xs">
              <div>
                <p className="text-slate-500">Berat Saat Kunjungan</p>
                <p className="font-bold text-slate-900">
                  {detail.weight_at_visit != null ? `${detail.weight_at_visit} kg` : '-'}
                </p>
              </div>
              <div>
                <p className="text-slate-500">Kontrol Ulang</p>
                <p className="font-bold text-slate-900">
                  {detail.follow_up_date ? formatDate(detail.follow_up_date) : '-'}
                </p>
              </div>
            </div>
            {detail.attachments?.length > 0 ? (
              <div>
                <p className="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-400">Lampiran</p>
                <div className="space-y-1">
                  {detail.attachments.map((url, idx) => (
                    <button
                      key={url}
                      type="button"
                      onClick={async () => {
                        try {
                          await openProtectedFile(url)
                        } catch (err) {
                          toast.error('Gagal membuka lampiran', extractApiError(err).message)
                        }
                      }}
                      className="flex w-full items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-left text-xs font-semibold text-teal-700 hover:bg-teal-50"
                    >
                      <FileText className="h-4 w-4 shrink-0" />
                      <span>Lampiran Medis #{idx + 1}</span>
                    </button>
                  ))}
                </div>
              </div>
            ) : null}
          </div>
        ) : null}
      </Modal>
    </div>
  )
}
