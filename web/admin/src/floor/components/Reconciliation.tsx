import { toast } from '../../components/Toast'
import { downloadCsv } from '../lib/csv'
import { useData } from './fields'
import { Section, td, th } from './shared'

interface Row {
  colour: string
  size: string
  ordered: number
  cut: number
  packed: number
  dispatched: number
  short_dispatched: number
}

interface Totals {
  ordered: number
  cut: number
  packed: number
  dispatched: number
  returned: number
  short_cut: number
  short_packed: number
  short_dispatched: number
}

const heads = ['Ordered', 'Cut', 'Packed', 'Dispatched'] as const

/** Ordered against cut, packed and dispatched pieces of one order, per colour and size. */
export function Reconciliation({ orderId }: { orderId: number }) {
  const query = useData<{ lines: Row[]; totals: Totals }>(['reconciliation', orderId], `/v1/orders/${orderId}/reconciliation`)

  if (query.isError)
    return (
      <p role="alert" className="text-danger">
        Could not load the reconciliation.
      </p>
    )
  if (!query.data) return <p className="text-ink-muted">Loading...</p>

  const { lines, totals } = query.data

  return (
    <Section title="Reconciliation">
      <button type="button" className="btn btn-secondary" onClick={() => void downloadCsv(`/v1/orders/${orderId}/reconciliation`, 'reconciliation.csv').catch(() => toast.error('Could not export'))}>
        Export CSV
      </button>
      <div className="overflow-x-auto">
        <table>
          <thead>
            <tr>
              <th className={th}>Colour</th>
              <th className={th}>Size</th>
              {heads.map((h) => (
                <th key={h} className={`${th} text-right`}>
                  {h}
                </th>
              ))}
              <th className={`${th} text-right`}>Still to dispatch</th>
            </tr>
          </thead>
          <tbody>
            {lines.map((r) => (
              <tr key={`${r.colour}:${r.size}`} className="border-t border-line">
                <td className={td}>{r.colour}</td>
                <td className={td}>{r.size}</td>
                <td className={`${td} text-right`}>{r.ordered}</td>
                <td className={`${td} text-right`}>{r.cut}</td>
                <td className={`${td} text-right`}>{r.packed}</td>
                <td className={`${td} text-right`}>{r.dispatched}</td>
                <td className={`${td} text-right`}>{r.short_dispatched}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr className="border-t border-line font-semibold">
              <th scope="row" colSpan={2} className={`${td} text-left`}>
                Total
              </th>
              <td className={`${td} text-right`}>{totals.ordered}</td>
              <td className={`${td} text-right`}>{totals.cut}</td>
              <td className={`${td} text-right`}>{totals.packed}</td>
              <td className={`${td} text-right`}>{totals.dispatched}</td>
              <td className={`${td} text-right`}>{totals.short_dispatched}</td>
            </tr>
          </tfoot>
        </table>
      </div>
      <p className="text-ink-muted">{`Returned by the buyer: ${totals.returned}. A negative figure in "Still to dispatch" means more than was ordered.`}</p>
    </Section>
  )
}
