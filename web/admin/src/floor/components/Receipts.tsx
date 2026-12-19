import { useQuery } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../../api'
import { useAuth } from '../../auth/store'
import { FormField } from '../../components/FormField'
import { IconButton } from '../../components/IconButton'
import { today, trimDecimal } from '../lib/orders'
import { Section, td, th, useSave } from './shared'

interface View {
  materials: { material_id: number; code: string; name: string; unit_code: string; required_quantity: string; rounding_loss: string; purchase_quantity: string | null; purchase_unit_code: string | null; received_quantity: string; shortage_quantity: string }[]
  receipts: { id: number; material_code: string; quantity: string; received_on: string; note: string | null }[]
}

/** What a planned order needs against what has been typed in as received: the floor checks it before cutting. */
export function Receipts({ order }: { order: { id: number; status: string } }) {
  const view = useQuery({
    queryKey: ['plan', order.id, order.status, 'receipts'],
    queryFn: async () => ((await api.request('GET', `/v1/orders/${order.id}/receipts`)) as { data: View }).data,
  }).data

  return view && view.materials.length + view.receipts.length > 0 ? <Materials order={order} view={view} /> : null
}

function Materials({ order, view }: { order: { id: number; status: string }; view: View }) {
  const can = useAuth((s) => s.can)
  const empty = { material_id: '', quantity: '', received_on: today(), note: '' }
  const [entry, setEntry] = useState(empty)
  const set = (name: keyof typeof empty, value: unknown) => setEntry((v) => ({ ...v, [name]: String(value) }))

  // The form keeps the date, so a delivery of several materials is typed one after another.
  const receive = useSave(
    () => api.request('POST', `/v1/orders/${order.id}/receipts` as never, { body: { ...entry, note: entry.note || null } as never }),
    'Material received',
    () => setEntry((v) => ({ ...empty, received_on: v.received_on })),
  )
  const remove = useSave((id: number) => api.request('DELETE', `/v1/receipts/${id}` as never), 'Receipt deleted')

  const materials = view.materials.map((m) => [m.material_id, `${m.code} - ${m.name} (${m.unit_code})`] as const)
  const open = !['draft', 'delivered', 'closed', 'cancelled'].includes(order.status)

  return (
    <Section title="Material readiness">
      {view.materials.length > 0 && (
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead>
              <tr>
                <th className={th}>Material</th>
                <th className={`${th} text-right`}>Required</th>
                <th className={`${th} text-right`}>Received</th>
                <th className={`${th} text-right`}>Short</th>
              </tr>
            </thead>
            <tbody>
              {view.materials.map((m) => (
                <tr key={m.material_id} className="border-t border-line">
                  <td className={td}>
                    {m.code} - {m.name}
                  </td>
                  <td className={`${td} text-right`}>
                    {trimDecimal(m.required_quantity)} {m.unit_code}
                    {m.purchase_quantity && (
                      <span className="block text-sm text-ink-muted">
                        {trimDecimal(m.purchase_quantity)} {m.purchase_unit_code}
                      </span>
                    )}
                    {Number(m.rounding_loss) > 0 && <span className="block text-sm text-ink-muted">{trimDecimal(m.rounding_loss)} lost to rounding</span>}
                  </td>
                  <td className={`${td} text-right`}>{trimDecimal(m.received_quantity)}</td>
                  <td className={`${td} text-right ${Number(m.shortage_quantity) > 0 ? 'font-semibold text-danger' : 'text-ink-muted'}`}>{Number(m.shortage_quantity) > 0 ? trimDecimal(m.shortage_quantity) : 'Ready'}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {open && can('material_readiness.create') && (
        <form
          className="grid items-end gap-3 sm:grid-cols-[2fr_1fr_1fr_2fr_auto]"
          noValidate
          onSubmit={(e) => {
            e.preventDefault()
            receive.mutate()
          }}
        >
          <FormField label="Material" name="material_id" type="select" value={entry.material_id} options={materials.map(([value, label]) => ({ value, label }))} onChange={(v) => set('material_id', v)} />
          <FormField label="Quantity received" name="quantity" value={entry.quantity} onChange={(v) => set('quantity', v)} />
          <FormField label="Date" name="received_on" type="date" value={entry.received_on} onChange={(v) => set('received_on', v)} />
          <FormField label="Note" name="note" value={entry.note} onChange={(v) => set('note', v)} />
          <IconButton showText type="submit" variant="primary" icon="plus" label="Record" disabled={receive.isPending} />
        </form>
      )}

      {view.receipts.length > 0 && (
        <ul className="divide-y divide-line">
          {view.receipts.map((r) => (
            <li key={r.id} className="flex items-center justify-between gap-2 py-1">
              <span>
                {r.received_on}: {r.material_code}, {trimDecimal(r.quantity)} <span className="text-ink-muted">{r.note}</span>
              </span>
              {can('material_readiness.delete') && !['closed', 'cancelled'].includes(order.status) && <IconButton variant="row-danger" icon="trash" label="Delete receipt" disabled={remove.isPending} onClick={() => remove.mutate(r.id)} />}
            </li>
          ))}
        </ul>
      )}
    </Section>
  )
}
