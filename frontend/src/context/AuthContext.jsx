import { useCallback, useEffect, useMemo, useState } from 'react'
import { authApi } from '@/api/auth'
import { AuthContext } from '@/context/auth-context'
import { queryClient } from '@/lib/queryClient'
import { clearAuthToken, getAuthToken, setAuthToken } from '@/lib/storage'

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => getAuthToken())
  const [user, setUser] = useState(null)
  const [isBootstrapping, setIsBootstrapping] = useState(() => Boolean(getAuthToken()))

  const clearSession = useCallback(() => {
    clearAuthToken()
    setToken(null)
    setUser(null)
    queryClient.clear()
  }, [])

  useEffect(() => {
    let isMounted = true

    async function bootstrapSession() {
      const existingToken = getAuthToken()
      if (!existingToken) {
        if (isMounted) setIsBootstrapping(false)
        return
      }

      try {
        const profile = await authApi.getMe()
        if (isMounted) {
          setUser(profile)
          setToken(existingToken)
        }
      } catch {
        if (isMounted) {
          clearSession()
        }
      } finally {
        if (isMounted) {
          setIsBootstrapping(false)
        }
      }
    }

    bootstrapSession()

    return () => {
      isMounted = false
    }
  }, [clearSession])

  useEffect(() => {
    function handleUnauthorized() {
      clearSession()
    }

    window.addEventListener('petcare:unauthorized', handleUnauthorized)
    return () => window.removeEventListener('petcare:unauthorized', handleUnauthorized)
  }, [clearSession])

  const login = useCallback(async (credentials) => {
    const data = await authApi.login(credentials)
    if (!data?.token || !data?.user) {
      throw new Error('Respons login dari server tidak lengkap.')
    }
    setAuthToken(data.token)
    setToken(data.token)
    setUser(data.user)
    queryClient.clear()
    return data.user
  }, [])

  const logout = useCallback(async () => {
    try {
      if (getAuthToken()) {
        await authApi.logout()
      }
    } catch {
      // Tetap bersihkan sesi lokal meskipun token sudah expired di server
    } finally {
      clearSession()
    }
  }, [clearSession])

  const refreshUser = useCallback(async () => {
    const profile = await authApi.getMe()
    setUser(profile)
    return profile
  }, [])

  const hasRole = useCallback(
    (allowedRoles) => {
      if (!user?.role) return false
      if (!allowedRoles || allowedRoles.length === 0) return true
      return allowedRoles.includes(user.role)
    },
    [user],
  )

  const value = useMemo(
    () => ({
      user,
      token,
      isAuthenticated: Boolean(user && token),
      isBootstrapping,
      isAdmin: user?.role === 'admin',
      isDoctor: user?.role === 'doctor',
      hasRole,
      login,
      logout,
      refreshUser,
    }),
    [user, token, isBootstrapping, hasRole, login, logout, refreshUser],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
