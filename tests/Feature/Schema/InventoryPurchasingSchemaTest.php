<?php

use Illuminate\Support\Facades\Schema;

/**
 * @param  array<int, string>|string  $columns
 * @return array<int, string>
 */
function schemaForeignKeyColumns(array|string $columns): array
{
    return is_array($columns) ? $columns : array_map('trim', explode(',', $columns));
}

/**
 * @return array<int, array{columns: array<int, string>, foreign_table: string, foreign_columns: array<int, string>}>
 */
function schemaForeignKeys(string $table): array
{
    return array_map(
        fn (array $foreignKey): array => [
            'columns' => schemaForeignKeyColumns($foreignKey['columns']),
            'foreign_table' => $foreignKey['foreign_table'],
            'foreign_columns' => schemaForeignKeyColumns($foreignKey['foreign_columns']),
        ],
        Schema::getForeignKeys($table),
    );
}

test('the inventory tables from schema section C exist', function () {
    $tables = [
        'stock_levels',
        'stock_movements',
        'stock_transfers',
        'stock_transfer_items',
        'stocktakes',
        'stocktake_items',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("The {$table} table is missing.");
    }
});

test('the purchasing tables from schema section D exist', function () {
    $tables = [
        'purchase_requests',
        'purchase_request_items',
        'purchase_orders',
        'purchase_order_items',
        'goods_receipts',
        'goods_receipt_items',
        'supplier_invoices',
        'supplier_invoice_items',
        'purchase_expenses',
        'supplier_returns',
        'supplier_return_items',
        'supplier_payments',
        'supplier_payment_allocations',
        'cost_adjustments',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("The {$table} table is missing.");
    }
});

test('stock_levels has a unique index on variant and warehouse', function () {
    $matching = collect(Schema::getIndexes('stock_levels'))
        ->first(fn (array $index): bool => (bool) $index['unique']
            && $index['columns'] === ['product_variant_id', 'warehouse_id']);

    expect($matching)->not->toBeNull(
        'The stock_levels table has no unique index on [product_variant_id, warehouse_id].',
    );
});

test('inventory and purchasing documents keep their documented unique indexes', function (string $table, array $columns) {
    $matching = collect(Schema::getIndexes($table))
        ->first(fn (array $index): bool => (bool) $index['unique'] && $index['columns'] === $columns);

    expect($matching)->not->toBeNull(
        "The {$table} table has no unique index on [".implode(', ', $columns).'].',
    );
})->with([
    'stock_transfers.number' => ['stock_transfers', ['number']],
    'stock_transfer_items transfer/variant' => ['stock_transfer_items', ['stock_transfer_id', 'product_variant_id']],
    'stocktakes.number' => ['stocktakes', ['number']],
    'stocktake_items stocktake/variant' => ['stocktake_items', ['stocktake_id', 'product_variant_id']],
    'purchase_requests.number' => ['purchase_requests', ['number']],
    'purchase_orders.number' => ['purchase_orders', ['number']],
    'purchase_order_items order/variant' => ['purchase_order_items', ['purchase_order_id', 'product_variant_id']],
    'goods_receipts.number' => ['goods_receipts', ['number']],
    'supplier_invoices.number' => ['supplier_invoices', ['number']],
    'supplier_invoices supplier/invoice number' => ['supplier_invoices', ['supplier_id', 'supplier_invoice_number']],
    'supplier_returns.number' => ['supplier_returns', ['number']],
    'supplier_payments.number' => ['supplier_payments', ['number']],
    'supplier_payment_allocations payment/invoice' => ['supplier_payment_allocations', ['supplier_payment_id', 'supplier_invoice_id']],
]);

