import { useOrderChoice, useStockScope } from '../lib/orderChoice'
import { GENERAL, GENERAL_OPTION } from '../lib/orderOrGeneral'
import { useOptions } from '../merch/data'

/** Whose stock a screen shows: an order's, or general stock. */
export function StockOrderPicker() {
  const { choose, chooseGeneral } = useOrderChoice()
  const scope = useStockScope()
  const orders = useOptions('orders')

  return (
    <select
      className="field max-w-md"
      aria-label="Order"
      value={scope}
      onChange={(e) => {
        const { value } = e.target
        const id = Number(value)
        if (value === GENERAL) chooseGeneral()
        else choose(id ? { id, number: orders.find((o) => Number(o.id) === id)?.label ?? '' } : null)
      }}
    >
      <option value="">Choose an order</option>
      <option value={GENERAL}>{GENERAL_OPTION.label}</option>
      {orders.map((o) => (
        <option key={o.id} value={o.id}>
          {o.label}
        </option>
      ))}
    </select>
  )
}
