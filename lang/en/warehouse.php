<?php

return [
    'label' => 'Warehouse',
    'plural' => 'Warehouses',
    'sections' => [
        'identity' => 'Warehouse details',
        'settings' => 'Settings',
    ],
    'fields' => [
        'name' => 'Name',
        'code' => 'Code',
        'branch' => 'Branch',
        'branch_helper' => 'Leave empty for a central warehouse shared by all branches.',
        'type' => 'Type',
        'is_sellable' => 'Sellable',
        'is_active' => 'Active',
        'stock_levels_count' => 'Stock lines',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
        'deleted_at' => 'Deleted at',
    ],
    'types' => [
        'main' => 'Main',
        'branch' => 'Branch',
        'backroom' => 'Backroom',
        'damaged' => 'Damaged',
    ],
    'actions' => [
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'enable_sellable' => 'Mark sellable',
        'disable_sellable' => 'Mark not sellable',
        'export_stock' => 'Export stock list',
    ],
    'filters' => [
        'active' => 'Active',
        'sellable' => 'Sellable',
        'type' => 'Type',
        'branch' => 'Branch',
    ],
    'relations' => [
        'stock_levels' => 'Stock levels',
    ],
    'notifications' => [
        'activated' => 'Warehouse activated.',
        'deactivated' => 'Warehouse deactivated.',
        'sellable_enabled' => 'Warehouse stock now counts as sellable.',
        'sellable_disabled' => 'Warehouse stock no longer counts as sellable.',
    ],
];
