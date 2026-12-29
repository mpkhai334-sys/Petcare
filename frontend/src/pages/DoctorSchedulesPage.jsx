import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { CalendarClock, CalendarRange } from 'lucide-react'
import { doctorsApi } from '@/api/masterData'
import { schedulesApi } from '@/api/schedules'
import { ScheduleOverridesPanel } from '@/components/schedules/ScheduleOverridesPanel'
import { WeeklySchedulePanel } from '@/components/schedules/WeeklySchedulePanel'
import { Badge } from '@/components/ui/Badge'
import { PageHeader } from '@/components/ui/PageHeader'
import { QueryErrorState } from '@/components/ui/QueryErrorState'
import { Select } from '@/components/ui/Select'
import { useAuth } from '@/hooks/useAuth'

export function DoctorSchedulesPage() {
  const { user, isAdmin } = useAuth()
  const [activeTab, setActiveTab] = useState('weekly')
  const [selectedDoctorId, setSelectedDoctorId] = useState('')
  const [statusFilter, setStatusFilter] = useState('')

  const doctorsQuery = useQuery({
    queryKey: ['doctors', 'schedule-selector'],
    queryFn: () => doctorsApi.list({ is_active: 1, per_page: 100 }),
    enabled: isAdmin,
  })

  const doctors = doctorsQuery.data?.data ?? []
  const effectiveDoctorId = isAdmin
    ? Number(selectedDoctorId || doctors[0]?.id || 0)
    : Number(user?.id || 0)

  const weeklyQuery = useQuery({
    queryKey: ['doctor-weekly-schedules', effectiveDoctorId],
    queryFn: () => schedulesApi.listWeekly(effectiveDoctorId),
    enabled: effectiveDoctorId > 0,
  })

  const overridesQuery = useQuery({
    queryKey: ['doctor-schedule-overrides', { doctorId: isAdmin ? selectedDoctorId : user?.id, status: statusFilter }],
    queryFn: () =>
      schedulesApi.listOverrides({
        doctor_id: isAdmin && selectedDoctorId ? Number(selectedDoctorId) : undefined,
        status: statusFilter || undefined,
        per_page: 50,
      }),
  })

  const overrides = overridesQuery.data?.data ?? []
  const pendingCount = overrides.filter((item) => item.status === 'pending').length

  return (
    <div className="space-y-6">
      <PageHeader
        title="Jadwal Praktik Dokter"
        subtitle={
          isAdmin
            ? 'Kelola jadwal praktik rutin mingguan tiap dokter dan tinjau pengajuan izin libur/perubahan jam.'
            : 'Lihat jadwal praktik rutin Anda dan ajukan izin perubahan jadwal kepada Admin.'
        }
        actions={
          isAdmin ? (
            <div className="w-64">
              <Select
                aria-label="Pilih dokter untuk dikelola"
                value={effectiveDoctorId ? String(effectiveDoctorId) : ''}
                onChange={(e) => setSelectedDoctorId(e.target.value)}
              >
                {doctors.length === 0 ? <option value="">Memuat dokter...</option> : null}
                {doctors.map((doc) => (
                  <option key={doc.id} value={doc.id}>
                    {doc.name} {doc.specialization ? `— ${doc.specialization}` : ''}
                  </option>
                ))}
              </Select>
            </div>
          ) : null
        }
      />

      <div
        role="tablist"
        aria-label="Kategori jadwal dokter"
        className="inline-flex rounded-2xl border border-slate-200 bg-white p-1 shadow-xs"
      >
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'weekly'}
          onClick={() => setActiveTab('weekly')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'weekly' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <CalendarRange className="h-4 w-4" />
          Jadwal Rutin Mingguan
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={activeTab === 'overrides'}
          onClick={() => setActiveTab('overrides')}
          className={`flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition ${
            activeTab === 'overrides' ? 'bg-teal-50 text-teal-700' : 'text-slate-600 hover:text-slate-900'
          }`}
        >
          <CalendarClock className="h-4 w-4" />
          Izin & Perubahan Jadwal
          {pendingCount > 0 ? <Badge variant="amber">{pendingCount}</Badge> : null}
        </button>
      </div>

      {activeTab === 'weekly' ? (
        weeklyQuery.isError ? (
          <QueryErrorState
            error={weeklyQuery.error}
            title="Gagal memuat jadwal rutin dokter"
            onRetry={() => weeklyQuery.refetch()}
          />
        ) : (
          <WeeklySchedulePanel
            doctorId={effectiveDoctorId}
            schedules={weeklyQuery.data?.data ?? []}
            isLoading={weeklyQuery.isLoading || (isAdmin && doctorsQuery.isLoading)}
            isAdmin={isAdmin}
          />
        )
      ) : overridesQuery.isError ? (
        <QueryErrorState
          error={overridesQuery.error}
          title="Gagal memuat pengajuan izin dokter"
          onRetry={() => overridesQuery.refetch()}
        />
      ) : (
        <ScheduleOverridesPanel
          overrides={overrides}
          isLoading={overridesQuery.isLoading}
          isAdmin={isAdmin}
          doctors={doctors}
          selectedDoctorId={effectiveDoctorId}
          statusFilter={statusFilter}
          onChangeStatusFilter={setStatusFilter}
        />
      )}
    </div>
  )
}
