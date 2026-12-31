import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../../api'
import { IconButton } from '../../components/IconButton'
import { td, th, useSave } from './shared'

interface Machine {
  id: number
  code: string
  tag_number: string | null
  machine_type: string
}

interface Layout {
  capacity: number
  stations: { position: number; machine_id: number; code: string; tag_number: string | null; machine_type: string }[]
  machines: Machine[]
}

type Row = { position: string; machine_id: string }

/** Which machine stands at which position of a line, for this order only. The line's own machines do not change. */
export function FloorLayout({ setupId, lineCode, editable }: { setupId: number; lineCode: string; editable: boolean }) {
  const client = useQueryClient()
  const [draft, setDraft] = useState<Row[] | null>(null)
  const path = `/v1/line-setups/${setupId}/layout`
  const key = ['line-setup-layout', setupId]
  const layout = useQuery({ queryKey: key, queryFn: async () => ((await api.request('GET', path as never)) as { data: Layout }).data })

  const done = () => {
    setDraft(null)
    void client.invalidateQueries({ queryKey: key })
  }
  const save = useSave((rows: Row[]) => api.request('PUT', path as never, { body: { stations: rows.map((r) => ({ position: Number(r.position), machine_id: Number(r.machine_id) })) } as never }), 'Floor layout saved', done)
  const copy = useSave(() => api.request('POST', `${path}/copy` as never), "Copied from the line's machines", done)

  const data = layout.data
  if (!data) return layout.isError ? <p role="alert" className="text-danger">Could not load the floor layout.</p> : null

  const rows: Row[] = draft ?? data.stations.map((s) => ({ position: String(s.position), machine_id: String(s.machine_id) }))
  // A placed machine stays selectable even when it is no longer free to place anew.
  const machines: Machine[] = [...data.machines, ...data.stations.filter((s) => !data.machines.some((m) => m.id === s.machine_id)).map((s) => ({ ...s, id: s.machine_id }))]
  const label = (m: Machine) => `${m.code}${m.tag_number ? ` (${m.tag_number})` : ''} - ${m.machine_type}`
  const set = (i: number, patch: Partial<Row>) => setDraft(rows.map((r, n) => (n === i ? { ...r, ...patch } : r)))
  const nextPosition = () => {
    let p = 1
    while (rows.some((r) => Number(r.position) === p)) p++

    return String(p)
  }

  return (
    <form
      className="mt-2 space-y-2 rounded border border-line p-3"
      noValidate
      onSubmit={(e) => {
        e.preventDefault()
        save.mutate(rows)
      }}
    >
      <h3 className="font-semibold">{`Floor layout of ${lineCode}: ${rows.length} machines, positions 1 to ${data.capacity}`}</h3>
      {rows.length === 0 ? (
        <p className="text-ink-muted">No machine is placed yet.</p>
      ) : (
        <table className="w-full">
          <thead>
            <tr>
              {['Position', 'Machine', ''].map((h, i) => (
                <th key={i} className={th}>
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((r, i) => (
              <tr key={i} className="border-t border-line">
                <td className={td}>
                  {editable ? <input className="field w-20" inputMode="numeric" aria-label={`Position of row ${i + 1}`} value={r.position} onChange={(e) => set(i, { position: e.target.value.replace(/\D/g, '') })} /> : r.position}
                </td>
                <td className={td}>
                  {editable ? (
                    <select className="field" aria-label={`Machine at position ${r.position}`} value={r.machine_id} onChange={(e) => set(i, { machine_id: e.target.value })}>
                      <option value="">Machine</option>
                      {machines.map((m) => (
                        <option key={m.id} value={m.id} disabled={rows.some((o, n) => n !== i && o.machine_id === String(m.id))}>
                          {label(m)}
                        </option>
                      ))}
                    </select>
                  ) : (
                    machines.filter((m) => String(m.id) === r.machine_id).map(label)
                  )}
                </td>
                <td className={`${td} text-right`}>{editable && <IconButton variant="row-danger" icon="x" label={`Empty position ${r.position}`} onClick={() => setDraft(rows.filter((_, n) => n !== i))} />}</td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
      {editable && (
        <div className="flex flex-wrap gap-2">
          <IconButton showText icon="plus" label="Add a machine" disabled={rows.length >= data.capacity} onClick={() => setDraft([...rows, { position: nextPosition(), machine_id: '' }])} />
          <IconButton showText icon="layers" label="Copy the line's machines again" disabled={copy.isPending} onClick={() => copy.mutate(undefined)} />
          <IconButton showText type="submit" variant="primary" icon="save" label="Save layout" disabled={draft === null || save.isPending || rows.some((r) => !r.position || !r.machine_id)} />
        </div>
      )}
    </form>
  )
}
