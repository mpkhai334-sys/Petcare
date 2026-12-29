import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarClock, CheckCircle2, Play, Plus, Search, XCircle } from 'lucide-react'
import { useForm, useWatch } from 'react-hook-form'
import { z } from 'zod'
import { bookingsApi } from '@/api/bookings'
import { extractApiError } from '@/api/client'
import { doctorsApi, petsApi, servicesApi } from '@/api/masterData'
import { schedulesApi } from '@/api/schedules'
import { DoctorSlotPicker } from '@/components/schedules/DoctorSlotPicker'
import { formatDoctorDaysCompact } from '@/components/schedules/scheduleHelpers'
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
import { formatCurrency, formatDate, formatTimeShort, getTodayDateInput } from '@/lib/format'
import { BOOKING_STATUS_META } from '@/lib/status'

const bookingSchema = z.object({
  pet_id: z.string().min(1, 'Pasien hewan wajib dipilih.'),
  service_id: z.string().min(1, 'Layanan wajib dipilih.'),
  doctor_id: z.string().min(1, 'Dokter pemeriksa wajib dipilih.'),
  booking_date: z
    .string()
    .min(1, 'Tanggal booking wajib diisi.')
    .refine((val) => val >= getTodayDateInput(), 'Tanggal booking tidak boleh di masa lalu.')
    .refine((val) => val <= '2100-12-31', 'Tanggal booking tidak valid.'),
  start_time: z.string().regex(/^\d{2}:\d{2}$/, 'Silakan pilih salah satu slot jam yang tersedia.'),
  complaint: z.string().max(1000).optional(),
  notes: z.string().max(1000).optional(),
})

