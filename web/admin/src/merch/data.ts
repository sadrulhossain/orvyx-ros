import { useQuery } from '@tanstack/react-query'
import { ApiError } from '@orvyx/api-client'
import { api } from '../api'
import { toast } from '../components/Toast'

export interface Option {
  id: number
  label: string
}

/** Every choice from `GET <resource>/options`. */
export function useOptions(resource: string, enabled = true): Option[] {
  const query = useQuery({
    queryKey: ['options', `/v1/${resource}/options`, 'raw'],
    enabled,
    staleTime: 60_000,
    queryFn: async () => ((await api.request('GET', `/v1/${resource}/options`)) as { data: Option[] }).data,
  })

  return query.data ?? []
}

/** The first message of a refused save, or a general one. */
export function showError(error: unknown, fallback: string): void {
  const first = error instanceof ApiError ? Object.values(error.details ?? {})[0]?.[0] : undefined
  toast.error(first ?? fallback)
}

/** Today in the factory's timezone, as YYYY-MM-DD. */
export const today = () => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Dhaka' }).format(new Date())

export const ORDER_STATUSES = [
  { value: 'draft', label: 'Draft' },
  { value: 'confirmed', label: 'Confirmed' },
  { value: 'planned', label: 'Planned' },
  { value: 'in_production', label: 'In production' },
  { value: 'packed', label: 'Packed' },
  { value: 'delivered', label: 'Delivered' },
  { value: 'closed', label: 'Closed' },
  { value: 'cancelled', label: 'Cancelled' },
]

/** Keys of `packing_methods` in the API's config/orders.php. */
export const PACKING_METHODS = [
  { value: 'solid', label: 'One colour, one size per carton' },
  { value: 'batches', label: 'One batch of each colour' },
  { value: 'size_ratio', label: 'One colour, sizes by ratio' },
  { value: 'assorted', label: 'Assorted colours and sizes by ratio' },
]

/** Keys of `currencies` in the API's config/orders.php. */
export const ORDER_CURRENCIES = [
  { value: 'BDT', label: 'Bangladeshi taka' },
  { value: 'USD', label: 'US dollar' },
]

/** Keys of `bom_bases` and `roundings` in the API's config/orders.php. */
export const BOM_BASES = [
  { value: 'per_piece', label: 'Per piece' },
  { value: 'per_batch', label: 'Per batch' },
  { value: 'per_order', label: 'Per order' },
]
export const ROUNDINGS = [
  { value: 'none', label: 'No rounding' },
  { value: 'up', label: 'Up to a whole unit' },
  { value: 'nearest_100', label: 'Nearest 100' },
  { value: 'nearest_1000', label: 'Nearest 1000' },
  { value: 'purchase_unit', label: 'Up to a whole purchase unit' },
]

/** Keys of `defaults` in the API's config/process_templates.php. */
export const GARMENT_TYPES = [
  { value: 'woven_shirt', label: 'Woven shirt' },
  { value: 'sweater', label: 'Sweater' },
  { value: 'jacket', label: 'Jacket' },
]

/** "cotton 80, polyester 20" to the API's fibre shares. A share that is not a number is sent as typed, so the API refuses it. */
export function parseComposition(text: unknown): { fibre: string; percent: number | string }[] {
  return String(text ?? '')
    .split(',')
    .map((part) => part.trim())
    .filter(Boolean)
    .map((part) => {
      const [, fibre = part, share = ''] = /^(.*?)\s+([\d.]+)\s*%?$/.exec(part) ?? []

      return { fibre, percent: share !== '' && Number.isFinite(Number(share)) ? Number(share) : share }
    })
}

export const compositionText = (shares: unknown) => ((shares ?? []) as { fibre: string; percent: number | string }[]).map((s) => `${s.fibre} ${s.percent}`).join(', ')

export const statusLabel = (status: unknown) => ORDER_STATUSES.find((s) => s.value === status)?.label ?? String(status)
