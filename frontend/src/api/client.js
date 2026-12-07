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
    const requestUrl = String(error?.config?.url || '')

    if (status === 401 && !requestUrl.includes('/auth/login')) {
      clearAuthToken()
      if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('petcare:unauthorized'))
      }
    }

    return Promise.reject(error)
  },
)

export function extractApiError(error, fallbackMessage = 'Terjadi kesalahan saat memproses permintaan.') {
  if (!error) {
    return { message: fallbackMessage, status: null, fieldErrors: {} }
  }

  if (!error.response) {
    return {
      message: 'Tidak dapat terhubung ke server API PetCare. Pastikan backend Docker aktif.',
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
