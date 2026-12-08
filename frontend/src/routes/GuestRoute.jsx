import { Navigate, Outlet, useLocation } from 'react-router-dom'
import { FullPageLoader } from '@/components/ui/Spinner'
import { useAuth } from '@/hooks/useAuth'

export function GuestRoute() {
  const { isAuthenticated, isBootstrapping, isOwner } = useAuth()
  const location = useLocation()

  if (isBootstrapping) {
    return <FullPageLoader />
  }

  if (isAuthenticated) {
    const defaultTarget = isOwner ? '/portal' : '/'
    const from = location.state?.from
    const fromIsGuest = from?.pathname === '/login' || from?.pathname === '/register'
    const fromMatchesRole = from?.pathname
      ? isOwner
        ? from.pathname.startsWith('/portal')
        : !from.pathname.startsWith('/portal')
      : false

    const target =
      from?.pathname && !fromIsGuest && fromMatchesRole
        ? `${from.pathname}${from.search || ''}${from.hash || ''}`
        : defaultTarget
    return <Navigate to={target} replace />
  }

  return <Outlet />
}
