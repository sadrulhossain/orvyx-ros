import { fetchOptions } from '../lib/options'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useCallback, useState, type ReactNode } from 'react'
import { Link, useLocation, useNavigate, useParams } from 'react-router'
import { ApiError } from '@orvyx/api-client'
import { api } from '../api'
import { showError } from '../merch/data'
import { useAuth } from '../auth/store'
import { blank, fieldErrors, payload } from '../lib/crud'
import { moveId } from '../lib/reorder'
import type { Listing } from '../types'
import { ConfirmDialog, Modal } from './ConfirmDialog'
import { ImagePanel } from './ImagePanel'
import { DataTable, type Column } from './DataTable'
import { FormField, type FieldOption, type FieldType } from './FormField'
import { toast } from './Toast'
import { AttachmentPanel } from './AttachmentPanel'
import { CsvImport } from './CsvImport'
import { LabelSheet, PrintDialog, type Label } from './Print'
import { ListToolbar, type ListFilter } from './ListToolbar'
import { downloadFile } from '../lib/download'
import { IconButton } from './IconButton'
import { GENERAL, GENERAL_OPTION, orderChoice } from '../lib/orderOrGeneral'
import { useStockScope } from '../lib/orderChoice'
import { StockOrderPicker } from './StockOrderPicker'

export type Row = Record<string, unknown> & { id: number }

/** An extra button on each row (suspend, sign out...). Shown when the user holds `permission` and `show` allows the row. */
export interface RowAction {
  label: string
  icon: string
  permission: string
  show?: (row: Row) => boolean
  /** Asked before running; omit to run at once. */
  confirm?: (row: Row) => string
  /** Asks for a reason first (a rejection needs one); the action is not run without it. */
  reason?: (row: Row) => string
  run: (row: Row, reason?: string) => Promise<unknown>
  done?: string
}

export interface CrudField {
  name: string
  label: string
  type?: FieldType
  required?: boolean
  hint?: string
  options?: FieldOption[]
  /** Options fetched from the API instead (roles for a user, permissions for a role); `map` turns one item of `data` into an option. */
  optionsFrom?: { endpoint: string; /** One list inside `data`, for catalog answers. */ pluck?: string; map: (item: never) => FieldOption; /** Keeps only some of the fetched items. */ filter?: (item: never) => boolean }
  /** Field is shown (and sent) only when this returns true; `row` is null on create. */
  when?: (values: Record<string, unknown>, row: Row | null) => boolean
  /** A number field that may be emptied: a blank value is sent as null instead of being left out. */
  clearable?: boolean
  /** An order field that must be answered: an order, or General stock (sent as `general: true`, no order). */
  orGeneral?: boolean
  /** Starting value on create. */
  initial?: unknown
  /** Fields next to each other with the same row name are shown three to a line. */
  row?: string
}

/**
 * Everything a module needs to get a list + create/edit/delete screen. Add an object to modules.ts; no new page code.
 * Permissions are `${key}.view|create|update|delete`; buttons the user may not use are not rendered.
 */
