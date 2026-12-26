import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Edit2, Plus, Search, ShieldCheck, Stethoscope, Trash2, Users } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { usersApi } from '@/api/masterData'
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
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'

function buildUserSchema(isEditing) {
  return z.object({
    name: z.string().trim().min(1, 'Nama staf wajib diisi.').max(255),
    email: z.string().trim().email('Format email tidak valid.').max(255),
    password: isEditing
      ? z.string().min(8, 'Password minimal 8 karakter.').max(128, 'Password maksimal 128 karakter.').or(z.literal('')).optional()
      : z.string().min(8, 'Password minimal 8 karakter.').max(128, 'Password maksimal 128 karakter.'),
    role: z.enum(['admin', 'doctor']),
    specialization: z.string().max(255).optional(),
    is_active: z.boolean(),
  })
}

function StaffFormModal({ isOpen, onClose, initialData }) {
  const { user: currentUser, refreshUser } = useAuth()
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEditing = Boolean(initialData?.id)
  const isSelf = isEditing && Number(initialData?.id) === Number(currentUser?.id)

  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(buildUserSchema(isEditing)),
    defaultValues: {
      name: '',
      email: '',
      password: '',
      role: 'doctor',
      specialization: '',
      is_active: true,
    },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        name: initialData?.name || '',
        email: initialData?.email || '',
        password: '',
        role: initialData?.role || 'doctor',
        specialization: initialData?.specialization || '',
        is_active: initialData?.is_active ?? true,
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? usersApi.update(initialData.id, payload) : usersApi.create(payload),
    onSuccess: async (res) => {
      queryClient.invalidateQueries({ queryKey: ['users'] })
      queryClient.invalidateQueries({ queryKey: ['doctors'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      if (isSelf) {
        try {
          await refreshUser()
        } catch {
          // Abaikan jika refresh profil gagal sementara
        }
      }
      toast.success(res?.message || 'Data staf berhasil disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan data staf', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    const payload = {
      name: values.name,
      email: values.email,
      role: values.role,
      specialization: values.specialization?.trim() ? values.specialization.trim() : null,
      is_active: values.is_active,
    }
    if (values.password) {
      payload.password = values.password
    }
    mutation.mutate(payload)
  }

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Akun Staf' : 'Tambah Staf / Dokter'}
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Input label="Nama Lengkap" error={errors.name?.message} {...register('name')} />
        <Input label="Alamat Email" type="email" error={errors.email?.message} {...register('email')} />
        <Input
          label={isEditing ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password'}
          type="password"
          error={errors.password?.message}
          {...register('password')}
        />
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Select
            label="Role"
            disabled={isSelf}
            hint={isSelf ? 'Peran akun Anda sendiri tidak dapat diubah.' : undefined}
            error={errors.role?.message}
            {...register('role')}
          >
            <option value="doctor">Dokter Hewan</option>
            <option value="admin">Admin Klinik</option>
          </Select>
          <Input label="Spesialisasi (Dokter)" error={errors.specialization?.message} {...register('specialization')} />
        </div>
        <label className={`flex items-center gap-2 text-sm font-medium ${isSelf ? 'text-slate-400' : 'text-slate-700'}`}>
          <input
            type="checkbox"
            disabled={isSelf}
            className="h-4 w-4 rounded border-slate-300 text-teal-600 disabled:cursor-not-allowed"
            {...register('is_active')}
          />
          Akun Aktif (dapat login){isSelf ? ' — tidak dapat menonaktifkan akun sendiri' : ''}
        </label>

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Tambah Staf'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function StaffPage() {
  const { user: currentUser } = useAuth()
  const isDemoUser = Boolean(currentUser?.is_demo)
  const toast = useToast()
  const queryClient = useQueryClient()

  const [search, setSearch] = useState('')
  const [roleFilter, setRoleFilter] = useState('')
  const [page, setPage] = useState(1)
  const [staffModal, setStaffModal] = useState({ open: false, data: null })
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, item: null })

  const usersQuery = useQuery({
    queryKey: ['users', { search, role: roleFilter, page }],
    queryFn: () =>
      usersApi.list({
        search: search || undefined,
        role: roleFilter || undefined,
        page,
        per_page: 10,
      }),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => usersApi.remove(id),
    onSuccess: (res) => {
      if (users.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['users'] })
      queryClient.invalidateQueries({ queryKey: ['doctors'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Akun staf berhasil dihapus.')
      setDeleteConfirm({ open: false, item: null })
    },
    onError: (err) => {
      toast.error('Tidak dapat menghapus staf', extractApiError(err).message)
    },
  })

  const users = usersQuery.data?.data ?? []
  const meta = usersQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Manajemen Staf & Dokter"
        subtitle="Kelola akun administrator klinik, dokter hewan aktif, dan spesialisasi (khusus Admin)."
        actions={
          !isDemoUser ? (
            <Button size="sm" onClick={() => setStaffModal({ open: true, data: null })}>
              <Plus className="h-4 w-4" />
              Tambah Staf
            </Button>
          ) : null
        }
      />

      {isDemoUser ? (
        <div
          role="status"
          className="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        >
          <strong>Mode Akun Demo:</strong> Anda dapat melihat daftar admin dan dokter, namun penambahan,
          perubahan, dan penghapusan akun staf dinonaktifkan untuk menjaga keamanan akun klinik.
        </div>
      ) : null}

      <Card>
        <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
          <div className="w-full sm:max-w-xs">
            <Input
              aria-label="Cari staf atau dokter"
              placeholder="Cari nama, email, atau spesialisasi..."
              value={search}
              onChange={(e) => {
                setSearch(e.target.value)
                setPage(1)
              }}
              leftIcon={<Search className="h-4 w-4" />}
            />
          </div>
          <div className="w-44">
            <Select
              aria-label="Filter role staf"
              value={roleFilter}
              onChange={(e) => {
                setRoleFilter(e.target.value)
                setPage(1)
              }}
            >
              <option value="">Semua Role</option>
              <option value="admin">Admin</option>
              <option value="doctor">Dokter</option>
            </Select>
          </div>
        </div>

        {usersQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : usersQuery.isError ? (
          <div className="p-6">
            <QueryErrorState
              error={usersQuery.error}
              title="Gagal memuat data staf"
              onRetry={() => usersQuery.refetch()}
            />
          </div>
        ) : users.length === 0 ? (
          <div className="p-6">
            <EmptyState icon={<Users className="h-6 w-6" />} title="Belum Ada Data Staf" />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Nama & Email</th>
                  <th className="px-5 py-3">Role</th>
                  <th className="px-5 py-3">Spesialisasi</th>
                  <th className="px-5 py-3">Status</th>
                  <th className="px-5 py-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {users.map((staff) => (
                  <tr key={staff.id} className="hover:bg-slate-50/70">
                    <td className="px-5 py-3.5">
                      <p className="font-bold text-slate-900">
                        {staff.name}
                        {staff.id === currentUser?.id ? (
                          <span className="ml-2 text-xs font-normal text-teal-600">(Anda)</span>
                        ) : null}
                      </p>
                      <p className="text-xs text-slate-500">{staff.email}</p>
                    </td>
                    <td className="px-5 py-3.5">
                      <Badge variant={staff.role === 'admin' ? 'indigo' : 'teal'}>
                        {staff.role === 'admin' ? (
                          <>
                            <ShieldCheck className="h-3 w-3" /> Admin
                          </>
                        ) : (
                          <>
                            <Stethoscope className="h-3 w-3" /> Dokter
                          </>
                        )}
                      </Badge>
                    </td>
                    <td className="px-5 py-3.5 text-xs text-slate-600">{staff.specialization || '-'}</td>
                    <td className="px-5 py-3.5">
                      <Badge variant={staff.is_active ? 'emerald' : 'rose'}>
                        {staff.is_active ? 'Aktif' : 'Nonaktif'}
                      </Badge>
                    </td>
                    <td className="px-5 py-3.5 text-right">
                      {isDemoUser ? (
                        <span className="text-xs font-medium text-slate-400">Hanya baca (Demo)</span>
                      ) : (
                        <div className="inline-flex items-center gap-1.5">
                          <Button
                            variant="ghost"
                            size="sm"
                            aria-label={`Ubah ${staff.name}`}
                            onClick={() => setStaffModal({ open: true, data: staff })}
                          >
                            <Edit2 className="h-3.5 w-3.5" />
                          </Button>
                          {staff.id !== currentUser?.id ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus staf ${staff.name}`}
                              className="text-rose-600 hover:bg-rose-50"
                              onClick={() => setDeleteConfirm({ open: true, item: staff })}
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          ) : null}
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <Pagination meta={meta} onPageChange={setPage} />
      </Card>

      <StaffFormModal
        isOpen={staffModal.open}
        onClose={() => setStaffModal({ open: false, data: null })}
        initialData={staffModal.data}
      />

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, item: null })}
        loading={deleteMutation.isPending}
        title="Hapus Akun Staf?"
        description={`Akun "${deleteConfirm.item?.name || ''}" akan dihapus permanen. Jika masih terkait booking/EMR/chat, nonaktifkan akun sebagai gantinya.`}
        confirmText="Ya, Hapus"
        onConfirm={() => deleteConfirm.item?.id && deleteMutation.mutate(deleteConfirm.item.id)}
      />
    </div>
  )
}
