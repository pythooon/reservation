export function intervalsOverlapMs(
  startA: number,
  endA: number,
  startB: number,
  endB: number,
): boolean {
  return startA < endB && endA > startB
}

export function parseLaravelDateTimeToMs(value: string): number {
  const normalized = value.includes('T') ? value : value.replace(' ', 'T')
  const ms = Date.parse(normalized)
  if (Number.isNaN(ms)) {
    throw new TypeError(`Niepoprawna data: ${value}`)
  }

  return ms
}

const ISO_DATE = /^\d{4}-\d{2}-\d{2}$/

export function parseDateInputStartMs(value: string): number | null {
  if (!value || !ISO_DATE.test(value)) {
    return null
  }
  const [y, m, d] = value.split('-').map(Number)
  if (!y || m < 1 || m > 12 || d < 1 || d > 31) {
    return null
  }
  const t = new Date(y, m - 1, d, 0, 0, 0, 0).getTime()
  return Number.isNaN(t) ? null : t
}

export function parseDateInputEndMs(value: string): number | null {
  if (!value || !ISO_DATE.test(value)) {
    return null
  }
  const [y, m, d] = value.split('-').map(Number)
  if (!y || m < 1 || m > 12 || d < 1 || d > 31) {
    return null
  }
  const t = new Date(y, m - 1, d, 23, 59, 59, 999).getTime()
  return Number.isNaN(t) ? null : t
}
