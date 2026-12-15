import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Eye, Syringe } from 'lucide-react'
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
import { formatDate, formatDateTime } from '@/lib/format'

export function PortalVaccinationsPage() {
  const [petFilter, setPetFilter] = useState('')
  const [page, setPage] = useState(1)
  const [detail, setDetail] = useState(null)

  const petsQuery = useQuery({
    queryKey: ['portal-pets', 'dropdown'],
    queryFn: () => portalApi.listPets({ per_page: 100 }),
  })

  const vaccinationsQuery = useQuery({
    queryKey: ['portal-vaccinations', { pet_id: petFilter, page }],
    queryFn: () =>
      portalApi.listVaccinations({
        pet_id: petFilter ? Number(petFilter) : undefined,
        page,
        per_page: 10,
      }),
  })

  const pets = petsQuery.data?.data ?? []
  const records = vaccinationsQuery.data?.data ?? []
  const meta = vaccinationsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Buku Vaksin Digital Saya"
        subtitle="Pantau riwayat vaksinasi resmi, nomor batch, dan jadwal booster hewan peliharaan Anda."
      />

      <Card>
        <div className="flex items-center justify-between border-b border-slate-100 p-4">
          <p className="text-xs font-semibold text-slate-500">Filter riwayat vaksin berdasarkan hewan</p>
          <div className="w-52">
            <Select
              aria-label="Filter vaksinasi berdasarkan hewan"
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

        {vaccinationsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : vaccinationsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState
              error={vaccinationsQuery.error}
              title="Gagal memuat buku vaksin"
              onRetry={() => vaccinationsQuery.refetch()}
            />
          </div>
        ) : records.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<Syringe className="h-6 w-6" />}
              title="Belum Ada Catatan Vaksin"
              description="Sertifikat dan jadwal booster vaksin hewan Anda akan muncul setelah dicatat oleh dokter."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Hewan</th>
                  <th className="px-5 py-3">Nama Vaksin & Batch</th>
                  <th className="px-5 py-3">Tanggal Vaksin</th>
                  <th className="px-5 py-3">Jadwal Booster</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {records.map((rec) => (
                  <tr key={rec.id} className="hover:bg-slate-50/70">
                    <td className="px-5 py-3.5 font-bold text-slate-900">{rec.pet?.name || '-'}</td>
                    <td className="px-5 py-3.5">
                      <p className="font-semibold text-slate-800">{rec.vaccine_name}</p>
                      <p className="font-mono text-xs text-slate-500">{rec.batch_number || 'Tanpa batch'}</p>
                    </td>
                    <td className="px-5 py-3.5 text-xs text-slate-700">{formatDate(rec.administered_at)}</td>
                    <td className="px-5 py-3.5">
                      {rec.next_due_date ? (
                        <Badge variant="indigo">{formatDate(rec.next_due_date)}</Badge>
                      ) : (
                        <span className="text-xs text-slate-400">-</span>
                      )}
                    </td>
                    <td className="px-5 py-3.5 text-xs text-slate-700">{rec.doctor?.name || '-'}</td>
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
        title={`Buku Vaksin — ${detail?.pet?.name || ''}`}
        subtitle={`Dicatat ${formatDateTime(detail?.created_at)} oleh ${detail?.doctor?.name || '-'}`}
        maxWidth="max-w-lg"
      >
        {detail ? (
          <div className="space-y-3 text-sm">
            <div className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
              <div>
                <p className="text-slate-500">Nama Vaksin</p>
                <p className="font-bold text-slate-900">{detail.vaccine_name}</p>
              </div>
              <div>
                <p className="text-slate-500">Nomor Batch</p>
                <p className="font-mono font-bold text-slate-900">{detail.batch_number || '-'}</p>
              </div>
              <div>
                <p className="text-slate-500">Tanggal Pemberian</p>
                <p className="font-bold text-slate-900">{formatDate(detail.administered_at)}</p>
              </div>
              <div>
                <p className="text-slate-500">Jadwal Berikutnya</p>
                <p className="font-bold text-indigo-700">
                  {detail.next_due_date ? formatDate(detail.next_due_date) : '-'}
                </p>
              </div>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Catatan Dokter</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-700">{detail.notes || '-'}</p>
            </div>
          </div>
        ) : null}
      </Modal>
    </div>
  )
}
