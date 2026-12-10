import { beforeEach, describe, expect, it } from 'vitest'
import { extractApiError, isSameApiOrigin, openProtectedFile } from '@/api/client'
import { clearAuthToken, getAuthToken, setAuthToken } from '@/lib/storage'

describe('storage and API error helpers', () => {
  beforeEach(() => {
    window.localStorage.clear()
  })

  it('persists and clears auth token in localStorage', () => {
    expect(getAuthToken()).toBeNull()
    setAuthToken('sanctum-token-123')
    expect(getAuthToken()).toBe('sanctum-token-123')
    clearAuthToken()
    expect(getAuthToken()).toBeNull()
  })

  it('extracts Laravel 422 field errors cleanly', () => {
    const error = {
      response: {
        status: 422,
        data: {
          message: 'Data tidak valid.',
          errors: {
            email: ['Email sudah terdaftar.'],
            phone: ['Nomor telepon wajib diisi.'],
          },
        },
      },
    }

    expect(extractApiError(error)).toEqual({
      message: 'Data tidak valid.',
      status: 422,
      fieldErrors: {
        email: 'Email sudah terdaftar.',
        phone: 'Nomor telepon wajib diisi.',
      },
    })
  })

  it('handles 429 rate-limit and offline network errors', () => {
    expect(extractApiError({ response: { status: 429, data: {} } }).message).toContain('Terlalu banyak percobaan')
    expect(extractApiError(new Error('Network Error')).message).toContain('Tidak dapat terhubung ke server')
  })

  it('validates API origin and rejects cross-origin protected file URLs', async () => {
    expect(isSameApiOrigin('/bookings')).toBe(true)
    expect(isSameApiOrigin('http://localhost:8000/api/v1/conversations/1/messages/2/attachment')).toBe(true)
    expect(isSameApiOrigin('https://evil.example.com/steal')).toBe(false)
    expect(isSameApiOrigin('//evil.example.com/steal')).toBe(false)
    expect(isSameApiOrigin('javascript:alert(1)')).toBe(false)

    await expect(openProtectedFile('https://evil.example.com/file.pdf')).rejects.toThrow(
      /origin yang tidak diizinkan/i,
    )
  })
})
