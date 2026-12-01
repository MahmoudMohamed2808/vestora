<?php

return [
    'label' => 'Stock level',
    'plural' => 'Stock balances',
    'fields' => [
        'variant' => 'Variant',
        'warehouse' => 'Warehouse',
        'branch' => 'Branch',
        'on_hand' => 'On hand',
        'reserved' => 'Reserved',
        'damaged' => 'Damaged',
        'available' => 'Available',
        'last_counted_at' => 'Last counted',
    ],
    'filters' => [
        'warehouse' => 'Warehouse',
        'branch' => 'Branch',
        'category' => 'Category',
        'low_stock' => 'Low stock',
        'zero_stock' => 'Zero stock',
        'damaged_only' => 'Damaged only',
    ],
    'actions' => [
        'manual_adjustment' => 'Manual adjustment',
        'mark_damaged' => 'Mark damaged',
        'view_ledger' => 'View ledger',
        'export' => 'Export',
        'import_opening_balances' => 'Import opening balances',
        'create_transfer' => 'Create transfer',
        'create_purchase_request' => 'Create purchase request',
    ],
];
