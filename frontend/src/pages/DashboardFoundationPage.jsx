import { useQuery } from '@tanstack/react-query'
import {
  Activity,
  ArrowRight,
  Building2,
  CalendarClock,
  ClipboardPlus,
  DoorOpen,
  MessageSquareText,
  PawPrint,
  RefreshCw,
  Stethoscope,
  Users,
  Wallet,
} from 'lucide-react'
import { Link } from 'react-router-dom'
import { extractApiError } from '@/api/client'
import { dashboardApi } from '@/api/dashboard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { PageHeader } from '@/components/ui/PageHeader'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'
import { formatCurrency } from '@/lib/format'

const MODULE_SHORTCUTS = [
  {
    to: '/bookings',
    title: 'Booking Janji Temu',
    desc: 'Jadwalkan pasien dan cegah bentrok jadwal dokter.',
    icon: CalendarClock,
    color: 'bg-teal-50 text-teal-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/reservations',
    title: 'Reservasi Ruangan',
    desc: 'Pantau ketersediaan ruang bedah, dental, dan rawat.',
    icon: DoorOpen,
    color: 'bg-indigo-50 text-indigo-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/medical-records',
    title: 'Rekam Medis (EMR)',
    desc: 'Diagnosa klinis, resep, lampiran lab, dan kontrol ulang.',
    icon: ClipboardPlus,
    color: 'bg-emerald-50 text-emerald-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/chat',
    title: 'Chat Konsultasi',
    desc: 'Percakapan klinis realtime via Laravel Reverb.',
    icon: MessageSquareText,
    color: 'bg-sky-50 text-sky-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/patients',
    title: 'Pemilik & Hewan',
    desc: 'Master data pemilik beserta daftar hewan peliharaan.',
    icon: PawPrint,
    color: 'bg-amber-50 text-amber-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/catalog',
    title: 'Layanan & Ruangan',
    desc: 'Tarif tindakan klinis, durasi, dan kapasitas ruangan.',
    icon: Building2,
    color: 'bg-violet-50 text-violet-700',
    roles: ['admin', 'doctor'],
  },
  {
    to: '/staff',
    title: 'Staf & Dokter',
    desc: 'Kelola akun admin dan spesialisasi dokter aktif.',
    icon: Users,
    color: 'bg-rose-50 text-rose-700',
    roles: ['admin'],
  },
]

