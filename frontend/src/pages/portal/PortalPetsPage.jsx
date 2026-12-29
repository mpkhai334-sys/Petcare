import { useEffect, useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Edit2, PawPrint, Plus, Trash2 } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { portalApi } from '@/api/portal'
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
import { useToast } from '@/hooks/useToast'
import { getTodayDateInput } from '@/lib/format'
import { GENDER_LABELS, SPECIES_META } from '@/lib/status'

const petSchema = z.object({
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

function PortalPetModal({ isOpen, onClose, initialData }) {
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
    mutationFn: (payload) => (isEditing ? portalApi.updatePet(initialData.id, payload) : portalApi.createPet(payload)),
    onSuccess: (res) => {
      queryClient.invalidateQueries({ queryKey: ['portal-pets'] })
      toast.success(res?.message || 'Data hewan berhasil disimpan.')
      onClose()
    },
    onError: (err) => {
      const parsed = extractApiError(err)
      toast.error('Gagal menyimpan hewan', parsed.message)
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

  return (
    <Modal
      isOpen={isOpen}
      onClose={onClose}
      preventClose={mutation.isPending}
      title={isEditing ? 'Ubah Data Hewan' : 'Tambah Hewan Peliharaan'}
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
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
            label="Berat (kg)"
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
        <Textarea label="Catatan / Alergi (Opsional)" error={errors.notes?.message} {...register('notes')} />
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

export function PortalPetsPage() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [page, setPage] = useState(1)
  const [modal, setModal] = useState({ open: false, data: null })
  const [deleteConfirm, setDeleteConfirm] = useState({ open: false, item: null })

  const petsQuery = useQuery({
    queryKey: ['portal-pets', { page }],
    queryFn: () => portalApi.listPets({ page, per_page: 10 }),
  })

  const deleteMutation = useMutation({
    mutationFn: (id) => portalApi.deletePet(id),
    onSuccess: (res) => {
      if (pets.length <= 1 && page > 1) {
        setPage((p) => Math.max(1, p - 1))
      }
      queryClient.invalidateQueries({ queryKey: ['portal-pets'] })
      toast.success(res?.message || 'Data hewan dihapus.')
      setDeleteConfirm({ open: false, item: null })
    },
    onError: (err) => toast.error('Gagal menghapus hewan', extractApiError(err).message),
  })

  const pets = petsQuery.data?.data ?? []
  const meta = petsQuery.data?.meta

  return (
    <div className="space-y-6">
      <PageHeader
        title="Hewan Peliharaan Saya"
        subtitle="Daftarkan hewan kesayangan Anda agar lebih mudah saat membuat janji temu dokter."
        actions={
          <Button size="sm" onClick={() => setModal({ open: true, data: null })}>
            <Plus className="h-4 w-4" />
            Tambah Hewan
          </Button>
        }
      />

      <Card>
        {petsQuery.isLoading ? (
          <div className="flex justify-center py-12">
            <Spinner />
          </div>
        ) : petsQuery.isError ? (
          <div className="p-6">
            <QueryErrorState error={petsQuery.error} title="Gagal memuat daftar hewan" onRetry={() => petsQuery.refetch()} />
          </div>
        ) : pets.length === 0 ? (
          <div className="p-6">
            <EmptyState
              icon={<PawPrint className="h-6 w-6" />}
              title="Belum Ada Hewan Terdaftar"
              description="Tambahkan data hewan peliharaan pertama Anda."
            />
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-left text-sm">
              <thead className="border-b border-slate-100 bg-slate-50/80 text-xs font-bold uppercase tracking-wider text-slate-500">
                <tr>
                  <th className="px-5 py-3">Nama Hewan</th>
                  <th className="px-5 py-3">Spesies & Ras</th>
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
                        <Badge variant={sp.variant}>{sp.label}</Badge>
                        {pet.breed ? <span className="ml-2 text-xs text-slate-500">{pet.breed}</span> : null}
                      </td>
                      <td className="px-5 py-3.5 text-xs text-slate-600">
                        {GENDER_LABELS[pet.gender] || pet.gender}
                        {pet.weight != null ? ` • ${pet.weight} kg` : ''}
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        <div className="inline-flex items-center gap-1.5">
                          <Button
                            variant="ghost"
                            size="sm"
                            aria-label={`Ubah data ${pet.name}`}
                            onClick={() => setModal({ open: true, data: pet })}
                          >
                            <Edit2 className="h-3.5 w-3.5" />
                          </Button>
                          <Button
                            variant="ghost"
                            size="sm"
                            aria-label={`Hapus ${pet.name}`}
                            className="text-rose-600 hover:bg-rose-50"
                            onClick={() => setDeleteConfirm({ open: true, item: pet })}
                          >
                            <Trash2 className="h-3.5 w-3.5" />
                          </Button>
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

      <PortalPetModal
        key={`${modal.open ? 'open' : 'closed'}-${modal.data?.id ?? 'new'}`}
        isOpen={modal.open}
        onClose={() => setModal({ open: false, data: null })}
        initialData={modal.data}
      />

      <ConfirmDialog
        isOpen={deleteConfirm.open}
        onClose={() => setDeleteConfirm({ open: false, item: null })}
        loading={deleteMutation.isPending}
        title="Hapus Data Hewan?"
        description={`Hapus "${deleteConfirm.item?.name || ''}" dari daftar hewan Anda?`}
        confirmText="Ya, Hapus"
        onConfirm={() => deleteConfirm.item?.id && deleteMutation.mutate(deleteConfirm.item.id)}
      />
    </div>
  )
}
