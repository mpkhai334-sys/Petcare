import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, DoorOpen, Edit2, Plus, Search, Stethoscope, Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { roomsApi, servicesApi } from '@/api/masterData'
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
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { formatCurrency } from '@/lib/format'

const serviceSchema = z.object({
  name: z.string().trim().min(1, 'Nama layanan wajib diisi.').max(255),
  category: z.string().trim().min(1, 'Kategori wajib diisi.').max(100),
  price: z
    .string()
    .trim()
    .min(1, 'Tarif layanan wajib diisi.')
    .refine(
      (val) => Number.isFinite(Number(val)) && Number(val) >= 0 && Number(val) <= 9999999999.99,
      'Harga harus antara 0 sampai 9.999.999.999,99.',
    ),
  duration_minutes: z
    .string()
    .trim()
    .min(1, 'Durasi layanan wajib diisi.')
    .refine(
      (val) => Number.isInteger(Number(val)) && Number(val) >= 5 && Number(val) <= 720,
      'Durasi harus bilangan bulat antara 5 sampai 720 menit.',
    ),
  is_active: z.boolean(),
})

const roomSchema = z.object({
  name: z.string().trim().min(1, 'Nama ruangan wajib diisi.').max(255),
  type: z.string().trim().min(1, 'Tipe ruangan wajib diisi.').max(100),
  is_active: z.boolean(),
})

