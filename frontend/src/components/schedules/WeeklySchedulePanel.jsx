import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Clock, Edit2, Plus, Power, Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { schedulesApi } from '@/api/schedules'
import { WEEKDAYS } from '@/components/schedules/scheduleHelpers'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card } from '@/components/ui/Card'
import { ConfirmDialog } from '@/components/ui/ConfirmDialog'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { Select } from '@/components/ui/Select'
import { Spinner } from '@/components/ui/Spinner'
import { useToast } from '@/hooks/useToast'

const shiftSchema = z
  .object({
    day_of_week: z.string().min(1, 'Hari praktik wajib dipilih.'),
    start_time: z.string().regex(/^\d{2}:\d{2}$/, 'Format jam mulai harus JJ:MM.'),
    end_time: z.string().regex(/^\d{2}:\d{2}$/, 'Format jam selesai harus JJ:MM.'),
    slot_interval_minutes: z.string().min(1),
  })
  .refine((data) => data.end_time > data.start_time, {
    path: ['end_time'],
    message: 'Jam selesai harus lebih besar dari jam mulai.',
  })

function ShiftFormModal({ isOpen, onClose, doctorId, initialData }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEditing = Boolean(initialData?.id)

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(shiftSchema),
    defaultValues: {
      day_of_week: String(initialData?.day_of_week ?? 1),
      start_time: initialData?.start_time || '08:00',
      end_time: initialData?.end_time || '12:00',
      slot_interval_minutes: String(initialData?.slot_interval_minutes ?? 30),
    },
  })

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? schedulesApi.updateWeekly(initialData.id, payload) : schedulesApi.createWeekly(doctorId, payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-weekly-schedules', doctorId] })
      queryClient.invalidateQueries({ queryKey: ['doctors'] })
      toast.success(res?.message || 'Jadwal praktik dokter disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan shift jadwal', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      day_of_week: Number(values.day_of_week),
      start_time: values.start_time,
      end_time: values.end_time,
      slot_interval_minutes: Number(values.slot_interval_minutes),
    })
  }

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Shift Jadwal Praktik' : 'Tambah Shift Jadwal Praktik'}
      subtitle="Anda dapat menambahkan lebih dari satu shift per hari (misal shift pagi dan sore)."
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Hari Praktik" error={errors.day_of_week?.message} {...register('day_of_week')}>
          {WEEKDAYS.map((day) => (
            <option key={day.value} value={day.value}>
              {day.label}
            </option>
          ))}
        </Select>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input label="Jam Mulai" type="time" error={errors.start_time?.message} {...register('start_time')} />
          <Input label="Jam Selesai" type="time" error={errors.end_time?.message} {...register('end_time')} />
        </div>

        <Select
          label="Interval Slot Booking"
          error={errors.slot_interval_minutes?.message}
          {...register('slot_interval_minutes')}
        >
          <option value="15">Setiap 15 menit</option>
          <option value="20">Setiap 20 menit</option>
          <option value="30">Setiap 30 menit (Default)</option>
          <option value="45">Setiap 45 menit</option>
          <option value="60">Setiap 60 menit</option>
        </Select>

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Simpan Shift'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function WeeklySchedulePanel({ doctorId, schedules, isLoading, isAdmin }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [shiftModal, setShiftModal] = useState({ open: false, data: null })
  const [deleteTarget, setDeleteTarget] = useState(null)

  const toggleMutation = useMutation({
    mutationFn: (shift) => schedulesApi.updateWeekly(shift.id, { is_active: !shift.is_active }),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-weekly-schedules', doctorId] })
      queryClient.invalidateQueries({ queryKey: ['doctors'] })
      toast.success(res?.message || 'Status shift diperbarui.')
    },
    onError: (err) => toast.error('Gagal mengubah status shift', extractApiError(err).message),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => schedulesApi.deleteWeekly(id),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['doctor-weekly-schedules', doctorId] })
      queryClient.invalidateQueries({ queryKey: ['doctors'] })
      toast.success(res?.message || 'Shift dihapus.')
      setDeleteTarget(null)
    },
    onError: (err) => toast.error('Tidak dapat menghapus shift', extractApiError(err).message),
  })

  const groupedByDay = WEEKDAYS.map((day) => ({
    ...day,
    shifts: schedules.filter((s) => Number(s.day_of_week) === day.value),
  }))

  return (
    <Card>
      <div className="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 p-4">
        <div>
          <h2 className="text-base font-bold text-slate-900">Jadwal Praktik Rutin Mingguan</h2>
          <p className="text-xs text-slate-500">
            {isAdmin
              ? 'Atur hari dan jam praktik tetap dokter. Perubahan dicek terhadap booking aktif.'
              : 'Jadwal rutin ditetapkan oleh Admin. Ajukan izin pada tab Izin & Perubahan Jadwal jika berhalangan.'}
          </p>
        </div>
        {isAdmin && doctorId ? (
          <Button size="sm" onClick={() => setShiftModal({ open: true, data: null })}>
            <Plus className="h-4 w-4" />
            Tambah Shift
          </Button>
        ) : null}
      </div>

      {isLoading ? (
        <div className="flex justify-center py-12">
          <Spinner />
        </div>
      ) : (
        <div className="divide-y divide-slate-100">
          {groupedByDay.map((day) => (
            <div key={day.value} className="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
              <div className="w-32 shrink-0">
                <p className="text-sm font-bold text-slate-900">{day.label}</p>
                <p className="text-xs text-slate-500">
                  {day.shifts.some((s) => s.is_active) ? `${day.shifts.filter((s) => s.is_active).length} shift aktif` : 'Libur'}
                </p>
              </div>

              <div className="flex flex-1 flex-wrap items-center gap-2">
                {day.shifts.length === 0 ? (
                  <span className="text-xs italic text-slate-400">Tidak ada jadwal praktik</span>
                ) : (
                  day.shifts.map((shift) => (
                    <div
                      key={shift.id}
                      className={`inline-flex items-center gap-2 rounded-xl border px-3 py-2 text-xs ${
                        shift.is_active
                          ? 'border-teal-200 bg-teal-50/70 text-teal-900'
                          : 'border-slate-200 bg-slate-100 text-slate-500'
                      }`}
                    >
                      <Clock aria-hidden="true" className="h-3.5 w-3.5 shrink-0" />
                      <span className="font-bold">
                        {shift.start_time} – {shift.end_time}
                      </span>
                      <Badge variant={shift.is_active ? 'teal' : 'slate'}>{shift.slot_interval_minutes}m</Badge>
                      {!shift.is_active ? <Badge variant="slate">Nonaktif</Badge> : null}

                      {isAdmin ? (
                        <div className="ml-1 inline-flex items-center gap-1 border-l border-slate-200/80 pl-1.5">
                          <button
                            type="button"
                            aria-label={shift.is_active ? `Nonaktifkan shift ${day.label}` : `Aktifkan shift ${day.label}`}
                            disabled={toggleMutation.isPending}
                            onClick={() => toggleMutation.mutate(shift)}
                            className="rounded-lg p-1 text-slate-600 transition hover:bg-white hover:text-teal-700"
                          >
                            <Power className="h-3.5 w-3.5" />
                          </button>
                          <button
                            type="button"
                            aria-label={`Ubah shift ${day.label}`}
                            onClick={() => setShiftModal({ open: true, data: shift })}
                            className="rounded-lg p-1 text-slate-600 transition hover:bg-white hover:text-indigo-700"
                          >
                            <Edit2 className="h-3.5 w-3.5" />
                          </button>
                          <button
                            type="button"
                            aria-label={`Hapus shift ${day.label}`}
                            onClick={() => setDeleteTarget(shift)}
                            className="rounded-lg p-1 text-rose-600 transition hover:bg-rose-50"
                          >
                            <Trash2 className="h-3.5 w-3.5" />
                          </button>
                        </div>
                      ) : null}
                    </div>
                  ))
                )}
              </div>
            </div>
          ))}
        </div>
      )}

      {isAdmin ? (
        <>
          <ShiftFormModal
            key={`${shiftModal.open ? 'open' : 'closed'}-${shiftModal.data?.id ?? 'new'}-${doctorId}`}
            isOpen={shiftModal.open}
            onClose={() => setShiftModal({ open: false, data: null })}
            doctorId={doctorId}
            initialData={shiftModal.data}
          />

          <ConfirmDialog
            isOpen={Boolean(deleteTarget)}
            onClose={() => setDeleteTarget(null)}
            loading={deleteMutation.isPending}
            title="Hapus Shift Jadwal?"
            description={`Hapus shift ${deleteTarget?.day_label || ''} (${deleteTarget?.start_time || ''}–${deleteTarget?.end_time || ''})?`}
            confirmText="Ya, Hapus"
            onConfirm={() => deleteTarget?.id && deleteMutation.mutate(deleteTarget.id)}
          />
        </>
      ) : null}
    </Card>
  )
}
