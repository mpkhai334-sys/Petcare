import { ShieldAlert } from 'lucide-react'
import { Link, Outlet } from 'react-router-dom'
import { buttonClassName } from '@/components/ui/buttonStyles'
import { Card, CardContent } from '@/components/ui/Card'
import { useAuth } from '@/hooks/useAuth'

export function RoleRoute({ allowedRoles = [] }) {
  const { hasRole, isCustomer } = useAuth()

  if (!hasRole(allowedRoles)) {
    const homeTarget = isCustomer ? '/portal' : '/'
    return (
      <Card className="mx-auto mt-10 max-w-lg border-rose-200">
        <CardContent className="flex flex-col items-center py-10 text-center">
          <div className="mb-3 flex h-12 w-12 items-center justify-center rounded-2xl bg-rose-50 text-rose-600">
            <ShieldAlert className="h-6 w-6" />
          </div>
          <h3 className="text-lg font-bold text-slate-900">403 — Akses Ditolak</h3>
          <p className="mt-1 text-sm text-slate-500">
            Halaman ini hanya tersedia untuk peran tertentu ({allowedRoles.join(', ')}).
          </p>
          <Link to={homeTarget} className={buttonClassName({ variant: 'primary', className: 'mt-5' })}>
            {isCustomer ? 'Kembali ke Portal Customer' : 'Kembali ke Dashboard'}
          </Link>
        </CardContent>
      </Card>
    )
  }

  return <Outlet />
}
