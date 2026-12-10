import { useEffect, useId, useRef, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardPlus, Edit2, Eye, FileText, Plus, Search } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { bookingsApi } from '@/api/bookings'
import { extractApiError, openProtectedFile } from '@/api/client'
import { medicalRecordsApi } from '@/api/medicalRecords'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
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
import { formatDate, formatDateTime, getTodayDateInput, validateAttachmentFile } from '@/lib/format'

const emrSchema = z.object({
  booking_id: z.string().optional(),
  diagnosis: z.string().trim().min(1, 'Diagnosis wajib diisi.').max(5000),
  treatment: z.string().trim().min(1, 'Tindakan medis wajib diisi.').max(5000),
  prescription: z.string().max(5000).optional(),
  weight_at_visit: z.string().optional(),
  follow_up_date: z.string().optional(),
  complete_booking: z.boolean(),
})

function EmrFormModal({ isOpen, onClose, initialData, eligibleBookings }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEditing = Boolean(initialData?.id)
  const fileInputId = useId()
  const [files, setFiles] = useState([])
  const fileInputRef = useRef(null)

  const {
    register,
    handleSubmit,
    reset,
    setError,
    clearErrors,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(emrSchema),
    defaultValues: {
      booking_id: '',
      diagnosis: '',
      treatment: '',
      prescription: '',
      weight_at_visit: '',
      follow_up_date: '',
      complete_booking: true,
    },
  })

  const resetFileInput = () => {
    setFiles([])
    clearErrors('attachment_files')
    if (fileInputRef.current) {
      fileInputRef.current.value = ''
    }
  }

  useEffect(() => {
    if (isOpen) {
      reset({
        booking_id: initialData?.booking_id ? String(initialData.booking_id) : '',
        diagnosis: initialData?.diagnosis || '',
        treatment: initialData?.treatment || '',
        prescription: initialData?.prescription || '',
        weight_at_visit: initialData?.weight_at_visit != null ? String(initialData.weight_at_visit) : '',
        follow_up_date: initialData?.follow_up_date || '',
        complete_booking: true,
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: ({ payload, hasFiles }) =>
      isEditing
        ? medicalRecordsApi.update(initialData.id, payload, hasFiles)
        : medicalRecordsApi.create(payload, hasFiles),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['medical-records'] })
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['pets'] })
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Rekam medis disimpan.')
      resetFileInput()
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan rekam medis', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        const targetField = field.startsWith('attachment_files.') ? 'attachment_files' : field
        setError(targetField, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    if (!isEditing && !values.booking_id) {
      setError('booking_id', { type: 'manual', message: 'Booking wajib dipilih.' })
      return
    }

    const trimmedWeight = values.weight_at_visit?.trim() ?? ''
    if (trimmedWeight !== '') {
      const parsedWeight = Number(trimmedWeight)
      if (!Number.isFinite(parsedWeight) || parsedWeight < 0.01 || parsedWeight > 9999.99) {
        setError('weight_at_visit', { type: 'manual', message: 'Berat badan harus antara 0,01 sampai 9999,99 kg.' })
        return
      }
    }

    if (files.length > 5) {
      setError('attachment_files', { type: 'manual', message: 'Maksimal 5 file lampiran per unggahan.' })
      return
    }
    const existingCount = isEditing ? (initialData?.attachments?.length ?? 0) : 0
    if (existingCount + files.length > 10) {
      setError('attachment_files', {
        type: 'manual',
        message: `Total lampiran maksimal 10 file (saat ini sudah ada ${existingCount} lampiran).`,
      })
      return
    }
    for (const file of files) {
      const fileError = validateAttachmentFile(file)
      if (fileError) {
        setError('attachment_files', { type: 'manual', message: `${file.name}: ${fileError}` })
        return
      }
    }

    const payload = {
      diagnosis: values.diagnosis,
      treatment: values.treatment,
      prescription: values.prescription?.trim() ? values.prescription.trim() : null,
      weight_at_visit: trimmedWeight !== '' ? Number(trimmedWeight) : null,
      follow_up_date: values.follow_up_date || null,
    }

    if (!isEditing) {
      payload.booking_id = Number(values.booking_id)
      payload.complete_booking = values.complete_booking
    }

    if (files.length > 0) {
      payload.attachment_files = files
    }

    mutation.mutate({ payload, hasFiles: files.length > 0 })
  }

  return (
    <Modal
      isOpen={isOpen}
      preventClose={mutation.isPending}
      onClose={() => {
        resetFileInput()
        onClose()
      }}
      title={isEditing ? 'Perbarui Rekam Medis (EMR)' : 'Buat Rekam Medis Baru (EMR)'}
      subtitle="Hanya dokter penanggung jawab yang dapat mencatat atau mengubah rekam medis."
      maxWidth="max-w-xl"
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        {!isEditing ? (
          <Select label="Booking Pemeriksaan (in_progress / done)" error={errors.booking_id?.message} {...register('booking_id')}>
            <option value="">-- Pilih Booking --</option>
            {eligibleBookings.map((b) => (
              <option key={b.id} value={b.id}>
                {b.code} — {b.pet?.name || '-'} ({b.service?.name || '-'})
              </option>
            ))}
          </Select>
        ) : null}

        <Textarea label="Diagnosis Klinis" rows={3} error={errors.diagnosis?.message} {...register('diagnosis')} />
        <Textarea label="Tindakan Medis" rows={3} error={errors.treatment?.message} {...register('treatment')} />
        <Textarea label="Resep Obat (Opsional)" rows={2} error={errors.prescription?.message} {...register('prescription')} />

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input
            label="Berat Saat Kunjungan (kg)"
            type="number"
            step="0.01"
            min="0.01"
            max="9999.99"
            error={errors.weight_at_visit?.message}
            {...register('weight_at_visit')}
          />
          <Input
            label="Tanggal Kontrol Ulang"
            type="date"
            min={!isEditing ? getTodayDateInput() : '2000-01-01'}
            max="2100-12-31"
            error={errors.follow_up_date?.message}
            {...register('follow_up_date')}
          />
        </div>

        <div className="space-y-1.5">
          <label htmlFor={fileInputId} className="block text-sm font-semibold text-slate-700">
            Lampiran Hasil Lab / Foto (maks. 5 file, 5 MB/file — jpg, png, pdf)
          </label>
          <input
            id={fileInputId}
            ref={fileInputRef}
            type="file"
            multiple
            accept=".jpg,.jpeg,.png,.pdf"
            onChange={(e) => {
              setFiles(Array.from(e.target.files || []))
              clearErrors('attachment_files')
            }}
            className="block w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:font-semibold file:text-teal-700"
          />
          {files.length > 0 ? (
            <div className="flex items-center justify-between text-xs text-slate-600">
              <span>{files.length} file dipilih</span>
              <button
                type="button"
                onClick={resetFileInput}
                className="font-semibold text-rose-600 hover:underline"
              >
                Hapus pilihan
              </button>
            </div>
          ) : null}
          {errors.attachment_files?.message ? (
            <p className="text-xs font-medium text-rose-600">{errors.attachment_files.message}</p>
          ) : null}
        </div>

        {!isEditing ? (
          <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
            <input type="checkbox" className="h-4 w-4 rounded border-slate-300 text-teal-600" {...register('complete_booking')} />
            Selesaikan booking otomatis menjadi Selesai setelah disimpan
          </label>
        ) : null}

        <div className="flex justify-end gap-2 pt-2">
          <Button
            variant="outline"
            disabled={mutation.isPending}
            onClick={() => {
              resetFileInput()
              onClose()
            }}
          >
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Simpan Rekam Medis'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function MedicalRecordsPage() {
  const { user, isDoctor } = useAuth()
  const toast = useToast()
  const [search, setSearch] = useState('')
  const [page, setPage] = useState(1)
  const [formModal, setFormModal] = useState({ open: false, data: null })
  const [detailModal, setDetailModal] = useState(null)

  const recordsQuery = useQuery({
    queryKey: ['medical-records', { search, page }],
    queryFn: () =>
      medicalRecordsApi.list({
        search: search || undefined,
        page,
        per_page: 10,
      }),
  })

  const bookingsQuery = useQuery({
    queryKey: ['bookings', 'for-emr'],
    queryFn: () => bookingsApi.list({ per_page: 100 }),
    enabled: isDoctor,
  })

  const records = recordsQuery.data?.data ?? []
  const meta = recordsQuery.data?.meta

  const eligibleBookings = (bookingsQuery.data?.data ?? []).filter(
    (b) => (b.status === 'in_progress' || b.status === 'done') && !b.medical_record,
  )

  return (
    <div className="space-y-6">
      <PageHeader
        title="Riwayat & Rekam Medis (EMR)"
        subtitle={
          isDoctor
            ? 'Lihat riwayat pemeriksaan pasien dan catat rekam medis untuk booking yang Anda tangani.'
            : 'Tampilan read-only riwayat rekam medis pasien (pengisian/edit khusus Dokter).'
        }
        actions={
          isDoctor ? (
            <Button size="sm" onClick={() => setFormModal({ open: true, data: null })}>
              <Plus className="h-4 w-4" />
              Catat Rekam Medis
            </Button>
          ) : null
        }
      />

      <Card>
        <div className="border-b border-slate-100 p-4">
          <div className="max-w-sm">
            <Input
              aria-label="Cari rekam medis"
              placeholder="Cari diagnosis, tindakan, pasien, atau kode booking..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
              leftIcon={<Search className="h-4 w-4" />}
            />
          </div>
        </div>

        {recordsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : recordsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState
              error={recordsQuery.error}
              title="Gagal memuat rekam medis"
              onRetry={() => recordsQuery.refetch()}
            />
          </div>
        ) : records.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<ClipboardPlus className="h-6 w-6" />}
              title="Belum Ada Rekam Medis"
              description="Rekam medis akan tampil setelah dokter mencatat hasil pemeriksaan."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Pasien & Booking</th>
                  <th className="px-5 py-3">Diagnosis & Tindakan</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3">Kontrol Ulang</th>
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
                        <div className="inline-flex items-center gap-1.5">
                          <Button variant="ghost" size="sm" onClick={() => setDetailModal(rec)}>
                            <Eye className="h-3.5 w-3.5" />
                            Detail
                          </Button>
                          {canEdit ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Ubah rekam medis ${rec.pet?.name || ''}`.trim()}
                              onClick={() => setFormModal({ open: true, data: rec })}
                            >
                              <Edit2 className="h-3.5 w-3.5" />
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

      <EmrFormModal
        isOpen={formModal.open}
        onClose={() => setFormModal({ open: false, data: null })}
        initialData={formModal.data}
        eligibleBookings={eligibleBookings}
      />

      <Modal
        isOpen={Boolean(detailModal)}
        onClose={() => setDetailModal(null)}
        title={`Detail Rekam Medis — ${detailModal?.pet?.name || ''}`}
        subtitle={`Dibuat ${formatDateTime(detailModal?.created_at)} oleh ${detailModal?.doctor?.name || '-'}`}
        maxWidth="max-w-xl"
      >
        {detailModal ? (
          <div className="space-y-4 text-sm">
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Diagnosis</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-800">{detailModal.diagnosis}</p>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Tindakan Medis</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-800">{detailModal.treatment}</p>
            </div>
            <div>
              <p className="text-xs font-bold uppercase tracking-wider text-slate-400">Resep Obat</p>
              <p className="mt-1 whitespace-pre-wrap text-slate-700">{detailModal.prescription || '-'}</p>
            </div>
            <div className="grid grid-cols-2 gap-4 rounded-xl bg-slate-50 p-3 text-xs">
              <div>
                <p className="text-slate-500">Berat Saat Kunjungan</p>
                <p className="font-bold text-slate-900">
                  {detailModal.weight_at_visit != null ? `${detailModal.weight_at_visit} kg` : '-'}
                </p>
              </div>
              <div>
                <p className="text-slate-500">Kontrol Ulang</p>
                <p className="font-bold text-slate-900">
                  {detailModal.follow_up_date ? formatDate(detailModal.follow_up_date) : '-'}
                </p>
              </div>
            </div>
            {detailModal.attachments?.length > 0 ? (
              <div>
                <p className="mb-1.5 text-xs font-bold uppercase tracking-wider text-slate-400">Lampiran</p>
                <div className="space-y-1">
                  {detailModal.attachments.map((url, idx) => (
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
                      <span className="truncate">Lampiran Medis #{idx + 1}</span>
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
