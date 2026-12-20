# Merge map (RS1)

Sources: the Inventory application at its final tag (the base of this repository) and the Production application at its final tag.
"Inv" and "Prod" mark where each item exists. The owner is the licence module that will hold it: Core (always on), Inventory or Production.
The lists were dumped from the two running applications; the decisions below are made by hand.

## Where the two sources differ, and what ROS does

| Subject | Inventory | Production | ROS |
|---------|-----------|------------|-----|
| Money | integer paisa, BDT; a BDT rate on purchase orders, payments and buyer invoices | integer 1/10000 of a currency (`App\Support\Money`, brick/math); orders carry currency and rate | Production's rule. Existing paisa values x 100 |
| Orders | buyer_reference, ship_date, packing columns on the order, documents are attachments | buyer_po, delivery_date, currency, exchange_rate, size_ratio, price, production days, buyer approval; packing_rules and documents tables | Production's model |
| Styles | optional buyer, `active` | required buyer, garment_type, labels, fabric and button data | Production's model |
| Bill of materials | consumption and wastage per line; copied into plan_materials | basis, wastage, rounding, by_colour_set; copied into order_bom_lines | Production's model |
| Order plan and batches | plan_materials per colour and size; batch belongs to the plan and has one size | plan_materials per material with rounding and purchase figures; a batch belongs to the order and is 12 pieces of one colour in the size ratio | Production's model |
| Units | unit_conversions, factor 6 decimals | unit_conversions, factor 8 decimals; a purchase unit and factor on the material | Production's model, one unit_conversions table with 8 decimals |
| Materials | colour_id, size_id, description, reorder_level | composition, specification, wastage_percent, purchase unit and factor | one table with the union of the columns |
| Sizes, colours | name; size `sort`; colour `code` optional | unique code, name, hex, `sort_order`, is_active | union of the columns; codes are generated for Inventory rows that have none |
| Flags and names | `active`, `sort` | `is_active`, `sort_order` | keep the base names `active` and `sort` |
| Certifications | referenced by id, has `key` | referenced by `code` | one table, `key` kept, referenced by id |
| Buyers | same fields, `active` | same fields, `is_active` | one table |
| Suppliers | suppliers, supplier_materials, contacts and terms | none (supplier_preference text on the style) | Inventory's |
| Material received | the stock ledger | `material_readiness`, typed per order | RS2: dropped; the floor holds what the store issued to the order (issue lines net of returns), and an issue or its request can name a batch of the order |
| Inspections | fabric inspection of a lot | final inspection of an order | different things that share a name: Production's becomes `final_inspections` |
| Finished goods | store_receipts | cartons and deliveries_out | both kept; RS2: a store receipt can name the carton and the dispatch (`deliveries_out`) it belongs to |
| Deliveries | `deliveries` is supplier check-in | `deliveries_out` is dispatch to the buyer | both kept, names do not clash |
| Attachments and documents | polymorphic `attachments` | `documents` for styles and orders | `attachments` only |
| Alerts | notification templates and in-app or email notices | `alerts` table | Inventory's notifications; Production's alert rules send through them |
| Shared computers | a PIN per staff member (`station_pins`) | one user per station (`station_users`) | both kept: PIN attributes store entries, station limits floor entries |
| Audit log, menus | menus have a `key` | menus have no `key` | Inventory's |
| Roles | admin, general_manager, merchandiser, purchase_officer, store_manager, storekeeper, accounts_officer, viewer | admin, general_manager, merchandiser, planner, cutting_incharge, line_supervisor, quality_inspector, finishing_packing_incharge, viewer | union of both, grants of a shared role are added together; store permissions that exist only in Inventory stay with its roles |

## Columns of the tables both sources have

Only tables whose columns differ.

| Table | Inventory only | Production only |
|---|---|---|
| batches | order_plan_id, shade_lot | order_id |
| buyers | active | is_active |
| certifications | key, active | code, is_active |
| colours |  | hex, is_active |
| inspections | lot_id, inspected_date, result, inspected_quantity, defect_points, note, inspected_by | order_id, inspection_date, lot_quantity, sample_size, accept_limit, defective, status, notes, user_id |
| material_categories | division | code, is_active |
| materials | colour_id, size_id, description, reorder_level, active | composition, specification, wastage_percent, is_active, purchase_unit_id, purchase_factor |
| menus | key |  |
| order_plans | materials_due, production_start, production_end | batch_size, material_need_by, cutting_start, sewing_start, finishing_start |
| orders | buyer_reference, ship_date, packing_method, pieces_per_carton, packing_notes | buyer_po, delivery_date, currency, exchange_rate, size_ratio, is_abnormal, unit_price, production_days, approval_date, approval_reference, approved_by |
| plan_materials | colour_id, size_id, consumption, wastage_percent | required_quantity, raw_quantity, rounding_loss, purchase_quantity, purchase_unit_id, inputs |
| sizes | sort | code, sort_order, is_active |
| style_bom_lines |  | notes, basis, rounding, by_colour_set |
| styles | active | garment_type, is_active, label_main, label_size, label_care, fabric_composition, fabric_quality, fabric_certification, supplier_preference, buttons_front, buttons_cuff, pocket_count, wash_instruction |
| units |  | is_active |

## Tables

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `adjustments` | Inventory | x |  |
| `alerts` | Production |  | x |
| `approval_steps` | Core | x |  |
| `attachments` | Core | x |  |
| `audit_logs` | Core (both) | x | x |
| `batches` | Core (both) | x | x |
| `building_floors` | Production |  | x |
| `buildings` | Production |  | x |
| `bundle_events` | Production |  | x |
| `bundles` | Production |  | x |
| `buyer_invoices` | Inventory | x |  |
| `buyer_returns` | Production |  | x |
| `buyers` | Core (both) | x | x |
| `cache` | Core (both) | x | x |
| `cache_locks` | Core (both) | x | x |
| `carton_lines` | Production |  | x |
| `cartons` | Production |  | x |
| `certification_order` | Inventory | x |  |
| `certifications` | Core (both) | x | x |
| `colours` | Core (both) | x | x |
| `defect_codes` | Production |  | x |
| `defect_entries` | Production |  | x |
| `deliveries` | Inventory | x |  |
| `deliveries_out` | Production |  | x |
| `delivery_lines` | Inventory | x |  |
| `documents` | Production |  | x |
| `failed_jobs` | Core (both) | x | x |
| `faulty_parts` | Production |  | x |
| `garment_processes` | Production |  | x |
| `hourly_counts` | Production |  | x |
| `inspections` | Core (both) | x | x |
| `invoices` | Inventory | x |  |
| `issue_lines` | Inventory | x |  |
| `issue_request_lines` | Inventory | x |  |
| `issue_requests` | Inventory | x |  |
| `issues` | Inventory | x |  |
| `job_batches` | Core (both) | x | x |
| `jobs` | Core (both) | x | x |
| `lay_rolls` | Production |  | x |
| `lays` | Production |  | x |
| `line_allocations` | Production |  | x |
| `line_hour_outputs` | Production |  | x |
| `line_plan_operations` | Production |  | x |
| `line_plan_template_operations` | Production |  | x |
| `line_plan_templates` | Production |  | x |
| `line_plans` | Production |  | x |
| `line_setup_moves` | Production |  | x |
| `line_setup_template_processes` | Production |  | x |
| `line_setup_templates` | Production |  | x |
| `line_staff` | Production |  | x |
| `lines` | Production |  | x |
| `locations` | Inventory | x |  |
| `lots` | Inventory | x |  |
| `machine_assignments` | Production |  | x |
| `machines` | Production |  | x |
| `material_categories` | Core (both) | x | x |
| `material_readiness` | Production |  | x |
| `materials` | Core (both) | x | x |
| `menus` | Core (both) | x | x |
| `migrations` | Core (both) | x | x |
| `model_has_permissions` | Core (both) | x | x |
| `model_has_roles` | Core (both) | x | x |
| `notification_templates` | Core | x |  |
| `notifications` | Core | x |  |
| `oauth_access_tokens` | Core (both) | x | x |
| `oauth_auth_codes` | Core (both) | x | x |
| `oauth_clients` | Core (both) | x | x |
| `oauth_device_codes` | Core (both) | x | x |
| `oauth_refresh_tokens` | Core (both) | x | x |
| `operation_breakdowns` | Production |  | x |
| `operations` | Production |  | x |
| `operator_assignments` | Production |  | x |
| `operator_skills` | Production |  | x |
| `operators` | Production |  | x |
| `order_bom_lines` | Production |  | x |
| `order_certifications` | Production |  | x |
| `order_line_setup_machines` | Production |  | x |
| `order_line_setup_processes` | Production |  | x |
| `order_line_setups` | Production |  | x |
| `order_lines` | Core (both) | x | x |
| `order_plans` | Core (both) | x | x |
| `order_stages` | Production |  | x |
| `orders` | Core (both) | x | x |
| `outsourced_jobs` | Production |  | x |
| `packing_lists` | Production |  | x |
| `packing_rules` | Production |  | x |
| `part_recoveries` | Production |  | x |
| `password_reset_tokens` | Core (both) | x | x |
| `payment_allocations` | Inventory | x |  |
| `payment_methods` | Inventory | x |  |
| `payments` | Inventory | x |  |
| `permissions` | Core (both) | x | x |
| `plan_materials` | Core (both) | x | x |
| `planner_values` | Production |  | x |
| `process_templates` | Production |  | x |
| `purchase_order_lines` | Inventory | x |  |
| `purchase_orders` | Inventory | x |  |
| `qc_checks` | Production |  | x |
| `qc_defects` | Production |  | x |
| `quotation_lines` | Production |  | x |
| `quotations` | Production |  | x |
| `requisition_lines` | Inventory | x |  |
| `requisitions` | Inventory | x |  |
| `reservations` | Inventory | x |  |
| `rework_jobs` | Production |  | x |
| `role_has_permissions` | Core (both) | x | x |
| `roles` | Core (both) | x | x |
| `sections` | Production |  | x |
| `sessions` | Core (both) | x | x |
| `setting_values` | Core (both) | x | x |
| `sizes` | Core (both) | x | x |
| `stage_counts` | Production |  | x |
| `station_pins` | Core | x |  |
| `station_users` | Production |  | x |
| `stock_count_lines` | Inventory | x |  |
| `stock_counts` | Inventory | x |  |
| `stock_entries` | Inventory | x |  |
| `stock_transfers` | Inventory | x |  |
| `store_receipts` | Inventory | x |  |
| `store_returns` | Inventory | x |  |
| `style_bom_lines` | Core (both) | x | x |
| `styles` | Core (both) | x | x |
| `supplier_contacts` | Inventory | x |  |
| `supplier_materials` | Inventory | x |  |
| `supplier_returns` | Inventory | x |  |
| `suppliers` | Inventory | x |  |
| `unit_conversions` | Core (both) | x | x |
| `units` | Core (both) | x | x |
| `users` | Core (both) | x | x |

