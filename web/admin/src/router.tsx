import { QuotationDetailPage } from './floor/pages/QuotationDetail'
import { ShortagesPage } from './floor/pages/Shortages'
import { ProcessTemplatePage, ProcessTemplatesPage } from './floor/pages/ProcessTemplates'
import { LineLoadingPage } from './floor/pages/LineLoading'
import { LineSetupPage } from './floor/pages/LineSetup'
import { CuttingListPage } from './floor/pages/CuttingList'
import { CuttingOrderPage } from './floor/pages/CuttingOrder'
import { FloorPage } from './floor/pages/Floor'
import { HourlyReportPage } from './floor/pages/HourlyReport'
import { QualityPage } from './floor/pages/Quality'
import { OutsourcedPage } from './floor/pages/Outsourced'
import { StationsPage } from './floor/pages/Stations'
import { InspectionsPage } from './floor/pages/Inspections'
import { LineStaffPage } from './floor/pages/LineStaff'
import { PackingListPage } from './floor/pages/PackingList'
import { PackingOrderPage } from './floor/pages/PackingOrder'
import { LivePage } from './floor/pages/Live'
import { PlannerListPage } from './floor/pages/PlannerList'
import { FabricReportPage, ProductionReportPage, QualityReportPage, ReworkReportPage, StationsReportPage } from './floor/pages/FloorReports'
import { OperatorsPage } from './floor/pages/Operators'
import { TicketsPage } from './floor/pages/Tickets'
import { PackingPrintPage } from './floor/pages/PackingPrint'
import { QuotationPrintPage } from './floor/pages/QuotationPrint'
import { WallPage } from './floor/pages/Wall'
import type { ComponentType } from 'react'
import { AgeingPage } from './accounts/AgeingPage'
import { PaymentsPage } from './accounts/configs'
import { NewPaymentPage } from './accounts/NewPaymentPage'
import { PaymentPage } from './accounts/PaymentPage'
import { StatementPage } from './accounts/StatementPage'
import { createBrowserRouter, Navigate } from 'react-router'
import { RequireAuth, RequirePermission } from './auth/guards'
import { CrudFormPage, CrudPage, type CrudConfig } from './components/CrudPage'
import { AppShell } from './layout/AppShell'
import { OrderPage } from './merch/OrderPage'
import { StylePage } from './merch/StylePage'
import { modules } from './modules'
import { AuditLogPage } from './pages/AuditLog'
import { Callback, SignedOut } from './pages/auth'
import { Home } from './pages/Home'
import { NotFound } from './pages/errors'
import { PermissionsPage } from './pages/Permissions'
import { ProfilePage } from './pages/Profile'
import { StockAgePage, StockMovementPage, ValuationPage } from './pages/Reports'
import { CheckInPage } from './purchasing/CheckInPage'
import { DeliveriesPage } from './purchasing/configs'
import { DeliveryPage } from './purchasing/DeliveryPage'
import { LotPage } from './purchasing/LotPage'
import { PurchaseOrderPage } from './purchasing/PurchaseOrderPage'
import { RequisitionPage } from './purchasing/RequisitionPage'
import { SamplingOrderPage } from './sampling/SamplingOrderPage'
import { SamplingPage } from './sampling/SamplingPage'
import { SettingsPage } from './pages/Settings'
import { settings } from './settingsConfig'
import { LedgerPage, StockPage } from './store/configs'
import { BackupsPage } from './pages/Backups'
import { IssuePage } from './store/IssuePage'
import { AvailabilityPage } from './store/AvailabilityPage'
import { IssueRequestPage } from './store/IssueRequestPage'
import { StockCountPage } from './store/StockCountPage'
import { StockCountsPage } from './store/StockCountsPage'

/** Modules that need more than the plain page; everything else renders CrudPage directly. */
const pages: Record<string, ComponentType<{ config: CrudConfig }>> = { deliveries: DeliveriesPage, stock: StockPage, payments: PaymentsPage }

