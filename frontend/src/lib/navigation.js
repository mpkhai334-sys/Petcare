export function isPortalPath(pathname) {
  return pathname === '/portal' || pathname.startsWith('/portal/')
}

export function resolvePostAuthTarget(from, role) {
  const isCustomer = role === 'customer'
  const defaultTarget = isCustomer ? '/portal' : '/'
  const pathname = typeof from?.pathname === 'string' ? from.pathname : ''

  if (!pathname || !pathname.startsWith('/') || pathname.startsWith('//')) {
    return defaultTarget
  }

  if (pathname === '/login' || pathname === '/register') {
    return defaultTarget
  }

  if (role === 'doctor' && (pathname === '/staff' || pathname.startsWith('/staff/'))) {
    return defaultTarget
  }

  const matchesRole = isCustomer ? isPortalPath(pathname) : !isPortalPath(pathname)
  if (!matchesRole) {
    return defaultTarget
  }

  const search = typeof from?.search === 'string' ? from.search : ''
  const hash = typeof from?.hash === 'string' ? from.hash : ''

  return `${pathname}${search}${hash}`
}
