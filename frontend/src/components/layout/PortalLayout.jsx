import { lazy, Suspense, useState } from 'react'
import {
  CalendarClock,
  ClipboardPlus,
  Home,
  KeyRound,
  LogOut,
  MessageSquareText,
  PawPrint,
  Sparkles,
  Syringe,
} from 'lucide-react'
import { NavLink, Outlet } from 'react-router-dom'
import { EmailVerificationBanner } from '@/components/auth/EmailVerificationBanner'
import { Badge } from '@/components/ui/Badge'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'

const ChangePasswordModal = lazy(() =>
  import('@/components/auth/ChangePasswordModal').then((m) => ({ default: m.ChangePasswordModal })),
)

const PORTAL_NAV = [
  { to: '/portal', label: 'Beranda', icon: Home, end: true },
  { to: '/portal/pets', label: 'Hewan Saya', icon: PawPrint },
  { to: '/portal/bookings', label: 'Booking', icon: CalendarClock },
  { to: '/portal/medical-records', label: 'Rekam Medis', icon: ClipboardPlus },
  { to: '/portal/vaccinations', label: 'Buku Vaksin', icon: Syringe },
  { to: '/portal/ai-assistant', label: 'Asisten AI', icon: Sparkles },
  { to: '/portal/chat', label: 'Chat Klinik', icon: MessageSquareText },
]

export function PortalLayout() {
  const { user, logout } = useAuth()
  const toast = useToast()
  const [isLoggingOut, setIsLoggingOut] = useState(false)
  const [passwordModalOpen, setPasswordModalOpen] = useState(false)

  async function handleLogout() {
    if (isLoggingOut) return
    setIsLoggingOut(true)
    try {
      await logout()
      toast.info('Berhasil keluar', 'Sesi portal customer telah diakhiri.')
    } finally {
      setIsLoggingOut(false)
    }
  }

  return (
    <div className="min-h-screen bg-slate-50">
      <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-xs">
        <div className="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
          <div className="flex items-center gap-2.5">
            <div className="brand-gradient flex h-9 w-9 items-center justify-center rounded-xl text-white shadow-xs">
              <PetCareLogo className="h-6 w-6" />
            </div>
            <div>
              <p className="text-sm font-extrabold tracking-tight text-slate-900">
                Pet<span className="text-teal-600">Care</span>
              </p>
              <p className="-mt-0.5 text-[11px] font-medium text-slate-500">Portal Pemilik Hewan</p>
            </div>
          </div>

          <nav aria-label="Navigasi portal customer" className="hidden items-center gap-1 md:flex">
            {PORTAL_NAV.map((item) => {
              const Icon = item.icon
              return (
                <NavLink
                  key={item.to}
                  to={item.to}
                  end={item.end}
                  className={({ isActive }) =>
                    `flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold transition ${
                      isActive
                        ? 'bg-teal-50 text-teal-700 ring-1 ring-teal-200/70'
                        : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'
                    }`
                  }
                >
                  <Icon className="h-4 w-4" />
                  <span>{item.label}</span>
                </NavLink>
              )
            })}
          </nav>

          <div className="flex items-center gap-2">
            <div className="hidden text-right sm:block">
              <p className="text-xs font-bold text-slate-900">{user?.name || 'Customer'}</p>
              <Badge variant="teal">Customer</Badge>
            </div>
            <button
              type="button"
              onClick={() => setPasswordModalOpen(true)}
              aria-label="Ganti Kata Sandi"
              className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
            >
              <KeyRound className="h-3.5 w-3.5" />
              <span className="hidden sm:inline">Ganti Sandi</span>
            </button>
            <button
              type="button"
              onClick={handleLogout}
              disabled={isLoggingOut}
              className="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:opacity-60"
            >
              <LogOut className="h-3.5 w-3.5" />
              <span>{isLoggingOut ? 'Keluar...' : 'Keluar'}</span>
            </button>
          </div>
        </div>

        {/* Mobile Nav */}
        <nav aria-label="Navigasi portal customer mobile" className="flex gap-1 overflow-x-auto border-t border-slate-100 px-3 py-2 md:hidden">
          {PORTAL_NAV.map((item) => {
            const Icon = item.icon
            return (
              <NavLink
                key={item.to}
                to={item.to}
                end={item.end}
                className={({ isActive }) =>
                  `flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition ${
                    isActive ? 'bg-teal-50 text-teal-700' : 'text-slate-600'
                  }`
                }
              >
                <Icon className="h-3.5 w-3.5" />
                <span>{item.label}</span>
              </NavLink>
            )
          })}
        </nav>
      </header>

      <main className="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
        <EmailVerificationBanner />
        <Outlet />
      </main>

      {passwordModalOpen ? (
        <Suspense fallback={null}>
          <ChangePasswordModal isOpen={passwordModalOpen} onClose={() => setPasswordModalOpen(false)} />
        </Suspense>
      ) : null}
    </div>
  )
}
