export function preparePetRequestBody(payload, { isUpdate = false } = {}) {
  if (payload instanceof FormData) {
    if (isUpdate && !payload.has('_method')) {
      payload.append('_method', 'PUT')
    }
    return { body: payload, usePostForUpdate: isUpdate }
  }

  const hasPhotoFile = typeof File !== 'undefined' && payload?.photo instanceof File

  if (!hasPhotoFile) {
    const jsonPayload = {}
    for (const [key, value] of Object.entries(payload || {})) {
      if (key === 'photo') continue
      if (key === 'remove_photo' && !value) continue
      if (value === undefined) continue
      jsonPayload[key] = value
    }
    return { body: jsonPayload, usePostForUpdate: false }
  }

  const formData = new FormData()
  for (const [key, value] of Object.entries(payload || {})) {
    if (value === undefined) continue
    if (key === 'photo') {
      if (value instanceof File) {
        formData.append('photo', value)
      }
      continue
    }
    if (key === 'remove_photo') {
      if (value) formData.append('remove_photo', '1')
      continue
    }
    if (value === null) {
      formData.append(key, '')
    } else if (typeof value === 'boolean') {
      formData.append(key, value ? '1' : '0')
    } else {
      formData.append(key, String(value))
    }
  }

  if (isUpdate) {
    formData.append('_method', 'PUT')
  }

  return { body: formData, usePostForUpdate: isUpdate }
}
