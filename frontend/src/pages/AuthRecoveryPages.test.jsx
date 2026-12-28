import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router-dom'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { authApi } from '@/api/auth'
import { EmailVerificationBanner } from '@/components/auth/EmailVerificationBanner'
import { ForgotPasswordPage } from '@/pages/ForgotPasswordPage'
import { ResetPasswordPage } from '@/pages/ResetPasswordPage'
import { VerifyEmailPage } from '@/pages/VerifyEmailPage'
import { TestProviders } from '@/test/TestProviders'

vi.mock('@/api/auth', () => ({
  authApi: {
    forgotPassword: vi.fn(),
    resetPassword: vi.fn(),
    verifyEmail: vi.fn(),
    resendVerificationEmail: vi.fn(),
  },
}))

describe('Email Verification & Password Recovery Flows', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('submits forgot password email and displays generic confirmation', async () => {
    const user = userEvent.setup()
    authApi.forgotPassword.mockResolvedValue({
      message: 'Jika alamat email terdaftar dan sudah terverifikasi, tautan reset kata sandi telah dikirim.',
    })

    render(
      <TestProviders
        initialEntries={['/forgot-password']}
        authOverrides={{ user: null, token: null, isAuthenticated: false }}
      >
        <Routes>
          <Route path="/forgot-password" element={<ForgotPasswordPage />} />
          <Route path="/login" element={<div>Login Page</div>} />
        </Routes>
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Alamat Email Terverifikasi'), 'rina@example.com')
    await user.click(screen.getByRole('button', { name: /Kirim Tautan Reset Sandi/i }))

    await waitFor(() => {
      expect(authApi.forgotPassword).toHaveBeenCalledWith({ email: 'rina@example.com' })
    })
    expect(await screen.findByText('Periksa Kotak Masuk Email Anda')).toBeInTheDocument()
  })

  it('resets password with valid query params and navigates to /login', async () => {
    const user = userEvent.setup()
    authApi.resetPassword.mockResolvedValue({
      message: 'Kata sandi berhasil diatur ulang.',
    })

    render(
      <TestProviders
        initialEntries={['/reset-password?token=abc123456789&email=rina%40example.com']}
        authOverrides={{ user: null, token: null, isAuthenticated: false }}
      >
        <Routes>
          <Route path="/reset-password" element={<ResetPasswordPage />} />
          <Route path="/login" element={<div>Login Tujuan</div>} />
        </Routes>
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Kata Sandi Baru'), 'NewSecret123!')
    await user.type(screen.getByLabelText('Konfirmasi Kata Sandi Baru'), 'NewSecret123!')
    await user.click(screen.getByRole('button', { name: /Simpan Kata Sandi Baru/i }))

    await waitFor(() => {
      expect(authApi.resetPassword).toHaveBeenCalledWith({
        email: 'rina@example.com',
        token: 'abc123456789',
        password: 'NewSecret123!',
        password_confirmation: 'NewSecret123!',
      })
    })
    expect(await screen.findByText('Login Tujuan')).toBeInTheDocument()
  })

  it('verifies email link params automatically and refreshes authenticated user', async () => {
    const refreshUser = vi.fn().mockResolvedValue(null)
    authApi.verifyEmail.mockResolvedValue({
      message: 'Email berhasil diverifikasi!',
      already_verified: false,
    })

    render(
      <TestProviders
        initialEntries={[
          `/verify-email?id=7&hash=${'a'.repeat(40)}&expires=1999999999&signature=${'b'.repeat(64)}`,
        ]}
        authOverrides={{
          user: { id: 7, name: 'Rina', email: 'rina@example.com', role: 'customer', is_email_verified: false },
          refreshUser,
        }}
      >
        <Routes>
          <Route path="/verify-email" element={<VerifyEmailPage />} />
        </Routes>
      </TestProviders>,
    )

    expect(await screen.findByText('Email Terverifikasi')).toBeInTheDocument()
    expect(authApi.verifyEmail).toHaveBeenCalledWith({
      id: 7,
      hash: 'a'.repeat(40),
      expires: 1999999999,
      signature: 'b'.repeat(64),
    })
    expect(refreshUser).toHaveBeenCalledTimes(1)
  })

  it('shows EmailVerificationBanner only for unverified non-demo users and sends verification email', async () => {
    const user = userEvent.setup()
    authApi.resendVerificationEmail.mockResolvedValue({
      message: 'Tautan verifikasi telah dikirim.',
    })

    const { rerender } = render(
      <TestProviders
        authOverrides={{
          user: {
            id: 9,
            name: 'Budi',
            email: 'budi@example.com',
            role: 'customer',
            is_demo: false,
            is_email_verified: false,
          },
        }}
      >
        <EmailVerificationBanner />
      </TestProviders>,
    )

    expect(screen.getByRole('status')).toHaveTextContent('budi@example.com')
    await user.click(screen.getByRole('button', { name: /Kirim Verifikasi/i }))
    await waitFor(() => expect(authApi.resendVerificationEmail).toHaveBeenCalledTimes(1))
    expect(await screen.findByText('Email Terkirim')).toBeInTheDocument()

    // Hidden for demo users
    rerender(
      <TestProviders
        authOverrides={{
          user: {
            id: 14,
            name: 'Demo Admin',
            email: 'demo_admin@demo.id',
            role: 'admin',
            is_demo: true,
            is_email_verified: false,
          },
        }}
      >
        <EmailVerificationBanner />
      </TestProviders>,
    )
    expect(screen.queryByText(/belum terverifikasi/i)).not.toBeInTheDocument()
  })
})
