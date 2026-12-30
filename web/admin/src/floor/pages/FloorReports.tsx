import { useState } from 'react'
import { FormField } from '../../components/FormField'
import { OrderPicker } from '../../components/OrderPicker'
import { useOrderChoice } from '../../lib/orderChoice'
import { useOptions } from '../../merch/data'
import { useData } from '../components/fields'
import { Section, td, th } from '../components/shared'
import { toast } from '../../components/Toast'
import { downloadFile } from '../lib/csv'

interface Report {
  from: string
  to: string
  columns: string[]
  rows: (string | number | null)[][]
}

const TITLES: Record<string, string> = {
  production: 'Production report',
  quality: 'Quality report',
  fabric: 'Fabric utilisation report',
  stations: 'Work in progress by station (now)',
  rework: 'Defects, rework and recovery report',
}

/** One production report per page and per menu entry; each has its own permission. */
function FloorReportPage({ name }: { name: string }) {
  const [from, setFrom] = useState('')
  const [to, setTo] = useState('')
  const order = useOrderChoice((s) => s.order)
  const orders = useOptions('orders').map((o) => ({ id: Number(o.id), number: o.label }))
  const query: Record<string, string> = {}
  if (order) query.order = String(order.id)
  if (from) query.from = from
  if (to) query.to = to
  const report = useData<Report>(['reports', name, from, to, order?.id ?? 0], `/v1/floor-reports/${name}`, query, order !== null)

  const download = () => {
    void downloadFile(`/v1/floor-reports/${name}/export?${new URLSearchParams(query)}`, `${name}.csv`).catch(() => toast.error('Could not export'))
  }

  return (
    <section className="space-y-4">
      <h1 className="text-2xl font-semibold">{TITLES[name]}</h1>
      <OrderPicker orders={orders} />
      {!order && <p className="text-ink-muted">Choose an order to see its report.</p>}
      <div className="flex flex-wrap items-end gap-3">
        <div className="w-44">
          <FormField label="From" name="from" type="date" value={from || (report.data?.from ?? '')} onChange={(v) => setFrom(String(v))} />
        </div>
        <div className="w-44">
          <FormField label="To" name="to" type="date" value={to || (report.data?.to ?? '')} onChange={(v) => setTo(String(v))} />
        </div>
        <button type="button" className="btn btn-secondary" disabled={!order} onClick={download}>
          Export CSV
        </button>
      </div>
      {report.isError && (
        <p role="alert" className="text-danger">
          Could not load the report. A period can be up to 92 days.
        </p>
      )}
      {order && report.data && (
        <Section title={TITLES[name]}>
          {report.data.rows.length === 0 ? (
            <p className="text-ink-muted">Nothing in this period.</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead>
                  <tr>
                    {report.data.columns.map((h) => (
                      <th key={h} className={th}>
                        {h}
                      </th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {report.data.rows.map((row, i) => (
                    <tr key={i} className="border-t border-line">
                      {row.map((cell, j) => (
                        <td key={j} className={td}>
                          {cell ?? '-'}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </Section>
      )}
    </section>
  )
}

export const ProductionReportPage = () => <FloorReportPage name="production" />
export const QualityReportPage = () => <FloorReportPage name="quality" />
export const FabricReportPage = () => <FloorReportPage name="fabric" />
export const StationsReportPage = () => <FloorReportPage name="stations" />
export const ReworkReportPage = () => <FloorReportPage name="rework" />
