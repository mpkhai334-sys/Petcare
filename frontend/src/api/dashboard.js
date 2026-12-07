import { apiClient } from '@/api/client'

export const dashboardApi = {
  async getSummary(params = {}) {
    const { data } = await apiClient.get('/dashboard/summary', { params })
    return data.data ?? data
  },

  async getTopTreatments(params = {}) {
    const { data } = await apiClient.get('/dashboard/top-treatments', { params })
    return data.data ?? data
  },

  async getSchedule(params = {}) {
    const { data } = await apiClient.get('/dashboard/schedule', { params })
    return data.data ?? data
  },

  async getVisitsTrend(params = {}) {
    const { data } = await apiClient.get('/dashboard/visits-trend', { params })
    return data.data ?? data
  },

  async getSpeciesDistribution(params = {}) {
    const { data } = await apiClient.get('/dashboard/species-distribution', { params })
    return data.data ?? data
  },
}
