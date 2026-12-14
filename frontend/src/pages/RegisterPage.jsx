import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import {
  AlertCircle,
  Eye,
  EyeOff,
  Lock,
  Mail,
  MapPin,
  Phone,
  User,
} from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, useNavigate } from 'react-router-dom'
import { z } from 'zod'
import { extractApiError } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Input'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { Textarea } from '@/components/ui/Textarea'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'

const registerSchema = z
  .object({
    name: z.string().trim().min(1, 'Nama lengkap wajib diisi.').max(255),
    email: z.string().trim().min(1, 'Email wajib diisi.').email('Format email tidak valid.').max(255),
    phone: z.string().trim().min(6, 'Nomor telepon minimal 6 karakter.').max(30),
    address: z.string().max(1000).optional(),
    password: z.string().min(8, 'Kata sandi minimal 8 karakter.').max(128),
    password_confirmation: z.string().min(1, 'Konfirmasi kata sandi wajib diisi.'),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: 'Konfirmasi kata sandi tidak cocok.',
    path: ['password_confirmation'],
  })

export function RegisterPage() {
  const { register: registerAccount } = useAuth()
  const toast = useToast()
  const navigate = useNavigate()

  const [showPassword, setShowPassword] = useState(false)
  const [serverError, setServerError] = useState('')

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm({
    resolver: zodResolver(registerSchema),
    defaultValues: {
      name: '',
      email: '',
      phone: '',
      address: '',
      password: '',
      password_confirmation: '',
    },
  })

  async function onSubmit(values) {
    setServerError('')
    try {
      const user = await registerAccount({
        name: values.name,
        email: values.email,
        phone: values.phone,
        address: values.address?.trim() ? values.address.trim() : null,
        password: values.password,
        password_confirmation: values.password_confirmation,
      })
      toast.success(`Selamat datang, ${user.name}!`, 'Akun pemilik hewan Anda berhasil dibuat.')
      navigate('/portal', { replace: true })
    } catch (error) {
      const parsed = extractApiError(error, 'Gagal mendaftar. Periksa kembali data Anda.')
      setServerError(parsed.message)
      for (const [field, message] of Object.entries(parsed.fieldErrors || {})) {
        setError(field, { type: 'server', message })
      }
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-10">
      <div className="w-full max-w-lg space-y-6">
        <div className="flex items-center justify-center gap-3">
          <div className="teal-gradient flex h-11 w-11 items-center justify-center rounded-2xl text-white shadow-sm">
            <PetCareLogo className="h-6.5 w-6.5" />
          </div>
          <div>
            <p className="text-xl font-extrabold tracking-tight text-slate-900">
              Pet<span className="text-teal-600">Care</span> Portal
            </p>
            <p className="-mt-0.5 text-xs text-slate-500">Pendaftaran Akun Pemilik Hewan</p>
          </div>
        </div>

        <div className="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm sm:p-8">
          <div className="mb-6">
            <h1 className="text-2xl font-extrabold tracking-tight text-slate-900">Daftar Akun Customer</h1>
            <p className="mt-1 text-sm text-slate-500">
              Kelola data hewan kesayangan, buat janji temu dokter, lihat rekam medis, dan konsultasi langsung dengan klinik.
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
              label="Nama Lengkap"
              autoComplete="name"
              placeholder="Budi Santoso"
              leftIcon={<User className="h-4 w-4" />}
              error={errors.name?.message}
              {...register('name')}
            />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Input
                label="Alamat Email"
                type="email"
                autoComplete="email"
                placeholder="budi@email.com"
                leftIcon={<Mail className="h-4 w-4" />}
                error={errors.email?.message}
                {...register('email')}
              />
              <Input
                label="Nomor Telepon / WA"
                type="tel"
                autoComplete="tel"
                placeholder="081234567890"
                leftIcon={<Phone className="h-4 w-4" />}
                error={errors.phone?.message}
                {...register('phone')}
              />
            </div>

            <Textarea
              label="Alamat (Opsional)"
              rows={2}
              placeholder="Jl. Mawar No. 12, Jakarta"
              error={errors.address?.message}
              {...register('address')}
            />

            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <Input
                label="Kata Sandi"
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
                label="Konfirmasi Kata Sandi"
                type={showPassword ? 'text' : 'password'}
                autoComplete="new-password"
                placeholder="Ulangi kata sandi"
                leftIcon={<Lock className="h-4 w-4" />}
                error={errors.password_confirmation?.message}
                {...register('password_confirmation')}
              />
            </div>

            <Button type="submit" variant="primary" size="lg" loading={isSubmitting} className="mt-2 w-full">
              Daftar & Masuk ke Portal
            </Button>
          </form>

          <p className="mt-5 flex items-center justify-center gap-1.5 border-t border-slate-100 pt-5 text-xs text-slate-600">
            <MapPin className="h-3.5 w-3.5 text-teal-600" />
            Sudah punya akun?{' '}
            <Link to="/login" className="font-bold text-teal-700 hover:underline">
              Masuk di sini
            </Link>
          </p>
        </div>
      </div>
    </div>
  )
}
