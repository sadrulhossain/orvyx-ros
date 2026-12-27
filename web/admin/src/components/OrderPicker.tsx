import { useOrderChoice, type ChosenOrder } from '../lib/orderChoice'

/** The order a screen works on. The chosen order stays listed even where this screen has nothing for it. */
export function OrderPicker({ orders }: { orders: ChosenOrder[] }) {
  const { order, choose } = useOrderChoice()
  const byId = new Map(orders.map((o) => [o.id, o.number]))
  if (order && !byId.has(order.id)) byId.set(order.id, order.number)

  return (
    <select
      className="field max-w-md"
      aria-label="Order"
      value={order?.id ?? ''}
      onChange={(e) => {
        const id = Number(e.target.value)
        choose(id ? { id, number: byId.get(id) ?? '' } : null)
      }}
    >
      <option value="">Choose an order</option>
      {[...byId].map(([id, number]) => (
        <option key={id} value={id}>
          {number}
        </option>
      ))}
    </select>
  )
}
