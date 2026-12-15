import { apiClient } from '@/api/client'

export const vaccinationsApi = {
  async list(params = {}) {
    const { data } = await apiClient.get('/vaccinations', { params })
    return data
  },

  async get(id) {
    const { data } = await apiClient.get(`/vaccinations/${id}`)
    return data.data ?? data
  },

  async byPet(petId, params = {}) {
    const { data } = await apiClient.get(`/pets/${petId}/vaccinations`, { params })
    return data
  },

  async create(payload) {
    const { data } = await apiClient.post('/vaccinations', payload)
    return data
  },

  async update(id, payload) {
    const { data } = await apiClient.put(`/vaccinations/${id}`, payload)
    return data
  },

  async remove(id) {
    const { data } = await apiClient.delete(`/vaccinations/${id}`)
    return data
  },
}
