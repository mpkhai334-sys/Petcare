import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { CalendarOff, CheckCircle2, Plus, Trash2, XCircle } from 'lucide-react'
import { useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { schedulesApi } from '@/api/schedules'
import { OVERRIDE_STATUS_META } from '@/components/schedules/scheduleHelpers'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { EmptyState } from '@/components/ui/EmptyState'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { Textarea } from '@/components/ui/Textarea'
import { useToast } from '@/hooks/useToast'
import { formatDate, getTodayDateInput } from '@/lib/format'

const overrideSchema = z
  .object({
    doctor_id: z.string().optional(),
    date: z
      .string()
      .min(1, 'Tanggal wajib diisi.')
      .refine((val) => val >= getTodayDateInput(), 'Tanggal tidak boleh di masa lalu.'),
    type: z.enum(['off', 'custom_hours']),
    start_time: z.string().optional(),
    end_time: z.string().optional(),
    reason: z.string().trim().min(3, 'Alasan minimal 3 karakter.').max(255),
  })
  .superRefine((data, ctx) => {
    if (data.type === 'custom_hours') {
      if (!data.start_time || !/^\d{2}:\d{2}$/.test(data.start_time)) {
        ctx.addIssue({ code: 'custom', path: ['start_time'], message: 'Jam mulai wajib diisi.' })
      }
      if (!data.end_time || !/^\d{2}:\d{2}$/.test(data.end_time)) {
        ctx.addIssue({ code: 'custom', path: ['end_time'], message: 'Jam selesai wajib diisi.' })
      }
      if (data.start_time && data.end_time && data.end_time <= data.start_time) {
        ctx.addIssue({ code: 'custom', path: ['end_time'], message: 'Jam selesai harus lebih besar dari jam mulai.' })
      }
    }
  })

function OverrideFormModal({ isOpen, onClose, isAdmin, doctors, selectedDoctorId }) {
  const queryClient = useQueryClient()
  const toast = useToast()

  const {
    register,
    control,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(overrideSchema),
    defaultValues: {
      doctor_id: isAdmin ? String(selectedDoctorId || '') : '',
      date: '',
      type: 'off',
      start_time: '09:00',
      end_time: '13:00',
      reason: '',
    },
  })

  const selectedType = useWatch({ control, name: 'type' })

  const mutation = useMutation({
    mutationFn: (payload) => schedulesApi.createOverride(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-schedule-overrides'] })
      toast.success(res?.message || 'Pengajuan perubahan jadwal berhasil disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan perubahan jadwal', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    if (isAdmin && !values.doctor_id) {
      setError('doctor_id', { type: 'manual', message: 'Dokter wajib dipilih.' })
      return
    }

    const payload = {
      date: values.date,
      type: values.type,
      reason: values.reason.trim(),
    }
    if (isAdmin) {
      payload.doctor_id = Number(values.doctor_id)
    }
    if (values.type === 'custom_hours') {
      payload.start_time = values.start_time
      payload.end_time = values.end_time
    }
    mutation.mutate(payload)
  }

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isAdmin ? 'Tetapkan Libur / Jam Khusus Dokter' : 'Ajukan Izin Libur / Perubahan Jam'}
      subtitle={
        isAdmin
          ? 'Perubahan yang dibuat Admin langsung berlaku dan divalidasi terhadap booking aktif.'
          : 'Pengajuan akan masuk status Menunggu hingga disetujui oleh Admin.'
      }
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        {isAdmin ? (
          <Select label="Dokter" error={errors.doctor_id?.message} {...register('doctor_id')}>
            <option value="">-- Pilih Dokter --</option>
            {doctors.map((doc) => (
              <option key={doc.id} value={doc.id}>
                {doc.name}
              </option>
            ))}
          </Select>
        ) : null}

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input label="Tanggal" type="date" min={getTodayDateInput()} error={errors.date?.message} {...register('date')} />
          <Select label="Jenis Perubahan" error={errors.type?.message} {...register('type')}>
            <option value="off">Libur / Izin Penuh</option>
            <option value="custom_hours">Jam Praktik Khusus</option>
          </Select>
        </div>

        {selectedType === 'custom_hours' ? (
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <Input label="Jam Mulai Khusus" type="time" error={errors.start_time?.message} {...register('start_time')} />
            <Input label="Jam Selesai Khusus" type="time" error={errors.end_time?.message} {...register('end_time')} />
          </div>
        ) : null}

        <Textarea label="Alasan" rows={3} error={errors.reason?.message} {...register('reason')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isAdmin ? 'Simpan & Terapkan' : 'Kirim Pengajuan'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

function ReviewOverrideModal({ isOpen, onClose, target, decision }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [notes, setNotes] = useState('')
  const isApprove = decision === 'approved'

  const mutation = useMutation({
    mutationFn: () =>
      schedulesApi.reviewOverride(target.id, {
        status: decision,
        review_notes: notes.trim() || null,
      }),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-schedule-overrides'] })
      toast.success(res?.message || 'Pengajuan berhasil diproses.')
      onClose()
    },
    onError: (err) => toast.error('Gagal memproses pengajuan', extractApiError(err).message),
  })

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isApprove ? 'Setujui Pengajuan Izin Dokter?' : 'Tolak Pengajuan Izin Dokter?'}
      subtitle={`${target?.doctor?.name || 'Dokter'} • ${target?.date ? formatDate(target.date) : ''}`}
    >
      <div className="space-y-4">
        <div className="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs text-slate-700">
          <p className="font-semibold text-slate-900">
            {target?.type === 'off'
              ? 'Libur / Izin Penuh'
              : `Jam Khusus (${target?.start_time || ''} – ${target?.end_time || ''})`}
          </p>
          <p className="mt-1">Alasan: {target?.reason}</p>
        </div>

        <Textarea
          label="Catatan Admin (Opsional)"
          rows={2}
          value={notes}
          onChange={(e) => setNotes(e.target.value)}
          placeholder={isApprove ? 'Contoh: Disetujui, pasien sudah dikoordinasikan.' : 'Contoh: Belum ada dokter pengganti.'}
        />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button
            variant={isApprove ? 'primary' : 'danger'}
            loading={mutation.isPending}
            onClick={() => mutation.mutate()}
          >
            {isApprove ? 'Ya, Setujui' : 'Ya, Tolak'}
          </Button>
        </div>
      </div>
    </Modal>
  )
}

export function ScheduleOverridesPanel({
  overrides,
  isLoading,
  isAdmin,
  doctors,
  selectedDoctorId,
  statusFilter,
  onChangeStatusFilter,
}) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [formOpen, setFormOpen] = useState(false)
  const [reviewState, setReviewState] = useState({ open: false, target: null, decision: 'approved' })
  const [deleteTarget, setDeleteTarget] = useState(null)

  const deleteMutation = useMutation({
    mutationFn: (id) => schedulesApi.deleteOverride(id),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-schedule-overrides'] })
      toast.success(res?.message || 'Data izin berhasil dihapus.')
      setDeleteTarget(null)
    },
    onError: (err) => toast.error('Gagal menghapus data izin', extractApiError(err).message),
  })

  return (
    <Card>
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
        <div className="flex flex-wrap items-center gap-3">
          <Select
            aria-label="Filter status pengajuan izin"
            value={statusFilter}
            onChange={(e) => onChangeStatusFilter(e.target.value)}
            className="w-48"
          >
            <option value="">Semua Status</option>
            <option value="pending">Menunggu Persetujuan</option>
            <option value="approved">Disetujui</option>
            <option value="rejected">Ditolak</option>
          </Select>
        </div>

        <Button size="sm" onClick={() => setFormOpen(true)}>
          <Plus className="h-4 w-4" />
          {isAdmin ? 'Tetapkan Libur / Jam Khusus' : 'Ajukan Izin / Ubah Jam'}
        </Button>
      </div>

      {isLoading ? (
        <div className="flex justify-center py-12">
          <Spinner />
        </div>
      ) : overrides.length === 0 ? (
        <div className="p-6">
          <EmptyState
            icon={<CalendarOff className="h-6 w-6" />}
            title="Belum Ada Data Izin atau Jadwal Khusus"
            description={
              isAdmin
                ? 'Pengajuan izin dari dokter atau jadwal khusus yang Anda tetapkan akan tampil di sini.'
                : 'Ajukan izin libur atau perubahan jam praktik tanggal tertentu agar Admin dapat meninjau.'
            }
          />
        </div>
      ) : (
        <div className="divide-y divide-slate-100">
          {overrides.map((item) => {
            const meta = OVERRIDE_STATUS_META[item.status] || { label: item.status, variant: 'slate' }
            const canDelete = isAdmin || item.status === 'pending'

            return (
              <div key={item.id} className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="text-sm font-bold text-slate-900">{formatDate(item.date)}</span>
                    <Badge variant={meta.variant}>{meta.label}</Badge>
                    <Badge variant={item.type === 'off' ? 'rose' : 'indigo'}>
                      {item.type === 'off' ? 'Libur Penuh' : `Jam Khusus ${item.start_time}–${item.end_time}`}
                    </Badge>
                  </div>
                  {isAdmin && item.doctor ? (
                    <p className="text-xs font-semibold text-slate-700">{item.doctor.name}</p>
                  ) : null}
                  <p className="text-xs text-slate-600">{item.reason}</p>
                  {item.review_notes ? (
                    <p className="text-xs italic text-slate-500">Catatan Admin: {item.review_notes}</p>
                  ) : null}
                </div>

                <div className="flex shrink-0 flex-wrap items-center gap-2">
                  {isAdmin && item.status === 'pending' ? (
                    <>
                      <Button
                        size="sm"
                        variant="outline"
                        className="border-emerald-200 text-emerald-700 hover:bg-emerald-50"
                        onClick={() => setReviewState({ open: true, target: item, decision: 'approved' })}
                      >
                        <CheckCircle2 className="h-3.5 w-3.5" />
                        Setujui
                      </Button>
                      <Button
                        size="sm"
                        variant="outline"
                        className="border-rose-200 text-rose-700 hover:bg-rose-50"
                        onClick={() => setReviewState({ open: true, target: item, decision: 'rejected' })}
                      >
                        <XCircle className="h-3.5 w-3.5" />
                        Tolak
                      </Button>
                    </>
                  ) : null}

                  {canDelete ? (
                    <Button
                      size="sm"
                      variant="ghost"
                      aria-label={isAdmin ? 'Hapus perubahan jadwal' : 'Batalkan pengajuan izin'}
                      className="text-rose-600 hover:bg-rose-50"
                      onClick={() => setDeleteTarget(item)}
                    >
                      <Trash2 className="h-3.5 w-3.5" />
                    </Button>
                  ) : null}
                </div>
              </div>
            )
          })}
        </div>
      )}

      <OverrideFormModal
        key={`${formOpen ? 'open' : 'closed'}-${selectedDoctorId || 'self'}`}
        isOpen={formOpen}
        onClose={() => setFormOpen(false)}
        isAdmin={isAdmin}
        doctors={doctors}
        selectedDoctorId={selectedDoctorId}
      />

      {reviewState.target ? (
        <ReviewOverrideModal
          key={`${reviewState.open ? 'open' : 'closed'}-${reviewState.target.id}-${reviewState.decision}`}
          isOpen={reviewState.open}
          onClose={() => setReviewState({ open: false, target: null, decision: 'approved' })}
          target={reviewState.target}
          decision={reviewState.decision}
        />
      ) : null}

      <ConfirmDialog
        isOpen={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        loading={deleteMutation.isPending}
        title={isAdmin ? 'Hapus Perubahan Jadwal?' : 'Batalkan Pengajuan Izin?'}
        description={`Data izin/jadwal tanggal ${deleteTarget?.date ? formatDate(deleteTarget.date) : ''} akan dihapus.`}
        confirmText="Ya, Hapus"
        onConfirm={() => deleteTarget?.id && deleteMutation.mutate(deleteTarget.id)}
      />
    </Card>
  )
}