export function DashboardFoundationPage() {
  const { user, hasRole } = useAuth()

  const summaryQuery = useQuery({
    queryKey: ['dashboard', 'summary'],
    queryFn: () => dashboardApi.getSummary(),
  })

  const summary = summaryQuery.data
  const visibleShortcuts = MODULE_SHORTCUTS.filter((item) => hasRole(item.roles))

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Selamat datang, ${user?.name || 'Staf'}`}
        subtitle="Fondasi React Frontend (Fase 9) telah terhubung ke Laravel 13 API dengan Sanctum dan TanStack Query."
        badge={
          <Badge variant={summary?.scope === 'doctor' ? 'teal' : 'indigo'}>
            {user?.role === 'admin' ? 'Cakupan: Seluruh Klinik' : 'Cakupan: Jadwal Dokter'}
          </Badge>
        }
        actions={
          <Button
            variant="outline"
            size="sm"
            onClick={() => summaryQuery.refetch()}
            loading={summaryQuery.isFetching}
          >
            <RefreshCw className="h-3.5 w-3.5" />
            Muat Ulang Ringkasan
          </Button>
        }
      />

      {/* API Summary Preview */}
      {summaryQuery.isLoading ? (
        <Card>
          <CardContent className="flex items-center justify-center gap-3 py-10 text-sm text-slate-600">
            <Spinner />
            <span>Mengambil ringkasan statistik dari `/api/v1/dashboard/summary`...</span>
          </CardContent>
        </Card>
      ) : summaryQuery.isError ? (
        <Card className="border-amber-200 bg-amber-50/50">
          <CardContent className="flex flex-col gap-2 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
              <p className="text-sm font-bold text-amber-900">Koneksi API Dashboard Belum Tersedia</p>
              <p className="text-xs text-amber-800">
                {extractApiError(summaryQuery.error).message}
              </p>
            </div>
            <Button variant="secondary" size="sm" onClick={() => summaryQuery.refetch()}>
              Coba Lagi
            </Button>
          </CardContent>
        </Card>
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <Card>
            <CardContent className="flex items-center justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Booking Hari Ini
                </p>
                <p className="mt-1 text-2xl font-extrabold text-slate-900">
                  {summary?.bookings?.today ?? 0}
                </p>
                <p className="mt-1 text-xs text-slate-500">
                  Bulan ini: {summary?.bookings?.current_month ?? 0} janji
                </p>
              </div>
              <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
                <CalendarClock className="h-5 w-5" />
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="flex items-center justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Pasien & Pemilik
                </p>
                <p className="mt-1 text-2xl font-extrabold text-slate-900">
                  {summary?.totals?.total_pets ?? 0}
                </p>
                <p className="mt-1 text-xs text-slate-500">
                  Dari {summary?.totals?.total_owners ?? 0} pemilik hewan
                </p>
              </div>
              <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                <PawPrint className="h-5 w-5" />
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="flex items-center justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Operasional Aktif
                </p>
                <p className="mt-1 text-2xl font-extrabold text-slate-900">
                  {summary?.operations?.active_room_reservations ?? 0}
                </p>
                <p className="mt-1 text-xs text-slate-500">
                  EMR periode ini: {summary?.operations?.medical_records_period ?? 0}
                </p>
              </div>
              <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                <Activity className="h-5 w-5" />
              </div>
            </CardContent>
          </Card>

          <Card>
            <CardContent className="flex items-center justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">
                  Pendapatan Periode
                </p>
                <p className="mt-1 text-xl font-extrabold text-slate-900">
                  {formatCurrency(summary?.revenue?.period_completed ?? 0)}
                </p>
                <p className="mt-1 flex items-center gap-1 text-xs text-slate-500">
                  <Stethoscope className="h-3.5 w-3.5 text-teal-600" />
                  {summary?.totals?.active_doctors ?? 0} dokter aktif
                </p>
              </div>
              <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
                <Wallet className="h-5 w-5" />
              </div>
            </CardContent>
          </Card>
        </div>
      )}

      {/* Module Shortcuts */}
      <Card>
        <CardHeader
          title="Modul Aplikasi PetCare"
          subtitle="Navigasi cepat menuju setiap modul REST API yang siap dibangun UI lengkapnya pada Fase 10."
          action={<Badge variant="slate">{visibleShortcuts.length} Modul Tersedia</Badge>}
        />
        <CardContent>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
            {visibleShortcuts.map((item) => {
              const Icon = item.icon
              return (
                <Link
                  key={item.to}
                  to={item.to}
                  className="group flex items-start gap-3.5 rounded-2xl border border-slate-200/80 p-4 transition hover:border-teal-300 hover:bg-teal-50/30"
                >
                  <div className={`flex h-10 w-10 shrink-0 items-center justify-center rounded-xl ${item.color}`}>
                    <Icon className="h-5 w-5" />
                  </div>
                  <div className="min-w-0 flex-1">
                    <div className="flex items-center justify-between gap-2">
                      <p className="text-sm font-bold text-slate-900 group-hover:text-teal-700">
                        {item.title}
                      </p>
                      <ArrowRight className="h-4 w-4 text-slate-400 transition group-hover:translate-x-0.5 group-hover:text-teal-600" />
                    </div>
                    <p className="mt-1 text-xs leading-relaxed text-slate-500">{item.desc}</p>
                  </div>
                </Link>
              )
            })}
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