## Models

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `Adjustment` | Inventory | x |  |
| `Alert` | Production |  | x |
| `ApprovalStep` | Core | x |  |
| `Attachment` | Core | x |  |
| `AuditLog` | Core (both) | x | x |
| `Batch` | Core (both) | x | x |
| `Building` | Production |  | x |
| `BuildingFloor` | Production |  | x |
| `Bundle` | Production |  | x |
| `BundleEvent` | Production |  | x |
| `Buyer` | Core (both) | x | x |
| `BuyerInvoice` | Inventory | x |  |
| `BuyerReturn` | Production |  | x |
| `Carton` | Production |  | x |
| `CartonLine` | Production |  | x |
| `Certification` | Core (both) | x | x |
| `Colour` | Core (both) | x | x |
| `DefectCode` | Production |  | x |
| `DefectEntry` | Production |  | x |
| `Delivery` | Inventory | x |  |
| `DeliveryLine` | Inventory | x |  |
| `DeliveryOut` | Production |  | x |
| `Document` | Production |  | x |
| `FaultyPart` | Production |  | x |
| `GarmentProcess` | Production |  | x |
| `HourlyCount` | Production |  | x |
| `Inspection` | Core (both) | x | x |
| `Invoice` | Inventory | x |  |
| `Issue` | Inventory | x |  |
| `IssueLine` | Inventory | x |  |
| `IssueRequest` | Inventory | x |  |
| `IssueRequestLine` | Inventory | x |  |
| `Lay` | Production |  | x |
| `LayRoll` | Production |  | x |
| `Line` | Production |  | x |
| `LineAllocation` | Production |  | x |
| `LineHourOutput` | Production |  | x |
| `LinePlan` | Production |  | x |
| `LinePlanOperation` | Production |  | x |
| `LinePlanTemplate` | Production |  | x |
| `LinePlanTemplateOperation` | Production |  | x |
| `LineSetupMove` | Production |  | x |
| `LineSetupTemplate` | Production |  | x |
| `LineSetupTemplateProcess` | Production |  | x |
| `LineStaff` | Production |  | x |
| `Location` | Inventory | x |  |
| `Lot` | Inventory | x |  |
| `Machine` | Production |  | x |
| `MachineAssignment` | Production |  | x |
| `Material` | Core (both) | x | x |
| `MaterialCategory` | Core (both) | x | x |
| `MaterialReceipt` | Production |  | x |
| `Menu` | Core (both) | x | x |
| `NotificationTemplate` | Core | x |  |
| `OAuthClient` | Core (both) | x | x |
| `Operation` | Production |  | x |
| `OperationBreakdown` | Production |  | x |
| `Operator` | Production |  | x |
| `OperatorAssignment` | Production |  | x |
| `OperatorSkill` | Production |  | x |
| `Order` | Core (both) | x | x |
| `OrderBomLine` | Production |  | x |
| `OrderCertification` | Production |  | x |
| `OrderLine` | Core (both) | x | x |
| `OrderLineSetup` | Production |  | x |
| `OrderLineSetupMachine` | Production |  | x |
| `OrderLineSetupProcess` | Production |  | x |
| `OrderPlan` | Core (both) | x | x |
| `OrderStage` | Production |  | x |
| `OutsourcedJob` | Production |  | x |
| `PackingList` | Production |  | x |
| `PackingRule` | Production |  | x |
| `PartRecovery` | Production |  | x |
| `Payment` | Inventory | x |  |
| `PaymentAllocation` | Inventory | x |  |
| `PaymentMethod` | Inventory | x |  |
| `PlanMaterial` | Core (both) | x | x |
| `PlannerValue` | Production |  | x |
| `ProcessTemplate` | Production |  | x |
| `PurchaseOrder` | Inventory | x |  |
| `PurchaseOrderLine` | Inventory | x |  |
| `QcCheck` | Production |  | x |
| `QcDefect` | Production |  | x |
| `Quotation` | Production |  | x |
| `QuotationLine` | Production |  | x |
| `Requisition` | Inventory | x |  |
| `RequisitionLine` | Inventory | x |  |
| `Reservation` | Inventory | x |  |
| `ReworkJob` | Production |  | x |
| `Section` | Production |  | x |
| `Setting` | Core (both) | x | x |
| `Size` | Core (both) | x | x |
| `StageCount` | Production |  | x |
| `StationPin` | Core | x |  |
| `StationUser` | Production |  | x |
| `StockCount` | Inventory | x |  |
| `StockCountLine` | Inventory | x |  |
| `StockEntry` | Inventory | x |  |
| `StockTransfer` | Inventory | x |  |
| `StoreReceipt` | Inventory | x |  |
| `StoreReturn` | Inventory | x |  |
| `Style` | Core (both) | x | x |
| `StyleBomLine` | Core (both) | x | x |
| `Supplier` | Inventory | x |  |
| `SupplierContact` | Inventory | x |  |
| `SupplierMaterial` | Inventory | x |  |
| `SupplierReturn` | Inventory | x |  |
| `Unit` | Core (both) | x | x |
| `UnitConversion` | Core (both) | x | x |
| `User` | Core (both) | x | x |

