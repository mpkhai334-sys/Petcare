import { apiClient } from '@/api/client'

export const reservationsApi = {
  async list(params = {}) {
    const { data } = await apiClient.get('/reservations', { params })
    return data
  },

  async get(id) {
    const { data } = await apiClient.get(`/reservations/${id}`)
    return data.data ?? data
  },

  async availability(params = {}) {
    const { data } = await apiClient.get('/reservations/availability', { params })
    return data
  },

  async create(payload) {
    const { data } = await apiClient.post('/reservations', payload)
    return data
  },

  async update(id, payload) {
    const { data } = await apiClient.put(`/reservations/${id}`, payload)
    return data
  },

  async updateStatus(id, status) {
    const { data } = await apiClient.patch(`/reservations/${id}/status`, { status })
    return data
  },

  async remove(id) {
    const { data } = await apiClient.delete(`/reservations/${id}`)
    return data
  },
}
