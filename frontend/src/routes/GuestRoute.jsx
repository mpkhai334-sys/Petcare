import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { FullPageLoader } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'

export function GuestRoute() {
  const { isAuthenticated, isBootstrapping } = useAuth()
  const location = useLocation()

  if (isBootstrapping) {
    return <FullPageLoader />
  }

  if (isAuthenticated) {
    const from = location.state?.from
    const target =
      from?.pathname && from.pathname !== '/login'
        ? `${from.pathname}${from.search || ''}${from.hash || ''}`
        : '/'
    return <Navigate to={target} replace />
  }

  return <Outlet />
}
