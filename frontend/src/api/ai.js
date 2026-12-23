import { apiClient } from '@/api/client'

export const portalAiApi = {
  listTriages: (params) => apiClient.get('/portal/ai/triage', { params }).then((r) => r.data),
  runTriage: (payload) => apiClient.post('/portal/ai/triage', payload).then((r) => r.data),
  updateDecision: (id, payload) =>
    apiClient.patch(`/portal/ai/triage/${id}/decision`, payload).then((r) => r.data),
  deleteTriage: (id) => apiClient.delete(`/portal/ai/triage/${id}`).then((r) => r.data),
}

export const dashboardAiApi = {
  getClinicInsight: (params) =>
    apiClient.get('/dashboard/ai-insight', { params }).then((r) => r.data.data),
}
