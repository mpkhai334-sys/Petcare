import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { AlertCircle, ArrowLeft, Eye, EyeOff, Lock } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { z } from 'zod'
import { authApi } from '@/api/auth'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { useToast } from '@/hooks/useToast'

const resetSchema = z
  .object({
    password: z
      .string()
      .min(8, 'Kata sandi baru minimal 8 karakter.')
      .max(128, 'Kata sandi baru maksimal 128 karakter.'),
    password_confirmation: z.string().min(1, 'Konfirmasi kata sandi baru wajib diisi.'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Konfirmasi kata sandi baru tidak cocok.',
    path: ['password_confirmation'],
  })

export function ResetPasswordPage() {
  const [searchParams] = useSearchParams()
  const navigate = useNavigate()
  const toast = useToast()

  const token = searchParams.get('token') || ''
  const email = searchParams.get('email') || ''
  const hasRequiredParams = Boolean(token && email)

  const [showPassword, setShowPassword] = useState(false)
  const [serverError, setServerError] = useState('')

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(resetSchema),
    defaultValues: {
      password: '',
      password_confirmation: '',
    },
  })

  async function onSubmit(values) {
    setServerError('')
    try {
      const res = await authApi.resetPassword({
        email,
        token,
        password: values.password,
        password_confirmation: values.password_confirmation,
      })
      toast.success(
        'Kata sandi diperbarui',
        res?.message || 'Silakan masuk menggunakan kata sandi baru Anda.',
      )
      navigate('/login', { replace: true })
    } catch (error) {
      const parsed = extractApiError(
        error,
        'Tautan reset kata sandi tidak valid atau sudah kedaluwarsa.',
      )
      setServerError(parsed.message)
      for (const [field, message] of Object.entries(parsed.fieldErrors || {})) {
        if (field === 'password' || field === 'password_confirmation') {
          setError(field, { type: 'server', message })
        }
      }
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
      <div className="w-full max-w-md space-y-6">
        <div className="flex items-center justify-center gap-3">
          <div className="brand-gradient flex h-11 w-11 items-center justify-center rounded-2xl text-white shadow-sm">
            <PetCareLogo className="h-7 w-7" />
          </div>
          <div>
            <p className="text-xl font-extrabold tracking-tight text-slate-900">
              Pet<span className="text-teal-600">Care</span>
            </p>
            <p className="-mt-0.5 text-xs text-slate-500">Atur Ulang Kata Sandi</p>
          </div>
        </div>

        <div className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
          {!hasRequiredParams ? (
            <div className="space-y-4 text-center">
              <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                <AlertCircle className="h-6 w-6" />
              </div>
              <h1 className="text-xl font-extrabold text-slate-900">Tautan Reset Tidak Valid</h1>
              <p className="text-sm text-slate-600">
                Tautan reset kata sandi tidak lengkap atau sudah tidak berlaku. Silakan ajukan permintaan reset baru.
              </p>
              <Link
                to="/forgot-password"
                className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700"
              >
                Minta Tautan Baru
              </Link>
            </div>
          ) : (
            <>
              <div className="mb-6">
                <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">Buat Kata Sandi Baru</h1>
                <p className="mt-1 text-sm text-slate-500">
                  Mengatur ulang kata sandi untuk akun <strong className="text-slate-700">{email}</strong>.
                </p>
              </div>

              {serverError ? (
                <div
                  role="alert"
                  className="mb-5 flex items-start gap-2.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-sm text-rose-800"
                >
                  <AlertCircle className="mt-0.5 h-4.5 w-4.5 shrink-0 text-rose-600" />
                  <span className="min-w-0 break-words">{serverError}</span>
                </div>
              ) : null}

              <form onSubmit={handleSubmit(onSubmit)} className="space-y-4" noValidate>
                <Input
                  label="Kata Sandi Baru"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="Minimal 8 karakter"
                  leftIcon={<Lock className="h-4 w-4" />}
                  error={errors.password?.message}
                  rightElement={
                    <button
                      type="button"
                      onClick={() => setShowPassword((prev) => !prev)}
                      aria-label={showPassword ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'}
                      className="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                    >
                      {showPassword ? <EyeOff className="h-4 w-4" /> : <Eye className="h-4 w-4" />}
                    </button>
                  }
                  {...register('password')}
                />

                <Input
                  label="Konfirmasi Kata Sandi Baru"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="new-password"
                  placeholder="Ulangi kata sandi baru"
                  leftIcon={<Lock className="h-4 w-4" />}
                  error={errors.password_confirmation?.message}
                  {...register('password_confirmation')}
                />

                <Button type="submit" variant="primary" size="lg" loading={isSubmitting} className="w-full">
                  Simpan Kata Sandi Baru
                </Button>
              </form>

              <p className="mt-5 text-center text-xs text-slate-600">
                <Link to="/login" className="inline-flex items-center gap-1 font-bold text-teal-700 hover:underline">
                  <ArrowLeft className="h-3.5 w-3.5" />
                  Kembali ke Halaman Masuk
                </Link>
              </p>
            </>
          )}
        </div>
      </div>
    </div>
  )
}
