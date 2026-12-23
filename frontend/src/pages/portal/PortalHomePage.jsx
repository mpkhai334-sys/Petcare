import { useQuery } from '@tanstack/react-query'
import { CalendarClock, ClipboardPlus, MessageSquareText, PawPrint, Sparkles, Syringe } from 'lucide-react'
import { Link } from 'react-router-dom'
import { portalApi } from '@/api/portal'
import { Button } from '@/components/ui/Button'
import { buttonClassName } from '@/components/ui/buttonStyles'
import { Card, CardContent } from '@/components/ui/Card'
import { PageHeader } from '@/components/ui/PageHeader'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Spinner } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'

export function PortalHomePage() {
  const { user } = useAuth()
  const profileQuery = useQuery({
    queryKey: ['portal-profile'],
    queryFn: () => portalApi.getProfile(),
  })

  const petsQuery = useQuery({
    queryKey: ['portal-pets', 'summary'],
    queryFn: () => portalApi.listPets({ per_page: 5 }),
  })

  const bookingsQuery = useQuery({
    queryKey: ['portal-bookings', 'summary'],
    queryFn: () => portalApi.listBookings({ per_page: 5 }),
  })

  const recordsQuery = useQuery({
    queryKey: ['portal-emr', 'summary'],
    queryFn: () => portalApi.listMedicalRecords({ per_page: 5 }),
  })

  const vaccinationsQuery = useQuery({
    queryKey: ['portal-vaccinations', 'summary'],
    queryFn: () => portalApi.listVaccinations({ per_page: 5 }),
  })

  if (profileQuery.isLoading) {
    return (
      <div className="flex justify-center py-16">
        <Spinner />
      </div>
    )
  }

  if (profileQuery.isError) {
    return (
      <QueryErrorState
        error={profileQuery.error}
        title="Gagal memuat profil portal"
        onRetry={() => profileQuery.refetch()}
      />
    )
  }

  const profile = profileQuery.data
  const hasSummaryError = petsQuery.isError || bookingsQuery.isError || recordsQuery.isError || vaccinationsQuery.isError
  const petsCount =
    petsQuery.isLoading || petsQuery.isError ? '—' : (petsQuery.data?.meta?.total ?? petsQuery.data?.data?.length ?? 0)
  const bookingsCount =
    bookingsQuery.isLoading || bookingsQuery.isError
      ? '—'
      : (bookingsQuery.data?.meta?.total ?? bookingsQuery.data?.data?.length ?? 0)
  const recordsCount =
    recordsQuery.isLoading || recordsQuery.isError
      ? '—'
      : (recordsQuery.data?.meta?.total ?? recordsQuery.data?.data?.length ?? 0)
  const vaccinationsCount =
    vaccinationsQuery.isLoading || vaccinationsQuery.isError
      ? '—'
      : (vaccinationsQuery.data?.meta?.total ?? vaccinationsQuery.data?.data?.length ?? 0)

  return (
    <div className="space-y-6">
      <PageHeader
        title={`Halo, ${profile?.name || user?.name || 'Pemilik Hewan'}!`}
        subtitle="Kelola hewan peliharaan, buat janji temu dokter, pantau rekam medis, dan konsultasi langsung dengan klinik."
      />

      {hasSummaryError ? (
        <div
          role="alert"
          className="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        >
          <span>Sebagian ringkasan data portal gagal dimuat.</span>
          <Button
            variant="outline"
            size="sm"
            onClick={() => {
              petsQuery.refetch()
              bookingsQuery.refetch()
              recordsQuery.refetch()
              vaccinationsQuery.refetch()
            }}
          >
            Muat Ulang
          </Button>
        </div>
      ) : null}

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <Card>
          <CardContent className="flex items-center justify-between p-5">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Hewan Terdaftar</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">{petsCount}</p>
            </div>
            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-teal-50 text-teal-600">
              <PawPrint className="h-5 w-5" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-5">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Booking</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">{bookingsCount}</p>
            </div>
            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
              <CalendarClock className="h-5 w-5" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-5">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Rekam Medis</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">{recordsCount}</p>
            </div>
            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
              <ClipboardPlus className="h-5 w-5" />
            </div>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="flex items-center justify-between p-5">
            <div>
              <p className="text-xs font-semibold uppercase tracking-wider text-slate-500">Buku Vaksin</p>
              <p className="mt-1 text-2xl font-extrabold text-slate-900">{vaccinationsCount}</p>
            </div>
            <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-amber-50 text-amber-600">
              <Syringe className="h-5 w-5" />
            </div>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardContent className="flex flex-wrap items-center justify-between gap-4 p-5">
          <div>
            <h2 className="text-base font-bold text-slate-900">Aksi Cepat</h2>
            <p className="text-xs text-slate-500">
              Telepon terdaftar: <span className="font-semibold text-slate-700">{profile?.phone || '-'}</span>
              {profile?.address ? ` • ${profile.address}` : ''}
            </p>
          </div>
          <div className="flex flex-wrap gap-2">
            <Link to="/portal/pets" className={buttonClassName({ variant: 'outline', size: 'sm' })}>
              <PawPrint className="h-4 w-4" />
              Kelola Hewan
            </Link>
            <Link to="/portal/bookings" className={buttonClassName({ variant: 'primary', size: 'sm' })}>
              <CalendarClock className="h-4 w-4" />
              Buat Janji Temu
            </Link>
            <Link to="/portal/vaccinations" className={buttonClassName({ variant: 'outline', size: 'sm' })}>
              <Syringe className="h-4 w-4" />
              Buku Vaksin
            </Link>
            <Link to="/portal/ai-assistant" className={buttonClassName({ variant: 'secondary', size: 'sm' })}>
              <Sparkles className="h-4 w-4" />
              Tanya Asisten AI
            </Link>
            <Link to="/portal/chat" className={buttonClassName({ variant: 'outline', size: 'sm' })}>
              <MessageSquareText className="h-4 w-4" />
              Chat Klinik
            </Link>
          </div>
        </CardContent>
      </Card>
    </div>
  )
}