function CreateBookingModal({ isOpen, onClose, pets, services, doctors, currentUser, isDoctor }) {
  const queryClient = useQueryClient()
  const toast = useToast()

  const {
    register,
    control,
    handleSubmit,
    reset,
    setValue,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(bookingSchema),
    defaultValues: {
      pet_id: '',
      service_id: '',
      doctor_id: isDoctor ? String(currentUser?.id || '') : '',
      booking_date: getTodayDateInput(),
      start_time: '',
      complaint: '',
      notes: '',
    },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        pet_id: '',
        service_id: '',
        doctor_id: isDoctor ? String(currentUser?.id || '') : '',
        booking_date: getTodayDateInput(),
        start_time: '',
        complaint: '',
        notes: '',
      })
    }
  }, [isOpen, isDoctor, currentUser, reset])

  const selectedDoctorId = useWatch({ control, name: 'doctor_id' })
  const selectedServiceId = useWatch({ control, name: 'service_id' })
  const selectedDate = useWatch({ control, name: 'booking_date' })
  const selectedStartTime = useWatch({ control, name: 'start_time' })

  const serviceField = register('service_id')
  const doctorField = register('doctor_id')
  const dateField = register('booking_date')

  const mutation = useMutation({
    mutationFn: (payload) => bookingsApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['doctor-available-slots'] })
      toast.success(res?.message || 'Booking berhasil dibuat.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal membuat booking', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      pet_id: Number(values.pet_id),
      service_id: Number(values.service_id),
      doctor_id: Number(values.doctor_id),
      booking_date: values.booking_date,
      start_time: values.start_time,
      complaint: values.complaint?.trim() ? values.complaint.trim() : null,
      notes: values.notes?.trim() ? values.notes.trim() : null,
    })
  }

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title="Buat Booking Janji Temu"
      subtitle="Sistem otomatis memeriksa bentrok jadwal dokter sesuai durasi layanan."
      maxWidth="max-w-xl"
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Pasien Hewan" error={errors.pet_id?.message} {...register('pet_id')}>
          <option value="">-- Pilih Hewan & Pemilik --</option>
          {pets.map((pet) => (
            <option key={pet.id} value={pet.id}>
              {pet.name} — {pet.owner?.name || `Owner #${pet.owner_id}`}
            </option>
          ))}
        </Select>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Select
            label="Layanan Klinis"
            error={errors.service_id?.message}
            {...serviceField}
            onChange={(e) => {
              serviceField.onChange(e)
              setValue('start_time', '')
            }}
          >
            <option value="">-- Pilih Layanan --</option>
            {services
              .filter((srv) => srv.is_active)
              .map((srv) => (
                <option key={srv.id} value={srv.id}>
                  {srv.name} ({srv.duration_minutes}m • {formatCurrency(srv.price)})
                </option>
              ))}
          </Select>

          {isDoctor ? (
            <div className="space-y-1.5">
              <label className="block text-sm font-semibold text-slate-700">Dokter Pemeriksa</label>
              <input type="hidden" {...doctorField} />
              <div className="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-medium text-slate-700">
                {currentUser?.name || 'Dokter Aktif'}
              </div>
            </div>
          ) : (
            <Select
              label="Dokter Pemeriksa"
              error={errors.doctor_id?.message}
              {...doctorField}
              onChange={(e) => {
                doctorField.onChange(e)
                setValue('start_time', '')
              }}
            >
              <option value="">-- Pilih Dokter --</option>
              {doctors.map((doc) => {
                const days = formatDoctorDaysCompact(doc.schedules)
                return (
                  <option key={doc.id} value={doc.id}>
                    {doc.name}
                    {days ? ` (${days})` : ''}
                  </option>
                )
              })}
            </Select>
          )}
        </div>

        <Input
          label="Tanggal Booking"
          type="date"
          min={getTodayDateInput()}
          max="2100-12-31"
          error={errors.booking_date?.message}
          {...dateField}
          onChange={(e) => {
            dateField.onChange(e)
            setValue('start_time', '')
          }}
        />

        <input type="hidden" {...register('start_time')} />
        <DoctorSlotPicker
          cacheScope="staff"
          doctorId={selectedDoctorId}
          serviceId={selectedServiceId}
          date={selectedDate}
          selectedTime={selectedStartTime}
          onSelectTime={(time) => setValue('start_time', time, { shouldValidate: true })}
          fetchSlots={schedulesApi.getAvailableSlots}
          error={errors.start_time?.message}
        />

        <Textarea label="Keluhan Awal (Opsional)" rows={2} error={errors.complaint?.message} {...register('complaint')} />
        <Textarea label="Catatan Tambahan (Opsional)" rows={2} error={errors.notes?.message} {...register('notes')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            Simpan Booking
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function BookingsPage() {
  const { user, isDoctor } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [statusFilter, setStatusFilter] = useState('')
  const [dateFilter, setDateFilter] = useState('')
  const [page, setPage] = useState(1)
  const [createOpen, setCreateOpen] = useState(false)
  const [cancelConfirm, setCancelConfirm] = useState({ open: false, item: null })

  const bookingsQuery = useQuery({
    queryKey: ['bookings', { search, status: statusFilter, date: dateFilter, page }],
    queryFn: () =>
      bookingsApi.list({
        search: search || undefined,
        status: statusFilter || undefined,
        date: dateFilter || undefined,
        page,
        per_page: 10,
      }),
  })

  const petsQuery = useQuery({
    queryKey: ['pets', 'dropdown'],
    queryFn: () => petsApi.list({ per_page: 100 }),
  })

  const servicesQuery = useQuery({
    queryKey: ['services', 'dropdown', 'active'],
    queryFn: () => servicesApi.list({ is_active: 1, per_page: 100 }),
  })

  const doctorsQuery = useQuery({
    queryKey: ['doctors', 'active'],
    queryFn: () => doctorsApi.list({ is_active: 1, per_page: 100 }),
    enabled: !isDoctor,
  })

  const statusMutation = useMutation({
    mutationFn: ({ id, status }) => bookingsApi.updateStatus(id, status),
    onSuccess: (res, vars) => {
      if (statusFilter && statusFilter !== vars.status && bookings.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      toast.success(res?.message || 'Status booking diperbarui.')
    },
    onError: (err) => toast.error('Gagal memperbarui status', extractApiError(err).message),
  })

  const cancelMutation = useMutation({
    mutationFn: (id) => bookingsApi.cancel(id),
    onSuccess: (res) => {
      if (statusFilter && statusFilter !== 'cancelled' && bookings.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['bookings'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      toast.success(res?.message || 'Booking dibatalkan.')
      setCancelConfirm({ open: false, item: null })
    },
    onError: (err) => toast.error('Gagal membatalkan booking', extractApiError(err).message),
  })

  const bookings = bookingsQuery.data?.data ?? []
  const meta = bookingsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Booking Janji Temu"
        subtitle={
          isDoctor
            ? 'Kelola daftar janji temu pemeriksaan yang ditugaskan kepada Anda.'
            : 'Kelola seluruh penjadwalan janji temu pasien & deteksi bentrok dokter.'
        }
        actions={
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus className="h-4 w-4" />
            Buat Booking
          </Button>
        }
      />

      <Card>
        <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
          <div className="w-full sm:max-w-xs">
            <Input
              aria-label="Cari booking"
              placeholder="Cari kode booking, hewan, pemilik..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
              leftIcon={<Search className="h-4 w-4" />}
            />
          </div>
          <div className="w-40">
            <Select
              aria-label="Filter status booking"
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value)
                setPage(1)
              }}
            >
              <option value="">Semua Status</option>
              <option value="pending">Menunggu</option>
              <option value="confirmed">Terkonfirmasi</option>
              <option value="in_progress">Berlangsung</option>
              <option value="done">Selesai</option>
              <option value="cancelled">Dibatalkan</option>
            </Select>
          </div>
          <div className="w-44">
            <Input
              type="date"
              aria-label="Filter tanggal booking"
              value={dateFilter}
              onChange={(e) => {
                setDateFilter(e.target.value)
                setPage(1)
              }}
            />
          </div>
        </div>

        {bookingsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : bookingsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState
              error={bookingsQuery.error}
              title="Gagal memuat data booking"
              onRetry={() => bookingsQuery.refetch()}
            />
          </div>
        ) : bookings.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<CalendarClock className="h-6 w-6" />}
              title="Belum Ada Data Booking"
              description="Buat janji temu baru untuk menjadwalkan pemeriksaan pasien."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Kode & Jadwal</th>
                  <th className="px-5 py-3">Pasien & Pemilik</th>
                  <th className="px-5 py-3">Layanan</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {bookings.map((bk) => {
                  const st = BOOKING_STATUS_META[bk.status] || { label: bk.status, variant: 'slate' }
                  return (
                    <tr key={bk.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5">
                        <p className="font-mono text-xs font-bold text-teal-700">{bk.code}</p>
                        <p className="mt-0.5 text-xs text-slate-600">
                          {formatDate(bk.booking_date)} • {formatTimeShort(bk.start_time)}–{formatTimeShort(bk.end_time)}
                        </p>
                      </td>
                      <td className="px-5 py-3.5">
                        <p className="font-bold text-slate-900">{bk.pet?.name || '-'}</p>
                        <p className="text-xs text-slate-500">{bk.owner?.name || '-'}</p>
                      </td>
                      <td className="px-5 py-3.5">
                        <p className="font-medium text-slate-800">{bk.service?.name || '-'}</p>
                        <p className="text-xs text-slate-500">{formatCurrency(bk.price ?? bk.service?.price)}</p>
                      </td>
                      <td className="px-5 py-3.5 text-xs text-slate-700">{bk.doctor?.name || '-'}</td>
                      <td className="px-5 py-3.5">
                        <Badge variant={st.variant}>{st.label}</Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        <div className="inline-flex flex-wrap justify-end gap-1">
                          {bk.status === 'pending' ? (
                            <Button
                              variant="outline"
                              size="sm"
                              disabled={statusMutation.isPending}
                              onClick={() => statusMutation.mutate({ id: bk.id, status: 'confirmed' })}
                            >
                              <CheckCircle2 className="h-3.5 w-3.5 text-indigo-600" />
                              Konfirmasi
                            </Button>
                          ) : null}
                          {bk.status === 'confirmed' ? (
                            <Button
                              variant="outline"
                              size="sm"
                              disabled={statusMutation.isPending}
                              onClick={() => statusMutation.mutate({ id: bk.id, status: 'in_progress' })}
                            >
                              <Play className="h-3.5 w-3.5 text-teal-600" />
                              Mulai
                            </Button>
                          ) : null}
                          {bk.status === 'in_progress' && isDoctor ? (
                            <Button
                              variant="outline"
                              size="sm"
                              disabled={statusMutation.isPending}
                              onClick={() => statusMutation.mutate({ id: bk.id, status: 'done' })}
                            >
                              <CheckCircle2 className="h-3.5 w-3.5 text-emerald-600" />
                              Selesai
                            </Button>
                          ) : null}
                          {bk.status === 'pending' || bk.status === 'confirmed' ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              disabled={statusMutation.isPending || cancelMutation.isPending}
                              aria-label={`Batalkan booking ${bk.code}`}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setCancelConfirm({ open: true, item: bk })}
                            >
                              <XCircle className="h-3.5 w-3.5" />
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

      <CreateBookingModal
        isOpen={createOpen}
        onClose={() => setCreateOpen(false)}
        pets={petsQuery.data?.data ?? []}
        services={servicesQuery.data?.data ?? []}
        doctors={doctorsQuery.data?.data ?? []}
        currentUser={user}
        isDoctor={isDoctor}
      />

      <ConfirmDialog
        isOpen={cancelConfirm.open}
        onClose={() => setCancelConfirm({ open: false, item: null })}
        loading={cancelMutation.isPending}
        title="Batalkan Booking?"
        description={`Booking "${cancelConfirm.item?.code || ''}" akan diubah menjadi dibatalkan dan slot dokter dibebaskan.`}
        confirmText="Ya, Batalkan"
        onConfirm={() => cancelConfirm.item?.id && cancelMutation.mutate(cancelConfirm.item.id)}
      />
    </div>
  )
}