## API routes (under /api/v1)

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `DELETE attachments/{attachment}` | Inventory | x |  |
| `DELETE building-floors/{building_floor}` | Production |  | x |
| `DELETE buildings/{building}` | Production |  | x |
| `DELETE buyer-invoices/{buyerInvoice}` | Inventory | x |  |
| `DELETE buyer-returns/{return}` | Production |  | x |
| `DELETE buyers/{buyer}` | Core (both) | x | x |
| `DELETE cartons/{carton}` | Production |  | x |
| `DELETE certifications/{certification}` | Core (both) | x | x |
| `DELETE colours/{colour}` | Core (both) | x | x |
| `DELETE defect-codes/{defect_code}` | Production |  | x |
| `DELETE deliveries/{delivery}` | Core (both) | x | x |
| `DELETE documents/{document}` | Production |  | x |
| `DELETE floor/counts/{count}` | Production |  | x |
| `DELETE hourly-counts/{count}` | Production |  | x |
| `DELETE inspections/{inspection}` | Production |  | x |
| `DELETE invoices/{invoice}` | Inventory | x |  |
| `DELETE issue-requests/{issueRequest}` | Inventory | x |  |
| `DELETE lays/{lay}` | Production |  | x |
| `DELETE line-allocations/{allocation}` | Production |  | x |
| `DELETE line-plan-templates/{template}` | Production |  | x |
| `DELETE line-plans/{plan}` | Production |  | x |
| `DELETE line-plans/{plan}/machines/{assignment}` | Production |  | x |
| `DELETE line-plans/{plan}/operators/{assignment}` | Production |  | x |
| `DELETE line-setup-templates/{template}` | Production |  | x |
| `DELETE line-setups/{setup}` | Production |  | x |
| `DELETE lines/{line}` | Production |  | x |
| `DELETE locations/{location}` | Inventory | x |  |
| `DELETE machines/{machine}` | Production |  | x |
| `DELETE material-categories/{materialCategory}` | Inventory | x |  |
| `DELETE material-categories/{material_category}` | Production |  | x |
| `DELETE materials/{material}` | Core (both) | x | x |
| `DELETE me/sessions/{session}` | Core (both) | x | x |
| `DELETE operations/{operation}` | Production |  | x |
| `DELETE operators/{operator}` | Production |  | x |
| `DELETE orders/{order}` | Core (both) | x | x |
| `DELETE orders/{order}/approval` | Production |  | x |
| `DELETE orders/{order}/packed` | Production |  | x |
| `DELETE orders/{order}/plan` | Production |  | x |
| `DELETE outsourced-jobs/{job}` | Production |  | x |
| `DELETE packing-lists/{list}` | Production |  | x |
| `DELETE payment-methods/{paymentMethod}` | Inventory | x |  |
| `DELETE process-templates/{garmentType}` | Production |  | x |
| `DELETE purchase-orders/{purchaseOrder}` | Inventory | x |  |
| `DELETE qc-checks/{check}` | Production |  | x |
| `DELETE quality/defects/{entry}` | Production |  | x |
| `DELETE quotations/{quotation}` | Production |  | x |
| `DELETE receipts/{receipt}` | Production |  | x |
| `DELETE requisitions/{requisition}` | Inventory | x |  |
| `DELETE reservations/{reservation}` | Inventory | x |  |
| `DELETE roles/{role}` | Core (both) | x | x |
| `DELETE sections/{section}` | Production |  | x |
| `DELETE settings/favicon` | Core (both) | x | x |
| `DELETE settings/logo` | Core (both) | x | x |
| `DELETE sizes/{size}` | Core (both) | x | x |
| `DELETE station/batches` | Inventory | x |  |
| `DELETE styles/{style}` | Core (both) | x | x |
| `DELETE supplier-materials/{supplierMaterial}` | Inventory | x |  |
| `DELETE suppliers/{supplier}` | Inventory | x |  |
| `DELETE unit-conversions/{unitConversion}` | Inventory | x |  |
| `DELETE unit-conversions/{unit_conversion}` | Production |  | x |
| `DELETE units/{unit}` | Core (both) | x | x |
| `DELETE users/{user}` | Core (both) | x | x |
| `DELETE users/{user}/pin` | Inventory | x |  |
| `DELETE users/{user}/sessions` | Core (both) | x | x |
| `GET adjustments` | Inventory | x |  |
| `GET ageing` | Inventory | x |  |
| `GET alerts` | Production |  | x |
| `GET analytics` | Production |  | x |
| `GET analytics/lines/{line}` | Production |  | x |
| `GET attachments/{attachment}` | Inventory | x |  |
| `GET attachments/{type}/{id}` | Inventory | x |  |
| `GET audit-logs` | Core (both) | x | x |
| `GET audit-logs/{auditLog}` | Core (both) | x | x |
| `GET backups` | Inventory | x |  |
| `GET building-floors` | Production |  | x |
| `GET building-floors/{building_floor}` | Production |  | x |
| `GET buildings` | Production |  | x |
| `GET buildings/{building}` | Production |  | x |
| `GET buyer-invoices` | Inventory | x |  |
| `GET buyer-invoices/{buyerInvoice}` | Inventory | x |  |
| `GET buyers` | Core (both) | x | x |
| `GET buyers/export` | Core (both) | x | x |
| `GET buyers/options` | Inventory | x |  |
| `GET buyers/{buyer}` | Core (both) | x | x |
| `GET catalogs/orders` | Production |  | x |
| `GET certifications` | Core (both) | x | x |
| `GET certifications/options` | Inventory | x |  |
| `GET certifications/{certification}` | Core (both) | x | x |
| `GET colours` | Core (both) | x | x |
| `GET colours/export` | Production |  | x |
| `GET colours/options` | Inventory | x |  |
| `GET colours/{colour}` | Core (both) | x | x |
| `GET cutting/orders` | Production |  | x |
| `GET dashboard` | Core (both) | x | x |
| `GET defect-codes` | Production |  | x |
| `GET defect-codes/{defect_code}` | Production |  | x |
| `GET deliveries` | Inventory | x |  |
| `GET deliveries/open-orders` | Inventory | x |  |
| `GET deliveries/{delivery}` | Inventory | x |  |
| `GET documents/{document}/download` | Production |  | x |
| `GET floor-model` | Production |  | x |
| `GET floor/hours` | Production |  | x |
| `GET floor/options` | Production |  | x |
| `GET floor/orders` | Production |  | x |
| `GET garment-processes` | Production |  | x |
| `GET health` | Core (both) | x | x |
| `GET hourly-report` | Production |  | x |
| `GET hourly-report/daily` | Production |  | x |
| `GET hourly-report/{setup}` | Production |  | x |
| `GET inspections` | Production |  | x |
| `GET invoices` | Inventory | x |  |
| `GET invoices/{invoice}` | Inventory | x |  |
| `GET issue-requests` | Inventory | x |  |
| `GET issue-requests/{issueRequest}` | Inventory | x |  |
| `GET issue-requests/{issueRequest}/available` | Inventory | x |  |
| `GET issues` | Inventory | x |  |
| `GET issues/{issue}` | Inventory | x |  |
| `GET line-allocations` | Production |  | x |
| `GET line-plans` | Production |  | x |
| `GET line-plans/check` | Production |  | x |
| `GET line-plans/{plan}` | Production |  | x |
| `GET line-plans/{plan}/balance` | Production |  | x |
| `GET line-plans/{plan}/operations/{operation}/free` | Production |  | x |
| `GET line-plans/{plan}/skills` | Production |  | x |
| `GET line-staff` | Production |  | x |
| `GET lines` | Production |  | x |
| `GET lines/{line}` | Production |  | x |
| `GET locations` | Inventory | x |  |
| `GET locations/options` | Inventory | x |  |
| `GET locations/{location}` | Inventory | x |  |
| `GET lots` | Inventory | x |  |
| `GET lots/{lot}` | Inventory | x |  |
| `GET machines` | Production |  | x |
| `GET machines/export` | Production |  | x |
| `GET machines/{machine}` | Production |  | x |
| `GET material-categories` | Core (both) | x | x |
| `GET material-categories/options` | Inventory | x |  |
| `GET material-categories/{materialCategory}` | Inventory | x |  |
| `GET material-categories/{material_category}` | Production |  | x |
| `GET materials` | Core (both) | x | x |
| `GET materials/export` | Core (both) | x | x |
| `GET materials/options` | Inventory | x |  |
| `GET materials/{material}` | Core (both) | x | x |
| `GET me` | Core (both) | x | x |
| `GET me/menus` | Core (both) | x | x |
| `GET me/notifications` | Inventory | x |  |
| `GET me/sessions` | Core (both) | x | x |
| `GET menus` | Core (both) | x | x |
| `GET meta/locales` | Core (both) | x | x |
| `GET notification-templates` | Inventory | x |  |
| `GET operations` | Production |  | x |
| `GET operations/export` | Production |  | x |
| `GET operations/{operation}` | Production |  | x |
| `GET operators` | Production |  | x |
| `GET orders` | Core (both) | x | x |
| `GET orders/options` | Inventory | x |  |
| `GET orders/{order}` | Core (both) | x | x |
| `GET orders/{order}/batches` | Production |  | x |
| `GET orders/{order}/bundles` | Production |  | x |
| `GET orders/{order}/cartons` | Production |  | x |
| `GET orders/{order}/cutting` | Production |  | x |
| `GET orders/{order}/line-setup` | Production |  | x |
| `GET orders/{order}/line-setup/available-lines` | Production |  | x |
| `GET orders/{order}/plan` | Core (both) | x | x |
| `GET orders/{order}/progress` | Production |  | x |
| `GET orders/{order}/reservations` | Inventory | x |  |
| `GET orders/{order}/stages` | Production |  | x |
| `GET orders/{order}/suggestions` | Production |  | x |
| `GET outsourced-jobs` | Production |  | x |
| `GET packing-lists/{list}` | Production |  | x |
| `GET packing/orders` | Production |  | x |
| `GET payment-methods` | Inventory | x |  |
| `GET payment-methods/options` | Inventory | x |  |
| `GET payments` | Inventory | x |  |
| `GET payments/open-invoices` | Inventory | x |  |
| `GET payments/{payment}` | Inventory | x |  |
| `GET permissions` | Core (both) | x | x |
| `GET planner-list` | Production |  | x |
| `GET planner-values` | Production |  | x |
| `GET process-templates` | Production |  | x |
| `GET public/settings` | Core (both) | x | x |
| `GET purchase-orders` | Inventory | x |  |
| `GET purchase-orders/{purchaseOrder}` | Inventory | x |  |
| `GET quality` | Production |  | x |
| `GET quotations` | Production |  | x |
| `GET quotations/{quotation}` | Production |  | x |
| `GET quotations/{quotation}/suggestions` | Production |  | x |
| `GET reports/{report}` | Core (both) | x | x |
| `GET reports/{report}/export` | Core (both) | x | x |
| `GET requisitions` | Inventory | x |  |
| `GET requisitions/{requisition}` | Inventory | x |  |
| `GET roles` | Core (both) | x | x |
| `GET roles/{role}` | Core (both) | x | x |
| `GET sections` | Production |  | x |
| `GET sections/{section}` | Production |  | x |
| `GET settings` | Core (both) | x | x |
| `GET shortages` | Production |  | x |
| `GET sizes` | Core (both) | x | x |
| `GET sizes/export` | Production |  | x |
| `GET sizes/options` | Inventory | x |  |
| `GET sizes/{size}` | Core (both) | x | x |
| `GET statements/{direction}/{party}` | Inventory | x |  |
| `GET statements/{direction}/{party}/export` | Inventory | x |  |
| `GET station/staff` | Inventory | x |  |
| `GET stations` | Production |  | x |
| `GET stations/{station}/orders/{order}` | Production |  | x |
| `GET stock` | Inventory | x |  |
| `GET stock-counts` | Inventory | x |  |
| `GET stock-counts/{stockCount}` | Inventory | x |  |
| `GET stock-entries` | Inventory | x |  |
| `GET stock-entries/export` | Inventory | x |  |
| `GET stock/availability` | Inventory | x |  |
| `GET stock/export` | Inventory | x |  |
| `GET store-receipts` | Inventory | x |  |
| `GET styles` | Core (both) | x | x |
| `GET styles/options` | Inventory | x |  |
| `GET styles/{style}` | Core (both) | x | x |
| `GET styles/{style}/operations` | Production |  | x |
| `GET supplier-materials` | Inventory | x |  |
| `GET supplier-materials/export` | Inventory | x |  |
| `GET supplier-materials/options` | Inventory | x |  |
| `GET supplier-materials/{supplierMaterial}` | Inventory | x |  |
| `GET suppliers` | Inventory | x |  |
| `GET suppliers/export` | Inventory | x |  |
| `GET suppliers/options` | Inventory | x |  |
| `GET suppliers/{supplier}` | Inventory | x |  |
| `GET unit-conversions` | Core (both) | x | x |
| `GET unit-conversions/options` | Inventory | x |  |
| `GET unit-conversions/{unitConversion}` | Inventory | x |  |
| `GET unit-conversions/{unit_conversion}` | Production |  | x |
| `GET units` | Core (both) | x | x |
| `GET units/options` | Inventory | x |  |
| `GET units/{unit}` | Core (both) | x | x |
| `GET users` | Core (both) | x | x |
| `GET users/export` | Inventory | x |  |
| `GET users/{user}` | Core (both) | x | x |
| `GET users/{user}/sessions` | Core (both) | x | x |
| `PATCH adjustments/{adjustment}/status` | Inventory | x |  |
| `PATCH deliveries/{delivery}/status` | Inventory | x |  |
| `PATCH issue-requests/{issueRequest}/status` | Inventory | x |  |
| `PATCH line-plans/{plan}` | Production |  | x |
| `PATCH line-plans/{plan}/stations` | Production |  | x |
| `PATCH me` | Core (both) | x | x |
| `PATCH menus/{menu}` | Core (both) | x | x |
| `PATCH notification-templates/{notificationTemplate}` | Inventory | x |  |
| `PATCH operators/{operator}` | Production |  | x |
| `PATCH orders/{order}/abnormal` | Production |  | x |
| `PATCH orders/{order}/plan` | Inventory | x |  |
| `PATCH orders/{order}/plan/batches/{batch}` | Inventory | x |  |
| `PATCH orders/{order}/stages/{stage}` | Production |  | x |
| `PATCH orders/{order}/status` | Core (both) | x | x |
| `PATCH payments/{payment}/status` | Inventory | x |  |
| `PATCH purchase-orders/{purchaseOrder}/status` | Inventory | x |  |
| `PATCH requisitions/{requisition}/status` | Inventory | x |  |
| `PATCH stock-counts/{stockCount}/status` | Inventory | x |  |
| `PATCH users/{user}/status` | Core (both) | x | x |
| `POST adjustments` | Inventory | x |  |
| `POST alerts/read` | Production |  | x |
| `POST attachments/{type}/{id}` | Inventory | x |  |
| `POST backups` | Inventory | x |  |
| `POST backups/{name}/verify` | Inventory | x |  |
| `POST building-floors` | Production |  | x |
| `POST buildings` | Production |  | x |
| `POST bundles/{bundle}/replacements` | Production |  | x |
| `POST buyer-invoices` | Inventory | x |  |
| `POST buyers` | Core (both) | x | x |
| `POST buyers/import` | Core (both) | x | x |
| `POST certifications` | Core (both) | x | x |
| `POST colours` | Core (both) | x | x |
| `POST colours/import` | Production |  | x |
| `POST defect-codes` | Production |  | x |
| `POST deliveries` | Inventory | x |  |
| `POST deliveries/{delivery}/returns` | Production |  | x |
| `POST floor/counts` | Production |  | x |
| `POST hourly-counts` | Production |  | x |
| `POST inspections` | Production |  | x |
| `POST inspections/{inspection}/reopen` | Production |  | x |
| `POST inspections/{inspection}/result` | Production |  | x |
| `POST invoices` | Inventory | x |  |
| `POST issue-requests` | Inventory | x |  |
| `POST issue-requests/{issueRequest}/issue` | Inventory | x |  |
| `POST issues/{issue}/lines/{line}/returns` | Inventory | x |  |
| `POST lays/{lay}/cut` | Production |  | x |
| `POST lays/{lay}/reopen` | Production |  | x |
| `POST line-allocations` | Production |  | x |
| `POST line-plans` | Production |  | x |
| `POST line-plans/{plan}/operations/{operation}/machines` | Production |  | x |
| `POST line-plans/{plan}/operations/{operation}/operators` | Production |  | x |
| `POST line-plans/{plan}/template` | Production |  | x |
| `POST line-setups/{setup}/template` | Production |  | x |
| `POST lines` | Production |  | x |
| `POST locations` | Inventory | x |  |
| `POST logout` | Core (both) | x | x |
| `POST lots/{lot}/inspections` | Inventory | x |  |
| `POST lots/{lot}/returns` | Inventory | x |  |
| `POST lots/{lot}/transfers` | Inventory | x |  |
| `POST machines` | Production |  | x |
| `POST machines/import` | Production |  | x |
| `POST material-categories` | Core (both) | x | x |
| `POST materials` | Core (both) | x | x |
| `POST materials/import` | Core (both) | x | x |
| `POST me/notifications/read-all` | Inventory | x |  |
| `POST me/notifications/{notification}/read` | Inventory | x |  |
| `POST operations` | Production |  | x |
| `POST operations/import` | Production |  | x |
| `POST operators` | Production |  | x |
| `POST orders` | Core (both) | x | x |
| `POST orders/{order}/bom/copy` | Production |  | x |
| `POST orders/{order}/cartons` | Production |  | x |
| `POST orders/{order}/documents` | Production |  | x |
| `POST orders/{order}/lays` | Production |  | x |
| `POST orders/{order}/packed` | Production |  | x |
| `POST orders/{order}/packing-lists` | Production |  | x |
| `POST orders/{order}/plan/batches` | Inventory | x |  |
| `POST orders/{order}/plan/materials/copy` | Inventory | x |  |
| `POST orders/{order}/receipts` | Production |  | x |
| `POST orders/{order}/reservations` | Inventory | x |  |
| `POST outsourced-jobs` | Production |  | x |
| `POST outsourced-jobs/{job}/receive` | Production |  | x |
| `POST outsourced-jobs/{job}/send` | Production |  | x |
| `POST packing-lists/{list}/delivery` | Production |  | x |
| `POST payment-methods` | Inventory | x |  |
| `POST payments` | Inventory | x |  |
| `POST payments/{payment}/allocations` | Inventory | x |  |
| `POST payments/{payment}/reversal` | Inventory | x |  |
| `POST purchase-orders` | Inventory | x |  |
| `POST qc-defects/{defect}/outcomes` | Production |  | x |
| `POST quality/defects` | Production |  | x |
| `POST quotations` | Production |  | x |
| `POST quotations/{quotation}/bom/copy` | Production |  | x |
| `POST quotations/{quotation}/confirm` | Production |  | x |
| `POST requisitions` | Inventory | x |  |
| `POST rework-jobs/{job}/result` | Production |  | x |
| `POST roles` | Core (both) | x | x |
| `POST sections` | Production |  | x |
| `POST settings/favicon` | Core (both) | x | x |
| `POST settings/logo` | Core (both) | x | x |
| `POST sizes` | Core (both) | x | x |
| `POST sizes/import` | Production |  | x |
| `POST station/batches` | Inventory | x |  |
| `POST stations/{station}/checks` | Production |  | x |
| `POST stock-counts` | Inventory | x |  |
| `POST stock/import` | Inventory | x |  |
| `POST store-receipts` | Inventory | x |  |
| `POST styles` | Core (both) | x | x |
| `POST styles/{style}/documents` | Production |  | x |
| `POST supplier-materials` | Inventory | x |  |
| `POST supplier-materials/import` | Inventory | x |  |
| `POST suppliers` | Inventory | x |  |
| `POST suppliers/import` | Inventory | x |  |
| `POST unit-conversions` | Core (both) | x | x |
| `POST units` | Core (both) | x | x |
| `POST users` | Core (both) | x | x |
| `POST users/import` | Inventory | x |  |
| `PUT garment-processes` | Production |  | x |
| `PUT issue-requests/{issueRequest}/lines` | Inventory | x |  |
| `PUT lays/{lay}` | Production |  | x |
| `PUT line-plans/{plan}/skills` | Production |  | x |
| `PUT line-staff/{line}` | Production |  | x |
| `PUT menus/reorder` | Core (both) | x | x |
| `PUT orders/{order}/approval` | Production |  | x |
| `PUT orders/{order}/bom` | Production |  | x |
| `PUT orders/{order}/line-setup` | Production |  | x |
| `PUT orders/{order}/lines` | Core (both) | x | x |
| `PUT orders/{order}/packing` | Production |  | x |
| `PUT orders/{order}/plan` | Production |  | x |
| `PUT orders/{order}/plan/materials` | Inventory | x |  |
| `PUT orders/{order}/split` | Production |  | x |
| `PUT planner-values` | Production |  | x |
| `PUT process-templates/{garmentType}` | Production |  | x |
| `PUT purchase-orders/{purchaseOrder}/lines` | Inventory | x |  |
| `PUT quotations/{quotation}/cost-defaults` | Production |  | x |
| `PUT quotations/{quotation}/sheet` | Production |  | x |
| `PUT requisitions/{requisition}/lines` | Inventory | x |  |
| `PUT stations/{station}/counts` | Production |  | x |
| `PUT stations/{station}/user` | Production |  | x |
| `PUT stations/{user}` | Production |  | x |
| `PUT stock-counts/{stockCount}/lines` | Inventory | x |  |
| `PUT styles/{style}/bom` | Core (both) | x | x |
| `PUT styles/{style}/operations` | Production |  | x |
| `PUT/PATCH building-floors/{building_floor}` | Production |  | x |
| `PUT/PATCH buildings/{building}` | Production |  | x |
| `PUT/PATCH buyer-invoices/{buyerInvoice}` | Inventory | x |  |
| `PUT/PATCH buyers/{buyer}` | Core (both) | x | x |
| `PUT/PATCH certifications/{certification}` | Core (both) | x | x |
| `PUT/PATCH colours/{colour}` | Core (both) | x | x |
| `PUT/PATCH defect-codes/{defect_code}` | Production |  | x |
| `PUT/PATCH invoices/{invoice}` | Inventory | x |  |
| `PUT/PATCH issue-requests/{issueRequest}` | Inventory | x |  |
| `PUT/PATCH lines/{line}` | Production |  | x |
| `PUT/PATCH locations/{location}` | Inventory | x |  |
| `PUT/PATCH machines/{machine}` | Production |  | x |
| `PUT/PATCH material-categories/{materialCategory}` | Inventory | x |  |
| `PUT/PATCH material-categories/{material_category}` | Production |  | x |
| `PUT/PATCH materials/{material}` | Core (both) | x | x |
| `PUT/PATCH operations/{operation}` | Production |  | x |
| `PUT/PATCH orders/{order}` | Core (both) | x | x |
| `PUT/PATCH payment-methods/{paymentMethod}` | Inventory | x |  |
| `PUT/PATCH purchase-orders/{purchaseOrder}` | Inventory | x |  |
| `PUT/PATCH quotations/{quotation}` | Production |  | x |
| `PUT/PATCH requisitions/{requisition}` | Inventory | x |  |
| `PUT/PATCH roles/{role}` | Core (both) | x | x |
| `PUT/PATCH sections/{section}` | Production |  | x |
| `PUT/PATCH settings` | Core (both) | x | x |
| `PUT/PATCH sizes/{size}` | Core (both) | x | x |
| `PUT/PATCH styles/{style}` | Core (both) | x | x |
| `PUT/PATCH supplier-materials/{supplierMaterial}` | Inventory | x |  |
| `PUT/PATCH suppliers/{supplier}` | Inventory | x |  |
| `PUT/PATCH unit-conversions/{unitConversion}` | Inventory | x |  |
| `PUT/PATCH unit-conversions/{unit_conversion}` | Production |  | x |
| `PUT/PATCH units/{unit}` | Core (both) | x | x |
| `PUT/PATCH users/{user}` | Core (both) | x | x |

