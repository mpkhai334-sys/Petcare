import { apiClient } from '@/api/client'

export const bookingsApi = {
  async list(params = {}) {
    const { data } = await apiClient.get('/bookings', { params })
    return data
  },

  async get(id) {
    const { data } = await apiClient.get(`/bookings/${id}`)
    return data.data ?? data
  },

  async create(payload) {
    const { data } = await apiClient.post('/bookings', payload)
    return data
  },

  async updateStatus(id, status) {
    const { data } = await apiClient.patch(`/bookings/${id}/status`, { status })
    return data
  },

  async cancel(id) {
    const { data } = await apiClient.delete(`/bookings/${id}`)
    return data
  },
}
