import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient, extractApiError, isSameApiOrigin, openProtectedFile } from '@/api/client'
import { clearAuthToken, getAuthToken, setAuthToken } from '@/lib/storage'

describe('storage and API error helpers', () => {
  beforeEach(() => {
    window.localStorage.clear()
  })

  afterEach(() => {
    vi.restoreAllMocks()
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

  it('opens popup without duplicate download when window.open succeeds and falls back only when blocked', async () => {
    const originalCreateObjectURL = window.URL.createObjectURL
    const originalRevokeObjectURL = window.URL.revokeObjectURL
    const createObjectURL = vi.fn(() => 'blob:http://localhost:5173/test-file')
    const revokeObjectURL = vi.fn()
    window.URL.createObjectURL = createObjectURL
    window.URL.revokeObjectURL = revokeObjectURL

    try {
      const getSpy = vi.spyOn(apiClient, 'get').mockResolvedValue({
        data: new Blob(['pdf-content'], { type: 'application/pdf' }),
      })

      const fakePopup = { opener: window }
      const openSpy = vi.spyOn(window, 'open').mockReturnValue(fakePopup)
      const anchorClickSpy = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {})

      await openProtectedFile('/conversations/1/messages/2/attachment')

      expect(getSpy).toHaveBeenCalledWith('/conversations/1/messages/2/attachment', { responseType: 'blob' })
      expect(openSpy).toHaveBeenCalledWith('blob:http://localhost:5173/test-file', '_blank')
      expect(fakePopup.opener).toBeNull()
      expect(anchorClickSpy).not.toHaveBeenCalled()

      // Now simulate popup blocked -> fallback <a download> should run once
      openSpy.mockReturnValueOnce(null)
      await openProtectedFile('/conversations/1/messages/2/attachment')
      expect(anchorClickSpy).toHaveBeenCalledTimes(1)
    } finally {
      window.URL.createObjectURL = originalCreateObjectURL
      window.URL.revokeObjectURL = originalRevokeObjectURL
    }
  })

  it('decodes JSON Blob error payloads in response interceptor for ACCOUNT_DEACTIVATED', async () => {
    setAuthToken('active-token')
    const unauthorizedEvents = []
    const onUnauthorized = (e) => unauthorizedEvents.push(e.detail)
    window.addEventListener('petcare:unauthorized', onUnauthorized)

    const blobError = {
      config: { url: '/conversations/1/messages/2/attachment' },
      response: {
        status: 403,
        headers: { 'content-type': 'application/json' },
        data: new Blob(
          [JSON.stringify({ code: 'ACCOUNT_DEACTIVATED', message: 'Akun Anda dinonaktifkan.' })],
          { type: 'application/json' },
        ),
      },
    }

    const rejectedHandler = apiClient.interceptors.response.handlers[0].rejected
    await expect(rejectedHandler(blobError)).rejects.toBe(blobError)

    expect(blobError.response.data).toEqual({
      code: 'ACCOUNT_DEACTIVATED',
      message: 'Akun Anda dinonaktifkan.',
    })
    expect(extractApiError(blobError).message).toBe('Akun Anda dinonaktifkan.')
    expect(unauthorizedEvents).toEqual([
      { reason: 'deactivated', message: 'Akun Anda dinonaktifkan.' },
    ])
    expect(getAuthToken()).toBeNull()

    window.removeEventListener('petcare:unauthorized', onUnauthorized)
  })
})
