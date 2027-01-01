import { Link } from 'react-router'
import type { CrudConfig, CrudField } from '../components/CrudPage'
import { compositionText, GARMENT_TYPES, ORDER_CURRENCIES, ORDER_STATUSES, parseComposition, statusLabel, today, type Option } from './data'

const optionsFrom = (resource: string) => ({ endpoint: `/v1/${resource}/options`, map: (o: Option) => ({ value: o.id, label: o.label }) })
const pick = (name: string, label: string, resource: string, required = true): CrudField => ({ name, label, type: 'select', required, optionsFrom: optionsFrom(resource) })
const open = (path: string, text: unknown) => (
  <Link className="text-link underline" to={path}>
    {String(text)}
  </Link>
)

/** The order's header fields, used by the list's create/edit form. */
export const orderFields: CrudField[] = [
  { name: 'number', label: 'Order number', required: true },
  pick('buyer_id', 'Buyer', 'buyers'),
  { ...pick('style_id', 'Style', 'styles'), hint: "The style's bill of materials is copied into the order." },
  { name: 'buyer_po', label: "Buyer's purchase order" },
  { name: 'order_date', label: 'Order date', type: 'date', required: true, initial: today() },
  { name: 'delivery_date', label: 'Delivery date', type: 'date', required: true },
  { name: 'currency', label: 'Currency', type: 'select', required: true, initial: 'BDT', options: ORDER_CURRENCIES },
  { name: 'exchange_rate', label: 'BDT per unit of the currency', required: true, initial: '1' },
  { name: 'certification_ids', label: 'Certifications needed', type: 'checkgroup', optionsFrom: optionsFrom('certifications') },
  { name: 'notes', label: 'Notes', type: 'textarea' },
]

export const merchandising: CrudConfig[] = [
  {
    key: 'orders',
    path: '/orders',
    title: 'Orders',
    noun: 'Order',
    endpoint: '/v1/orders',
    search: true,
    filters: [
      { name: 'status', label: 'Status', options: ORDER_STATUSES },
      { name: 'buyer_id', label: 'Buyer', optionsEndpoint: '/v1/buyers/options' },
    ],
    rowLabel: (r) => String(r.number),
    rowCanEdit: (r) => Array.isArray(r.next_statuses) && r.next_statuses.length > 0,
    rowCanDelete: (r) => r.status === 'draft' || r.status === 'cancelled',
    columns: [
      { key: 'number', header: 'Order', sortable: true, render: (r) => open(`/orders/${r.id}`, r.number) },
      { key: 'buyer', header: 'Buyer' },
      { key: 'style', header: 'Style' },
      { key: 'total_quantity', header: 'Pieces' },
      { key: 'order_date', header: 'Ordered', sortable: true },
      { key: 'delivery_date', header: 'Delivery', sortable: true },
      { key: 'status', header: 'Status', render: (r) => statusLabel(r.status) },
    ],
    fields: orderFields,
  },
  {
    key: 'styles',
    path: '/styles',
    title: 'Styles',
    noun: 'Style',
    endpoint: '/v1/styles',
    search: true,
    filters: [{ name: 'buyer_id', label: 'Buyer', optionsEndpoint: '/v1/buyers/options' }],
    rowLabel: (r) => String(r.code),
    columns: [
      { key: 'code', header: 'Style', sortable: true, render: (r) => open(`/styles/${r.id}`, r.code) },
      { key: 'name', header: 'Name', sortable: true },
      { key: 'buyer', header: 'Buyer' },
      { key: 'bom_lines_count', header: 'Materials' },
      { key: 'active', header: 'Active', render: (r) => (r.active ? 'Yes' : 'No') },
    ],
    fields: [
      { name: 'code', label: 'Style code', required: true },
      { name: 'name', label: 'Name', required: true },
      pick('buyer_id', 'Buyer', 'buyers', false),
      { name: 'description', label: 'Description', type: 'textarea' },
      { name: 'active', label: 'Active', type: 'checkbox', initial: true },
      { name: 'garment_type', label: 'Garment type', type: 'select', options: GARMENT_TYPES },
      { name: 'composition_text', label: 'Fabric composition', hint: 'Fibre and percent, adding up to 100: cotton 80, polyester 20' },
      { name: 'fabric_quality', label: 'Fabric quality', hint: 'How the fabric is made, for example: poplin, 40s x 40s yarn, 120 GSM' },
      pick('fabric_certification_id', 'Fabric certification', 'certifications', false),
      pick('preferred_supplier_id', 'Preferred supplier', 'suppliers', false),
      { name: 'label_main', label: 'Main label', row: 'labels', hint: 'Which label and where' },
      { name: 'label_size', label: 'Size label', row: 'labels' },
      { name: 'label_care', label: 'Care label', row: 'labels' },
      { name: 'buttons_front', label: 'Front buttons', type: 'number', clearable: true, row: 'counts' },
      { name: 'buttons_cuff', label: 'Cuff buttons', type: 'number', clearable: true, row: 'counts' },
      { name: 'pocket_count', label: 'Pockets', type: 'number', clearable: true, row: 'counts' },
      { name: 'wash_instruction', label: 'Wash instruction', type: 'textarea' },
    ],
    toForm: (r) => ({ ...r, composition_text: compositionText(r.fabric_composition) }),
    toPayload: ({ composition_text, ...body }) => ({ ...body, fabric_composition: parseComposition(composition_text) }),
  },
]
