import { useEffect, useRef, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarClock, Plus, XCircle } from 'lucide-react'
import { useForm, useWatch } from 'react-hook-form'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { portalApi } from '@/api/portal'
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
import { useToast } from '@/hooks/useToast'
import {
  formatCurrency,
  formatDate,
  formatTimeShort,
  getMaxBookingDateInput,
  getNowTimeInput,
  getTodayDateInput,
} from '@/lib/format'
import { BOOKING_STATUS_META } from '@/lib/status'

const EMPTY_ARRAY = []

const bookingSchema = z
  .object({
    pet_id: z.string().min(1, 'Hewan wajib dipilih.'),
    service_id: z.string().min(1, 'Layanan wajib dipilih.'),
    doctor_id: z.string().min(1, 'Dokter wajib dipilih.'),
    booking_date: z
      .string()
      .min(1, 'Tanggal wajib diisi.')
      .refine((val) => val >= getTodayDateInput(), 'Tanggal janji temu tidak boleh di masa lalu.')
      .refine((val) => val <= getMaxBookingDateInput(6), 'Tanggal janji temu maksimal 6 bulan ke depan.'),
    start_time: z.string().regex(/^\d{2}:\d{2}$/, 'Silakan pilih salah satu slot jam praktik yang tersedia.'),
    complaint: z.string().max(1000).optional(),
  })
  .superRefine((data, ctx) => {
    if (data.booking_date === getTodayDateInput() && data.start_time <= getNowTimeInput()) {
      ctx.addIssue({
        code: 'custom',
        path: ['start_time'],
        message: 'Jam mulai untuk hari ini harus lebih besar dari waktu sekarang.',
      })
    }
  })

