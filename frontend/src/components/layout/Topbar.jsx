import { Menu, Sparkles } from 'lucide-react'
import { useLocation } from 'react-router-dom'
import { Badge } from '@/components/ui/Badge'
import { getRouteTitle } from '@/config/navigation'
import { useAuth } from '@/hooks/useAuth'

export function Topbar({ onOpenMenu }) {
  const { pathname } = useLocation()
  const { user } = useAuth()
  const title = getRouteTitle(pathname)

  return (
    <header className="sticky top-0 z-20 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur-sm sm:px-6">
      <div className="flex items-center gap-3">
        <button
          type="button"
          onClick={onOpenMenu}
          aria-label="Buka menu navigasi"
          className="rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50 lg:hidden"
        >
          <Menu className="h-5 w-5" />
        </button>

        <div>
          <h2 className="text-base font-bold text-slate-900 sm:text-lg">{title}</h2>
          <p className="hidden text-xs text-slate-500 sm:block">
            Sistem Manajemen Operasional Klinik Hewan PetCare
          </p>
        </div>
      </div>

      <div className="flex items-center gap-2.5">
        <Badge variant="teal" className="hidden sm:inline-flex">
          <Sparkles className="h-3 w-3" />
          Fase 9 Active
        </Badge>
        <Badge variant={user?.role === 'admin' ? 'indigo' : 'slate'}>
          {user?.role === 'admin' ? 'Role: Admin' : 'Role: Dokter'}
        </Badge>
      </div>
    </header>
  )
}
