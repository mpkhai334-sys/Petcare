import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { FullPageLoader } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'
import { resolvePostAuthTarget } from '@/lib/navigation'

export function GuestRoute() {
  const { isAuthenticated, isBootstrapping, user } = useAuth()
  const location = useLocation()

  if (isBootstrapping) {
    return <FullPageLoader />
  }

  if (isAuthenticated) {
    const target = resolvePostAuthTarget(location.state?.from, user?.role)
    return <Navigate to={target} replace />
  }

  return <Outlet />
}
