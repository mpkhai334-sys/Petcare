import { apiClient } from '@/api/client'

export const authApi = {
  async login(payload) {
    const { data } = await apiClient.post('/auth/login', payload)
    return data
  },

  async register(payload) {
    const { data } = await apiClient.post('/auth/register', payload)
    return data
  },

  async logout() {
    const { data } = await apiClient.post('/auth/logout')
    return data
  },

  async getMe() {
    const { data } = await apiClient.get('/auth/me')
    return data.user ?? data.data ?? data
  },

  async changePassword(payload) {
    const { data } = await apiClient.put('/auth/password', payload)
    return data
  },

  async ping() {
    const rootBase = apiClient.defaults.baseURL.replace(/\/v1$/, '')
    const { data } = await apiClient.get('/ping', { baseURL: rootBase })
    return data
  },
}
