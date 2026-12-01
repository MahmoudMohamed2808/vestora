<?php

return [
    'label' => 'Customer',
    'plural' => 'Customers',
    'sections' => [
        'identity' => 'Customer details',
        'credit' => 'Credit and loyalty',
        'addresses' => 'Addresses',
    ],
    'fields' => [
        'name' => 'Name',
        'phone' => 'Phone',
        'email' => 'Email',
        'gender' => 'Gender',
        'birth_date' => 'Birth date',
        'store_credit' => 'Store credit',
        'loyalty_points' => 'Loyalty points',
        'credit_limit' => 'Credit limit',
        'balance' => 'Balance',
        'notes' => 'Notes',
        'created_at' => 'Created at',
        'addresses_count' => 'Addresses',
        'user' => 'Storefront account',
        'label' => 'Label',
        'recipient_name' => 'Recipient name',
        'governorate' => 'Governorate',
        'city' => 'City',
        'address_line' => 'Address',
        'is_default' => 'Default',
    ],
    'genders' => [
        'male' => 'Male',
        'female' => 'Female',
    ],
    'actions' => [
        'adjust_store_credit' => 'Adjust store credit',
        'adjust_loyalty_points' => 'Adjust loyalty points',
        'merge' => 'Merge duplicate customers',
        'link_storefront' => 'Link to storefront account',
        'export' => 'Export',
    ],
    'filters' => [
        'has_balance' => 'Has balance',
        'linked' => 'Linked to storefront',
    ],
    'relations' => [
        'addresses' => 'Addresses',
        'sales' => 'Sales',
        'returns' => 'Returns',
    ],
    'confirmations' => [
        'adjust_store_credit' => 'Apply this store credit adjustment?',
        'adjust_loyalty_points' => 'Apply this loyalty points adjustment?',
        'merge' => 'Merge the selected customer into this record? The duplicate will be deleted.',
    ],
    'notifications' => [
        'store_credit_adjusted' => 'Store credit adjusted.',
        'loyalty_adjusted' => 'Loyalty points adjusted.',
        'merged' => 'Customers merged.',
        'linked' => 'Storefront account linked.',
    ],
];
