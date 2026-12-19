import { toMoney } from '../purchasing/data'

/** Filled boxes only, in the API's money units. */
export const toAllocations = (values: Record<number, string>) =>
  Object.entries(values)
    .filter(([, amount]) => amount.trim() !== '')
    .map(([id, amount]) => ({ invoice_id: Number(id), amount: toMoney(amount) }))
