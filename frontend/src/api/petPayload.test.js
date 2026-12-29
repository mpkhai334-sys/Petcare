import { describe, expect, it } from 'vitest'
import { preparePetRequestBody } from '@/api/petPayload'

describe('preparePetRequestBody', () => {
  it('returns plain JSON payload when no photo file or remove_photo flag is provided', () => {
    const result = preparePetRequestBody({
      name: 'Milo',
      species: 'cat',
      gender: 'male',
      weight: 4.5,
      photo: null,
      remove_photo: false,
    })

    expect(result.usePostForUpdate).toBe(false)
    expect(result.body).toEqual({
      name: 'Milo',
      species: 'cat',
      gender: 'male',
      weight: 4.5,
    })
  })

  it('builds FormData with photo and _method=PUT when updating with a file', () => {
    const photo = new File(['bytes'], 'milo.jpg', { type: 'image/jpeg' })
    const result = preparePetRequestBody(
      {
        name: 'Milo',
        breed: null,
        photo,
      },
      { isUpdate: true },
    )

    expect(result.usePostForUpdate).toBe(true)
    expect(result.body).toBeInstanceOf(FormData)
    expect(result.body.get('name')).toBe('Milo')
    expect(result.body.get('breed')).toBe('')
    expect(result.body.get('photo')).toBe(photo)
    expect(result.body.get('_method')).toBe('PUT')
  })

  it('includes remove_photo=1 when deleting an existing photo on update', () => {
    const result = preparePetRequestBody(
      {
        name: 'Milo',
        remove_photo: true,
      },
      { isUpdate: true },
    )

    expect(result.usePostForUpdate).toBe(false)
    expect(result.body).toEqual({
      name: 'Milo',
      remove_photo: true,
    })
  })
})