## Permissions

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `adjustments.approve` | Inventory | x |  |
| `adjustments.create` | Inventory | x |  |
| `adjustments.view` | Inventory | x |  |
| `analytics.view` | Production |  | x |
| `audit.view` | Core (both) | x | x |
| `backups.manage` | Core | x |  |
| `building_floors.create` | Production |  | x |
| `building_floors.delete` | Production |  | x |
| `building_floors.update` | Production |  | x |
| `building_floors.view` | Production |  | x |
| `buildings.create` | Production |  | x |
| `buildings.delete` | Production |  | x |
| `buildings.update` | Production |  | x |
| `buildings.view` | Production |  | x |
| `buyer_invoices.create` | Inventory | x |  |
| `buyer_invoices.delete` | Inventory | x |  |
| `buyer_invoices.update` | Inventory | x |  |
| `buyer_invoices.view` | Inventory | x |  |
| `buyers.create` | Core (both) | x | x |
| `buyers.delete` | Core (both) | x | x |
| `buyers.update` | Core (both) | x | x |
| `buyers.view` | Core (both) | x | x |
| `cartons.create` | Production |  | x |
| `cartons.delete` | Production |  | x |
| `cartons.update` | Production |  | x |
| `cartons.view` | Production |  | x |
| `certifications.create` | Core (both) | x | x |
| `certifications.delete` | Core (both) | x | x |
| `certifications.update` | Core (both) | x | x |
| `certifications.view` | Core (both) | x | x |
| `colours.create` | Core (both) | x | x |
| `colours.delete` | Core (both) | x | x |
| `colours.update` | Core (both) | x | x |
| `colours.view` | Core (both) | x | x |
| `cutting.create` | Production |  | x |
| `cutting.delete` | Production |  | x |
| `cutting.update` | Production |  | x |
| `cutting.view` | Production |  | x |
| `dashboard.view` | Core (both) | x | x |
| `defect_codes.create` | Production |  | x |
| `defect_codes.delete` | Production |  | x |
| `defect_codes.update` | Production |  | x |
| `defect_codes.view` | Production |  | x |
| `deliveries.approve` | Inventory | x |  |
| `deliveries.create` | Core (both) | x | x |
| `deliveries.delete` | Core (both) | x | x |
| `deliveries.update` | Core (both) | x | x |
| `deliveries.view` | Core (both) | x | x |
| `floor_tracking.all_lines` | Production |  | x |
| `floor_tracking.create` | Production |  | x |
| `floor_tracking.delete` | Production |  | x |
| `floor_tracking.view` | Production |  | x |
| `inspections.create` | Production |  | x |
| `inspections.delete` | Production |  | x |
| `inspections.update` | Production |  | x |
| `inspections.view` | Production |  | x |
| `invoices.create` | Inventory | x |  |
| `invoices.delete` | Inventory | x |  |
| `invoices.update` | Inventory | x |  |
| `invoices.view` | Inventory | x |  |
| `issue_requests.approve` | Inventory | x |  |
| `issue_requests.create` | Inventory | x |  |
| `issue_requests.delete` | Inventory | x |  |
| `issue_requests.update` | Inventory | x |  |
| `issue_requests.view` | Inventory | x |  |
| `issues.create` | Inventory | x |  |
| `issues.return` | Inventory | x |  |
| `issues.view` | Inventory | x |  |
| `line_loading.create` | Production |  | x |
| `line_loading.delete` | Production |  | x |
| `line_loading.view` | Production |  | x |
| `line_plans.create` | Production |  | x |
| `line_plans.delete` | Production |  | x |
| `line_plans.update` | Production |  | x |
| `line_plans.view` | Production |  | x |
| `line_staff.update` | Production |  | x |
| `line_staff.view` | Production |  | x |
| `lines.create` | Production |  | x |
| `lines.delete` | Production |  | x |
| `lines.update` | Production |  | x |
| `lines.view` | Production |  | x |
| `locations.create` | Inventory | x |  |
| `locations.delete` | Inventory | x |  |
| `locations.update` | Inventory | x |  |
| `locations.view` | Inventory | x |  |
| `lots.inspect` | Inventory | x |  |
| `lots.return` | Inventory | x |  |
| `lots.update` | Inventory | x |  |
| `lots.view` | Inventory | x |  |
| `machines.create` | Production |  | x |
| `machines.delete` | Production |  | x |
| `machines.update` | Production |  | x |
| `machines.view` | Production |  | x |
| `material_categories.create` | Core (both) | x | x |
| `material_categories.delete` | Core (both) | x | x |
| `material_categories.update` | Core (both) | x | x |
| `material_categories.view` | Core (both) | x | x |
| `material_readiness.create` | Production |  | x |
| `material_readiness.delete` | Production |  | x |
| `material_readiness.view` | Production |  | x |
| `materials.create` | Core (both) | x | x |
| `materials.delete` | Core (both) | x | x |
| `materials.update` | Core (both) | x | x |
| `materials.view` | Core (both) | x | x |
| `menus.update` | Core (both) | x | x |
| `menus.view` | Core (both) | x | x |
| `notification_templates.update` | Core | x |  |
| `notification_templates.view` | Core | x |  |
| `notifications.view` | Core |  | x |
| `operations.create` | Production |  | x |
| `operations.delete` | Production |  | x |
| `operations.update` | Production |  | x |
| `operations.view` | Production |  | x |
| `operators.create` | Production |  | x |
| `operators.delete` | Production |  | x |
| `operators.update` | Production |  | x |
| `operators.view` | Production |  | x |
| `order_plans.create` | Production |  | x |
| `order_plans.delete` | Production |  | x |
| `order_plans.update` | Core (both) | x | x |
| `order_plans.view` | Core (both) | x | x |
| `orders.close` | Production |  | x |
| `orders.create` | Core (both) | x | x |
| `orders.delete` | Core (both) | x | x |
| `orders.update` | Core (both) | x | x |
| `orders.view` | Core (both) | x | x |
| `outsourced_jobs.create` | Production |  | x |
| `outsourced_jobs.delete` | Production |  | x |
| `outsourced_jobs.update` | Production |  | x |
| `outsourced_jobs.view` | Production |  | x |
| `payment_methods.create` | Inventory | x |  |
| `payment_methods.delete` | Inventory | x |  |
| `payment_methods.update` | Inventory | x |  |
| `payment_methods.view` | Inventory | x |  |
| `payments.alerts` | Inventory | x |  |
| `payments.approve` | Inventory | x |  |
| `payments.create` | Inventory | x |  |
| `payments.reports` | Inventory | x |  |
| `payments.view` | Inventory | x |  |
| `planner_list.view` | Production |  | x |
| `process_templates.update` | Production |  | x |
| `process_templates.view` | Production |  | x |
| `purchase_orders.approve` | Inventory | x |  |
| `purchase_orders.create` | Inventory | x |  |
| `purchase_orders.delete` | Inventory | x |  |
| `purchase_orders.update` | Inventory | x |  |
| `purchase_orders.view` | Inventory | x |  |
| `quality.create` | Production |  | x |
| `quality.delete` | Production |  | x |
| `quality.view` | Production |  | x |
| `quotations.create` | Production |  | x |
| `quotations.delete` | Production |  | x |
| `quotations.update` | Production |  | x |
| `quotations.view` | Production |  | x |
| `reports.view` | Core (both) | x | x |
| `requisitions.approve` | Inventory | x |  |
| `requisitions.create` | Inventory | x |  |
| `requisitions.delete` | Inventory | x |  |
| `requisitions.update` | Inventory | x |  |
| `requisitions.view` | Inventory | x |  |
| `reservations.create` | Inventory | x |  |
| `reservations.view` | Inventory | x |  |
| `roles.create` | Core (both) | x | x |
| `roles.delete` | Core (both) | x | x |
| `roles.update` | Core (both) | x | x |
| `roles.view` | Core (both) | x | x |
| `sections.create` | Production |  | x |
| `sections.delete` | Production |  | x |
| `sections.update` | Production |  | x |
| `sections.view` | Production |  | x |
| `settings.update` | Core (both) | x | x |
| `settings.view` | Core (both) | x | x |
| `sizes.create` | Core (both) | x | x |
| `sizes.delete` | Core (both) | x | x |
| `sizes.update` | Core (both) | x | x |
| `sizes.view` | Core (both) | x | x |
| `stations.assign` | Production |  | x |
| `stations.record` | Production |  | x |
| `stations.view` | Production |  | x |
| `stock.alerts` | Inventory | x |  |
| `stock.import` | Inventory | x |  |
| `stock.transfer` | Inventory | x |  |
| `stock.value` | Inventory | x |  |
| `stock.view` | Inventory | x |  |
| `stock_counts.approve` | Inventory | x |  |
| `stock_counts.create` | Inventory | x |  |
| `stock_counts.view` | Inventory | x |  |
| `store_receipts.create` | Inventory | x |  |
| `store_receipts.view` | Inventory | x |  |
| `styles.create` | Core (both) | x | x |
| `styles.delete` | Core (both) | x | x |
| `styles.update` | Core (both) | x | x |
| `styles.view` | Core (both) | x | x |
| `supplier_materials.create` | Inventory | x |  |
| `supplier_materials.delete` | Inventory | x |  |
| `supplier_materials.update` | Inventory | x |  |
| `supplier_materials.view` | Inventory | x |  |
| `suppliers.create` | Inventory | x |  |
| `suppliers.delete` | Inventory | x |  |
| `suppliers.update` | Inventory | x |  |
| `suppliers.view` | Inventory | x |  |
| `unit_conversions.create` | Core (both) | x | x |
| `unit_conversions.delete` | Core (both) | x | x |
| `unit_conversions.update` | Core (both) | x | x |
| `unit_conversions.view` | Core (both) | x | x |
| `units.create` | Core (both) | x | x |
| `units.delete` | Core (both) | x | x |
| `units.update` | Core (both) | x | x |
| `units.view` | Core (both) | x | x |
| `users.create` | Core (both) | x | x |
| `users.delete` | Core (both) | x | x |
| `users.update` | Core (both) | x | x |
| `users.view` | Core (both) | x | x |

