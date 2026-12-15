import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Edit2, Eye, Plus, Search, Syringe, Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { petsApi } from '@/api/masterData'
import { vaccinationsApi } from '@/api/vaccinations'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { PageHeader } from '@/components/ui/PageHeader'
import { Pagination } from '@/components/ui/Pagination'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { formatDate, formatDateTime, getTodayDateInput } from '@/lib/format'

const vaccinationSchema = z
  .object({
    pet_id: z.string().min(1, 'Hewan wajib dipilih.'),
    vaccine_name: z.string().trim().min(1, 'Nama vaksin wajib diisi.').max(150),
    administered_at: z
      .string()
      .min(1, 'Tanggal pemberian wajib diisi.')
      .refine((val) => val >= '2000-01-01' && val <= getTodayDateInput(), 'Tanggal pemberian tidak boleh di masa depan.'),
    next_due_date: z.string().optional(),
    batch_number: z.string().max(80).optional(),
    notes: z.string().max(2000).optional(),
  })
  .superRefine((data, ctx) => {
    if (data.next_due_date && data.next_due_date <= data.administered_at) {
      ctx.addIssue({
        code: 'custom',
        path: ['next_due_date'],
        message: 'Jadwal vaksin berikutnya harus lebih besar dari tanggal pemberian.',
      })
    }
  })

