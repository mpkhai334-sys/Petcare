import axios from 'axios'
import { clearAuthToken, getAuthToken } from '@/lib/storage'

export const API_BASE_URL = (
  import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api/v1'
).replace(/\/+$/, '')

export const apiClient = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    Accept: 'application/json',
  },
  timeout: 15_000,
})

apiClient.interceptors.request.use((config) => {
  const token = getAuthToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

apiClient.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error?.response?.status
    const errorCode = error?.response?.data?.code
    const requestUrl = String(error?.config?.url || '')
    const isAuthMutation = requestUrl.includes('/auth/login') || requestUrl.includes('/auth/logout')

    const isUnauthorized = status === 401
    const isDeactivated = status === 403 && errorCode === 'ACCOUNT_DEACTIVATED'

    if ((isUnauthorized || isDeactivated) && !isAuthMutation) {
      const hadToken = Boolean(getAuthToken())
      clearAuthToken()
      if (hadToken && typeof window !== 'undefined') {
        window.dispatchEvent(
          new CustomEvent('petcare:unauthorized', {
            detail: {
              reason: isDeactivated ? 'deactivated' : 'expired',
              message: error?.response?.data?.message || null,
            },
          }),
        )
      }
    }

    return Promise.reject(error)
  },
)

export async function openProtectedFile(url) {
  const response = await apiClient.get(url, { responseType: 'blob' })
  const blobUrl = window.URL.createObjectURL(response.data)
  window.open(blobUrl, '_blank', 'noopener,noreferrer')
  window.setTimeout(() => window.URL.revokeObjectURL(blobUrl), 60_000)
}

export function extractApiError(error, fallbackMessage = 'Terjadi kesalahan saat memproses permintaan.') {
  if (!error) {
    return { message: fallbackMessage, status: null, fieldErrors: {} }
  }

  if (!error.response) {
    if (error.code === 'ECONNABORTED') {
      return {
        message: 'Permintaan ke server melebihi batas waktu. Silakan coba lagi.',
        status: null,
        fieldErrors: {},
      }
    }

    if (axios.isAxiosError(error) || error.isAxiosError || error.message === 'Network Error') {
      return {
        message: 'Tidak dapat terhubung ke server API PetCare. Periksa koneksi jaringan atau status server.',
        status: null,
        fieldErrors: {},
      }
    }

    return {
      message: error.message || fallbackMessage,
      status: null,
      fieldErrors: {},
    }
  }

  const { status, data } = error.response
  const fieldErrors = {}

  if (data?.errors && typeof data.errors === 'object') {
    for (const [field, messages] of Object.entries(data.errors)) {
      if (Array.isArray(messages) && messages.length > 0) {
        fieldErrors[field] = String(messages[0])
      } else if (typeof messages === 'string') {
        fieldErrors[field] = messages
      }
    }
  }

  let message = data?.message || fallbackMessage

  if (status === 429 && !data?.message) {
    message = 'Terlalu banyak percobaan. Silakan tunggu beberapa saat sebelum mencoba lagi.'
  }

  return { message, status, fieldErrors }
}
