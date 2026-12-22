import { useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { api } from '../api'

interface Entry {
  name: string
  label: string | null
  roles: string[]
}

/** Read-only catalogue: every permission, what it allows and which roles hold it. Roles are edited at Roles. */
export function PermissionsPage() {
  const catalogue = useQuery({
    queryKey: ['crud', 'permissions-catalogue'],
    queryFn: async () => ((await api.request('GET', '/v1/permissions/catalogue')) as { groups: Record<string, Entry[]> }).groups,
  })
  const groups = Object.entries(catalogue.data ?? {})

  return (
    <section className="space-y-6">
      <header>
        <h1 className="text-2xl font-semibold">Permissions</h1>
        <p className="text-ink-muted">
          What each permission allows and which roles hold it. The superadmin has every permission. To change what a role can do, edit it under <Link className="underline" to="/roles">Roles</Link>.
        </p>
      </header>

      {catalogue.isLoading ? <p className="text-ink-muted">Loading...</p> : null}

      {groups.map(([module, entries]) => (
        <div key={module} className="card overflow-x-auto">
          <h2 className="border-b border-line px-3 py-2 font-semibold">{module.replace(/_/g, ' ')}</h2>
          <table className="w-full text-left">
            <thead className="border-b border-line bg-surface-muted text-sm text-ink-muted">
              <tr>
                <th scope="col" className="px-3 py-2">Permission</th>
                <th scope="col" className="px-3 py-2">Allows</th>
                <th scope="col" className="px-3 py-2">Roles</th>
              </tr>
            </thead>
            <tbody>
              {entries.map((entry) => (
                <tr key={entry.name} className="border-b border-line last:border-0">
                  <td className="px-3 py-2 font-mono text-sm">{entry.name}</td>
                  <td className="px-3 py-2">{entry.label ?? ''}</td>
                  <td className="px-3 py-2">{entry.roles.length > 0 ? entry.roles.join(', ') : <span className="text-ink-muted">No role</span>}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      ))}
    </section>
  )
}
