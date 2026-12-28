import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { AlertCircle, ArrowLeft, CheckCircle2, Mail } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link } from 'react-router-dom'
import { z } from 'zod'
import { authApi } from '@/api/auth'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { PetCareLogo } from '@/components/ui/PetCareLogo'

const forgotSchema = z.object({
  email: z
    .string()
    .trim()
    .min(1, 'Alamat email wajib diisi.')
    .max(255, 'Alamat email maksimal 255 karakter.')
    .email('Format alamat email tidak valid.'),
})

export function ForgotPasswordPage() {
  const [serverError, setServerError] = useState('')
  const [submittedMessage, setSubmittedMessage] = useState('')

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(forgotSchema),
    defaultValues: { email: '' },
  })

  async function onSubmit(values) {
    setServerError('')
    try {
      const res = await authApi.forgotPassword({ email: values.email })
      setSubmittedMessage(
        res?.message ||
          'Jika alamat email terdaftar dan sudah terverifikasi, tautan reset kata sandi telah dikirim ke kotak masuk Anda.',
      )
    } catch (error) {
      const parsed = extractApiError(error, 'Gagal memproses permintaan reset kata sandi.')
      setServerError(parsed.message)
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
            <p className="-mt-0.5 text-xs text-slate-500">Pemulihan Kata Sandi Akun</p>
          </div>
        </div>

        <div className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
          {submittedMessage ? (
            <div className="space-y-4 text-center">
              <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
                <CheckCircle2 className="h-6 w-6" />
              </div>
              <h1 className="text-xl font-extrabold text-slate-900">Periksa Kotak Masuk Email Anda</h1>
              <p role="status" className="text-sm leading-relaxed text-slate-600">
                {submittedMessage}
              </p>
              <p className="text-xs text-slate-500">
                Tidak menemukan email? Periksa folder <strong>Spam</strong> atau pastikan email akun Anda sudah
                diverifikasi sebelumnya.
              </p>
              <div className="pt-2">
                <Link
                  to="/login"
                  className="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700"
                >
                  <ArrowLeft className="h-4 w-4" />
                  Kembali ke Halaman Masuk
                </Link>
              </div>
            </div>
          ) : (
            <>
              <div className="mb-6">
                <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">Lupa Kata Sandi?</h1>
                <p className="mt-1 text-sm text-slate-500">
                  Masukkan alamat email akun yang sudah terverifikasi untuk menerima tautan pengaturan ulang kata sandi.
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
                  label="Alamat Email Terverifikasi"
                  type="email"
                  autoComplete="email"
                  placeholder="nama@email.com"
                  leftIcon={<Mail className="h-4 w-4" />}
                  error={errors.email?.message}
                  {...register('email')}
                />

                <Button type="submit" variant="primary" size="lg" loading={isSubmitting} className="w-full">
                  Kirim Tautan Reset Sandi
                </Button>
              </form>

              <p className="mt-5 text-center text-xs text-slate-600">
                Ingat kata sandi Anda?{' '}
                <Link to="/login" className="font-bold text-teal-700 hover:underline">
                  Kembali Masuk
                </Link>
              </p>
            </>
          )}
        </div>
      </div>
    </div>
  )
}
