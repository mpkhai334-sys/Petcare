import { apiClient } from '@/api/client'
import { preparePetRequestBody } from '@/api/petPayload'

export const portalApi = {
  async getProfile() {
    const { data } = await apiClient.get('/portal/profile')
    return data.data ?? data
  },

  async updateProfile(payload) {
    const { data } = await apiClient.put('/portal/profile', payload)
    return data
  },

  async listServices() {
    const { data } = await apiClient.get('/portal/catalog/services')
    return data
  },

  async listDoctors() {
    const { data } = await apiClient.get('/portal/catalog/doctors')
    return data
  },

  async getDoctorSchedules(doctorId) {
    const { data } = await apiClient.get(`/portal/catalog/doctors/${doctorId}/schedules`)
    return data
  },

  async getDoctorAvailableSlots(doctorId, params = {}) {
    const { data } = await apiClient.get(`/portal/catalog/doctors/${doctorId}/available-slots`, { params })
    return data
  },

  async listPets(params = {}) {
    const { data } = await apiClient.get('/portal/pets', { params })
    return data
  },

  async createPet(payload) {
    const { body } = preparePetRequestBody(payload)
    const { data } = await apiClient.post('/portal/pets', body)
    return data
  },

  async updatePet(id, payload) {
    const { body, usePostForUpdate } = preparePetRequestBody(payload, { isUpdate: true })
    const { data } = usePostForUpdate
      ? await apiClient.post(`/portal/pets/${id}`, body)
      : await apiClient.put(`/portal/pets/${id}`, body)
    return data
  },

  async deletePet(id) {
    const { data } = await apiClient.delete(`/portal/pets/${id}`)
    return data
  },

  async listBookings(params = {}) {
    const { data } = await apiClient.get('/portal/bookings', { params })
    return data
  },

  async createBooking(payload) {
    const { data } = await apiClient.post('/portal/bookings', payload)
    return data
  },

  async cancelBooking(id) {
    const { data } = await apiClient.delete(`/portal/bookings/${id}`)
    return data
  },

  async listMedicalRecords(params = {}) {
    const { data } = await apiClient.get('/portal/medical-records', { params })
    return data
  },

  async listVaccinations(params = {}) {
    const { data } = await apiClient.get('/portal/vaccinations', { params })
    return data
  },

  async getVaccination(id) {
    const { data } = await apiClient.get(`/portal/vaccinations/${id}`)
    return data.data ?? data
  },

  async listConversations(params = {}) {
    const { data } = await apiClient.get('/portal/conversations', { params })
    return data
  },

  async createConversation(payload) {
    const { data } = await apiClient.post('/portal/conversations', payload)
    return data
  },

  async getConversation(id) {
    const { data } = await apiClient.get(`/portal/conversations/${id}`)
    return data.data ?? data
  },

  async sendMessage(conversationId, { body, attachment }) {
    if (attachment) {
      const formData = new FormData()
      if (body) formData.append('body', body)
      formData.append('attachment', attachment)
      const { data } = await apiClient.post(`/portal/conversations/${conversationId}/messages`, formData)
      return data
    }
    const { data } = await apiClient.post(`/portal/conversations/${conversationId}/messages`, { body })
    return data
  },
}
