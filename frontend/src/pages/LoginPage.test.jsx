import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router-dom'
import { describe, expect, it, vi } from 'vitest'
import { LoginPage } from '@/pages/LoginPage'
import { TestProviders } from '@/test/TestProviders'

describe('LoginPage', () => {
  it('validates empty required fields with Zod messages', async () => {
    const user = userEvent.setup()

    render(
      <TestProviders
        initialEntries={['/login']}
        authOverrides={{ user: null, token: null, isAuthenticated: false }}
      >
        <Routes>
          <Route path="/login" element={<LoginPage />} />
        </Routes>
      </TestProviders>,
    )

    await user.click(screen.getByRole('button', { name: /Masuk ke Dashboard/i }))

    expect(await screen.findByText('Email wajib diisi.')).toBeInTheDocument()
    expect(await screen.findByText('Kata sandi wajib diisi.')).toBeInTheDocument()
  })

  it('fills demo credentials, logs in, and redirects to dashboard', async () => {
    const user = userEvent.setup()
    const loginMock = vi.fn().mockResolvedValue({
      id: 1,
      name: 'Admin Klinik',
      role: 'admin',
    })

    render(
      <TestProviders
        initialEntries={['/login']}
        authOverrides={{ user: null, token: null, isAuthenticated: false, login: loginMock }}
      >
        <Routes>
          <Route path="/" element={<div>Dashboard Tujuan</div>} />
          <Route path="/login" element={<LoginPage />} />
        </Routes>
      </TestProviders>,
    )

    await user.click(screen.getByRole('button', { name: /Admin Klinik/i }))
    await user.click(screen.getByRole('button', { name: /Masuk ke Dashboard/i }))

    await waitFor(() => {
      expect(loginMock).toHaveBeenCalledWith({
        email: 'admin@petcare.id',
        password: 'password',
      })
    })
    expect(await screen.findByText('Dashboard Tujuan')).toBeInTheDocument()
  })

  it('displays server error alert when API rejects credentials', async () => {
    const user = userEvent.setup()
    const loginMock = vi.fn().mockRejectedValue({
      response: {
        status: 403,
        data: { message: 'Akun Anda dinonaktifkan. Silakan hubungi administrator.' },
      },
    })

    render(
      <TestProviders
        initialEntries={['/login']}
        authOverrides={{ user: null, token: null, isAuthenticated: false, login: loginMock }}
      >
        <Routes>
          <Route path="/login" element={<LoginPage />} />
        </Routes>
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Alamat Email'), 'admin@petcare.id')
    await user.type(screen.getByLabelText('Kata Sandi'), 'wrongpass')
    await user.click(screen.getByRole('button', { name: /Masuk ke Dashboard/i }))

    expect(await screen.findByRole('alert')).toHaveTextContent(
      'Akun Anda dinonaktifkan. Silakan hubungi administrator.',
    )
  })
})