export interface CrudConfig {
  key: string
  path: string
  title: string
  /** Collection endpoint, e.g. `/v1/faqs`; rows live at `${endpoint}/${id}`. */
  endpoint: string
  columns: Column<Row>[]
  fields: CrudField[]
  /** Singular noun for dialogs: "FAQ". */
  noun: string
  /** Text identifying a row in the delete confirmation. */
  rowLabel?: (row: Row) => string
  /** Seeded, edit-only modules (sections) turn these off. */
  canCreate?: boolean
  canDelete?: boolean
  /** Per-row refinements of the permission checks (a superadmin row is not editable, a seeded menu row not deletable). */
  rowCanEdit?: (row: Row) => boolean
  rowCanDelete?: (row: Row) => boolean
  rowActions?: RowAction[]
  /**
   * Rows become draggable. Dropping sends the new order of the rows sharing `group` (all rows when omitted) as
   * `PUT endpoint {ids}`. Needs `${key}.update`.
   */
  /** The rows have an image at `${endpoint}/${id}/image` (POST to replace, DELETE to remove); shown in the edit form. */
  image?: boolean
  reorder?: { endpoint: string; group?: (row: Row) => unknown }
  /** Nothing is listed until an order or General stock is chosen; the API gets it as `?order=`. */
  byOrder?: boolean
  /** The API accepts `?search=` on this list. */
  search?: boolean
  filters?: ListFilter[]
  /** `export`: GET `${endpoint}/export`. `import`: the columns of POST `${endpoint}/import` (needs `importPermission`, else `${key}.create`). */
  csv?: { export?: boolean; import?: string[]; importPermission?: string }
  /** Key in the API's config/attachments.php: the edit form lists and uploads the record's files. */
  attachments?: string
  /** Where the form's values differ from the API's (money is typed as an amount, stored in money units). */
  toForm?: (row: Row) => Record<string, unknown>
  toPayload?: (body: Record<string, unknown>) => Record<string, unknown>
  /** QR labels for the rows on screen. */
  labels?: (row: Row) => Label
}