test('the documented foreign keys exist', function (string $table, array $expected) {
    $foreignKeys = collect(schemaForeignKeys($table))
        ->keyBy(fn (array $foreignKey): string => $foreignKey['columns'][0]);

    foreach ($expected as $column => $foreignTable) {
        $foreignKey = $foreignKeys->get($column);

        expect($foreignKey)->not->toBeNull(
            "The {$table}.{$column} foreign key is missing.",
        );
        expect($foreignKey['foreign_table'])->toBe(
            $foreignTable,
            "The {$table}.{$column} foreign key does not point to {$foreignTable}.",
        );
    }
})->with([
    'stock_levels' => ['stock_levels', [
        'product_variant_id' => 'product_variants',
        'warehouse_id' => 'warehouses',
    ]],
    'stock_movements' => ['stock_movements', [
        'product_variant_id' => 'product_variants',
        'warehouse_id' => 'warehouses',
        'user_id' => 'users',
    ]],
    'stock_transfers' => ['stock_transfers', [
        'from_warehouse_id' => 'warehouses',
        'to_warehouse_id' => 'warehouses',
        'requested_by' => 'users',
        'approved_by' => 'users',
        'sent_by' => 'users',
        'received_by' => 'users',
    ]],
    'stock_transfer_items' => ['stock_transfer_items', [
        'stock_transfer_id' => 'stock_transfers',
        'product_variant_id' => 'product_variants',
    ]],
    'stocktakes' => ['stocktakes', [
        'warehouse_id' => 'warehouses',
        'category_id' => 'categories',
        'created_by' => 'users',
        'approved_by' => 'users',
    ]],
    'stocktake_items' => ['stocktake_items', [
        'stocktake_id' => 'stocktakes',
        'product_variant_id' => 'product_variants',
        'counted_by' => 'users',
    ]],
    'purchase_requests' => ['purchase_requests', [
        'warehouse_id' => 'warehouses',
        'requested_by' => 'users',
        'approved_by' => 'users',
    ]],
    'purchase_request_items' => ['purchase_request_items', [
        'purchase_request_id' => 'purchase_requests',
        'product_variant_id' => 'product_variants',
        'suggested_supplier_id' => 'suppliers',
    ]],
    'purchase_orders' => ['purchase_orders', [
        'supplier_id' => 'suppliers',
        'warehouse_id' => 'warehouses',
        'purchase_request_id' => 'purchase_requests',
        'created_by' => 'users',
        'approved_by' => 'users',
    ]],
    'purchase_order_items' => ['purchase_order_items', [
        'purchase_order_id' => 'purchase_orders',
        'product_variant_id' => 'product_variants',
    ]],
    'goods_receipts' => ['goods_receipts', [
        'purchase_order_id' => 'purchase_orders',
        'supplier_id' => 'suppliers',
        'warehouse_id' => 'warehouses',
        'received_by' => 'users',
        'posted_by' => 'users',
    ]],
    'goods_receipt_items' => ['goods_receipt_items', [
        'goods_receipt_id' => 'goods_receipts',
        'purchase_order_item_id' => 'purchase_order_items',
        'product_variant_id' => 'product_variants',
    ]],
    'supplier_invoices' => ['supplier_invoices', [
        'supplier_id' => 'suppliers',
        'purchase_order_id' => 'purchase_orders',
        'approved_by' => 'users',
    ]],
    'supplier_invoice_items' => ['supplier_invoice_items', [
        'supplier_invoice_id' => 'supplier_invoices',
        'goods_receipt_item_id' => 'goods_receipt_items',
        'purchase_order_item_id' => 'purchase_order_items',
        'product_variant_id' => 'product_variants',
    ]],
    'purchase_expenses' => ['purchase_expenses', [
        'supplier_id' => 'suppliers',
        'goods_receipt_id' => 'goods_receipts',
        'supplier_invoice_id' => 'supplier_invoices',
        'created_by' => 'users',
    ]],
    'supplier_returns' => ['supplier_returns', [
        'supplier_id' => 'suppliers',
        'warehouse_id' => 'warehouses',
        'goods_receipt_id' => 'goods_receipts',
        'created_by' => 'users',
        'approved_by' => 'users',
    ]],
    'supplier_return_items' => ['supplier_return_items', [
        'supplier_return_id' => 'supplier_returns',
        'product_variant_id' => 'product_variants',
    ]],
    'supplier_payments' => ['supplier_payments', [
        'supplier_id' => 'suppliers',
        'payment_method_id' => 'payment_methods',
        'created_by' => 'users',
    ]],
    'supplier_payment_allocations' => ['supplier_payment_allocations', [
        'supplier_payment_id' => 'supplier_payments',
        'supplier_invoice_id' => 'supplier_invoices',
    ]],
    'cost_adjustments' => ['cost_adjustments', [
        'product_variant_id' => 'product_variants',
        'supplier_invoice_id' => 'supplier_invoices',
        'goods_receipt_id' => 'goods_receipts',
        'created_by' => 'users',
    ]],
]);
