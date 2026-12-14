import { lazy, Suspense, useEffect, useState } from 'react'
import { KeyRound, LogOut, ShieldCheck, Stethoscope, X } from 'lucide-react'
import { NavLink } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { PetCareLogo } from '@/components/ui/PetCareLogo'
import { NAV_GROUPS } from '@/config/navigation'
import { useAuth } from '@/hooks/useAuth'
import { useToast } from '@/hooks/useToast'
import { getInitials } from '@/lib/format'

const ChangePasswordModal = lazy(() =>
  import('@/components/auth/ChangePasswordModal').then((m) => ({ default: m.ChangePasswordModal })),
)

export function Sidebar({ isOpen, onClose }) {
  const { user, hasRole, logout } = useAuth()
  const toast = useToast()
  const [isLoggingOut, setIsLoggingOut] = useState(false)
  const [passwordModalOpen, setPasswordModalOpen] = useState(false)

  useEffect(() => {
    if (!isOpen) return undefined
    function handleKeyDown(event) {
      if (event.key === 'Escape') {
        onClose?.()
      }
    }
    window.addEventListener('keydown', handleKeyDown)
    return () => window.removeEventListener('keydown', handleKeyDown)
  }, [isOpen, onClose])

  async function handleLogout() {
    if (isLoggingOut) return
    setIsLoggingOut(true)
    try {
      await logout()
      toast.info('Berhasil keluar', 'Sesi Anda telah diakhiri dengan aman.')
      onClose?.()
    } finally {
      setIsLoggingOut(false)
    }
  }

  const sidebarContent = (
    <div className="flex h-full flex-col border-r border-slate-200 bg-white">
      {/* Brand Header */}
      <div className="flex h-16 items-center justify-between border-b border-slate-100 px-5">
        <div className="flex items-center gap-3">
          <div className="teal-gradient flex h-9 w-9 items-center justify-center rounded-xl text-white shadow-sm">
            <PetCareLogo className="h-5.5 w-5.5" />
          </div>
          <div>
            <p className="text-base font-extrabold tracking-tight text-slate-900">
              Pet<span className="text-teal-600">Care</span>
            </p>
            <p className="-mt-0.5 text-[11px] font-medium text-slate-500">Klinik Hewan & E-Health</p>
          </div>
        </div>

        <button
          type="button"
          onClick={onClose}
          aria-label="Tutup menu navigasi"
          className="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 lg:hidden"
        >
          <X className="h-5 w-5" />
        </button>
      </div>

      {/* Navigation Links */}
      <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5">
        {NAV_GROUPS.map((group) => {
          const visibleItems = group.items.filter((item) => hasRole(item.roles))
          if (visibleItems.length === 0) return null

          return (
            <div key={group.title}>
              <p className="mb-2 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                {group.title}
              </p>
              <div className="space-y-1">
                {visibleItems.map((item) => {
                  const Icon = item.icon
                  return (
                    <NavLink
                      key={item.path}
                      to={item.path}
                      end={item.path === '/'}
                      onClick={onClose}
                      className={({ isActive }) =>
                        `flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition ${
                          isActive
                            ? 'bg-teal-50 text-teal-700 shadow-xs ring-1 ring-teal-200/70'
                            : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900'
                        }`
                      }
                    >
                      <Icon className="h-4.5 w-4.5 shrink-0" />
                      <span className="truncate">{item.label}</span>
                    </NavLink>
                  )
                })}
              </div>
            </div>
          )
        })}
      </nav>

      {/* User Profile & Logout */}
      <div className="border-t border-slate-100 p-3.5">
        <div className="rounded-2xl border border-slate-200/80 bg-slate-50/80 p-3">
          <div className="flex items-center gap-3">
            {user?.avatar ? (
              <img
                src={user.avatar}
                alt={user.name}
                className="h-10 w-10 rounded-full object-cover ring-2 ring-white"
              />
            ) : (
              <div className="indigo-gradient flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white shadow-xs">
                {getInitials(user?.name)}
              </div>
            )}

            <div className="min-w-0 flex-1">
              <p className="truncate text-sm font-bold text-slate-900">{user?.name || 'Staf Klinik'}</p>
              <div className="mt-0.5 flex flex-wrap items-center gap-1.5">
                <Badge variant={user?.role === 'admin' ? 'indigo' : 'teal'}>
                  {user?.role === 'admin' ? (
                    <>
                      <ShieldCheck className="h-3 w-3" />
                      Admin
                    </>
                  ) : (
                    <>
                      <Stethoscope className="h-3 w-3" />
                      Dokter
                    </>
                  )}
                </Badge>
              </div>
              {user?.specialization ? (
                <p className="mt-1 truncate text-[11px] text-slate-500">{user.specialization}</p>
              ) : null}
            </div>
          </div>

          <div className="mt-3 flex flex-col gap-1.5">
            <button
              type="button"
              onClick={() => {
                onClose?.()
                setPasswordModalOpen(true)
              }}
              className="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-teal-200 hover:bg-teal-50 hover:text-teal-700"
            >
              <KeyRound className="h-3.5 w-3.5" />
              <span>Ganti Kata Sandi</span>
            </button>

            <button
              type="button"
              onClick={handleLogout}
              disabled={isLoggingOut}
              className="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <LogOut className="h-3.5 w-3.5" />
              <span>{isLoggingOut ? 'Keluar...' : 'Keluar dari Akun'}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  )

  return (
    <>
      {/* Desktop Fixed Sidebar */}
      <aside className="hidden lg:fixed lg:inset-y-0 lg:left-0 lg:z-30 lg:block lg:w-68">
        {sidebarContent}
      </aside>

      {/* Mobile Drawer */}
      {isOpen ? (
        <div role="dialog" aria-modal="true" aria-label="Menu navigasi" className="fixed inset-0 z-40 flex lg:hidden">
          <div
            className="fixed inset-0 bg-slate-900/40 backdrop-blur-xs"
            onClick={onClose}
            aria-hidden="true"
          />
          <aside className="relative z-50 w-72 max-w-[85vw]">{sidebarContent}</aside>
        </div>
      ) : null}

      {passwordModalOpen ? (
        <Suspense fallback={null}>
          <ChangePasswordModal isOpen={passwordModalOpen} onClose={() => setPasswordModalOpen(false)} />
        </Suspense>
      ) : null}
    </>
  )
}
