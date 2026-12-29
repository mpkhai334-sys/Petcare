import { useEffect, useId, useMemo, useRef } from 'react'
import { ImagePlus, Trash2, X } from 'lucide-react'
import { PetAvatar } from '@/components/pets/PetAvatar'

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp']
const MAX_PHOTO_BYTES = 2 * 1024 * 1024

export function PetPhotoField({
  selectedFile,
  onSelectFile,
  existingPhotoUrl = null,
  removePhoto = false,
  onToggleRemove,
  petName = '',
  species = 'cat',
  disabled = false,
  error = '',
  onValidationError,
}) {
  const inputId = useId()
  const helpId = `${inputId}-help`
  const errorId = `${inputId}-error`
  const inputRef = useRef(null)

  const localPreviewUrl = useMemo(
    () => (selectedFile ? URL.createObjectURL(selectedFile) : null),
    [selectedFile],
  )

  useEffect(() => {
    if (!localPreviewUrl) {
      return undefined
    }

    return () => {
      URL.revokeObjectURL(localPreviewUrl)
    }
  }, [localPreviewUrl])

  const showExistingPhoto = Boolean(existingPhotoUrl) && !removePhoto && !localPreviewUrl

  function handleFileChange(event) {
    const file = event.target.files?.[0] ?? null
    if (!file) return

    if (!ALLOWED_TYPES.includes(file.type)) {
      onValidationError?.('Format foto harus JPG, PNG, atau WebP.')
      onSelectFile(null)
      if (inputRef.current) inputRef.current.value = ''
      return
    }

    if (file.size > MAX_PHOTO_BYTES) {
      onValidationError?.('Ukuran foto hewan maksimal 2 MB.')
      onSelectFile(null)
      if (inputRef.current) inputRef.current.value = ''
      return
    }

    onValidationError?.('')
    onToggleRemove?.(false)
    onSelectFile(file)
  }

  function handleClearSelected() {
    onSelectFile(null)
    onValidationError?.('')
    if (inputRef.current) inputRef.current.value = ''
  }

  const describedBy = error ? `${helpId} ${errorId}` : helpId

  return (
    <div className="space-y-2">
      <label htmlFor={inputId} className="block text-sm font-semibold text-slate-700">
        Foto Hewan (Opsional)
      </label>

      <div className="flex flex-wrap items-center gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5">
        {localPreviewUrl ? (
          <div className="relative h-20 w-20 shrink-0 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <img
              src={localPreviewUrl}
              alt={`Pratinjau foto ${petName || 'hewan peliharaan'}`}
              className="h-full w-full object-cover"
            />
          </div>
        ) : showExistingPhoto ? (
          <PetAvatar photoUrl={existingPhotoUrl} name={petName} species={species} size="lg" />
        ) : (
          <PetAvatar photoUrl={null} name={petName} species={species} size="lg" />
        )}

        <div className="min-w-0 flex-1 space-y-2">
          <div className="relative flex flex-wrap items-center gap-2">
            <input
              ref={inputRef}
              id={inputId}
              name="photo"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              disabled={disabled}
              aria-describedby={describedBy}
              aria-invalid={error ? 'true' : undefined}
              onChange={handleFileChange}
              className="peer sr-only"
            />
            <label
              htmlFor={inputId}
              className={`inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-2xs transition hover:border-teal-400 hover:bg-teal-50/50 hover:text-teal-700 peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-teal-500 peer-focus-visible:ring-offset-2 ${
                disabled ? 'pointer-events-none opacity-50' : ''
              }`}
            >
              <ImagePlus aria-hidden="true" className="h-4 w-4" />
              {localPreviewUrl || showExistingPhoto ? 'Ganti Foto' : 'Pilih Foto'}
            </label>

            {selectedFile ? (
              <button
                type="button"
                disabled={disabled}
                onClick={handleClearSelected}
                className="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 disabled:opacity-50"
              >
                <X aria-hidden="true" className="h-3.5 w-3.5" />
                Batal Pilih
              </button>
            ) : showExistingPhoto && onToggleRemove ? (
              <button
                type="button"
                disabled={disabled}
                onClick={() => onToggleRemove(true)}
                className="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 focus-visible:ring-offset-2 disabled:opacity-50"
              >
                <Trash2 aria-hidden="true" className="h-3.5 w-3.5" />
                Hapus Foto
              </button>
            ) : removePhoto && existingPhotoUrl && onToggleRemove ? (
              <button
                type="button"
                disabled={disabled}
                onClick={() => onToggleRemove(false)}
                className="inline-flex min-h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-2 disabled:opacity-50"
              >
                Urungkan Hapus
              </button>
            ) : null}
          </div>

          {selectedFile ? (
            <p className="truncate text-xs font-medium text-teal-700">Dipilih: {selectedFile.name}</p>
          ) : removePhoto && existingPhotoUrl ? (
            <p className="text-xs font-medium text-rose-600">Foto lama akan dihapus saat perubahan disimpan.</p>
          ) : null}

          <p id={helpId} className="text-xs text-slate-500">
            Format JPG, PNG, atau WebP, ukuran maksimal 2 MB.
          </p>
        </div>
      </div>

      {error ? (
        <p id={errorId} role="alert" className="text-xs font-medium text-rose-600">
          {error}
        </p>
      ) : null}
    </div>
  )
}
