import {
  Building2,
  CalendarClock,
  CalendarRange,
  ClipboardPlus,
  DoorOpen,
  LayoutDashboard,
  MessageSquareText,
  PawPrint,
  Syringe,
  Users,
} from 'lucide-react'

export const NAV_GROUPS = [
  {
    title: 'Utama',
    items: [
      {
        path: '/',
        label: 'Dashboard',
        icon: LayoutDashboard,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/chat',
        label: 'Chat Konsultasi',
        icon: MessageSquareText,
        roles: ['admin', 'doctor'],
      },
    ],
  },
  {
    title: 'Operasional Klinik',
    items: [
      {
        path: '/bookings',
        label: 'Booking Janji Temu',
        icon: CalendarClock,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/schedules',
        label: 'Jadwal Dokter',
        icon: CalendarRange,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/reservations',
        label: 'Reservasi Ruangan',
        icon: DoorOpen,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/medical-records',
        label: 'Rekam Medis (EMR)',
        icon: ClipboardPlus,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/vaccinations',
        label: 'Buku Vaksin Digital',
        icon: Syringe,
        roles: ['admin', 'doctor'],
      },
    ],
  },
  {
    title: 'Master Data',
    items: [
      {
        path: '/patients',
        label: 'Pemilik & Hewan',
        icon: PawPrint,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/catalog',
        label: 'Layanan & Ruangan',
        icon: Building2,
        roles: ['admin', 'doctor'],
      },
      {
        path: '/staff',
        label: 'Staf & Dokter',
        icon: Users,
        roles: ['admin'],
      },
    ],
  },
]

export function getRouteTitle(pathname) {
  for (const group of NAV_GROUPS) {
    const match = group.items.find((item) =>
      item.path === '/' ? pathname === '/' : pathname.startsWith(item.path),
    )
    if (match) return match.label
  }
  return 'PetCare Dashboard'
}