function PortalBookingModal({ isOpen, onClose, pets, services, doctors, initialPrefill }) {
  const queryClient = useQueryClient()
  const toast = useToast()

  const wasOpenRef = useRef(false)
  const appliedPrefillRef = useRef({ pet: false, service: false, doctor: false })
  const {
    register,
    control,
    handleSubmit,
    reset,
    getValues,
    setValue,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(bookingSchema),
    defaultValues: {
      pet_id: '',
      service_id: '',
      doctor_id: '',
      booking_date: getTodayDateInput(),
      start_time: '',
      complaint: '',
    },
  })

  useEffect(() => {
    if (isOpen && !wasOpenRef.current) {
      appliedPrefillRef.current = { pet: false, service: false, doctor: false }
      reset({
        pet_id: initialPrefill?.pet_id || (pets[0]?.id ? String(pets[0].id) : ''),
        service_id: initialPrefill?.service_id || '',
        doctor_id: initialPrefill?.doctor_id || '',
        booking_date: getTodayDateInput(),
        start_time: '',
        complaint: initialPrefill?.complaint || '',
      })
    }
    wasOpenRef.current = isOpen
  }, [isOpen, pets, reset, initialPrefill])

  const selectedDoctorId = useWatch({ control, name: 'doctor_id' })
  const selectedServiceId = useWatch({ control, name: 'service_id' })
  const selectedDate = useWatch({ control, name: 'booking_date' })
  const selectedStartTime = useWatch({ control, name: 'start_time' })

  const serviceField = register('service_id')
  const doctorField = register('doctor_id')
  const dateField = register('booking_date')

  useEffect(() => {
    if (!isOpen) return

    if (initialPrefill?.pet_id && !appliedPrefillRef.current.pet && pets.some((p) => String(p.id) === String(initialPrefill.pet_id))) {
      setValue('pet_id', String(initialPrefill.pet_id))
      appliedPrefillRef.current.pet = true
    } else if (!getValues('pet_id') && pets[0]?.id) {
      setValue('pet_id', String(pets[0].id))
    }

    if (
      initialPrefill?.service_id &&
      !appliedPrefillRef.current.service &&
      services.some((s) => String(s.id) === String(initialPrefill.service_id))
    ) {
      setValue('service_id', String(initialPrefill.service_id))
      appliedPrefillRef.current.service = true
    }

    if (
      initialPrefill?.doctor_id &&
      !appliedPrefillRef.current.doctor &&
      doctors.some((d) => String(d.id) === String(initialPrefill.doctor_id))
    ) {
      setValue('doctor_id', String(initialPrefill.doctor_id))
      appliedPrefillRef.current.doctor = true
    }
  }, [isOpen, pets, services, doctors, initialPrefill, getValues, setValue])

  const mutation = useMutation({
    mutationFn: (payload) => portalApi.createBooking(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['portal-bookings'] })
      queryClient.invalidateQueries({ queryKey: ['doctor-available-slots'] })
      toast.success(res?.message || 'Janji temu berhasil dibuat.')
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
    })
  }

  return (
    <Modal isOpen={isOpen} onClose={onClose} preventClose={mutation.isPending} title="Buat Janji Temu Dokter">
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        {pets.length === 0 ? (
          <div className="rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
            Anda belum memiliki data hewan peliharaan.{' '}
            <Link to="/portal/pets" onClick={onClose} className="font-bold underline hover:text-amber-700">
              Daftarkan hewan terlebih dahulu
            </Link>{' '}
            sebelum membuat janji temu.
          </div>
        ) : null}
        <Select label="Pilih Hewan" error={errors.pet_id?.message} {...register('pet_id')}>
          <option value="">-- Pilih Hewan --</option>
          {pets.map((p) => (
            <option key={p.id} value={p.id}>
              {p.name}
            </option>
          ))}
        </Select>
        <Select
          label="Layanan Klinik"
          error={errors.service_id?.message}
          {...serviceField}
          onChange={(e) => {
            serviceField.onChange(e)
            setValue('start_time', '')
          }}
        >
          <option value="">-- Pilih Layanan --</option>
          {services.map((s) => (
            <option key={s.id} value={s.id}>
              {s.name} ({s.duration_minutes} mnt • {formatCurrency(s.price)})
            </option>
          ))}
        </Select>
        <Select
          label="Dokter Hewan"
          error={errors.doctor_id?.message}
          {...doctorField}
          onChange={(e) => {
            doctorField.onChange(e)
            setValue('start_time', '')
          }}
        >
          <option value="">-- Pilih Dokter --</option>
          {doctors.map((d) => {
            const days = formatDoctorDaysCompact(d.schedules)
            return (
              <option key={d.id} value={d.id}>
                {d.name} {d.specialization ? `(${d.specialization})` : ''}
                {days ? ` • ${days}` : ''}
              </option>
            )
          })}
        </Select>
        <Input
          label="Tanggal"
          type="date"
          min={getTodayDateInput()}
          max={getMaxBookingDateInput(6)}
          error={errors.booking_date?.message}
          {...dateField}
          onChange={(e) => {
            dateField.onChange(e)
            setValue('start_time', '')
          }}
        />
        <input type="hidden" {...register('start_time')} />
        <DoctorSlotPicker
          cacheScope="portal"
          doctorId={selectedDoctorId}
          serviceId={selectedServiceId}
          date={selectedDate}
          selectedTime={selectedStartTime}
          onSelectTime={(time) => setValue('start_time', time, { shouldValidate: true })}
          fetchSlots={portalApi.getDoctorAvailableSlots}
          error={errors.start_time?.message}
        />
        <Textarea label="Keluhan (Opsional)" rows={2} error={errors.complaint?.message} {...register('complaint')} />
        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            Buat Janji Temu
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function PortalBookingsPage() {
  const toast = useToast()
  const location = useLocation()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [statusFilter, setStatusFilter] = useState('')
  const [page, setPage] = useState(1)
  const [aiPrefill, setAiPrefill] = useState(() => location.state?.aiPrefill ?? null)
  const [createOpen, setCreateOpen] = useState(() => Boolean(location.state?.aiPrefill))
  const [cancelConfirm, setCancelConfirm] = useState({ open: false, item: null })

  useEffect(() => {
    if (location.state?.aiPrefill) {
      navigate(location.pathname, { replace: true, state: null })
    }
  }, [location.pathname, location.state, navigate])

  const bookingsQuery = useQuery({
    queryKey: ['portal-bookings', { status: statusFilter, page }],
    queryFn: () =>
      portalApi.listBookings({
        status: statusFilter || undefined,
        page,
        per_page: 10,
      }),
  })
  const petsQuery = useQuery({ queryKey: ['portal-pets', 'dropdown'], queryFn: () => portalApi.listPets({ per_page: 100 }) })
  const servicesQuery = useQuery({ queryKey: ['portal-services'], queryFn: () => portalApi.listServices() })
  const doctorsQuery = useQuery({ queryKey: ['portal-doctors'], queryFn: () => portalApi.listDoctors() })

  const cancelMutation = useMutation({
    mutationFn: (id) => portalApi.cancelBooking(id),
    onSuccess: (res) => {
      if (statusFilter && statusFilter !== 'cancelled' && bookings.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['portal-bookings'] })
      toast.success(res?.message || 'Janji temu dibatalkan.')
      setCancelConfirm({ open: false, item: null })
    },
    onError: (err) => toast.error('Gagal membatalkan booking', extractApiError(err).message),
  })

  const bookings = bookingsQuery.data?.data ?? []
  const meta = bookingsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Janji Temu (Booking) Saya"
        subtitle="Jadwalkan pemeriksaan hewan secara mandiri dengan deteksi jadwal anti-bentrok."
        actions={
          <Button size="sm" onClick={() => setCreateOpen(true)}>
            <Plus className="h-4 w-4" />
            Buat Booking
          </Button>
        }
      />

      <Card>
        <div className="flex items-center justify-between border-b border-slate-100 p-4">
          <p className="text-xs font-semibold text-slate-500">Daftar riwayat janji temu Anda</p>
          <div className="w-44">
            <Select
              aria-label="Filter status janji temu"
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
        </div>
        {bookingsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : bookingsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState error={bookingsQuery.error} title="Gagal memuat booking" onRetry={() => bookingsQuery.refetch()} />
          </div>
        ) : bookings.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<CalendarClock className="h-6 w-6" />}
              title="Belum Ada Janji Temu"
              description="Klik Buat Booking untuk menjadwalkan kunjungan ke klinik."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Kode & Jadwal</th>
                  <th className="px-5 py-3">Hewan & Layanan</th>
                  <th className="px-5 py-3">Dokter</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {bookings.map((b) => {
                  const st = BOOKING_STATUS_META[b.status] || { label: b.status, variant: 'slate' }
                  const canCancel = b.status === 'pending' || b.status === 'confirmed'
                  return (
                    <tr key={b.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5">
                        <p className="font-mono text-xs font-bold text-teal-700">{b.code}</p>
                        <p className="text-xs text-slate-600">
                          {formatDate(b.booking_date)} • {formatTimeShort(b.start_time)}–{formatTimeShort(b.end_time)}
                        </p>
                      </td>
                      <td className="px-5 py-3.5">
                        <p className="font-bold text-slate-900">{b.pet?.name || '-'}</p>
                        <p className="text-xs text-slate-500">
                          {b.service?.name || '-'} ({formatCurrency(b.price ?? b.service?.price)})
                        </p>
                      </td>
                      <td className="px-5 py-3.5 text-xs text-slate-700">{b.doctor?.name || '-'}</td>
                      <td className="px-5 py-3.5">
                        <Badge variant={st.variant}>{st.label}</Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        {canCancel ? (
                          <Button
                            variant="ghost"
                            size="sm"
                            className="text-rose-600 hover:bg-rose-50"
                            onClick={() => setCancelConfirm({ open: true, item: b })}
                          >
                            <XCircle className="h-3.5 w-3.5" />
                            Batalkan
                          </Button>
                        ) : (
                          <span className="text-xs text-slate-400">-</span>
                        )}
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

      <PortalBookingModal
        isOpen={createOpen}
        onClose={() => {
          setCreateOpen(false)
          setAiPrefill(null)
        }}
        pets={petsQuery.data?.data ?? EMPTY_ARRAY}
        services={servicesQuery.data?.data ?? EMPTY_ARRAY}
        doctors={doctorsQuery.data?.data ?? EMPTY_ARRAY}
        initialPrefill={aiPrefill}
      />

      <ConfirmDialog
        isOpen={cancelConfirm.open}
        onClose={() => setCancelConfirm({ open: false, item: null })}
        loading={cancelMutation.isPending}
        title="Batalkan Janji Temu?"
        description={`Batalkan booking ${cancelConfirm.item?.code || ''}?`}
        confirmText="Ya, Batalkan"
        onConfirm={() => cancelConfirm.item?.id && cancelMutation.mutate(cancelConfirm.item.id)}
      />
    </div>
  )
}