## Menu entries

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `Access (group)` | Core (both) | x | x |
| `Accounts (group)` | Inventory | x |  |
| `Adjustments (/adjustments)` | Inventory | x |  |
| `Ageing and statements (/ageing)` | Inventory | x |  |
| `Audit log (/audit-log)` | Core (both) | x | x |
| `Backups (/backups)` | Inventory | x |  |
| `Buyer invoices (/buyer-invoices)` | Inventory | x |  |
| `Buyers (/buyers)` | Core (both) | x | x |
| `Certifications (/certifications)` | Core (both) | x | x |
| `Check-in (/deliveries)` | Inventory | x |  |
| `Colours (/colours)` | Core (both) | x | x |
| `Cutting (/cutting)` | Production |  | x |
| `Dashboard (/)` | Core (both) | x | x |
| `Defect codes (/defect-codes)` | Production |  | x |
| `Final inspections (/inspections)` | Production |  | x |
| `Finished goods and scrap (/store-receipts)` | Inventory | x |  |
| `Finishing stations (/stations)` | Production |  | x |
| `Floor setup (group)` | Production |  | x |
| `Floor tracking (/hourly)` | Production |  | x |
| `Issue requests (/issue-requests)` | Inventory | x |  |
| `Issues (/issues)` | Inventory | x |  |
| `Line loading (/line-loading)` | Production |  | x |
| `Line staff (/line-staff)` | Production |  | x |
| `Lines (/lines)` | Production |  | x |
| `Live dashboard (/live)` | Production |  | x |
| `Locations (/locations)` | Inventory | x |  |
| `Lots (/lots)` | Inventory | x |  |
| `Machines (/machines)` | Production |  | x |
| `Master data (group)` | Core (both) | x | x |
| `Material categories (/material-categories)` | Core (both) | x | x |
| `Materials (/materials)` | Core (both) | x | x |
| `Menus (/menus)` | Core (both) | x | x |
| `Merchandising (group)` | Inventory | x |  |
| `Notification templates (/notification-templates)` | Core | x |  |
| `Operations (/operations)` | Production |  | x |
| `Operators (/operators)` | Production |  | x |
| `Orders (/orders)` | Core (both) | x | x |
| `Orders (group)` | Production |  | x |
| `Outsourced work (/outsourced)` | Production |  | x |
| `Packing and delivery (/packing)` | Production |  | x |
| `Payment methods (/payment-methods)` | Inventory | x |  |
| `Payments (/payments)` | Inventory | x |  |
| `Planner list (/planner-list)` | Production |  | x |
| `Planning (group)` | Production |  | x |
| `Process templates (/process-templates)` | Production |  | x |
| `Production (group)` | Production |  | x |
| `Purchase orders (/purchase-orders)` | Inventory | x |  |
| `Purchasing (group)` | Inventory | x |  |
| `Quality (/quality)` | Production |  | x |
| `Quotations (/quotations)` | Production |  | x |
| `Reports (/reports)` | Core (both) | x | x |
| `Requisitions (/requisitions)` | Inventory | x |  |
| `Roles (/roles)` | Core (both) | x | x |
| `Sections (/sections)` | Production |  | x |
| `Settings (/settings)` | Core (both) | x | x |
| `Shortage list (/shortages)` | Production |  | x |
| `Sizes (/sizes)` | Core (both) | x | x |
| `Stock (/stock)` | Inventory | x |  |
| `Store (group)` | Inventory | x |  |
| `Styles (/styles)` | Core (both) | x | x |
| `Supplier catalogue (/supplier-materials)` | Inventory | x |  |
| `Supplier invoices (/invoices)` | Inventory | x |  |
| `Suppliers (/suppliers)` | Inventory | x |  |
| `Unit conversions (/unit-conversions)` | Core (both) | x | x |
| `Units (/units)` | Core (both) | x | x |
| `Users (/users)` | Core (both) | x | x |

