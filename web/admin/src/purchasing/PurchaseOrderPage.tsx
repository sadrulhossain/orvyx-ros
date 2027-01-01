import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { useOptions } from '../merch/data'
import { DELIVERY_STATUSES, fromMoney, labelOf, money, OWNERSHIP, PO_STATUSES, qty, toMoney } from './data'
import { LineGrid } from './LineGrid'
import { PageHeader, Table, useRecord } from './ui'

interface PurchaseOrder {
  id: number
  number: string
  supplier: string
  requisition_id: number | null
  order_id: number | null
  requisition: string | null
  order: string | null
  order_date: string
  expected_date: string | null
  currency: string
  payment_terms_days: number | null
  ownership: string
  note: string | null
  status: string
  next_statuses: string[]
  decided_by: string | null
  total_amount: number
  lines: { id: number; material_id: number; material: string; material_code: string; unit: string; certification_id: number | null; certification: string | null; colour_id: number | null; colour: string | null; quantity: string; unit_price: number; received: string; pending: string; outstanding: string; amount: number }[]
  deliveries: { id: number; number: string; received_date: string; status: string }[]
  colour_approval: boolean
  blocked: string[]
}

export function PurchaseOrderPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const { record, run } = useRecord<PurchaseOrder>(`/v1/purchase-orders/${id}`)
  const materials = useOptions('materials')
  const certifications = useOptions('certifications')
  const colours = useOptions('colours', can('colours.view'))
  const [printing, setPrinting] = useState(false)

  if (record.isError) return <p role="alert" className="text-danger">Could not load the purchase order.</p>
  if (!record.data) return <p className="text-ink-muted">Loading...</p>

  const po = record.data
  const canUpdate = can('purchase_orders.update')
  const editing = po.status === 'draft' && canUpdate
  const move = (status: string, done: string) => void run(() => api.request('PATCH', `/v1/purchase-orders/${po.id}/status`, { body: { status } }), done)

  return (
    <section className="space-y-6">
      <PageHeader
        back="/purchase-orders"
        backLabel="All purchase orders"
        title={`Purchase order ${po.number}`}
        actions={
          <>
            {po.status === 'draft' && canUpdate && <IconButton showText variant="primary" icon="check" label="Submit for approval" onClick={() => move('submitted', 'Submitted')} />}
            {po.status === 'submitted' && can('purchase_orders.approve') && (
              <>
                <IconButton showText variant="primary" icon="check" label="Approve" onClick={() => move('approved', 'Approved')} />
                <IconButton showText variant="secondary" icon="chevron-left" label="Send back" onClick={() => move('draft', 'Sent back to draft')} />
              </>
            )}
            {po.next_statuses.includes('closed') && canUpdate && (
              <IconButton showText variant="secondary" icon="check" label="Close order" onClick={() => window.confirm(`Close ${po.number}? Nothing more can be received on it.`) && move('closed', 'Closed')} />
            )}
            {po.next_statuses.includes('cancelled') && canUpdate && (
              <IconButton showText variant="secondary" icon="x" label="Cancel order" onClick={() => window.confirm(`Cancel ${po.number}?`) && move('cancelled', 'Cancelled')} />
            )}
            {po.status !== 'draft' && po.status !== 'submitted' && <IconButton showText variant="secondary" icon="printer" label="Print" onClick={() => setPrinting(true)} />}
          </>
        }
      >
        {po.supplier} · ordered {po.order_date}
        {po.expected_date ? ` · expected ${po.expected_date}` : ''}
        {po.currency !== 'BDT' ? ` · ${po.currency}` : ''}
        {po.payment_terms_days != null ? ` · ${po.payment_terms_days} days terms` : ''}
        {po.order ? ` · for order ${po.order}` : ' · general stock'}
        {po.requisition && (
          <>
            {' · from '}
            <Link className="text-link underline" to={`/requisitions/${po.requisition_id}`}>
              {po.requisition}
            </Link>
          </>
        )}
        {` · ${labelOf(OWNERSHIP, po.ownership)}`}
        {po.decided_by ? ` · approved by ${po.decided_by}` : ''} · <strong>{labelOf(PO_STATUSES, po.status)}</strong>
        {po.note ? ` · ${po.note}` : ''}
      </PageHeader>

      {po.blocked.length > 0 && (
        <div role="alert" className="card space-y-1 p-3 text-danger">
          <p className="font-semibold">This purchase order is blocked until the buyer approves the colours.</p>
          {po.blocked.map((why) => (
            <p key={why}>{why}</p>
          ))}
          {can('sampling.view') && (
            <Link className="text-link underline" to={`/sampling/${po.order_id}`}>
              Samples of the order
            </Link>
          )}
        </div>
      )}

      {editing ? (
        <LineGrid
          key={JSON.stringify(po.lines)}
          columns={[
            { name: 'material_id', label: 'Material', options: materials },
            { name: 'certification_id', label: 'Certification', options: certifications, blank: 'None' },
            ...(po.colour_approval ? [{ name: 'colour_id', label: 'Colour', options: colours, blank: 'Every colour' }] : []),
            { name: 'quantity', label: 'Quantity (stock unit)' },
            { name: 'unit_price', label: `Price per unit (${po.currency})` },
          ]}
          initial={po.lines.map((l) => ({ material_id: String(l.material_id), certification_id: String(l.certification_id ?? ''), colour_id: String(l.colour_id ?? ''), quantity: qty(l.quantity), unit_price: fromMoney(l.unit_price) }))}
          onSave={(lines) =>
            run(
              () => api.request('PUT', `/v1/purchase-orders/${po.id}/lines`, { body: { lines: lines.map((l) => ({ ...l, certification_id: l.certification_id || null, colour_id: l.colour_id || null, unit_price: toMoney(l.unit_price) })) } }),
              'Lines saved',
            )
          }
        />
      ) : (
        <Table
          headers={['Material', 'Certification', 'Ordered', 'Received', 'Waiting', 'Still due', 'Price', 'Amount']}
          rows={po.lines.map((l) => [`${l.material_code} - ${l.material}${l.colour ? `, ${l.colour}` : ''}`, l.certification ?? '-', `${qty(l.quantity)} ${l.unit}`, qty(l.received), qty(l.pending), qty(l.outstanding), money(l.unit_price, po.currency), money(l.amount, po.currency)])}
        />
      )}
      <p className="text-right font-semibold">Total: {money(po.total_amount, po.currency)}</p>

      <div className="space-y-2">
        <h2 className="text-lg font-semibold">Check-ins</h2>
        <Table
          headers={['Check-in', 'Received', 'Status']}
          empty="No goods checked in yet."
          rows={po.deliveries.map((d) => [
            can('deliveries.view') ? (
              <Link className="text-link underline" to={`/deliveries/${d.id}`}>
                {d.number}
              </Link>
            ) : (
              d.number
            ),
            d.received_date,
            labelOf(DELIVERY_STATUSES, d.status),
          ])}
        />
      </div>

      <AttachmentPanel type="purchase_order" id={po.id} canEdit={canUpdate} />

      <PrintDialog open={printing} title="Purchase order" onClose={() => setPrinting(false)}>
        <PrintDocument
          title={`Purchase order ${po.number}`}
          fields={[
            ['Supplier', po.supplier],
            ['Date', po.order_date],
            ['Expected', po.expected_date ?? '-'],
            ['Total', money(po.total_amount, po.currency)],
          ]}
          columns={[
            { key: 'material', header: 'Material' },
            { key: 'quantity', header: 'Quantity', align: 'right' },
            { key: 'price', header: 'Price', align: 'right' },
            { key: 'amount', header: 'Amount', align: 'right' },
          ]}
          rows={po.lines.map((l) => ({ material: `${l.material_code} - ${l.material}${l.certification ? ` (${l.certification})` : ''}`, quantity: `${qty(l.quantity)} ${l.unit}`, price: money(l.unit_price, po.currency), amount: money(l.amount, po.currency) }))}
          signatures={['Prepared by', 'Approved by', 'Supplier']}
        />
      </PrintDialog>
    </section>
  )
}
