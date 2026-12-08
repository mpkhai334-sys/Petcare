import { apiClient } from '@/api/client'

function toMedicalRecordFormData(payload) {
  if (payload instanceof FormData) {
    return payload
  }

  const formData = new FormData()
  for (const [key, value] of Object.entries(payload)) {
    if (value === undefined) continue
    if (value === null) {
      formData.append(key, '')
      continue
    }
    if (key === 'attachment_files' && Array.isArray(value)) {
      value.forEach((file) => formData.append('attachment_files[]', file))
    } else if (key === 'attachments' && Array.isArray(value)) {
      value.forEach((item) => formData.append('attachments[]', item))
    } else if (typeof value === 'boolean') {
      formData.append(key, value ? '1' : '0')
    } else {
      formData.append(key, value)
    }
  }
  return formData
}

export const medicalRecordsApi = {
  async list(params = {}) {
    const { data } = await apiClient.get('/medical-records', { params })
    return data
  },

  async get(id) {
    const { data } = await apiClient.get(`/medical-records/${id}`)
    return data.data ?? data
  },

  async byPet(petId, params = {}) {
    const { data } = await apiClient.get(`/pets/${petId}/medical-records`, { params })
    return data
  },

  async create(payload, hasFiles = false) {
    const body = hasFiles ? toMedicalRecordFormData(payload) : payload
    const { data } = await apiClient.post('/medical-records', body)
    return data
  },

  async update(id, payload, hasFiles = false) {
    if (hasFiles) {
      const formData = toMedicalRecordFormData(payload)
      formData.append('_method', 'PUT')
      const { data } = await apiClient.post(`/medical-records/${id}`, formData)
      return data
    }
    const { data } = await apiClient.put(`/medical-records/${id}`, payload)
    return data
  },
}
