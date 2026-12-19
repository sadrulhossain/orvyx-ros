import { useQuery } from '@tanstack/react-query'
import { useState, type FormEvent } from 'react'
import { api } from '../api'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { PrintDialog, PrintDocument } from '../components/Print'
import { toast } from '../components/Toast'
import { qty } from '../purchasing/data'
import { Table } from '../purchasing/ui'
import { showError } from './data'

interface Plan {
  order: { id: number; number: string; status: string; buyer: string | null; style: string | null; delivery_date: string | null; total_quantity: number }
  plan: { batch_size: number; material_need_by: string | null; cutting_start: string | null; sewing_start: string | null; finishing_start: string | null } | null
  materials: { material_id: number; code: string; name: string; unit: string; required: string; rounding_loss: string; purchase_quantity: string | null; purchase_unit: string | null }[]
  batch_count: number
}

interface Batch {
  id: number
  number: number
  colour: string
  quantity: number
  shade_lot: string | null
}

const DATES = [
  ['material_need_by', 'Materials needed by', true],
  ['cutting_start', 'Cutting starts', true],
  ['sewing_start', 'Sewing starts', false],
  ['finishing_start', 'Finishing starts', false],
] as const

/** What the order needs and its batches. Saving the plan marks the order planned; removing it unlocks the order. */
export function OrderPlan({ orderId, status, onChange }: { orderId: number; status: string; onChange: () => Promise<unknown> }) {
  const can = useAuth((s) => s.can('order_plans.update'))
  const [printing, setPrinting] = useState(false)
  const [showBatches, setShowBatches] = useState(false)
  const plan = useQuery({ queryKey: ['order-plan', orderId], queryFn: async () => ((await api.request('GET', `/v1/orders/${orderId}/plan`)) as { data: Plan }).data })
  const batches = useQuery({ queryKey: ['order-plan', orderId, 'batches'], enabled: showBatches, queryFn: async () => ((await api.request('GET', `/v1/orders/${orderId}/plan/batches`)) as { data: Batch[] }).data })

  const open = status !== 'closed' && status !== 'cancelled'
  const canSave = can && (status === 'confirmed' || status === 'planned')

  async function send(method: 'PATCH' | 'PUT' | 'DELETE', path: string, body: Record<string, unknown> | undefined, done: string) {
    try {
      await api.request(method, `/v1/orders/${orderId}/plan${path}`, { body })
      await onChange()
      toast.success(done)
    } catch (error) {
      showError(error, 'Could not save the plan')
    }
  }

  function save(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    const body = Object.fromEntries([...new FormData(event.currentTarget)].map(([name, value]) => [name, value === '' ? null : value]))
    void send('PUT', '', body, 'Plan saved')
  }

  if (plan.isError) return <p role="alert" className="text-danger">Could not load the plan.</p>
  if (!plan.data) return <p className="text-ink-muted">Loading...</p>

  const p = plan.data

  return (
    <div className="space-y-4">
      {status === 'draft' && <p className="text-ink-muted">Confirm the order to plan it.</p>}
      {(canSave || p.plan) && (
        <form key={JSON.stringify(p.plan)} className="flex flex-wrap items-end gap-4" aria-label="Order plan" onSubmit={save}>
          {DATES.map(([name, label, required]) => (
            <label key={name} className="block text-sm text-ink-muted">
              {label}
              <input type="date" name={name} required={required} disabled={!canSave} className="field mt-1" defaultValue={p.plan?.[name] ?? ''} />
            </label>
          ))}
          <label className="block text-sm text-ink-muted">
            Pieces in a batch
            <input name="batch_size" inputMode="numeric" required disabled={!canSave} className="field mt-1 !w-24 text-right" defaultValue={p.plan?.batch_size ?? 12} />
          </label>
          {canSave && <IconButton type="submit" showText variant="primary" icon="save" label={p.plan ? 'Plan again' : 'Plan order'} />}
          {canSave && status === 'planned' && (
            <IconButton showText variant="secondary" icon="x" label="Remove plan" onClick={() => window.confirm('Remove the plan and its batches? Quantities and materials can then be changed.') && void send('DELETE', '', undefined, 'Plan removed')} />
          )}
        </form>
      )}

      <div className="flex flex-wrap items-center justify-between gap-2">
        <h3 className="font-semibold">Required materials</h3>
        {p.materials.length > 0 && <IconButton showText variant="secondary" icon="printer" label="Print requirement" onClick={() => setPrinting(true)} />}
      </div>
      <Table
        headers={['Material', 'Required', 'Unit', 'To buy', 'Added by rounding']}
        rows={p.materials.map((m) => [`${m.code} - ${m.name}`, qty(m.required), m.unit, m.purchase_quantity ? `${qty(m.purchase_quantity)} ${m.purchase_unit ?? ''}` : '-', qty(m.rounding_loss)])}
        empty="Nothing is required until the order is planned."
      />

      {p.batch_count > 0 && (
        <details onToggle={(e) => setShowBatches(e.currentTarget.open)}>
          <summary className="cursor-pointer font-semibold">Batches ({p.batch_count.toLocaleString()})</summary>
          <div className="card mt-2 max-h-96 overflow-auto">
            <table className="w-full text-left">
              <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
                <tr>
                  {['Batch', 'Colour', 'Pieces', 'Shade lot'].map((h) => (
                    <th key={h} scope="col" className="px-3 py-2">
                      {h}
                    </th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {batches.data?.map((b) => (
                  <tr key={b.id} className="border-b border-line last:border-0">
                    <td className="px-3 py-1">{b.number}</td>
                    <td className="px-3 py-1">{b.colour}</td>
                    <td className="px-3 py-1 tabular-nums">{b.quantity}</td>
                    <td className="px-3 py-1">
                      <input className="field !w-32" disabled={!can || !open} aria-label={`Shade lot, batch ${b.number}`} defaultValue={b.shade_lot ?? ''} onBlur={(e) => e.target.value !== (b.shade_lot ?? '') && void send('PATCH', `/batches/${b.id}`, { shade_lot: e.target.value || null }, 'Shade lot saved')} />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </details>
      )}

      {printing && (
        <PrintDialog open title="Material requirement" onClose={() => setPrinting(false)}>
          <PrintDocument
            title={`Material requirement: order ${p.order.number}`}
            fields={[['Buyer', p.order.buyer], ['Style', p.order.style], ['Pieces', p.order.total_quantity], ['Delivery date', p.order.delivery_date ?? '-']]}
            columns={[{ key: 'material', header: 'Material' }, { key: 'required', header: 'Required', align: 'right' }, { key: 'unit', header: 'Unit' }]}
            rows={p.materials.map((m) => ({ material: `${m.code} - ${m.name}`, required: m.required, unit: m.unit }))}
            signatures={['Prepared by', 'Approved by']}
          />
        </PrintDialog>
      )}
    </div>
  )
}
