import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation } from '@tanstack/react-query'
import { Eye, EyeOff, KeyRound, Lock } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { z } from 'zod'
import { authApi } from '@/api/auth'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { Modal } from '@/components/ui/Modal'
import { useToast } from '@/hooks/useToast'

const changePasswordSchema = z
  .object({
    current_password: z
      .string()
      .min(1, 'Kata sandi saat ini wajib diisi.')
      .max(128, 'Kata sandi maksimal 128 karakter.'),
    password: z
      .string()
      .min(8, 'Kata sandi baru minimal 8 karakter.')
      .max(128, 'Kata sandi baru maksimal 128 karakter.'),
    password_confirmation: z
      .string()
      .min(1, 'Konfirmasi kata sandi baru wajib diisi.'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Konfirmasi kata sandi baru tidak cocok.',
    path: ['password_confirmation'],
  })
  .refine((data) => data.password !== data.current_password, {
    message: 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
    path: ['password'],
  })

function ChangePasswordDialog({ onClose }) {
  const toast = useToast()
  const [showCurrent, setShowCurrent] = useState(false)
  const [showNew, setShowNew] = useState(false)
  const [showConfirm, setShowConfirm] = useState(false)

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors },
  } = useForm({
    resolver: zodResolver(changePasswordSchema),
    defaultValues: {
      current_password: '',
      password: '',
      password_confirmation: '',
    },
  })

  const mutation = useMutation({
    mutationFn: (payload) => authApi.changePassword(payload),
    onSuccess: (res) => {
      toast.success(
        'Kata sandi diperbarui',
        res?.message || 'Kata sandi berhasil diperbarui. Sesi di perangkat lain telah dikeluarkan.',
      )
      onClose?.()
    },
    onError: (err) => {
      const parsed = extractApiError(err, 'Gagal memperbarui kata sandi.')
      toast.error('Gagal mengganti kata sandi', parsed.message)
      for (const [field, msg] of Object.entries(parsed.fieldErrors)) {
        setError(field, { type: 'server', message: msg })
      }
    },
  })

  function onSubmit(values) {
    mutation.mutate(values)
  }

  return (
    <Modal
      isOpen
      onClose={onClose}
      preventClose={mutation.isPending}
      title="Ganti Kata Sandi"
      subtitle="Perbarui kata sandi akun Anda. Perangkat lain akan otomatis keluar."
      maxWidth="max-w-md"
    >
      <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
        <Input
          label="Kata Sandi Saat Ini"
          type={showCurrent ? 'text' : 'password'}
          autoComplete="current-password"
          placeholder="Masukkan kata sandi saat ini"
          leftIcon={<Lock className="h-4 w-4" />}
          error={errors.current_password?.message}
          rightElement={
            <button
              type="button"
              onClick={() => setShowCurrent((prev) => !prev)}
              aria-label={showCurrent ? 'Sembunyikan kata sandi saat ini' : 'Lihat kata sandi saat ini'}
              className="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            >
              {showCurrent ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          }
          {...register('current_password')}
        />

        <Input
          label="Kata Sandi Baru"
          type={showNew ? 'text' : 'password'}
          autoComplete="new-password"
          placeholder="Minimal 8 karakter"
          leftIcon={<KeyRound className="h-4 w-4" />}
          error={errors.password?.message}
          rightElement={
            <button
              type="button"
              onClick={() => setShowNew((prev) => !prev)}
              aria-label={showNew ? 'Sembunyikan kata sandi baru' : 'Lihat kata sandi baru'}
              className="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            >
              {showNew ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          }
          {...register('password')}
        />

        <Input
          label="Konfirmasi Kata Sandi Baru"
          type={showConfirm ? 'text' : 'password'}
          autoComplete="new-password"
          placeholder="Ulangi kata sandi baru"
          leftIcon={<KeyRound className="h-4 w-4" />}
          error={errors.password_confirmation?.message}
          rightElement={
            <button
              type="button"
              onClick={() => setShowConfirm((prev) => !prev)}
              aria-label={showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Lihat konfirmasi kata sandi'}
              className="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            >
              {showConfirm ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
            </button>
          }
          {...register('password_confirmation')}
        />

        <div className="flex justify-end gap-2 pt-2">
          <Button variant="outline" disabled={mutation.isPending} onClick={onClose}>
            Batal
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            Simpan Kata Sandi
          </Button>
        </div>
      </form>
    </Modal>
  )
}

export function ChangePasswordModal({ isOpen, onClose }) {
  if (!isOpen) return null
  return <ChangePasswordDialog onClose={onClose} />
}
