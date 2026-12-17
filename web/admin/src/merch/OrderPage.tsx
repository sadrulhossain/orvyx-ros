import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { BomEditor, type BomLine } from './BomEditor'
import { Breakdown, type OrderLine } from './Breakdown'
import { showError, statusLabel } from './data'
import { ApprovalForm, PackingForm, SplitForm, type Approval, type PackingRule } from './OrderForms'
import { OrderPlan } from './OrderPlan'
import { Reservations } from './Reservations'

interface Order extends Approval {
  id: number
  number: string
  buyer: string
  style: string
  buyer_po: string | null
  order_date: string
  delivery_date: string | null
  status: string
  next_statuses: string[]
  editable: boolean
  size_ratio: Record<string, number>
  lines: OrderLine[]
  bom_lines: BomLine[]
  packing_rule: PackingRule | null
}

const ACTIONS: Record<string, string> = { confirmed: 'Confirm order', closed: 'Close order', cancelled: 'Cancel order' }

export function OrderPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const queryClient = useQueryClient()
  const order = useQuery({ queryKey: ['order', id], queryFn: async () => ((await api.request('GET', `/v1/orders/${id}`)) as { data: Order }).data })

  if (order.isError) return <p role="alert" className="text-danger">Could not load the order.</p>
  if (!order.data) return <p className="text-ink-muted">Loading...</p>

  const o = order.data
  const locked = o.next_statuses.length === 0
  const canChange = can('orders.update') && !locked
  // Quantities and materials are fixed once the order is planned.
  const canEdit = can('orders.update') && o.editable
  const refresh = () =>
    Promise.all([['order', id], ['order-plan', o.id], ['record', `/v1/orders/${o.id}/reservations`], ['crud', '/v1/orders']].map((queryKey) => queryClient.invalidateQueries({ queryKey })))

  async function save(method: 'PUT' | 'POST' | 'DELETE', path: string, body: Record<string, unknown> | undefined, done: string): Promise<boolean> {
    try {
      await api.request(method, `/v1/orders/${o.id}${path}`, { body })
      await refresh()
      toast.success(done)

      return true
    } catch (error) {
      showError(error, 'Could not save the order')

      return false
    }
  }

  async function move(status: string) {
    if (status !== 'confirmed' && !window.confirm(`${ACTIONS[status]} ${o.number}? This cannot be undone.`)) return
    try {
      await api.request('PATCH', `/v1/orders/${o.id}/status`, { body: { status } })
      await refresh()
      toast.success(`Order ${statusLabel(status).toLowerCase()}`)
    } catch (error) {
      showError(error, 'Could not change the status')
    }
  }

  return (
    <section className="space-y-6">
      <header className="flex flex-wrap items-start justify-between gap-3">
        <div>
          <Link to="/orders" className="text-sm text-link underline">
            All orders
          </Link>
          <h1 className="text-2xl font-semibold">Order {o.number}</h1>
          <p className="text-ink-muted">
            {o.buyer} · style {o.style} · ordered {o.order_date}
            {o.delivery_date ? ` · delivery ${o.delivery_date}` : ''} · <strong>{statusLabel(o.status)}</strong>
          </p>
        </div>
        {can('orders.update') && (
          <div className="flex gap-2">
            {o.next_statuses.map((status) => (
              <IconButton key={status} showText variant={status === 'cancelled' ? 'secondary' : 'primary'} icon={status === 'cancelled' ? 'x' : 'check'} label={ACTIONS[status] ?? status} onClick={() => void move(status)} />
            ))}
          </div>
        )}
      </header>

      {o.status === 'planned' && <p className="text-ink-muted">Quantities and materials are fixed while the order is planned. Remove the plan to change them.</p>}

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Colour and size breakdown</h2>
        <Breakdown
          key={JSON.stringify(o.lines)}
          lines={o.lines}
          canEdit={canEdit}
          onSave={async (lines) => {
            await api.request('PUT', `/v1/orders/${o.id}/lines`, { body: { lines } })
            await refresh()
          }}
        />
        {canEdit && <SplitForm ratio={o.size_ratio} save={save} />}
      </div>

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Bill of materials</h2>
        <BomEditor
          key={JSON.stringify(o.bom_lines)}
          initial={o.bom_lines}
          canEdit={canEdit}
          onSave={async (lines) => {
            await api.request('PUT', `/v1/orders/${o.id}/bom`, { body: { lines } })
            await refresh()
          }}
        />
        {canEdit && (
          <IconButton showText variant="secondary" icon="download" label="Copy again from the style" onClick={() => window.confirm("Replace this order's materials with the style's current list?") && void save('POST', '/bom/copy', {}, 'Copied from the style')} />
        )}
      </div>

      {can('order_plans.view') && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">Order plan</h2>
          <OrderPlan orderId={o.id} status={o.status} onChange={refresh} />
        </div>
      )}

      {can('reservations.view') && (
        <div className="space-y-2">
          <h2 className="text-lg font-semibold">Reserved stock</h2>
          <Reservations orderId={o.id} locked={locked} />
        </div>
      )}

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Packing</h2>
        <PackingForm key={JSON.stringify(o.packing_rule)} rule={o.packing_rule} canEdit={canChange} save={save} />
      </div>

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Buyer approval</h2>
        <ApprovalForm approval={o} canEdit={canChange} save={save} />
      </div>

      <div className="card p-4">
        <AttachmentPanel type="order" id={o.id} canEdit={can('orders.update')} />
      </div>
    </section>
  )
}
