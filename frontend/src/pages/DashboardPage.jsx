import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import {
  Activity,
  Award,
  CalendarClock,
  DoorOpen,
  PawPrint,
  RefreshCw,
  Stethoscope,
  TrendingUp,
  Wallet,
} from 'lucide-react'
import {
  Area,
  AreaChart,
  CartesianGrid,
  Cell,
  Pie,
  PieChart,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis,
} from 'recharts'
import { extractApiError } from '@/api/client'
import { dashboardApi } from '@/api/dashboard'
import { doctorsApi } from '@/api/masterData'
import { AiClinicInsightCard } from '@/components/dashboard/AiClinicInsightCard'
import { Badge } from '@/components/ui/Badge'
import { Button } from '@/components/ui/Button'
import { Card, CardContent, CardHeader } from '@/components/ui/Card'
import { PageHeader } from '@/components/ui/PageHeader'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'
import { formatCurrency, formatDateTime, formatTimeShort, getTodayDateInput } from '@/lib/format'
import { BOOKING_STATUS_META, RESERVATION_STATUS_META, SPECIES_META } from '@/lib/status'

export function DashboardPage() {
  const { user, isAdmin } = useAuth()
  const [selectedDate, setSelectedDate] = useState(() => getTodayDateInput())
  const [selectedDoctorId, setSelectedDoctorId] = useState('')
  const [trendPeriod, setTrendPeriod] = useState('monthly')
  const [insightRefreshNonce, setInsightRefreshNonce] = useState(0)

  const filterParams = {
    date: selectedDate || undefined,
    doctor_id: isAdmin && selectedDoctorId ? Number(selectedDoctorId) : undefined,
  }

  const doctorsQuery = useQuery({
    queryKey: ['doctors', 'active'],
    queryFn: () => doctorsApi.list({ is_active: 1, per_page: 100 }),
    enabled: isAdmin,
  })

  const summaryQuery = useQuery({
    queryKey: ['dashboard', 'summary', filterParams],
    queryFn: () => dashboardApi.getSummary(filterParams),
  })

  const trendQuery = useQuery({
    queryKey: ['dashboard', 'visits-trend', trendPeriod, filterParams.doctor_id],
    queryFn: () =>
      dashboardApi.getVisitsTrend({
        period: trendPeriod,
        months: 6,
        days: 14,
        doctor_id: filterParams.doctor_id,
      }),
  })

  const speciesQuery = useQuery({
    queryKey: ['dashboard', 'species-distribution', filterParams.doctor_id],
    queryFn: () => dashboardApi.getSpeciesDistribution({ doctor_id: filterParams.doctor_id }),
  })

  const topTreatmentsQuery = useQuery({
    queryKey: ['dashboard', 'top-treatments', filterParams.doctor_id],
    queryFn: () => dashboardApi.getTopTreatments({ limit: 5, doctor_id: filterParams.doctor_id }),
  })

  const scheduleQuery = useQuery({
    queryKey: ['dashboard', 'schedule', filterParams],
    queryFn: () => dashboardApi.getSchedule(filterParams),
  })

  const summary = summaryQuery.data
  const doctors = doctorsQuery.data?.data ?? []
  const trendItems = trendQuery.data?.items ?? []
  const speciesItems = (speciesQuery.data?.items ?? []).map((item) => ({
    ...item,
    label: SPECIES_META[item.species]?.label || item.species,
    fill: SPECIES_META[item.species]?.color || '#64748b',
  }))
  const topTreatments = topTreatmentsQuery.data?.items ?? []
  const staffSchedules = scheduleQuery.data?.staff_schedules ?? []
  const roomReservations = scheduleQuery.data?.room_reservations ?? []

  const isRefreshing =
    summaryQuery.isFetching ||
    trendQuery.isFetching ||
    speciesQuery.isFetching ||
    topTreatmentsQuery.isFetching ||
    scheduleQuery.isFetching

  function refreshAll() {
    summaryQuery.refetch()
    trendQuery.refetch()
    speciesQuery.refetch()
    topTreatmentsQuery.refetch()
    scheduleQuery.refetch()
    setInsightRefreshNonce((n) => n + 1)
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Dashboard ${isAdmin ? 'Klinik' : 'Dokter'}`}
        subtitle={`Ringkasan operasional, analitik kunjungan, dan jadwal klinik untuk ${user?.name || 'Staf'}.`}
        badge={
          <Badge variant={isAdmin ? 'indigo' : 'teal'}>
            {isAdmin ? (selectedDoctorId ? 'Filter Per Dokter' : 'Seluruh Klinik') : 'Jadwal Pribadi'}
          </Badge>
        }
        actions={
          <div className="flex flex-wrap items-center gap-2">
            <input
              type="date"
              value={selectedDate}
              onChange={(e) => setSelectedDate(e.target.value || getTodayDateInput())}
              aria-label="Tanggal referensi dashboard"
              className="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 focus:border-teal-500 focus:outline-none"
            />
            {isAdmin ? (
              <select
                value={selectedDoctorId}
                onChange={(e) => setSelectedDoctorId(e.target.value)}
                aria-label="Filter dokter dashboard"
                className="h-9 rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-700 focus:border-teal-500 focus:outline-none"
              >
                <option value="">Semua Dokter</option>
                {doctors.map((doc) => (
                  <option key={doc.id} value={doc.id}>
                    {doc.name}
                  </option>
                ))}
              </select>
            ) : null}
            <Button variant="outline" size="sm" onClick={refreshAll} loading={isRefreshing}>
              <RefreshCw className="h-3.5 w-3.5" />
              Refresh
            </Button>
          </div>
        }
      />

      {summaryQuery.isError ? (
        <Card className="border-amber-200 bg-amber-50/60">
          <CardContent className="flex items-center justify-between gap-3 py-4">
            <p className="text-sm font-medium text-amber-900">
              {extractApiError(summaryQuery.error).message}
            </p>
            <Button variant="secondary" size="sm" onClick={refreshAll}>
              Coba Lagi
            </Button>
          </CardContent>
        </Card>
      ) : null}

      {/* KPI Summary Cards */}
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Card>
          <CardContent className="flex items-center justify-between">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Booking Tanggal Ini</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summaryQuery.isLoading || summaryQuery.isError ? '—' : (summary?.bookings?.today ?? 0)}
              </p>
              <p className="mt-1 text-xs text-slate-500">
                {summaryQuery.isLoading
                  ? 'Memuat ringkasan...'
                  : summaryQuery.isError
                    ? 'Data tidak tersedia'
                    : `Bulan ini: ${summary?.bookings?.current_month ?? 0} (${summary?.bookings?.month_over_month_growth ?? 0}% MoM)`}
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
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Pasien & Pemilik</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summaryQuery.isLoading || summaryQuery.isError ? '—' : (summary?.totals?.total_pets ?? 0)}
              </p>
              <p className="mt-1 text-xs text-slate-500">
                {summaryQuery.isLoading
                  ? 'Memuat ringkasan...'
                  : summaryQuery.isError
                    ? 'Data tidak tersedia'
                    : `${summary?.totals?.total_owners ?? 0} pemilik • ${summary?.totals?.active_doctors ?? 0} dokter aktif`}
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
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Ruangan & Rekam Medis</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">
                {summaryQuery.isLoading || summaryQuery.isError
                  ? '—'
                  : (summary?.operations?.active_room_reservations ?? 0)}
              </p>
              <p className="mt-1 text-xs text-slate-500">
                {summaryQuery.isLoading
                  ? 'Memuat ringkasan...'
                  : summaryQuery.isError
                    ? 'Data tidak tersedia'
                    : `EMR periode: ${summary?.operations?.medical_records_period ?? 0} • Follow-up: ${summary?.operations?.upcoming_follow_ups ?? 0}`}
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
              <p className="text-xs font-semibold uppercase tracking-wide text-slate-500">Pendapatan Periode</p>
              <p className="mt-1 text-xl font-extrabold text-slate-900">
                {summaryQuery.isLoading || summaryQuery.isError
                  ? '—'
                  : formatCurrency(summary?.revenue?.period_completed ?? 0)}
              </p>
              <p className="mt-1 text-xs text-slate-500">
                {summaryQuery.isLoading
                  ? 'Memuat ringkasan...'
                  : summaryQuery.isError
                    ? 'Data tidak tersedia'
                    : `Hari ini: ${formatCurrency(summary?.revenue?.today_completed ?? 0)}`}
              </p>
            </div>
            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
              <Wallet className="h-5 w-5" />
            </div>
          </CardContent>
        </Card>
      </div>

      {/* AI Clinic Insight */}
      <AiClinicInsightCard filterParams={filterParams} refreshNonce={insightRefreshNonce} />

      {/* Charts Row */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <Card className="lg:col-span-8">
          <CardHeader
            title="Tren Kunjungan Pasien"
            subtitle="Perbandingan total janji temu dan pemeriksaan selesai."
            action={
              <div className="inline-flex rounded-xl border border-slate-200 bg-slate-50 p-0.5">
                <button
                  type="button"
                  onClick={() => setTrendPeriod('monthly')}
                  className={`rounded-lg px-2.5 py-1 text-xs font-semibold transition ${
                    trendPeriod === 'monthly' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
                  }`}
                >
                  Bulanan
                </button>
                <button
                  type="button"
                  onClick={() => setTrendPeriod('daily')}
                  className={`rounded-lg px-2.5 py-1 text-xs font-semibold transition ${
                    trendPeriod === 'daily' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
                  }`}
                >
                  Harian
                </button>
              </div>
            }
          />
          <CardContent>
            {trendQuery.isLoading ? (
              <div className="flex h-64 items-center justify-center">
                <Spinner />
              </div>
            ) : trendQuery.isError ? (
              <QueryErrorState
                compact
                error={trendQuery.error}
                title="Gagal memuat tren kunjungan"
                onRetry={() => trendQuery.refetch()}
              />
            ) : trendItems.length === 0 ? (
              <p className="py-16 text-center text-sm text-slate-500">Belum ada data kunjungan pada rentang ini.</p>
            ) : (
              <div className="h-68 w-full">
                <ResponsiveContainer width="100%" height="100%">
                  <AreaChart data={trendItems} margin={{ top: 10, right: 16, left: -16, bottom: 0 }}>
                    <defs>
                      <linearGradient id="colorTotal" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#0d9488" stopOpacity={0.28} />
                        <stop offset="95%" stopColor="#0d9488" stopOpacity={0} />
                      </linearGradient>
                      <linearGradient id="colorCompleted" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="5%" stopColor="#6366f1" stopOpacity={0.25} />
                        <stop offset="95%" stopColor="#6366f1" stopOpacity={0} />
                      </linearGradient>
                    </defs>
                    <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
                    <XAxis dataKey="label" tick={{ fontSize: 11, fill: '#64748b' }} />
                    <YAxis allowDecimals={false} tick={{ fontSize: 11, fill: '#64748b' }} />
                    <Tooltip
                      contentStyle={{ borderRadius: '12px', borderColor: '#e2e8f0', fontSize: '12px' }}
                    />
                    <Area
                      type="monotone"
                      dataKey="total"
                      name="Total Booking"
                      stroke="#0d9488"
                      strokeWidth={2}
                      fillOpacity={1}
                      fill="url(#colorTotal)"
                    />
                    <Area
                      type="monotone"
                      dataKey="completed"
                      name="Selesai"
                      stroke="#6366f1"
                      strokeWidth={2}
                      fillOpacity={1}
                      fill="url(#colorCompleted)"
                    />
                  </AreaChart>
                </ResponsiveContainer>
              </div>
            )}
          </CardContent>
        </Card>

        <Card className="lg:col-span-4">
          <CardHeader title="Distribusi Spesies" subtitle="Komposisi pasien hewan terdaftar." />
          <CardContent>
            {speciesQuery.isLoading ? (
              <div className="flex h-64 items-center justify-center">
                <Spinner />
              </div>
            ) : speciesQuery.isError ? (
              <QueryErrorState
                compact
                error={speciesQuery.error}
                title="Gagal memuat distribusi spesies"
                onRetry={() => speciesQuery.refetch()}
              />
            ) : (speciesQuery.data?.total_pets ?? 0) === 0 ? (
              <div className="flex h-64 items-center justify-center text-center text-xs text-slate-400">
                Belum ada data pasien terdaftar untuk menampilkan distribusi spesies.
              </div>
            ) : (
              <div className="space-y-4">
                <div className="h-48 w-full">
                  <ResponsiveContainer width="100%" height="100%">
                    <PieChart>
                      <Pie
                        data={speciesItems}
                        dataKey="count"
                        nameKey="label"
                        innerRadius={45}
                        outerRadius={72}
                        paddingAngle={3}
                      >
                        {speciesItems.map((entry) => (
                          <Cell key={entry.species} fill={entry.fill} />
                        ))}
                      </Pie>
                      <Tooltip />
                    </PieChart>
                  </ResponsiveContainer>
                </div>

                <div className="space-y-2">
                  {speciesItems.map((item) => (
                    <div key={item.species} className="flex items-center justify-between text-xs">
                      <div className="flex items-center gap-2">
                        <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: item.fill }} />
                        <span className="font-semibold text-slate-700">{item.label}</span>
                      </div>
                      <span className="font-bold text-slate-900">
                        {item.count} ({item.percentage}%)
                      </span>
                    </div>
                  ))}
                </div>
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {/* Bottom Row: Top Treatments & Daily Schedule */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
        <Card className="lg:col-span-5">
          <CardHeader
            title="Layanan Terpopuler"
            subtitle="Peringkat layanan klinis berdasarkan frekuensi booking."
            action={<Award className="h-4.5 w-4.5 text-teal-600" />}
          />
          <CardContent className="space-y-4">
            {topTreatmentsQuery.isLoading ? (
              <div className="flex justify-center py-8">
                <Spinner />
              </div>
            ) : topTreatmentsQuery.isError ? (
              <QueryErrorState
                compact
                error={topTreatmentsQuery.error}
                title="Gagal memuat layanan terpopuler"
                onRetry={() => topTreatmentsQuery.refetch()}
              />
            ) : topTreatments.length === 0 ? (
              <p className="py-6 text-center text-sm text-slate-500">Belum ada data layanan tercatat.</p>
            ) : (
              topTreatments.map((item) => (
                <div key={item.service_id} className="space-y-1.5">
                  <div className="flex items-center justify-between text-xs">
                    <span className="font-bold text-slate-800">{item.name}</span>
                    <span className="text-slate-500">
                      {item.bookings_count}x • {formatCurrency(item.estimated_revenue)}
                    </span>
                  </div>
                  <div className="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                    <div
                      className="teal-gradient h-full rounded-full"
                      style={{ width: `${Math.min(Math.max(item.percentage || 0, 4), 100)}%` }}
                    />
                  </div>
                </div>
              ))
            )}
          </CardContent>
        </Card>

        <Card className="lg:col-span-7">
          <CardHeader
            title="Jadwal Dokter & Ruangan"
            subtitle={`Agenda aktif untuk tanggal ${selectedDate}.`}
            action={<TrendingUp className="h-4.5 w-4.5 text-indigo-600" />}
          />
          <CardContent className="space-y-5">
            {scheduleQuery.isLoading ? (
              <div className="flex justify-center py-8">
                <Spinner />
              </div>
            ) : scheduleQuery.isError ? (
              <QueryErrorState
                compact
                error={scheduleQuery.error}
                title="Gagal memuat jadwal dokter & ruangan"
                onRetry={() => scheduleQuery.refetch()}
              />
            ) : (
              <>
                <div className="space-y-3">
                  <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <Stethoscope className="h-3.5 w-3.5 text-teal-600" />
                    Jadwal Dokter ({staffSchedules.length})
                  </p>
                  {staffSchedules.length === 0 ? (
                    <p className="text-xs text-slate-500">Tidak ada dokter aktif terdaftar.</p>
                  ) : (
                    <div className="space-y-2.5">
                      {staffSchedules.map((entry) => (
                        <div key={entry.doctor.id} className="rounded-xl border border-slate-200/80 p-3">
                          <div className="flex items-center justify-between">
                            <div>
                              <p className="text-sm font-bold text-slate-900">{entry.doctor.name}</p>
                              <p className="text-xs text-slate-500">{entry.doctor.specialization || 'Dokter Hewan'}</p>
                            </div>
                            <Badge variant="teal">{entry.total_bookings} janji</Badge>
                          </div>
                          {entry.bookings.length > 0 ? (
                            <div className="mt-2.5 space-y-1.5 border-t border-slate-100 pt-2">
                              {entry.bookings.map((bk) => {
                                const st = BOOKING_STATUS_META[bk.status] || { label: bk.status, variant: 'slate' }
                                return (
                                  <div key={bk.id} className="flex items-center justify-between text-xs">
                                    <span className="text-slate-700">
                                      <strong className="font-mono">{formatTimeShort(bk.start_time)}</strong> —{' '}
                                      {bk.pet?.name || '-'} ({bk.service?.name || '-'})
                                    </span>
                                    <Badge variant={st.variant}>{st.label}</Badge>
                                  </div>
                                )
                              })}
                            </div>
                          ) : null}
                        </div>
                      ))}
                    </div>
                  )}
                </div>

                <div className="space-y-2">
                  <p className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <DoorOpen className="h-3.5 w-3.5 text-indigo-600" />
                    Reservasi Ruangan Aktif ({roomReservations.length})
                  </p>
                  {roomReservations.length === 0 ? (
                    <p className="text-xs text-slate-500">Belum ada reservasi ruangan aktif pada tanggal ini.</p>
                  ) : (
                    <div className="space-y-1.5">
                      {roomReservations.map((res) => {
                        const st = RESERVATION_STATUS_META[res.status] || { label: res.status, variant: 'slate' }
                        return (
                          <div
                            key={res.id}
                            className="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 px-3 py-2 text-xs"
                          >
                            <div>
                              <span className="font-bold text-slate-900">{res.room?.name || '-'}</span>
                              <span className="ml-2 text-slate-500">
                                {formatDateTime(res.start_at)} — {formatDateTime(res.end_at)}
                              </span>
                            </div>
                            <Badge variant={st.variant}>{st.label}</Badge>
                          </div>
                        )
                      })}
                    </div>
                  )}
                </div>
              </>
            )}
          </CardContent>
        </Card>
      </div>
    </div>
  )
}