function ServiceFormModal({ isOpen, onClose, initialData }) {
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
    resolver: zodResolver(serviceSchema),
    defaultValues: { name: '', category: '', price: '100000', duration_minutes: '30', is_active: true },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        name: initialData?.name || '',
        category: initialData?.category || '',
        price: initialData?.price != null ? String(initialData.price) : '100000',
        duration_minutes: initialData?.duration_minutes != null ? String(initialData.duration_minutes) : '30',
        is_active: initialData?.is_active ?? true,
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? servicesApi.update(initialData.id, payload) : servicesApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['services'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Data layanan disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan layanan', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Layanan' : 'Tambah Layanan Baru'}
    >
      <form
        onSubmit={handleSubmit((vals) =>
          mutation.mutate({
            ...vals,
            price: Number(vals.price),
            duration_minutes: Number(vals.duration_minutes),
          }),
        )}
        className="space-y-4"
        noValidate
      >
        <Input label="Nama Layanan" error={errors.name?.message} {...register('name')} />
        <Input label="Kategori (mis. Check-up, Vaksin, Bedah)" error={errors.category?.message} {...register('category')} />
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input
            label="Tarif (Rp)"
            type="number"
            step="0.01"
            min="0"
            max="9999999999.99"
            error={errors.price?.message}
            {...register('price')}
          />
          <Input
            label="Durasi (Menit)"
            type="number"
            min="5"
            max="720"
            error={errors.duration_minutes?.message}
            {...register('duration_minutes')}
          />
        </div>
        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
          <input type="checkbox" className="h-4 w-4 rounded border-slate-300 text-teal-600" {...register('is_active')} />
          Layanan Aktif
        </label>
        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Tambah Layanan'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

function RoomFormModal({ isOpen, onClose, initialData }) {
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
    resolver: zodResolver(roomSchema),
    defaultValues: { name: '', type: '', is_active: true },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        name: initialData?.name || '',
        type: initialData?.type || '',
        is_active: initialData?.is_active ?? true,
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? roomsApi.update(initialData.id, payload) : roomsApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['rooms'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['reservations', 'availability'] })
      toast.success(res?.message || 'Data ruangan disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan ruangan', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Ruangan' : 'Tambah Ruangan Baru'}
    >
      <form onSubmit={handleSubmit((vals) => mutation.mutate(vals))} className="space-y-4" noValidate>
        <Input label="Nama Ruangan" error={errors.name?.message} {...register('name')} />
        <Input label="Tipe Ruangan (mis. Surgery, Dental, Examination)" error={errors.type?.message} {...register('type')} />
        <label className="flex items-center gap-2 text-sm font-medium text-slate-700">
          <input type="checkbox" className="h-4 w-4 rounded border-slate-300 text-teal-600" {...register('is_active')} />
          Ruangan Aktif
        </label>
        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Tambah Ruangan'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function CatalogPage() {
  const { isAdmin } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [activeTab, setActiveTab] = useState('services')
  const [serviceSearch, setServiceSearch] = useState('')
  const [servicePage, setServicePage] = useState(1)
  const [roomSearch, setRoomSearch] = useState('')
  const [roomPage, setRoomPage] = useState(1)

  const [serviceModal, setServiceModal] = useState({ open: false, data: null })
  const [roomModal, setRoomModal] = useState({ open: false, data: null })
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, type: null, item: null })

  const servicesQuery = useQuery({
    queryKey: ['services', { search: serviceSearch, page: servicePage }],
    queryFn: () => servicesApi.list({ search: serviceSearch || undefined, page: servicePage, per_page: 10 }),
  })

  const roomsQuery = useQuery({
    queryKey: ['rooms', { search: roomSearch, page: roomPage }],
    queryFn: () => roomsApi.list({ search: roomSearch || undefined, page: roomPage, per_page: 10 }),
  })

  const deleteMutation = useMutation({
    mutationFn: ({ type, id }) => (type === 'service' ? servicesApi.remove(id) : roomsApi.remove(id)),
    onSuccess: (res, vars) => {
      if (vars.type === 'service' && services.length <= 1 && servicePage > 1) {
        setServicePage((p) => Math.max(1, p - 1))
      }
      if (vars.type === 'room' && rooms.length <= 1 && roomPage > 1) {
        setRoomPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: [vars.type === 'service' ? 'services' : 'rooms'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      if (vars.type === 'room') {
        queryClient.invalidateQueries({ queryKey: ['reservations', 'availability'] })
      }
      toast.success(res?.message || 'Data berhasil dihapus.')
      setDeleteConfirm({ open: false, type: null, item: null })
    },
    onError: (err) => {
      toast.error('Tidak dapat menghapus data', extractApiError(err).message)
    },
  })

  const services = servicesQuery.data?.data ?? []
  const servicesMeta = servicesQuery.data?.meta
  const rooms = roomsQuery.data?.data ?? []
  const roomsMeta = roomsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Layanan & Ruangan Klinik"
        subtitle={
          isAdmin
            ? 'Kelola tarif layanan tindakan dan fasilitas ruangan klinik.'
            : 'Katalog read-only layanan klinis dan fasilitas ruangan (perubahan khusus Admin).'
        }
        actions={
          isAdmin ? (
            <div className="flex items-center gap-2">
              <Button variant="outline" size="sm" onClick={() => setServiceModal({ open: true, data: null })}>
                <Plus className="h-4 w-4" />
                Tambah Layanan
              </Button>
              <Button variant="primary" size="sm" onClick={() => setRoomModal({ open: true, data: null })}>
                <Plus className="h-4 w-4" />
                Tambah Ruangan
              </Button>
            </div>
          ) : null
        }
      />

      <div role="tablist" aria-label="Kategori katalog klinik" className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs">
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'services'}
          onClick={() => setActiveTab('services')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'services' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <Stethoscope className="h-4 w-4" />
          Layanan Klinis ({servicesMeta?.total ?? services.length})
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'rooms'}
          onClick={() => setActiveTab('rooms')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'rooms' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <DoorOpen className="h-4 w-4" />
          Ruangan Klinik ({roomsMeta?.total ?? rooms.length})
        </button>
      </div>

      {activeTab === 'services' ? (
        <Card>
          <div className="border-b border-slate-100 p-4">
            <div className="max-w-sm">
              <Input
                aria-label="Cari layanan klinis"
                placeholder="Cari nama atau kategori layanan..."
                value={serviceSearch}
                onChange={(e) => {
                  setServiceSearch(e.target.value)
                  setServicePage(1)
                }}
                leftIcon={<Search className="h-4 w-4" />}
              />
            </div>
          </div>

          {servicesQuery.isLoading ? (
            <div className="flex justify-center py-12">
              <Spinner />
            </div>
          ) : servicesQuery.isError ? (
            <div className="p-6">
              <QueryErrorState
                error={servicesQuery.error}
                title="Gagal memuat daftar layanan"
                onRetry={() => servicesQuery.refetch()}
              />
            </div>
          ) : services.length === 0 ? (
            <div className="p-6">
              <EmptyState icon={<Building2 className="h-6 w-6" />} title="Belum Ada Layanan" />
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th className="px-5 py-3">Layanan</th>
                    <th className="px-5 py-3">Kategori</th>
                    <th className="px-5 py-3">Tarif</th>
                    <th className="px-5 py-3">Durasi</th>
                    <th className="px-5 py-3">Status</th>
                    {isAdmin ? <th className="px-5 py-3 text-right">Aksi</th> : null}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {services.map((srv) => (
                    <tr key={srv.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5 font-bold text-slate-900">{srv.name}</td>
                      <td className="px-5 py-3.5 text-xs text-slate-600">{srv.category}</td>
                      <td className="px-5 py-3.5 font-semibold text-slate-900">{formatCurrency(srv.price)}</td>
                      <td className="px-5 py-3.5 text-xs text-slate-600">{srv.duration_minutes} menit</td>
                      <td className="px-5 py-3.5">
                        <Badge variant={srv.is_active ? 'emerald' : 'slate'}>
                          {srv.is_active ? 'Aktif' : 'Nonaktif'}
                        </Badge>
                      </td>
                      {isAdmin ? (
                        <td className="px-5 py-3.5 text-right">
                          <div className="inline-flex items-center gap-1.5">
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Ubah layanan ${srv.name}`}
                              onClick={() => setServiceModal({ open: true, data: srv })}
                            >
                              <Edit2 className="h-3.5 w-3.5" />
                            </Button>
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus layanan ${srv.name}`}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setDeleteConfirm({ open: true, type: 'service', item: srv })}
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          </div>
                        </td>
                      ) : null}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          <Pagination meta={servicesMeta} onPageChange={setServicePage} />
        </Card>
      ) : (
        <Card>
          <div className="border-b border-slate-100 p-4">
            <div className="max-w-sm">
              <Input
                aria-label="Cari ruangan klinik"
                placeholder="Cari nama atau tipe ruangan..."
                value={roomSearch}
                onChange={(e) => {
                  setRoomSearch(e.target.value)
                  setRoomPage(1)
                }}
                leftIcon={<Search className="h-4 w-4" />}
              />
            </div>
          </div>

          {roomsQuery.isLoading ? (
            <div className="flex justify-center py-12">
              <Spinner />
            </div>
          ) : roomsQuery.isError ? (
            <div className="p-6">
              <QueryErrorState
                error={roomsQuery.error}
                title="Gagal memuat daftar ruangan"
                onRetry={() => roomsQuery.refetch()}
              />
            </div>
          ) : rooms.length === 0 ? (
            <div className="p-6">
              <EmptyState icon={<DoorOpen className="h-6 w-6" />} title="Belum Ada Ruangan" />
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th className="px-5 py-3">Nama Ruangan</th>
                    <th className="px-5 py-3">Tipe</th>
                    <th className="px-5 py-3">Status</th>
                    {isAdmin ? <th className="px-5 py-3 text-right">Aksi</th> : null}
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {rooms.map((room) => (
                    <tr key={room.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5 font-bold text-slate-900">{room.name}</td>
                      <td className="px-5 py-3.5 text-xs text-slate-600">{room.type}</td>
                      <td className="px-5 py-3.5">
                        <Badge variant={room.is_active ? 'emerald' : 'slate'}>
                          {room.is_active ? 'Aktif' : 'Nonaktif'}
                        </Badge>
                      </td>
                      {isAdmin ? (
                        <td className="px-5 py-3.5 text-right">
                          <div className="inline-flex items-center gap-1.5">
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Ubah ruangan ${room.name}`}
                              onClick={() => setRoomModal({ open: true, data: room })}
                            >
                              <Edit2 className="h-3.5 w-3.5" />
                            </Button>
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus ruangan ${room.name}`}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setDeleteConfirm({ open: true, type: 'room', item: room })}
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          </div>
                        </td>
                      ) : null}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          <Pagination meta={roomsMeta} onPageChange={setRoomPage} />
        </Card>
      )}

      <ServiceFormModal
        isOpen={serviceModal.open}
        onClose={() => setServiceModal({ open: false, data: null })}
        initialData={serviceModal.data}
      />

      <RoomFormModal
        isOpen={roomModal.open}
        onClose={() => setRoomModal({ open: false, data: null })}
        initialData={roomModal.data}
      />

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, type: null, item: null })}
        loading={deleteMutation.isPending}
        title={deleteConfirm.type === 'service' ? 'Hapus Layanan?' : 'Hapus Ruangan?'}
        description={`"${deleteConfirm.item?.name || ''}" akan dihapus permanen jika belum digunakan pada transaksi.`}
        confirmText="Ya, Hapus"
        onConfirm={() =>
          deleteConfirm.item?.id && deleteMutation.mutate({ type: deleteConfirm.type, id: deleteConfirm.item.id })
        }
      />
    </div>
  )
}