## Settings keys

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `address` | Core (both) | x | x |
| `alert_emails` | Production |  | x |
| `approval_adjustment_limit` | Inventory | x |  |
| `approval_adjustment_role` | Inventory | x |  |
| `approval_purchase_order_limit` | Inventory | x |  |
| `approval_purchase_order_role` | Inventory | x |  |
| `approval_requisition_limit` | Inventory | x |  |
| `approval_requisition_role` | Inventory | x |  |
| `approval_stock_count_limit` | Inventory | x |  |
| `approval_stock_count_role` | Inventory | x |  |
| `backup_retention_days` | Inventory | x |  |
| `break1_end_hour` | Production |  | x |
| `break1_start_hour` | Production |  | x |
| `break2_end_hour` | Production |  | x |
| `break2_start_hour` | Production |  | x |
| `calculated_line_setup` | Production |  | x |
| `currency` | Production |  | x |
| `currency_symbol` | Production |  | x |
| `email` | Core (both) | x | x |
| `favicon` | Core (both) | x | x |
| `floor_area_sqft` | Production |  | x |
| `floor_lines` | Production |  | x |
| `hours` | Production |  | x |
| `logo` | Core (both) | x | x |
| `machine_footprint_sqft` | Production |  | x |
| `machines_per_line` | Production |  | x |
| `manpower_rules` | Production |  | x |
| `overtime_end_hour` | Production |  | x |
| `overtime_start_hour` | Production |  | x |
| `phone` | Core (both) | x | x |
| `production_hours_per_day` | Production |  | x |
| `quotation_cost_defaults` | Production |  | x |
| `shift_end_hour` | Production |  | x |
| `shift_start_hour` | Production |  | x |
| `site_name` | Core (both) | x | x |
| `social_links` | Production |  | x |
| `tagline` | Production |  | x |
| `timezone` | Production |  | x |

