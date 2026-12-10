export function isPortalPath(pathname) {
  return pathname === '/portal' || pathname.startsWith('/portal/')
}

export function resolvePostAuthTarget(from, role) {
  const isOwner = role === 'owner'
  const defaultTarget = isOwner ? '/portal' : '/'
  const pathname = typeof from?.pathname === 'string' ? from.pathname : ''

  if (!pathname || !pathname.startsWith('/') || pathname.startsWith('//')) {
    return defaultTarget
  }

  if (pathname === '/login' || pathname === '/register') {
    return defaultTarget
  }

  const matchesRole = isOwner ? isPortalPath(pathname) : !isPortalPath(pathname)
  if (!matchesRole) {
    return defaultTarget
  }

  const search = typeof from?.search === 'string' ? from.search : ''
  const hash = typeof from?.hash === 'string' ? from.hash : ''

  return `${pathname}${search}${hash}`
}
