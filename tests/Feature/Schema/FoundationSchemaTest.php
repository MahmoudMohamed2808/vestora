<?php

use Illuminate\Support\Facades\Schema;

/**
 * @return array<int, array{name: string, columns: array<int, string>, unique: bool}>
 */
function schemaIndexes(string $table): array
{
    return array_map(
        fn (array $index): array => [
            'name' => $index['name'],
            'columns' => $index['columns'],
            'unique' => (bool) $index['unique'],
        ],
        Schema::getIndexes($table),
    );
}

test('the foundation tables from schema section A exist', function () {
    $tables = [
        'branches',
        'warehouses',
        'payment_methods',
        'registers',
        'document_sequences',
        'addons',
        'suppliers',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("The {$table} table is missing.");
    }
});

test('the product catalog tables from schema section B exist', function () {
    $tables = [
        'categories',
        'brands',
        'size_groups',
        'sizes',
        'colors',
        'products',
        'product_variants',
        'product_barcodes',
        'product_supplier',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasTable($table))->toBeTrue("The {$table} table is missing.");
    }
});

test('the users table has the branch fields from schema A3', function () {
    $columns = [
        'branch_id',
        'default_warehouse_id',
        'phone',
        'is_active',
        'last_login_at',
    ];

    foreach ($columns as $column) {
        expect(Schema::hasColumn('users', $column))
            ->toBeTrue("The users.{$column} column is missing.");
    }
});

test('soft deletable models expose deleted_at', function (string $table) {
    expect(Schema::hasColumn($table, 'deleted_at'))
        ->toBeTrue("The {$table}.deleted_at column is missing.");
})->with([
    'branches',
    'warehouses',
    'suppliers',
    'categories',
    'products',
    'product_variants',
]);

test('the key unique indexes are enforced', function (string $table, array $columns) {
    $matching = collect(schemaIndexes($table))
        ->first(fn (array $index): bool => $index['unique'] && $index['columns'] === $columns);

    expect($matching)->not->toBeNull(
        "The {$table} table has no unique index on [".implode(', ', $columns).'].',
    );
})->with([
    'branches.code' => ['branches', ['code']],
    'product_variants product/color/size' => ['product_variants', ['product_id', 'color_id', 'size_id']],
    'product_barcodes.barcode' => ['product_barcodes', ['barcode']],
]);

test('documents and catalog lookups keep their documented unique indexes', function (string $table, array $columns) {
    $matching = collect(schemaIndexes($table))
        ->first(fn (array $index): bool => $index['unique'] && $index['columns'] === $columns);

    expect($matching)->not->toBeNull(
        "The {$table} table has no unique index on [".implode(', ', $columns).'].',
    );
})->with([
    'warehouses.code' => ['warehouses', ['code']],
    'payment_methods.code' => ['payment_methods', ['code']],
    'document_sequences type/branch/year' => ['document_sequences', ['document_type', 'branch_id', 'year']],
    'addons.key' => ['addons', ['key']],
    'suppliers.code' => ['suppliers', ['code']],
    'categories.slug' => ['categories', ['slug']],
    'brands.slug' => ['brands', ['slug']],
    'sizes group/name' => ['sizes', ['size_group_id', 'name']],
    'colors.name' => ['colors', ['name']],
    'products.code' => ['products', ['code']],
    'products.slug' => ['products', ['slug']],
    'product_variants.sku' => ['product_variants', ['sku']],
    'product_supplier product/supplier' => ['product_supplier', ['product_id', 'supplier_id']],
]);