export function CrudPage({ config }: { config: CrudConfig }) {
  const queryClient = useQueryClient()
  const can = useAuth((s) => s.can)
  const [page, setPage] = useState(1)
  const [query, setQuery] = useState<Record<string, string>>({})
  const [importing, setImporting] = useState(false)
  const [labelling, setLabelling] = useState(false)
  // A new search, filter or sort starts again at the first page.
  const setParam = useCallback((name: string, value: string) => {
    setQuery((q) => ({ ...q, [name]: value }))
    setPage(1)
  }, [])
  const go = useNavigate()
  const [deleting, setDeleting] = useState<Row | null>(null)
  const [acting, setActing] = useState<{ action: RowAction; row: Row } | null>(null)

  const canCreate = config.canCreate !== false && can(`${config.key}.create`)
  const canUpdate = can(`${config.key}.update`)
  const canDelete = config.canDelete !== false && can(`${config.key}.delete`)

  const scope = useStockScope()
  const order = config.byOrder ? scope : ''
  const waiting = config.byOrder === true && order === ''
  // Another order starts at the first page.
  const [shownOrder, setShownOrder] = useState(order)
  if (shownOrder !== order) {
    setShownOrder(order)
    setPage(1)
  }
  const listKey = ['crud', config.endpoint, page, query, order]
  const params = Object.fromEntries(Object.entries({ ...query, order }).filter(([, v]) => v !== ''))
  const list = useQuery({
    queryKey: listKey,
    enabled: !waiting,
    // The last page stays up while the next loads, but never another order's rows.
    placeholderData: (previous, last) => (last?.queryKey[4] === order ? keepPreviousData(previous) : undefined),
    queryFn: async () => (await api.request('GET', config.endpoint, { query: { page, ...params } })) as Listing<Row>,
  })

  const move = useMutation({
    mutationFn: (ids: number[]) => api.request('PUT', config.reorder!.endpoint, { body: { ids } }),
    onSuccess: () => void refresh(),
    onError: () => toast.error('Could not save the new order'),
  })

  const onDropRow = (from: Row, to: Row) => {
    const group = config.reorder?.group
    if (group && group(from) !== group(to)) return

    const siblings = group ? rows.filter((r) => group(r) === group(from)) : rows
    const ids = siblings.map((r) => r.id)
    const next = moveId(ids, from.id, to.id)
    if (next !== ids) move.mutate(next)
  }

  const rows = list.data?.data ?? []
  // Menu, role and user edits can change the signed-in user's sidebar, so it reloads after every write.
  const refresh = () => Promise.all([queryClient.invalidateQueries({ queryKey: ['crud', config.endpoint] }), queryClient.invalidateQueries({ queryKey: ['menus'] }), queryClient.invalidateQueries({ queryKey: ['options'] })])

  const remove = useMutation({
    mutationFn: (row: Row) => api.request('DELETE', `${config.endpoint}/${row.id}`),
    onSuccess: () => {
      toast.success(`${config.noun} deleted`)
      setDeleting(null)
      void refresh()
    },
    onError: (error) => toast.error(error instanceof ApiError && error.status === 409 ? error.message : `Could not delete the ${config.noun.toLowerCase()}`),
  })

  const act = useMutation({
    mutationFn: ({ action, row, reason }: { action: RowAction; row: Row; reason?: string }) => action.run(row, reason),
    onSuccess: (_, { action }) => {
      toast.success(action.done ?? `${action.label} done`)
      setActing(null)
      void refresh()
    },
    onError: (error, { action }) => {
      setActing(null)
      toast.error(error instanceof ApiError && error.status === 403 ? "You are not allowed to do that" : `Could not ${action.label.toLowerCase()}`)
    },
  })
  const runAction = (action: RowAction, row: Row) => {
    if (action.reason) {
      const reason = window.prompt(action.reason(row))?.trim()

      if (reason) act.mutate({ action, row, reason })

      return
    }

    if (action.confirm) setActing({ action, row })
    else act.mutate({ action, row })
  }
  const visibleActions = (row: Row) => (config.rowActions ?? []).filter((a) => can(a.permission) && (a.show?.(row) ?? true))

  const meta = list.data?.meta
  const actions = (row: Row): ReactNode => (
    <span className="inline-flex gap-2">
      {visibleActions(row).map((a) => (
        <IconButton key={a.label} variant="row" icon={a.icon} label={a.label} onClick={() => runAction(a, row)} />
      ))}
      {canUpdate && (config.rowCanEdit?.(row) ?? true) && (
        <IconButton variant="row" icon="pencil" label="Edit" onClick={() => go(`${config.path}/${row.id}/edit`, { state: { row } })} />
      )}
      {canDelete && (config.rowCanDelete?.(row) ?? true) && (
        <IconButton variant="row-danger" icon="trash" label="Delete" onClick={() => setDeleting(row)} />
      )}
    </span>
  )

  return (
    <section className="space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">{config.title}</h1>
        {canCreate && (
          <IconButton showText variant="primary" icon="plus" label={`New ${config.noun.toLowerCase()}`} onClick={() => go(`${config.path}/new`)} />
        )}
      </header>

      {config.byOrder && <StockOrderPicker />}

      {waiting ? (
        <p className="text-ink-muted">Choose an order or General stock to see it.</p>
      ) : (
      <>
      <ListToolbar
        search={config.search ?? false}
        filters={config.filters}
        values={query}
        onChange={setParam}
        onExport={config.csv?.export ? () => void downloadFile(`${config.endpoint}/export`, `${config.key}.csv`, params).catch(() => toast.error('Export failed')) : undefined}
        onImport={config.csv?.import && (config.csv.importPermission ? can(config.csv.importPermission) : canCreate) ? () => setImporting(true) : undefined}
        onLabels={config.labels && rows.length > 0 ? () => setLabelling(true) : undefined}
      />

      {list.isError ? (
        <p role="alert" className="text-danger">
          Could not load {config.title.toLowerCase()}.
        </p>
      ) : (
        <DataTable
          columns={config.columns}
          rows={rows}
          rowKey={(r) => r.id}
          loading={list.isPending}
          actions={canUpdate || canDelete || (config.rowActions?.length ?? 0) > 0 ? actions : undefined}
          onDropRow={config.reorder && canUpdate ? onDropRow : undefined}
          sort={query.sort}
          onSort={(sort) => setParam('sort', sort)}
        />
      )}

      {meta && meta.last_page > 1 && (
        <nav className="flex items-center justify-end gap-3" aria-label="Pagination">
          <IconButton variant="secondary" icon="chevron-left" label="Previous" disabled={page <= 1} onClick={() => setPage(page - 1)} />
          <span className="text-ink-muted">
            {meta.current_page} / {meta.last_page}
          </span>
          <IconButton variant="secondary" icon="chevron-right" label="Next" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)} />
        </nav>
      )}

      </>
      )}

      {config.csv?.import && (
        <Modal open={importing} title="Import CSV" onClose={() => setImporting(false)}>
          <CsvImport
            endpoint={`${config.endpoint}/import`}
            columns={config.csv.import}
            onDone={() => {
              setImporting(false)
              void refresh()
            }}
          />
        </Modal>
      )}

      {config.labels && labelling && (
        <PrintDialog open title="Labels" onClose={() => setLabelling(false)}>
          <LabelSheet labels={rows.map(config.labels)} />
        </PrintDialog>
      )}

      <ConfirmDialog
        open={acting !== null}
        title={acting?.action.label ?? ""}
        message={acting ? (acting.action.confirm?.(acting.row) ?? "") : ""}
        confirmLabel={acting?.action.label ?? "Confirm"}
        busy={act.isPending}
        onConfirm={() => acting && act.mutate(acting)}
        onCancel={() => setActing(null)}
      />

      <ConfirmDialog
        open={deleting !== null}
        title={`Delete ${config.noun.toLowerCase()}`}
        message={`Delete ${deleting && config.rowLabel ? `"${config.rowLabel(deleting)}"` : `this ${config.noun.toLowerCase()}`}? This cannot be undone.`}
        confirmLabel="Delete"
        danger
        busy={remove.isPending}
        onConfirm={() => deleting && remove.mutate(deleting)}
        onCancel={() => setDeleting(null)}
      />
    </section>
  )
}

