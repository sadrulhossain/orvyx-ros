<?php

/*
|--------------------------------------------------------------------------
| Permissions
|--------------------------------------------------------------------------
|
| The only place permissions are declared: module => [action => label]. The
| name is "<module>.<action>". Apply with `php artisan permissions:sync`
| (module seeders run it too). Every admin route must be guarded by one.
|
*/

return [

    'modules' => [
        'dashboard' => [
            'view' => 'View the dashboard',
        ],
        'users' => [
            'view' => 'View users and their sessions',
            'create' => 'Create users',
            'update' => 'Edit, suspend and sign out users',
            'delete' => 'Delete users',
        ],
        'roles' => [
            'view' => 'View roles and permissions',
            'create' => 'Create roles',
            'update' => 'Edit roles and their permissions',
            'delete' => 'Delete roles',
        ],
        'permissions' => [
            'view' => 'View the permission catalogue and who holds each permission',
            'update' => 'Set access control for each role in the Permissions menu',
        ],
        'menus' => [
            'view' => 'View the menu tree',
            'update' => 'Edit and reorder menus',
        ],
        'settings' => [
            'view' => 'View settings',
            'update' => 'Edit settings',
        ],
        'audit' => [
            'view' => 'View the audit log',
        ],
        'notification_templates' => [
            'view' => 'View notification templates',
            'update' => 'Edit notification templates',
        ],
        'units' => [
            'view' => 'View units',
            'create' => 'Create units',
            'update' => 'Edit units',
            'delete' => 'Delete units',
        ],
        'unit_conversions' => [
            'view' => 'View unit conversions',
            'create' => 'Create unit conversions',
            'update' => 'Edit unit conversions',
            'delete' => 'Delete unit conversions',
        ],
        'material_categories' => [
            'view' => 'View material categories',
            'create' => 'Create material categories',
            'update' => 'Edit material categories',
            'delete' => 'Delete material categories',
        ],
        'colours' => [
            'view' => 'View colours',
            'create' => 'Create colours',
            'update' => 'Edit colours',
            'delete' => 'Delete colours',
        ],
        'sizes' => [
            'view' => 'View sizes',
            'create' => 'Create sizes',
            'update' => 'Edit sizes',
            'delete' => 'Delete sizes',
        ],
        'certifications' => [
            'view' => 'View certifications',
            'create' => 'Create certifications',
            'update' => 'Edit certifications',
            'delete' => 'Delete certifications',
        ],
        'materials' => [
            'view' => 'View materials',
            'create' => 'Create materials',
            'update' => 'Edit materials',
            'delete' => 'Delete materials',
        ],
        'buyers' => [
            'view' => 'View buyers',
            'create' => 'Create buyers',
            'update' => 'Edit buyers',
            'delete' => 'Delete buyers',
        ],
        'suppliers' => [
            'view' => 'View suppliers',
            'create' => 'Create suppliers',
            'update' => 'Edit suppliers',
            'delete' => 'Delete suppliers',
        ],
        'supplier_materials' => [
            'view' => 'View supplier materials',
            'create' => 'Create supplier materials',
            'update' => 'Edit supplier materials',
            'delete' => 'Delete supplier materials',
        ],
        'styles' => [
            'view' => 'View Styles',
            'create' => 'Create Styles',
            'update' => 'Edit Styles',
            'delete' => 'Delete Styles',
        ],
        'orders' => [
            'view' => 'View Orders',
            'create' => 'Create Orders',
            'update' => 'Edit Orders',
            'close' => 'Approve order closing',
            'delete' => 'Delete Orders',
        ],
        'sampling' => [
            'view' => 'View goods procurement, samples and letters of credit',
            'offers' => 'Record supplier offers and request material and size samples',
            'receive' => 'Record material samples received',
            'decide' => 'Send samples to the buyer and record the decisions',
            'make' => 'Mark size samples in making and ready',
            'issue' => 'Issue fabric to size samples',
            'lc' => 'Record letters of credit',
        ],
        'order_plans' => [
            'view' => 'View order plans and material requirements',
            'update' => 'Edit order plans and batches',
        ],
        'locations' => [
            'view' => 'View store locations',
            'create' => 'Create store locations',
            'update' => 'Edit store locations',
            'delete' => 'Delete store locations',
        ],
        'requisitions' => [
            'view' => 'View requisitions',
            'create' => 'Create requisitions',
            'update' => 'Edit, submit and cancel requisitions',
            'delete' => 'Delete draft requisitions',
            'approve' => 'Approve or reject requisitions',
        ],
        'purchase_orders' => [
            'view' => 'View purchase orders and prices',
            'create' => 'Create purchase orders',
            'update' => 'Edit, submit, cancel and close purchase orders',
            'delete' => 'Delete draft purchase orders',
            'approve' => 'Approve purchase orders',
        ],
        'deliveries' => [
            'view' => 'View goods check-ins',
            'create' => 'Check goods in',
            'update' => 'Add files to check-ins',
            'delete' => 'Delete pending check-ins',
            'approve' => 'Approve or reject check-ins',
        ],
        'invoices' => [
            'view' => 'View supplier invoices',
            'create' => 'Record supplier invoices',
            'update' => 'Edit supplier invoices',
            'delete' => 'Delete supplier invoices',
        ],
        'lots' => [
            'view' => 'View lots and their stock',
            'update' => 'Add files to lots',
            'inspect' => 'Record lot inspections',
            'return' => 'Return goods to the supplier',
        ],
        'stock' => [
            'view' => 'View stock balances and the ledger',
            'value' => 'See stock value',
            'alerts' => 'Be told when stock is low',
            'transfer' => 'Move stock between locations',
            'import' => 'Load opening stock from CSV',
        ],
        'issue_requests' => [
            'view' => 'View issue requests',
            'create' => 'Create issue requests',
            'update' => 'Edit, submit and cancel issue requests',
            'delete' => 'Delete draft issue requests',
            'approve' => 'Approve or reject issue requests',
        ],
        'issues' => [
            'view' => 'View issue notes',
            'create' => 'Issue goods from the store',
            'return' => 'Take returns back into the store',
        ],
        'store_receipts' => [
            'view' => 'View finished goods and scrap receipts',
            'create' => 'Receive finished goods and scrap',
        ],
        'adjustments' => [
            'view' => 'View stock adjustments',
            'create' => 'Record adjustments and damage',
            'approve' => 'Approve or reject adjustments',
        ],
        'stock_counts' => [
            'view' => 'View stock counts and variances',
            'create' => 'Make count sheets and enter counts',
            'approve' => 'Approve or reject count variances',
        ],
        'reservations' => [
            'view' => 'View stock reserved for orders',
            'create' => 'Reserve and release stock for orders',
        ],
        'payments' => [
            'view' => 'View payments and receipts',
            'create' => 'Record payments, add proof and allocate advances',
            'approve' => 'Approve, reject and reverse payments',
            'reports' => 'View ageing and statements',
            'alerts' => 'Be told about overdue invoices',
        ],
        'buyer_invoices' => [
            'view' => 'View buyer invoices',
            'create' => 'Record buyer invoices',
            'update' => 'Edit buyer invoices',
            'delete' => 'Delete buyer invoices',
        ],
        'payment_methods' => [
            'view' => 'View payment methods',
            'create' => 'Add payment methods',
            'update' => 'Edit payment methods',
            'delete' => 'Delete payment methods',
        ],
        'reports' => [
            'stock_movement' => 'View the stock movement report',
            'stock_age' => 'View the stock age report',
            'valuation' => 'View the stock valuation report',
        ],
        'backups' => [
            'manage' => 'Make, list and verify backups',
        ],
        'quotations' => [
            'view' => 'View Quotations',
            'create' => 'Create Quotations',
            'update' => 'Edit Quotations',
            'delete' => 'Delete Quotations',
        ],
        'material_readiness' => [
            'view' => 'View material issued to orders and the shortage list',
        ],
        'sections' => [
            'view' => 'View Sections',
            'create' => 'Create Sections',
            'update' => 'Edit Sections',
            'delete' => 'Delete Sections',
        ],
        'buildings' => [
            'view' => 'View Buildings',
            'create' => 'Create Buildings',
            'update' => 'Edit Buildings',
            'delete' => 'Delete Buildings',
        ],
        'building_floors' => [
            'view' => 'View Building Floors',
            'create' => 'Create Building Floors',
            'update' => 'Edit Building Floors',
            'delete' => 'Delete Building Floors',
        ],
        'lines' => [
            'view' => 'View Lines',
            'create' => 'Create Lines',
            'update' => 'Edit Lines',
            'delete' => 'Delete Lines',
        ],
        'machines' => [
            'view' => 'View Machines',
            'create' => 'Create Machines',
            'update' => 'Edit Machines',
            'delete' => 'Delete Machines',
        ],
        'operations' => [
            'view' => 'View Operations',
            'create' => 'Create Operations',
            'update' => 'Edit Operations',
            'delete' => 'Delete Operations',
        ],
        'process_templates' => [
            'view' => 'View process templates',
            'update' => 'Change process templates',
        ],
        'line_loading' => [
            'view' => 'View line loading and targets',
            'create' => 'Load orders on lines',
            'delete' => 'Take orders off lines',
        ],
        'line_plans' => [
            'view' => 'View line setups',
            'create' => 'Set orders up on lines and save setups',
            'update' => 'Change line setups and assign machines and operators',
            'delete' => 'Delete line setups',
        ],
        'cutting' => [
            'view' => 'View lays and bundles',
            'create' => 'Plan lays',
            'update' => 'Cut lays and replace panels',
            'delete' => 'Delete and reopen lays',
        ],
        'defect_codes' => [
            'view' => 'View Defect Codes',
            'create' => 'Create Defect Codes',
            'update' => 'Edit Defect Codes',
            'delete' => 'Delete Defect Codes',
        ],
        'floor_tracking' => [
            'view' => 'View stage counts, hourly output and work in progress',
            'create' => 'Record stage counts',
            'delete' => 'Remove wrong stage counts',
            'all_lines' => 'Work on every line, not only assigned ones',
        ],
        'outsourced_jobs' => [
            'view' => 'View outsourced work',
            'create' => 'Add outsourced jobs',
            'update' => 'Send and receive outsourced work',
            'delete' => 'Delete outsourced jobs',
        ],
        'quality' => [
            'view' => 'View defects and rework',
            'create' => 'Record defects and rework results',
            'delete' => 'Remove wrong defect entries',
        ],
        'inspections' => [
            'view' => 'View final inspections',
            'create' => 'Open final inspections',
            'update' => 'Record inspection results',
            'delete' => 'Delete pending inspections',
        ],
        'line_staff' => [
            'view' => 'View who works on each line',
            'update' => 'Assign users to lines',
        ],
        'cartons' => [
            'view' => 'View cartons and packing lists',
            'create' => 'Pack cartons',
            'update' => 'Make packing lists and close packing',
            'delete' => 'Remove cartons and packing lists',
        ],
        'dispatches' => [
            'view' => 'View deliveries and buyer returns',
            'create' => 'Dispatch deliveries',
            'update' => 'Record buyer returns',
            'delete' => 'Remove wrong deliveries and returns',
        ],
        'analytics' => [
            'view' => 'View live dashboards and the wall board',
        ],
        'planner_list' => [
            'view' => 'View the planner list',
        ],
        'notifications' => [
            'view' => 'Receive alerts',
        ],
        'floor_reports' => [
            'production' => 'View the production report',
            'quality' => 'View the quality report',
            'fabric' => 'View the fabric report',
            'stations' => 'View the stations report',
            'rework' => 'View the rework report',
        ],
        'operators' => [
            'view' => 'View operators and station computers',
            'create' => 'Add operators',
            'update' => 'Change operators, reset PINs and set station computers',
            'delete' => 'Delete operators',
        ],
        'stations' => [
            'view' => 'View the stations after sewing and their checks',
            'record' => 'Record station counts and quality checks',
            'assign' => 'Set who records each station',
        ],
        'departments' => [
            'view' => 'View Departments',
            'create' => 'Create Departments',
            'update' => 'Edit Departments',
            'delete' => 'Delete Departments',
        ],
        'designations' => [
            'view' => 'View Designations',
            'create' => 'Create Designations',
            'update' => 'Edit Designations',
            'delete' => 'Delete Designations',
        ],
        // <make:module permissions> new modules are added above this line
    ],

    /*
    | Default role => permissions. Roles are created on first install and then belong to the client.
    | A permission is granted only when it is first synced, so add each module's grants here in the
    | same change that declares its permissions.
    */
    'grants' => [
        // Administrator
        'admin' => [
            'sampling.view', 'sampling.offers', 'sampling.receive', 'sampling.decide', 'sampling.make', 'sampling.issue', 'sampling.lc',
            'stations.view', 'stations.record', 'stations.assign', 'orders.close', 'quotations.view', 'quotations.create', 'quotations.update', 'quotations.delete', 'material_readiness.view', 'sections.view', 'sections.create', 'sections.update', 'sections.delete', 'buildings.view', 'buildings.create', 'buildings.update', 'buildings.delete', 'building_floors.view', 'building_floors.create', 'building_floors.update', 'building_floors.delete', 'lines.view', 'lines.create', 'lines.update', 'lines.delete', 'machines.view', 'machines.create', 'machines.update', 'machines.delete', 'operations.view', 'operations.create', 'operations.update', 'operations.delete', 'process_templates.view', 'process_templates.update', 'line_loading.view', 'line_loading.create', 'line_loading.delete', 'line_plans.view', 'line_plans.create', 'line_plans.update', 'line_plans.delete', 'cutting.view', 'cutting.create', 'cutting.update', 'cutting.delete', 'defect_codes.view', 'defect_codes.create', 'defect_codes.update', 'defect_codes.delete', 'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.delete', 'floor_tracking.all_lines', 'outsourced_jobs.view', 'outsourced_jobs.create', 'outsourced_jobs.update', 'outsourced_jobs.delete', 'quality.view', 'quality.create', 'quality.delete', 'inspections.view', 'inspections.create', 'inspections.update', 'inspections.delete', 'line_staff.view', 'line_staff.update', 'cartons.view', 'cartons.create', 'cartons.update', 'cartons.delete', 'dispatches.view', 'dispatches.create', 'dispatches.update', 'dispatches.delete', 'analytics.view', 'planner_list.view', 'notifications.view', 'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework', 'operators.view', 'operators.create', 'operators.update', 'operators.delete',
            'dashboard.view', 'backups.manage',
            'users.view', 'users.create', 'users.update', 'users.delete',
            'roles.view', 'roles.create', 'roles.update', 'roles.delete', 'permissions.view', 'permissions.update',
            'departments.view', 'departments.create', 'departments.update', 'departments.delete',
            'designations.view', 'designations.create', 'designations.update', 'designations.delete',
            'menus.view', 'menus.update',
            'settings.view', 'settings.update',
            'audit.view',
            'notification_templates.view', 'notification_templates.update',
            'units.view', 'units.create', 'units.update', 'units.delete',
            'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'unit_conversions.delete',
            'material_categories.view', 'material_categories.create', 'material_categories.update', 'material_categories.delete',
            'colours.view', 'colours.create', 'colours.update', 'colours.delete',
            'sizes.view', 'sizes.create', 'sizes.update', 'sizes.delete',
            'certifications.view', 'certifications.create', 'certifications.update', 'certifications.delete',
            'materials.view', 'materials.create', 'materials.update', 'materials.delete',
            'buyers.view', 'buyers.create', 'buyers.update', 'buyers.delete',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete',
            'supplier_materials.view', 'supplier_materials.create', 'supplier_materials.update', 'supplier_materials.delete',
            'styles.view', 'styles.create', 'styles.update', 'styles.delete',
            'orders.view', 'orders.create', 'orders.update', 'orders.delete',
            'order_plans.view', 'order_plans.update',
            'locations.view', 'locations.create', 'locations.update', 'locations.delete', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'requisitions.approve', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'purchase_orders.approve', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'deliveries.delete', 'deliveries.approve', 'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete', 'lots.view', 'lots.update', 'lots.inspect', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts', 'stock.transfer', 'stock.import', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view', 'adjustments.create', 'adjustments.approve',
            'payments.view', 'payments.create', 'payments.approve', 'payments.reports', 'payments.alerts', 'buyer_invoices.view', 'buyer_invoices.create', 'buyer_invoices.update', 'buyer_invoices.delete', 'payment_methods.view', 'payment_methods.create', 'payment_methods.update', 'payment_methods.delete',
            'stock_counts.view', 'stock_counts.create', 'stock_counts.approve', 'reservations.view', 'reservations.create',
            'reports.stock_movement', 'reports.stock_age', 'reports.valuation',
        ],
        'general_manager' => [
            'sampling.view',
            'stations.view', 'orders.close', 'material_readiness.view', 'quotations.view', 'sections.view', 'buildings.view', 'building_floors.view', 'lines.view', 'machines.view', 'operations.view', 'line_plans.view', 'process_templates.view', 'line_loading.view', 'cutting.view', 'defect_codes.view', 'floor_tracking.view', 'floor_tracking.all_lines', 'outsourced_jobs.view', 'quality.view', 'inspections.view', 'line_staff.view', 'cartons.view', 'dispatches.view', 'analytics.view', 'planner_list.view', 'notifications.view', 'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework', 'operators.view',
            'dashboard.view',
            'units.view', 'unit_conversions.view', 'material_categories.view', 'colours.view', 'sizes.view', 'certifications.view', 'materials.view', 'buyers.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'purchase_orders.view', 'deliveries.view', 'invoices.view', 'lots.view', 'requisitions.approve', 'purchase_orders.approve',
            'stock.view', 'stock.value', 'issue_requests.view', 'issues.view', 'store_receipts.view', 'adjustments.view', 'adjustments.approve',
            'payments.view', 'payments.approve', 'payments.reports', 'buyer_invoices.view', 'payment_methods.view',
            'stock_counts.view', 'stock_counts.approve', 'reservations.view',
            'reports.stock_movement', 'reports.stock_age', 'reports.valuation',
        ],
        'merchandiser' => [
            'sampling.view', 'sampling.offers', 'sampling.receive', 'sampling.decide', 'sampling.lc',
            'stations.view', 'material_categories.create', 'material_categories.update', 'material_categories.delete', 'materials.create', 'materials.update', 'materials.delete', 'units.create', 'units.update', 'units.delete', 'unit_conversions.create', 'unit_conversions.update', 'unit_conversions.delete', 'sizes.delete', 'colours.delete', 'certifications.create', 'certifications.update', 'certifications.delete', 'material_readiness.view', 'quotations.view', 'quotations.create', 'quotations.update', 'quotations.delete', 'process_templates.view', 'line_loading.view', 'line_plans.view', 'floor_tracking.view', 'floor_tracking.all_lines', 'outsourced_jobs.view', 'quality.view', 'inspections.view', 'cartons.view', 'dispatches.view', 'dispatches.update', 'analytics.view', 'planner_list.view', 'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework', 'orders.close',
            'dashboard.view',
            'buyers.view', 'buyers.create', 'buyers.update', 'buyers.delete', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'materials.view', 'material_categories.view', 'units.view', 'unit_conversions.view', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'styles.create', 'styles.update', 'styles.delete',
            'orders.view', 'orders.create', 'orders.update', 'orders.delete',
            'order_plans.view', 'order_plans.update',
            'requisitions.view', 'requisitions.create', 'requisitions.update', 'lots.view',
            'stock.view', 'issue_requests.view', 'issues.view',
            'reservations.view', 'reservations.create',
        ],
        'purchase_officer' => [
            'sampling.view', 'sampling.offers', 'sampling.receive', 'sampling.lc',
            'dashboard.view',
            'suppliers.view', 'suppliers.create', 'suppliers.update', 'suppliers.delete', 'supplier_materials.view', 'supplier_materials.create', 'supplier_materials.update', 'supplier_materials.delete', 'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.delete', 'purchase_orders.view', 'purchase_orders.create', 'purchase_orders.update', 'purchase_orders.delete', 'deliveries.view', 'invoices.view', 'invoices.create', 'invoices.update', 'lots.view', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts',
            'reports.stock_movement', 'reports.stock_age', 'reports.valuation',
        ],
        'store_manager' => [
            'sampling.view', 'sampling.receive', 'sampling.issue',
            'dashboard.view',
            'materials.view', 'materials.create', 'materials.update', 'material_categories.view', 'material_categories.create', 'material_categories.update', 'colours.view', 'colours.create', 'colours.update', 'sizes.view', 'sizes.create', 'sizes.update', 'units.view', 'units.create', 'units.update', 'unit_conversions.view', 'unit_conversions.create', 'unit_conversions.update', 'certifications.view', 'suppliers.view', 'supplier_materials.view',
            'styles.view', 'orders.view', 'order_plans.view',
            'locations.view', 'locations.create', 'locations.update', 'locations.delete', 'requisitions.view', 'requisitions.create', 'requisitions.update', 'requisitions.approve', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'deliveries.delete', 'deliveries.approve', 'invoices.view', 'lots.view', 'lots.update', 'lots.inspect', 'lots.return',
            'stock.view', 'stock.value', 'stock.alerts', 'stock.transfer', 'stock.import', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issue_requests.delete', 'issue_requests.approve', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view', 'adjustments.create',
            'stock_counts.view', 'stock_counts.create', 'stock_counts.approve', 'reservations.view', 'reservations.create',
            'reports.stock_movement', 'reports.stock_age', 'reports.valuation',
        ],
        'storekeeper' => [
            'sampling.view', 'sampling.receive', 'sampling.issue',
            'dashboard.view',
            'materials.view', 'material_categories.view', 'colours.view', 'sizes.view', 'units.view', 'unit_conversions.view', 'certifications.view',
            'orders.view', 'order_plans.view',
            'locations.view', 'requisitions.view', 'deliveries.view', 'deliveries.create', 'deliveries.update', 'lots.view', 'lots.update', 'lots.inspect',
            'stock.view', 'issue_requests.view', 'issue_requests.create', 'issue_requests.update', 'issues.view', 'issues.create', 'issues.return', 'store_receipts.view', 'store_receipts.create', 'adjustments.view',
            'stock_counts.view', 'stock_counts.create',
        ],
        'accounts_officer' => [
            'sampling.view', 'sampling.lc',
            'dashboard.view',
            'suppliers.view', 'buyers.view',
            'orders.view',
            'purchase_orders.view', 'deliveries.view', 'invoices.view', 'invoices.create', 'invoices.update', 'invoices.delete',
            'stock.view', 'stock.value',
            'payments.view', 'payments.create', 'payments.reports', 'payments.alerts', 'buyer_invoices.view', 'buyer_invoices.create', 'buyer_invoices.update', 'buyer_invoices.delete', 'payment_methods.view', 'payment_methods.create', 'payment_methods.update',
            'reports.stock_movement', 'reports.stock_age', 'reports.valuation',
        ],
        'planner' => [
            'sampling.view',
            'dashboard.view', 'stations.view', 'stations.assign', 'buyers.view', 'material_categories.view', 'materials.view', 'units.view', 'unit_conversions.view', 'sizes.view', 'colours.view', 'certifications.view', 'styles.view', 'orders.view', 'order_plans.view', 'order_plans.update', 'material_readiness.view', 'sections.view', 'sections.create', 'sections.update', 'sections.delete', 'buildings.view', 'buildings.create', 'buildings.update', 'buildings.delete', 'building_floors.view', 'building_floors.create', 'building_floors.update', 'building_floors.delete', 'lines.view', 'lines.create', 'lines.update', 'lines.delete', 'machines.view', 'machines.create', 'machines.update', 'machines.delete', 'operations.view', 'operations.create', 'operations.update', 'operations.delete', 'process_templates.view', 'process_templates.update', 'line_loading.view', 'line_loading.create', 'line_loading.delete', 'line_plans.view', 'line_plans.create', 'line_plans.update', 'line_plans.delete', 'cutting.view', 'defect_codes.view', 'floor_tracking.view', 'floor_tracking.all_lines', 'outsourced_jobs.view', 'outsourced_jobs.create', 'outsourced_jobs.update', 'outsourced_jobs.delete', 'quality.view', 'inspections.view', 'line_staff.view', 'line_staff.update', 'cartons.view', 'dispatches.view', 'analytics.view', 'planner_list.view', 'notifications.view', 'floor_reports.production', 'floor_reports.quality', 'floor_reports.fabric', 'floor_reports.stations', 'floor_reports.rework',
        ],
        'cutting_incharge' => [
            'sampling.view',
            'dashboard.view', 'styles.view', 'orders.view', 'materials.view', 'colours.view', 'sizes.view', 'line_loading.view', 'cutting.view', 'cutting.create', 'cutting.update', 'cutting.delete', 'analytics.view',
        ],
        'line_supervisor' => [
            'sampling.view', 'sampling.make',
            'dashboard.view', 'line_loading.view', 'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.delete', 'quality.view', 'analytics.view', 'notifications.view',
        ],
        'quality_inspector' => [
            'dashboard.view', 'stations.view', 'stations.record', 'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.delete', 'quality.view', 'quality.create', 'quality.delete', 'inspections.view', 'inspections.create', 'inspections.update', 'defect_codes.view', 'analytics.view',
        ],
        'finishing_packing_incharge' => [
            'dashboard.view', 'stations.view', 'stations.record', 'floor_tracking.view', 'floor_tracking.create', 'floor_tracking.delete', 'cartons.view', 'cartons.create', 'cartons.update', 'cartons.delete', 'dispatches.view', 'dispatches.create', 'dispatches.update', 'analytics.view', 'notifications.view',
        ],
        'viewer' => [
            'analytics.view', 'floor_tracking.all_lines',
            'dashboard.view'],
    ],

    /* Seeded roles that cannot be renamed or deleted (the superadmin role is always protected). */
    'system_roles' => ['admin'],

];
