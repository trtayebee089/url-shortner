import type { InvoiceSummary } from '~/types/billing'

export function invoiceDate(offset = 0): string {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Dhaka',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(new Date())
  const get = (name: string) => parts.find(part => part.type === name)?.value
  const date = new Date(`${get('year')}-${get('month')}-${get('day')}T00:00:00Z`)
  date.setUTCDate(date.getUTCDate() + offset)
  return date.toISOString().slice(0, 10)
}

export function invoiceBadge(status: InvoiceSummary['effective_status']): string {
  if (status === 'paid') return 'badge-success'
  if (status === 'overdue') return 'badge-danger'
  if (status === 'void') return 'badge-warning'
  return 'badge-brand'
}

export function invoiceDateLabel(value: string): string {
  return new Intl.DateTimeFormat('en', {
    timeZone: 'UTC',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  }).format(new Date(`${value.slice(0, 10)}T00:00:00Z`))
}

export function minorUnits(value: number | string): number {
  return Math.round(Number(value || 0) * 100)
}

export function saveInvoicePdf(blob: Blob, invoice: InvoiceSummary) {
  const url = URL.createObjectURL(blob)
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = `${invoice.number}.pdf`
  anchor.click()
  setTimeout(() => URL.revokeObjectURL(url), 1000)
}
