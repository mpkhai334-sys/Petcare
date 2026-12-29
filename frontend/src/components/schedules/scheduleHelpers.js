export const WEEKDAYS = [
  { value: 1, label: 'Senin', short: 'Sen' },
  { value: 2, label: 'Selasa', short: 'Sel' },
  { value: 3, label: 'Rabu', short: 'Rab' },
  { value: 4, label: 'Kamis', short: 'Kam' },
  { value: 5, label: 'Jumat', short: 'Jum' },
  { value: 6, label: 'Sabtu', short: 'Sab' },
  { value: 7, label: 'Minggu', short: 'Min' },
]

export const OVERRIDE_STATUS_META = {
  pending: { label: 'Menunggu Persetujuan', variant: 'amber' },
  approved: { label: 'Disetujui', variant: 'emerald' },
  rejected: { label: 'Ditolak', variant: 'rose' },
}

export function formatDoctorDaysCompact(schedules) {
  if (!Array.isArray(schedules) || schedules.length === 0) {
    return ''
  }

  const activeDays = [...new Set(schedules.filter((s) => s.is_active !== false).map((s) => Number(s.day_of_week)))].sort(
    (a, b) => a - b,
  )

  if (activeDays.length === 0) return ''

  const shortMap = Object.fromEntries(WEEKDAYS.map((d) => [d.value, d.short]))
  return activeDays.map((d) => shortMap[d] || String(d)).join(', ')
}
