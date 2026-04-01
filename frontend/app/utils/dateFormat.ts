export function formatDateDDMMYYYY(input: Date | number): string {
  const d = typeof input === 'number' ? new Date(input) : input
  const dd = String(d.getDate()).padStart(2, '0')
  const mm = String(d.getMonth() + 1).padStart(2, '0')
  const yyyy = d.getFullYear()
  return `${dd}-${mm}-${yyyy}`
}
