import { useQuery } from '@tanstack/react-query'
import { CalendarOff, Clock } from 'lucide-react'
import { Spinner } from '@/components/ui/Spinner'

export function DoctorSlotPicker({
  cacheScope = 'staff',
  doctorId,
  serviceId,
  date,
  selectedTime,
  onSelectTime,
  fetchSlots,
  error = '',
}) {
  const canFetch = Boolean(doctorId && date && typeof fetchSlots === 'function')

  const slotsQuery = useQuery({
    queryKey: ['doctor-available-slots', cacheScope, String(doctorId || ''), String(serviceId || ''), String(date || '')],
    queryFn: () => fetchSlots(doctorId, { date, service_id: serviceId || undefined }),
    enabled: canFetch,
  })

  const payload = slotsQuery.data?.data ?? slotsQuery.data ?? null
  const slots = payload?.slots ?? []
  const windows = payload?.windows ?? []
  const weeklySummary = payload?.weekly_summary ?? []
  const availableCount = slots.filter((s) => s.available).length

  return (
    <div className="space-y-2.5">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <span className="block text-sm font-semibold text-slate-700">Pilih Jam Mulai</span>
        {payload && windows.length > 0 ? (
          <span className="inline-flex items-center gap-1 rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-700">
            <Clock aria-hidden="true" className="h-3.5 w-3.5" />
            {payload.day_label}: {windows.map((w) => `${w.start_time}–${w.end_time}`).join(', ')}
          </span>
        ) : null}
      </div>

      {!canFetch ? (
        <div className="rounded-xl border border-dashed border-slate-200 bg-slate-50/80 px-4 py-3 text-xs text-slate-500">
          Pilih dokter dan tanggal terlebih dahulu untuk melihat slot jam praktik yang tersedia.
        </div>
      ) : slotsQuery.isLoading ? (
        <div className="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs text-slate-600">
          <Spinner size="sm" />
          Memuat slot jadwal praktik dokter...
        </div>
      ) : slotsQuery.isError ? (
        <div className="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-700">
          Gagal memuat slot jam praktik dokter. Silakan coba pilih ulang tanggal atau dokter.
        </div>
      ) : windows.length === 0 ? (
        <div className="space-y-2 rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-900">
          <div className="flex items-start gap-2">
            <CalendarOff aria-hidden="true" className="mt-0.5 h-4 w-4 shrink-0 text-amber-600" />
            <div>
              {payload?.source === 'override_off' ? (
                <p className="font-semibold">
                  Dokter sedang izin/libur pada tanggal ini
                  {payload.override_reason ? ` (${payload.override_reason})` : ''}.
                </p>
              ) : (
                <p className="font-semibold">
                  Dokter tidak memiliki jadwal praktik pada hari {payload?.day_label || 'tersebut'}.
                </p>
              )}
              {weeklySummary.length > 0 ? (
                <p className="mt-1 text-amber-800">
                  Jadwal rutin:{' '}
                  {weeklySummary.map((item) => `${item.day_label} (${item.hours.join(', ')})`).join(' • ')}
                </p>
              ) : null}
            </div>
          </div>
        </div>
      ) : slots.length === 0 ? (
        <div className="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-900">
          Durasi layanan ({payload?.duration_minutes ?? 30} menit) melebihi rentang shift dokter pada hari ini.
        </div>
      ) : (
        <div className="space-y-2 rounded-2xl border border-slate-200 bg-slate-50/60 p-3">
          {payload?.source === 'override_custom' && payload?.override_reason ? (
            <p className="rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-medium text-indigo-800">
              Jadwal khusus aktif: {payload.override_reason}
            </p>
          ) : null}

          <div role="group" aria-label="Slot jam praktik tersedia" className="grid grid-cols-3 gap-2 sm:grid-cols-4">
            {slots.map((slot) => {
              const isSelected = selectedTime === slot.start_time && slot.available
              const statusLabel = slot.reason === 'booked' ? 'Terisi' : slot.reason === 'past' ? 'Lewat' : ''

              return (
                <button
                  key={slot.start_time}
                  type="button"
                  disabled={!slot.available}
                  aria-pressed={isSelected}
                  onClick={() => onSelectTime(slot.start_time)}
                  className={`flex min-h-11 flex-col items-center justify-center rounded-xl border px-2 py-1.5 text-xs font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 focus-visible:ring-offset-1 ${
                    isSelected
                      ? 'border-teal-600 bg-teal-600 text-white shadow-xs'
                      : slot.available
                        ? 'border-slate-200 bg-white text-slate-800 hover:border-teal-400 hover:bg-teal-50 hover:text-teal-800'
                        : 'cursor-not-allowed border-slate-200/80 bg-slate-100 text-slate-400'
                  }`}
                >
                  <span>{slot.start_time}</span>
                  {statusLabel ? <span className="text-[10px] font-medium">{statusLabel}</span> : null}
                </button>
              )
            })}
          </div>

          <p className="text-[11px] text-slate-500">
            {availableCount > 0
              ? `${availableCount} slot tersedia (durasi layanan ${payload?.duration_minutes ?? 30} menit).`
              : 'Seluruh slot pada tanggal ini sudah terisi atau telah lewat. Pilih tanggal lain.'}
          </p>
        </div>
      )}

      {error ? (
        <p role="alert" className="text-xs font-medium text-rose-600">
          {error}
        </p>
      ) : null}
    </div>
  )
}
