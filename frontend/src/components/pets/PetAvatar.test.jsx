import { render, screen, waitFor } from '@testing-library/react'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import { apiClient } from '@/api/client'
import { PetAvatar } from '@/components/pets/PetAvatar'

vi.mock('@/api/client', async () => {
  const actual = await vi.importActual('@/api/client')
  return {
    ...actual,
    apiClient: {
      get: vi.fn(),
    },
  }
})

describe('PetAvatar', () => {
  let createObjectURLSpy
  let revokeObjectURLSpy

  beforeEach(() => {
    vi.clearAllMocks()
    createObjectURLSpy = vi.spyOn(URL, 'createObjectURL').mockReturnValue('blob:pet-photo-1')
    revokeObjectURLSpy = vi.spyOn(URL, 'revokeObjectURL').mockImplementation(() => {})
  })

  afterEach(() => {
    vi.restoreAllMocks()
  })

  it('renders fallback icon when photoUrl is missing', () => {
    render(<PetAvatar photoUrl={null} name="Milo" species="cat" />)
    expect(screen.queryByRole('img')).not.toBeInTheDocument()
    expect(apiClient.get).not.toHaveBeenCalled()
  })

  it('fetches same-origin protected photo as blob and revokes object URL on unmount', async () => {
    const blob = new Blob(['img'], { type: 'image/png' })
    apiClient.get.mockResolvedValue({ data: blob })

    const { unmount } = render(
      <PetAvatar photoUrl="http://localhost:8000/api/v1/pets/10/photo?v=abc123" name="Milo" species="cat" />,
    )

    const img = await screen.findByRole('img', { name: 'Foto Milo' })
    expect(img).toHaveAttribute('src', 'blob:pet-photo-1')
    expect(createObjectURLSpy).toHaveBeenCalledWith(blob)
    expect(apiClient.get).toHaveBeenCalledWith(
      'http://localhost:8000/api/v1/pets/10/photo?v=abc123',
      expect.objectContaining({ responseType: 'blob' }),
    )

    unmount()
    await waitFor(() => {
      expect(revokeObjectURLSpy).toHaveBeenCalledWith('blob:pet-photo-1')
    })
  })

  it('does not fetch cross-origin photo URLs', () => {
    render(<PetAvatar photoUrl="https://evil.example.com/photo.jpg" name="Milo" species="cat" />)
    expect(apiClient.get).not.toHaveBeenCalled()
    expect(screen.queryByRole('img')).not.toBeInTheDocument()
  })
})
