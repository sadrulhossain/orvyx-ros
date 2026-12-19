const options = (labels: Record<string, string>) => Object.entries(labels).map(([value, label]) => ({ value, label }))

export const REQUISITION_STATUSES = options({ draft: 'Draft', submitted: 'Waiting for approval', approved: 'Approved', rejected: 'Rejected', ordered: 'Ordered', cancelled: 'Cancelled' })
export const PO_STATUSES = options({ draft: 'Draft', submitted: 'Waiting for approval', approved: 'Approved', partly_received: 'Partly received', received: 'Received', closed: 'Closed', cancelled: 'Cancelled' })
export const DELIVERY_STATUSES = options({ pending: 'Waiting for approval', approved: 'In stock', rejected: 'Rejected' })

/** Keys of `inspection_results`, `ownership` and `store_divisions` in the API's config/inventory.php. */
export const INSPECTION_RESULTS = options({ passed: 'Passed', failed: 'Failed', hold: 'On hold' })
export const OWNERSHIP = options({ own: 'Own', buyer_nominated: 'Buyer-nominated', free_issue: 'Free issue' })
export const DIVISIONS = options({ fabric: 'Fabric', trims: 'Trims and accessories', packing: 'Packing materials', finished_goods: 'Finished goods', scrap: 'Scrap and leftovers' })

/** Keys of `currencies` in the API's config/inventory.php. */
export const CURRENCIES = ['BDT', 'USD', 'EUR', 'CNY', 'INR'].map((value) => ({ value, label: value }))

export const labelOf = (list: { value: string; label: string }[], value: unknown) => list.find((o) => o.value === value)?.label ?? String(value ?? '')

/** The API's money unit: whole 1/10000 of the currency, as in App\Support\Money. */
const MONEY_UNITS = 10_000

/** "1250.5" -> 12505000, without floating point. Anything else is returned as typed, so the API refuses it. */
export function toMoney(amount: unknown): number | string {
  const text = String(amount ?? '').trim().replaceAll(',', '')
  const match = /^(\d+)(?:\.(\d{1,4}))?$/.exec(text)

  return match ? Number(match[1]) * MONEY_UNITS + Number((match[2] ?? '').padEnd(4, '0')) : text
}

/** 12505000 -> "1250.50"; a third and fourth decimal show only when they are not zero. */
export function fromMoney(stored: unknown): string {
  const n = Number(stored ?? 0)
  const size = Math.abs(n)
  const decimals = String(size % MONEY_UNITS).padStart(4, '0').replace(/0{1,2}$/, '')

  return `${n < 0 ? '-' : ''}${Math.trunc(size / MONEY_UNITS)}.${decimals}`
}

const SYMBOLS: Record<string, string> = { BDT: '৳', USD: '$', EUR: '€', CNY: 'CN¥', INR: '₹' }

/** For reading: "৳1,250.50"; pass the document's currency for "$1,250.50". */
export const money = (stored: unknown, currency = 'BDT') => {
  const taka = fromMoney(stored).replace(/\B(?=(\d{3})+(?=\.))/g, ',')
  const symbol = SYMBOLS[currency] ?? `${currency} `

  // The minus goes first: after the symbol it is nearly invisible.
  return taka.startsWith('-') ? `-${symbol}${taka.slice(1)}` : `${symbol}${taka}`
}

/** "100.0000" -> "100", "0.5000" -> "0.5": the API's exact decimals without trailing zeros. */
export const qty = (value: unknown) => String(value ?? '').replace(/(\.\d*?)0+$/, '$1').replace(/\.$/, '')
