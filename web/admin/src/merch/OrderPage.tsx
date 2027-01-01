import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { LineSetupPlanner } from '../floor/components/LineSetupPlanner'
import { Receipts } from '../floor/components/Receipts'
import { Stages } from '../floor/components/Stages'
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
  quantity: number
  unit_price: string | null
  currency: string
  production_days: number | null
  is_abnormal: boolean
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

  async function save(method: 'PUT' | 'POST' | 'PATCH' | 'DELETE', path: string, body: Record<string, unknown> | undefined, done: string): Promise<boolean> {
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
        {can('sampling.view') && (
          <Link to={`/sampling/${o.id}`} className="btn btn-secondary">
            Samples and LC
          </Link>
        )}
        {can('orders.update') && (
          <div className="flex flex-wrap gap-2">
            {can('cutting.view') && ['planned', 'in_production'].includes(o.status) && (
              <Link to={`/cutting/${o.id}`} className="btn btn-secondary">
                Cutting
              </Link>
            )}
            {can('cartons.view') && ['in_production', 'packed', 'delivered'].includes(o.status) && (
              <Link to={`/packing/${o.id}`} className="btn btn-secondary">
                Packing
              </Link>
            )}
            {['packed', 'delivered', 'closed'].includes(o.status) && (
              <IconButton showText variant="secondary" icon="shield" label={o.is_abnormal ? 'Mark as normal' : 'Mark as abnormal'} onClick={() => void save('PATCH', '/abnormal', { is_abnormal: !o.is_abnormal }, 'Saved')} />
            )}
            {o.next_statuses.filter((status) => status !== 'closed' || can('orders.close')).map((status) => (
              <IconButton key={status} showText variant={status === 'cancelled' ? 'secondary' : 'primary'} icon={status === 'cancelled' ? 'x' : 'check'} label={ACTIONS[status] ?? status} onClick={() => void move(status)} />
            ))}
          </div>
        )}
      </header>

      {o.production_days !== null && (
        <p className="text-ink-muted">
          {o.unit_price !== null && `Price ${Number(o.unit_price).toFixed(2)} ${o.currency} a piece, `}
          {o.production_days} production days (fixed by the quotation)
        </p>
      )}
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

      {can('material_readiness.view') && !['draft', 'confirmed'].includes(o.status) && <Receipts order={o} />}
      {can('line_plans.view') && ['confirmed', 'planned', 'in_production'].includes(o.status) && <LineSetupPlanner orderId={o.id} editable={can('line_plans.update')} />}
      {can('order_plans.view') && <Stages order={o as never} />}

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
