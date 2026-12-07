import { apiClient } from '@/api/client'

export const chatApi = {
  async listConversations(params = {}) {
    const { data } = await apiClient.get('/conversations', { params })
    return data
  },

  async createConversation(payload) {
    const { data } = await apiClient.post('/conversations', payload)
    return data
  },

  async getConversation(id) {
    const { data } = await apiClient.get(`/conversations/${id}`)
    return data.data ?? data
  },

  async listMessages(conversationId, params = {}) {
    const { data } = await apiClient.get(`/conversations/${conversationId}/messages`, { params })
    return data
  },

  async sendMessage(conversationId, payload) {
    let body = payload
    if (payload?.attachment) {
      const formData = new FormData()
      if (payload.body) formData.append('body', payload.body)
      if (payload.sender_type) formData.append('sender_type', payload.sender_type)
      formData.append('attachment', payload.attachment)
      body = formData
    }
    const { data } = await apiClient.post(`/conversations/${conversationId}/messages`, body)
    return data
  },

  async markAsRead(conversationId) {
    const { data } = await apiClient.patch(`/conversations/${conversationId}/read`)
    return data
  },

  async updateStatus(conversationId, status) {
    const { data } = await apiClient.patch(`/conversations/${conversationId}/status`, { status })
    return data
  },

  async assignDoctor(conversationId, doctorId) {
    const { data } = await apiClient.patch(`/conversations/${conversationId}/assign`, {
      doctor_id: doctorId,
    })
    return data
  },

  async deleteConversation(conversationId) {
    const { data } = await apiClient.delete(`/conversations/${conversationId}`)
    return data
  },
}
