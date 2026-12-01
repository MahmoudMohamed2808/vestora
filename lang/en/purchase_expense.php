<?php

return [
    'label' => 'Purchase expense',
    'plural' => 'Purchase expenses',
    'sections' => [
        'identity' => 'Expense details',
        'links' => 'Document links',
    ],
    'fields' => [
        'supplier' => 'Supplier',
        'receipt' => 'Goods receipt',
        'invoice' => 'Supplier invoice',
        'type' => 'Type',
        'amount' => 'Amount',
        'expense_date' => 'Expense date',
        'is_allocated' => 'Allocated to item cost',
        'created_by' => 'Created by',
        'notes' => 'Notes',
        'created_at' => 'Created at',
    ],
    'types' => [
        'freight' => 'Freight',
        'customs' => 'Customs',
        'handling' => 'Handling',
        'insurance' => 'Insurance',
        'other' => 'Other',
    ],
    'actions' => [
        'link' => 'Link to receipt or invoice',
        'allocate_cost' => 'Allocate to item cost',
    ],
    'filters' => [
        'supplier' => 'Supplier',
        'type' => 'Type',
        'allocated' => 'Allocated',
    ],
    'notifications' => [
        'linked' => 'Expense linked.',
    ],
];
