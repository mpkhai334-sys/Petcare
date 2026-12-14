import { render, screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { afterEach, describe, expect, it, vi } from 'vitest'
import { authApi } from '@/api/auth'
import { ChangePasswordModal } from '@/components/auth/ChangePasswordModal'
import { TestProviders } from '@/test/TestProviders'

describe('ChangePasswordModal', () => {
  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('validates mismatching confirmation and identical new password via Zod', async () => {
    const user = userEvent.setup()

    render(
      <TestProviders>
        <ChangePasswordModal isOpen onClose={vi.fn()} />
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Kata Sandi Saat Ini'), 'OldPass123!')
    await user.type(screen.getByLabelText('Kata Sandi Baru'), 'OldPass123!')
    await user.type(screen.getByLabelText('Konfirmasi Kata Sandi Baru'), 'Different123!')
    await user.click(screen.getByRole('button', { name: /Simpan Kata Sandi/i }))

    expect(await screen.findByText('Konfirmasi kata sandi baru tidak cocok.')).toBeInTheDocument()
    expect(await screen.findByText('Kata sandi baru harus berbeda dari kata sandi saat ini.')).toBeInTheDocument()
  })

  it('submits valid password update and closes modal on success', async () => {
    const user = userEvent.setup()
    const onClose = vi.fn()
    const spy = vi.spyOn(authApi, 'changePassword').mockResolvedValue({
      message: 'Kata sandi berhasil diperbarui.',
    })

    render(
      <TestProviders>
        <ChangePasswordModal isOpen onClose={onClose} />
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Kata Sandi Saat Ini'), 'OldPass123!')
    await user.type(screen.getByLabelText('Kata Sandi Baru'), 'NewPass456!')
    await user.type(screen.getByLabelText('Konfirmasi Kata Sandi Baru'), 'NewPass456!')
    await user.click(screen.getByRole('button', { name: /Simpan Kata Sandi/i }))

    await waitFor(() => {
      expect(spy).toHaveBeenCalledWith({
        current_password: 'OldPass123!',
        password: 'NewPass456!',
        password_confirmation: 'NewPass456!',
      })
      expect(onClose).toHaveBeenCalledTimes(1)
    })
  })

  it('displays server 422 validation error on current_password field', async () => {
    const user = userEvent.setup()
    vi.spyOn(authApi, 'changePassword').mockRejectedValue({
      response: {
        status: 422,
        data: {
          message: 'Kata sandi saat ini tidak sesuai.',
          errors: {
            current_password: ['Kata sandi saat ini tidak sesuai.'],
          },
        },
      },
    })

    render(
      <TestProviders>
        <ChangePasswordModal isOpen onClose={vi.fn()} />
      </TestProviders>,
    )

    await user.type(screen.getByLabelText('Kata Sandi Saat Ini'), 'WrongOld123!')
    await user.type(screen.getByLabelText('Kata Sandi Baru'), 'NewPass456!')
    await user.type(screen.getByLabelText('Konfirmasi Kata Sandi Baru'), 'NewPass456!')
    await user.click(screen.getByRole('button', { name: /Simpan Kata Sandi/i }))

    const dialog = screen.getByRole('dialog')
    expect(await within(dialog).findByText('Kata sandi saat ini tidak sesuai.')).toBeInTheDocument()
  })
})
