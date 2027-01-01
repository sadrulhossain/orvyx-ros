export const SIZE_STATUSES: Record<string, string> = { requested: 'Requested', in_making: 'In making', ready: 'Ready', sent: 'Sent to buyer', approved: 'Approved', returned: 'Returned' }
export const ROUND_STATUSES: Record<string, string> = { sent: 'Sent', approved: 'Approved', returned: 'Returned with comments' }
export const LC_STATUSES = [
  { value: 'opened', label: 'Opened' },
  { value: 'shipped', label: 'Shipped' },
  { value: 'arrived_at_port', label: 'Arrived at port' },
  { value: 'received', label: 'Received' },
]
export const CURRENCIES = ['BDT', 'USD', 'EUR', 'CNY', 'INR']

export interface Credit {
  id: number
  order_id: number
  number: string
  bank: string
  amount: string
  currency: string
  exchange_rate: string
  shipment_deadline: string
  status: string
  imported: boolean
  arrival_port: string | null
  delivery_id: number | null
}

export interface ColourRound {
  id: number
  material_sample_id: number | null
  sent_date: string
  reference: string
  status: string
  decided_date: string | null
  comments: string | null
  recorded_by: string | null
  decided_by: string | null
}

export interface GoodColour {
  colour_id: number
  name: string
  approved: boolean
  requests: { id: number; supplier: string | null; quantity: string; unit: string; requested_date: string; received_date: string | null; approved: boolean }[]
  rounds: ColourRound[]
}

export interface Good {
  material_id: number
  code: string
  name: string
  unit_id: number
  offers: { id: number; supplier: string; price: string; currency: string; lead_time_days: number; note: string | null }[]
  colours: GoodColour[]
}

export interface SizeSample {
  id: number
  size_id: number
  size: string
  round: number
  pieces: number
  status: string
  requested_date: string
  sent_date: string | null
  reference: string | null
  decided_date: string | null
  comments: string | null
  recorded_by: string | null
  decided_by: string | null
  sample_use: { lot: string; quantity: string; issued_date: string; material_id: number }[]
}

export interface OrderSampling {
  order: { id: number; number: string; buyer: string | null; open: boolean; colour_approval_required: boolean; goods_received: boolean; approval: { date: string; reference: string; by: string } | null }
  sizes: { id: number; code: string }[]
  goods: Good[]
  size_samples: SizeSample[]
  fabric_stock: { lot_id: number; lot: string; material_id: number; location_id: number; location: string; quantity: string }[]
  credits: Credit[]
  deliveries: { id: number; number: string }[]
}
