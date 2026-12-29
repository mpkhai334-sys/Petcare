import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Edit2, PawPrint, Plus, Search, Trash2, Users } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { ownersApi, petsApi } from '@/api/masterData'
import { PetAvatar } from '@/components/pets/PetAvatar'
import { PetPhotoField } from '@/components/pets/PetPhotoField'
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
import { getTodayDateInput } from '@/lib/format'
import { GENDER_LABELS, SPECIES_META } from '@/lib/status'

const ownerSchema = z.object({
  name: z.string().trim().min(1, 'Nama pemilik wajib diisi.').max(255),
  phone: z.string().trim().min(1, 'Nomor telepon wajib diisi.').max(30),
  email: z.string().trim().max(255, 'Email maksimal 255 karakter.').email('Format email tidak valid.').or(z.literal('')).optional(),
  address: z.string().max(1000).optional(),
})

const petSchema = z.object({
  owner_id: z.string().min(1, 'Pemilik hewan wajib dipilih.'),
  name: z.string().trim().min(1, 'Nama hewan wajib diisi.').max(255),
  species: z.enum(['dog', 'cat', 'other']),
  breed: z.string().max(255).optional(),
  gender: z.enum(['male', 'female']),
  birth_date: z
    .string()
    .optional()
    .refine(
      (val) => {
        const trimmed = (val ?? '').trim()
        if (!trimmed) return true
        return /^\d{4}-\d{2}-\d{2}$/.test(trimmed) && trimmed >= '1900-01-01' && trimmed <= getTodayDateInput()
      },
      'Tanggal lahir harus antara 1900-01-01 sampai hari ini.',
    ),
  weight: z
    .string()
    .optional()
    .refine((val) => {
      const trimmed = (val ?? '').trim()
      if (!trimmed) return true
      const parsed = Number(trimmed)
      return Number.isFinite(parsed) && parsed >= 0.01 && parsed <= 9999.99
    }, 'Berat badan harus antara 0,01 sampai 9999,99 kg.'),
  notes: z.string().max(2000).optional(),
})

