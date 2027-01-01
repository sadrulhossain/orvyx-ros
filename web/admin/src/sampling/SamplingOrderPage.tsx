import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { AttachmentPanel } from '../components/AttachmentPanel'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'
import { messages, Section, td, th } from '../floor/components/shared'
import { useOptions } from '../merch/data'
import { AskForm, type Ask, type Question } from './AskForm'
import { CURRENCIES, LC_STATUSES, ROUND_STATUSES, SIZE_STATUSES, type Credit, type Good, type GoodColour, type OrderSampling, type SizeSample } from './data'

const asOptions = (options: { id: number; label: string }[]) => options.map((o) => ({ value: o.id, label: o.label }))
const currency: Ask[] = [
  { name: 'currency', label: 'Currency', options: CURRENCIES.map((c) => ({ value: c, label: c })), initial: 'BDT' },
  { name: 'exchange_rate', label: 'BDT per unit (not for BDT)', optional: true },
]

export function SamplingOrderPage() {
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const client = useQueryClient()
  const [question, setQuestion] = useState<Question | null>(null)
  const [files, setFiles] = useState<{ type: string; id: number } | null>(null)
  const suppliers = useOptions('suppliers', can('suppliers.view'))
  const units = useOptions('units', can('units.view'))
  const query = useQuery({ queryKey: ['sampling', id], queryFn: async () => ((await api.request('GET', `/v1/sampling/orders/${id}` as never)) as { data: OrderSampling }).data })

  if (query.isError) return <p role="alert" className="text-danger">Could not load the order.</p>
  const data = query.data
  if (!data) return <p className="text-ink-muted">Loading...</p>
  const { order } = data
  const open = order.open

  async function send(method: 'POST' | 'PATCH' | 'PUT' | 'DELETE', path: string, body?: unknown) {
    try {
      await api.request(method, `/v1/${path}` as never, { body: body as never })
      await client.invalidateQueries({ queryKey: ['sampling'] })
      toast.success('Saved')

      return true
    } catch (error) {
      toast.error(messages(error))

      return false
    }
  }

  const ask = (title: string, fields: Ask[], method: 'POST' | 'PATCH' | 'PUT', path: string, fixed: Record<string, unknown> = {}) =>
    setQuestion({ title, fields, send: (values) => send(method, path, { ...values, ...fixed }) })
  const action = (label: string, allowed: string, onClick: () => void, icon: 'plus' | 'check' | 'pencil' = 'plus') =>
    open && can(allowed) && <IconButton showText variant="secondary" icon={icon} label={label} onClick={onClick} />
  const base = `sampling/orders/${order.id}`

  function colourBlock(good: Good, colour: GoodColour) {
    const last = colour.rounds[colour.rounds.length - 1]
    const of = { material_id: good.material_id, colour_id: colour.colour_id }
    const samples = colour.requests.filter((r) => r.received_date).map((r) => ({ value: r.id, label: `${r.supplier ?? 'No supplier'}, ${Number(r.quantity)} ${r.unit}, received ${r.received_date}` }))
    const sampleField = (optional: boolean): Ask[] =>
      samples.length === 0 ? [] : [{ name: 'material_sample_id', label: optional ? 'Approved sample (needed when approved)' : 'Approved sample', options: samples, initial: samples.length === 1 ? String(samples[0]!.value) : '', optional }]
    const approvedRound = colour.rounds.find((r) => r.status === 'approved')

    return (
      <div key={colour.colour_id} className="space-y-1 border-t border-line pt-2">
        <div className="flex flex-wrap items-center gap-2">
          <h3 className="font-semibold">{colour.name}</h3>
          <span className="rounded-lg bg-primary-50 px-2 text-sm text-primary-700">{colour.approved ? 'Approved: can be bought' : last?.status === 'sent' ? 'With the buyer' : 'Not approved: cannot be bought'}</span>
          {action('Request sample', 'sampling.offers', () =>
            ask(`Sample of ${good.name}, ${colour.name}`, [
              { name: 'quantity', label: 'Quantity', initial: '5' },
              { name: 'unit_id', label: 'Unit', options: asOptions(units), initial: String(good.unit_id) },
              { name: 'supplier_id', label: 'Supplier', options: asOptions(suppliers), optional: true },
              { name: 'requested_date', label: 'Requested on', type: 'date' },
            ], 'POST', `${base}/material-samples`, of))}
          {!colour.approved && last?.status !== 'sent' && action('Send to buyer', 'sampling.decide', () =>
            ask(`Send ${colour.name} of ${good.name} to the buyer`, [
              { name: 'sent_date', label: 'Sent on', type: 'date' },
              { name: 'reference', label: 'Reference (courier, mail)' },
            ], 'POST', `${base}/colour-rounds`, of), 'check')}
          {last?.status === 'sent' && action("Buyer's decision", 'sampling.decide', () =>
            ask(`Buyer's decision on ${colour.name}`, [
              { name: 'status', label: 'Decision', options: [{ value: 'approved', label: 'Approved' }, { value: 'returned', label: 'Returned with comments' }] },
              { name: 'decided_date', label: 'Decided on', type: 'date' },
              ...sampleField(true),
              { name: 'comments', label: 'Comments (needed when returned)', optional: true },
            ], 'PATCH', `sampling/colour-rounds/${last.id}`), 'pencil')}
          {approvedRound && samples.length > 0 && action(approvedRound.material_sample_id ? 'Change approved sample' : 'Mark approved sample', 'sampling.decide', () =>
            ask(`Approved sample of ${good.name}, ${colour.name}`, sampleField(false), 'PATCH', `sampling/colour-rounds/${approvedRound.id}/sample`), 'check')}
        </div>
        {colour.requests.map((r) => (
          <p key={r.id} className="flex flex-wrap items-center gap-2 text-sm">
            Sample {Number(r.quantity)} {r.unit}
            {r.supplier ? ` from ${r.supplier}` : ''}, requested {r.requested_date}, {r.received_date ? `received ${r.received_date}` : 'not received'}
            {r.approved && <span className="rounded-lg bg-primary-50 px-2 text-primary-700">Buyer approved this sample</span>}
            {!r.received_date && action('Received', 'sampling.receive', () => ask('Sample received', [{ name: 'received_date', label: 'Received on', type: 'date' }], 'PATCH', `sampling/material-samples/${r.id}`), 'check')}
          </p>
        ))}
        {colour.rounds.map((r, i) => (
          <p key={r.id} className="flex flex-wrap items-center gap-2 text-sm text-ink-muted">
            Round {i + 1}: sent {r.sent_date} ({r.reference}) by {r.recorded_by}. {ROUND_STATUSES[r.status]}
            {r.decided_date ? ` on ${r.decided_date}, recorded by ${r.decided_by}` : ''}
            {r.comments ? `: ${r.comments}` : ''}
            <button type="button" className="text-link underline" onClick={() => setFiles({ type: 'colour_round', id: r.id })}>
              Files
            </button>
          </p>
        ))}
        {files?.type === 'colour_round' && colour.rounds.some((r) => r.id === files.id) && <AttachmentPanel key={files.id} type="colour_round" id={files.id} canEdit={can('sampling.decide')} />}
      </div>
    )
  }

  function sizeRow(s: SizeSample) {
    const path = `sampling/size-samples/${s.id}`
    const step = (label: string, status: string) => action(label, 'sampling.make', () => void send('PATCH', `${path}/making`, { status }), 'check')
    const onFloor = ['requested', 'in_making', 'ready'].includes(s.status)

    return (
      <div key={s.id} className="space-y-1 border-t border-line pt-2">
        <div className="flex flex-wrap items-center gap-2">
          <h3 className="font-semibold">
            Size {s.size}, round {s.round}
          </h3>
          <span className="rounded-lg bg-primary-50 px-2 text-sm text-primary-700">{SIZE_STATUSES[s.status]}</span>
          {s.status === 'requested' && step('Start making', 'in_making')}
          {s.status === 'in_making' && step('Mark ready', 'ready')}
          {onFloor && action('Issue fabric', 'sampling.issue', () => {
            setQuestion({
              title: `Fabric for size ${s.size}`,
              fields: [
                { name: 'lot', label: 'Lot and place', options: data!.fabric_stock.map((f) => ({ value: `${f.lot_id}:${f.location_id}`, label: `${f.lot} at ${f.location} (${Number(f.quantity)})` })) },
                { name: 'quantity', label: 'Quantity (stock unit)' },
                { name: 'issued_date', label: 'Issued on', type: 'date' },
              ],
              send: ({ lot, ...values }) => {
                const [lot_id, location_id] = (lot ?? '').split(':')

                return send('POST', `${path}/fabric`, { ...values, lot_id, location_id })
              },
            })
          })}
          {s.status === 'ready' && action('Send to buyer', 'sampling.decide', () => ask(`Send size ${s.size} to the buyer`, [{ name: 'date', label: 'Sent on', type: 'date' }, { name: 'reference', label: 'Reference (courier, mail)' }], 'PATCH', `${path}/buyer`, { status: 'sent' }), 'check')}
          {s.status === 'sent' && action("Buyer's answer", 'sampling.decide', () =>
            ask(`Buyer's answer on size ${s.size}`, [
              { name: 'status', label: 'Answer', options: [{ value: 'approved', label: 'Approved' }, { value: 'returned', label: 'Returned for correction' }] },
              { name: 'date', label: 'Answered on', type: 'date' },
              { name: 'comments', label: 'Comments (needed when returned)', optional: true },
            ], 'PATCH', `${path}/buyer`), 'pencil')}
          <button type="button" className="text-sm text-link underline" onClick={() => setFiles({ type: 'size_sample', id: s.id })}>
            Files
          </button>
        </div>
        <p className="text-sm text-ink-muted">
          {s.pieces} pieces, requested {s.requested_date} by {s.recorded_by}
          {s.sent_date ? `, sent ${s.sent_date} (${s.reference})` : ''}
          {s.decided_date ? `, answered ${s.decided_date}, recorded by ${s.decided_by}` : ''}
          {s.comments ? `: ${s.comments}` : ''}
        </p>
        {s.sample_use.map((u, i) => (
          <p key={i} className="text-sm">
            Sample use: {Number(u.quantity)} from lot {u.lot} on {u.issued_date}
          </p>
        ))}
        {files?.type === 'size_sample' && files.id === s.id && <AttachmentPanel key={s.id} type="size_sample" id={s.id} canEdit={can('sampling.decide')} />}
      </div>
    )
  }

  const creditFields = (c?: Credit): Ask[] => [
    { name: 'number', label: 'LC number', initial: c?.number },
    { name: 'bank', label: 'Bank', initial: c?.bank },
    { name: 'amount', label: 'Amount', initial: c ? String(Number(c.amount)) : '' },
    { ...currency[0]!, initial: c?.currency ?? 'BDT' },
    { ...currency[1]!, initial: c ? String(Number(c.exchange_rate)) : '' },
    { name: 'shipment_deadline', label: 'Ship by', type: 'date', initial: c?.shipment_deadline },
    { name: 'status', label: 'Status', options: LC_STATUSES, initial: c?.status ?? 'opened' },
    { name: 'imported', label: 'Goods from abroad', type: 'checkbox', initial: c?.imported ? '1' : '0' },
    { name: 'arrival_port', label: 'Port of arrival', initial: c?.arrival_port ?? '', optional: true },
    { name: 'delivery_id', label: 'Check-in that received them', options: data.deliveries.map((d) => ({ value: d.id, label: d.number })), initial: String(c?.delivery_id ?? ''), optional: true },
  ]

  return (
    <section className="space-y-4">
      <header>
        <Link to="/sampling" className="text-sm text-link underline">
          Samples and letters of credit
        </Link>
        <h1 className="text-2xl font-semibold">Order {order.number}</h1>
        <p className="text-ink-muted">
          {order.buyer}
          {order.colour_approval_required ? '. A good can be bought only in colours the buyer has approved.' : '. This order is older than colour approval: buying is not held.'}
        </p>
      </header>

      {data.goods.length === 0 && <p className="text-ink-muted">Add the order's bill of materials to start.</p>}
      {data.goods.map((good) => (
        <Section
          key={good.material_id}
          title={`${good.code} ${good.name}`}
          actions={action('Add offer', 'sampling.offers', () =>
            ask(`Offer for ${good.name}`, [
              { name: 'supplier_id', label: 'Supplier', options: asOptions(suppliers) },
              { name: 'price', label: 'Price per stock unit' },
              ...currency,
              { name: 'lead_time_days', label: 'Lead time (days)' },
              { name: 'note', label: 'Note', optional: true },
            ], 'POST', `${base}/offers`, { material_id: good.material_id }))}
        >
          {good.offers.length === 0 ? (
            <p className="text-sm text-ink-muted">No supplier offer yet.</p>
          ) : (
            <table>
              <thead>
                <tr>
                  {['Supplier', 'Price', 'Lead time', 'Note', ''].map((h) => (
                    <th key={h} className={th}>
                      {h}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {good.offers.map((o) => (
                  <tr key={o.id}>
                    <td className={td}>{o.supplier}</td>
                    <td className={td}>
                      {Number(o.price).toFixed(2)} {o.currency}
                    </td>
                    <td className={td}>{o.lead_time_days} days</td>
                    <td className={td}>{o.note}</td>
                    <td className={td}>{open && can('sampling.offers') && <IconButton variant="row-danger" icon="trash" label={`Remove offer of ${o.supplier}`} onClick={() => window.confirm('Remove this offer?') && void send('DELETE', `sampling/offers/${o.id}`)} />}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
          {good.colours.length === 0 && <p className="text-sm text-ink-muted">Add the order's colours to request samples.</p>}
          {good.colours.map((c) => colourBlock(good, c))}
        </Section>
      ))}

      <Section
        title="Size samples"
        actions={order.goods_received && action('Request size sample', 'sampling.offers', () =>
          ask('Size sample', [
            { name: 'size_id', label: 'Size', options: data.sizes.map((s) => ({ value: s.id, label: s.code })) },
            { name: 'pieces', label: 'Pieces', initial: '1' },
            { name: 'requested_date', label: 'Requested on', type: 'date' },
          ], 'POST', `${base}/size-samples`))}
      >
        {!order.goods_received && <p className="text-sm text-ink-muted">Size samples start once goods of this order are checked into the store.</p>}
        {data.size_samples.map(sizeRow)}
      </Section>

      <Section
        title="Bulk production approval"
        actions={action(order.approval ? 'Change approval' : 'Record approval', 'orders.update', () =>
          ask("Buyer's approval for bulk production", [
            { name: 'approval_date', label: 'Approved on', type: 'date', initial: order.approval?.date },
            { name: 'approval_reference', label: 'Reference', initial: order.approval?.reference },
            { name: 'approved_by', label: 'Approved by (at the buyer)', initial: order.approval?.by },
          ], 'PUT', `orders/${order.id}/approval`), 'check')}
      >
        <p>{order.approval ? `Approved ${order.approval.date} by ${order.approval.by} (${order.approval.reference}). Cutting may start.` : 'Not approved yet: cutting is blocked.'}</p>
      </Section>

      <Section title="Letters of credit" actions={action('Add letter of credit', 'sampling.lc', () => ask('Letter of credit', creditFields(), 'POST', `${base}/credits`))}>
        {data.credits.length === 0 && <p className="text-sm text-ink-muted">None.</p>}
        {data.credits.map((c) => (
          <p key={c.id} className="flex flex-wrap items-center gap-2 border-t border-line pt-2">
            <strong>{c.number}</strong> {c.bank}, {Number(c.amount).toFixed(2)} {c.currency}, ship by {c.shipment_deadline}, {LC_STATUSES.find((s) => s.value === c.status)?.label}
            {c.imported ? `, imported${c.arrival_port ? ` via ${c.arrival_port}` : ''}` : ''}
            {can('sampling.lc') && <IconButton showText variant="secondary" icon="pencil" label="Update" onClick={() => ask(`Letter of credit ${c.number}`, creditFields(c), 'PATCH', `sampling/credits/${c.id}`)} />}
          </p>
        ))}
      </Section>

      {question && <AskForm key={question.title} question={question} onClose={() => setQuestion(null)} />}
    </section>
  )
}
