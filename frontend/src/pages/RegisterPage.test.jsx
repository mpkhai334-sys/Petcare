import { render, screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router-dom'
import { describe, expect, it, vi } from 'vitest'
import { RegisterPage } from '@/pages/RegisterPage'
import { GuestRoute } from '@/routes/GuestRoute'
import { TestProviders } from '@/test/TestProviders'

describe('Customer Sign Up & Owner Route Guards', () => {
  it('submits customer registration form and navigates to /portal', async () => {
    const user = userEvent.setup()
    const registerMock = vi.fn().mockResolvedValue({
      id: 99,
      name: 'Budi Customer',
      role: 'customer',
      owner_id: 10,
    })

    render(
      <TestProviders
        authOverrides={{ user: null, token: null, isAuthenticated: false, register: registerMock }}
        initialEntries={['/register']}
      >
        <Routes>
          <Route path="/register" element={<RegisterPage />} />
          <Route path="/portal" element={<div>Portal Customer Home</div>} />
        </Routes>
      </TestProviders>,
    )

    await user.type(screen.getByLabelText(/Nama Lengkap/i), 'Budi Customer')
    await user.type(screen.getByLabelText(/Alamat Email/i), 'budi@email.com')
    await user.type(screen.getByLabelText(/Nomor Telepon/i), '081234567890')
    await user.type(screen.getByLabelText(/^Kata Sandi$/i), 'password123')
    await user.type(screen.getByLabelText(/Konfirmasi Kata Sandi/i), 'password123')
    await user.click(screen.getByRole('button', { name: /Daftar & Masuk ke Portal/i }))

    await waitFor(() => {
      expect(registerMock).toHaveBeenCalledWith({
        name: 'Budi Customer',
        email: 'budi@email.com',
        phone: '081234567890',
        address: null,
        password: 'password123',
        password_confirmation: 'password123',
      })
    })
    expect(await screen.findByText('Portal Customer Home')).toBeInTheDocument()
  })

  it('redirects authenticated owner from /login directly to /portal', () => {
    render(
      <TestProviders
        authOverrides={{
          isAuthenticated: true,
          user: { id: 99, name: 'Budi', role: 'customer', owner_id: 10 },
          token: 'owner-tok',
        }}
        initialEntries={['/login']}
      >
        <Routes>
          <Route element={<GuestRoute />}>
            <Route path="/login" element={<div>Login Page</div>} />
          </Route>
          <Route path="/portal" element={<div>Portal Customer Home</div>} />
          <Route path="/" element={<div>Staff Dashboard</div>} />
        </Routes>
      </TestProviders>,
    )

    expect(screen.getByText('Portal Customer Home')).toBeInTheDocument()
  })
})
