<?php

return [
    'label' => 'Payment method',
    'plural' => 'Payment methods',
    'fields' => [
        'name' => 'Name',
        'code' => 'Code',
        'type' => 'Type',
        'is_active' => 'Active',
        'available_in_pos' => 'Available in POS',
        'available_online' => 'Available online',
        'created_at' => 'Created at',
        'updated_at' => 'Updated at',
    ],
    'types' => [
        'cash' => 'Cash',
        'card' => 'Card',
        'wallet' => 'Wallet',
        'bank' => 'Bank transfer',
        'online' => 'Online',
        'cod' => 'Cash on delivery',
    ],
    'filters' => [
        'active' => 'Active',
        'type' => 'Type',
        'pos' => 'Available in POS',
        'online' => 'Available online',
    ],
];