/** Neighbouring fields of one row name together; every other field on its own. */
function inRows(fields: CrudField[]): CrudField[][] {
  const groups: CrudField[][] = []
  for (const f of fields) {
    const last = groups[groups.length - 1]
    if (f.row && last?.[0]!.row === f.row) last.push(f)
    else groups.push([f])
  }

  return groups
}

export function CrudForm({ config, row, onDone, onCancel }: { config: CrudConfig; row: Row | null; onDone: () => void; onCancel: () => void }) {
  const queryClient = useQueryClient()
  const [values, setValues] = useState<Record<string, unknown>>(() => {
    const start: Record<string, unknown> = { ...blank(config.fields), ...(row ? (config.toForm?.(row) ?? row) : {}) }
    for (const f of config.fields) if (f.orGeneral && row && row[f.name] === null) start[f.name] = GENERAL
    return start
  })
  const [errors, setErrors] = useState<Record<string, string>>({})
  const set = (name: string, value: unknown) => setValues((v) => ({ ...v, [name]: value }))
  const visible = config.fields.filter((f) => !f.when || f.when(values, row))

  const body = () => {
    const sent: Record<string, unknown> = payload(visible, values)
    for (const f of visible) if (f.orGeneral) Object.assign(sent, orderChoice(f.name, values[f.name]))
    return (config.toPayload ?? ((b: Record<string, unknown>) => b))(sent)
  }
  const save = useMutation({
    mutationFn: () =>
      row
        ? api.request('PATCH', `${config.endpoint}/${row.id}`, { body: body() })
        : api.request('POST', config.endpoint, { body: body() }),
    onSuccess: () => {
      toast.success(`${config.noun} saved`)
      onDone()
    },
    onError: (error) => {
      const found = fieldErrors(error)
      setErrors(found)
      // A refusal that belongs to no field on this form (such as a missing store PIN) is shown as it is.
      if (config.fields?.some((f) => found[f.name])) toast.error('Please fix the highlighted fields')
      else showError(error, `Could not save the ${config.noun.toLowerCase()}`)
    },
  })

  return (
    <form
      className="space-y-3"
      noValidate
      onSubmit={(e) => {
        e.preventDefault()
        setErrors({})
        save.mutate()
      }}
    >
      {inRows(visible).map((group) => {
        const inputs = group.map((f) => <OptionsField key={f.name} field={f} value={values[f.name]} error={errors[f.name]} onChange={(v) => set(f.name, v)} />)

        return group[0]!.row ? (
          <div key={group[0]!.name} className="grid items-start gap-3 sm:grid-cols-3">
            {inputs}
          </div>
        ) : (
          inputs
        )
      })}
      {config.image &&
        (row ? (
          <ImagePanel endpoint={`${config.endpoint}/${row.id}/image`} image={row.image as { url: string } | null | undefined} onChange={() => void queryClient.invalidateQueries({ queryKey: ['crud', config.endpoint] })} />
        ) : (
          <p className="text-sm text-ink-muted">Save first, then add an image.</p>
        ))}
      {config.attachments && row && <AttachmentPanel type={config.attachments} id={row.id} canEdit />}
      <div className="flex justify-end gap-2 pt-2">
        <IconButton showText variant="secondary" icon="x" label="Cancel" onClick={onCancel} />
        <IconButton showText type="submit" variant="primary" icon="save" label="Save" disabled={save.isPending} />
      </div>
    </form>
  )
}

