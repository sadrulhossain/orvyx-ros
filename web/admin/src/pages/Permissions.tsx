import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api'
import { loadUser } from '../auth/oauth'
import { useAuth } from '../auth/store'
import { IconButton } from '../components/IconButton'
import { toast } from '../components/Toast'

interface Entry {
  name: string
  label: string | null
  roles: string[]
}

interface Catalogue {
  roles: { id: number; name: string }[]
  groups: Record<string, Entry[]>
}

/** Access control per role. With permissions.update the ticks can be changed; only permissions you hold yourself. */
export function PermissionsPage() {
  const can = useAuth((s) => s.can)
  const client = useQueryClient()
  const catalogue = useQuery({
    queryKey: ['crud', 'permissions-catalogue'],
    queryFn: async () => (await api.request('GET', '/v1/permissions/catalogue')) as Catalogue,
  })
  const [roleId, setRoleId] = useState<number | null>(null)
  /** Unsaved ticks; null until something is changed. */
  const [draft, setDraft] = useState<Set<string> | null>(null)
  const [saving, setSaving] = useState(false)

  const roles = catalogue.data?.roles ?? []
  const role = roles.find((r) => r.id === roleId) ?? roles[0]
  const groups = Object.entries(catalogue.data?.groups ?? {})
  const saved = new Set(groups.flatMap(([, entries]) => entries.filter((e) => role && e.roles.includes(role.name)).map((e) => e.name)))
  const ticked = draft ?? saved
  const editable = can('permissions.update')

  function tick(names: string[], on: boolean) {
    const next = new Set(ticked)
    names.forEach((name) => (on ? next.add(name) : next.delete(name)))
    setDraft(next)
  }

  async function save() {
    if (!role) return
    setSaving(true)
    try {
      // What you cannot grant is not sent; the API keeps it on the role as it is.
      await api.request('PUT', `/v1/permissions/roles/${role.id}`, { body: { permissions: [...ticked].filter(can) } })
      await client.invalidateQueries({ queryKey: ['crud'] })
      setDraft(null)
      toast.success('Access saved')
      // Your own menus and buttons follow a change to your role.
      await loadUser()
    } catch (error) {
      toast.error(error instanceof Error ? error.message : 'Could not save')
    } finally {
      setSaving(false)
    }
  }

  return (
    <section className="space-y-6">
      <header>
        <h1 className="text-2xl font-semibold">Permissions</h1>
        <p className="text-ink-muted">
          {editable ? 'Choose a role, tick what it may do and save. You can change only permissions you hold yourself.' : 'What each role may do.'} The superadmin has every permission.
        </p>
      </header>

      {catalogue.isLoading ? <p className="text-ink-muted">Loading...</p> : null}

      {role ? (
        <div className="flex flex-wrap items-end gap-3">
          <label className="block">
            <span className="text-sm text-ink-muted">Role</span>
            <select
              className="field mt-1"
              value={role.id}
              onChange={(e) => {
                setRoleId(Number(e.target.value))
                setDraft(null)
              }}
            >
              {roles.map((r) => (
                <option key={r.id} value={r.id}>
                  {r.name}
                </option>
              ))}
            </select>
          </label>
          {editable ? <IconButton showText variant="primary" icon="check" label="Save access" disabled={!draft || saving} onClick={() => void save()} /> : null}
        </div>
      ) : null}

      {role &&
        groups.map(([module, entries]) => {
          const title = module.replace(/_/g, ' ')
          const mine = entries.map((e) => e.name).filter(can)

          return (
            <div key={module} className="card overflow-x-auto">
              <div className="flex items-center justify-between border-b border-line px-3 py-2">
                <h2 className="font-semibold">{title}</h2>
                {editable && mine.length > 0 ? (
                  <label className="flex items-center gap-2 text-sm">
                    <input type="checkbox" aria-label={`All of ${title}`} checked={mine.every((n) => ticked.has(n))} onChange={(e) => tick(mine, e.target.checked)} />
                    All
                  </label>
                ) : null}
              </div>
              <table className="w-full text-left">
                <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
                  <tr>
                    <th scope="col" className="px-3 py-2">Allowed</th>
                    <th scope="col" className="px-3 py-2">Permission</th>
                    <th scope="col" className="px-3 py-2">Allows</th>
                    <th scope="col" className="px-3 py-2">Roles</th>
                  </tr>
                </thead>
                <tbody>
                  {entries.map((entry) => (
                    <tr key={entry.name} className="border-b border-line last:border-0">
                      <td className="px-3 py-2">
                        <input type="checkbox" aria-label={entry.name} disabled={!editable || !can(entry.name)} checked={ticked.has(entry.name)} onChange={(e) => tick([entry.name], e.target.checked)} />
                      </td>
                      <td className="px-3 py-2 font-mono text-sm">{entry.name}</td>
                      <td className="px-3 py-2">{entry.label ?? ''}</td>
                      <td className="px-3 py-2">{entry.roles.length > 0 ? entry.roles.join(', ') : <span className="text-ink-muted">No role</span>}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )
        })}
    </section>
  )
}
