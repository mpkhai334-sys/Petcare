import { apiClient } from '@/api/client'

export const schedulesApi = {
  async listWeekly(doctorId) {
    const { data } = await apiClient.get(`/doctors/${doctorId}/schedules`)
    return data
  },

  async createWeekly(doctorId, payload) {
    const { data } = await apiClient.post(`/doctors/${doctorId}/schedules`, payload)
    return data
  },

  async updateWeekly(id, payload) {
    const { data } = await apiClient.put(`/doctor-schedules/${id}`, payload)
    return data
  },

  async deleteWeekly(id) {
    const { data } = await apiClient.delete(`/doctor-schedules/${id}`)
    return data
  },

  async getAvailableSlots(doctorId, params = {}) {
    const { data } = await apiClient.get(`/doctors/${doctorId}/available-slots`, { params })
    return data
  },

  async listOverrides(params = {}) {
    const { data } = await apiClient.get('/doctor-schedule-overrides', { params })
    return data
  },

  async createOverride(payload) {
    const { data } = await apiClient.post('/doctor-schedule-overrides', payload)
    return data
  },

  async reviewOverride(id, payload) {
    const { data } = await apiClient.patch(`/doctor-schedule-overrides/${id}/review`, payload)
    return data
  },

  async deleteOverride(id) {
    const { data } = await apiClient.delete(`/doctor-schedule-overrides/${id}`)
    return data
  },
}
