import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { DoorOpen, Edit2, Plus, Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { bookingsApi } from '@/api/bookings'
import { extractApiError } from '@/api/client'
import { roomsApi } from '@/api/masterData'
import { reservationsApi } from '@/api/reservations'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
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
import { formatDateTime, getTodayDateInput } from '@/lib/format'
import { RESERVATION_STATUS_META } from '@/lib/status'

function buildReservationSchema(isDoctor) {
  return z
    .object({
      room_id: z.string().min(1, 'Ruangan wajib dipilih.'),
      booking_id: isDoctor
        ? z.string().min(1, 'Dokter wajib menautkan reservasi ruangan ke booking miliknya sendiri.')
        : z.string().optional(),
      start_at: z.string().min(1, 'Waktu mulai wajib diisi.'),
      end_at: z.string().min(1, 'Waktu selesai wajib diisi.'),
      notes: z.string().max(2000).optional(),
    })
    .refine((v) => new Date(v.end_at) > new Date(v.start_at), {
      path: ['end_at'],
      message: 'Waktu selesai harus lebih besar dari waktu mulai.',
    })
}

function toLocalDatetimeInput(iso) {
  if (!iso) return ''
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return String(iso).slice(0, 16)
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`
}

function ReservationFormModal({ isOpen, onClose, initialData, rooms, bookings, isDoctor }) {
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
    resolver: zodResolver(buildReservationSchema(isDoctor)),
    defaultValues: { room_id: '', booking_id: '', start_at: '', end_at: '', notes: '' },
  })

  useEffect(() => {
    if (isOpen) {
      const today = getTodayDateInput()
      reset({
        room_id: initialData?.room_id ? String(initialData.room_id) : '',
        booking_id: initialData?.booking_id ? String(initialData.booking_id) : '',
        start_at: initialData?.start_at ? toLocalDatetimeInput(initialData.start_at) : `${today}T09:00`,
        end_at: initialData?.end_at ? toLocalDatetimeInput(initialData.end_at) : `${today}T10:00`,
        notes: initialData?.notes || '',
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? reservationsApi.update(initialData.id, payload) : reservationsApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Reservasi ruangan disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan reservasi', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      room_id: Number(values.room_id),
      booking_id: values.booking_id ? Number(values.booking_id) : null,
      start_at: new Date(values.start_at).toISOString(),
      end_at: new Date(values.end_at).toISOString(),
      notes: values.notes?.trim() ? values.notes.trim() : null,
    })
  }

  const activeRooms = rooms.filter((r) => r.is_active)
  const initialRoomMissing =
    isEditing &&
    Boolean(initialData?.room_id) &&
    !activeRooms.some((r) => Number(r.id) === Number(initialData.room_id))

  const selectableBookings = bookings.filter((b) => b.status !== 'cancelled' && b.status !== 'done')
  const initialBookingMissing =
    isEditing &&
    Boolean(initialData?.booking_id) &&
    !selectableBookings.some((b) => Number(b.id) === Number(initialData.booking_id))

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Reservasi Ruangan' : 'Buat Reservasi Ruangan'}
      subtitle="Slot bentrok di ruangan yang sama akan ditolak otomatis oleh server."
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Ruangan" error={errors.room_id?.message} {...register('room_id')}>
          <option value="">-- Pilih Ruangan --</option>
          {initialRoomMissing ? (
            <option value={initialData.room_id}>
              {initialData.room?.name || `Ruangan #${initialData.room_id}`} (Nonaktif)
            </option>
          ) : null}
          {activeRooms.map((r) => (
            <option key={r.id} value={r.id}>
              {r.name} ({r.type})
            </option>
          ))}
        </Select>

        <Select
          label={isDoctor ? 'Kaitkan ke Booking (Wajib)' : 'Kaitkan ke Booking (Opsional)'}
          error={errors.booking_id?.message}
          {...register('booking_id')}
        >
          <option value="">{isDoctor ? '-- Pilih Booking --' : '-- Tanpa Booking --'}</option>
          {initialBookingMissing ? (
            <option value={initialData.booking_id}>
              {initialData.booking?.code || `Booking #${initialData.booking_id}`}
              {initialData.booking?.pet?.name ? ` — ${initialData.booking.pet.name}` : ''}
            </option>
          ) : null}
          {selectableBookings.map((b) => (
            <option key={b.id} value={b.id}>
              {b.code} — {b.pet?.name || '-'} ({b.booking_date})
            </option>
          ))}
        </Select>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input label="Waktu Mulai" type="datetime-local" error={errors.start_at?.message} {...register('start_at')} />
          <Input label="Waktu Selesai" type="datetime-local" error={errors.end_at?.message} {...register('end_at')} />
        </div>

        <Textarea label="Catatan (Opsional)" rows={2} error={errors.notes?.message} {...register('notes')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Buat Reservasi'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function ReservationsPage() {
  const { user, isAdmin, isDoctor } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [selectedDate, setSelectedDate] = useState(() => getTodayDateInput())
  const [statusFilter, setStatusFilter] = useState('')
  const [page, setPage] = useState(1)
  const [modal, setModal] = useState({ open: false, data: null })
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, item: null })
  const [cancelConfirm, setCancelConfirm] = useState({ open: false, item: null })

  const availabilityQuery = useQuery({
    queryKey: ['reservations', 'availability', selectedDate],
    queryFn: () => reservationsApi.availability({ date: selectedDate }),
  })

  const reservationsQuery = useQuery({
    queryKey: ['reservations', { status: statusFilter, page }],
    queryFn: () =>
      reservationsApi.list({
        status: statusFilter || undefined,
        page,
        per_page: 10,
      }),
  })

  const roomsQuery = useQuery({
    queryKey: ['rooms', 'dropdown', 'active'],
    queryFn: () => roomsApi.list({ is_active: 1, per_page: 100 }),
  })

  const bookingsQuery = useQuery({
    queryKey: ['bookings', 'dropdown'],
    queryFn: () => bookingsApi.list({ per_page: 100 }),
  })

  const statusMutation = useMutation({
    mutationFn: ({ id, status }) => reservationsApi.updateStatus(id, status),
    onSuccess: (res, vars) => {
      if (statusFilter && statusFilter !== vars.status && reservations.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Status reservasi diperbarui.')
    },
    onError: (err) => toast.error('Gagal ubah status', extractApiError(err).message),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => reservationsApi.remove(id),
    onSuccess: (res) => {
      if (reservations.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['reservations'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Reservasi dihapus.')
      setDeleteConfirm({ open: false, item: null })
    },
    onError: (err) => toast.error('Tidak dapat menghapus reservasi', extractApiError(err).message),
  })

  const timeline = availabilityQuery.data?.data ?? []
  const reservations = reservationsQuery.data?.data ?? []
  const meta = reservationsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Reservasi Ruangan"
        subtitle="Kelola pemakaian ruang tindakan medis & pantau timeline ketersediaan harian."
        actions={
          <Button size="sm" onClick={() => setModal({ open: true, data: null })}>
            <Plus className="h-4 w-4" />
            Buat Reservasi
          </Button>
        }
      />

      {/* Daily Room Availability Timeline */}
      <Card>
        <CardHeader
          title="Ketersediaan Ruangan Harian"
          subtitle={`Daftar slot aktif pada tanggal ${selectedDate}.`}
          action={
            <input
              type="date"
              aria-label="Tanggal ketersediaan ruangan"
              value={selectedDate}
              onChange={(e) => setSelectedDate(e.target.value || getTodayDateInput())}
              className="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700"
            />
          }
        />
        <CardContent>
          {availabilityQuery.isLoading ? (
            <div className="flex justify-center py-6">
              <Spinner />
            </div>
          ) : availabilityQuery.isError ? (
            <QueryErrorState
              compact
              error={availabilityQuery.error}
              title="Gagal memuat ketersediaan ruangan"
              onRetry={() => availabilityQuery.refetch()}
            />
          ) : timeline.length === 0 ? (
            <p className="text-sm text-slate-500">Belum ada ruangan aktif terdaftar.</p>
          ) : (
            <div className="grid grid-cols-1 gap-3 md:grid-cols-3">
              {timeline.map((item) => (
                <div key={item.room.id} className="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5">
                  <div className="flex items-center justify-between">
                    <p className="text-sm font-bold text-slate-900">{item.room.name}</p>
                    <Badge variant={item.slots.length === 0 ? 'emerald' : 'indigo'}>
                      {item.slots.length === 0 ? 'Kosong' : `${item.slots.length} slot`}
                    </Badge>
                  </div>
                  <p className="text-xs text-slate-500">{item.room.type}</p>
                  {item.slots.length > 0 ? (
                    <div className="mt-2.5 space-y-1 border-t border-slate-200/70 pt-2">
                      {item.slots.map((slot) => (
                        <p key={slot.id} className="text-[11px] text-slate-700">
                          • {formatDateTime(slot.start_at)} – {formatDateTime(slot.end_at)}
                        </p>
                      ))}
                    </div>
                  ) : null}
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>

      {/* Reservations List */}
      <Card>
        <div className="flex items-center justify-between border-b border-slate-100 p-4">
          <h3 className="text-sm font-bold text-slate-900">Daftar Semua Reservasi</h3>
          <div className="w-44">
            <Select
              aria-label="Filter status reservasi"
              value={statusFilter}
              onChange={(e) => {
                setStatusFilter(e.target.value)
                setPage(1)
              }}
            >
              <option value="">Semua Status</option>
              <option value="reserved">Dipesan</option>
              <option value="in_use">Digunakan</option>
              <option value="finished">Selesai</option>
              <option value="cancelled">Dibatalkan</option>
            </Select>
          </div>
        </div>

        {reservationsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : reservationsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState
              error={reservationsQuery.error}
              title="Gagal memuat daftar reservasi"
              onRetry={() => reservationsQuery.refetch()}
            />
          </div>
        ) : reservations.length === 0 ? (
          <div className="p-6">
            <EmptyState icon={<DoorOpen className="h-6 w-6" />} title="Belum Ada Reservasi" />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Ruangan</th>
                  <th className="px-5 py-3">Waktu Pemakaian</th>
                  <th className="px-5 py-3">Booking Terkait</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {reservations.map((res) => {
                  const st = RESERVATION_STATUS_META[res.status] || { label: res.status, variant: 'slate' }
                  return (
                    <tr key={res.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5">
                        <p className="font-bold text-slate-900">{res.room?.name || '-'}</p>
                        <p className="text-xs text-slate-500">{res.room?.type || '-'}</p>
                      </td>
                      <td className="px-5 py-3.5 text-xs text-slate-700">
                        <p>{formatDateTime(res.start_at)}</p>
                        <p className="text-slate-500">s/d {formatDateTime(res.end_at)}</p>
                      </td>
                      <td className="px-5 py-3.5 text-xs text-slate-700">
                        {res.booking ? `${res.booking.code} (${res.booking.pet?.name || '-'})` : '-'}
                      </td>
                      <td className="px-5 py-3.5">
                        <Badge variant={st.variant}>{st.label}</Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        <div className="inline-flex flex-wrap justify-end gap-1">
                          {(() => {
                            const canManage =
                              isAdmin || (isDoctor && Number(res.booking?.doctor?.id) === Number(user?.id))
                            if (!canManage) return null
                            return (
                              <>
                                {res.status === 'reserved' ? (
                                  <>
                                    <Button
                                      variant="outline"
                                      size="sm"
                                      disabled={statusMutation.isPending}
                                      onClick={() => statusMutation.mutate({ id: res.id, status: 'in_use' })}
                                    >
                                      Gunakan
                                    </Button>
                                    <Button
                                      variant="ghost"
                                      size="sm"
                                      aria-label={`Ubah reservasi ${res.room?.name || ''}`.trim()}
                                      onClick={() => setModal({ open: true, data: res })}
                                    >
                                      <Edit2 className="h-3.5 w-3.5" />
                                    </Button>
                                    <Button
                                      variant="ghost"
                                      size="sm"
                                      disabled={statusMutation.isPending}
                                      className="text-rose-600 hover:bg-rose-50"
                                      onClick={() => setCancelConfirm({ open: true, item: res })}
                                    >
                                      Batalkan
                                    </Button>
                                  </>
                                ) : null}
                                {res.status === 'in_use' ? (
                                  <>
                                    <Button
                                      variant="outline"
                                      size="sm"
                                      disabled={statusMutation.isPending}
                                      onClick={() => statusMutation.mutate({ id: res.id, status: 'finished' })}
                                    >
                                      Selesaikan
                                    </Button>
                                    <Button
                                      variant="ghost"
                                      size="sm"
                                      disabled={statusMutation.isPending}
                                      className="text-rose-600 hover:bg-rose-50"
                                      onClick={() => setCancelConfirm({ open: true, item: res })}
                                    >
                                      Batalkan
                                    </Button>
                                  </>
                                ) : null}
                              </>
                            )
                          })()}
                          {isAdmin && res.status !== 'in_use' && res.status !== 'finished' ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus reservasi ${res.room?.name || ''}`.trim()}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setDeleteConfirm({ open: true, item: res })}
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

      <ReservationFormModal
        isOpen={modal.open}
        onClose={() => setModal({ open: false, data: null })}
        initialData={modal.data}
        rooms={roomsQuery.data?.data ?? []}
        bookings={bookingsQuery.data?.data ?? []}
        isDoctor={isDoctor}
      />

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, item: null })}
        loading={deleteMutation.isPending}
        title="Hapus Reservasi?"
        description="Reservasi ruangan akan dihapus permanen (reservasi yang sedang in_use atau finished dilindungi)."
        confirmText="Ya, Hapus"
        onConfirm={() => deleteConfirm.item?.id && deleteMutation.mutate(deleteConfirm.item.id)}
      />

      <ConfirmDialog
        isOpen={cancelConfirm.open}
        onClose={() => setCancelConfirm({ open: false, item: null })}
        loading={statusMutation.isPending}
        title="Batalkan Reservasi Ruangan?"
        description={`Reservasi ruangan ${cancelConfirm.item?.room?.name || ''} akan dibatalkan dan tidak dapat dikembalikan.`}
        confirmText="Ya, Batalkan"
        onConfirm={() => {
          if (!cancelConfirm.item?.id) return
          statusMutation.mutate(
            { id: cancelConfirm.item.id, status: 'cancelled' },
            { onSuccess: () => setCancelConfirm({ open: false, item: null }) },
          )
        }}
      />
    </div>
  )
}
