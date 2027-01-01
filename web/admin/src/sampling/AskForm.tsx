import { useState } from 'react'
import { Modal } from '../components/ConfirmDialog'
import { IconButton } from '../components/IconButton'
import { today } from '../merch/data'

export interface Ask {
  name: string
  label: string
  type?: 'text' | 'date' | 'checkbox'
  options?: { value: string | number; label: string }[]
  initial?: string
  optional?: boolean
}

export interface Question {
  title: string
  fields: Ask[]
  send: (values: Record<string, string | null>) => Promise<boolean>
}

/** One small form in a dialog, three fields to a line: every action on the sampling page asks through this. */
export function AskForm({ question, onClose }: { question: Question; onClose: () => void }) {
  const [values, setValues] = useState<Record<string, string>>(() => Object.fromEntries(question.fields.map((f) => [f.name, f.initial ?? (f.type === 'date' ? today() : '')])))
  const [busy, setBusy] = useState(false)

  async function submit() {
    setBusy(true)
    const sent = Object.fromEntries(question.fields.map((f) => [f.name, values[f.name] === '' ? null : values[f.name]!]))
    if (await question.send(sent)) onClose()
    else setBusy(false)
  }

  return (
    <Modal open title={question.title} onClose={onClose}>
      <form
        className="space-y-3"
        noValidate
        onSubmit={(e) => {
          e.preventDefault()
          void submit()
        }}
      >
        <div className="grid items-end gap-3 sm:grid-cols-3">
          {question.fields.map((f) => (
            <label key={f.name} className="block">
              <span className="block text-sm text-ink-muted">
                {f.label}
                {f.optional ? ' (optional)' : ''}
              </span>
              {f.options ? (
                <select className="field w-full" aria-label={f.label} value={values[f.name]} onChange={(e) => setValues((v) => ({ ...v, [f.name]: e.target.value }))}>
                  <option value="">-</option>
                  {f.options.map((o) => (
                    <option key={o.value} value={o.value}>
                      {o.label}
                    </option>
                  ))}
                </select>
              ) : f.type === 'checkbox' ? (
                <input type="checkbox" className="size-4" aria-label={f.label} checked={values[f.name] === '1'} onChange={(e) => setValues((v) => ({ ...v, [f.name]: e.target.checked ? '1' : '0' }))} />
              ) : (
                <input className="field w-full" type={f.type ?? 'text'} aria-label={f.label} value={values[f.name]} onChange={(e) => setValues((v) => ({ ...v, [f.name]: e.target.value }))} />
              )}
            </label>
          ))}
        </div>
        <div className="flex justify-end">
          <IconButton showText type="submit" variant="primary" icon="save" label="Save" disabled={busy} />
        </div>
      </form>
    </Modal>
  )
}
