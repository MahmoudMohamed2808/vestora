<?php

return [
    'label' => 'Tools',
    'barcode' => [
        'label' => 'Barcode label printing',
        'plural' => 'Barcode labels',
        'description' => 'Choose variants and quantities, then print or download the labels (50 x 25 mm).',
        'sections' => [
            'labels' => 'Labels',
            'options' => 'Options',
        ],
        'fields' => [
            'variant' => 'Variant',
            'quantity' => 'Copies',
            'template' => 'Template',
            'show_price' => 'Show price',
            'show_name' => 'Show product name',
        ],
        'templates' => [
            'standard' => 'Standard (SKU, barcode, price)',
            'compact' => 'Compact (barcode and SKU)',
        ],
        'actions' => [
            'print' => 'Print',
            'pdf' => 'Download PDF',
            'add_line' => 'Add variant',
        ],
        'notifications' => [
            'empty' => 'Add at least one variant before printing.',
        ],
    ],
    'imports' => [
        'label' => 'Import center',
        'plural' => 'Imports',
        'description' => 'History of product, count and opening balance imports with error files.',
        'fields' => [
            'type' => 'Type',
            'file_name' => 'File',
            'status' => 'Status',
            'total_rows' => 'Rows',
            'imported_rows' => 'Imported',
            'failed_rows' => 'Failed',
            'created_by' => 'Imported by',
            'created_at' => 'Imported at',
        ],
        'types' => [
            'products' => 'Products',
            'opening_balances' => 'Opening balances',
            'counts' => 'Stocktake counts',
            'price_update' => 'Bulk price update',
        ],
        'statuses' => [
            'completed' => 'Completed',
            'partial' => 'Completed with errors',
            'failed' => 'Failed',
        ],
        'actions' => [
            'download_errors' => 'Download errors',
        ],
    ],
    'opening_balance' => [
        'label' => 'Opening balance import',
        'description' => 'One-time import of starting stock per warehouse. Each row creates an opening_balance movement.',
        'fields' => [
            'warehouse' => 'Warehouse',
            'file' => 'CSV file',
            'sku' => 'SKU',
            'quantity' => 'Quantity',
            'unit_cost' => 'Unit cost',
        ],
        'actions' => [
            'import' => 'Import opening balances',
            'download_template' => 'Download template',
        ],
        'notifications' => [
            'imported' => 'Opening balances imported.',
            'already_imported' => 'This warehouse already has opening balance movements.',
            'failed' => 'The file could not be imported.',
        ],
    ],
    'price_update' => [
        'label' => 'Bulk price update',
        'description' => 'Filter variants, preview the new price and apply the change with an audit log.',
        'sections' => [
            'filters' => 'Selection',
            'change' => 'Change',
            'preview' => 'Preview',
        ],
        'fields' => [
            'category' => 'Category',
            'brand' => 'Brand',
            'supplier' => 'Supplier',
            'change_type' => 'Change type',
            'amount' => 'Amount',
            'old_price' => 'Old price',
            'new_price' => 'New price',
        ],
        'change_types' => [
            'percent' => 'Percentage',
            'fixed' => 'Fixed amount',
        ],
        'actions' => [
            'preview' => 'Preview',
            'apply' => 'Apply changes',
        ],
        'notifications' => [
            'previewed' => 'Preview ready.',
            'applied' => 'Prices updated.',
            'empty' => 'No variants match the selected filters.',
        ],
    ],
];
