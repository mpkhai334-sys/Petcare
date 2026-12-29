import { render, screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { DoctorSlotPicker } from '@/components/schedules/DoctorSlotPicker'
import { TestProviders } from '@/test/TestProviders'

describe('DoctorSlotPicker', () => {
  const fetchSlots = vi.fn()

  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('displays available and booked slots and calls onSelectTime when clicking an available slot', async () => {
    const user = userEvent.setup()
    const onSelectTime = vi.fn()

    fetchSlots.mockResolvedValue({
      data: {
        day_label: 'Senin',
        source: 'weekly',
        override_reason: null,
        windows: [{ start_time: '08:00', end_time: '10:00' }],
        slots: [
          { start_time: '08:00', end_time: '08:30', available: false, reason: 'booked' },
          { start_time: '08:30', end_time: '09:00', available: true, reason: 'available' },
          { start_time: '09:00', end_time: '09:30', available: true, reason: 'available' },
        ],
        weekly_summary: [{ day_of_week: 1, day_label: 'Senin', hours: ['08:00–10:00'] }],
      },
    })

    render(
      <TestProviders>
        <DoctorSlotPicker
          cacheScope="staff"
          doctorId="2"
          serviceId="1"
          date="2027-01-04"
          selectedTime=""
          onSelectTime={onSelectTime}
          fetchSlots={fetchSlots}
        />
      </TestProviders>,
    )

    const bookedBtn = await screen.findByRole('button', { name: /08:00/i })
    expect(bookedBtn).toBeDisabled()

    const availableBtn = screen.getByRole('button', { name: /08:30/i })
    expect(availableBtn).not.toBeDisabled()
    await user.click(availableBtn)

    expect(onSelectTime).toHaveBeenCalledWith('08:30')
  })

  it('displays leave notice when doctor has approved off override', async () => {
    fetchSlots.mockResolvedValue({
      data: {
        day_label: 'Rabu',
        source: 'override_off',
        override_reason: 'Seminar Nasional',
        windows: [],
        slots: [],
        weekly_summary: [{ day_of_week: 1, day_label: 'Senin', hours: ['08:00–17:00'] }],
      },
    })

    render(
      <TestProviders>
        <DoctorSlotPicker
          cacheScope="portal"
          doctorId="2"
          serviceId="1"
          date="2027-01-06"
          selectedTime=""
          onSelectTime={vi.fn()}
          fetchSlots={fetchSlots}
        />
      </TestProviders>,
    )

    expect(await screen.findByText(/Seminar Nasional/i)).toBeInTheDocument()
  })
})