## Config keys (framework files left out)

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `access.oauth_admin_client` | Core (both) | x | x |
| `access.superadmin` | Core (both) | x | x |
| `access.superadmin_role` | Core (both) | x | x |
| `attachments.directory` | Core | x |  |
| `attachments.extensions` | Core | x |  |
| `attachments.types` | Core | x |  |
| `audit.ignore` | Core (both) | x | x |
| `audit.redact` | Core (both) | x | x |
| `audit.redacted` | Core (both) | x | x |
| `backup.path` | Inventory | x |  |
| `certifications.defaults` | Production |  | x |
| `defect_codes.categories` | Production |  | x |
| `defect_codes.defaults` | Production |  | x |
| `defect_codes.reject_grades` | Production |  | x |
| `defect_codes.severities` | Production |  | x |
| `garment_processes.defaults` | Production |  | x |
| `inventory.blocked_inspection_results` | Inventory | x |  |
| `inventory.certifications` | Inventory | x |  |
| `inventory.certified_divisions` | Inventory | x |  |
| `inventory.currencies` | Inventory | x |  |
| `inventory.currency` | Inventory | x |  |
| `inventory.default_batches` | Inventory | x |  |
| `inventory.floor_receipt_divisions` | Inventory | x |  |
| `inventory.flows` | Inventory | x |  |
| `inventory.inspection_results` | Inventory | x |  |
| `inventory.issue_destinations` | Inventory | x |  |
| `inventory.movements` | Inventory | x |  |
| `inventory.over_receipt_percent` | Inventory | x |  |
| `inventory.ownership` | Inventory | x |  |
| `inventory.packing_methods` | Inventory | x |  |
| `inventory.payments` | Inventory | x |  |
| `inventory.quantity_scale` | Inventory | x |  |
| `inventory.station` | Inventory | x |  |
| `inventory.store_divisions` | Inventory | x |  |
| `inventory.timezone` | Inventory | x |  |
| `learning.finished` | Production |  | x |
| `learning.kinds` | Production |  | x |
| `learning.steady_percent` | Production |  | x |
| `locales.default` | Core (both) | x | x |
| `locales.fallback` | Core (both) | x | x |
| `locales.second` | Core (both) | x | x |
| `locales.supported` | Core (both) | x | x |
| `notification_templates.account.password_changed` | Core | x |  |
| `notification_templates.adjustment.submitted` | Core | x |  |
| `notification_templates.delivery.pending` | Core | x |  |
| `notification_templates.invoice.overdue` | Core | x |  |
| `notification_templates.issue_request.submitted` | Core | x |  |
| `notification_templates.payment.submitted` | Core | x |  |
| `notification_templates.purchase_order.submitted` | Core | x |  |
| `notification_templates.requisition.submitted` | Core | x |  |
| `notification_templates.stock.low` | Core | x |  |
| `notification_templates.stock_count.submitted` | Core | x |  |
| `orders.bom_bases` | Production |  | x |
| `orders.currencies` | Production |  | x |
| `orders.document_extensions` | Production |  | x |
| `orders.document_kinds` | Production |  | x |
| `orders.editable_statuses` | Production |  | x |
| `orders.max_batches` | Production |  | x |
| `orders.over_packing_percent` | Production |  | x |
| `orders.packing_methods` | Production |  | x |
| `orders.roundings` | Production |  | x |
| `permissions.grants` | Core (both) | x | x |
| `permissions.modules` | Core (both) | x | x |
| `permissions.system_roles` | Core (both) | x | x |
| `process_templates.defaults` | Production |  | x |
| `process_templates.stage_types` | Production |  | x |
| `production.alert_after_hours` | Production |  | x |
| `production.batch_size` | Production |  | x |
| `production.behind_target_percent` | Production |  | x |
| `production.bottleneck_percent` | Production |  | x |
| `production.dashboard_refresh_seconds` | Production |  | x |
| `production.default_efficiency_percent` | Production |  | x |
| `production.defect_actions` | Production |  | x |
| `production.hours_per_day` | Production |  | x |
| `production.machine_statuses` | Production |  | x |
| `production.pin_attempts` | Production |  | x |
| `production.pin_lock_minutes` | Production |  | x |
| `production.shortage_warning_days` | Production |  | x |
| `production.skill_levels` | Production |  | x |
| `production.weekly_holidays` | Production |  | x |
| `quotations.cost_heads` | Production |  | x |
| `quotations.lump_sums` | Production |  | x |
| `quotations.price_step` | Production |  | x |
| `settings.settings` | Core (both) | x | x |
| `stations.line_qc` | Production |  | x |
| `stations.qc_points` | Production |  | x |
| `stations.stations` | Production |  | x |
| `statuses.inspection` | Production |  | x |
| `statuses.lay` | Production |  | x |
| `statuses.order` | Production |  | x |
| `statuses.outsourced_job` | Production |  | x |
| `statuses.quotation` | Production |  | x |
| `statuses.rework_job` | Production |  | x |
| `uploads.max_mb` | Core (both) | x | x |
| `uploads.max_pixels` | Core (both) | x | x |
| `uploads.mimes` | Core (both) | x | x |
| `uploads.variant_widths` | Core (both) | x | x |
| `uploads.webp_quality` | Core (both) | x | x |

