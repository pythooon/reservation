import {
  intervalsOverlapMs,
  parseDateInputEndMs,
  parseDateInputStartMs,
  parseLaravelDateTimeToMs,
} from './bookingOverlap'

const UUID_RE = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i

export function isUuid(value: string): boolean {
  return UUID_RE.test(value.trim())
}

export interface BookingListRow {
  id: string
  resource_id: string
  resource_name: string
  start_at: string
  end_at: string
  customer_name: string
}

export type ValidationResult =
  | { ok: true }
  | { ok: false, message: string }

export function validateBookingForm(
  resourceId: string,
  startLocal: string,
  endLocal: string,
  customerName: string,
  existingBookings: BookingListRow[],
): ValidationResult {
  const name = customerName.trim()
  if (!resourceId || !startLocal || !endLocal || !name) {
    return { ok: false, message: 'Uzupełnij wszystkie pola.' }
  }

  const rid = resourceId.trim()
  if (!isUuid(rid)) {
    return { ok: false, message: 'Wybierz poprawny apartament.' }
  }

  const startMs = parseDateInputStartMs(startLocal)
  const endMs = parseDateInputEndMs(endLocal)
  if (startMs === null || endMs === null) {
    return { ok: false, message: 'Niepoprawny format daty.' }
  }

  if (endMs <= startMs) {
    return { ok: false, message: 'Data zakończenia musi być taka sama lub późniejsza niż początek.' }
  }

  for (const b of existingBookings) {
    if (b.resource_id !== rid) {
      continue
    }
    try {
      const bStart = parseLaravelDateTimeToMs(b.start_at)
      const bEnd = parseLaravelDateTimeToMs(b.end_at)
      if (intervalsOverlapMs(startMs, endMs, bStart, bEnd)) {
        return {
          ok: false,
          message: 'Wybrany termin koliduje z istniejącą rezerwacją dla tego apartamentu.',
        }
      }
    }
    catch {
      return { ok: false, message: 'Nie udało się zweryfikować terminu względem listy rezerwacji.' }
    }
  }

  return { ok: true }
}
