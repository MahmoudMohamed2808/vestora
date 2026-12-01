<?php

return [
    'label' => 'Cost adjustment',
    'plural' => 'Cost adjustments',
    'sections' => [
        'identity' => 'Adjustment details',
        'source' => 'Source document',
    ],
    'fields' => [
        'variant' => 'Variant',
        'sku' => 'SKU',
        'product' => 'Product',
        'invoice' => 'Supplier invoice',
        'receipt' => 'Goods receipt',
        'old_average_cost' => 'Old average cost',
        'new_average_cost' => 'New average cost',
        'quantity_affected' => 'Quantity affected',
        'adjustment_amount' => 'Adjustment amount',
        'reason' => 'Reason',
        'created_by' => 'Created by',
        'applied_at' => 'Applied at',
    ],
    'actions' => [
        'open_source' => 'Open source document',
        'export' => 'Export',
    ],
    'filters' => [
        'variant' => 'Variant',
        'date_range' => 'Applied date',
    ],
];
