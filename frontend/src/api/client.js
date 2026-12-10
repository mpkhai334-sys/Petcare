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

function getApiOrigin() {
  const fallbackOrigin =
    typeof window !== 'undefined' && window.location?.origin
      ? window.location.origin
      : 'http://localhost'
  return new URL(API_BASE_URL, fallbackOrigin).origin
}

export function isSameApiOrigin(url) {
  if (!url) return true
  if (typeof url !== 'string') return false
  const trimmed = url.trim()
  if (!trimmed) return true

  try {
    const apiOrigin = getApiOrigin()
    const resolved = new URL(trimmed, `${apiOrigin}/`)
    return (
      (resolved.protocol === 'http:' || resolved.protocol === 'https:') &&
      resolved.origin === apiOrigin
    )
  } catch {
    return false
  }
}

apiClient.interceptors.request.use((config) => {
  const token = getAuthToken()
  if (token && isSameApiOrigin(config.url)) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

async function normalizeBlobErrorData(error) {
  const data = error?.response?.data
  if (typeof Blob === 'undefined' || !(data instanceof Blob)) {
    return
  }

  const contentType = String(data.type || error?.response?.headers?.['content-type'] || '').toLowerCase()
  if (contentType && !contentType.includes('json') && !contentType.includes('text')) {
    return
  }

  try {
    const text = await data.text()
    if (text) {
      error.response.data = JSON.parse(text)
    }
  } catch {
    // Keep original Blob when payload is not valid JSON
  }
}

apiClient.interceptors.response.use(
  (response) => response,
  async (error) => {
    await normalizeBlobErrorData(error)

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
  if (typeof url !== 'string' || !url.trim() || !isSameApiOrigin(url)) {
    throw new Error('URL lampiran tidak valid atau berasal dari origin yang tidak diizinkan.')
  }

  const response = await apiClient.get(url, { responseType: 'blob' })
  const blobUrl = window.URL.createObjectURL(response.data)
  try {
    const popup = window.open(blobUrl, '_blank')
    if (popup) {
      try {
        popup.opener = null
      } catch {
        // Ignore opener assignment restriction in hardened environments
      }
    } else if (typeof document !== 'undefined') {
      const link = document.createElement('a')
      link.href = blobUrl
      link.target = '_blank'
      link.rel = 'noopener noreferrer'
      link.download = ''
      document.body.appendChild(link)
      link.click()
      link.remove()
    }
  } finally {
    window.setTimeout(() => window.URL.revokeObjectURL(blobUrl), 60_000)
  }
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