/** A plain field whose options may come from the API. */
function OptionsField({ field, value, error, onChange }: { field: CrudField; value: unknown; error?: string; onChange: (value: unknown) => void }) {
  const remote = field.optionsFrom
  const options = useQuery({
    queryKey: ['options', remote?.endpoint, remote?.pluck, 'field'],
    enabled: remote !== undefined,
    staleTime: 60_000,
    queryFn: async () => (await fetchOptions(remote!.endpoint, remote!.pluck)).filter(remote!.filter ?? (() => true)).map(remote!.map),
  })

  return (
    <FormField
      label={field.label}
      name={field.name}
      type={field.type}
      required={field.required}
      hint={field.hint}
      options={field.orGeneral ? [GENERAL_OPTION, ...(options.data ?? [])] : remote ? options.data : field.options}
      value={value}
      error={error}
      onChange={onChange}
    />
  )
}

/**
 * The create and edit form as a page of its own: `${path}/new` and `${path}/:id/edit`. The row comes from the list
 * (router state) or, after a reload, from `GET ${endpoint}/:id`. `state.from` says where to return to.
 */
export function CrudFormPage({ config }: { config: CrudConfig }) {
  const queryClient = useQueryClient()
  const go = useNavigate()
  const location = useLocation()
  const { id } = useParams()
  const can = useAuth((s) => s.can)
  const back = (location.state as { from?: string } | null)?.from ?? config.path
  const fromList = (location.state as { row?: Row } | null)?.row
  const creating = id === undefined

  const loaded = useQuery({
    queryKey: ['crud', config.endpoint, 'one', id],
    enabled: !creating && !fromList,
    queryFn: async () => ((await api.request('GET', `${config.endpoint}/${id}`)) as { data: Row }).data,
  })
  const row = fromList ?? loaded.data ?? null

  const finish = () => {
    // Broad on purpose: a saved record can appear in lists, detail pages, menus and option lists.
    void queryClient.invalidateQueries()
    go(back)
  }

  const allowed = can(`${config.key}.${creating ? 'create' : 'update'}`)
  const title = creating ? `New ${config.noun.toLowerCase()}` : `Edit ${config.noun.toLowerCase()}`

  return (
    <section className="max-w-3xl space-y-4">
      <header className="flex flex-wrap items-center justify-between gap-2">
        <h1 className="text-2xl font-semibold">{title}</h1>
        <Link to={back} className="btn btn-secondary">
          Back to {config.title.toLowerCase()}
        </Link>
      </header>
      {!allowed ? (
        <p role="alert" className="text-danger">You are not allowed to do that.</p>
      ) : !creating && !row ? (
        loaded.isError ? (
          <p role="alert" className="text-danger">Could not load the {config.noun.toLowerCase()}.</p>
        ) : (
          <p className="text-ink-muted">Loading...</p>
        )
      ) : (
        <div className="card p-4">
          <CrudForm key={row?.id ?? 'new'} config={config} row={creating ? null : row} onDone={finish} onCancel={() => go(back)} />
        </div>
      )}
    </section>
  )
}