function OwnerFormModal({ isOpen, onClose, initialData }) {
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
    resolver: zodResolver(ownerSchema),
    defaultValues: { name: '', phone: '', email: '', address: '' },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        name: initialData?.name || '',
        phone: initialData?.phone || '',
        email: initialData?.email || '',
        address: initialData?.address || '',
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? ownersApi.update(initialData.id, payload) : ownersApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['owners'] })
      queryClient.invalidateQueries({ queryKey: ['pets'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || (isEditing ? 'Data pemilik diperbarui.' : 'Pemilik ditambahkan.'))
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan pemilik', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate({
      name: values.name,
      phone: values.phone,
      email: values.email?.trim() ? values.email.trim() : null,
      address: values.address?.trim() ? values.address.trim() : null,
    })
  }

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Data Pemilik' : 'Tambah Pemilik Hewan'}
      subtitle="Lengkapi informasi kontak pemilik hewan."
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Input label="Nama Lengkap" error={errors.name?.message} {...register('name')} />
        <Input label="Nomor Telepon / WhatsApp" error={errors.phone?.message} {...register('phone')} />
        <Input label="Email (Opsional)" type="email" error={errors.email?.message} {...register('email')} />
        <Textarea label="Alamat (Opsional)" error={errors.address?.message} {...register('address')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Tambah Pemilik'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

function PetFormModal({ isOpen, onClose, initialData, owners }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEditing = Boolean(initialData?.id)
  const [photoFile, setPhotoFile] = useState(null)
  const [removePhoto, setRemovePhoto] = useState(false)
  const [photoError, setPhotoError] = useState('')

  const {
    register,
    handleSubmit,
    reset,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(petSchema),
    defaultValues: {
      owner_id: '',
      name: '',
      species: 'cat',
      breed: '',
      gender: 'male',
      birth_date: '',
      weight: '',
      notes: '',
    },
  })

  useEffect(() => {
    if (isOpen) {
      reset({
        owner_id: initialData?.owner_id ? String(initialData.owner_id) : '',
        name: initialData?.name || '',
        species: initialData?.species || 'cat',
        breed: initialData?.breed || '',
        gender: initialData?.gender || 'male',
        birth_date: initialData?.birth_date || '',
        weight: initialData?.weight != null ? String(initialData.weight) : '',
        notes: initialData?.notes || '',
      })
    }
  }, [isOpen, initialData, reset])

  const mutation = useMutation({
    mutationFn: (payload) =>
      isEditing ? petsApi.update(initialData.id, payload) : petsApi.create(payload),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['pets'] })
      queryClient.invalidateQueries({ queryKey: ['owners'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || (isEditing ? 'Data hewan diperbarui.' : 'Hewan ditambahkan.'))
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan data hewan', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        if (field === 'photo') {
          setPhotoError(msg)
        } else {
          setError(field, { type: 'server', message: msg })
        }
      }
    },
  })

  function onSubmit(values) {
    if (photoError) return

    const trimmedWeight = values.weight?.trim() ?? ''
    const payload = {
      owner_id: Number(values.owner_id),
      name: values.name,
      species: values.species,
      breed: values.breed?.trim() ? values.breed.trim() : null,
      gender: values.gender,
      birth_date: values.birth_date?.trim() || null,
      weight: trimmedWeight !== '' ? Number(trimmedWeight) : null,
      notes: values.notes?.trim() ? values.notes.trim() : null,
    }
    if (photoFile) {
      payload.photo = photoFile
    } else if (isEditing && removePhoto) {
      payload.remove_photo = true
    }
    mutation.mutate(payload)
  }

  const currentOwnerMissing =
    Boolean(initialData?.owner_id) &&
    !owners.some((owner) => Number(owner.id) === Number(initialData.owner_id))

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Data Hewan' : 'Tambah Hewan Peliharaan'}
      subtitle="Pastikan pemilik hewan sudah terdaftar terlebih dahulu."
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Select label="Pemilik Hewan" error={errors.owner_id?.message} {...register('owner_id')}>
          <option value="">-- Pilih Pemilik --</option>
          {currentOwnerMissing ? (
            <option value={initialData.owner_id}>
              {initialData.owner?.name || `Pemilik #${initialData.owner_id}`}
              {initialData.owner?.phone ? ` (${initialData.owner.phone})` : ''}
            </option>
          ) : null}
          {owners.map((owner) => (
            <option key={owner.id} value={owner.id}>
              {owner.name} ({owner.phone})
            </option>
          ))}
        </Select>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input label="Nama Hewan" error={errors.name?.message} {...register('name')} />
          <Select label="Spesies" error={errors.species?.message} {...register('species')}>
            <option value="cat">Kucing</option>
            <option value="dog">Anjing</option>
            <option value="other">Lainnya</option>
          </Select>
        </div>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input label="Ras / Breed (Opsional)" error={errors.breed?.message} {...register('breed')} />
          <Select label="Jenis Kelamin" error={errors.gender?.message} {...register('gender')}>
            <option value="male">Jantan</option>
            <option value="female">Betina</option>
          </Select>
        </div>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Input
            label="Tanggal Lahir"
            type="date"
            min="1900-01-01"
            max={getTodayDateInput()}
            error={errors.birth_date?.message}
            {...register('birth_date')}
          />
          <Input
            label="Berat Badan (kg)"
            type="number"
            step="0.01"
            min="0.01"
            max="9999.99"
            error={errors.weight?.message}
            {...register('weight')}
          />
        </div>

        <PetPhotoField
          selectedFile={photoFile}
          onSelectFile={setPhotoFile}
          existingPhotoUrl={initialData?.photo_url || null}
          removePhoto={removePhoto}
          onToggleRemove={isEditing ? setRemovePhoto : undefined}
          petName={initialData?.name || ''}
          species={initialData?.species || 'cat'}
          disabled={mutation.isPending}
          error={photoError}
          onValidationError={setPhotoError}
        />

        <Textarea label="Catatan Alergi / Kondisi (Opsional)" error={errors.notes?.message} {...register('notes')} />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEditing ? 'Simpan Perubahan' : 'Tambah Hewan'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function PatientsPage() {
  const { isAdmin } = useAuth()
  const toast = useToast()
  const queryClient = useQueryClient()

  const [activeTab, setActiveTab] = useState('owners')
  const [ownerSearch, setOwnerSearch] = useState('')
  const [ownerPage, setOwnerPage] = useState(1)
  const [petSearch, setPetSearch] = useState('')
  const [speciesFilter, setSpeciesFilter] = useState('')
  const [petPage, setPetPage] = useState(1)

  const [ownerModal, setOwnerModal] = useState({ open: false, data: null })
  const [petModal, setPetModal] = useState({ open: false, data: null })
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, type: null, item: null })

  const ownersQuery = useQuery({
    queryKey: ['owners', { search: ownerSearch, page: ownerPage }],
    queryFn: () => ownersApi.list({ search: ownerSearch || undefined, page: ownerPage, per_page: 10 }),
  })

  const ownerDropdownQuery = useQuery({
    queryKey: ['owners', 'dropdown'],
    queryFn: () => ownersApi.list({ per_page: 100 }),
  })

  const petsQuery = useQuery({
    queryKey: ['pets', { search: petSearch, species: speciesFilter, page: petPage }],
    queryFn: () =>
      petsApi.list({
        search: petSearch || undefined,
        species: speciesFilter || undefined,
        page: petPage,
        per_page: 10,
      }),
  })

  const deleteMutation = useMutation({
    mutationFn: ({ type, id }) => (type === 'owner' ? ownersApi.remove(id) : petsApi.remove(id)),
    onSuccess: (res, vars) => {
      if (vars.type === 'owner' && owners.length <= 1 && ownerPage > 1) {
        setOwnerPage((p) => Math.max(1, p - 1))
      }
      if (vars.type === 'pet' && pets.length <= 1 && petPage > 1) {
        setPetPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['owners'] })
      queryClient.invalidateQueries({ queryKey: ['pets'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success(res?.message || 'Data berhasil dihapus.')
      setDeleteConfirm({ open: false, type: null, item: null })
    },
    onError: (err) => {
      toast.error('Tidak dapat menghapus data', extractApiError(err).message)
    },
  })

  const owners = ownersQuery.data?.data ?? []
  const ownersMeta = ownersQuery.data?.meta
  const pets = petsQuery.data?.data ?? []
  const petsMeta = petsQuery.data?.meta
  const dropdownOwners = ownerDropdownQuery.data?.data ?? []

  return (
    <div className="space-y-6">
      <PageHeader
        title="Data Pemilik & Hewan"
        subtitle="Kelola master data pemilik (client) dan pasien hewan peliharaan klinik."
        actions={
          <div className="flex items-center gap-2">
            <Button
              variant={activeTab === 'owners' ? 'primary' : 'outline'}
              size="sm"
              onClick={() => setOwnerModal({ open: true, data: null })}
            >
              <Plus className="h-4 w-4" />
              Tambah Pemilik
            </Button>
            <Button
              variant={activeTab === 'pets' ? 'primary' : 'outline'}
              size="sm"
              onClick={() => setPetModal({ open: true, data: null })}
            >
              <Plus className="h-4 w-4" />
              Tambah Hewan
            </Button>
          </div>
        }
      />

      {/* Tabs */}
      <div role="tablist" aria-label="Kategori data pasien" className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs">
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'owners'}
          onClick={() => setActiveTab('owners')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'owners' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <Users className="h-4 w-4" />
          Pemilik Hewan ({ownersMeta?.total ?? owners.length})
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'pets'}
          onClick={() => setActiveTab('pets')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'pets' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <PawPrint className="h-4 w-4" />
          Hewan Peliharaan ({petsMeta?.total ?? pets.length})
        </button>
      </div>

      {activeTab === 'owners' ? (
        <Card>
          <div className="border-b border-slate-100 p-4">
            <div className="max-w-sm">
              <Input
                aria-label="Cari pemilik hewan"
                placeholder="Cari nama, telepon, atau email pemilik..."
                value={ownerSearch}
                onChange={(e) => {
                  setOwnerSearch(e.target.value)
                  setOwnerPage(1)
                }}
                leftIcon={<Search className="h-4 w-4" />}
              />
            </div>
          </div>

          {ownersQuery.isLoading ? (
            <div className="flex justify-center py-12">
              <Spinner />
            </div>
          ) : ownersQuery.isError ? (
            <div className="p-6">
              <QueryErrorState
                error={ownersQuery.error}
                title="Gagal memuat data pemilik"
                onRetry={() => ownersQuery.refetch()}
              />
            </div>
          ) : owners.length === 0 ? (
            <div className="p-6">
              <EmptyState
                icon={<Users className="h-6 w-6" />}
                title="Belum Ada Data Pemilik"
                description="Tambahkan pemilik hewan baru untuk mulai mendaftarkan pasien."
              />
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th className="px-5 py-3">Nama Pemilik</th>
                    <th className="px-5 py-3">Telepon</th>
                    <th className="px-5 py-3">Email</th>
                    <th className="px-5 py-3">Hewan</th>
                    <th className="px-5 py-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {owners.map((owner) => (
                    <tr key={owner.id} className="hover:bg-slate-50/70">
                      <td className="px-5 py-3.5">
                        <p className="font-bold text-slate-900">{owner.name}</p>
                        {owner.address ? <p className="mt-0.5 text-xs text-slate-500">{owner.address}</p> : null}
                      </td>
                      <td className="px-5 py-3.5 font-mono text-xs text-slate-700">{owner.phone}</td>
                      <td className="px-5 py-3.5 text-xs text-slate-600">{owner.email || '-'}</td>
                      <td className="px-5 py-3.5">
                        <Badge variant="teal">{owner.pets_count ?? 0} hewan</Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        <div className="inline-flex items-center gap-1.5">
                          <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setOwnerModal({ open: true, data: owner })}
                          >
                            <Edit2 className="h-3.5 w-3.5" />
                            Ubah
                          </Button>
                          {isAdmin ? (
                            <Button
                              variant="ghost"
                              size="sm"
                              aria-label={`Hapus pemilik ${owner.name}`}
                              className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                              onClick={() => setDeleteConfirm({ open: true, type: 'owner', item: owner })}
                            >
                              <Trash2 className="h-3.5 w-3.5" />
                            </Button>
                          ) : null}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          <Pagination meta={ownersMeta} onPageChange={setOwnerPage} />
        </Card>
      ) : (
        <Card>
          <div className="flex flex-wrap items-center gap-3 border-b border-slate-100 p-4">
            <div className="w-full sm:max-w-xs">
              <Input
                aria-label="Cari hewan peliharaan"
                placeholder="Cari nama hewan atau ras..."
                value={petSearch}
                onChange={(e) => {
                  setPetSearch(e.target.value)
                  setPetPage(1)
                }}
                leftIcon={<Search className="h-4 w-4" />}
              />
            </div>
            <div className="w-44">
              <Select
                aria-label="Filter spesies hewan"
                value={speciesFilter}
                onChange={(e) => {
                  setSpeciesFilter(e.target.value)
                  setPetPage(1)
                }}
              >
                <option value="">Semua Spesies</option>
                <option value="dog">Anjing</option>
                <option value="cat">Kucing</option>
                <option value="other">Lainnya</option>
              </Select>
            </div>
          </div>

          {petsQuery.isLoading ? (
            <div className="flex justify-center py-12">
              <Spinner />
            </div>
          ) : petsQuery.isError ? (
            <div className="p-6">
              <QueryErrorState
                error={petsQuery.error}
                title="Gagal memuat data hewan"
                onRetry={() => petsQuery.refetch()}
              />
            </div>
          ) : pets.length === 0 ? (
            <div className="p-6">
              <EmptyState
                icon={<PawPrint className="h-6 w-6" />}
                title="Belum Ada Data Hewan"
                description="Daftarkan hewan peliharaan baru dan kaitkan dengan pemiliknya."
              />
            </div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-left text-sm">
                <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                  <tr>
                    <th className="px-5 py-3">Hewan</th>
                    <th className="px-5 py-3">Spesies & Ras</th>
                    <th className="px-5 py-3">Pemilik</th>
                    <th className="px-5 py-3">Kelamin & Berat</th>
                    <th className="px-5 py-3 text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {pets.map((pet) => {
                    const sp = SPECIES_META[pet.species] || { label: pet.species, variant: 'slate' }
                    return (
                      <tr key={pet.id} className="hover:bg-slate-50/70">
                        <td className="px-5 py-3.5">
                          <div className="flex items-center gap-3">
                            <PetAvatar photoUrl={pet.photo_url} name={pet.name} species={pet.species} size="sm" />
                            <span className="font-bold text-slate-900">{pet.name}</span>
                          </div>
                        </td>
                        <td className="px-5 py-3.5">
                          <div className="flex items-center gap-2">
                            <Badge variant={sp.variant}>{sp.label}</Badge>
                            <span className="text-xs text-slate-600">{pet.breed || '-'}</span>
                          </div>
                        </td>
                        <td className="px-5 py-3.5 text-xs text-slate-700">{pet.owner?.name || `Owner #${pet.owner_id}`}</td>
                        <td className="px-5 py-3.5 text-xs text-slate-600">
                          {GENDER_LABELS[pet.gender] || pet.gender} • {pet.weight != null ? `${pet.weight} kg` : '-'}
                        </td>
                        <td className="px-5 py-3.5 text-right">
                          <div className="inline-flex items-center gap-1.5">
                            <Button variant="ghost" size="sm" onClick={() => setPetModal({ open: true, data: pet })}>
                              <Edit2 className="h-3.5 w-3.5" />
                              Ubah
                            </Button>
                            {isAdmin ? (
                              <Button
                                variant="ghost"
                                size="sm"
                                aria-label={`Hapus hewan ${pet.name}`}
                                className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                onClick={() => setDeleteConfirm({ open: true, type: 'pet', item: pet })}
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

          <Pagination meta={petsMeta} onPageChange={setPetPage} />
        </Card>
      )}

      <OwnerFormModal
        isOpen={ownerModal.open}
        onClose={() => setOwnerModal({ open: false, data: null })}
        initialData={ownerModal.data}
      />

      <PetFormModal
        key={`${petModal.open ? 'open' : 'closed'}-${petModal.data?.id ?? 'new'}`}
        isOpen={petModal.open}
        onClose={() => setPetModal({ open: false, data: null })}
        initialData={petModal.data}
        owners={dropdownOwners}
      />

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, type: null, item: null })}
        loading={deleteMutation.isPending}
        title={deleteConfirm.type === 'owner' ? 'Hapus Data Pemilik?' : 'Hapus Data Hewan?'}
        description={`Data "${deleteConfirm.item?.name || ''}" akan dihapus permanen jika tidak memiliki relasi transaksi aktif.`}
        confirmText="Ya, Hapus"
        onConfirm={() =>
          deleteConfirm.item?.id && deleteMutation.mutate({ type: deleteConfirm.type, id: deleteConfirm.item.id })
        }
      />
    </div>
  )
}
