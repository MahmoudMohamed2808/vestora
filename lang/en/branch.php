<?php

return [
    'label' => 'Branch',
    'plural' => 'Branches',
    'sections' => [
        'identity' => 'Branch details',
        'contact' => 'Contact information',
        'status' => 'Status',
        'stock' => 'Stock summary',
    ],
    'fields' => [
        'name' => 'Name',
        'code' => 'Code',
        'phone' => 'Phone',
        'address' => 'Address',
        'city' => 'City',
        'is_active' => 'Active',
        'is_online_fulfillment' => 'Fulfils online orders',
        'warehouses_count' => 'Warehouses',
        'registers_count' => 'Registers',
        'users_count' => 'Users',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
        'deleted_at' => 'Deleted at',
    ],
    'actions' => [
        'activate' => 'Activate',
        'deactivate' => 'Deactivate',
        'enable_online_fulfillment' => 'Enable online fulfilment',
        'disable_online_fulfillment' => 'Disable online fulfilment',
    ],
    'filters' => [
        'active' => 'Active',
        'online_fulfillment' => 'Online fulfilment',
    ],
    'relations' => [
        'warehouses' => 'Warehouses',
        'registers' => 'Registers',
        'users' => 'Users',
    ],
    'widgets' => [
        'today_sales' => 'Sales today',
        'open_shifts' => 'Open shifts',
        'low_stock' => 'Low stock lines',
        'sales_description' => 'Completed and confirmed sales',
        'shifts_description' => 'Registers currently open',
        'low_stock_description' => 'Variants at or below reorder level',
    ],
    'notifications' => [
        'activated' => 'Branch activated.',
        'deactivated' => 'Branch deactivated.',
        'online_enabled' => 'Online fulfilment enabled.',
        'online_disabled' => 'Online fulfilment disabled.',
    ],
];
