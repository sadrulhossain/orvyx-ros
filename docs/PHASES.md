# Phases

Tick a phase only when it is finished and committed. Each phase has its own branch, merged manually into `main` before the next one starts (see CLAUDE.md). Design: PLAN.md.

| Done | # | Phase | Days | Branch |
|------|---|-------|------|--------|
| [x] | RI0 | Project base, trim, config catalogs, default roles | 2 | `feature/phase-ri0-fork-rename-trim-config-catalogs` |
| [x] | RI0b | Shared services: attachments, CSV, notifications, table filters, activity feed, charts, printing | 5 | `feature/phase-ri0b-platform-services` |
| [x] | RI1 | Master data and CSV import | 3.5 | `feature/phase-ri1-master-data-csv-import` |
| [x] | RI2 | Orders, styles, bills of materials, order plan, batches | 5 | `feature/phase-ri2-orders-styles-order-plan` |
| [x] | RI3 | Purchasing and receiving | 6 | `feature/phase-ri3-purchasing-receiving` |
| [x] | RI4 | Stock ledger, store, issues, finished goods and scrap, opening stock CSV | 7 | `feature/phase-ri4-stock-ledger-store-issues` |
| [x] | RI5 | Payments register | 3 | `feature/phase-ri5-payments-register` |
| [x] | RI6 | Reports, labels, station PINs, hardening, demo data, docs | 3 | `feature/phase-ri6-reports-pins-hardening` |
| [x] | RI7 | Stock count and stock reserved per order | 1 | `feature/phase-ri7-stock-count-reservation` |
| [x] | RI8 | Approval workflow, backup and restore tools | 1 | `feature/phase-ri8-approvals-backup-restore` |
| [x] | RI9 | Data rule: supplier terms and contacts, cost on ledger entries, invoice terms | 1.5 | `feature/phase-ri9-data-rule-extension-fields` |
| [x] | RI10 | Admin screens for supplier terms and contacts, currency and tax on orders and invoices | 0.5 | `feature/phase-ri10-admin-supplier-fields` |
| [x] | RI11 | Testing and hardening: main-flow tests, currency display, clearable number fields, version check | 3 | `feature/phase-ri11-testing-hardening` |
| [x] | RI12 | Payments in foreign currency: currency and exchange rate on payments, allocation to foreign invoices | 1 | `feature/phase-ri12-foreign-currency-payments` |
| [x] | RI13 | Foreign-currency buyer invoices and receipts: currency on buyer invoices, receipts allocated in the same currency | 1 | `feature/phase-ri13-foreign-currency-receipts` |
| [x] | RS2 | Batch coverage and integration (parts 1 and 2: batch coverage, issue against batches; parts 3 and 4, finished goods from packing and order reconciliation, follow) | 1.5 | `feature/phase-rs2-batch-coverage` |
| [x] | RS3 | Finished goods from packing and order reconciliation (RS2 parts 3 and 4) | 1 | `feature/phase-rs3-packing-finished-goods-reconciliation` |
| [x] | RS4 | Security fix: bump phpseclib to a release outside the advisories so `composer audit` passes | 0.25 | `feature/phase-rs4-phpseclib-security-bump` |
| [x] | RS5 | Reconciliation screen: ordered against cut, packed and dispatched pieces on the order packing page, API types regenerated | 0.5 | `feature/phase-rs5-reconciliation-screen` |
| [x] | RS6 | Reconciliation export: CSV download of the order reconciliation, from the packing page | 0.25 | `feature/phase-rs6-reconciliation-export` |
| [x] | RS7 | Reconciliation in the order list: pieces cut, still to dispatch and a reconciled flag on the packing orders list | 0.25 | `feature/phase-rs7-reconciliation-in-lists` |
| [x] | RS8 | Demo data in yards, user manual for every operation | 0.25 | `feature/phase-rs8-demo-yards-user-manual` |
| [x] | RS9 | Fix the demo valuation test for the yard price (follow-up to RS8) | 0.1 | `feature/phase-rs9-fix-demo-valuation-test` |
| [x] | RS10 | Security fix: bump league/commonmark to 2.11.1 or later so `composer audit` passes | 0.1 | `feature/phase-rs10-commonmark-security-bump` |
| [x] | RS11 | Blue theme: teal tokens replaced by a standard blue scale, new sidebar image, login background and colours | 0.25 | `feature/phase-rs11-blue-theme` |
| [x] | RS12 | Fix sign-out loop and change password: no new sign-in while signing out, password change ends browser sessions | 0.25 | `feature/phase-rs12-logout-password-fix` |
| [x] | RS13 | Users and profile: phone, employee code, designation, department, address and photo; admin edits every field, users edit their own | 0.5 | `feature/phase-rs13-users-profile-photo` |
| [x] | RS14 | Create and edit forms are pages (`<list>/new`, `<list>/:id/edit`) instead of modals; quotation edit included. Action dialogs (confirm, dispatch, receive) stay | 0.5 | `feature/phase-rs14-forms-as-pages` |
| [x] | RS15 | One menu entry and one permission per report (3 stock, 5 production); old reports.view and floor_reports.view are split without changing anyone's access | 0.5 | `feature/phase-rs15-report-menus` |
| [x] | RS16 | Separate read-only Permissions menu (Access): every permission, what it allows and which roles hold it; new permission permissions.view | 0.5 | `feature/phase-rs16-permissions-menu` |
| [x] | RS17 | Access control per role from the Permissions menu (new permission permissions.update); Edit button on superadmin rows for superadmins | 0.5 | `feature/phase-rs17-role-access-edit` |
| [x] | RS18 | Password minimum 8 characters; departments and designations as managed lists with their own menus, chosen from dropdowns | 0.5 | `feature/phase-rs18-password-departments-designations` |
| [x] | RS19 | Optional demo data seeders (buyers, suppliers, materials, colours, sizes, floor setup, machines, operations), run separately and not part of db:seed | 0.5 | `feature/phase-rs19-demo-master-data-seeders` |
| [x] | RS20 | Process templates: list with a button per template opening the design page, back button; wider fields and dropdowns, narrower follow column | 0.5 | `feature/phase-rs20-process-template-list` |
| [x] | RS21 | Submenus ordered by process sequence, applied to existing installs too | 0.25 | `feature/phase-rs21-menu-process-order` |
| [x] | RS22 | Quotations moved between Styles and Orders in the Merchandising menu | 0.1 | `feature/phase-rs22-menu-style-quotation-order` |
| [x] | RS23 | Order picker on the planning screens (line loading, line setup, hourly report, planner list): nothing shown until an order is chosen, then only that order | 0.5 | `feature/phase-rs23-order-picker` |
| [x] | RS24 | Every purchasing and store entry, opening stock CSV included, must name an order or General stock | 1.5 | `feature/phase-rs24-order-required` |
| [x] | RS25 | Stock balances, ledger, availability and counts per order or General stock; security bump of league/commonmark, nette/utils and egulias/email-validator | 1 | `feature/phase-rs25-stock-per-order` |
| [x] | RS26 | The stock and production reports and their exports per order, user manual | 1 | `feature/phase-rs26-reports-per-order` |
| [x] | RS27 | A floor layout per order, copied from the master lines, machines and stations; a machine is still not booked twice | 2 | `feature/phase-rs27-floor-layout-per-order` |
| [x] | RS28 | Security fix: bump nesbot/carbon to 3.17.0 so `composer audit` passes | 0.1 | `feature/phase-rs28-carbon-security-bump` |
| [x] | RS29 | Backed enums in the API for statuses and other repeated keys | 1 | `feature/phase-rs29-enums` |
| [x] | RS30 | Cache, sessions and queue on Redis | 1 | `feature/phase-rs30-redis` |
| [x] | RS31 | Demo user for every role, one complete sample order, field-by-field guide | 0.5 | `feature/phase-rs31-demo-accounts-order-cycle` |
| [x] | RS32 | Feedback: supplier dropdown and short fields on the style, editable final unit price on the quotation | 0.5 | `feature/phase-rs32-style-quotation-feedback` |
| [x] | RS33 | Goods procurement: supplier offers, colour and size samples with buyer rounds, letters of credit | 3 | `feature/phase-rs33-goods-procurement` |
| [ ] | RS34 | Remove the database leftovers of cache, sessions and queue | 0.5 | `feature/phase-rs34-redis-cleanup` |

Before RI2: collect blank factory forms (requisition slip, challan, GRN, invoice).
