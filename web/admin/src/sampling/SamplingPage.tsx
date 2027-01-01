import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { api } from '../api'
import { Section, td, th } from '../floor/components/shared'
import { LC_STATUSES, type Credit } from './data'

interface Overview {
  pending: { order_id: number; number: string; item: string; detail: string; since: string; waiting_for: string }[]
  credits: (Credit & { number_of_order: string | null })[]
  orders: { id: number; number: string; buyer: string | null }[]
}

const link = (id: number, text: string) => (
  <Link className="text-link underline" to={`/sampling/${id}`}>
    {text}
  </Link>
)

function Rows({ headers, rows, empty }: { headers: string[]; rows: React.ReactNode[][]; empty: string }) {
  if (rows.length === 0) return <p className="text-ink-muted">{empty}</p>

  return (
    <div className="overflow-x-auto">
      <table className="w-full">
        <thead>
          <tr>
            {headers.map((h) => (
              <th key={h} className={th}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((cells, i) => (
            <tr key={i} className="border-t border-line">
              {cells.map((c, n) => (
                <td key={n} className={td}>
                  {c}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )
}

export function SamplingPage() {
  const query = useQuery({ queryKey: ['sampling'], queryFn: async () => ((await api.request('GET', '/v1/sampling' as never)) as { data: Overview }).data })

  if (query.isError) return <p role="alert" className="text-danger">Could not load the samples.</p>
  const data = query.data
  if (!data) return <p className="text-ink-muted">Loading...</p>

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">Samples and letters of credit</h1>
      <Section title="Waiting">
        <Rows
          empty="No sample is waiting."
          headers={['Order', 'What', 'Colour or size', 'Since', 'Waiting for']}
          rows={data.pending.map((p) => [link(p.order_id, p.number), p.item, p.detail, p.since, p.waiting_for])}
        />
      </Section>
      <Section title="Shipment deadlines close or past">
        <Rows
          empty="No letter of credit is near its deadline."
          headers={['Order', 'Letter of credit', 'Bank', 'Ship by', 'Status']}
          rows={data.credits.map((c) => [link(c.order_id, c.number_of_order ?? 'Open'), c.number, c.bank, c.shipment_deadline, LC_STATUSES.find((s) => s.value === c.status)?.label ?? c.status])}
        />
      </Section>
      <Section title="Open orders">
        <Rows empty="No open order." headers={['Order', 'Buyer']} rows={data.orders.map((o) => [link(o.id, o.number), o.buyer ?? ''])} />
      </Section>
    </section>
  )
}
