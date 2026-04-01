import type { BookingListRow } from './bookingFormValidation'
import { intervalsOverlapMs, parseLaravelDateTimeToMs } from './bookingOverlap'

export interface CalendarColumn {
  isPadding: true
}

export interface CalendarDayColumn {
  isPadding: false
  date: Date
  dayOfMonth: number
  isToday: boolean
  weekdayShort: string
}

export type MonthColumn = CalendarColumn | CalendarDayColumn

export function buildMonthColumns(year: number, monthIndex: number): MonthColumn[] {
  const dim = new Date(year, monthIndex + 1, 0).getDate()
  /** Bez wyrównania do tygodni: 1. dzień miesiąca zawsze w pierwszej kolumnie tabeli (po sticky „Apartament”). */
  const pad = 0
  const now = new Date()
  const todayY = now.getFullYear()
  const todayM = now.getMonth()
  const todayD = now.getDate()
  const df = new Intl.DateTimeFormat('pl-PL', { weekday: 'short' })

  const cols: MonthColumn[] = []
  for (let i = 0; i < pad; i++) {
    cols.push({ isPadding: true })
  }
  for (let d = 1; d <= dim; d++) {
    const date = new Date(year, monthIndex, d)
    cols.push({
      isPadding: false,
      date,
      dayOfMonth: d,
      isToday: year === todayY && monthIndex === todayM && d === todayD,
      weekdayShort: df.format(date),
    })
  }
  return cols
}

function dayBoundsLocal(date: Date): { start: number, end: number } {
  const y = date.getFullYear()
  const m = date.getMonth()
  const d = date.getDate()
  return {
    start: new Date(y, m, d, 0, 0, 0, 0).getTime(),
    end: new Date(y, m, d, 23, 59, 59, 999).getTime(),
  }
}

export function bookingsOnDay(
  bookings: BookingListRow[],
  resourceId: string,
  date: Date,
): BookingListRow[] {
  const { start, end } = dayBoundsLocal(date)
  const out: BookingListRow[] = []
  for (const b of bookings) {
    if (b.resource_id !== resourceId) {
      continue
    }
    try {
      const bStart = parseLaravelDateTimeToMs(b.start_at)
      const bEnd = parseLaravelDateTimeToMs(b.end_at)
      if (intervalsOverlapMs(bStart, bEnd, start, end)) {
        out.push(b)
      }
    }
    catch {
      continue
    }
  }
  return out
}

export function formatMonthTitle(year: number, monthIndex: number): string {
  return new Intl.DateTimeFormat('pl-PL', { month: 'long', year: 'numeric' }).format(
    new Date(year, monthIndex, 1),
  )
}
