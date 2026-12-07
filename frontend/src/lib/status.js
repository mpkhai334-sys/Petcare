export const BOOKING_STATUS_META = {
  pending: { label: 'Menunggu', variant: 'amber' },
  confirmed: { label: 'Terkonfirmasi', variant: 'indigo' },
  in_progress: { label: 'Berlangsung', variant: 'teal' },
  done: { label: 'Selesai', variant: 'emerald' },
  cancelled: { label: 'Dibatalkan', variant: 'rose' },
}

export const RESERVATION_STATUS_META = {
  reserved: { label: 'Dipesan', variant: 'indigo' },
  in_use: { label: 'Digunakan', variant: 'teal' },
  finished: { label: 'Selesai', variant: 'emerald' },
  cancelled: { label: 'Dibatalkan', variant: 'rose' },
}

export const SPECIES_META = {
  dog: { label: 'Anjing', variant: 'teal', color: '#0d9488' },
  cat: { label: 'Kucing', variant: 'indigo', color: '#6366f1' },
  other: { label: 'Lainnya', variant: 'amber', color: '#f59e0b' },
}

export const GENDER_LABELS = {
  male: 'Jantan',
  female: 'Betina',
}
