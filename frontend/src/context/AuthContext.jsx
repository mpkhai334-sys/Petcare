import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { authApi } from '@/api/auth'
import { AuthContext } from '@/context/auth-context'
import { useToast } from '@/hooks/useToast'
import { disconnectEcho } from '@/lib/echo'
import { queryClient } from '@/lib/queryClient'
import { AUTH_TOKEN_KEY, clearAuthToken, getAuthToken, setAuthToken } from '@/lib/storage'

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => getAuthToken())
  const [user, setUser] = useState(null)
  const [isBootstrapping, setIsBootstrapping] = useState(() => Boolean(getAuthToken()))
  const toast = useToast()

  const isMountedRef = useRef(true)
  const sessionVersionRef = useRef(0)

  useEffect(() => {
    isMountedRef.current = true
    return () => {
      isMountedRef.current = false
    }
  }, [])

  const clearSession = useCallback(() => {
    sessionVersionRef.current += 1
    disconnectEcho()
    clearAuthToken()
    setToken(null)
    setUser(null)
    setIsBootstrapping(false)
    queryClient.clear()
  }, [])

  useEffect(() => {
    async function bootstrapSession() {
      const existingToken = getAuthToken()
      if (!existingToken) {
        if (isMountedRef.current) setIsBootstrapping(false)
        return
      }

      const reqVersion = ++sessionVersionRef.current

      try {
        const profile = await authApi.getMe()
        if (isMountedRef.current && sessionVersionRef.current === reqVersion && getAuthToken() === existingToken) {
          setUser(profile)
          setToken(existingToken)
        }
      } catch (error) {
        if (isMountedRef.current && sessionVersionRef.current === reqVersion) {
          const status = error?.response?.status
          if (status === 401 || status === 403) {
            clearSession()
          } else {
            toast.error('Koneksi bermasalah', 'Gagal memverifikasi sesi saat ini. Silakan muat ulang halaman.')
          }
        }
      } finally {
        if (isMountedRef.current && sessionVersionRef.current === reqVersion) {
          setIsBootstrapping(false)
        }
      }
    }

    bootstrapSession()
  }, [clearSession, toast])

  useEffect(() => {
    function handleUnauthorized(event) {
      const reason = event?.detail?.reason
      clearSession()
      if (reason === 'deactivated') {
        toast.warning('Akun dinonaktifkan', event?.detail?.message || 'Akun Anda telah dinonaktifkan oleh administrator.')
      } else {
        toast.warning('Sesi berakhir', 'Silakan masuk kembali untuk melanjutkan.')
      }
    }

    function handleStorage(event) {
      if (event.key === null) {
        if (!getAuthToken()) {
          clearSession()
        }
        return
      }

      if (event.key !== AUTH_TOKEN_KEY) return

      if (!event.newValue) {
        clearSession()
        return
      }

      if (event.newValue !== token) {
        const nextToken = event.newValue
        const reqVersion = ++sessionVersionRef.current
        disconnectEcho()
        queryClient.clear()
        setUser(null)
        setToken(nextToken)
        setIsBootstrapping(true)
        authApi
          .getMe()
          .then((profile) => {
            if (isMountedRef.current && sessionVersionRef.current === reqVersion && getAuthToken() === nextToken) {
              setUser(profile)
            }
          })
          .catch((error) => {
            if (isMountedRef.current && sessionVersionRef.current === reqVersion) {
              const status = error?.response?.status
              if (status === 401 || status === 403) {
                clearSession()
              } else {
                toast.error('Koneksi bermasalah', 'Gagal menyinkronkan akun baru. Silakan muat ulang halaman.')
              }
            }
          })
          .finally(() => {
            if (isMountedRef.current && sessionVersionRef.current === reqVersion) {
              setIsBootstrapping(false)
            }
          })
      }
    }

    window.addEventListener('petcare:unauthorized', handleUnauthorized)
    window.addEventListener('storage', handleStorage)
    return () => {
      window.removeEventListener('petcare:unauthorized', handleUnauthorized)
      window.removeEventListener('storage', handleStorage)
    }
  }, [clearSession, toast, token])

  const login = useCallback(async (credentials) => {
    const data = await authApi.login(credentials)
    if (!data?.token || !data?.user) {
      throw new Error('Respons login dari server tidak lengkap.')
    }
    sessionVersionRef.current += 1
    disconnectEcho()
    setAuthToken(data.token)
    setToken(data.token)
    setUser(data.user)
    setIsBootstrapping(false)
    queryClient.clear()
    return data.user
  }, [])

  const register = useCallback(async (payload) => {
    const data = await authApi.register(payload)
    if (!data?.token || !data?.user) {
      throw new Error('Respons pendaftaran dari server tidak lengkap.')
    }
    sessionVersionRef.current += 1
    disconnectEcho()
    setAuthToken(data.token)
    setToken(data.token)
    setUser(data.user)
    setIsBootstrapping(false)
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
    const reqVersion = sessionVersionRef.current
    const profile = await authApi.getMe()
    if (isMountedRef.current && sessionVersionRef.current === reqVersion) {
      setUser(profile)
    }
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
      isCustomer: user?.role === 'customer',
      isOwner: user?.role === 'customer',
      hasRole,
      login,
      register,
      logout,
      refreshUser,
    }),
    [user, token, isBootstrapping, hasRole, login, register, logout, refreshUser],
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}
