<?php

/*
|--------------------------------------------------------------------------
| Licensed modules
|--------------------------------------------------------------------------
|
| Inventory and Production are switched on per installation; both on is ROS. Everything not listed here is core
| and always on. A module that is off has no routes, menu entries or permissions for anyone.
|
*/

return [

    'enabled' => [
        'inventory' => (bool) env('LICENCE_INVENTORY', true),
        'production' => (bool) env('LICENCE_PRODUCTION', true),
    ],

    // Modules of the full ROS edition: on only when every module named here is on. Production alone keeps the order's
    // manual buyer approval.
    'requires' => [
        'sampling' => ['inventory', 'production'],
    ],

    // Module => address segments that belong to it, for the routes that are not grouped by licence in routes/api.php.
    'paths' => [
        'inventory' => [
            'suppliers', 'supplier-materials', 'locations', 'requisitions', 'purchase-orders', 'deliveries', 'invoices', 'lots', 'stock', 'issue-requests', 'issues', 'store-receipts', 'adjustments', 'payments', 'buyer-invoices', 'payment-methods', 'stock-counts', 'reports', 'reservations', 'supplier-returns', 'stock-transfers', 'store-returns', 'station',
        ],
    ],

    // Module => the permission groups of config/permissions.php it covers.
    'permissions' => [
        'sampling' => ['sampling'],
        'inventory' => [
            'suppliers', 'supplier_materials', 'locations', 'requisitions', 'purchase_orders', 'deliveries', 'invoices', 'lots',
            'stock', 'issue_requests', 'issues', 'store_receipts', 'adjustments', 'payments', 'buyer_invoices', 'payment_methods',
            'stock_counts', 'reservations', 'reports',
        ],
        'production' => [
            'quotations', 'material_readiness', 'sections', 'buildings', 'building_floors', 'lines', 'machines', 'operations',
            'process_templates', 'line_loading', 'line_plans', 'cutting', 'defect_codes', 'floor_tracking', 'outsourced_jobs',
            'quality', 'inspections', 'line_staff', 'cartons', 'dispatches', 'analytics', 'planner_list', 'floor_reports',
            'operators', 'stations',
        ],
    ],

];
