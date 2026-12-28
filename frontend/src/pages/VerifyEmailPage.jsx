import { useEffect, useRef, useState } from 'react'
import { AlertCircle, CheckCircle2 } from 'lucide-react'
import { Link, useSearchParams } from 'react-router-dom'
import { authApi } from '@/api/auth'
import { extractApiError } from '@/api/client'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'

export function VerifyEmailPage() {
  const [searchParams] = useSearchParams()
  const { isAuthenticated, user, refreshUser } = useAuth()
  const executedRef = useRef(false)

  const id = searchParams.get('id') || ''
  const hash = searchParams.get('hash') || ''
  const expires = searchParams.get('expires') || ''
  const signature = searchParams.get('signature') || ''
  const hasRequiredParams = Boolean(id && hash && expires && signature)

  const [status, setStatus] = useState(() => (hasRequiredParams ? 'loading' : 'error'))
  const [message, setMessage] = useState(() =>
    hasRequiredParams ? '' : 'Tautan verifikasi email tidak lengkap atau rusak.',
  )

  useEffect(() => {
    if (!hasRequiredParams || executedRef.current) return
    executedRef.current = true

    let cancelled = false
    async function runVerification() {
      try {
        const res = await authApi.verifyEmail({
          id: Number(id),
          hash,
          expires: Number(expires),
          signature,
        })
        if (cancelled) return
        setStatus('success')
        setMessage(
          res?.message ||
            'Email berhasil diverifikasi! Fitur pemulihan kata sandi kini aktif untuk akun Anda.',
        )
        if (isAuthenticated && typeof refreshUser === 'function') {
          try {
            await refreshUser()
          } catch {
            // Abaikan error refresh profil sementara
          }
        }
      } catch (error) {
        if (cancelled) return
        const parsed = extractApiError(
          error,
          'Tautan verifikasi email tidak valid atau sudah kedaluwarsa.',
        )
        setStatus('error')
        setMessage(parsed.message)
      }
    }

    runVerification()
    return () => {
      cancelled = true
    }
  }, [expires, hash, hasRequiredParams, id, isAuthenticated, refreshUser, signature])

  const backHref = isAuthenticated ? (user?.role === 'customer' ? '/portal' : '/') : '/login'
  const backLabel = isAuthenticated ? 'Kembali ke Aplikasi' : 'Masuk ke PetCare'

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
            <p className="-mt-0.5 text-xs text-slate-500">Verifikasi Alamat Email</p>
          </div>
        </div>

        <div className="rounded-3xl border border-slate-200/80 bg-white p-7 text-center shadow-sm sm:p-8">
          {status === 'loading' ? (
            <div className="space-y-4 py-4">
              <div className="flex justify-center">
                <Spinner />
              </div>
              <h1 className="text-lg font-extrabold text-slate-900">Memverifikasi Email Anda...</h1>
              <p className="text-sm text-slate-500">Mohon tunggu sebentar.</p>
            </div>
          ) : status === 'success' ? (
            <div className="space-y-4">
              <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
                <CheckCircle2 className="h-6 w-6" />
              </div>
              <h1 className="text-xl font-extrabold text-slate-900">Email Terverifikasi</h1>
              <p role="status" className="text-sm leading-relaxed text-slate-600">
                {message}
              </p>
              <div className="pt-2">
                <Link
                  to={backHref}
                  className="inline-flex w-full items-center justify-center rounded-xl bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-teal-700"
                >
                  {backLabel}
                </Link>
              </div>
            </div>
          ) : (
            <div className="space-y-4">
              <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
                <AlertCircle className="h-6 w-6" />
              </div>
              <h1 className="text-xl font-extrabold text-slate-900">Verifikasi Gagal</h1>
              <p role="alert" className="text-sm leading-relaxed text-slate-600">
                {message}
              </p>
              <div className="pt-2">
                <Link
                  to={backHref}
                  className="inline-flex w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800"
                >
                  {backLabel}
                </Link>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  )
}