function VaccinationFormModal({ isOpen, onClose, initialData, pets }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEditing = Boolean(initialData?.id)

  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(vaccinationSchema),
    defaultValues: {
      pet_id: '',
      vaccine_name: '',
      administered_at: getTodayDateInput(),
      next_due_date: '',
      batch_number: '',
      notes: '',
    },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        pet_id: initialData?.pet_id ? String(initialData.pet_id) : '',
        vaccine_name: initialData?.vaccine_name || '',
        administered_at: initialData?.administered_at || getTodayDateInput(),
        next_due_date: initialData?.next_due_date || '',
        batch_number: initialData?.batch_number || '',
        notes: initialData?.notes || '',
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? vaccinationsApi.update(initialData.id, payload) : vaccinationsApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['vaccinations'] })
      toast.success(res?.message || 'Catatan vaksinasi disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan catatan vaksinasi', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      pet_id: Number(values.pet_id),
      vaccine_name: values.vaccine_name.trim(),
      administered_at: values.administered_at,
      next_due_date: values.next_due_date?.trim() ? values.next_due_date.trim() : null,
      batch_number: values.batch_number?.trim() ? values.batch_number.trim() : null,
      notes: values.notes?.trim() ? values.notes.trim() : null,
    })
  }

  return (
    <Modal
      isOpen={isOpen}
      preventClose={mutation.isPending}
      onClose={onClose}
      title={isEditing ? 'Perbarui Catatan Vaksin' : 'Catat Vaksinasi Baru'}
      subtitle="Pencatatan Buku Vaksin Digital dilakukan oleh dokter penanggung jawab."
      maxWidth="max-w-lg"
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Pasien Hewan" error={errors.pet_id?.message} {...register('pet_id')}>
          <option value="">-- Pilih Hewan --</option>
          {pets.map((p) => (
            <option key={p.id} value={p.id}>
              {p.name} ({p.owner?.name || 'Pemilik'})
            </option>
          ))}
        </Select>

        <Input
          label="Nama Vaksin"
          placeholder="Mis. Rabies, Tricat (FVRCP), DHPPiL"
          error={errors.vaccine_name?.message}
          {...register('vaccine_name')}
        />

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input
            label="Tanggal Pemberian"
            type="date"
            min="2000-01-01"
            max={getTodayDateInput()}
            error={errors.administered_at?.message}
            {...register('administered_at')}
          />
          <Input
            label="Jadwal Vaksin Berikutnya"
            type="date"
            min="2000-01-01"
            max="2100-12-31"
            error={errors.next_due_date?.message}
            {...register('next_due_date')}
          />
        </div>

        <Input
          label="Nomor Batch Vaksin (Opsional)"
          placeholder="Mis. VAC-2026-001"
          error={errors.batch_number?.message}
          {...register('batch_number')}
        />

        <Textarea label="Catatan Klinis (Opsional)" rows={3} error={errors.notes?.message} {...register('notes')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Simpan Vaksinasi'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function VaccinationsPage() {
  const { user, isAdmin, isDoctor } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [upcomingOnly, setUpcomingOnly] = useState(false)
  const [page, setPage] = useState(1)
  const [formModal, setFormModal] = useState({ open: false, data: null })
  const [detailModal, setDetailModal] = useState(null)
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, item: null })

  const vaccinationsQuery = useQuery({
    queryKey: ['vaccinations', { search, upcomingOnly, page }],
    queryFn: () =>
      vaccinationsApi.list({
        search: search || undefined,
        upcoming_only: upcomingOnly ? 1 : undefined,
        page,
        per_page: 10,
      }),
  })

  const petsQuery = useQuery({
    queryKey: ['pets', 'for-vaccination'],
    queryFn: () => petsApi.list({ per_page: 100 }),
    enabled: isDoctor,
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => vaccinationsApi.remove(id),
    onSuccess: (res) => {
      if (records.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['vaccinations'] })
      toast.success(res?.message || 'Catatan vaksinasi dihapus.')
      setDeleteConfirm({ open: false, item: null })
    },
    onError: (err) => toast.error('Gagal menghapus catatan vaksinasi', extractApiError(err).message),
  })

  const records = vaccinationsQuery.data?.data ?? []
  const meta = vaccinationsQuery.data?.meta
  const pets = petsQuery.data?.data ?? []

  return (
    <div className="space-y-6">
      <PageHeader
        title="Buku Vaksin Digital"
        subtitle={
          isDoctor
            ? 'Catat riwayat vaksinasi, nomor batch, dan jadwal booster pasien.'
            : 'Pantau buku vaksin digital pasien beserta jadwal booster berikutnya.'
        }
        actions={
          isDoctor ? (
            <Button size="sm" onClick={() => setFormModal({ open: true, data: null })}>
              <Plus className="h-4 w-4" />
              Catat Vaksinasi
            </Button>
          ) : null
        }
      />

      <Card>
        <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
          <div className="w-full max-w-sm">
            <Input
              aria-label="Cari catatan vaksinasi"
              placeholder="Cari vaksin, batch, hewan, atau dokter..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
              leftIcon={<Search className="h-4 w-4" />}
            />
          </div>
          <label className="inline-flex items-center gap-2 text-xs font-semibold text-slate-600">
            <input
              type="checkbox"
              checked={upcomingOnly}
              onChange={(e) => {
                setUpcomingOnly(e.target.checked)
                setPage(1)
              }}
              className="h-4 w-4 rounded border-slate-300 text-teal-600"
            />
            Hanya Jadwal Booster Mendatang
          </label>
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
              title="Belum Ada Catatan Vaksinasi"
              description="Riwayat vaksinasi dan jadwal booster hewan akan ditampilkan di sini."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Hewan & Pemilik</th>
                  <th className="px-5 py-3">Vaksin & Batch</th>
                  <th className="px-5 py-3">Tanggal Vaksin</th>
                  <th className="px-5 py-3">Jadwal Berikutnya</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {records.map((rec) => {
                  const canEdit = isDoctor && Number(rec.doctor_id) === Number(user?.id)
                  return (
                    <tr key={rec.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5">
                        <p className="font-bold text-slate-900">{rec.pet?.name || '-'}</p>
                        <p className="text-xs text-slate-500">{rec.pet?.owner?.name || '-'}</p>
                      </td>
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
                        <div className="inline-flex items-center gap-1.5">
                          <Button variant="ghost" size="sm" onClick={() => setDetailModal(rec)}>
                            <Eye className="h-3.5 w-3.5" />
                            Detail
                          </Button>
                          {canEdit ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Ubah vaksin ${rec.pet?.name || ''}`.trim()}
                              onClick={() => setFormModal({ open: true, data: rec })}
                            >
                              <Edit2 className="h-3.5 w-3.5" />
                            </Button>
                          ) : null}
                          {isAdmin ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus vaksin ${rec.vaccine_name}`}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setDeleteConfirm({ open: true, item: rec })}
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          ) : null}
                        </div>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} />
      </Card>

      <VaccinationFormModal
        isOpen={formModal.open}
        onClose={() => setFormModal({ open: false, data: null })}
        initialData={formModal.data}
        pets={pets}
      />

      <Modal
        isOpen={Boolean(detailModal)}
        onClose={() => setDetailModal(null)}
        title={`Buku Vaksin — ${detailModal?.pet?.name || ''}`}
        subtitle={`Dicatat ${formatDateTime(detailModal?.created_at)} oleh ${detailModal?.doctor?.name || '-'}`}
        maxWidth="max-w-lg"
      >
        {detailModal ? (
          <div className="space-y-3 text-sm">
            <div className="grid grid-cols-2 gap-3 rounded-xl bg-slate-50 p-3 text-xs">
              <div>
                <p className="text-slate-500">Nama Vaksin</p>
                <p className="font-bold text-slate-900">{detailModal.vaccine_name}</p>
              </div>
              <div>
                <p className="text-slate-500">Nomor Batch</p>
                <p className="font-mono font-bold text-slate-900">{detailModal.batch_number || '-'}</p>
              </div>
              <div>
                <p className="text-slate-500">Tanggal Pemberian</p>
                <p className="font-bold text-slate-900">{formatDate(detailModal.administered_at)}</p>
              </div>
              <div>
                <p className="text-slate-500">Jadwal Vaksin Berikutnya</p>
                <p className="font-bold text-indigo-700">
                  {detailModal.next_due_date ? formatDate(detailModal.next_due_date) : '-'}
                </p>
              </div>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Catatan</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-700">{detailModal.notes || '-'}</p>
            </div>
          </div>
        ) : null}
      </Modal>

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, item: null })}
        loading={deleteMutation.isPending}
        title="Hapus Catatan Vaksinasi?"
        description={`Hapus catatan vaksin "${deleteConfirm.item?.vaccine_name || ''}" untuk ${deleteConfirm.item?.pet?.name || 'pasien'}?`}
        confirmText="Ya, Hapus"
        onConfirm={() => deleteConfirm.item?.id && deleteMutation.mutate(deleteConfirm.item.id)}
      />
    </div>
  )
}
