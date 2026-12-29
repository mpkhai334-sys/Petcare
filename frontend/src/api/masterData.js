import { apiClient } from '@/api/client'
import { preparePetRequestBody } from '@/api/petPayload'

function createCrudResource(resourcePath) {
  return {
    async list(params = {}) {
      const { data } = await apiClient.get(resourcePath, { params })
      return data
    },
    async get(id) {
      const { data } = await apiClient.get(`${resourcePath}/${id}`)
      return data.data ?? data
    },
    async create(payload) {
      const { data } = await apiClient.post(resourcePath, payload)
      return data
    },
    async update(id, payload) {
      const { data } = await apiClient.put(`${resourcePath}/${id}`, payload)
      return data
    },
    async remove(id) {
      const { data } = await apiClient.delete(`${resourcePath}/${id}`)
      return data
    },
  }
}

export const ownersApi = {
  ...createCrudResource('/owners'),
  async listPets(ownerId, params = {}) {
    const { data } = await apiClient.get(`/owners/${ownerId}/pets`, { params })
    return data
  },
}

export const petsApi = {
  ...createCrudResource('/pets'),
  async create(payload) {
    const { body } = preparePetRequestBody(payload)
    const { data } = await apiClient.post('/pets', body)
    return data
  },
  async update(id, payload) {
    const { body, usePostForUpdate } = preparePetRequestBody(payload, { isUpdate: true })
    const { data } = usePostForUpdate
      ? await apiClient.post(`/pets/${id}`, body)
      : await apiClient.put(`/pets/${id}`, body)
    return data
  },
}
export const servicesApi = createCrudResource('/services')
export const roomsApi = createCrudResource('/rooms')
export const usersApi = createCrudResource('/users')

export const doctorsApi = {
  async list(params = {}) {
    const { data } = await apiClient.get('/doctors', { params })
    return data
  },
}