/** Records that are more than a form have their own page. */
const records: [path: string, permission: string, Page: ComponentType][] = [
  ['orders/:id', 'orders.view', OrderPage],
  ['sampling', 'sampling.view', SamplingPage],
  ['sampling/:id', 'sampling.view', SamplingOrderPage],
  ['styles/:id', 'styles.view', StylePage],
  ['requisitions/:id', 'requisitions.view', RequisitionPage],
  ['purchase-orders/:id', 'purchase_orders.view', PurchaseOrderPage],
  ['deliveries/new', 'deliveries.create', CheckInPage],
  ['deliveries/:id', 'deliveries.view', DeliveryPage],
  ['lots/:id', 'lots.view', LotPage],
  ['stock-ledger', 'stock.view', LedgerPage],
  ['issue-requests/:id', 'issue_requests.view', IssueRequestPage],
  ['issues/:id', 'issues.view', IssuePage],
  ['stock-counts', 'stock_counts.view', StockCountsPage],
  ['stock-counts/:id', 'stock_counts.view', StockCountPage],
  ['availability', 'stock.view', AvailabilityPage],
  ['backups', 'backups.manage', BackupsPage],
  ['permissions', 'permissions.view', PermissionsPage],
  ['payments/new', 'payments.create', NewPaymentPage],
  ['payments/:id', 'payments.view', PaymentPage],
  ['ageing', 'payments.reports', AgeingPage],
  ['statements/:direction/:id', 'payments.reports', StatementPage],
  ['reports/stock-movement', 'reports.stock_movement', StockMovementPage],
  ['reports/stock-age', 'reports.stock_age', StockAgePage],
  ['reports/valuation', 'reports.valuation', ValuationPage],
  // The production floor, planning and quotation.
  ['quotations/:id', 'quotations.view', QuotationDetailPage],
  ['shortages', 'material_readiness.view', ShortagesPage],
  ['process-templates', 'process_templates.view', ProcessTemplatesPage],
  ['process-templates/:type', 'process_templates.view', ProcessTemplatePage],
  ['line-loading', 'line_loading.view', LineLoadingPage],
  ['line-setup', 'line_plans.view', LineSetupPage],
  ['cutting', 'cutting.view', CuttingListPage],
  ['cutting/:id', 'cutting.view', CuttingOrderPage],
  ['floor', 'floor_tracking.view', FloorPage],
  ['hourly', 'floor_tracking.view', HourlyReportPage],
  ['quality', 'quality.view', QualityPage],
  ['outsourced', 'outsourced_jobs.view', OutsourcedPage],
  ['stations', 'stations.view', StationsPage],
  ['inspections', 'inspections.view', InspectionsPage],
  ['line-staff', 'line_staff.view', LineStaffPage],
  ['packing', 'cartons.view', PackingListPage],
  ['packing/:id', 'cartons.view', PackingOrderPage],
  ['live', 'analytics.view', LivePage],
  ['planner-list', 'planner_list.view', PlannerListPage],
  ['floor-reports/production', 'floor_reports.production', ProductionReportPage],
  ['floor-reports/quality', 'floor_reports.quality', QualityReportPage],
  ['floor-reports/fabric', 'floor_reports.fabric', FabricReportPage],
  ['floor-reports/stations', 'floor_reports.stations', StationsReportPage],
  ['floor-reports/rework', 'floor_reports.rework', ReworkReportPage],
  ['operators', 'operators.view', OperatorsPage],
]

export const router = createBrowserRouter([
  // Public: the OAuth redirect target, and the post-logout page.
  { path: '/auth/callback', element: <Callback /> },
  { path: '/signed-out', element: <SignedOut /> },

  // Print pages and the wall board: signed in, without the app shell around them.
  {
    path: '/orders/:id/tickets',
    element: (
      <RequireAuth>
        <RequirePermission permission="cutting.view">
          <TicketsPage />
        </RequirePermission>
      </RequireAuth>
    ),
  },
  {
    path: '/packing-lists/:id/print',
    element: (
      <RequireAuth>
        <RequirePermission permission="cartons.view">
          <PackingPrintPage />
        </RequirePermission>
      </RequireAuth>
    ),
  },
  {
    path: '/packing-lists/:id/delivery-note',
    element: (
      <RequireAuth>
        <RequirePermission permission="cartons.view">
          <PackingPrintPage note />
        </RequirePermission>
      </RequireAuth>
    ),
  },
  {
    path: '/quotations/:id/print',
    element: (
      <RequireAuth>
        <RequirePermission permission="quotations.view">
          <QuotationPrintPage />
        </RequirePermission>
      </RequireAuth>
    ),
  },
  {
    path: '/wall',
    element: (
      <RequireAuth>
        <RequirePermission permission="analytics.view">
          <WallPage />
        </RequirePermission>
      </RequireAuth>
    ),
  },

  // Everything else needs a session; each page also needs its permission (403 otherwise).
  {
    element: (
      <RequireAuth>
        <AppShell />
      </RequireAuth>
    ),
    children: [
      {
        index: true,
        element: <Home />,
      },
      ...modules.map((config) => {
        const Page = pages[config.key] ?? CrudPage

        return {
          path: config.path.slice(1),
          element: (
            <RequirePermission permission={`${config.key}.view`}>
              {/* Keyed, so one list never inherits another's rows, search, page or open dialog. */}
              <Page key={config.key} config={config} />
            </RequirePermission>
          ),
        }
      }),
      // Create and edit forms are pages: `<path>/new` and `<path>/:id/edit` (modules with their own pages keep them).
      ...modules
        .filter((config) => !pages[config.key] && config.fields.length > 0 && !records.some(([p]) => p === `${config.path.slice(1)}/new`))
        .flatMap((config) =>
          [
            ['new', 'create'],
            [':id/edit', 'update'],
          ].map(([suffix, action]) => ({
            path: `${config.path.slice(1)}/${suffix}`,
            element: (
              <RequirePermission permission={`${config.key}.${action}`}>
                <CrudFormPage key={`${config.key}-${suffix}`} config={config} />
              </RequirePermission>
            ),
          })),
        ),
      ...records.map(([path, permission, Page]) => ({
        path,
        element: (
          <RequirePermission permission={permission}>
            <Page key={path} />
          </RequirePermission>
        ),
      })),
      {
        path: settings.path.slice(1),
        element: (
          <RequirePermission permission={`${settings.key}.view`}>
            <SettingsPage config={settings} />
          </RequirePermission>
        ),
      },
      {
        path: 'audit-log',
        element: (
          <RequirePermission permission="audit.view">
            <AuditLogPage />
          </RequirePermission>
        ),
      },
      // Own profile: any signed-in user, no permission.
      { path: 'profile', element: <ProfilePage /> },
      // The old single report pages: send bookmarks to the first report of each kind.
      { path: 'reports', element: <Navigate to="/reports/stock-movement" replace /> },
      { path: 'floor-reports', element: <Navigate to="/floor-reports/production" replace /> },
      { path: '*', element: <NotFound /> },
    ],
  },
])
