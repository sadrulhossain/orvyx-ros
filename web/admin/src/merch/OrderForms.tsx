import { useState, type FormEvent } from 'react'
import { IconButton } from '../components/IconButton'
import { PACKING_METHODS, useOptions } from './data'

/** Runs a write on the order; resolves to whether it worked. */
type Save = (method: 'PUT' | 'DELETE', path: string, body: Record<string, unknown> | undefined, done: string) => Promise<boolean>

export interface PackingRule {
  method: string
  pieces_per_carton: number
  size_ratio: { size_id: number; quantity: number }[]
  instructions: string | null
}

export interface Approval {
  approval_date: string | null
  approval_reference: string | null
  approved_by: string | null
}

/** A whole number, or the text as typed so the API refuses it. */
const whole = (text: string) => (/^\d+$/.test(text.trim()) ? Number(text) : text.trim())

/** The filled boxes of a per-size row, as the API's list. */
export const bySize = <K extends string>(values: Record<number, string>, field: K) =>
  Object.entries(values)
    .filter(([, v]) => v.trim() !== '' && v.trim() !== '0')
    .map(([size, v]) => ({ size_id: Number(size), [field]: whole(v) }))

function SizeBoxes({ label, values, set }: { label: string; values: Record<number, string>; set: (values: Record<number, string>) => void }) {
  const sizes = useOptions('sizes')

  return (
    <fieldset>
      <legend className="text-sm text-ink-muted">{label}</legend>
      <div className="flex flex-wrap gap-2">
        {sizes.map((s) => (
          <label key={s.id} className="block text-center text-sm">
            {s.label}
            <input className="field mt-1 !w-16 text-right" inputMode="numeric" value={values[s.id] ?? ''} onChange={(e) => set({ ...values, [s.id]: e.target.value })} />
          </label>
        ))}
      </div>
    </fieldset>
  )
}

/** Fills the breakdown from a total, its colours and how one batch is made up by size. */
export function SplitForm({ ratio, save }: { ratio: Record<string, number>; save: Save }) {
  const colours = useOptions('colours')
  const [quantity, setQuantity] = useState('')
  const [chosen, setChosen] = useState<number[]>([])
  const [pieces, setPieces] = useState<Record<number, string>>(() => Object.fromEntries(Object.entries(ratio).map(([size, n]) => [size, String(n)])))

  function submit(event: FormEvent) {
    event.preventDefault()
    void save('PUT', '/split', { quantity: whole(quantity), colours: chosen.map((colour_id) => ({ colour_id })), size_ratio: bySize(pieces, 'pieces') }, 'Quantities split')
  }

  return (
    <details>
      <summary className="cursor-pointer font-semibold">Split a total by colour and size</summary>
      <form className="card mt-2 space-y-3 p-4" aria-label="Split the quantity" onSubmit={submit}>
        <label className="block text-sm text-ink-muted">
          Total pieces
          <input className="field mt-1 !w-32 text-right" inputMode="numeric" required value={quantity} onChange={(e) => setQuantity(e.target.value)} />
        </label>
        <fieldset>
          <legend className="text-sm text-ink-muted">Colours, in equal shares</legend>
          <div className="flex flex-wrap gap-3">
            {colours.map((c) => (
              <label key={c.id} className="flex items-center gap-1">
                <input type="checkbox" checked={chosen.includes(c.id)} onChange={(e) => setChosen(e.target.checked ? [...chosen, c.id] : chosen.filter((id) => id !== c.id))} />
                {c.label}
              </label>
            ))}
          </div>
        </fieldset>
        <SizeBoxes label="Pieces of each size in one batch of 12" values={pieces} set={setPieces} />
        <div className="flex justify-end">
          <IconButton type="submit" showText variant="secondary" icon="layers" label="Replace the breakdown" />
        </div>
      </form>
    </details>
  )
}

export function PackingForm({ rule, canEdit, save }: { rule: PackingRule | null; canEdit: boolean; save: Save }) {
  const [method, setMethod] = useState(rule?.method ?? 'solid')
  const [perCarton, setPerCarton] = useState(String(rule?.pieces_per_carton ?? ''))
  const [instructions, setInstructions] = useState(rule?.instructions ?? '')
  const [ratio, setRatio] = useState<Record<number, string>>(() => Object.fromEntries((rule?.size_ratio ?? []).map((r) => [r.size_id, String(r.quantity)])))
  const byRatio = method === 'size_ratio' || method === 'assorted'

  function submit(event: FormEvent) {
    event.preventDefault()
    void save('PUT', '/packing', { method, pieces_per_carton: whole(perCarton), instructions: instructions || null, ...(byRatio ? { size_ratio: bySize(ratio, 'quantity') } : {}) }, 'Packing saved')
  }

  return (
    <form className="card space-y-3 p-4" aria-label="Packing" onSubmit={submit}>
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="block text-sm text-ink-muted">
          Method
          <select className="field mt-1" disabled={!canEdit} value={method} onChange={(e) => setMethod(e.target.value)}>
            {PACKING_METHODS.map((m) => (
              <option key={m.value} value={m.value}>
                {m.label}
              </option>
            ))}
          </select>
        </label>
        <label className="block text-sm text-ink-muted">
          Pieces per carton
          <input className="field mt-1 text-right" inputMode="numeric" required disabled={!canEdit} value={perCarton} onChange={(e) => setPerCarton(e.target.value)} />
        </label>
      </div>
      {byRatio && canEdit && <SizeBoxes label="Sizes in one ratio set" values={ratio} set={setRatio} />}
      <label className="block text-sm text-ink-muted">
        Instructions
        <textarea className="field mt-1" disabled={!canEdit} value={instructions} onChange={(e) => setInstructions(e.target.value)} />
      </label>
      {canEdit && (
        <div className="flex justify-end">
          <IconButton type="submit" showText variant="primary" icon="save" label="Save packing" />
        </div>
      )}
    </form>
  )
}

export function ApprovalForm({ approval, canEdit, save }: { approval: Approval; canEdit: boolean; save: Save }) {
  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault()
    void save('PUT', '/approval', Object.fromEntries(new FormData(event.currentTarget)), 'Approval recorded')
  }

  return (
    <form key={JSON.stringify([approval.approval_date, approval.approval_reference, approval.approved_by])} className="card flex flex-wrap items-end gap-3 p-4" aria-label="Buyer approval" onSubmit={submit}>
      <label className="block text-sm text-ink-muted">
        Approved on
        <input type="date" name="approval_date" className="field mt-1" required disabled={!canEdit} defaultValue={approval.approval_date ?? ''} />
      </label>
      <label className="block text-sm text-ink-muted">
        Reference
        <input name="approval_reference" className="field mt-1" required disabled={!canEdit} defaultValue={approval.approval_reference ?? ''} />
      </label>
      <label className="block text-sm text-ink-muted">
        Approved by, on the buyer's side
        <input name="approved_by" className="field mt-1" required disabled={!canEdit} defaultValue={approval.approved_by ?? ''} />
      </label>
      {canEdit && <IconButton type="submit" showText variant="primary" icon="check" label="Save approval" />}
      {canEdit && approval.approval_date && <IconButton showText variant="secondary" icon="x" label="Withdraw approval" onClick={() => void save('DELETE', '/approval', undefined, 'Approval withdrawn')} />}
    </form>
  )
}