## Seeders

| Name | Owner | Inv | Prod |
|---|---|---|---|
| `AccessModuleSeeder` | Core (both) | x | x |
| `AdjustmentModuleSeeder` | Inventory | x |  |
| `AuditModuleSeeder` | Core (both) | x | x |
| `BackupModuleSeeder` | Inventory | x |  |
| `BuildingFloorModuleSeeder` | Production |  | x |
| `BuildingModuleSeeder` | Production |  | x |
| `BuyerInvoiceModuleSeeder` | Inventory | x |  |
| `BuyerModuleSeeder` | Inventory | x |  |
| `CertificationModuleSeeder` | Inventory | x |  |
| `ColourModuleSeeder` | Inventory | x |  |
| `DashboardModuleSeeder` | Core (both) | x | x |
| `DatabaseSeeder` | Core (both) | x | x |
| `DeliveryModuleSeeder` | Inventory | x |  |
| `DemoSeeder` | Core (both) | x | x |
| `InvoiceModuleSeeder` | Inventory | x |  |
| `IssueModuleSeeder` | Inventory | x |  |
| `IssueRequestModuleSeeder` | Inventory | x |  |
| `LinePlanModuleSeeder` | Production |  | x |
| `LocationModuleSeeder` | Inventory | x |  |
| `LotModuleSeeder` | Inventory | x |  |
| `MasterDataModuleSeeder` | Production |  | x |
| `MaterialCategoryModuleSeeder` | Inventory | x |  |
| `MaterialModuleSeeder` | Inventory | x |  |
| `ModuleSeeder` | Core (both) | x | x |
| `NotificationsModuleSeeder` | Core | x |  |
| `OauthClientSeeder` | Core (both) | x | x |
| `OrderModuleSeeder` | Inventory | x |  |
| `OrdersModuleSeeder` | Production |  | x |
| `PaymentMethodModuleSeeder` | Inventory | x |  |
| `PaymentModuleSeeder` | Inventory | x |  |
| `ProductionModuleSeeder` | Production |  | x |
| `PurchaseOrderModuleSeeder` | Inventory | x |  |
| `ReportModuleSeeder` | Inventory | x |  |
| `RequisitionModuleSeeder` | Inventory | x |  |
| `RolesSeeder` | Core (both) | x | x |
| `SettingsModuleSeeder` | Core (both) | x | x |
| `SizeModuleSeeder` | Inventory | x |  |
| `StockCountModuleSeeder` | Inventory | x |  |
| `StockModuleSeeder` | Inventory | x |  |
| `StoreReceiptModuleSeeder` | Inventory | x |  |
| `StyleModuleSeeder` | Inventory | x |  |
| `SuperadminSeeder` | Core (both) | x | x |
| `SupplierMaterialModuleSeeder` | Inventory | x |  |
| `SupplierModuleSeeder` | Inventory | x |  |
| `UnitConversionModuleSeeder` | Inventory | x |  |
| `UnitModuleSeeder` | Inventory | x |  |

## Roles (union)

| Role | Inv grants | Prod grants | In both |
|---|---|---|---|
| accounts_officer | 24 |  |  |
| admin | 131 | 143 | 61 |
| cutting_incharge |  | 12 |  |
| finishing_packing_incharge |  | 15 |  |
| general_manager | 38 | 40 | 14 |
| line_supervisor |  | 8 |  |
| merchandiser | 37 | 62 | 25 |
| planner |  | 71 |  |
| purchase_officer | 40 |  |  |
| quality_inspector |  | 14 |  |
| store_manager | 66 |  |  |
| storekeeper | 30 |  |  |
| viewer | 1 | 3 | 1 |
