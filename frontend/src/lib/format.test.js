import { describe, expect, it } from 'vitest'
import {
  formatCurrency,
  formatDate,
  formatDateTime,
  formatTimeShort,
  getInitials,
  getTodayDateInput,
} from '@/lib/format'

describe('format utilities', () => {
  it('formats IDR currency and handles invalid/null values safely', () => {
    expect(formatCurrency(150000)).toMatch(/150\.000/)
    expect(formatCurrency(null)).toMatch(/0/)
    expect(formatCurrency(Number.NaN)).toMatch(/0/)
  })

  it('formats dates, datetimes, and short times safely', () => {
    expect(formatDate(null)).toBe('-')
    expect(formatDate('invalid-date')).toBe('invalid-date')
    expect(formatDate('2026-12-07')).toContain('2026')

    expect(formatDateTime('')).toBe('-')
    expect(formatDateTime('2026-12-07T09:30:00Z')).toContain('2026')

    expect(formatTimeShort('09:30:00')).toBe('09:30')
    expect(formatTimeShort(null)).toBe('-')
  })

  it('extracts initials and today YYYY-MM-DD date string', () => {
    expect(getInitials('Andi Pratama')).toBe('AP')
    expect(getInitials('Budi')).toBe('BU')
    expect(getInitials('')).toBe('PC')
    expect(getTodayDateInput()).toMatch(/^\d{4}-\d{2}-\d{2}$/)
  })
})
