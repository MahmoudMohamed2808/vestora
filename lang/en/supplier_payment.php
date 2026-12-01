<?php

return [
    'label' => 'Supplier payment',
    'plural' => 'Supplier payments',
    'sections' => [
        'identity' => 'Payment details',
        'allocations' => 'Allocations',
    ],
    'fields' => [
        'number' => 'Number',
        'supplier' => 'Supplier',
        'payment_method' => 'Payment method',
        'amount' => 'Amount',
        'unallocated' => 'Unallocated',
        'paid_at' => 'Paid at',
        'reference' => 'Reference',
        'created_by' => 'Created by',
        'notes' => 'Notes',
        'created_at' => 'Created at',
        'invoice' => 'Invoice',
        'allocation_amount' => 'Allocated amount',
        'invoice_total' => 'Invoice total',
        'invoice_outstanding' => 'Outstanding',
    ],
    'actions' => [
        'allocate' => 'Allocate',
        'print_voucher' => 'Print payment voucher',
    ],
    'filters' => [
        'supplier' => 'Supplier',
        'date_range' => 'Payment date',
    ],
    'relations' => [
        'allocations' => 'Allocations',
    ],
    'confirmations' => [
        'allocate' => 'Allocate this payment to the selected invoices?',
    ],
    'notifications' => [
        'allocated' => 'Payment allocated.',
    ],
    'print' => [
        'title' => 'Supplier payment voucher',
        'supplier' => 'Supplier',
        'amount' => 'Amount',
        'method' => 'Payment method',
        'date' => 'Date',
        'reference' => 'Reference',
        'signature' => 'Received by signature',
    ],
];
