import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import {
  AlertCircle,
  Eye,
  EyeOff,
  Lock,
  Mail,
  ShieldCheck,
  Stethoscope,
} from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { resolvePostAuthTarget } from '@/lib/navigation'

const CURRENT_YEAR = new Date().getFullYear()

const loginSchema = z.object({
  email: z
    .string()
    .trim()
    .min(1, 'Email wajib diisi.')
    .max(255, 'Email maksimal 255 karakter.')
    .email('Format email tidak valid.'),
  password: z
    .string()
    .min(1, 'Kata sandi wajib diisi.')
    .max(128, 'Kata sandi maksimal 128 karakter.'),
})

export function LoginPage() {
  const { login } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()
  const location = useLocation()

  const [showPassword, setShowPassword] = useState(false)
  const [serverError, setServerError] = useState('')

  const from = location.state?.from
  const showDemoLogin = import.meta.env.DEV || import.meta.env.VITE_ENABLE_DEMO_LOGIN === 'true'

  const {
    register,
    handleSubmit,
    setValue,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: '',
      password: '',
    },
  })

  function fillDemoAccount(email) {
    setValue('email', email, { shouldValidate: true })
    setValue('password', 'password', { shouldValidate: true })
    setServerError('')
  }

  async function onSubmit(values) {
    setServerError('')

    try {
      const user = await login(values)
      const roleLabel =
        user.role === 'admin' ? 'Admin Klinik' : user.role === 'doctor' ? 'Dokter Hewan' : 'Customer'
      toast.success(`Selamat datang, ${user.name}`, `Masuk sebagai ${roleLabel}`)
      const target = resolvePostAuthTarget(from, user.role)
      navigate(target, { replace: true })
    } catch (error) {
      const parsed = extractApiError(error, 'Gagal masuk. Periksa kembali email dan kata sandi Anda.')
      setServerError(parsed.message)

      if (parsed.fieldErrors?.email) {
        setError('email', { type: 'server', message: parsed.fieldErrors.email })
      }
      if (parsed.fieldErrors?.password) {
        setError('password', { type: 'server', message: parsed.fieldErrors.password })
      }
    }
  }

  return (
    <div className="grid min-h-screen bg-slate-50 lg:grid-cols-12">
      {/* Left Brand Showcase */}
      <div className="teal-gradient relative hidden flex-col justify-between overflow-hidden p-10 text-white lg:col-span-6 lg:flex xl:p-14">
        <div className="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-white/10 blur-2xl" />
        <div className="indigo-gradient absolute -bottom-24 -left-24 h-80 w-80 rounded-full opacity-35 blur-3xl" />

        <div className="relative z-10 flex items-center gap-3">
          <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/25 backdrop-blur-xs">
            <PetCareLogo className="h-6.5 w-6.5 text-white" />
          </div>
          <div>
            <p className="text-xl font-extrabold tracking-tight">PetCare Dashboard</p>
            <p className="text-xs text-teal-100">Klinik Hewan & Sistem Rekam Medis Terpadu</p>
          </div>
        </div>

        <div className="relative z-10 max-w-lg space-y-6">
          <h1 className="text-4xl font-extrabold leading-tight tracking-tight">
            Operasional Klinik Hewan Lebih Cepat, Aman, dan Terstruktur.
          </h1>

          <p className="text-sm leading-relaxed text-teal-50/90">
            Kelola janji temu anti-bentrok, reservasi ruang bedah/dental, rekam medis digital (EMR),
            statistik klinik, dan konsultasi klien realtime dalam satu portal staf terintegrasi.
          </p>

          <div className="grid grid-cols-2 gap-4 pt-2">
            <div className="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur-xs">
              <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-teal-100">
                <ShieldCheck className="h-4 w-4" />
                <span>Admin Klinik</span>
              </div>
              <p className="mt-1.5 text-xs text-teal-50/90">
                Master data, konfirmasi booking, reservasi ruangan, penugasan dokter, & analitik klinik.
              </p>
            </div>
            <div className="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur-xs">
              <div className="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-teal-100">
                <Stethoscope className="h-4 w-4" />
                <span>Dokter Hewan</span>
              </div>
              <p className="mt-1.5 text-xs text-teal-50/90">
                Jadwal praktik pribadi, pencatatan rekam medis (EMR), lampiran diagnosa, & chat pasien.
              </p>
            </div>
          </div>
        </div>

        <p className="relative z-10 text-xs text-teal-100/80">
          © {CURRENT_YEAR} PetCare — Kelompok Ambalogi
        </p>
      </div>

      {/* Right Login Card */}
      <div className="flex items-center justify-center px-4 py-10 sm:px-8 lg:col-span-6">
        <div className="w-full max-w-md space-y-6">
          {/* Mobile Brand */}
          <div className="flex items-center justify-center gap-3 lg:hidden">
            <div className="brand-gradient flex h-10 w-10 items-center justify-center rounded-xl text-white shadow-sm">
              <PetCareLogo className="h-6.5 w-6.5" />
            </div>
            <div>
              <p className="text-lg font-extrabold text-slate-900">
                Pet<span className="text-teal-600">Care</span>
              </p>
              <p className="-mt-0.5 text-xs text-slate-500">Portal Klinik &amp; Customer</p>
            </div>
          </div>

          <div className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
            <div className="mb-6">
              <h2 className="text-2xl font-extrabold tracking-tight text-slate-900">Masuk ke PetCare</h2>
              <p className="mt-1 text-sm text-slate-500">
                Gunakan akun Admin, Dokter, atau Customer yang terdaftar di sistem PetCare.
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
                label="Alamat Email"
                type="email"
                autoComplete="email"
                placeholder="nama@email.com"
                leftIcon={<Mail className="h-4 w-4" />}
                error={errors.email?.message}
                {...register('email')}
              />

              <div className="space-y-1.5">
                <Input
                  label="Kata Sandi"
                  type={showPassword ? 'text' : 'password'}
                  autoComplete="current-password"
                  placeholder="Masukkan kata sandi"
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
                <div className="flex justify-end">
                  <Link to="/forgot-password" className="text-xs font-semibold text-teal-700 hover:underline">
                    Lupa kata sandi?
                  </Link>
                </div>
              </div>

              <Button
                type="submit"
                variant="primary"
                size="lg"
                loading={isSubmitting}
                className="mt-2 w-full"
              >
                Masuk ke PetCare
              </Button>
            </form>

            <p className="mt-5 text-center text-xs text-slate-600">
              Pemilik hewan baru?{' '}
              <Link to="/register" className="font-bold text-teal-700 hover:underline">
                Daftar Akun Customer
              </Link>
            </p>

            {/* Dev Seeder Quick Fill */}
            {showDemoLogin ? (
              <div className="mt-6 border-t border-slate-100 pt-5">
                <p className="mb-2.5 text-xs font-semibold text-slate-500">
                  Akun Demo Seeder (Password: <code className="rounded bg-slate-100 px-1 py-0.5 text-slate-700">password</code>):
                </p>
                <div className="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    onClick={() => fillDemoAccount('admin@petcare.id')}
                    className="rounded-xl border border-indigo-200 bg-indigo-50/70 px-3 py-2 text-left text-xs transition hover:bg-indigo-100/70"
                  >
                    <p className="font-bold text-indigo-800">Admin Klinik</p>
                    <p className="truncate text-[11px] text-indigo-600">admin@petcare.id</p>
                  </button>
                  <button
                    type="button"
                    onClick={() => fillDemoAccount('andi@petcare.id')}
                    className="rounded-xl border border-teal-200 bg-teal-50/70 px-3 py-2 text-left text-xs transition hover:bg-teal-100/70"
                  >
                    <p className="font-bold text-teal-800">Dr. Andi Pratama</p>
                    <p className="truncate text-[11px] text-teal-600">andi@petcare.id</p>
                  </button>
                </div>
              </div>
            ) : null}
          </div>
        </div>
      </div>
    </div>
  )
}
