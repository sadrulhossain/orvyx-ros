import { useQuery } from '@tanstack/react-query'
import { api } from '../../api'
import { trimDecimal } from '../lib/orders'
import { Section, td, th } from './shared'

interface View {
  materials: { material_id: number; code: string; name: string; unit_code: string; required_quantity: string; rounding_loss: string; purchase_quantity: string | null; purchase_unit_code: string | null; received_quantity: string; shortage_quantity: string }[]
  issues: { id: number; number: string; issued_date: string; destination: string; batch_number: number | null; material_code: string; quantity: string }[]
}

/** What a planned order needs against what the store has issued to it: the floor checks it before cutting. */
export function Receipts({ order }: { order: { id: number; status: string } }) {
  const view = useQuery({
    queryKey: ['plan', order.id, order.status, 'receipts'],
    queryFn: async () => ((await api.request('GET', `/v1/orders/${order.id}/receipts`)) as { data: View }).data,
  }).data

  return view && view.materials.length + view.issues.length > 0 ? <Materials view={view} /> : null
}

function Materials({ view }: { view: View }) {
  return (
    <Section title="Material readiness">
      {view.materials.length > 0 && (
        <div className="overflow-x-auto">
          <table className="w-full">
            <thead>
              <tr>
                <th className={th}>Material</th>
                <th className={`${th} text-right`}>Required</th>
                <th className={`${th} text-right`}>Issued</th>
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

      {view.issues.length > 0 && (
        <ul className="divide-y divide-line">
          {view.issues.map((i) => (
            <li key={`${i.id}-${i.material_code}-${i.quantity}`} className="py-1">
              {i.issued_date}: {i.number}, {i.material_code} {trimDecimal(i.quantity)} <span className="text-ink-muted">to {i.destination}{i.batch_number !== null && `, batch ${i.batch_number}`}</span>
            </li>
          ))}
        </ul>
      )}
    </Section>
  )
}
