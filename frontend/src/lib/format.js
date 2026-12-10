const currencyFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0,
})

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
})

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit',
})

export function formatCurrency(amount) {
  const numeric = Number(amount ?? 0)
  return currencyFormatter.format(Number.isFinite(numeric) ? numeric : 0)
}

export function formatDate(value) {
  if (!value) return '-'
  if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
    const [year, month, day] = value.split('-').map(Number)
    return dateFormatter.format(new Date(year, month - 1, day))
  }
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? String(value) : dateFormatter.format(date)
}

export function formatDateTime(value) {
  if (!value) return '-'
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? String(value) : dateTimeFormatter.format(date)
}

export function getInitials(name) {
  if (!name || typeof name !== 'string') return 'PC'
  const parts = name.trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'PC'
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase()
}

export function getTodayDateInput() {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export function getMaxBookingDateInput(monthsAhead = 6) {
  const now = new Date()
  const targetYear = now.getFullYear() + Math.floor((now.getMonth() + monthsAhead) / 12)
  const targetMonth = (now.getMonth() + monthsAhead) % 12
  const lastDayOfTargetMonth = new Date(targetYear, targetMonth + 1, 0).getDate()
  const targetDay = Math.min(now.getDate(), lastDayOfTargetMonth)
  return `${targetYear}-${String(targetMonth + 1).padStart(2, '0')}-${String(targetDay).padStart(2, '0')}`
}

export function getNowTimeInput() {
  const now = new Date()
  const hours = String(now.getHours()).padStart(2, '0')
  const minutes = String(now.getMinutes()).padStart(2, '0')
  return `${hours}:${minutes}`
}

export function formatTimeShort(value) {
  if (!value || typeof value !== 'string') return '-'
  return value.slice(0, 5)
}

const ALLOWED_ATTACHMENT_MIME = new Set(['image/jpeg', 'image/png', 'application/pdf'])
const ALLOWED_ATTACHMENT_EXT = /\.(jpe?g|png|pdf)$/i
export const MAX_ATTACHMENT_BYTES = 5 * 1024 * 1024

export function validateAttachmentFile(file) {
  if (!file) return null
  if (file.size > MAX_ATTACHMENT_BYTES) {
    return 'Ukuran file lampiran maksimal 5 MB.'
  }
  const hasValidMime = Boolean(file.type) && ALLOWED_ATTACHMENT_MIME.has(file.type.toLowerCase())
  const hasValidExt = typeof file.name === 'string' && ALLOWED_ATTACHMENT_EXT.test(file.name)
  if (!hasValidMime && !hasValidExt) {
    return 'Format file hanya mendukung JPG, PNG, atau PDF.'
  }
  if (file.type && !hasValidMime) {
    return 'Tipe file hanya mendukung JPG, PNG, atau PDF.'
  }
  return null
}

